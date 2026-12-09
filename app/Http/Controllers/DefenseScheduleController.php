<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Defense;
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
        $manage = $user->hasPermission(Permission::TeamsViewAll) && ! FacultyMode::isAdviser($user);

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
                    'url' => $manage ? route('panels.index') : null,
                ],
            ];
        })->values();

        return view('schedule.index', [
            'term' => $term,
            'manage' => $manage,
            'defenses' => $defenses,
            'upcoming' => $upcoming,
            'events' => $events,
            'initialDate' => ($upcoming->first()?->scheduled_at ?? $now)->toDateString(),
            'thisWeek' => $upcoming->filter(fn (Defense $d) => $d->scheduled_at->lt($now->copy()->addWeek()))->count(),
            'attention' => ! $manage ? collect() : $upcoming->reject->isPanelComplete()->filter(fn (Defense $d) => $d->scheduled_at->lt($now->copy()->addDays(14)))->values(),
            'minutes' => Defense::MINUTES,
        ]);
    }
}
