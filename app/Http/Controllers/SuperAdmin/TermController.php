<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Defense;
use App\Models\Event;
use App\Models\Project;
use App\Models\Team;
use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Academic terms: open a new one and choose which is current. */
class TermController extends Controller
{
    public function index()
    {
        $terms = Term::query()->orderByDesc('school_year')->orderByDesc('semester')->orderBy('track')->get();

        return view('super-admin.terms', [
            'terms' => $terms,
            'teams' => Team::query()->selectRaw('term_id, count(*) as n')->groupBy('term_id')->pluck('n', 'term_id'),
            'defenses' => Defense::query()->selectRaw('term_id, kind, count(*) as n')->groupBy('term_id', 'kind')->get()->groupBy('term_id'),
            'projects' => Project::query()->selectRaw('term_id, count(*) as n')->groupBy('term_id')->pluck('n', 'term_id'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_year' => ['required', 'regex:/^(\d{4})-(\d{4})$/'],
            'semester' => ['required', 'integer', 'in:1,2', Rule::unique('terms', 'semester')->where('school_year', $request->input('school_year'))->where('track', $request->input('track', 'capstone'))],
            'track' => ['nullable', Rule::in(array_keys(Term::TRACKS))],
            'make_current' => ['nullable', 'boolean'],
        ], ['semester.unique' => 'That term already exists.', 'school_year.regex' => 'Use the form 2026-2027.']);

        [$from, $to] = array_map('intval', explode('-', $data['school_year']));
        if ($to !== $from + 1) {
            return back()->withErrors(['school_year' => 'The second year must follow the first, for example 2026-2027.'])->withInput();
        }

        $term = Term::create(['school_year' => $data['school_year'], 'semester' => $data['semester'], 'track' => $data['track'] ?? 'capstone', 'label' => "AY {$from}–{$to} • Term {$data['semester']}"]);
        Event::record('term.created', $term, $request->user(), null, ['label' => $term->fullLabel()]);

        if ($request->boolean('make_current')) {
            $term->makeCurrent();
            Event::record('term.made_current', $term, $request->user(), null, ['label' => $term->label]);
        }

        return back()->with('status', $term->fullLabel().' was added.');
    }

    public function current(Request $request, Term $term): RedirectResponse
    {
        if (! $term->is_current) {
            $term->makeCurrent();
            Event::record('term.made_current', $term, $request->user(), null, ['label' => $term->label]);
        }

        return back()->with('status', $term->fullLabel().' is now the current term. New teams are created in it.');
    }
}
