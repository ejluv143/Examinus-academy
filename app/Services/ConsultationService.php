<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Consultation;
use App\Models\ConsultationAttendance;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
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
        return $project->consultations()->counted()->whereBetween('held_on', [$date->copy()->startOfMonth()->toDateString(), $date->copy()->endOfMonth()->toDateString()])->count();
    }

    // ---- Consultations the team runs itself: the server stamps the start and the end -------------------------

    /** The session this project's team has open right now, if any. */
    public function liveFor(Project $project): ?Consultation
    {
        return $project->consultations()->whereNotNull('started_at')->whereNull('ended_at')->with('attendances')->first();
    }

    /**
     * A member presses Start. The clock starts now, the starter is marked present, and so is anyone else they tick.
     *
     * @param  list<int>  $presentMemberIds  team_members.id of other students who are already there
     */
    public function start(Team $team, User $student, ?string $topic = null, array $presentMemberIds = []): Consultation
    {
        $this->authorizeMember($team, $student);
        $project = $team->project ?? throw new RuleViolation('Your team has no project yet.');
        $adviser = $project->staff()->where('type', 'adviser')->first()?->user_id
            ?? throw new RuleViolation('Your team needs an adviser before you can record a consultation. Ask your coordinator.');

        return DB::transaction(function () use ($team, $project, $student, $topic, $presentMemberIds, $adviser) {
            // One open session per team: lock the project row so two members cannot start at the same moment.
            Project::query()->whereKey($project->id)->lockForUpdate()->first();
            if ($this->liveFor($project)) {
                throw new RuleViolation('A consultation is already running for your team. End it before starting another.');
            }

            $now = now();
            $consultation = Consultation::create([
                'project_id' => $project->id,
                'adviser_id' => $adviser,
                'held_on' => $now->copy()->timezone(config('academy.timezone'))->toDateString(),
                'started_at' => $now,
                'topic' => $topic !== null && trim($topic) !== '' ? mb_substr(trim($topic), 0, 160) : null,
                'started_by' => $student->id,
            ]);

            $starter = $team->memberFor($student);
            $ids = $team->activeMembers()->whereIn('id', array_merge([$starter->id], $presentMemberIds))->pluck('id');
            foreach ($ids as $id) {
                ConsultationAttendance::create(['consultation_id' => $consultation->id, 'team_member_id' => $id, 'marked_by' => $student->id, 'checked_in_at' => $now]);
            }

            Event::record('consultation.started', $project, $student, null, ['consultation' => $consultation->id, 'present' => $ids->count()]);

            return $consultation;
        });
    }

    /** Mark a team member present while the session is open (any member can mark any member). */
    public function markPresent(Consultation $consultation, User $actor, string $memberId): void
    {
        $team = $this->liveTeam($consultation, $actor);
        $member = $team->activeMembers()->whereKey($memberId)->first() ?? throw new RuleViolation('That student is not in your team.');

        ConsultationAttendance::firstOrCreate(
            ['consultation_id' => $consultation->id, 'team_member_id' => $member->id],
            ['marked_by' => $actor->id, 'checked_in_at' => now()],
        );
    }

    /** Take a mistaken "present" back. The student who started the session always stays. */
    public function markAbsent(Consultation $consultation, User $actor, string $memberId): void
    {
        $team = $this->liveTeam($consultation, $actor);
        $starterMember = $consultation->started_by ? $team->activeMembers()->where('user_id', $consultation->started_by)->first() : null;

        if ($starterMember && $starterMember->id === $memberId) {
            throw new RuleViolation('The student who started the consultation is always counted as present.');
        }

        $consultation->attendances()->where('team_member_id', $memberId)->delete();
    }

    /** A member presses End. The end time is now; who was present is fixed from the check-ins. */
    public function end(Consultation $consultation, User $actor, ?string $notes = null): Consultation
    {
        $team = $this->liveTeam($consultation, $actor);

        return DB::transaction(function () use ($consultation, $actor, $notes, $team) {
            $consultation->forceFill([
                'ended_at' => now(),
                'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : null,
                'attendee_ids' => $consultation->attendances()->pluck('team_member_id')->all(),
            ])->save();

            Event::record('consultation.ended', $team->project, $actor, null, ['consultation' => $consultation->id, 'minutes' => $consultation->durationMinutes(), 'present' => count($consultation->attendee_ids)]);

            return $consultation;
        });
    }

    /** Throw away a session that was started by mistake. Nothing is counted or exported. */
    public function cancel(Consultation $consultation, User $actor): void
    {
        $team = $this->liveTeam($consultation, $actor);

        DB::transaction(function () use ($consultation, $actor, $team) {
            Event::record('consultation.cancelled', $team->project, $actor, null, ['consultation' => $consultation->id]);
            $consultation->delete();
        });
    }

    private function authorizeMember(Team $team, User $student): void
    {
        if (! $team->hasMember($student)) {
            throw new RuleViolation('Only members of the team can record a consultation.');
        }
    }

    /** The team of an open session, after checking the actor belongs to it. */
    private function liveTeam(Consultation $consultation, User $actor): Team
    {
        if (! $consultation->isLive()) {
            throw new RuleViolation('This consultation has already ended.');
        }

        $team = $consultation->project->team;
        $this->authorizeMember($team, $actor);

        return $team;
    }
}
