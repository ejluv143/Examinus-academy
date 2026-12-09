<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\ProjectRubric;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The four software development rubrics: switch each on or off for the panel. */
class ProjectRubricController extends Controller
{
    public function index()
    {
        return view('super-admin.project-rubrics', [
            'rubrics' => config('project_rubrics'),
            'enabled' => ProjectRubric::enabledKeys(),
        ]);
    }

    public function toggle(Request $request, string $key): RedirectResponse
    {
        abort_unless(array_key_exists($key, config('project_rubrics')), 404);

        $rubric = ProjectRubric::firstOrCreate(['key' => $key], ['enabled' => false]);
        $was = $rubric->enabled;
        $rubric->update(['enabled' => ! $was]);

        $name = config("project_rubrics.{$key}.name");
        Event::record('rubric.toggled', $rubric, $request->user(), ['enabled' => $was], ['enabled' => ! $was, 'name' => $name]);

        return back()->with('status', $name.' is now '.($was ? 'off' : 'on').'.');
    }
}
