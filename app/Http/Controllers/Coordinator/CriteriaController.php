<?php

namespace App\Http\Controllers\Coordinator;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\RubricCriterion;
use App\Services\CriteriaService;
use App\Support\IsoQualityCriteria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The coordinator sets the criteria of each part of the defense evaluation forms. */
class CriteriaController extends Controller
{
    public function __construct(private CriteriaService $criteria) {}

    public function index()
    {
        $kinds = collect(config('grading.kinds'))->map(fn ($kind, $kindKey) => array_merge($kind, [
            'key' => $kindKey,
            'parts' => collect($kind['parts'])->map(fn ($part) => $part + [
                'criteria' => $this->criteria->for($kindKey, $part['key']),
                'total' => $this->criteria->total($kindKey, $part['key']),
                'usable' => $this->criteria->isUsable($kindKey, $part['key']),
            ])->all(),
        ]))->values();

        return view('evaluations.criteria', ['kinds' => $kinds, 'scale' => IsoQualityCriteria::SCALE]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request) + $request->validate(['kind' => ['required', 'string'], 'part' => ['required', 'string']]);

        return $this->attempt(fn () => $this->criteria->add($data['kind'], $data['part'], $data['label'], (float) $data['weight'], $data['description'] ?? null, $data['checklist'] ?? null, $data['evidence'] ?? null, $request->user()), 'Criterion added.');
    }

    public function update(Request $request, RubricCriterion $criterion): RedirectResponse
    {
        $data = $this->validated($request);

        return $this->attempt(fn () => $this->criteria->update($criterion, $data['label'], (float) $data['weight'], $data['description'] ?? null, $data['checklist'] ?? null, $data['evidence'] ?? null, $request->user()), 'Criterion saved.');
    }

    /** The names and weights of all criteria of one part, saved together. */
    public function updatePart(Request $request, string $kind, string $part): RedirectResponse
    {
        $data = $request->validate([
            'criteria' => ['required', 'array'], 'criteria.*.label' => ['required', 'string', 'max:160'], 'criteria.*.weight' => ['required', 'numeric', 'gt:0', 'max:100'],
        ]);

        return $this->attempt(fn () => $this->criteria->updatePart($kind, $part, $data['criteria'], $request->user()), 'Names and weights saved.');
    }

    public function destroy(Request $request, RubricCriterion $criterion): RedirectResponse
    {
        $this->criteria->remove($criterion, $request->user());

        return back()->with('status', 'Criterion removed.');
    }

    public function move(Request $request, RubricCriterion $criterion): RedirectResponse
    {
        $this->criteria->move($criterion, $request->input('direction') === 'up' ? -1 : 1);

        return back();
    }

    public function defaults(Request $request): RedirectResponse
    {
        $data = $request->validate(['kind' => ['required', 'string'], 'part' => ['required', 'string']]);

        $loaded = $data['part'] === 'peer'
            ? 'The starting peer evaluation criteria were loaded. Revise the names and weights if your program needs to.'
            : 'The ISO/IEC 25010 characteristics from the review guide were loaded. Revise the weights if your program needs to.';

        return $this->attempt(fn () => $this->criteria->loadDefaults($data['kind'], $data['part'], $request->user()), $loaded);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:160'], 'weight' => ['required', 'numeric', 'gt:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'], 'checklist' => ['nullable', 'string', 'max:4000'], 'evidence' => ['nullable', 'string', 'max:500'],
        ]);
    }

    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuleViolation $e) {
            return back()->withInput()->withErrors(['criteria' => $e->getMessage()]);
        }

        return back()->with('status', $success);
    }
}
