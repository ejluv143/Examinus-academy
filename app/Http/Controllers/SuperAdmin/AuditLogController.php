<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\Request;

/** Read-only view of the append-only audit log. */
class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $type = trim((string) $request->query('type', ''));
        $actor = $request->query('actor');

        $events = Event::query()->with(['actor', 'impersonator'])
            ->when($type !== '', fn ($q) => $q->where('type', 'like', $type.'%'))
            ->when($actor, fn ($q) => $q->where('actor_id', (int) $actor))
            ->latest('id')->paginate(30)->withQueryString();

        return view('super-admin.audit-log', [
            'events' => $events,
            'type' => $type,
            'actor' => $actor,
            'types' => Event::query()->selectRaw("substr(type, 1, instr(concat(type, '.'), '.') - 1) as area")->distinct()->pluck('area')->sort()->values(),
            'actors' => User::query()->whereIn('id', Event::query()->whereNotNull('actor_id')->select('actor_id')->distinct())->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
