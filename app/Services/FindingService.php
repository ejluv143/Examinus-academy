<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Finding;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Findings and corrective actions recorded during a defense review (SIC Capstone Project Review Guide, section 8). */
class FindingService
{
    public function add(Defense $defense, User $user, ?string $characteristic, string $finding, string $severity, string $action): Finding
    {
        if (! array_key_exists($severity, Finding::SEVERITIES)) {
            throw new RuleViolation('Choose minor, major or critical.');
        }

        if (trim($finding) === '' || trim($action) === '') {
            throw new RuleViolation('Describe the finding and the corrective action required.');
        }

        return DB::transaction(function () use ($defense, $user, $characteristic, $finding, $severity, $action) {
            $record = Finding::create([
                'defense_id' => $defense->id, 'raised_by' => $user->id, 'characteristic' => filled($characteristic) ? trim($characteristic) : null,
                'finding' => trim($finding), 'severity' => $severity, 'corrective_action' => trim($action), 'status' => 'open',
            ]);
            Event::record('finding.added', $defense, $user, null, ['severity' => $severity, 'finding' => $record->finding]);

            return $record;
        });
    }

    /** Correct a finding that is still open. Only the person who raised it may change it; the change is logged with the old and new text. */
    public function update(Finding $finding, User $user, ?string $characteristic, string $text, string $severity, string $action): Finding
    {
        if (! $finding->isOpen()) {
            throw new RuleViolation('A verified finding can no longer be edited.');
        }

        if ($finding->raised_by !== $user->id) {
            throw new RuleViolation('Only the person who raised a finding can edit it.');
        }

        if (! array_key_exists($severity, Finding::SEVERITIES)) {
            throw new RuleViolation('Choose minor, major or critical.');
        }

        if (trim($text) === '' || trim($action) === '') {
            throw new RuleViolation('Describe the finding and the corrective action required.');
        }

        return DB::transaction(function () use ($finding, $user, $characteristic, $text, $severity, $action) {
            $before = $finding->only(['characteristic', 'severity', 'finding', 'corrective_action']);
            $finding->update([
                'characteristic' => filled($characteristic) ? trim($characteristic) : null,
                'severity' => $severity, 'finding' => trim($text), 'corrective_action' => trim($action),
            ]);
            Event::record('finding.updated', $finding->defense, $user, $before, $finding->only(['characteristic', 'severity', 'finding', 'corrective_action']));

            return $finding;
        });
    }

    /** Mark a finding as dealt with and checked. */
    public function verify(Finding $finding, User $user): Finding
    {
        if (! $finding->isOpen()) {
            return $finding;
        }

        return DB::transaction(function () use ($finding, $user) {
            $finding->update(['status' => 'verified', 'verified_by' => $user->id, 'verified_at' => now()]);
            Event::record('finding.verified', $finding->defense, $user, null, ['severity' => $finding->severity, 'finding' => $finding->finding]);

            return $finding;
        });
    }
}
