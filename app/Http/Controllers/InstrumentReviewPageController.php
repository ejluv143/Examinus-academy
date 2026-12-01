<?php

namespace App\Http\Controllers;

use App\Models\Instrument;
use App\Support\InstrumentRubrics;
use Illuminate\Http\Request;

/**
 * A shared form with the adviser's review, read-only: the scores, what the adviser tested and the remarks.
 * Panel members read it to prepare for the defense (they ask their questions in person), and the coordinator,
 * the adviser and the team read it too.
 */
class InstrumentReviewPageController extends Controller
{
    public function show(Request $request, Instrument $instrument)
    {
        $this->authorize('view', $instrument);
        $instrument->load(['team.project', 'review.reviewer']);
        abort_unless($instrument->isFinal() || $instrument->review?->reviewed_at, 404);

        return view('instruments.review', [
            'instrument' => $instrument,
            'review' => $instrument->review,
            'criteria' => InstrumentRubrics::criteria($instrument->type),
            'items' => InstrumentRubrics::items($instrument),
            'back' => $request->user()->isStudent() ? route('student.instruments.index') : route('projects.show', $instrument->team),
        ]);
    }
}
