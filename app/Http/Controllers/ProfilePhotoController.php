<?php

namespace App\Http\Controllers;

use App\Exceptions\RuleViolation;
use App\Models\Team;
use App\Models\Term;
use App\Models\User;
use App\Services\AvatarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** Upload, show and remove profile photos. */
class ProfilePhotoController extends Controller
{
    public function __construct(private AvatarService $avatars) {}

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['photo' => ['required', 'file', 'max:'.AvatarService::MAX_KB]], [
            'photo.required' => 'Choose a picture first.',
            'photo.max' => 'That picture is larger than '.(AvatarService::MAX_KB / 1024).' MB. Choose a smaller one.',
            'photo.uploaded' => 'The picture could not be uploaded. It may be larger than the server allows.',
        ]);

        try {
            $this->avatars->store($request->user(), $request->file('photo'));
        } catch (RuleViolation $e) {
            return back()->withErrors(['photo' => $e->getMessage()]);
        }

        return back()->with('status', 'Your photo was updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->avatars->remove($request->user());

        return back()->with('status', 'Your photo was removed.');
    }

    /** The photo itself. Yourself, staff and the students on your team may see it. */
    public function show(Request $request, User $user): Response
    {
        abort_unless($user->avatar_path && $this->mayView($request->user(), $user), 404);
        abort_unless(Storage::disk('local')->exists($user->avatar_path), 404);

        $etag = '"'.md5($user->avatar_path).'"';
        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304, ['ETag' => $etag, 'Cache-Control' => 'private, max-age=86400']);
        }

        return response(Storage::disk('local')->get($user->avatar_path), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'ETag' => $etag,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function mayView(User $viewer, User $owner): bool
    {
        if ($viewer->is($owner) || $viewer->isStaff()) {
            return true;
        }

        $term = Term::current();
        $mine = $term ? $viewer->currentTeam($term) : null;

        return $mine instanceof Team && $mine->hasMember($owner);
    }
}
