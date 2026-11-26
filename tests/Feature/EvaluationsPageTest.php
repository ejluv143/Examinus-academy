<?php

use App\Models\User;
use App\Support\SampleEvaluation;

test('guests are sent to login', function () {
    $this->get('/evaluations')->assertRedirect('/login');
});

test('signed-in users see the evaluation page built on the SIC components', function () {
    $user = User::factory()->coordinator()->create();

    $this->actingAs($user)
        ->get('/evaluations')
        ->assertOk()
        ->assertSee('Defense Evaluation')
        ->assertSee('CP-2026-042')
        ->assertSee('Sample data')
        ->assertSee('Capstone Final Defense Evaluation Form', false)
        ->assertDontSee('ABET')
        ->assertDontSee('Grade Equivalent');
});

test('the score components and weights follow the guidelines', function () {
    $stages = SampleEvaluation::config()['stages'];

    $final = collect($stages['final']['parts']);
    expect($final->pluck('max')->all())->toBe([60, 20, 20])
        ->and($final->sum('max'))->toBe(100);

    $proposal = collect($stages['proposal']['parts']);
    expect($proposal->pluck('max')->all())->toBe([60, 30, 10])
        ->and($proposal->sum('max'))->toBe(100);

    expect(array_column($stages['final']['bands'], 0))->toBe([70, 65, 0])
        ->and(array_column($stages['proposal']['bands'], 0))->toBe([86, 70, 0]);
});

test('every sample score is within its maximum', function () {
    $cfg = SampleEvaluation::config();

    foreach (['final', 'proposal'] as $stage) {
        foreach ($cfg['stages'][$stage]['parts'] as $part) {
            if ($part['by'] !== 'panel') {
                continue;
            }
            $sources = array_merge([$cfg['mine'][$stage]], array_map(fn ($o) => $o[$stage], $cfg['others']));
            foreach ($sources as $src) {
                foreach ((array) $src[$part['key']] as $score) {
                    expect($score)->toBeLessThanOrEqual($part['max'])->toBeGreaterThanOrEqual(0);
                }
            }
        }
    }
});
