<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** One entry point: students go to their dashboard, staff to the overview. */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->user()->isStudent()) {
            return redirect()->route('student.dashboard');
        }

        return view('dashboard');
    }
}
