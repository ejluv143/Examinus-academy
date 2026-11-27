<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\Term;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Coordinators read the term's numbers and download them as CSV. */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        $term = $this->term($request);

        return view('reports.index', [
            'term' => $term,
            'terms' => Term::query()->orderByDesc('id')->get(),
            'report' => $term ? $this->reports->build($term) : null,
        ]);
    }

    public function export(Request $request, string $type): StreamedResponse
    {
        abort_unless(in_array($type, ['grades', 'projects', 'workload'], true), 404);
        $term = $this->term($request) ?? abort(404);

        $rows = match ($type) {
            'grades' => $this->grades($term),
            'projects' => $this->projects($term),
            'workload' => $this->workload($term),
        };

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");   // so Excel reads UTF-8
            foreach ($rows as $row) {
                fputcsv($out, array_map($this->safe(...), $row));
            }
            fclose($out);
        }, 'examinus-'.$type.'-'.str($term->label)->slug().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function term(Request $request): ?Term
    {
        return $request->filled('term') ? Term::find($request->integer('term')) : Term::current();
    }

    /** A cell that starts with = + - or @ would run as a formula in a spreadsheet, so it gets a leading quote. */
    private function safe(mixed $value): string
    {
        $text = (string) $value;

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }

    private function grades(Term $term): array
    {
        $rows = [['Team', 'Project code', 'Project title', 'Student', 'Student no.', 'Defense', 'Defense date', 'Parts', 'Total', 'Verdict', 'Issued']];
        $grades = Grade::query()->whereHas('defense.team', fn ($q) => $q->where('term_id', $term->id))->with(['defense.team.project', 'member.user'])->orderBy('defense_id')->orderBy('id')->get();

        foreach ($grades as $g) {
            // In the order of the evaluation form, not alphabetical.
            $parts = collect(config('grading.kinds.'.$g->kind.'.parts'))->filter(fn ($p) => isset($g->components[$p['key']]))
                ->map(fn ($p) => $p['key'].' '.rtrim(rtrim(number_format($g->components[$p['key']], 2), '0'), '.'))->implode('; ');
            $rows[] = [$g->defense->team->alias, $g->defense->team->project?->code, $g->defense->team->project?->title, $g->member->user->name, $g->member->user->student_no, $g->defense->kindLabel(), $g->defense->scheduled_at->toDateString(), $parts, number_format($g->total, 2, '.', ''), $g->verdict, $g->issued_at->toDateString()];
        }

        return $rows;
    }

    private function projects(Term $term): array
    {
        $rows = [['Team', 'Project code', 'Project title', 'Category', 'Status', 'Adviser', 'Members', 'Submitted']];

        foreach ($this->reports->teams($term) as $t) {
            $p = $t->project;
            $rows[] = [$t->alias, $p?->code, $p?->title, $p?->category?->label(), ($p?->status->label() ?? 'Draft'), $p?->staff->firstWhere('type', 'adviser')?->user->name, $t->activeMembers->count(), $p?->submitted_at?->toDateString()];
        }

        return $rows;
    }

    private function workload(Term $term): array
    {
        $rows = [['Faculty', 'Teams advised', 'Panels this term', 'Teams with 2+ consultations this month']];

        foreach ($this->reports->build($term)['faculty'] as $f) {
            $rows[] = [$f['name'], $f['advised'], $f['panels'], $f['onTrack']];
        }

        return $rows;
    }
}
