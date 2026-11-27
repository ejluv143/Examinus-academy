<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\Journal;
use App\Models\TeamMember;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class JournalService
{
    /** How many weeks back a member may still write an entry (this week included). */
    public const WEEKS_BACK = 4;

    /** The Monday of the week that contains $date. */
    public function weekStart(\DateTimeInterface|string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date)->startOfWeek()->startOfDay();
    }

    /** @return list<CarbonImmutable> newest first */
    public function selectableWeeks(): array
    {
        $thisWeek = $this->weekStart(now());

        return array_map(fn (int $i) => $thisWeek->subWeeks($i), range(0, self::WEEKS_BACK - 1));
    }

    /** The team's adviser acknowledges an entry; from then on the author can no longer change it. */
    public function acknowledge(Journal $journal, User $adviser): Journal
    {
        $project = $journal->member->team->project;

        if (! $project || ! $project->isAdvisedBy($adviser)) {
            throw new RuleViolation('You can only acknowledge journals of the teams you advise.');
        }

        if ($journal->isLocked()) {
            return $journal;
        }

        $journal->update(['adviser_ack_at' => now()]);
        Event::record('journal.acknowledged', $journal, $adviser, null, ['week_of' => $journal->week_of->toDateString()]);

        return $journal;
    }

    /** Creates the entry for the week, or updates it while the adviser has not acknowledged it. */
    public function save(TeamMember $member, string $weekOf, string $body, float $hours, User $actor): Journal
    {
        $week = $this->weekStart($weekOf);

        if (! in_array($week->toDateString(), array_map(fn ($w) => $w->toDateString(), $this->selectableWeeks()), true)) {
            throw new RuleViolation('You can write an entry for this week or the '.(self::WEEKS_BACK - 1).' weeks before it.');
        }

        return DB::transaction(function () use ($member, $week, $body, $hours, $actor) {
            $journal = Journal::query()->lockForUpdate()
                ->where('team_member_id', $member->id)->whereDate('week_of', $week)->first();

            if ($journal?->isLocked()) {
                throw new RuleViolation('Your adviser already acknowledged this entry, so it can no longer be changed.');
            }

            $before = $journal?->only(['body', 'hours']);
            $journal ??= new Journal(['team_member_id' => $member->id, 'week_of' => $week]);
            $journal->fill(['body' => trim($body), 'hours' => $hours])->save();

            Event::record($before ? 'journal.updated' : 'journal.written', $journal, $actor, $before, [
                'week_of' => $week->toDateString(), 'hours' => $hours,
            ]);

            return $journal;
        });
    }
}
