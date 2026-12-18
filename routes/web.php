<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Adviser;
use App\Http\Controllers\AnnouncementBoardController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Coordinator\AdviserController;
use App\Http\Controllers\Coordinator\AnnouncementController;
use App\Http\Controllers\Coordinator\ApprovalController;
use App\Http\Controllers\Coordinator\CriteriaController;
use App\Http\Controllers\Coordinator\PanelController;
use App\Http\Controllers\Coordinator\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DefenseScheduleController;
use App\Http\Controllers\DiagramBrowserController;
use App\Http\Controllers\DocumentReviewController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InstrumentReviewController;
use App\Http\Controllers\InstrumentReviewPageController;
use App\Http\Controllers\ModeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfilePhotoController;
use App\Http\Controllers\ProjectRegistryController;
use App\Http\Controllers\Student\AssistantController;
use App\Http\Controllers\Student\CitationCheckController;
use App\Http\Controllers\Student\CompassController;
use App\Http\Controllers\Student\ConsultationController as StudentConsultationController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Student\DiagramController;
use App\Http\Controllers\Student\DocumentController as StudentDocumentController;
use App\Http\Controllers\Student\EvaluationViewController;
use App\Http\Controllers\Student\InstrumentController;
use App\Http\Controllers\Student\JournalController;
use App\Http\Controllers\Student\PanelCommentsController;
use App\Http\Controllers\Student\PeerEvaluationController;
use App\Http\Controllers\Student\ProjectController;
use App\Http\Controllers\Student\ProjectsController;
use App\Http\Controllers\Student\ReferenceWatchController;
use App\Http\Controllers\Student\ScopeCheckController;
use App\Http\Controllers\Student\SubmissionController;
use App\Http\Controllers\Student\TeamController;
use App\Http\Controllers\SuperAdmin;
use App\Http\Controllers\TermSelectionController;
use App\Support\AssistantTools;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::view('terms', 'legal.terms')->name('legal.terms');
Route::view('privacy', 'legal.privacy')->name('legal.privacy');

Route::post('mode', [ModeController::class, 'update'])
    ->middleware(['auth', 'verified', 'role:faculty'])
    ->name('mode.update');

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// Chat: students and advisers
Route::middleware(['auth', 'verified', 'role:student,faculty'])->prefix('messages')->name('chat.')->group(function () {
    Route::get('/', [ChatController::class, 'index'])->name('index');
});

// Student area
Route::middleware(['auth', 'verified', 'role:student'])->prefix('student')->name('student.')->group(function () {
    Route::get('/', StudentDashboardController::class)->name('dashboard');

    Route::get('assistant/{tool}', [AssistantController::class, 'show'])->whereIn('tool', AssistantTools::LIVE)->name('assistant.show');

    Route::get('assistant/compass/searches', [CompassController::class, 'index'])->name('compass.searches.index');
    Route::get('assistant/compass/searches/{search}', [CompassController::class, 'open'])->name('compass.searches.show');
    Route::post('assistant/compass/searches/{search}/save', [CompassController::class, 'save'])->name('compass.save');
    Route::delete('assistant/compass/library/{saved}', [CompassController::class, 'unsave'])->name('compass.unsave');
    Route::delete('assistant/compass/searches/{search}', [CompassController::class, 'destroy'])->name('compass.searches.destroy');
    Route::post('assistant/citations', [CitationCheckController::class, 'store'])->middleware('throttle:10,1')->name('citations.store');
    Route::get('assistant/citations/{check}', [CitationCheckController::class, 'open'])->whereNumber('check')->name('citations.show');
    Route::get('assistant/citations/{check}/download/{format}', [CitationCheckController::class, 'download'])->whereNumber('check')->whereIn('format', ['pdf', 'docx'])->name('citations.download');
    Route::delete('assistant/citations/{check}', [CitationCheckController::class, 'destroy'])->whereNumber('check')->name('citations.destroy');
    Route::post('assistant/references/check', [ReferenceWatchController::class, 'run'])->middleware('throttle:6,1')->name('references.run');
    Route::post('assistant/references/settings', [ReferenceWatchController::class, 'settings'])->name('references.settings');
    Route::patch('assistant/references/alerts/{alert}', [ReferenceWatchController::class, 'dismiss'])->whereNumber('alert')->name('references.dismiss');
    Route::post('assistant/scope', [ScopeCheckController::class, 'store'])->middleware('throttle:10,1')->name('scope.store');
    Route::get('assistant/scope/{check}', [ScopeCheckController::class, 'open'])->whereNumber('check')->name('scope.show');
    Route::delete('assistant/scope/{check}', [ScopeCheckController::class, 'destroy'])->whereNumber('check')->name('scope.destroy');
    Route::post('assistant/compass', [CompassController::class, 'search'])->middleware('throttle:20,1')->name('compass.search');

    Route::get('team', [TeamController::class, 'show'])->name('team.show');
    Route::get('evaluation', [EvaluationViewController::class, 'index'])->name('evaluation.index');
    Route::get('evaluation/{defense}', [EvaluationViewController::class, 'show'])->name('evaluation.show');

    Route::get('defenses/{defense}/form', [EvaluationController::class, 'studentForm'])->name('defense.form');

    Route::get('projects', [ProjectsController::class, 'index'])->name('projects.index');
    Route::get('proposal', [ProjectController::class, 'show'])->name('project.show');

    Route::get('journal', [JournalController::class, 'index'])->name('journal.index');

    Route::get('peer-evaluation', [PeerEvaluationController::class, 'index'])->name('peer-evaluation.index');
    Route::put('peer-evaluation', [PeerEvaluationController::class, 'update'])->name('peer-evaluation.update');

    Route::get('consultations', [StudentConsultationController::class, 'index'])->name('consultations.index');
    Route::post('consultations/start', [StudentConsultationController::class, 'start'])->name('consultations.start');
    Route::get('consultations/export/{format}', [StudentConsultationController::class, 'export'])->whereIn('format', ['csv', 'pdf'])->name('consultations.export');
    Route::post('consultations/{consultation}/present', [StudentConsultationController::class, 'present'])->name('consultations.present');
    Route::delete('consultations/{consultation}/present', [StudentConsultationController::class, 'absent'])->name('consultations.absent');
    Route::post('consultations/{consultation}/end', [StudentConsultationController::class, 'end'])->name('consultations.end');
    Route::delete('consultations/{consultation}', [StudentConsultationController::class, 'cancel'])->name('consultations.cancel');

    Route::get('diagrams', [DiagramController::class, 'index'])->name('diagrams.index');

    Route::get('documents', [StudentDocumentController::class, 'index'])->name('documents.index');
    Route::get('documents/{document}', [StudentDocumentController::class, 'show'])->name('documents.show');
    Route::get('documents/{document}/file', [StudentDocumentController::class, 'file'])->name('documents.file');
    Route::put('documents/{document}/file', [StudentDocumentController::class, 'store'])->middleware('throttle:uploads')->name('documents.store');
    Route::get('documents/{document}/download/{format}', [StudentDocumentController::class, 'download'])->whereIn('format', ['pdf', 'docx'])->name('documents.download');

    Route::get('instruments', [InstrumentController::class, 'index'])->name('instruments.index');
    Route::post('instruments', [InstrumentController::class, 'store'])->name('instruments.store');
    Route::post('instruments/upload', [InstrumentController::class, 'upload'])->middleware('throttle:uploads')->name('instruments.upload');
    Route::get('instruments/{instrument}/edit', [InstrumentController::class, 'edit'])->name('instruments.edit');
    Route::put('instruments/{instrument}', [InstrumentController::class, 'update'])->name('instruments.update');
    Route::post('instruments/{instrument}/share', [InstrumentController::class, 'share'])->name('instruments.share');
    Route::delete('instruments/{instrument}', [InstrumentController::class, 'destroy'])->name('instruments.destroy');

    Route::get('panel-comments', PanelCommentsController::class)->name('panel-comments');
    Route::get('submissions', [SubmissionController::class, 'index'])->name('submissions.index');
    Route::get('submissions/comments', [SubmissionController::class, 'downloadAllComments'])->name('submissions.comments.all');
    Route::get('submissions/files/{version}', [SubmissionController::class, 'download'])->name('submissions.download');
    Route::get('submissions/files/{version}/comments', [SubmissionController::class, 'printComments'])->name('submissions.comments');
    Route::delete('submissions/files/{version}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
});

Route::middleware(['auth', 'verified', 'permission:projects.view'])->prefix('projects')->name('projects.')->group(function () {
    Route::post('{team}/move', [ProjectRegistryController::class, 'move'])->name('move');
    Route::get('/', [ProjectRegistryController::class, 'index'])->name('index');
    Route::get('files/{version}', [ProjectRegistryController::class, 'download'])->name('download');
    Route::get('{team}/panel-comments', [ProjectRegistryController::class, 'panelComments'])->name('panel-comments');
    Route::get('{team}', [ProjectRegistryController::class, 'show'])->name('show');
    Route::post('{team}/decision', [ProjectRegistryController::class, 'decide'])->middleware('role:faculty')->name('decide');
});

// The adviser tests and scores the forms their teams share.
Route::middleware(['auth', 'verified', 'role:faculty'])->prefix('instrument-reviews')->name('instrument-reviews.')->group(function () {
    Route::get('/', [InstrumentReviewController::class, 'index'])->name('index');
    Route::get('{instrument}', [InstrumentReviewController::class, 'show'])->name('show');
    Route::put('{instrument}', [InstrumentReviewController::class, 'update'])->name('update');
});

// A team's forms: read and print by the team, its adviser, the panel and coordinators (the policy decides).
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('instruments/{instrument}/print', [InstrumentController::class, 'print'])->name('instruments.print');
    Route::get('instruments/{instrument}/file', [InstrumentController::class, 'file'])->name('instruments.file');
    Route::get('instruments/{instrument}/review', [InstrumentReviewPageController::class, 'show'])->name('instruments.review');
});

Route::get('diagrams', DiagramBrowserController::class.'@index')
    ->middleware(['auth', 'verified', 'permission:diagrams.view'])
    ->name('diagrams.index');

Route::get('defense-schedules', DefenseScheduleController::class)
    ->middleware(['auth', 'verified', 'permission:schedule.view'])
    ->name('schedule.index');

Route::middleware(['auth', 'verified', 'permission:evaluations.view'])->prefix('evaluations')->name('evaluations.')->group(function () {
    Route::get('/', [EvaluationController::class, 'index'])->name('index');
    Route::get('{defense}/form', [EvaluationController::class, 'form'])->name('form');
    Route::get('{defense}/panel-comments', [EvaluationController::class, 'panelComments'])->name('panel-comments');
    Route::get('{defense}', [EvaluationController::class, 'show'])->name('show');
    Route::post('{defense}/scores', [EvaluationController::class, 'save'])->name('save');
    Route::post('{defense}/verdict', [EvaluationController::class, 'issue'])->name('issue');
    Route::post('{defense}/findings', [EvaluationController::class, 'addFinding'])->name('findings.add');
    Route::put('findings/{finding}', [EvaluationController::class, 'updateFinding'])->name('findings.update');
    Route::post('findings/{finding}/verify', [EvaluationController::class, 'verifyFinding'])->name('findings.verify');
});

Route::middleware(['auth', 'verified', 'permission:reviews.view'])->prefix('document-reviews')->name('reviews.')->group(function () {
    Route::get('/', [DocumentReviewController::class, 'index'])->name('index');
    Route::post('comments/{comment}/reply', [DocumentReviewController::class, 'reply'])->name('reply');
    Route::post('comments/{comment}/resolve', [DocumentReviewController::class, 'resolve'])->name('resolve');
    Route::get('{version}/file', [DocumentReviewController::class, 'file'])->name('file');
    Route::get('{version}/print', [DocumentReviewController::class, 'print'])->name('print');
    Route::post('{version}/comments', [DocumentReviewController::class, 'comment'])->name('comment');
    Route::post('{version}/return', [DocumentReviewController::class, 'returnForRevision'])->middleware('role:faculty')->name('return');
    Route::post('{version}/approve', [DocumentReviewController::class, 'approve'])->middleware('role:faculty')->name('approve');
    Route::post('{version}/suggest', [DocumentReviewController::class, 'suggest'])->middleware(['role:faculty', 'throttle:6,1'])->name('suggest');
    Route::get('{version}/prompt', [DocumentReviewController::class, 'prompt'])->middleware(['role:faculty', 'throttle:12,1'])->name('prompt');
    Route::post('{version}/parse', [DocumentReviewController::class, 'parseAnswer'])->middleware(['role:faculty', 'throttle:30,1'])->name('parse');
    Route::get('{version}', [DocumentReviewController::class, 'show'])->name('show');
});

// The adviser's own pages
Route::middleware(['auth', 'verified', 'role:faculty'])->group(function () {
    Route::get('consultations', [Adviser\ConsultationController::class, 'index'])->name('consultations.index');
    Route::post('consultations/{team}', [Adviser\ConsultationController::class, 'store'])->name('consultations.store');
    Route::get('consultations/{team}/export/{format}', [Adviser\ConsultationController::class, 'export'])->whereIn('format', ['csv', 'pdf'])->name('consultations.export');
    Route::get('journals', [Adviser\JournalController::class, 'index'])->name('journals.index');
    Route::post('journals/{journal}/acknowledge', [Adviser\JournalController::class, 'acknowledge'])->name('journals.acknowledge');
});

Route::middleware(['auth', 'verified', 'permission:advisers.assign'])->group(function () {
    Route::get('advisers', [AdviserController::class, 'index'])->name('advisers.index');
    Route::post('advisers/{team}', [AdviserController::class, 'update'])->name('advisers.update');
});

Route::middleware(['auth', 'verified', 'permission:approvals.manage'])->group(function () {
    Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::get('approvals/{defense}', [ApprovalController::class, 'show'])->name('approvals.show');
    Route::post('approvals/{defense}/complete', [ApprovalController::class, 'complete'])->name('approvals.complete');
});

Route::middleware(['auth', 'verified', 'permission:announcements.manage'])->group(function () {
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::put('announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::delete('announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');
});

Route::middleware(['auth', 'verified', 'permission:criteria.manage'])->group(function () {
    Route::get('evaluation-criteria', [CriteriaController::class, 'index'])->name('criteria.index');
    Route::post('evaluation-criteria', [CriteriaController::class, 'store'])->name('criteria.store');
    Route::post('evaluation-criteria/defaults', [CriteriaController::class, 'defaults'])->name('criteria.defaults');
    Route::put('evaluation-criteria/parts/{kind}/{part}', [CriteriaController::class, 'updatePart'])->name('criteria.part');
    Route::put('evaluation-criteria/{criterion}', [CriteriaController::class, 'update'])->name('criteria.update');
    Route::delete('evaluation-criteria/{criterion}', [CriteriaController::class, 'destroy'])->name('criteria.destroy');
    Route::post('evaluation-criteria/{criterion}/move', [CriteriaController::class, 'move'])->name('criteria.move');
});

Route::middleware(['auth', 'verified', 'permission:panels.manage'])->group(function () {
    Route::post('panel-assignments', [PanelController::class, 'store'])->name('panels.store');
    Route::get('panel-assignments/availability', [PanelController::class, 'availability'])->name('panels.availability');
    Route::patch('panel-assignments/{defense}/edit', [PanelController::class, 'edit'])->name('panels.edit');
    Route::patch('panel-assignments/{defense}/move', [PanelController::class, 'move'])->name('panels.move');
    Route::delete('panel-assignments/seats/{seat}', [PanelController::class, 'remove'])->name('panels.remove');
    Route::put('panel-assignments/{defense}', [PanelController::class, 'update'])->name('panels.update');
    Route::delete('panel-assignments/{defense}', [PanelController::class, 'archive'])->name('panels.archive');
    Route::put('panel-assignments/{defense}/team', [PanelController::class, 'assignTeam'])->name('panels.team');
    Route::put('panel-assignments/{defense}/panel', [PanelController::class, 'save'])->name('panels.save');
    Route::post('panel-assignments/{defense}/assign', [PanelController::class, 'assign'])->name('panels.assign');
});

// Super admin: system overview, accounts and the audit log
Route::middleware(['auth', 'verified', 'role:super_admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', SuperAdmin\DashboardController::class)->name('dashboard');

    Route::get('users', [SuperAdmin\UserController::class, 'index'])->name('users.index');
    Route::post('users', [SuperAdmin\UserController::class, 'store'])->name('users.store');
    Route::put('users/{user}', [SuperAdmin\UserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/toggle', [SuperAdmin\UserController::class, 'toggle'])->name('users.toggle');
    Route::post('users/{user}/verification', [SuperAdmin\UserController::class, 'verification'])->name('users.verification');
    Route::post('users/{user}/impersonate', [SuperAdmin\ImpersonationController::class, 'start'])->middleware('throttle:20,1')->name('users.impersonate');
    Route::put('users/{user}/password', [SuperAdmin\UserController::class, 'password'])->name('users.password');

    Route::get('permissions', [SuperAdmin\PermissionController::class, 'index'])->name('permissions.index');
    Route::put('permissions', [SuperAdmin\PermissionController::class, 'update'])->name('permissions.update');
    Route::post('permissions/reset', [SuperAdmin\PermissionController::class, 'reset'])->name('permissions.reset');

    Route::get('project-rubrics', [SuperAdmin\ProjectRubricController::class, 'index'])->name('rubrics.index');
    Route::post('project-rubrics/{key}/toggle', [SuperAdmin\ProjectRubricController::class, 'toggle'])->name('rubrics.toggle');

    Route::get('audit-log', [SuperAdmin\AuditLogController::class, 'index'])->name('audit.index');

    Route::get('system', SuperAdmin\SystemController::class)->name('system');
    Route::post('system/storage-check', [SuperAdmin\SystemController::class, 'storage'])->middleware('throttle:6,1')->name('system.storage');

    Route::get('logs', [SuperAdmin\LogController::class, 'index'])->name('logs.index');
    Route::get('logs/feed', [SuperAdmin\LogController::class, 'feed'])->name('logs.feed');

    Route::get('missing-files', [SuperAdmin\MissingFilesController::class, 'index'])->name('missing-files.index');
    Route::post('missing-files/{document}/notify', [SuperAdmin\MissingFilesController::class, 'notify'])->middleware('throttle:20,1')->name('missing-files.notify');

    Route::get('terms', [SuperAdmin\TermController::class, 'index'])->name('terms.index');
    Route::post('terms', [SuperAdmin\TermController::class, 'store'])->name('terms.store');
    Route::post('terms/{term}/current', [SuperAdmin\TermController::class, 'current'])->name('terms.current');
});

Route::middleware(['auth', 'verified', 'permission:reports.view'])->group(function () {
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export/{type}', [ReportController::class, 'export'])->name('reports.export');
});

Route::get('announcements/board', AnnouncementBoardController::class)->middleware(['auth', 'verified'])->name('notices.index');

Route::middleware(['auth'])->group(function () {
    // Open to whoever is signed in during an impersonation, since that is the person being viewed.
    Route::post('impersonation/stop', [SuperAdmin\ImpersonationController::class, 'stop'])->name('impersonation.stop');
    Route::post('term/select', [TermSelectionController::class, 'store'])->name('term.select');
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('avatars/{user}', [ProfilePhotoController::class, 'show'])->name('avatar');
    Route::post('profile/photo', [ProfilePhotoController::class, 'store'])->middleware('throttle:uploads')->name('profile.photo.store');
    Route::delete('profile/photo', [ProfilePhotoController::class, 'destroy'])->name('profile.photo.destroy');
    Route::get('profile', [AccountController::class, 'profile'])->name('profile');
    Route::get('settings', [AccountController::class, 'settings'])->name('settings');
});

require __DIR__.'/auth.php';

Route::post('logout', function (Request $request) {
    // Logging out ends the account's sessions in every browser and device, not only this one.
    DB::table('sessions')->where('user_id', $request->user()->id)->delete();
    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');
