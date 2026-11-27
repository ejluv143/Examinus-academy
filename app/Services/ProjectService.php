<?php

namespace App\Services;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\TeamRole;
use App\Enums\UserRole;
use App\Exceptions\RuleViolation;
use App\Models\Event;
use App\Models\Project;
use App\Models\ProjectStaff;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ProjectService
{
    /** Every team has one project record, created empty as a draft. */
    public function forTeam(Team $team): Project
    {
        return Project::firstOrCreate(
            ['team_id' => $team->id],
            ['term_id' => $team->term_id, 'status' => ProjectStatus::Draft],
        );
    }

    /**
     * @param  array{title?: ?string, category?: ?string, scope?: ?string, limitations?: ?string, plan?: ?string}  $data
     */
    public function saveDraft(Project $project, array $data, ?User $adviser, User $actor): Project
    {
        return DB::transaction(function () use ($project, $data, $adviser, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);

            if (! $project->status->isEditable()) {
                throw new RuleViolation('This proposal was submitted and is locked while it is reviewed.');
            }

            $before = $project->only(['title', 'category', 'scope', 'limitations', 'plan']);
            $project->fill([
                'title' => $data['title'] ?? null,
                'category' => isset($data['category']) ? ProjectCategory::from($data['category']) : null,
                'scope' => $data['scope'] ?? null,
                'limitations' => $data['limitations'] ?? null,
                'plan' => $data['plan'] ?? null,
            ])->save();

            Event::record('project.saved', $project, $actor, $this->plain($before), $this->plain($project->only(['title', 'category', 'scope', 'limitations', 'plan'])));

            $this->setAdviser($project, $adviser, $actor);

            return $project;
        });
    }

    public function submit(Project $project, User $actor): Project
    {
        return DB::transaction(function () use ($project, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);
            $team = $project->team;

            $member = $team->memberFor($actor);
            if (! $member || $member->role !== TeamRole::ProjectManager) {
                throw new RuleViolation('Only the Project Manager can submit the proposal.');
            }

            if (! $project->status->isEditable()) {
                throw new RuleViolation('This proposal was already submitted.');
            }

            if ($team->activeMembers()->count() < Team::MIN_TO_PROPOSE) {
                throw new RuleViolation('A team needs at least '.Team::MIN_TO_PROPOSE.' members before it can submit a proposal.');
            }

            if (! $project->isComplete()) {
                throw new RuleViolation('Fill in the title, category, scope, limitations and plan before submitting.');
            }

            if (! $project->adviser()) {
                throw new RuleViolation('Choose an adviser before submitting.');
            }

            $project->update([
                'review_note' => null,
                'status' => ProjectStatus::Proposed,
                'submitted_at' => now(),
                'code' => $project->code ?? $this->nextCode(),
            ]);

            Event::record('project.submitted', $project, $actor, ['status' => ProjectStatus::Draft->value], ['status' => ProjectStatus::Proposed->value, 'code' => $project->code]);

            return $project;
        });
    }

    /** The adviser approves a submitted proposal. */
    public function approve(Project $project, User $adviser): Project
    {
        return $this->decide($project, $adviser, ProjectStatus::ApprovedByAdviser, null, 'project.approved');
    }

    /** The adviser sends a submitted proposal back with a reason; the team may edit and resubmit. */
    public function requestRevision(Project $project, User $adviser, string $note): Project
    {
        $note = trim($note);
        if (mb_strlen($note) < 5) {
            throw new RuleViolation('Tell the team what to change (at least a few words).');
        }

        return $this->decide($project, $adviser, ProjectStatus::RevisionRequested, $note, 'project.revision_requested');
    }

    private function decide(Project $project, User $adviser, ProjectStatus $to, ?string $note, string $event): Project
    {
        return DB::transaction(function () use ($project, $adviser, $to, $note, $event) {
            $project = Project::query()->lockForUpdate()->findOrFail($project->id);

            if (! $project->isAdvisedBy($adviser)) {
                throw new RuleViolation('Only the team\'s adviser can decide on its proposal.');
            }

            if ($project->status !== ProjectStatus::Proposed) {
                throw new RuleViolation('There is no submitted proposal waiting for a decision.');
            }

            $project->update(['status' => $to, 'review_note' => $note]);
            Event::record($event, $project, $adviser, ['status' => ProjectStatus::Proposed->value], ['status' => $to->value, 'note' => $note]);

            return $project;
        });
    }

    /** A coordinator sets or replaces a team's adviser at any stage, even after the proposal is submitted. */
    public function assignAdviser(Team $team, ?User $adviser, User $actor): Project
    {
        return DB::transaction(function () use ($team, $adviser, $actor) {
            $project = Project::query()->lockForUpdate()->findOrFail($this->forTeam($team)->id);
            $this->setAdviser($project, $adviser, $actor);

            return $project;
        });
    }

    private function setAdviser(Project $project, ?User $adviser, User $actor): void
    {
        $current = $project->adviser();

        if ($adviser && $adviser->role !== UserRole::Faculty) {
            throw new RuleViolation('The adviser must be a faculty member.');
        }

        if ($current?->id === $adviser?->id) {
            return;
        }

        $project->staff()->where('type', 'adviser')->delete();

        if ($adviser) {
            ProjectStaff::create(['project_id' => $project->id, 'user_id' => $adviser->id, 'type' => 'adviser']);
        }

        Event::record('project.adviser_chosen', $project, $actor, ['adviser_id' => $current?->id], ['adviser_id' => $adviser?->id]);
    }

    /** CP-2026-001, counting up within the year. */
    private function nextCode(): string
    {
        $prefix = 'CP-'.now()->year.'-';
        $last = Project::query()->where('code', 'like', $prefix.'%')->orderByDesc('code')->value('code');
        $next = $last ? ((int) substr($last, -3)) + 1 : 1;

        return $prefix.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
    }

    /** Enums and dates to plain values for the audit log. */
    private function plain(array $values): array
    {
        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $values);
    }
}
