<?php

namespace App\Http\Controllers;

use App\Support\FacultyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Switch between the views an account holds: adviser, panel and, for a coordinator, coordinator. */
class ModeController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:adviser,panel,coordinator']]);

        // Only the views this account has been given.
        abort_unless(in_array($data['mode'], FacultyMode::available($request->user()), true), 403);

        FacultyMode::set($data['mode']);

        return redirect()->route('dashboard');
    }
}
