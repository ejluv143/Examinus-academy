<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\CitationCheck;
use App\Services\CitationCheckService;
use App\Services\DocumentRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Citation Check: paste or upload a reference list and see which references are real and match. */
class CitationCheckController extends Controller
{
    public function show(Request $request)
    {
        return view('student.citations', ['recent' => CitationCheck::query()->where('user_id', $request->user()->id)->latest('id')->limit(3)->get(['id', 'label', 'created_at'])]);
    }

    public function store(Request $request, CitationCheckService $svc)
    {
        $request->validate(['list' => ['nullable', 'string', 'max:60000'], 'file' => ['nullable', 'file', 'mimes:pdf,docx', 'max:25600']], [
            'file.mimes' => 'Citation Check reads PDF or DOCX files.', 'file.max' => 'This file is over 25 MB. Save a smaller copy.', 'list.max' => 'That list is too long. Check up to '.CitationCheckService::MAX.' references at a time.',
        ]);
        if (! $request->hasFile('file') && trim((string) $request->input('list')) === '') {
            return back()->withErrors(['list' => 'Paste your references or upload a file.'])->withInput();
        }

        try {
            $refs = $request->hasFile('file') ? $svc->fromFile($request->file('file')) : $svc->split((string) $request->input('list'));
            $data = $svc->check($refs);
        } catch (RuleViolation $e) {
            return back()->withErrors([$request->hasFile('file') ? 'file' : 'list' => $e->getMessage()])->withInput();
        }

        $label = $request->hasFile('file') ? Str::limit($request->file('file')->getClientOriginalName(), 200, '') : Str::limit(count($refs).' pasted '.Str::plural('reference', count($refs)), 200, '');
        $check = CitationCheck::create(['user_id' => $request->user()->id, 'label' => $label, 'data' => $data]);

        return redirect()->route('student.citations.show', $check);
    }

    public function open(Request $request, CitationCheck $check)
    {
        abort_unless($check->user_id === $request->user()->id, 404);

        return view('student.citations-show', ['check' => $check, 'data' => $check->data]);
    }

    public function destroy(Request $request, CitationCheck $check)
    {
        abort_unless($check->user_id === $request->user()->id, 404);
        $check->delete();

        return redirect()->route('student.assistant.show', 'citations')->with('status', 'Citation Check removed.');
    }

    /** The result as a PDF or Word file. ?only=1 keeps just the references that need attention. */
    public function download(Request $request, CitationCheck $check, string $format, DocumentRenderer $render)
    {
        abort_unless($check->user_id === $request->user()->id, 404);

        $only = $request->boolean('only');
        $label = ['found' => 'Found, details match', 'check' => 'Found, but check the details', 'missing' => 'Not found', 'unknown' => 'Could not check'];
        $esc = fn ($t) => preg_replace('/([\\`*_{}\[\]<>#|~])/', '\\\\$1', (string) $t);
        $refs = collect($check->data['refs'] ?? [])->map(fn ($r, $i) => $r + ['n' => $i + 1])->when($only, fn ($c) => $c->where('status', '!=', 'found'))->values();

        $md = $esc($check->label).' · checked '.$check->created_at->timezone(config('academy.timezone'))->format('j M Y').'. '.($only ? 'Only the references that need attention.' : 'All references.')."\n\n";
        $md .= 'Each reference was looked up in OpenAlex by title or DOI and its title, first author and year were compared. "Not found" does not prove a reference is fake; books, theses, websites and very new papers are often missing. Open the paper to confirm.'."\n\n";
        foreach ($refs as $r) {
            $md .= '### '.$r['n'].'. '.$label[$r['status']]."\n\n".$esc($r['text'])."\n\n";
            foreach ($r['notes'] ?? [] as $n) {
                $md .= '- '.$esc($n)."\n";
            }
            if ($r['match'] ?? null) {
                $m = $r['match'];
                $md .= "\n**What the record says:** ".$esc(collect([$m['authors'] ?: null, $m['year'] ? '('.$m['year'].')' : null, $m['title'], $m['venue'], $m['url']])->filter()->implode('. '))."\n";
            }
            $md .= "\n";
        }
        if ($refs->isEmpty()) {
            $md .= 'Every reference was found and its details match.';
        }

        $title = 'Citation Check';
        $name = Str::slug('citation-check '.$check->label).($only ? '-problems' : '');

        return match ($format) {
            'pdf' => response($render->pdf($title, $md, ['label' => $check->label]), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'.pdf"']),
            default => response($render->docx($title, $md), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Content-Disposition' => 'attachment; filename="'.$name.'.docx"']),
        };
    }
}
