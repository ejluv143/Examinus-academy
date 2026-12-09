<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Event;
use App\Models\Term;
use App\Services\MissingFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Throwable;

/** Uploaded files that are no longer in storage, and a way to tell the team to upload them again. */
class MissingFilesController extends Controller
{
    public function index(Request $request, MissingFiles $files)
    {
        $term = $request->boolean('all') ? null : Term::current();

        return view('super-admin.missing-files', ['report' => $files->scan($term), 'term' => $term, 'all' => $request->boolean('all')]);
    }

    /** Tell the team that this deliverable's current file is gone, once an hour at most. */
    public function notify(Request $request, Document $document, MissingFiles $files): RedirectResponse
    {
        $latest = $document->versions()->orderByDesc('number')->first();
        if (! $latest) {
            return back()->withErrors(['notify' => 'That deliverable has no uploaded file.']);
        }

        try {
            $missing = $files->isMissing($latest);
        } catch (Throwable) {
            return back()->withErrors(['notify' => 'Storage could not be reached just now, so nobody was told. Run the storage test on the System page.']);
        }
        if (! $missing) {
            return back()->withErrors(['notify' => 'That file is in storage after all, so nobody was told.']);
        }

        $last = Event::query()->where('type', 'document.file_missing')->where('subject_type', $document->getMorphClass())->where('subject_id', $document->id)->latest('id')->first();
        if ($last && $last->created_at->gt(now()->subHour())) {
            return back()->withErrors(['notify' => 'The team was already told '.$last->created_at->diffForHumans().'.']);
        }

        Event::record('document.file_missing', $document, $request->user(), null, ['deliverable' => $document->deliverable->value, 'version' => $latest->number, 'file' => $latest->original_name]);

        return back()->with('status', 'Told Team '.$document->project->team->alias.' to upload '.$document->deliverable->value.' again.');
    }
}
