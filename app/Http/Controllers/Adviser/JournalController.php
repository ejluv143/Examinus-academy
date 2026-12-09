<?php

namespace App\Http\Controllers\Adviser;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Team;
use App\Models\Term;
use App\Services\JournalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The adviser reads the progress journals (D19) of their teams and acknowledges them. */
class JournalController extends Controller
{
    public function __construct(private JournalService $journals) {}

    public function index(Request $request)
    {
        $term = Term::viewing();
        $user = $request->user();

        $teams = $term
            ? Team::query()->where('term_id', $term->id)->whereHas('project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))
                ->with('activeMembers.user')->orderBy('alias')->get()
            : collect();

        $selected = $teams->firstWhere('id', $request->integer('team'));
        $shown = $selected ? collect([$selected]) : $teams;

        $entries = Journal::query()->whereIn('team_member_id', $shown->flatMap->activeMembers->pluck('id'))
            ->when($request->boolean('pending'), fn ($q) => $q->whereNull('adviser_ack_at'))
            ->with('member.user', 'member.team')->orderByDesc('week_of')->orderBy('team_member_id')->get();

        return view('adviser.journals', [
            'term' => $term,
            'teams' => $teams,
            'selected' => $selected,
            'entries' => $entries,
            'pending' => $request->boolean('pending'),
            'pendingTotal' => Journal::query()->whereIn('team_member_id', $teams->flatMap->activeMembers->pluck('id'))->whereNull('adviser_ack_at')->count(),
        ]);
    }

    public function acknowledge(Request $request, Journal $journal): RedirectResponse
    {
        try {
            $this->journals->acknowledge($journal, $request->user());
        } catch (RuleViolation $e) {
            abort(403, $e->getMessage());
        }

        return back()->with('status', 'Entry acknowledged. The author can no longer change it.');
    }
}
