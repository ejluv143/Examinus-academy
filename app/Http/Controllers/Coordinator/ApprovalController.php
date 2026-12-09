<?php

namespace App\Http\Controllers\Coordinator;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\Term;
use App\Services\ApprovalService;
use App\Support\FacultyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Coordinators track the approval sheet of every defense that has a verdict. */
class ApprovalController extends Controller
{
    public function __construct(private ApprovalService $approvals) {}

    public function index(Request $request)
    {
        $term = Term::viewing();
        // An adviser sees the approvals of the teams assigned to them only.
        $rows = $term
            ? FacultyMode::filterDefenses($request->user(), Defense::query()->forTerm($term)->assigned()->where('kind', 'not like', Defense::SYSTEM.'%')->whereHas('grades')
                ->with(['team.project.staff.user', 'team.project.documents', 'panel.user', 'grades', 'findings', 'signatures', 'approval'])->orderByDesc('scheduled_at')->get())
                ->map(fn (Defense $d) => ['defense' => $d, 'state' => $this->approvals->state($d)])
            : collect();

        return view('approvals.index', [
            'term' => $term,
            'rows' => $rows,
            'complete' => $rows->where('state.complete', true)->count(),
            'ready' => $rows->where('state.ready', true)->count(),
            'waiting' => $rows->filter(fn ($r) => $r['state']['eligible'] && ! $r['state']['complete'] && ! $r['state']['ready'])->count(),
        ]);
    }

    public function show(Request $request, Defense $defense)
    {
        abort_unless($defense->grades()->exists(), 404);
        abort_unless(FacultyMode::filterDefenses($request->user(), collect([$defense]))->isNotEmpty(), 403);
        $defense->load(['team.project.staff.user', 'team.activeMembers.user', 'panel.user', 'grades.member.user', 'findings.author', 'signatures', 'approval.completer']);

        return view('approvals.show', [
            'defense' => $defense,
            'team' => $defense->team,
            'chain' => $this->approvals->chain($defense),
            'state' => $this->approvals->state($defense),
        ]);
    }

    public function sign(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['signatory' => ['required', 'string'], 'signer_name' => ['nullable', 'string', 'max:120'], 'signed_on' => ['required', 'date_format:Y-m-d']]);

        return $this->attempt(fn () => $this->approvals->sign($defense, $data['signatory'], $data['signer_name'] ?? null, $data['signed_on'], $request->user()), 'Signature recorded.');
    }

    public function unsign(Request $request, Defense $defense): RedirectResponse
    {
        $data = $request->validate(['signatory' => ['required', 'string']]);

        return $this->attempt(fn () => $this->approvals->unsign($defense, $data['signatory'], $request->user()), 'Signature removed.');
    }

    public function complete(Request $request, Defense $defense): RedirectResponse
    {
        return $this->attempt(fn () => $this->approvals->complete($defense, $request->user()), 'Approval completed. The team sees it as approved.');
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['approval' => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
