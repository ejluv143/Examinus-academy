<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The registration role lives in the address: /register?role=student or /register?role=adviser. */
class EnsureRegisterRole
{
    public function handle(Request $request, Closure $next): Response
    {
        $valid = in_array($request->query('role'), ['student', 'adviser'], true);

        if ($valid || ! $request->isMethod('GET') || $request->header('X-Livewire')) {
            return $next($request);
        }

        return redirect()->route('register', ['role' => 'student']);
    }
}
