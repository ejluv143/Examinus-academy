<?php

namespace App\Http\Controllers;

use App\Models\Term;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The term picker in the top bar: which term the staff screens show. Students stay on the current term. */
class TermSelectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['term' => ['required', 'integer', 'exists:terms,id']]);
        $term = Term::findOrFail($data['term']);
        // Staff open any term; a student moves between the current term of each track only.
        abort_if($request->user()->isStudent() && ! $term->is_current, 403);

        // Picking the current term clears the choice, so the screens follow it when it changes.
        $term->is_current && $term->track === 'capstone' ? $request->session()->forget('viewing_term_id') : $request->session()->put('viewing_term_id', $term->id);

        return back();
    }
}
