<?php

namespace App\Http\Controllers\Adviser;

use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\Consultation;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Event;
use App\Models\Journal;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use App\Services\ConsultationService;
use Illuminate\Http\Request;

/** The adviser's own overview: only the teams they advise, and what each of them is waiting on. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ConsultationService $consultations)
    {
        $user = $request->user();
        $term = Term::current();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->whereHas('project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))
                ->with(['activeMembers.user', 'project.documents'])->orderBy('alias')->get()
            : collect();
        $projects = $teams->pluck('project')->filter();
        $projectIds = $projects->pluck('id');
        $memberIds = $teams->flatMap->activeMembers->pluck('id');

        $needs = collect();
        foreach ($teams as $t) {
            $p = $t->project;
            if ($p->status === ProjectStatus::Proposed) {
                $needs->push(['team' => $t, 'rank' => 1, 'dot' => 'bg-tertiary', 'icon' => 'rule', 'reason' => 'Proposal submitted, waiting for your decision', 'action' => 'Decide', 'href' => route('projects.show', $t)]);
            }
            $unack = Journal::query()->whereIn('team_member_id', $t->activeMembers->pluck('id'))->whereNull('adviser_ack_at')->count();
            if ($unack > 0) {
                $needs->push(['team' => $t, 'rank' => 2, 'dot' => 'bg-blue-500', 'icon' => 'edit_note', 'reason' => $unack.' journal '.str('entry')->plural($unack).' to acknowledge', 'action' => 'Read', 'href' => route('journals.index', ['team' => $t->id])]);
            }
            $open = Comment::query()->whereHas('version.document', fn ($q) => $q->where('project_id', $p->id))->whereNull('parent_id')->where('status', 'open')->count();
            if ($open > 0) {
                $needs->push(['team' => $t, 'rank' => 3, 'dot' => 'bg-error', 'icon' => 'forum', 'reason' => $open.' open review '.str('comment')->plural($open), 'action' => 'Review', 'href' => route('reviews.index')]);
            }
            $held = $consultations->countInMonth($p, now());
            if ($held < Consultation::PER_MONTH) {
                $needs->push(['team' => $t, 'rank' => 4, 'dot' => 'bg-outline', 'icon' => 'event_available', 'reason' => $held.' of '.Consultation::PER_MONTH.' consultations this month', 'action' => 'Log one', 'href' => route('consultations.index', ['team' => $t->id])]);
            }
        }

        $documentIds = $projects->flatMap->documents->pluck('id');
        $events = $teams->isEmpty() ? collect() : Event::query()->with('actor')->where(function ($q) use ($teams, $projectIds, $documentIds) {
            $q->orWhere(fn ($w) => $w->where('subject_type', (new Team)->getMorphClass())->whereIn('subject_id', $teams->pluck('id')));
            $q->orWhere(fn ($w) => $w->where('subject_type', (new Project)->getMorphClass())->whereIn('subject_id', $projectIds));
            if ($documentIds->isNotEmpty()) {
                $q->orWhere(fn ($w) => $w->where('subject_type', (new Document)->getMorphClass())->whereIn('subject_id', $documentIds));
            }
        })->latest('id')->limit(8)->get();

        return view('adviser.dashboard', [
            'term' => $term,
            'teams' => $teams,
            'needs' => $needs->sortBy('rank')->values(),
            'waiting' => $projects->where('status', ProjectStatus::Proposed)->count(),
            'unacknowledged' => $memberIds->isEmpty() ? 0 : Journal::query()->whereIn('team_member_id', $memberIds)->whereNull('adviser_ack_at')->count(),
            'openComments' => $projectIds->isEmpty() ? 0 : Comment::query()->whereHas('version.document', fn ($q) => $q->whereIn('project_id', $projectIds))->whereNull('parent_id')->where('status', 'open')->count(),
            'onTrack' => $projects->filter(fn (Project $p) => $consultations->countInMonth($p, now()) >= Consultation::PER_MONTH)->count(),
            'uploads' => $projectIds->isEmpty() ? collect() : DocumentVersion::query()->whereHas('document', fn ($q) => $q->whereIn('project_id', $projectIds))->with(['document.project.team', 'uploader'])->latest('id')->limit(5)->get(),
            'events' => $events,
        ]);
    }
}
