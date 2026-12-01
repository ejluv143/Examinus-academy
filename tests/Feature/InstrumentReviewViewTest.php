<?php

use App\Models\Defense;
use App\Models\Instrument;
use App\Models\PanelMember;
use App\Models\ProjectStaff;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Support\Facades\Route;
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

    $this->panelist = User::factory()->faculty()->create(['name' => 'Prof. Pia Panel']);
    $this->defense = Defense::create(['team_id' => $this->team->id, 'term_id' => $this->term->id, 'kind' => 'final', 'scheduled_at' => now()->addDays(3), 'venue' => 'Room 1']);
    PanelMember::create(['defense_id' => $this->defense->id, 'user_id' => $this->panelist->id, 'role' => 'chair']);

    $this->actingAs($this->member)->post(route('student.instruments.store'), ['type' => 'functional']);
    $this->form = Instrument::latest('id')->firstOrFail();
    $d = $this->form->data;
    $d['modules'][0]['cases'][1]['status'] = 'fail';
    $this->form->update(['data' => $d]);
    $this->post(route('student.instruments.share', $this->form));
});

function approveForm(): void
{
    test()->actingAs(test()->adviser)->put(route('instrument-reviews.update', test()->form), [
        'action' => 'approve', 'remarks' => 'Retested.', 'scores' => ['coverage' => 18, 'cases' => 20, 'results' => 25, 'documentation' => 12],
        'verification' => ['m0c1' => ['result' => 'not_confirmed', 'note' => 'It passes for me']],
    ]);
}

test('the panel member reads the score, the criteria and what the adviser tested', function () {
    approveForm();

    $this->actingAs($this->panelist)->get(route('instruments.review', $this->form))->assertOk()
        ->assertSee("Adviser's review", false)->assertSee('Dr. Ada Adviser')->assertSee('75 / 100')->assertSee('Good')->assertSee('Coverage of the functional requirements')
        ->assertSee('Retested.')->assertSee('It passes for me')->assertSee('Not confirmed')->assertSee('1 not confirmed');

    // It is for reading: the questions are asked in person at the defense.
    $this->get(route('instruments.review', $this->form))->assertDontSee('Ask why')->assertDontSee('Ask a question');
    expect(Route::has('instruments.questions.store'))->toBeFalse()->and(Route::has('instruments.questions.feed'))->toBeFalse();
    $this->post('/instruments/'.$this->form->id.'/questions', ['body' => 'Why?'])->assertNotFound();

    // On the team page the panel member reads the same score inline, without leaving the page.
    $this->get(route('projects.show', $this->team))->assertOk()->assertSee("Adviser's score 75 / 100", false)->assertSee('Test & research results');
});

test('before the adviser has scored, the review page says so', function () {
    $this->actingAs($this->panelist)->get(route('instruments.review', $this->form))->assertOk()->assertSee('Not reviewed yet')->assertSee('has not scored this form yet');
});

test('the team, the adviser and the coordinator read it too, and nobody else does', function () {
    approveForm();
    foreach ([$this->member, $this->adviser, $this->coordinator, $this->panelist] as $reader) {
        $this->actingAs($reader)->get(route('instruments.review', $this->form))->assertOk()->assertSee('75 / 100');
    }

    $stranger = User::factory()->faculty()->create();
    $otherStudent = teamWith($this->term, 2)->activeMembers()->first()->user;
    foreach ([$stranger, $otherStudent] as $outsider) {
        $this->actingAs($outsider)->get(route('instruments.review', $this->form))->assertForbidden();
    }
    auth()->logout();
    $this->get(route('instruments.review', $this->form))->assertRedirect('/login');
});

test('a form that was never shared has no review page', function () {
    $this->actingAs($this->member)->post(route('student.instruments.store'), ['type' => 'research']);
    $draft = Instrument::latest('id')->first();

    $this->actingAs($this->panelist)->get(route('instruments.review', $draft))->assertNotFound();
});
