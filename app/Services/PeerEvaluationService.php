<?php

namespace App\Services;

use App\Exceptions\RuleViolation;
use App\Models\Defense;
use App\Models\Event;
use App\Models\PeerEvaluation;
use App\Models\PeerNote;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Peer evaluation among the members of a team (docs/DESIGN.md, F11). Every member rates each of their teammates, never
 * themselves, from 1 to 5 on the criteria the coordinator set for the peer part of the grade, or with one overall
 * rating while there are none. A student reads only the ratings they gave; what they received is read by the
 * team's adviser and the coordinator alone, who use it for the peer part of the grade.
 */
class PeerEvaluationService
{
    public const SCALE = [5 => 'Excellent', 4 => 'Very good', 3 => 'Satisfactory', 2 => 'Needs improvement', 1 => 'Poor'];

    public function __construct(private CriteriaService $rubric) {}

    /**
     * The coordinator's criteria for the peer evaluation: those of the peer part of the grade, once their weights
     * add up to 100. Empty until then, and the evaluation is one overall rating.
     *
     * @return list<array{key: string, label: string, weight: float, description: ?string}>
     */
    public function criteria(): array
    {
        $kind = $this->kinds()->first();

        if ($kind === null || ! $this->rubric->isUsable($kind, 'peer')) {
            return [];
        }

        return $this->rubric->for($kind, 'peer')->map(fn ($c) => ['key' => (string) $c->id, 'label' => $c->label, 'weight' => $c->weight, 'description' => $c->description])->all();
    }

    /** The longest note a student can leave about a teammate. */
    public const NOTE_MAX = 1000;

    /** Ratings stop changing once a verdict that counts the peer evaluation is issued for the team. */
    public function isLocked(Team $team): bool
    {
        return Defense::query()->where('team_id', $team->id)->whereIn('kind', $this->kinds())->whereHas('grades')->exists();
    }

    /**
     * The ratings one member gave on the current criteria.
     *
     * @return array<int, array<string, int>> subject's member id => [criterion key ('' for the overall rating) => rating]
     */
    public function given(TeamMember $evaluator): array
    {
        return PeerEvaluation::query()->where('evaluator_id', $evaluator->id)->whereIn('criterion', $this->keys())->get()
            ->groupBy('subject_id')->map(fn (Collection $rows) => $rows->pluck('score', 'criterion')->all())->all();
    }

    /**
     * Save one member's ratings: a whole number from 1 to 5 for every active teammate, never themselves, on every
     * criterion, and an optional note about each teammate (a blank note removes the one given before). Nothing is saved
     * unless the answer is complete.
     *
     * @param  array<int|string, mixed>  $ratings  subject's member id => [criterion key => rating], or => rating when there are no criteria
     * @param  array<int|string, mixed>  $notes  subject's member id => note
     */
    public function save(TeamMember $evaluator, array $ratings, User $actor, array $notes = []): void
    {
        DB::transaction(function () use ($evaluator, $ratings, $actor, $notes) {
            $team = $evaluator->team;
            $members = $team->activeMembers()->pluck('id')->all();
            $keys = $this->keys();
            $single = $keys === [''];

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

            if (array_diff(array_keys($ratings), $teammates) !== [] || array_diff(array_keys($notes), $teammates) !== []) {
                throw new RuleViolation('You can only rate the members of your own team.');
            }

            foreach ($notes as $note) {
                if ($note !== null && (! is_string($note) || mb_strlen(trim($note)) > self::NOTE_MAX)) {
                    throw new RuleViolation('A note is text of up to '.self::NOTE_MAX.' characters.');
                }
            }

            foreach ($teammates as $memberId) {
                $entry = $ratings[$memberId] ?? null;
                $entry = $single ? ['' => $entry] : (array) $entry;

                if (array_diff(array_map('strval', array_keys($entry)), $keys) !== []) {
                    throw new RuleViolation('That criterion is not part of the peer evaluation.');
                }

                foreach ($keys as $key) {
                    $score = $entry[$key] ?? null;

                    if ($score === null || $score === '' || is_array($score)) {
                        throw new RuleViolation($single ? 'Rate every teammate.' : 'Rate every teammate on every criterion.');
                    }

                    if (! is_numeric($score) || (int) $score != $score || $score < 1 || $score > 5) {
                        throw new RuleViolation('A rating is a whole number from 1 to 5.');
                    }

                    PeerEvaluation::updateOrCreate(['evaluator_id' => $evaluator->id, 'subject_id' => $memberId, 'criterion' => $key], ['score' => (int) $score]);
                }
            }

            foreach ($teammates as $memberId) {
                $note = trim((string) ($notes[$memberId] ?? ''));
                $where = ['evaluator_id' => $evaluator->id, 'subject_id' => $memberId];
                $note === '' ? PeerNote::where($where)->delete() : PeerNote::updateOrCreate($where, ['note' => $note]);
            }

            // Ratings on other criteria are kept: they do not count while the coordinator's criteria differ, and count
            // again if those criteria return to use (their weights are back at 100%).

            // The audit log keeps that the member answered, never what they gave.
            Event::record('peer.evaluated', $team, $actor, null, ['rated' => count($teammates)]);
        });
    }

    /**
     * The notes one member left about their teammates.
     *
     * @return array<int, string> subject's member id => note
     */
    public function givenNotes(TeamMember $evaluator): array
    {
        return PeerNote::query()->where('evaluator_id', $evaluator->id)->pluck('note', 'subject_id')->all();
    }

    /**
     * What the team's members gave each other, for the adviser and the coordinator. One member's rating of another
     * is the weighted average of their ratings on the criteria (a rating counts for its criterion's weight), and it
     * counts once every criterion is rated. A student's average comes from the teammates only; a rating a student once
     * gave themselves is ignored. Points are that average on the scale of the peer part of the grade ($max). The notes
     * about a student are listed with the teammate who wrote them.
     *
     * @return array{answered: int, members: int, max: float, criteria: list<array>, rows: list<array{member: TeamMember, average: ?float, count: int, points: ?float, notes: list<array{from: string, note: string}>}>}
     */
    public function results(Team $team, float $max): array
    {
        $members = $team->activeMembers()->with('user')->orderBy('id')->get();
        $ids = $members->pluck('id');
        $weights = $this->weights();

        // "evaluator>subject" => that evaluator's rating of that subject, from 1 to 5.
        $values = PeerEvaluation::query()->whereIn('evaluator_id', $ids)->whereIn('subject_id', $ids)->whereIn('criterion', $this->keys())->get()
            ->groupBy(fn (PeerEvaluation $rating) => $rating->evaluator_id.'>'.$rating->subject_id)
            ->filter(fn (Collection $own) => $own->count() === count($weights))
            ->map(fn (Collection $own) => $own->sum(fn (PeerEvaluation $rating) => $rating->score * $weights[$rating->criterion] / 100));

        $notes = PeerNote::query()->whereIn('evaluator_id', $ids)->whereIn('subject_id', $ids)->whereColumn('evaluator_id', '!=', 'subject_id')->orderBy('evaluator_id')->get()->groupBy('subject_id');

        $rows = $members->map(function (TeamMember $member) use ($ids, $values, $max, $notes, $members) {
            $fromTeammates = $ids->reject($member->id)->map(fn (int $evaluator) => $values->get($evaluator.'>'.$member->id))->filter(fn ($value) => $value !== null);
            $average = $fromTeammates->isEmpty() ? null : (float) $fromTeammates->avg();

            return [
                'member' => $member,
                'average' => $average === null ? null : round($average, 2),
                'count' => $fromTeammates->count(),
                'points' => $average === null ? null : round($average / 5 * $max, 2),
                'notes' => $notes->get($member->id, collect())->map(fn (PeerNote $note) => ['from' => $members->firstWhere('id', $note->evaluator_id)->user->name, 'note' => $note->note])->values()->all(),
            ];
        })->all();

        return [
            // A member has answered once they rated every teammate.
            'answered' => $ids->filter(fn (int $evaluator) => $ids->reject($evaluator)->every(fn (int $subject) => $values->has($evaluator.'>'.$subject)))->count(),
            'members' => $members->count(),
            'max' => $max,
            'criteria' => $this->criteria(),
            'rows' => $rows,
        ];
    }

    /** Defense kinds whose grade has a peer part. @return Collection<int, string> */
    private function kinds(): Collection
    {
        return collect(config('grading.kinds'))->filter(fn (array $kind) => collect($kind['parts'])->contains('key', 'peer'))->keys();
    }

    /** What each criterion counts for, in percent: the coordinator's criteria, or the one overall rating (''). @return array<string, float> */
    private function weights(): array
    {
        $weights = array_column($this->criteria(), 'weight', 'key');

        return $weights === [] ? ['' => 100.0] : $weights;
    }

    /** The criterion keys an answer has, as stored: PHP turns numeric array keys into integers. @return list<string> */
    private function keys(): array
    {
        return array_map('strval', array_keys($this->weights()));
    }
}
