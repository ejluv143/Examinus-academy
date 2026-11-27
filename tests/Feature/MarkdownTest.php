<?php

use App\Models\User;
use App\Services\ProjectService;
use App\Support\Markdown;

test('markdown becomes html', function () {
    $html = (string) Markdown::html("# Title\n\n- one\n- two\n\n**bold** text");

    expect($html)->toContain('<h1>Title</h1>')->toContain('<li>one</li>')->toContain('<strong>bold</strong>');
});

test('raw html and unsafe links are stripped', function () {
    $html = (string) Markdown::html("<script>alert(1)</script><img src=x onerror=alert(1)>\n\n[click](javascript:alert(1))");

    expect($html)->not->toContain('<script')->not->toContain('<img')->not->toContain('onerror')->not->toContain('javascript:');
});

test('single line breaks are kept', function () {
    expect((string) Markdown::html("line one\nline two"))->toContain('line one<br>');
});

test('the project detail page renders the proposal as safe html', function () {
    $term = openTerm();
    $team = teamWith($term, 3);
    $project = app(ProjectService::class)->forTeam($team);
    $project->update(['title' => 'T', 'category' => 'web', 'scope' => "## Scope\n\n- farms <script>alert(1)</script>", 'limitations' => 'l', 'plan' => 'p']);

    $this->actingAs(User::factory()->coordinator()->create())->get(route('projects.show', $team))
        ->assertOk()->assertSee('<h2>Scope</h2>', false)->assertSee('<li>farms', false)->assertDontSee('<script>alert(1)', false);
});

test('a journal entry is returned as safe html through the api', function () {
    $term = openTerm();
    $team = teamWith($term, 2);
    $this->actingAs($team->activeMembers()->first()->user);

    gql('mutation($w: Date!) { saveJournal(weekOf: $w, body: "Did **a lot** <script>x</script> this week", hours: 3) { id } }', ['w' => now()->startOfWeek()->toDateString()]);
    $html = gql('{ journal { entries { bodyHtml } } }')->json('data.journal.entries.0.bodyHtml');

    expect($html)->toContain('<strong>a lot</strong>')->not->toContain('<script');
});
