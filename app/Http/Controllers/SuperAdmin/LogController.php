<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\LiveLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The live log page and the feed it polls. Read-only. */
class LogController extends Controller
{
    public function index()
    {
        return view('super-admin.logs', ['timezone' => config('app.timezone')]);
    }

    public function feed(Request $request, LiveLog $log): JsonResponse
    {
        $data = $request->validate([
            'filter' => ['nullable', 'in:all,error,warning,request'],
            'q' => ['nullable', 'string', 'max:100'],
            'offset' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = $log->read(
            isset($data['offset']) ? (int) $data['offset'] : null,
            $data['filter'] ?? 'all',
            (string) ($data['q'] ?? ''),
        );

        return response()->json($result)->header('Cache-Control', 'no-store');
    }
}
