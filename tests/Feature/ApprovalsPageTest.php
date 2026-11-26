<?php

use App\Models\User;
use App\Support\SampleApprovals;

test('guests are sent to login', function () {
    $this->get('/approvals')->assertRedirect('/login');
});

test('signed-in users see the approvals screen built on the SIC approval sheet', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/approvals')
        ->assertOk()
        ->assertSee('Approvals and Signatures')
        ->assertSee('Approval Sheet Signatures')
        ->assertSee('Research Facilitator')
        ->assertSee('Program Head, BSIT')
        ->assertSee('Sample data')
        ->assertDontSee('ABET')
        ->assertDontSee('Turnitin')
        ->assertDontSee('DSpace')
        ->assertDontSee('PKI');
});

test('the signature chain follows Appendix G', function () {
    $chain = SampleApprovals::chain();

    expect(array_column($chain, 1))->toBe(['Adviser', 'ITSO Manager', 'Research Facilitator', 'Chairman', 'Member', 'Member', 'Program Head, BSIT'])
        ->and(array_values(array_unique(array_column($chain, 0))))->toBe(['Recommended', 'Approved by the committee', 'Accepted and approved']);
});

test('the adviser and the panel are different people in the sample data', function () {
    $adviser = SampleApprovals::dossier()['adviser'];
    $panel = array_column(array_filter(SampleApprovals::chain(), fn ($s) => in_array($s[1], ['Chairman', 'Member'], true)), 2);

    expect($panel)->not->toContain($adviser);
});

test('a proposal approved with revisions only shows verified or ready revisions', function () {
    foreach (SampleApprovals::revisions() as $revision) {
        expect($revision[1])->toBeIn(['done', 'ready']);
    }
});

test('the sidebar links to approvals', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)->get('/approvals')->assertSee(route('approvals.index'), false);
});
