<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/** The bell: a short feed for the top bar, a full page, and opening or clearing notifications. */
class NotificationController extends Controller
{
    /** The unread count and the latest few, polled by the bell. */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->limit(8)->get()->map(fn (DatabaseNotification $n) => self::present($n))->all(),
        ]);
    }

    public function index(Request $request)
    {
        $only = $request->query('show') === 'unread';
        $query = $only ? $request->user()->unreadNotifications() : $request->user()->notifications();

        return view('notifications.index', [
            'items' => $query->paginate(20)->withQueryString()->through(fn (DatabaseNotification $n) => self::present($n)),
            'unread' => $request->user()->unreadNotifications()->count(),
            'only' => $only,
        ]);
    }

    /** Mark one as read, then go where it points. */
    public function open(Request $request, string $id): RedirectResponse
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        $url = (string) ($n->data['url'] ?? '');

        return redirect()->to(str_starts_with($url, '/') || str_starts_with($url, $request->getSchemeAndHttpHost()) ? $url : route('dashboard'));
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['unread' => 0]) : back()->with('status', 'All notifications are marked as read.');
    }

    /** @return array<string, mixed> */
    public static function present(DatabaseNotification $n): array
    {
        return [
            'id' => $n->id,
            'title' => $n->data['title'] ?? '',
            'body' => $n->data['body'] ?? '',
            'icon' => $n->data['icon'] ?? 'notifications',
            'kind' => $n->data['kind'] ?? 'general',
            'read' => $n->read_at !== null,
            'when' => $n->created_at->diffForHumans(),
            'href' => route('notifications.open', $n->id),
        ];
    }
}
