<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\ProjectController;
use App\Http\Controllers\Student\TeamController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Student area
Route::middleware(['auth', 'verified', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', StudentDashboardController::class)->name('dashboard');

    Route::get('team', [TeamController::class, 'show'])->name('team.show');
    Route::post('team', [TeamController::class, 'store'])->name('team.store');
    Route::post('team/join', [TeamController::class, 'join'])->name('team.join');
    Route::patch('team/role', [TeamController::class, 'role'])->name('team.role');
    Route::delete('team/membership', [TeamController::class, 'leave'])->name('team.leave');

    Route::get('proposal', [ProjectController::class, 'show'])->name('project.show');
    Route::put('proposal', [ProjectController::class, 'update'])->name('project.update');
    Route::post('proposal/submit', [ProjectController::class, 'submit'])->name('project.submit');
});

Route::view('projects', 'projects.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('projects.index');

Route::view('my-capstone', 'capstone.show')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('capstone.show');

Route::view('submissions', 'submissions.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('submissions.index');

Route::view('panel-assignments', 'panels.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('panels.index');

Route::view('defense-schedules', 'schedule.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('schedule.index');

Route::view('evaluations', 'evaluations.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('evaluations.index');

Route::view('approvals', 'approvals.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('approvals.index');

Route::view('document-reviews', 'reviews.show')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('reviews.show');

Route::view('reports', 'reports.index')
    ->middleware(['auth', 'verified', 'role:faculty,coordinator,admin'])
    ->name('reports.index');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

Route::post('logout', function (Request $request) {
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');
