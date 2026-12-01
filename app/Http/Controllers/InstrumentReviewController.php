<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Instrument;
use App\Models\InstrumentReview;
use App\Support\InstrumentRubrics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The adviser's side of the test and research forms: test the system against what the team recorded,
 * score the rubric, then approve or return the form. Only the team's adviser, and only once the team shared it.
 */
class InstrumentReviewController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $instruments = Instrument::query()
            ->where('status', 'final')
            ->whereHas('team.project.staff', fn ($q) => $q->where('user_id', $user->id)->where('type', 'adviser'))
            ->with(['team.project', 'review'])
            ->latest('finalized_at')->get();

        return view('instrument-reviews.index', ['instruments' => $instruments]);
    }

    public function show(Instrument $instrument)
    {
        $this->authorize('review', $instrument);
        $instrument->load(['team.project', 'review']);

        return view('instrument-reviews.show', [
            'instrument' => $instrument,
            'review' => $instrument->review,
            'criteria' => InstrumentRubrics::criteria($instrument->type),
            'items' => InstrumentRubrics::items($instrument),
        ]);
    }

    public function update(Request $request, Instrument $instrument): RedirectResponse
    {
        $this->authorize('review', $instrument);

        $criteria = InstrumentRubrics::criteria($instrument->type);
        $keys = array_column(InstrumentRubrics::items($instrument), 'key');

        $rules = [
            'action' => ['required', 'in:save,approve,return'],
            'remarks' => ['nullable', 'string', 'max:3000'],
            'verification' => ['nullable', 'array'],
            'verification.*.result' => ['nullable', 'in:confirmed,not_confirmed'],
            'verification.*.note' => ['nullable', 'string', 'max:500'],
            'scores' => ['nullable', 'array'],
        ];
        foreach ($criteria as $c) {
            $rules['scores.'.$c['key']] = ['nullable', 'numeric', 'min:0', 'max:'.$c['max']];
        }
        $data = $request->validate($rules, ['scores.*.max' => 'A score cannot be more than the points for that criterion.']);

        $scores = [];
        foreach ($criteria as $c) {
            $v = $data['scores'][$c['key']] ?? null;
            if ($v !== null && $v !== '') {
                $scores[$c['key']] = (float) $v;
            }
        }

        $verification = [];
        foreach ($data['verification'] ?? [] as $key => $row) {
            if (in_array($key, $keys, true) && (($row['result'] ?? '') !== '' || trim((string) ($row['note'] ?? '')) !== '')) {
                $verification[$key] = ['result' => $row['result'] ?? '', 'note' => trim((string) ($row['note'] ?? ''))];
            }
        }
        $remarks = trim((string) ($data['remarks'] ?? ''));

        // An approved review is locked: reopening it keeps what was scored and tested, and only takes new remarks.
        if ($instrument->review?->isApproved()) {
            $scores = $instrument->review->scores ?? [];
            $verification = $instrument->review->verification ?? [];
            if ($data['action'] === 'save') {
                return back();
            }
        }

        if ($data['action'] === 'approve' && count($scores) < count($criteria)) {
            return back()->withInput()->withErrors(['scores' => 'Score every criterion before you approve.']);
        }
        if ($data['action'] === 'return' && $remarks === '') {
            return back()->withInput()->withErrors(['remarks' => 'Tell the team what to fix before you return the form.']);
        }

        $current = $instrument->review;
        $status = match ($data['action']) {
            'approve' => 'approved', 'return' => 'returned', default => $current?->status ?? 'pending'
        };

        $review = InstrumentReview::updateOrCreate(['instrument_id' => $instrument->id], [
            'reviewer_id' => $request->user()->id, 'status' => $status, 'verification' => $verification, 'scores' => $scores,
            'total' => $scores ? InstrumentRubrics::total($scores, $instrument->type) : null,
            'remarks' => $remarks === '' ? null : $remarks,
            'reviewed_at' => $data['action'] === 'save' ? $current?->reviewed_at : now(),
        ]);

        if ($data['action'] === 'approve') {
            Event::record('instrument.approved', $instrument, $request->user(), null, ['type' => $instrument->type, 'title' => $instrument->title, 'total' => $review->total]);

            return redirect()->route('instrument-reviews.index')->with('status', 'Approved with a score of '.$review->total.'.');
        }

        if ($data['action'] === 'return') {
            // Back to the team as a draft; they share it again when it is fixed.
            $instrument->update(['status' => 'draft', 'finalized_at' => null]);
            Event::record('instrument.returned', $instrument, $request->user(), null, ['type' => $instrument->type, 'title' => $instrument->title]);

            return redirect()->route('instrument-reviews.index')->with('status', 'Returned to the team for revision.');
        }

        return back()->with('status', 'Review saved.');
    }
}
