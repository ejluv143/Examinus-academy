<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Instrument;
use App\Models\Term;
use App\Services\ProjectService;
use App\Support\FileDownload;
use App\Support\InstrumentScores;
use App\Support\InstrumentTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/**
 * The test and research forms: a team fills them in here, or uploads a finished file, and prints from here.
 * Advisers and coordinators read what the team shares through the same print and download routes.
 */
class InstrumentController extends Controller
{
    private const MAX_DATA_BYTES = 600000;

    public function index(Request $request, ProjectService $projects)
    {
        $team = $this->team($request);
        if (! $team) {
            return redirect()->route('student.team.show')->withErrors(['team' => 'Create or join a team before you start these forms.']);
        }

        $project = $projects->forTeam($team);
        $this->authorize('view', $project);

        return view('student.instruments.index', [
            'project' => $project,
            'instruments' => $team->instruments()->with(['creator', 'editor', 'review'])->latest('updated_at')->get(),
            'types' => Instrument::TYPES,
            'maxMb' => round(config('academy.upload_max_kb') / 1024),
        ]);
    }

    /** Start a new form from the standard template. */
    public function store(Request $request, ProjectService $projects): RedirectResponse
    {
        $team = $this->team($request) ?? abort(403);
        $project = $projects->forTeam($team);
        $this->authorize('upload', $project);

        $data = $request->validate(['type' => ['required', Rule::in(array_keys(Instrument::TYPES))], 'title' => ['nullable', 'string', 'max:200']]);
        $system = $project->title ?: 'the system';

        $instrument = Instrument::create([
            'team_id' => $team->id, 'type' => $data['type'], 'source' => 'app', 'status' => 'draft',
            'title' => trim((string) ($data['title'] ?? '')) ?: InstrumentTemplates::title($data['type']),
            'data' => InstrumentTemplates::defaults($data['type'], $system),
            'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);
        Event::record('instrument.created', $instrument, $request->user(), null, ['type' => $instrument->type, 'title' => $instrument->title]);

        return redirect()->route('student.instruments.edit', $instrument);
    }

    /** A form the team already made: keep the finished file instead of filling one in. */
    public function upload(Request $request, ProjectService $projects): RedirectResponse
    {
        $team = $this->team($request) ?? abort(403);
        $project = $projects->forTeam($team);
        $this->authorize('upload', $project);

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Instrument::TYPES))],
            'title' => ['nullable', 'string', 'max:200'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:'.config('academy.upload_max_kb')],
        ], ['file.mimes' => 'Upload a PDF or Word file (.pdf, .doc or .docx).', 'file.max' => 'That file is too large.']);

        $file = $request->file('file');
        $path = $file->storeAs('instruments/'.$team->id, Str::uuid().'.'.$file->getClientOriginalExtension(), 'local');
        $name = Str::limit(preg_replace('/[^\w .()\-]+/u', '_', $file->getClientOriginalName()), 180, '');

        $instrument = Instrument::create([
            'team_id' => $team->id, 'type' => $data['type'], 'source' => 'upload', 'status' => 'draft',
            'title' => trim((string) ($data['title'] ?? '')) ?: InstrumentTemplates::title($data['type']),
            'file_path' => $path, 'original_name' => $name, 'size' => $file->getSize(),
            'created_by' => $request->user()->id, 'updated_by' => $request->user()->id,
        ]);
        Event::record('instrument.uploaded', $instrument, $request->user(), null, ['type' => $instrument->type, 'file' => $name]);

        return redirect()->route('student.instruments.index')->with('status', 'Uploaded '.$name.'.');
    }

    public function edit(Request $request, Instrument $instrument)
    {
        // Team members open it; once the adviser approves it, it opens read-only.
        abort_unless($instrument->team->project && $request->user()->can('upload', $instrument->team->project), 403);
        if ($instrument->isUpload()) {
            return redirect()->route('student.instruments.index');
        }

        return view('student.instruments.edit', ['instrument' => $instrument->load('review.reviewer'), 'data' => $instrument->data, 'locked' => $instrument->isLocked()]);
    }

    /** Save the form as the team types (the editor sends the whole form as JSON). */
    public function update(Request $request, Instrument $instrument): JsonResponse
    {
        $this->authorize('manage', $instrument);
        abort_if($instrument->isUpload(), 422, 'An uploaded file cannot be edited here.');

        $payload = $request->validate(['title' => ['required', 'string', 'max:200'], 'data' => ['required', 'array']]);

        $keys = array_keys(InstrumentTemplates::defaults($instrument->type, ''));
        $data = array_intersect_key($payload['data'], array_flip($keys));
        if (strlen((string) json_encode($data)) > self::MAX_DATA_BYTES) {
            return response()->json(['message' => 'This form is too large to save. Remove some rows.'], 422);
        }

        $instrument->update(['title' => trim($payload['title']), 'data' => $data, 'updated_by' => $request->user()->id]);

        return response()->json(['saved_at' => now()->toIso8601String(), 'summary' => $this->scores($instrument->fresh())]);
    }

    /** Share the form with the adviser (final), or take it back to a draft. */
    public function share(Request $request, Instrument $instrument): RedirectResponse
    {
        $this->authorize('manage', $instrument);

        if ($instrument->isFinal()) {
            $instrument->update(['status' => 'draft', 'finalized_at' => null]);

            return back()->with('status', 'Taken back to a draft. Your adviser no longer sees it.');
        }

        $instrument->update(['status' => 'final', 'finalized_at' => now(), 'updated_by' => $request->user()->id]);
        $instrument->review?->update(['status' => 'pending']);
        Event::record('instrument.shared', $instrument, $request->user(), null, ['type' => $instrument->type, 'title' => $instrument->title]);

        return back()->with('status', 'Shared with your adviser.');
    }

    public function destroy(Instrument $instrument): RedirectResponse
    {
        $this->authorize('manage', $instrument);

        if ($instrument->file_path) {
            Storage::disk('local')->delete($instrument->file_path);
        }
        $instrument->delete();

        return redirect()->route('student.instruments.index')->with('status', 'Deleted.');
    }

    /** The printable document: the standard layout, ready for the browser's Print or Save as PDF. */
    public function print(Instrument $instrument)
    {
        $this->authorize('view', $instrument);
        abort_if($instrument->isUpload(), 404);

        return view('student.instruments.print', [
            'instrument' => $instrument->load('review.reviewer'), 'data' => $instrument->data, 'scores' => $this->scores($instrument),
            'team' => $instrument->team, 'project' => $instrument->team->project,
        ]);
    }

    public function file(Request $request, Instrument $instrument): Response
    {
        $this->authorize('view', $instrument);
        abort_unless($instrument->isUpload() && $instrument->file_path && Storage::disk('local')->exists($instrument->file_path), 404);

        return FileDownload::send($request, $instrument->file_path, $instrument->original_name);
    }

    /** @return array<string, mixed> */
    private function scores(Instrument $instrument): array
    {
        $data = $instrument->data ?? [];

        return match ($instrument->type) {
            'functional' => InstrumentScores::functional($data),
            'usability' => InstrumentScores::usability($data),
            'research' => InstrumentScores::research($data),
            default => [],
        };
    }

    private function team(Request $request)
    {
        $term = Term::viewing();

        return $term ? $request->user()->currentTeam($term) : null;
    }
}
