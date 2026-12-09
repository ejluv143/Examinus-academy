<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\Team;
use App\Models\Term;
use App\Services\ConsultationLog;
use App\Services\ConsultationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Students run their own consultations: Start and End are stamped by the server, attendance is ticked, and the log can be exported. */
class ConsultationController extends Controller
{
    public function __construct(private ConsultationService $consultations) {}

    public function index(Request $request)
    {
        $team = $this->team($request);
        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you record a consultation.']);
        }

        $project = $team->project;
        $live = $project ? $this->consultations->liveFor($project) : null;
        $log = $project ? new ConsultationLog($team) : null;

        return view('student.consultations', [
            'team' => $team->load('activeMembers.user'),
            'me' => $team->memberFor($request->user()),
            'adviser' => $project?->staff()->where('type', 'adviser')->first()?->user,
            'live' => $live,
            'presentIds' => $live ? $live->attendances->pluck('team_member_id')->all() : [],
            'sessions' => $log ? $log->sessions()->reverse()->values() : collect(),
            'summary' => $log ? $log->summary() : collect(),
            'totalMinutes' => $log?->totalMinutes() ?? 0,
            'tz' => config('academy.timezone'),
            'month' => $project ? $this->consultations->countInMonth($project, now()) : 0,
            'required' => Consultation::PER_MONTH,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $team = $this->team($request) ?? abort(404);
        $data = $request->validate(['topic' => ['nullable', 'string', 'max:160'], 'present' => ['nullable', 'array'], 'present.*' => ['integer']]);

        return $this->attempt(fn () => $this->consultations->start($team, $request->user(), $data['topic'] ?? null, $data['present'] ?? []), 'The consultation has started. The clock is running.');
    }

    public function present(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->owns($request, $consultation);
        $data = $request->validate(['member' => ['required', 'integer']]);

        return $this->attempt(fn () => $this->consultations->markPresent($consultation, $request->user(), $data['member']), 'Marked present.');
    }

    public function absent(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->owns($request, $consultation);
        $data = $request->validate(['member' => ['required', 'integer']]);

        return $this->attempt(fn () => $this->consultations->markAbsent($consultation, $request->user(), $data['member']), 'Marked absent.');
    }

    public function end(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->owns($request, $consultation);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:3000']]);

        return $this->attempt(function () use ($request, $consultation, $data) {
            $done = $this->consultations->end($consultation, $request->user(), $data['notes'] ?? null);

            return 'The consultation ended after '.Consultation::formatMinutes($done->durationMinutes()).' and was added to your log.';
        });
    }

    public function cancel(Request $request, Consultation $consultation): RedirectResponse
    {
        $this->owns($request, $consultation);

        return $this->attempt(fn () => $this->consultations->cancel($consultation, $request->user()), 'The consultation was discarded.');
    }

    public function export(Request $request, string $format): Response
    {
        abort_unless(in_array($format, ['csv', 'pdf'], true), 404);
        $team = $this->team($request) ?? abort(404);
        abort_unless($team->project, 404);

        return self::download(new ConsultationLog($team), $format);
    }

    /** CSV or PDF of a team's log. Shared with the adviser's export. */
    public static function download(ConsultationLog $log, string $format): Response
    {
        if ($format === 'csv') {
            return response()->streamDownload(function () use ($log) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");   // so Excel reads UTF-8
                foreach ($log->csvRows() as $row) {
                    fputcsv($out, $row);
                }
                fclose($out);
            }, $log->fileName('csv'), ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return Pdf::setOption(['enable_remote' => false, 'enable_php' => false, 'default_font' => 'DejaVu Sans'])
            ->loadView('pdf.consultation-log', [
                'team' => $log->team,
                'project' => $log->team->project,
                'adviser' => $log->team->project->staff()->where('type', 'adviser')->first()?->user,
                'sessions' => $log->sessions(),
                'summary' => $log->summary(),
                'totalMinutes' => $log->totalMinutes(),
                'tz' => config('academy.timezone'),
            ])->setPaper('a4', 'landscape')->download($log->fileName('pdf'));
    }

    private function team(Request $request): ?Team
    {
        $term = Term::viewing();

        return $term ? $request->user()->currentTeam($term)?->load('project') : null;
    }

    /** The session must belong to the signed-in student's own team. */
    private function owns(Request $request, Consultation $consultation): void
    {
        $team = $this->team($request);
        abort_unless($team && $team->project && $consultation->project_id === $team->project->id, 404);
    }

    /** Run an action; a rule violation becomes a readable error on the page. The action may return the success message. */
    private function attempt(callable $action, ?string $success = null): RedirectResponse
    {
        try {
            $result = $action();
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['consultation' => $e->getMessage()]);
        }

        return back()->with('status', is_string($result) ? $result : $success);
    }
}
