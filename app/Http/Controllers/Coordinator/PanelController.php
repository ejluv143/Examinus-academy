<?php

namespace App\Http\Controllers\Coordinator;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\PanelMember;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\PanelService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Coordinators schedule defenses and put together each defense's panel. */
class PanelController extends Controller
{
    public function __construct(private PanelService $panels) {}

    public function store(Request $request): RedirectResponse
    {
        $term = Term::viewing() ?? abort(409, 'No term is open yet.');
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Defense::schedulableKinds($term)))],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')->where('term_id', $term->id)->whereNull('deleted_at')],
            'chair' => ['nullable', 'integer', 'exists:users,id'],
            'members' => ['nullable', 'array', 'max:'.PanelService::SEATS['member']],
            'members.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            // A team dragged or picked on the calendar gets its defense straight away; otherwise the slot waits for a team.
            $defense = $this->panels->schedule(filled($data['team_id'] ?? null) ? Team::findOrFail($data['team_id']) : $term, $data['kind'], Carbon::parse($data['scheduled_at']), $data['venue'], $request->user(), $data['chair'] ?? null, $data['members'] ?? []);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        // The calendar's popup asks to come back to the calendar.
        return redirect()->route('schedule.index')->with('status', 'Defense scheduled.');
    }

    /** Who is free for a slot, for the scheduling popup: faculty with their load, the defense that clashes, and a venue warning. */
    public function availability(Request $request): JsonResponse
    {
        $term = Term::viewing() ?? abort(409, 'No term is open yet.');
        $data = $request->validate(['at' => ['required', 'date_format:Y-m-d\TH:i'], 'venue' => ['nullable', 'string', 'max:120'], 'ignore' => ['nullable', 'integer']]);
        $at = Carbon::parse($data['at']);
        $venue = ($data['venue'] ?? '') !== '' ? $this->panels->venueConflictFor($data['venue'], $at, $data['ignore'] ?? null) : null;

        return response()->json([
            'people' => $this->panels->availability($term, $at, $data['ignore'] ?? null),
            'venueBusy' => $venue ? ($venue->team ? 'Team '.$venue->team->alias : 'Another defense').' · '.$venue->scheduled_at->format('g:i A') : null,
        ]);
    }

    /** Drag and drop on the calendar: move a defense to a new start time, keeping its venue and panel. */
    public function move(Request $request, Defense $defense): JsonResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now']]);

        try {
            $this->panels->reschedule($defense, Carbon::parse($data['scheduled_at']), $defense->venue, $request->user());
        } catch (RuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Defense moved to '.Carbon::parse($data['scheduled_at'])->format('M j, g:i A').'.']);
    }

    /**
     * The calendar's edit card: time, venue, kind, team (only while the defense has none) and the whole panel in one go.
     * All or nothing; the panel is checked at the new time, so someone dropped from the panel does not block the move.
     */
    public function edit(Request $request, Defense $defense): JsonResponse
    {
        $data = $request->validate([
            'kind' => ['nullable', 'string'],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],
            'team_id' => ['nullable', 'integer', Rule::exists('teams', 'id')->where('term_id', $defense->term_id)->whereNull('deleted_at')],
            'chair' => ['nullable', 'integer', 'exists:users,id'],
            'members' => ['nullable', 'array', 'max:'.PanelService::SEATS['member']],
            'members.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            DB::transaction(function () use ($defense, $data, $request) {
                $this->panels->reschedule($defense, Carbon::parse($data['scheduled_at']), $data['venue'], $request->user(), $data['kind'] ?? null, checkPanel: false);
                if (filled($data['team_id'] ?? null) && $defense->fresh()->team_id === null) {
                    $this->panels->assignTeam($defense, Team::findOrFail($data['team_id']), $request->user());
                }
                $this->panels->savePanel($defense, $data['chair'] ?? null, $data['members'] ?? [], $request->user());
            });
        } catch (RuleViolation $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Defense saved.']);
    }

    public function update(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'], 'venue' => ['required', 'string', 'max:120'], 'kind' => ['nullable', 'string']]);

        try {
            $this->panels->reschedule($defense, Carbon::parse($data['scheduled_at']), $data['venue'], $request->user(), $data['kind'] ?? null);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', 'Defense updated.');
    }

    public function archive(Request $request, Defense $defense): RedirectResponse
    {
        try {
            $this->panels->archive($defense, $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', 'Defense archived. You can schedule it again.');
    }

    public function assign(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id'], 'role' => ['required', Rule::in(array_keys(PanelMember::ROLES))]]);

        try {
            $seat = $this->panels->assign($defense, User::findOrFail($data['user_id']), $data['role'], $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', $seat->user->name.' added as '.strtolower($seat->roleLabel()).'.');
    }

    public function assignTeam(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['team_id' => ['required', 'integer', Rule::exists('teams', 'id')->where('term_id', $defense->term_id)->whereNull('deleted_at')]]);

        try {
            $this->panels->assignTeam($defense, Team::findOrFail($data['team_id']), $request->user());
        } catch (RuleViolation $e) {
            return back()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', 'Team assigned.');
    }

    public function save(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate([
            'chair' => ['nullable', 'integer', 'exists:users,id'],
            'members' => ['nullable', 'array', 'max:'.PanelService::SEATS['member']],
            'members.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $this->panels->savePanel($defense, $data['chair'] ?? null, $data['members'] ?? [], $request->user());
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', 'Panel saved.');
    }

    public function remove(Request $request, PanelMember $seat): RedirectResponse
    {
        $name = $seat->user->name;
        $this->panels->remove($seat, $request->user());

        return back()->with('status', $name.' removed from the panel.');
    }
}
