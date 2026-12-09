<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\Request;

/** Where students and staff read the announcements meant for them: the current ones in full, newest first. */
class AnnouncementBoardController extends Controller
{
    public function __invoke(Request $request)
    {
        abort_if($request->user()->isSuperAdmin(), 403);

        return view('announcements.board', [
            'announcements' => Announcement::query()->live()->for($request->user())->with('author')->latest()->paginate(15),
        ]);
    }
}
