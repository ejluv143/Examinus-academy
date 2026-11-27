<?php

use App\Models\Approval;
use App\Models\ApprovalSignature;
use App\Models\Defense;
use App\Models\Event;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\FindingService;
use App\Services\GradingService;
use App\Services\PanelService;
use App\Services\ProjectService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** A defense whose verdict is issued. $oral and $skills are the points every panelist gives every student. */
function issuedDefense($test, string $kind = 'final', int $oral = 10, int $skills = 10, int $output = 55): Defense
{
    $defense = Defense::create(['team_id' => $test->team->id, 'kind' => $kind, 'scheduled_at' => now()->subDays(3), 'venue' => 'Hall '.uniqid()]);
    $svc = app(PanelService::class);
    $test->panel = [User::factory()->faculty()->create(['name' => 'Chair C']), User::factory()->faculty()->create(['name' => 'Member A']), User::factory()->faculty()->create(['name' => 'Member B'])];
    foreach ([[0, 'chair'], [1, 'member'], [2, 'member']] as [$i, $role]) {
        $svc->assign($defense, $test->panel[$i], $role, $test->coordinator);
    }
    $grading = app(GradingService::class);
    $ids = $test->team->activeMembers()->pluck('id');
    foreach ($test->panel as $user) {
        $scores = $kind === 'final'
            ? ['output' => $output, 'oral' => $ids->mapWithKeys(fn ($id) => [$id => $oral])->all(), 'skills' => $ids->mapWithKeys(fn ($id) => [$id => $skills])->all()]
            : ['manuscript' => $output];
        $grading->save($defense, $user, $scores);
    }
    if ($kind === 'proposal') {
        $grading->save($defense, $test->adviser, ['adviser' => $ids->mapWithKeys(fn ($id) => [$id => 28])->all(), 'peer' => $ids->mapWithKeys(fn ($id) => [$id => 9])->all()]);
    }
    $grading->issue($defense, $test->panel[0]);

    return $defense->fresh();
}

function signAll($test, Defense $defense): void
{
    $svc = app(ApprovalService::class);
    foreach ($svc->chain($defense->fresh()) as $e) {
        $svc->sign($defense, $e['key'], $e['typed'] ? 'Typed '.$e['label'] : null, now()->subDay(), $test->coordinator);
    }
}

function uploadScan($test, string $code): void
{
    $test->actingAs($test->team->activeMembers()->first()->user);
    gqlUpload('mutation($f: Upload!) { uploadDeliverable(code: "'.$code.'", file: $f) { number } }', UploadedFile::fake()->createWithContent('signed.pdf', '%PDF-1.4 signed'));
}

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->coordinator = User::factory()->coordinator()->create();
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Adviser']);
    ProjectStaff::create(['project_id' => app(ProjectService::class)->forTeam($this->team)->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->approvals = app(ApprovalService::class);
});

// ---- access and list ----------------------------------------------------------------------------------

test('only the coordinator and admin open the approvals pages', function () {
    $defense = issuedDefense($this);

    $this->get('/approvals')->assertRedirect('/login');
    foreach ([$this->adviser, $this->panel[0], $this->team->activeMembers()->first()->user] as $user) {
        $this->actingAs($user)->get('/approvals')->assertForbidden();
        $this->actingAs($user)->get(route('approvals.show', $defense))->assertForbidden();
        $this->actingAs($user)->post(route('approvals.complete', $defense))->assertForbidden();
    }
    $this->actingAs(User::factory()->admin()->create())->get('/approvals')->assertOk();
    $this->actingAs($this->coordinator)->get('/dashboard')->assertSee('Approvals');
    $this->actingAs($this->adviser)->get('/dashboard')->assertDontSee('Approvals');
});

test('the list shows defenses with a verdict and where each approval stands', function () {
    $this->actingAs($this->coordinator)->get('/approvals')->assertOk()->assertSee('Nothing to approve yet')->assertDontSee('Sample data');
    $defense = issuedDefense($this);

    $this->actingAs($this->coordinator)->get('/approvals')->assertSee('Team '.$this->team->alias)->assertSee('Accepted')->assertSee('0 of 7 signed')->assertSee('D17 not uploaded')->assertSee('Awaiting signatures');
});

test('a defense without an issued verdict is not listed and has no page', function () {
    $defense = Defense::create(['team_id' => $this->team->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(3), 'venue' => 'Hall X']);

    $this->actingAs($this->coordinator)->get('/approvals')->assertSee('Nothing to approve yet');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertNotFound();
});

// ---- signatures ---------------------------------------------------------------------------------------

test('the chain follows the approval sheet and names the adviser and panel automatically', function () {
    $defense = issuedDefense($this);
    $chain = collect($this->approvals->chain($defense));

    expect($chain->pluck('key')->all())->toBe(['adviser', 'itso_manager', 'research_facilitator', 'panel_chair', 'panel_member_1', 'panel_member_2', 'program_head'])
        ->and($chain->firstWhere('key', 'adviser')['name'])->toBe('Dr. Adviser')->and($chain->firstWhere('key', 'panel_chair')['name'])->toBe('Chair C')
        ->and($chain->firstWhere('key', 'panel_member_1')['name'])->toBe('Member A')->and($chain->firstWhere('key', 'panel_member_2')['name'])->toBe('Member B')
        ->and($chain->firstWhere('key', 'program_head')['typed'])->toBeTrue();
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertSee('Recommended for approval')->assertSee('Committee on Oral Examination')->assertSee('Accepted and approved')->assertSee('Program Head, BSIT')->assertSee('Dr. Adviser');
});

test('the coordinator records a signature and can undo it', function () {
    $defense = issuedDefense($this);
    $date = now()->subDay()->toDateString();

    $this->actingAs($this->coordinator)->post(route('approvals.sign', $defense), ['signatory' => 'adviser', 'signed_on' => $date])->assertSessionHas('status');
    $this->actingAs($this->coordinator)->post(route('approvals.sign', $defense), ['signatory' => 'itso_manager', 'signer_name' => 'Engr. Reyes', 'signed_on' => $date])->assertSessionHas('status');

    expect(ApprovalSignature::count())->toBe(2)->and(ApprovalSignature::where('signatory', 'adviser')->first()->signer_name)->toBe('Dr. Adviser')
        ->and(ApprovalSignature::where('signatory', 'itso_manager')->first()->signer_name)->toBe('Engr. Reyes');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertSee('2 of 7 recorded')->assertSee('Engr. Reyes');

    $this->actingAs($this->coordinator)->post(route('approvals.unsign', $defense), ['signatory' => 'itso_manager'])->assertSessionHas('status');
    expect(ApprovalSignature::count())->toBe(1)->and(Event::where('type', 'approval.signed')->count())->toBe(2)->and(Event::where('type', 'approval.unsigned')->count())->toBe(1);
});

test('signatures are validated', function () {
    $defense = issuedDefense($this);
    $post = fn ($data) => $this->actingAs($this->coordinator)->post(route('approvals.sign', $defense), $data);

    $post(['signatory' => 'itso_manager', 'signed_on' => now()->toDateString()])->assertSessionHasErrors('approval');                     // a typed signer needs a name
    $post(['signatory' => 'adviser', 'signed_on' => now()->addDay()->toDateString()])->assertSessionHasErrors('approval');               // not in the future
    $post(['signatory' => 'adviser', 'signed_on' => now()->subDays(10)->toDateString()])->assertSessionHasErrors('approval');            // not before the defense
    $post(['signatory' => 'dean', 'signed_on' => now()->toDateString()])->assertSessionHasErrors('approval');                            // unknown signatory
    $post(['signatory' => 'adviser', 'signed_on' => 'yesterday'])->assertSessionHasErrors('signed_on');

    expect(ApprovalSignature::count())->toBe(0);
});

test('signing again replaces the earlier entry', function () {
    $defense = issuedDefense($this);
    $this->approvals->sign($defense, 'adviser', null, now()->subDays(2), $this->coordinator);
    $this->approvals->sign($defense, 'adviser', null, now()->subDay(), $this->coordinator);

    expect(ApprovalSignature::count())->toBe(1)->and(ApprovalSignature::first()->signed_on->toDateString())->toBe(now()->subDay()->toDateString());
});

// ---- eligibility --------------------------------------------------------------------------------------

test('a verdict that sends the team back does not lead to an approval sheet', function () {
    $defense = issuedDefense($this, 'final', 5, 5, 55);   // 55 + 5 + 5 = 65: Re-defense

    $state = $this->approvals->state($defense);
    expect($state['eligible'])->toBeFalse()->and($state['reason'])->toContain('Re-defense')->and($state['state'])->toBe('Not eligible');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertOk()->assertSee('No approval sheet is needed')->assertDontSee('Record signature');
    $this->actingAs($this->coordinator)->post(route('approvals.sign', $defense), ['signatory' => 'adviser', 'signed_on' => now()->toDateString()])->assertSessionHasErrors('approval');
    $this->actingAs($this->coordinator)->post(route('approvals.complete', $defense))->assertSessionHasErrors('approval');
    expect(ApprovalSignature::count())->toBe(0)->and(Approval::count())->toBe(0);
});

test('a proposal needs the Approved or Approved with Revisions verdict and uses D8', function () {
    $defense = issuedDefense($this, 'proposal');   // 55 + 28 + 9 = 92: Approved

    $state = $this->approvals->state($defense);
    expect($state['eligible'])->toBeTrue()->and($state['scanCode'])->toBe('D8');
});

// ---- completing ---------------------------------------------------------------------------------------

test('the approval is completed only when signatures, the scan and the revisions are all in', function () {
    $defense = issuedDefense($this);
    $complete = fn () => $this->actingAs($this->coordinator)->post(route('approvals.complete', $defense));

    $complete()->assertSessionHasErrors('approval');                         // nothing signed
    signAll($this, $defense);
    expect($this->approvals->state($defense->fresh())['state'])->toBe('Awaiting signatures');
    $complete()->assertSessionHasErrors('approval');                         // no signed scan yet
    expect(Approval::count())->toBe(0);

    uploadScan($this, 'D17');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertSee('signed.pdf')->assertSee('Download');
    expect($this->approvals->state($defense->fresh())['state'])->toBe('Ready to complete');

    $complete()->assertSessionHas('status');
    $approval = Approval::sole();
    expect($approval->completed_by)->toBe($this->coordinator->id)->and(Event::where('type', 'approval.completed')->count())->toBe(1);
    $this->actingAs($this->coordinator)->get('/approvals')->assertSee('Approved');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertSee('The signatures are final.');
});

test('open revisions must be verified before the approval can be completed', function () {
    $defense = issuedDefense($this);
    signAll($this, $defense);
    uploadScan($this, 'D17');
    $finding = app(FindingService::class)->add($defense, $this->panel[1], 'Security', 'Add a policy check.', 'major', 'Add the check and a test.');

    expect($this->approvals->state($defense->fresh())['state'])->toBe('Revisions open');
    $this->actingAs($this->coordinator)->post(route('approvals.complete', $defense))->assertSessionHasErrors('approval');
    $this->actingAs($this->coordinator)->get(route('approvals.show', $defense))->assertSee('Add a policy check.')->assertSee('Open');

    app(FindingService::class)->verify($finding, $this->panel[1]);
    $this->actingAs($this->coordinator)->post(route('approvals.complete', $defense))->assertSessionHas('status');
    expect(Approval::count())->toBe(1);
});

test('once complete nothing can change', function () {
    $defense = issuedDefense($this);
    signAll($this, $defense);
    uploadScan($this, 'D17');
    $this->approvals->complete($defense, $this->coordinator);

    $this->actingAs($this->coordinator)->post(route('approvals.unsign', $defense), ['signatory' => 'adviser'])->assertSessionHasErrors('approval');
    $this->actingAs($this->coordinator)->post(route('approvals.sign', $defense), ['signatory' => 'adviser', 'signed_on' => now()->toDateString()])->assertSessionHasErrors('approval');
    $this->actingAs($this->coordinator)->post(route('approvals.complete', $defense))->assertSessionHasErrors('approval');
    expect(ApprovalSignature::count())->toBe(7)->and(fn () => Approval::first()->update(['completed_by' => 1]))->toThrow(LogicException::class)
        ->and(fn () => Approval::first()->delete())->toThrow(LogicException::class);
});

test('the team sees the completed approval on its dashboard and not before', function () {
    $defense = issuedDefense($this);
    $student = $this->team->activeMembers()->first()->user;
    $this->actingAs($student)->get(route('student.dashboard'))->assertDontSee('Research Approval Sheet complete');

    signAll($this, $defense);
    uploadScan($this, 'D17');
    $this->approvals->complete($defense, $this->coordinator);

    $this->actingAs($student)->get(route('student.dashboard'))->assertSee('Research Approval Sheet complete')->assertSee('Final defense');
    $stranger = teamWith($this->term, 1)->activeMembers()->first()->user;
    $this->actingAs($stranger)->get(route('student.dashboard'))->assertDontSee('Research Approval Sheet complete');
});

test('the evaluation page links the coordinator to the approval sheet once the verdict is issued', function () {
    $defense = issuedDefense($this);

    $this->actingAs($this->coordinator)->get(route('evaluations.show', $defense))->assertSee('Open the approval sheet');
    $this->actingAs($this->panel[0])->get(route('evaluations.show', $defense))->assertDontSee('Open the approval sheet');
});
