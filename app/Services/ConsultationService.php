<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Consultation;
use App\Models\Event;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ConsultationService
{
    /** @param list<int> $attendeeIds team_members.id of the students who came */
    public function log(Project $project, User $adviser, string $heldOn, string $notes, array $attendeeIds = []): Consultation
    {
        if (! $project->isAdvisedBy($adviser)) {
            throw new RuleViolation('You can only log consultations for the teams you advise.');
        }

        $notes = trim($notes);
        if ($notes === '') {
            throw new RuleViolation('Write a few notes about the meeting.');
        }

        if (now()->lt($heldOn)) {
            throw new RuleViolation('A consultation cannot be dated in the future.');
        }

        $valid = $project->team->activeMembers()->whereIn('id', $attendeeIds)->pluck('id')->all();

        return DB::transaction(function () use ($project, $adviser, $heldOn, $notes, $valid) {
            $consultation = Consultation::create(['project_id' => $project->id, 'adviser_id' => $adviser->id, 'held_on' => $heldOn, 'notes' => $notes, 'attendee_ids' => $valid]);
            Event::record('consultation.logged', $project, $adviser, null, ['held_on' => $heldOn, 'attendees' => count($valid)]);

            return $consultation;
        });
    }

    /** How many consultations of this project fall in the month of $date. */
    public function countInMonth(Project $project, CarbonInterface $date): int
    {
        return $project->consultations()->whereBetween('held_on', [$date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString()])->count();
    }
}
