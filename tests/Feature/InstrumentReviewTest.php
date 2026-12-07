<?php

use App\Models\Event;
use App\Models\Instrument;
use App\Models\InstrumentReview;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\InstrumentRubrics;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->term = openTerm();
    $this->team = teamWith($this->term, 3);
    $this->member = $this->team->activeMembers()->first()->user;
    $this->project = app(ProjectService::class)->forTeam($this->team);
    $this->adviser = User::factory()->faculty()->create(['name' => 'Dr. Ada Adviser']);
    ProjectStaff::create(['project_id' => $this->project->id, 'user_id' => $this->adviser->id, 'type' => 'adviser']);
    $this->coordinator = User::factory()->coordinator()->create();
});

/** A team starts a functional form, marks two cases and shares it with the adviser. */
function sharedForm(string $type = 'functional'): Instrument
{
    test()->actingAs(test()->member)->post(route('student.instruments.store'), ['type' => $type]);
    $i = Instrument::latest('id')->firstOrFail();
    if ($type === 'functional') {
        $d = $i->data;
        $d['modules'][0]['cases'][0]['status'] = 'pass';
        $d['modules'][0]['cases'][1]['status'] = 'fail';
        $i->update(['data' => $d]);
    }
    test()->post(route('student.instruments.share', $i));

    return $i->fresh();
}

function fullScores(string $type = 'functional', float $each = 20): array
{
    return collect(InstrumentRubrics::criteria($type))->mapWithKeys(fn ($c) => [$c['key'] => min($each, $c['max'])])->all();
}

test('every rubric adds up to 100 points', function () {
    foreach (['functional', 'usability', 'research'] as $type) {
        expect(array_sum(array_column(InstrumentRubrics::criteria($type), 'max')))->toBe(100);
    }
});

test('the items the adviser tests come from the form, with what the team recorded', function () {
    $i = sharedForm();
    $items = InstrumentRubrics::items($i);

    expect($items)->toHaveCount(4)->and($items[0])->toMatchArray(['key' => 'm0c0', 'recorded' => 'PASS'])->and($items[1]['recorded'])->toBe('FAIL')->and($items[2]['recorded'])->toBe('not tested');

    $review = new InstrumentReview(['verification' => ['m0c0' => ['result' => 'confirmed'], 'm0c1' => ['result' => 'not_confirmed'], 'm0c2' => ['result' => 'confirmed', 'note' => 'x']]]);
    expect(InstrumentRubrics::verification($i, $review))->toMatchArray(['total' => 4, 'checked' => 3, 'confirmed' => 2, 'not_confirmed' => 1, 'rate' => 66.7]);
    expect(InstrumentRubrics::total(['coverage' => 30, 'cases' => 99, 'results' => 20], 'functional'))->toBe(75.0); // a score is capped at its criterion
    expect(InstrumentRubrics::reading(92.0))->toBe('Excellent')->and(InstrumentRubrics::reading(65.0))->toBe('Fair')->and(InstrumentRubrics::reading(40.0))->toBe('Needs improvement');
});

test('the adviser sees the forms their teams shared, and only those', function () {
    $shared = sharedForm();
    $this->actingAs($this->member)->post(route('student.instruments.store'), ['type' => 'usability']); // a draft, never shared
    $otherAdviser = User::factory()->faculty()->create();

    $this->actingAs($this->adviser)->get(route('instrument-reviews.index'))->assertOk()->assertSee($shared->title)->assertSee('Needs your review')->assertDontSee('Usability Test');
    $this->actingAs($otherAdviser)->get(route('instrument-reviews.index'))->assertOk()->assertDontSee($shared->title);

    $this->actingAs($this->adviser)->get(route('instrument-reviews.show', $shared))->assertOk()
        ->assertSee('Test the system')->assertSee('TC-AUTH-01')->assertSee('Team recorded: PASS')->assertSee('Score the form')->assertSee('Coverage of the functional requirements')->assertSee('Remarks for the team');
});

test('saving a review keeps what was tested and scored, and drops anything that is not on the form', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->put(route('instrument-reviews.update', $i), [
        'action' => 'save', 'remarks' => 'Good start.',
        'verification' => ['m0c0' => ['result' => 'confirmed', 'note' => 'Same here'], 'm0c1' => ['result' => 'not_confirmed', 'note' => 'It actually passes'], 'zzz' => ['result' => 'confirmed'], 'm0c2' => ['result' => '']],
        'scores' => ['coverage' => 25, 'cases' => 20],
    ])->assertRedirect()->assertSessionHas('status', 'Review saved.');

    $r = $i->review()->first();
    expect($r->status)->toBe('pending')->and($r->total)->toBe(45.0)->and($r->remarks)->toBe('Good start.')
        ->and($r->verification)->toHaveKeys(['m0c0', 'm0c1'])->and($r->verification)->not->toHaveKey('zzz')->and($r->verification['m0c1']['note'])->toBe('It actually passes')
        ->and($r->reviewer_id)->toBe($this->adviser->id);

    // A saved draft shows again when the adviser comes back.
    $this->get(route('instrument-reviews.show', $i))->assertOk()->assertSee('It actually passes');

    // A score cannot be more than its points.
    $this->put(route('instrument-reviews.update', $i), ['action' => 'save', 'scores' => ['coverage' => 31]])->assertSessionHasErrors('scores.coverage');
});

test('approving needs every criterion scored, then it locks the form and tells the team', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->put(route('instrument-reviews.update', $i), ['action' => 'approve', 'scores' => ['coverage' => 30]])->assertSessionHasErrors('scores');
    expect($i->review()->exists())->toBeFalse();

    $this->put(route('instrument-reviews.update', $i), ['action' => 'approve', 'scores' => ['coverage' => 28, 'cases' => 22, 'results' => 27, 'documentation' => 13], 'remarks' => 'Well done.'])
        ->assertRedirect(route('instrument-reviews.index'))->assertSessionHas('status', 'Approved with a score of 90.');

    $r = $i->review()->first();
    expect($r->status)->toBe('approved')->and($r->total)->toBe(90.0)->and($r->reviewed_at)->not->toBeNull()
        ->and(Event::where('type', 'instrument.approved')->count())->toBe(1);
    expect($this->member->fresh()->notifications->pluck('data.title'))->toContain('Form approved');

    // The team reads the score and remarks, and the form is locked.
    $this->actingAs($this->member);
    $this->get(route('student.instruments.index'))->assertOk()->assertSee("Adviser's review: Approved", false)->assertSee('90 / 100')->assertSee('Locked');
    // The rating and remarks are on the form's review page, not crowded into the list.
    $this->get(route('instruments.review', $i))->assertOk()->assertSee('Excellent')->assertSee('Well done.');
    $this->get(route('student.instruments.edit', $i))->assertOk()->assertSee('approved and locked');
    $this->putJson(route('student.instruments.update', $i), ['title' => 'Changed', 'data' => $i->data])->assertForbidden();
    $this->post(route('student.instruments.share', $i))->assertForbidden();
    $this->delete(route('student.instruments.destroy', $i))->assertForbidden();
    expect($i->fresh()->title)->not->toBe('Changed');
});

test('returning needs remarks, sends the form back as a draft, and sharing again puts it back under review', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->put(route('instrument-reviews.update', $i), ['action' => 'return', 'scores' => ['coverage' => 10]])->assertSessionHasErrors('remarks');
    expect($i->fresh()->isFinal())->toBeTrue();

    $this->put(route('instrument-reviews.update', $i), ['action' => 'return', 'remarks' => 'Add negative test cases.', 'scores' => ['coverage' => 10]])->assertRedirect(route('instrument-reviews.index'));

    expect($i->fresh()->status)->toBe('draft')->and($i->review()->first()->status)->toBe('returned')->and(Event::where('type', 'instrument.returned')->count())->toBe(1);
    expect($this->member->fresh()->notifications->pluck('data.title'))->toContain('Form returned for revision');
    // It left the adviser's queue and the adviser can no longer score it until it is shared again.
    $this->get(route('instrument-reviews.index'))->assertSee('Nothing to review yet');
    $this->get(route('instrument-reviews.show', $i))->assertForbidden();

    // The team reads the remarks, can edit again, and shares it again.
    $this->actingAs($this->member);
    $this->get(route('student.instruments.edit', $i))->assertOk()->assertSee('Returned for revision')->assertSee('Add negative test cases.');
    $this->get(route('student.instruments.index'))->assertSee('Share again');
    $this->post(route('student.instruments.share', $i));
    expect($i->fresh()->isFinal())->toBeTrue()->and($i->review()->first()->status)->toBe('pending');
    $this->actingAs($this->adviser)->get(route('instrument-reviews.show', $i))->assertOk()->assertSee('Add negative test cases.');
});

test('reopening an approved form keeps its scores and what was tested', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->put(route('instrument-reviews.update', $i), [
        'action' => 'approve', 'scores' => fullScores(), 'verification' => ['m0c0' => ['result' => 'confirmed']], 'remarks' => 'OK',
    ]);
    $before = $i->review()->first();

    $this->put(route('instrument-reviews.update', $i), ['action' => 'return', 'remarks' => 'Please also add the reports module.'])->assertRedirect();

    $after = $i->review()->first();
    expect($after->status)->toBe('returned')->and($after->scores)->toBe($before->scores)->and($after->total)->toBe($before->total)->and($after->verification)->toBe($before->verification)
        ->and($after->remarks)->toBe('Please also add the reports module.')->and($i->fresh()->isLocked())->toBeFalse();
});

test('the printed form carries the adviser\'s review once it is decided', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->get(route('instruments.print', $i))->assertOk()->assertDontSee("Adviser's Review", false);

    $this->put(route('instrument-reviews.update', $i), [
        'action' => 'approve', 'scores' => ['coverage' => 24, 'cases' => 20, 'results' => 25, 'documentation' => 12], 'remarks' => 'Retested all four cases.',
        'verification' => ['m0c0' => ['result' => 'confirmed'], 'm0c1' => ['result' => 'not_confirmed', 'note' => 'Passes on my machine']],
    ]);

    foreach ([$this->adviser, $this->member, $this->coordinator] as $reader) {
        $this->actingAs($reader)->get(route('instruments.print', $i))->assertOk()
            ->assertSee("Adviser's Review", false)->assertSee('Dr. Ada Adviser')->assertSee('81')->assertSee('Very good')->assertSee('2')->assertSee('Passes on my machine')->assertSee('Retested all four cases.');
    }
});

test('the coordinator sees the review status and score on the team page but cannot score', function () {
    $i = sharedForm();
    $this->actingAs($this->adviser)->put(route('instrument-reviews.update', $i), ['action' => 'approve', 'scores' => fullScores(), 'remarks' => 'Fine']);

    $this->actingAs($this->coordinator)->get(route('projects.show', $this->team))->assertOk()->assertSee('Approved · 75 / 100')->assertDontSee('Test and score');
    $this->get(route('instrument-reviews.show', $i))->assertForbidden();
    $this->put(route('instrument-reviews.update', $i), ['action' => 'approve', 'scores' => fullScores()])->assertForbidden();

    $this->actingAs($this->adviser)->get(route('projects.show', $this->team))->assertOk()->assertSee('Approved · 75 / 100');
});

test('only the team\'s adviser, and only for a shared form, can review', function () {
    $draft = (function () {
        test()->actingAs(test()->member)->post(route('student.instruments.store'), ['type' => 'research']);

        return Instrument::latest('id')->firstOrFail();
    })();
    $otherAdviser = User::factory()->faculty()->create();

    $this->actingAs($this->adviser)->get(route('instrument-reviews.show', $draft))->assertForbidden();   // not shared yet
    $shared = sharedForm('usability');
    $this->actingAs($otherAdviser)->get(route('instrument-reviews.show', $shared))->assertForbidden();
    $this->put(route('instrument-reviews.update', $shared), ['action' => 'save'])->assertForbidden();
    $this->actingAs($this->member)->get(route('instrument-reviews.index'))->assertForbidden();
    $this->put(route('instrument-reviews.update', $shared), ['action' => 'approve', 'scores' => fullScores('usability')])->assertForbidden();
    expect(InstrumentReview::count())->toBe(0);
});

test('an uploaded form is reviewed by score, with nothing to tick line by line', function () {
    $this->actingAs($this->member)->post(route('student.instruments.upload'), ['type' => 'research', 'file' => UploadedFile::fake()->create('appendix-e.pdf', 50, 'application/pdf')]);
    $i = Instrument::sole();
    $this->post(route('student.instruments.share', $i));

    $this->actingAs($this->adviser)->get(route('instrument-reviews.show', $i))->assertOk()->assertSee('uploaded a finished file')->assertSee('Download appendix-e.pdf')->assertSee('ISO/IEC 25010 coverage');
    $this->put(route('instrument-reviews.update', $i), ['action' => 'approve', 'scores' => fullScores('research', 22), 'remarks' => 'Read it.'])->assertRedirect();
    expect($i->review()->first()->total)->toBe(88.0);
});

test('the adviser menu links to form reviews', function () {
    $this->actingAs($this->adviser)->get(route('dashboard'))->assertOk()->assertSee('Form Reviews');
});
