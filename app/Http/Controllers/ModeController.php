<?php

namespace App\Http\Controllers;

use App\Support\FacultyMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Switch a teacher between adviser mode and panel mode. */
class ModeController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['mode' => ['required', 'in:adviser,panel']]);

        FacultyMode::set($data['mode']);

        return redirect()->route('dashboard');
    }
}
