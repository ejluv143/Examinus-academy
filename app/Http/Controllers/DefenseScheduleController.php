<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Defense;
use App\Models\Team;
use App\Models\Term;
use App\Support\FacultyMode;
use Illuminate\Http\Request;

/**
 * The calendar of defenses. A coordinator or admin sees every defense of the term;
 * an adviser sees the defenses of the teams they advise and the panels they sit on.
 */
class DefenseScheduleController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $term = Term::viewing();
        // Panels and scheduling belong to the coordinator: an adviser only reads the schedule of their own teams.
        $manage = $user->hasPermission(Permission::TeamsViewAll) && ! FacultyMode::isAdviser($user) && ! FacultyMode::isPanel($user);

        $defenses = $term
            ? Defense::query()->forTerm($term)
                ->with(['team.project.staff.user', 'panel.user'])
                ->when(! $manage, fn ($q) => $q->where(fn ($w) => $w
                    ->whereHas('panel', fn ($p) => $p->where('user_id', $user->id))
                    ->orWhereHas('team.project.staff', fn ($s) => $s->where('user_id', $user->id)->where('type', 'adviser'))))
                ->orderBy('scheduled_at')->get()
            : collect();
        $defenses = FacultyMode::filterDefenses($user, $defenses);

        $now = now();
        $upcoming = $defenses->filter(fn (Defense $d) => $d->scheduled_at->isFuture())->values();

        $events = $defenses->map(function (Defense $d) use ($manage, $user, $now) {
            $complete = $d->isPanelComplete();
            $past = $d->scheduled_at->copy()->addMinutes(Defense::MINUTES)->lt($now);
            $adviser = $d->team?->project?->staff->firstWhere('type', 'adviser')?->user;

            return [
                'id' => (string) $d->id,
                'title' => ($d->team?->alias ?? 'No team yet').' · '.($d->isSystem() ? 'System' : ($d->kind === 'final' ? 'Final' : 'Proposal')),
                'start' => $d->scheduled_at->format('Y-m-d\TH:i:s'),
                'end' => $d->scheduled_at->copy()->addMinutes(Defense::MINUTES)->format('Y-m-d\TH:i:s'),
                'color' => $past ? '#737686' : ($complete ? '#2563eb' : '#b45309'),
                // The coordinator drags a coming defense to another time; a held one stays where it is.
                'editable' => $manage && ! $past,
                'extendedProps' => [
                    'team' => $d->team?->alias,
                    'project' => $d->team?->project?->title,
                    'kind' => $d->kindLabel(),
                    'when' => $d->scheduled_at->format('l, M j, Y · g:i A'),
                    'venue' => $d->venue,
                    'adviser' => $adviser?->name,
                    'panel' => $d->panel->map(fn ($m) => ['name' => $m->user->name, 'role' => $m->roleLabel(), 'me' => $m->user_id === $user->id])->values()->all(),
                    'complete' => $complete,
                    'past' => $past,
                    'url' => null,
                    'moveUrl' => $manage && ! $past ? route('panels.move', $d) : null,
                    // What the coordinator's edit card needs to open on this defense.
                    'edit' => $manage && ! $past ? [
                        'id' => $d->id, 'team' => $d->team_id, 'teamLabel' => $d->team ? 'Team '.$d->team->alias : null, 'kind' => $d->kind, 'kindLabel' => $d->kindLabel(),
                        'at' => $d->scheduled_at->format('Y-m-d\TH:i'), 'venue' => $d->venue,
                        'chair' => $d->panel->firstWhere('role', 'chair')?->user_id,
                        'members' => $d->panel->where('role', 'member')->pluck('user_id')->values()->all(),
                        'locked' => $d->scores()->exists() || $d->rubric !== null,
                        'url' => route('panels.edit', $d), 'archive' => route('panels.archive', $d),
                    ] : null,
                ],
            ];
        })->values();

        // Teams that still lack a defense: the coordinator drags these onto the calendar. Capstone teams (no proposal or final yet)
        // and system defense teams (no switched-on system defense yet) are kept in separate lists.
        $kinds = $manage && $term ? Defense::schedulableKinds($term) : [];
        $all = $kinds === [] ? collect() : Team::query()->where('term_id', $term->id)->with('project')->orderBy('alias')->get()
            ->map(fn (Team $t) => ['id' => $t->id, 'alias' => $t->alias, 'project' => $t->project?->title, 'done' => $defenses->where('team_id', $t->id)->pluck('kind')->values()->all()]);
        $teamLists = collect(['capstone' => false, 'system' => true])->map(function (bool $system) use ($all, $kinds) {
            $wanted = array_keys(array_filter($kinds, fn ($label, $k) => str_starts_with($k, Defense::SYSTEM) === $system, ARRAY_FILTER_USE_BOTH));

            return $wanted === [] ? null : $all->filter(fn (array $t) => array_diff($wanted, $t['done']) !== [])->values();
        })->filter(fn ($list) => $list !== null);
        $teams = $all;

        return view('schedule.index', [
            'term' => $term,
            'manage' => $manage,
            'defenses' => $defenses,
            'upcoming' => $upcoming,
            'events' => $events,
            'initialDate' => $now->toDateString(),
            'thisWeek' => $upcoming->filter(fn (Defense $d) => $d->scheduled_at->lt($now->copy()->addWeek()))->count(),
            'attention' => ! $manage ? collect() : $upcoming->reject->isPanelComplete()->filter(fn (Defense $d) => $d->scheduled_at->lt($now->copy()->addDays(14)))->values(),
            'minutes' => Defense::MINUTES,
            // What the coordinator's "New defense" popup offers.
            'kinds' => $kinds,
            'teams' => $teams,
            'teamLists' => $teamLists,
            'venues' => $manage ? Defense::query()->whereNotNull('venue')->distinct()->orderBy('venue')->pluck('venue') : collect(),
        ]);
    }
}
