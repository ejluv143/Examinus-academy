<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PeerEvaluation;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Peer evaluation among the members of a team (docs/DESIGN.md, F11). Every member rates each of their teammates, never
 * themselves, from 1 to 5. A student reads only the ratings they gave; what they received is read by the team's
 * adviser and the coordinator alone, who use it for the peer part of the grade.
 */
class PeerEvaluationService
{
    public const SCALE = [5 => 'Excellent', 4 => 'Very good', 3 => 'Satisfactory', 2 => 'Needs improvement', 1 => 'Poor'];

    /** Ratings stop changing once a verdict that counts the peer evaluation is issued for the team. */
    public function isLocked(Team $team): bool
    {
        $kinds = collect(config('grading.kinds'))->filter(fn (array $kind) => collect($kind['parts'])->contains('key', 'peer'))->keys();

        return Defense::query()->where('team_id', $team->id)->whereIn('kind', $kinds)->whereHas('grades')->exists();
    }

    /**
     * The ratings one member gave.
     *
     * @return array<int, int> subject's member id => rating
     */
    public function given(TeamMember $evaluator): array
    {
        return PeerEvaluation::query()->where('evaluator_id', $evaluator->id)->pluck('score', 'subject_id')->all();
    }

    /**
     * Save one member's ratings: a whole number from 1 to 5 for every active teammate, never themselves.
     *
     * @param  array<int|string, mixed>  $ratings  subject's member id => rating
     */
    public function save(TeamMember $evaluator, array $ratings, User $actor): void
    {
        DB::transaction(function () use ($evaluator, $ratings, $actor) {
            $team = $evaluator->team;
            $members = $team->activeMembers()->pluck('id')->all();

            if (! in_array($evaluator->id, $members, true)) {
                throw new RuleViolation('You are no longer on this team.');
            }

            if ($this->isLocked($team)) {
                throw new RuleViolation('The verdict was already issued, so the peer evaluation can no longer change.');
            }

            if (array_key_exists($evaluator->id, $ratings)) {
                throw new RuleViolation('You cannot rate yourself. Your teammates rate you.');
            }

            $teammates = array_values(array_diff($members, [$evaluator->id]));

            if (array_diff(array_keys($ratings), $teammates) !== []) {
                throw new RuleViolation('You can only rate the members of your own team.');
            }

            foreach ($teammates as $memberId) {
                $score = $ratings[$memberId] ?? null;

                if ($score === null || $score === '') {
                    throw new RuleViolation('Rate every teammate.');
                }

                if (! is_numeric($score) || (int) $score != $score || $score < 1 || $score > 5) {
                    throw new RuleViolation('A rating is a whole number from 1 to 5.');
                }

                PeerEvaluation::updateOrCreate(['evaluator_id' => $evaluator->id, 'subject_id' => $memberId], ['score' => (int) $score]);
            }

            // The audit log keeps that the member answered, never what they gave.
            Event::record('peer.evaluated', $team, $actor, null, ['rated' => count($teammates)]);
        });
    }

    /**
     * What the team's members gave each other, for the adviser and the coordinator. A student's average is made of
     * the ratings their teammates gave; a rating a student once gave themselves is ignored. Points are that average on the
     * scale of the peer part of the grade ($max).
     *
     * @return array{answered: int, members: int, max: float, rows: list<array{member: TeamMember, average: ?float, count: int, points: ?float}>}
     */
    public function results(Team $team, float $max): array
    {
        $members = $team->activeMembers()->with('user')->orderBy('id')->get();
        $ids = $members->pluck('id');
        $ratings = PeerEvaluation::query()->whereIn('evaluator_id', $ids)->whereIn('subject_id', $ids)->get();

        $rows = $members->map(function (TeamMember $member) use ($ratings, $max) {
            $received = $ratings->where('subject_id', $member->id);
            $fromTeammates = $received->where('evaluator_id', '!=', $member->id);
            $average = $fromTeammates->isEmpty() ? null : (float) $fromTeammates->avg('score');

            return [
                'member' => $member,
                'average' => $average === null ? null : round($average, 2),
                'count' => $fromTeammates->count(),
                'points' => $average === null ? null : round($average / 5 * $max, 2),
            ];
        })->all();

        return ['answered' => $ratings->unique('evaluator_id')->count(), 'members' => $members->count(), 'max' => $max, 'rows' => $rows];
    }
}
