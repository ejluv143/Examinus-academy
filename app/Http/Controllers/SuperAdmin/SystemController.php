<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\StorageProbe;
use App\Services\SystemHealth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Database, queue, storage and environment health, plus a storage self-test run on request. */
class SystemController extends Controller
{
    public function __invoke(SystemHealth $health, StorageProbe $probe)
    {
        $report = $health->report();

        return view('super-admin.system', ['health' => $report, 'checks' => $health->checks($report), 'storageWhere' => $probe->describe()]);
    }

    /** Write, read and delete a small test file in the upload storage, and show the result. */
    public function storage(Request $request, StorageProbe $probe): RedirectResponse
    {
        $result = $probe->run();
        Event::record('system.storage_checked', $request->user(), $request->user(), null, ['ok' => $result['ok']]);

        return redirect()->route('super-admin.system')->with('storage_check', $result + ['at' => now()->format('M j, Y g:i:s A')]);
    }
}
