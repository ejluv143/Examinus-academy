<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('projects', 'projects.index')
    ->middleware(['auth', 'verified'])
    ->name('projects.index');

Route::view('my-capstone', 'capstone.show')
    ->middleware(['auth', 'verified'])
    ->name('capstone.show');

Route::view('submissions', 'submissions.index')
    ->middleware(['auth', 'verified'])
    ->name('submissions.index');

Route::view('panel-assignments', 'panels.index')
    ->middleware(['auth', 'verified'])
    ->name('panels.index');

Route::view('defense-schedules', 'schedule.index')
    ->middleware(['auth', 'verified'])
    ->name('schedule.index');

Route::view('evaluations', 'evaluations.index')
    ->middleware(['auth', 'verified'])
    ->name('evaluations.index');

Route::view('approvals', 'approvals.index')
    ->middleware(['auth', 'verified'])
    ->name('approvals.index');

Route::view('document-reviews', 'reviews.show')
    ->middleware(['auth', 'verified'])
    ->name('reviews.show');

Route::view('reports', 'reports.index')
    ->middleware(['auth', 'verified'])
    ->name('reports.index');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

Route::post('logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');
