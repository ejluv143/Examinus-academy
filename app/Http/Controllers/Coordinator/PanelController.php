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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Coordinators schedule defenses and put together each defense's panel. */
class PanelController extends Controller
{
    public function __construct(private PanelService $panels) {}

    public function index(Request $request)
    {
        $term = Term::current();
        $teams = $term ? Team::query()->where('term_id', $term->id)->with('project.staff')->orderBy('alias')->get() : collect();

        $defenses = $term
            ? Defense::query()->whereHas('team', fn ($q) => $q->where('term_id', $term->id))->with(['team.project.staff.user', 'panel.user'])->orderBy('scheduled_at')->get()
            : collect();

        return view('panels.index', [
            'term' => $term,
            'defenses' => $defenses,
            'teams' => $teams,
            'needPanel' => $defenses->reject->isPanelComplete()->count(),
            'max' => config('academy.panel_max_load'),
        ]);
    }

    public function show(Defense $defense)
    {
        $defense->load(['team.project.staff.user', 'team.activeMembers.user', 'panel.user']);

        return view('panels.show', [
            'defense' => $defense,
            'team' => $defense->team,
            'adviser' => $defense->team->project?->staff->firstWhere('type', 'adviser')?->user,
            'chair' => $defense->panel->firstWhere('role', 'chair'),
            'members' => $defense->panel->where('role', 'member')->values(),
            'expert' => $defense->panel->firstWhere('role', 'expert'),
            'candidates' => $this->panels->candidates($defense),
            'complete' => $defense->isPanelComplete(),
            'max' => config('academy.panel_max_load'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $term = Term::current() ?? abort(409, 'No term is open yet.');
        $data = $request->validate([
            'team_id' => ['required', 'integer', Rule::exists('teams', 'id')->where('term_id', $term->id)->whereNull('deleted_at')],
            'kind' => ['required', Rule::in(array_keys(Defense::KINDS))],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],
        ]);

        try {
            $defense = $this->panels->schedule(Team::findOrFail($data['team_id']), $data['kind'], Carbon::parse($data['scheduled_at']), $data['venue'], $request->user());
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        return redirect()->route('panels.show', $defense)->with('status', 'Defense scheduled. Now choose its panel.');
    }

    public function update(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'], 'venue' => ['required', 'string', 'max:120']]);

        try {
            $this->panels->reschedule($defense, Carbon::parse($data['scheduled_at']), $data['venue'], $request->user());
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        return back()->with('status', 'Date and venue updated.');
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

    public function remove(Request $request, PanelMember $seat): RedirectResponse
    {
        $name = $seat->user->name;
        $this->panels->remove($seat, $request->user());

        return back()->with('status', $name.' removed from the panel.');
    }
}
