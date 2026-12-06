<?php

namespace App\Http\Controllers\Coordinator;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Coordinators post notices for students and faculty. They show on the dashboards, and posting also rings the bell. */
class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $announcements = Announcement::query()->with('author')->latest()->paginate(15);
        $editing = $request->integer('edit') ? Announcement::find($request->integer('edit')) : null;

        return view('coordinator.announcements', ['announcements' => $announcements, 'editing' => $editing]);
    }

    public function store(Request $request): RedirectResponse
    {
        $announcement = Announcement::create($this->validated($request) + ['created_by' => $request->user()->id]);
        Event::record('announcement.posted', $announcement, $request->user(), null, ['title' => $announcement->title, 'audience' => $announcement->audience]);

        return redirect()->route('announcements.index')->with('status', 'Posted to '.strtolower($announcement->audienceLabel()).'.');
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $before = $announcement->only(['title', 'body', 'audience', 'expires_on']);
        $announcement->update($this->validated($request));
        Event::record('announcement.updated', $announcement, $request->user(), $before, $announcement->only(['title', 'body', 'audience', 'expires_on']));

        return redirect()->route('announcements.index')->with('status', 'Announcement updated. People who already saw it are not notified again.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        Event::record('announcement.deleted', $announcement, $request->user(), ['title' => $announcement->title, 'audience' => $announcement->audience]);
        $announcement->delete();

        return redirect()->route('announcements.index')->with('status', 'Announcement deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:5000'],
            'audience' => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
            'expires_on' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $data['title'] = trim($data['title']);
        $data['body'] = trim($data['body']);

        return $data;
    }
}
