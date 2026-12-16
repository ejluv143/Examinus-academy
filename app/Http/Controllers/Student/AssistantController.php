<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\ReferenceWatchService;
use App\Support\AssistantTools;
use Illuminate\Http\Request;

/** The student research assistant. A tool opens only once it has its page (AssistantTools::LIVE); the rest are shown as "Soon". */
class AssistantController extends Controller
{
    public function show(Request $request, string $tool)
    {
        abort_unless(in_array($tool, AssistantTools::LIVE, true), 404);
        if ($tool === 'references') {
            return app(ReferenceWatchController::class)->show($request, app(ReferenceWatchService::class));
        }
        if ($tool === 'citations') {
            return app(CitationCheckController::class)->show($request);
        }
        if ($tool === 'scope') {
            return app(ScopeCheckController::class)->show($request);
        }

        return app(CompassController::class)->show($request);
    }
}
