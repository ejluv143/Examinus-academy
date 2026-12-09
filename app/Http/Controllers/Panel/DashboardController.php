<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\DocumentVersion;
use App\Models\EvaluationScore;
use App\Models\Term;
use App\Services\GradingService;
use App\Support\FacultyMode;
use Illuminate\Http\Request;

/** A teacher's overview in panel mode: the defenses they sit on, what they still have to score, and what to read first. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $term = Term::viewing();
        $grading = app(GradingService::class);

        // Active defenses first (soonest first), then the ones whose date has passed (latest first).
        $defenses = FacultyMode::panelDefenses($user, $term)->with(['team.project', 'team.activeMembers', 'panel.user'])->orderBy('scheduled_at')->get()
            ->sortBy(fn (Defense $d) => $d->hasPassed() ? [1, -$d->scheduled_at->timestamp] : [0, $d->scheduled_at->timestamp])->values();

        $rows = $defenses->map(function (Defense $d) use ($user, $grading) {
            $seat = $d->panel->firstWhere('user_id', $user->id);
            $scores = EvaluationScore::query()->where('defense_id', $d->id)->where('scorer_id', $user->id)->count();
            $summary = $grading->summary($d);
            $scorer = in_array($seat->role, ['chair', 'member'], true);

            return [
                'defense' => $d,
                'team' => $d->team,
                'role' => $seat->roleLabel(),
                'chair' => $seat->role === 'chair',
                'scorer' => $scorer,
                'started' => $scores > 0,
                'issued' => $summary['issued'],
                'ready' => $summary['ready'],
                'upcoming' => $d->scheduled_at->isFuture(),
                'past' => $d->hasPassed(),
            ];
        });

        $needs = collect();
        foreach ($rows as $r) {
            $team = $r['team'];
            $when = $r['defense']->scheduled_at;
            if ($r['issued']) {
                continue;
            }
            if ($r['chair'] && $r['ready']) {
                $needs->push(['rank' => 1, 'dot' => 'bg-tertiary', 'icon' => 'gavel', 'team' => $team, 'reason' => 'Every score is in: ready for your verdict', 'action' => 'Issue verdict', 'href' => route('evaluations.show', $r['defense'])]);
            }
            if ($r['scorer'] && ! $r['started'] && ! $when->copy()->addDay()->isPast()) {
                $needs->push(['rank' => 2, 'dot' => 'bg-blue-500', 'icon' => 'assignment_turned_in', 'team' => $team, 'reason' => 'Your score sheet is not started', 'action' => 'Open score sheet', 'href' => route('evaluations.show', $r['defense'])]);
            }
            if ($when->isFuture() && $when->lte(now()->addDays(7))) {
                $needs->push(['rank' => 3, 'dot' => 'bg-error', 'icon' => 'menu_book', 'team' => $team, 'reason' => 'Defense '.$when->diffForHumans().': read the manuscript first', 'action' => 'Open team', 'href' => route('projects.show', $team)]);
            }
        }

        $teamIds = $defenses->pluck('team_id')->unique();

        return view('panel.dashboard', [
            'term' => $term,
            'rows' => $rows,
            'upcoming' => $rows->filter(fn ($r) => $r['upcoming'])->take(5)->values(),
            'needs' => $needs->sortBy('rank')->values(),
            'scoreSheets' => $rows->filter(fn ($r) => $r['scorer'] && ! $r['started'] && ! $r['issued'])->count(),
            'toIssue' => $rows->filter(fn ($r) => $r['chair'] && $r['ready'])->count(),
            'issuedCount' => $rows->filter(fn ($r) => $r['issued'])->count(),
            'uploads' => $teamIds->isEmpty() ? collect() : DocumentVersion::query()->whereHas('document.project', fn ($q) => $q->whereIn('team_id', $teamIds))->with(['document.project.team', 'uploader'])->latest('id')->limit(5)->get(),
        ]);
    }
}
