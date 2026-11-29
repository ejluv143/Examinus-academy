<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Enums\ProjectStatus;
use App\Enums\UserRole;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Services\ConsultationService;
use App\Support\FacultyMode;
use Illuminate\Http\Request;

/** One entry point: students go to their dashboard, staff to the overview of the teams they may see. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        if ($user->isStudent()) {
            return redirect()->route('student.dashboard');
        }

        if ($user->isSuperAdmin()) {
            return redirect()->route('super-admin.dashboard');
        }

        if ($user->hasRole(UserRole::Faculty) && FacultyMode::isPanel($user)) {
            return app(Panel\DashboardController::class)($request);
        }

        if ($user->hasRole(UserRole::Faculty)) {
            return app(Adviser\DashboardController::class)($request, app(ConsultationService::class));
        }

        $term = Term::current();
        $teams = $term
            ? Team::query()->where('term_id', $term->id)->with(['activeMembers', 'project.staff.user', 'project.documents'])->orderBy('alias')->get()
                ->filter(fn (Team $t) => $user->can('view', $t))->values()
            : collect();

        $canAssign = $user->hasPermission(Permission::AdvisersAssign);
        $status = fn (Team $t) => $t->project?->status ?? ProjectStatus::Draft;
        $adviserOf = fn (Team $t) => $t->project?->staff->firstWhere('type', 'adviser');

        // What needs the coordinator's attention, most pressing first.
        $needs = collect();
        foreach ($teams as $t) {
            if ($canAssign && ! $adviserOf($t)) {
                $needs->push(['team' => $t, 'rank' => 1, 'dot' => 'bg-error', 'reason' => 'No adviser yet', 'icon' => 'person_off', 'action' => 'Assign adviser', 'href' => route('advisers.index')]);
            }
            if ($status($t) === ProjectStatus::Proposed) {
                $needs->push(['team' => $t, 'rank' => 2, 'dot' => 'bg-tertiary', 'reason' => 'Proposal submitted, waiting for the adviser', 'icon' => 'pending_actions', 'action' => 'Open', 'href' => route('projects.show', $t)]);
            }
            if ($status($t) === ProjectStatus::Draft && $t->activeMembers->count() < Team::MIN_TO_PROPOSE) {
                $needs->push(['team' => $t, 'rank' => 3, 'dot' => 'bg-outline', 'reason' => 'Needs '.(Team::MIN_TO_PROPOSE - $t->activeMembers->count()).' more '.str('member')->plural(Team::MIN_TO_PROPOSE - $t->activeMembers->count()).' before it can propose', 'icon' => 'group_add', 'action' => 'Open', 'href' => route('projects.show', $t)]);
            }
        }
        $needs = $needs->sortBy('rank')->values();

        $projectIds = $teams->pluck('project.id')->filter();
        $uploads = $projectIds->isEmpty() ? collect() : DocumentVersion::query()
            ->whereHas('document', fn ($q) => $q->whereIn('project_id', $projectIds))->with(['document.project.team', 'uploader'])->latest('id')->limit(5)->get();

        return view('dashboard', [
            'term' => $term,
            'teams' => $teams,
            'canAssign' => $canAssign,
            'statusCounts' => $teams->countBy(fn (Team $t) => $status($t)->value),
            'withoutAdviser' => $teams->filter(fn (Team $t) => ! $adviserOf($t))->count(),
            'submitted' => $teams->filter(fn (Team $t) => $status($t) !== ProjectStatus::Draft)->count(),
            'filesThisWeek' => $projectIds->isEmpty() ? 0 : DocumentVersion::query()->whereHas('document', fn ($q) => $q->whereIn('project_id', $projectIds))->where('created_at', '>=', now()->subWeek())->count(),
            'needs' => $needs,
            'uploads' => $uploads,
            'events' => $this->activity($teams),
        ]);
    }

    /** Latest audit events of the visible teams, their projects and their files. */
    private function activity($teams)
    {
        if ($teams->isEmpty()) {
            return collect();
        }

        $projects = $teams->pluck('project')->filter();
        $documentIds = $projects->flatMap->documents->pluck('id');
        $subject = fn ($q, string $class, $ids) => $q->orWhere(fn ($w) => $w->where('subject_type', (new $class)->getMorphClass())->whereIn('subject_id', $ids));

        return Event::query()->with('actor')->where(function ($q) use ($teams, $projects, $documentIds, $subject) {
            $subject($q, Team::class, $teams->pluck('id'));
            if ($projects->isNotEmpty()) {
                $subject($q, Project::class, $projects->pluck('id'));
            }
            if ($documentIds->isNotEmpty()) {
                $subject($q, Document::class, $documentIds);
            }
        })->latest('id')->limit(8)->get();
    }
}
