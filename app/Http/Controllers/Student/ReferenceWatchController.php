<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ReferenceAlert;
use App\Services\ReferenceWatchService;
use Illuminate\Http\Request;

/** Reference Watch: the sources a student keeps, re-checked for retractions and corrections. */
class ReferenceWatchController extends Controller
{
    public function show(Request $request, ReferenceWatchService $watch)
    {
        $user = $request->user();
        $tab = $request->query('tab') === 'dismissed' ? 'dismissed' : 'active';
        $all = ReferenceAlert::where('user_id', $user->id);
        $watched = $watch->watched($user);

        return view('student.references', [
            'tab' => $tab,
            'alerts' => (clone $all)->when($tab === 'active', fn ($q) => $q->whereNull('dismissed_at'), fn ($q) => $q->whereNotNull('dismissed_at'))->latest('id')->get(),
            'counts' => ['active' => (clone $all)->whereNull('dismissed_at')->count(), 'dismissed' => (clone $all)->whereNotNull('dismissed_at')->count()],
            'watched' => $watched,
            'fromLists' => $watched->where('source', 'list')->count(),
            'fromSaved' => $watched->where('source', 'saved')->count(),
            'checkedAt' => $user->reference_watch_checked_at,
            'canCheck' => $watched->isNotEmpty() && (! $user->reference_watch_checked_at || $user->reference_watch_checked_at->lt(now()->subHour())),
        ]);
    }

    public function run(Request $request, ReferenceWatchService $watch)
    {
        $user = $request->user();
        if ($user->reference_watch_checked_at && $user->reference_watch_checked_at->gt(now()->subHour())) {
            return back()->with('status', 'Your sources were just checked. You can check again in an hour.');
        }
        $new = $watch->run($user);

        return back()->with('status', $new === null ? 'The paper search did not answer. Nothing changed; try again in a moment.' : ($new->isEmpty() ? 'All your sources look fine.' : $new->count().' of your sources need attention.'));
    }

    public function dismiss(Request $request, ReferenceAlert $alert)
    {
        abort_unless($alert->user_id === $request->user()->id, 404);
        $alert->update(['dismissed_at' => $request->boolean('undo') ? null : now()]);

        return back();
    }

    public function settings(Request $request)
    {
        $request->user()->forceFill(['reference_watch_email' => $request->boolean('email')])->save();

        return back();
    }
}
