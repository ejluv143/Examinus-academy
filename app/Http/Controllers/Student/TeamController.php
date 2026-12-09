<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Term;
use Illuminate\Http\Request;

/** The team page. Teams are read and changed through the GraphQL API (see graphql/schema.graphql). */
class TeamController extends Controller
{
    public function show(Request $request)
    {
        return view('student.team', [
            'term' => Term::viewing(),
            // An invite link carries the join code: ?code=ABCD2345
            'prefillCode' => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $request->query('code')), 0, 8)),
        ]);
    }
}
