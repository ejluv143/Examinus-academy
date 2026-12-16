<?php

namespace App\Http\Controllers\Student;

use App\Exceptions\RuleViolation;
use App\Http\Controllers\Controller;
use App\Models\ScopeCheck;
use App\Services\ScopeCheckService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Scope Check: upload a proposal and see where its aims and its plan sit apart. The file is read, never kept. */
class ScopeCheckController extends Controller
{
    public function show(Request $request)
    {
        return view('student.scope', ['recent' => ScopeCheck::query()->where('user_id', $request->user()->id)->latest('id')->limit(3)->get(['id', 'filename', 'created_at'])]);
    }

    public function store(Request $request, ScopeCheckService $scope)
    {
        $request->validate(['proposal' => ['required', 'file', 'mimes:pdf,docx', 'max:25600']], [
            'proposal.required' => 'Choose a PDF or DOCX file.',
            'proposal.mimes' => 'Scope Check reads PDF or DOCX files.',
            'proposal.max' => 'This file is over 25 MB. Save a smaller copy and try again.',
        ]);

        try {
            $data = $scope->check($request->file('proposal'));
        } catch (RuleViolation $e) {
            return back()->withErrors(['proposal' => $e->getMessage()]);
        }

        $check = ScopeCheck::create(['user_id' => $request->user()->id, 'filename' => Str::limit($request->file('proposal')->getClientOriginalName(), 200, ''), 'data' => $data]);

        return redirect()->route('student.scope.show', $check);
    }

    public function open(Request $request, ScopeCheck $check)
    {
        abort_unless($check->user_id === $request->user()->id, 404);

        return view('student.scope-show', ['check' => $check, 'data' => $check->data]);
    }

    public function destroy(Request $request, ScopeCheck $check)
    {
        abort_unless($check->user_id === $request->user()->id, 404);
        $check->delete();

        return redirect()->route('student.assistant.show', 'scope')->with('status', 'Scope Check removed.');
    }
}
