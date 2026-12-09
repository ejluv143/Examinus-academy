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
        $term = Term::viewing();
        $teams = $term ? Team::query()->where('term_id', $term->id)->with('project.staff')->orderBy('alias')->get() : collect();

        $defenses = $term
            ? Defense::query()->forTerm($term)->with(['team.project.staff.user', 'panel.user'])->orderBy('scheduled_at')->get()
                // Active defenses first (soonest first), then the ones whose date has passed (latest first).
                ->sortBy(fn (Defense $d) => $d->hasPassed() ? [1, -$d->scheduled_at->timestamp] : [0, $d->scheduled_at->timestamp])->values()
            : collect();

        return view('panels.index', [
            'term' => $term,
            'defenses' => $defenses,
            'teams' => $teams,
            'roster' => $term ? $this->panels->roster($term->id) : collect(),
            'needPanel' => $defenses->reject->isPanelComplete()->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $term = Term::viewing() ?? abort(409, 'No term is open yet.');
        $data = $request->validate([
            'kind' => ['required', Rule::in(array_keys(Defense::schedulableKinds($term)))],
            'scheduled_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],
            'chair' => ['nullable', 'integer', 'exists:users,id'],
            'members' => ['nullable', 'array', 'max:'.PanelService::SEATS['member']],
            'members.*' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        try {
            $defense = $this->panels->schedule($term, $data['kind'], Carbon::parse($data['scheduled_at']), $data['venue'], $request->user(), $data['chair'] ?? null, $data['members'] ?? []);
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['panel' => $e->getMessage()]);
        }

        return redirect()->route('panels.index')->with('status', 'Defense scheduled.');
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
