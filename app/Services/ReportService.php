<?php

namespace App\Services;

use App\Enums\Deliverable;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Approval;
use App\Models\Comment;
use App\Models\Consultation;
use App\Models\Defense;
use App\Models\Finding;
use App\Models\Grade;
use App\Models\Journal;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use Illuminate\Support\Collection;

/** The numbers behind the coordinator's reports, for one term. Everything is read from real records. */
class ReportService
{
    public function __construct(private ConsultationService $consultations, private PanelService $panels, private ApprovalService $approvals) {}

    /** Teams of the term with what the reports need. @return Collection<int, Team> */
    public function teams(Term $term): Collection
    {
        return Team::query()->where('term_id', $term->id)->with(['activeMembers.user', 'project.staff.user', 'project.documents'])->orderBy('alias')->get();
    }

    public function build(Term $term): array
    {
        $teams = $this->teams($term);
        $projects = $teams->pluck('project')->filter();
        $defenses = Defense::query()->whereHas('team', fn ($q) => $q->where('term_id', $term->id))->with(['grades', 'findings', 'approval', 'team.project', 'panel'])->get();
        $grades = $defenses->flatMap->grades;

        return [
            'summary' => $this->summary($teams, $projects, $defenses, $grades),
            'verdicts' => $this->verdicts($grades),
            'components' => $this->components($grades),
            'categories' => $this->categories($teams, $defenses),
            'statuses' => $this->statuses($teams),
            'deliverables' => $this->deliverables($teams),
            'faculty' => $this->faculty($term, $teams),
            'compliance' => $this->compliance($teams, $defenses),
            'upcoming' => $defenses->filter(fn (Defense $d) => $d->scheduled_at->isFuture() && $d->scheduled_at->lt(now()->addDays(14)))->sortBy('scheduled_at')->values(),
        ];
    }

    private function summary(Collection $teams, Collection $projects, Collection $defenses, Collection $grades): array
    {
        return [
            'teams' => $teams->count(),
            'students' => $teams->sum(fn (Team $t) => $t->activeMembers->count()),
            'submitted' => $projects->where('status', '!=', ProjectStatus::Draft)->count(),
            'defenses' => $defenses->count(),
            'verdicts' => $defenses->filter->isIssued()->count(),
            'approved' => $defenses->filter(fn (Defense $d) => $d->approval !== null)->count(),
        ];
    }

    /** Students per verdict and the mean total, by kind. */
    private function verdicts(Collection $grades): array
    {
        return collect(config('grading.kinds'))->map(function ($kind, $key) use ($grades) {
            $own = $grades->where('kind', $key);

            return [
                'label' => $kind['label'], 'rule' => $kind['rule'], 'total' => $own->count(), 'mean' => $own->isEmpty() ? null : round($own->avg('total'), 2),
                'bands' => collect($kind['bands'])->map(fn ($b) => ['verdict' => $b[1], 'count' => $own->where('verdict', $b[1])->count()])->all(),
            ];
        })->all();
    }

    /** The mean of each scored part against its weight, by kind. */
    private function components(Collection $grades): array
    {
        return collect(config('grading.kinds'))->map(function ($kind, $key) use ($grades) {
            $own = $grades->where('kind', $key);

            return ['label' => $kind['label'], 'parts' => collect($kind['parts'])->map(fn ($p) => [
                'label' => $p['label'], 'max' => $p['max'],
                'mean' => $own->isEmpty() ? null : round($own->avg(fn (Grade $g) => $g->components[$p['key']] ?? 0), 2),
            ])->all()];
        })->all();
    }

    /** Teams, mean final score and finished approval sheets for each project category of the guidelines. */
    private function categories(Collection $teams, Collection $defenses): array
    {
        return collect(ProjectCategory::cases())->map(function (ProjectCategory $c) use ($teams, $defenses) {
            $own = $teams->filter(fn (Team $t) => $t->project?->category === $c);
            $final = $defenses->where('kind', 'final')->filter(fn (Defense $d) => $own->contains('id', $d->team_id));

            return [
                'label' => $c->label(), 'teams' => $own->count(),
                'mean' => $final->flatMap->grades->isEmpty() ? null : round($final->flatMap->grades->avg('total'), 2),
                'approved' => $final->filter(fn (Defense $d) => $d->approval !== null)->count(),
            ];
        })->filter(fn ($row) => $row['teams'] > 0)->values()->all();
    }

    private function statuses(Collection $teams): array
    {
        return collect(ProjectStatus::cases())->map(fn (ProjectStatus $s) => [
            'label' => $s->label(), 'value' => $s->value,
            'count' => $teams->filter(fn (Team $t) => ($t->project?->status ?? ProjectStatus::Draft) === $s)->count(),
        ])->all();
    }

    /** For each file deliverable, how many teams have uploaded something. */
    private function deliverables(Collection $teams): array
    {
        return collect(Deliverable::uploads())->map(fn (Deliverable $d) => [
            'code' => $d->value, 'title' => $d->title(),
            'count' => $teams->filter(fn (Team $t) => $t->project?->documents->contains(fn ($doc) => $doc->deliverable === $d))->count(),
        ])->all();
    }

    /** Each faculty member's advising, panel and consultation load. */
    private function faculty(Term $term, Collection $teams): array
    {
        return User::query()->where('role', UserRole::Faculty->value)->orderBy('name')->get()->map(function (User $u) use ($term, $teams) {
            $advised = $teams->filter(fn (Team $t) => $t->project?->isAdvisedBy($u));
            $onTrack = $advised->filter(fn (Team $t) => $t->project && $this->consultations->countInMonth($t->project, now()) >= Consultation::PER_MONTH)->count();

            return ['name' => $u->name, 'advised' => $advised->count(), 'panels' => $this->panels->load($u, $term->id), 'max' => config('academy.panel_max_load'), 'onTrack' => $onTrack];
        })->all();
    }

    /** What the guidelines ask of teams and advisers, and how many keep to it. */
    private function compliance(Collection $teams, Collection $defenses): array
    {
        $members = $teams->flatMap->activeMembers;
        $weekStart = now()->startOfWeek();
        $withEntry = $members->isEmpty() ? 0 : Journal::query()->whereIn('team_member_id', $members->pluck('id'))->whereDate('week_of', $weekStart)->distinct('team_member_id')->count('team_member_id');
        $withAdviser = $teams->filter(fn (Team $t) => $t->project?->staff->contains('type', 'adviser'));
        $projectIds = $teams->pluck('project.id')->filter();

        return [
            'journals' => ['done' => $withEntry, 'total' => $members->count()],
            'consultations' => ['done' => $withAdviser->filter(fn (Team $t) => $this->consultations->countInMonth($t->project, now()) >= Consultation::PER_MONTH)->count(), 'total' => $withAdviser->count()],
            'advisers' => ['done' => $withAdviser->count(), 'total' => $teams->count()],
            'openComments' => $projectIds->isEmpty() ? 0 : Comment::query()->whereHas('version.document', fn ($q) => $q->whereIn('project_id', $projectIds))->whereNull('parent_id')->where('status', 'open')->count(),
            'criticalFindings' => Finding::query()->whereIn('defense_id', $defenses->pluck('id'))->where('severity', 'critical')->where('status', 'open')->count(),
            'approvalsWaiting' => $defenses->filter(fn (Defense $d) => $d->isIssued() && $d->approval === null && $this->approvals->state($d)['eligible'])->count(),
        ];
    }
}
