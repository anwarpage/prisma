<?php

use App\Http\Controllers\AcademicMasterController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\InternController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\MentorController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SecurityController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'marketing.home')->name('landing');
Route::view('/tentang', 'marketing.tentang')->name('tentang');
Route::view('/fitur', 'marketing.fitur')->name('fitur');
Route::view('/panduan', 'marketing.panduan')->name('panduan');
Route::redirect('/docs', '/panduan', 301);

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:30,1')->name('login.submit');
Route::get('/login/two-factor', [AuthController::class, 'showTwoFactorChallenge'])->name('two-factor.login');
Route::post('/login/two-factor', [AuthController::class, 'verifyTwoFactorChallenge'])->middleware('throttle:20,1')->name('two-factor.verify');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'active', 'workflow'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/activities/mark-all-read', [ActivityController::class, 'markAllRead'])->name('dashboard.activities.mark-all-read');
    Route::patch('/dashboard/activities/{activityLog}/read', [ActivityController::class, 'markRead'])->name('dashboard.activities.read');
    Route::get('/dashboard/photos/{type}/{id}', [ArchiveController::class, 'showPhoto'])->name('dashboard.photos.show');

    Route::get('/dashboard/interns/{intern}', [DashboardController::class, 'showIntern'])->name('dashboard.interns.show');
    Route::post('/dashboard/interns', [InternController::class, 'storeIntern'])->name('dashboard.interns.store');
    Route::patch('/dashboard/interns/{intern}/status', [InternController::class, 'updateInternStatus'])->name('dashboard.interns.status');
    Route::post('/dashboard/onboarding', [InternController::class, 'submitOnboarding'])->name('dashboard.onboarding');
    Route::patch('/dashboard/interns/{intern}/metadata', [InternController::class, 'updateInternMetadata'])->name('dashboard.interns.metadata');
    Route::patch('/dashboard/interns/{intern}/project', [InternController::class, 'toggleInternProject'])->name('dashboard.interns.project');

    // Absen & Logbook Harian + Ekspor PDF Bulanan
    Route::post('/dashboard/logbooks', [LogbookController::class, 'store'])->name('dashboard.logbooks.store');
    Route::patch('/dashboard/logbooks/{logbook}', [LogbookController::class, 'update'])->name('dashboard.logbooks.update');
    Route::delete('/dashboard/logbooks/{logbook}', [LogbookController::class, 'destroy'])->name('dashboard.logbooks.destroy');
    Route::patch('/dashboard/logbooks/{logbook}/review', [LogbookController::class, 'review'])->name('dashboard.logbooks.review');
    Route::post('/dashboard/logbooks/bulk-approve', [LogbookController::class, 'bulkApprove'])->name('dashboard.logbooks.bulk-approve');
    Route::get('/dashboard/logbooks/pdf', [LogbookController::class, 'exportPdf'])->name('dashboard.logbooks.pdf');

    // Proyek Akhir (Halaman Dedicated Detail/Buat/Edit) + Catatan Diskusi & Riwayat
    Route::get('/dashboard/projects/create', [DashboardController::class, 'createProject'])->name('dashboard.projects.create');
    Route::get('/dashboard/projects/{project}', [DashboardController::class, 'showProject'])->name('dashboard.projects.show');
    Route::get('/dashboard/projects/{project}/edit', [DashboardController::class, 'editProject'])->name('dashboard.projects.edit');
    Route::post('/dashboard/projects', [ProjectController::class, 'store'])->name('dashboard.projects.store');
    Route::patch('/dashboard/projects/{project}', [ProjectController::class, 'update'])->name('dashboard.projects.update');
    Route::delete('/dashboard/projects/{project}', [ProjectController::class, 'destroy'])->name('dashboard.projects.destroy');
    Route::post('/dashboard/projects/{project}/milestones', [ProjectController::class, 'storeMilestone'])->name('dashboard.projects.milestones.store');
    Route::patch('/dashboard/projects/{project}/milestones/{milestone}', [ProjectController::class, 'updateMilestone'])->name('dashboard.projects.milestones.update');
    Route::delete('/dashboard/projects/{project}/milestones/{milestone}', [ProjectController::class, 'destroyMilestone'])->name('dashboard.projects.milestones.destroy');

    Route::get('/dashboard/mentors/{mentor}', [DashboardController::class, 'showMentor'])->name('dashboard.mentors.show');
    Route::post('/dashboard/mentors', [MentorController::class, 'storeMentor'])->name('dashboard.mentors.store');
    Route::post('/dashboard/mentor-onboarding', [MentorController::class, 'submitMentorOnboarding'])->name('dashboard.mentor.onboarding');
    Route::patch('/dashboard/mentors/{mentor}/division', [MentorController::class, 'updateDivision'])->name('dashboard.mentors.division');
    Route::post('/dashboard/mentors/assign', [MentorController::class, 'assignInternsToMentor'])->name('dashboard.mentors.assign');
    Route::patch('/dashboard/mentors/interns/{intern}/placement', [MentorController::class, 'updatePlacement'])->name('dashboard.mentors.placement');
    Route::patch('/dashboard/mentors/interns/{intern}/unassign', [MentorController::class, 'unassignInternFromMentor'])->name('dashboard.mentors.unassign');
    Route::delete('/dashboard/mentors/{mentor}', [MentorController::class, 'destroyMentor'])->name('dashboard.mentors.destroy');

    // Master Divisi / Fungsi Dinamis
    Route::post('/dashboard/divisions', [DivisionController::class, 'store'])->name('dashboard.divisions.store');
    Route::patch('/dashboard/divisions/{division}', [DivisionController::class, 'update'])->name('dashboard.divisions.update');
    Route::patch('/dashboard/divisions/{division}/toggle', [DivisionController::class, 'toggleActive'])->name('dashboard.divisions.toggle');
    Route::delete('/dashboard/divisions/{division}', [DivisionController::class, 'destroy'])->name('dashboard.divisions.destroy');

    Route::post('/dashboard/letters', [ArchiveController::class, 'storeLetter'])->name('dashboard.letters.store');
    Route::patch('/dashboard/letters/{letter}', [ArchiveController::class, 'updateLetter'])->name('dashboard.letters.update');
    Route::delete('/dashboard/letters/{letter}', [ArchiveController::class, 'destroyLetter'])->name('dashboard.letters.destroy');
    Route::get('/dashboard/archives/{type}/{id}/preview', [ArchiveController::class, 'previewArchive'])->name('dashboard.archives.preview');
    Route::get('/dashboard/archives/{type}/{id}/download', [ArchiveController::class, 'downloadArchive'])->name('dashboard.archives.download');

    Route::post('/dashboard/evaluation-aspects', [EvaluationController::class, 'storeAspect'])->name('dashboard.evaluation-aspects.store');
    Route::patch('/dashboard/evaluation-aspects/reorder', [EvaluationController::class, 'reorderAspects'])->name('dashboard.evaluation-aspects.reorder');
    Route::patch('/dashboard/evaluation-aspects/{aspect}', [EvaluationController::class, 'updateAspect'])->name('dashboard.evaluation-aspects.update');
    Route::delete('/dashboard/evaluation-aspects/{aspect}', [EvaluationController::class, 'destroyAspect'])->name('dashboard.evaluation-aspects.destroy');
    Route::post('/dashboard/interns/{intern}/evaluations/{period}', [EvaluationController::class, 'storeMonthlyEvaluation'])->whereNumber('period')->name('dashboard.evaluations.monthly.store');
    Route::post('/dashboard/mentor-feedback', [EvaluationController::class, 'storeMentorFeedback'])->name('dashboard.evaluations.feedback.store');

    Route::post('/dashboard/profile', [AccountController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::post('/dashboard/profile/credentials', [AccountController::class, 'updateCredentials'])->name('dashboard.credentials.update');
    Route::post('/dashboard/settings', [AccountController::class, 'updateSettings'])->name('dashboard.settings.update');

    // Keamanan Akun (Ubah Sandi Kuat, Ganti Email via OTP, Google Authenticator 2FA)
    Route::post('/dashboard/settings/security/password', [SecurityController::class, 'updatePassword'])->name('dashboard.settings.security.password');
    Route::post('/dashboard/settings/security/email/request', [SecurityController::class, 'requestEmailChange'])->middleware('throttle:10,1')->name('dashboard.settings.security.email.request');
    Route::post('/dashboard/settings/security/email/verify', [SecurityController::class, 'verifyEmailChange'])->middleware('throttle:15,1')->name('dashboard.settings.security.email.verify');
    Route::delete('/dashboard/settings/security/email/cancel', [SecurityController::class, 'cancelEmailChange'])->name('dashboard.settings.security.email.cancel');
    Route::post('/dashboard/settings/security/2fa/setup', [SecurityController::class, 'startTwoFactorSetup'])->name('dashboard.settings.security.2fa.setup');
    Route::delete('/dashboard/settings/security/2fa/setup', [SecurityController::class, 'cancelTwoFactorSetup'])->name('dashboard.settings.security.2fa.cancel');
    Route::post('/dashboard/settings/security/2fa/confirm', [SecurityController::class, 'confirmTwoFactor'])->middleware('throttle:15,1')->name('dashboard.settings.security.2fa.confirm');
    Route::post('/dashboard/settings/security/2fa/recovery-codes', [SecurityController::class, 'regenerateRecoveryCodes'])->name('dashboard.settings.security.2fa.recovery');
    Route::delete('/dashboard/settings/security/2fa', [SecurityController::class, 'disableTwoFactor'])->name('dashboard.settings.security.2fa.disable');

    Route::post('/dashboard/settings/sessions/revoke-others', [AccountController::class, 'revokeOtherSessionsAction'])->name('dashboard.settings.sessions.revoke-others');
    Route::delete('/dashboard/settings/sessions/{sessionId}', [AccountController::class, 'revokeSingleSession'])->name('dashboard.settings.sessions.destroy');
    Route::patch('/dashboard/office-quota', [AccountController::class, 'updateOfficeQuota'])->name('dashboard.office-quota.update');
    Route::patch('/dashboard/settings/policies', [AccountController::class, 'updateOfficePolicies'])->name('dashboard.settings.policies.update');
    Route::patch('/dashboard/settings/pdf-identity', [AccountController::class, 'updatePdfIdentity'])->name('dashboard.settings.pdf-identity.update');

    // Master Data Akademik (Institusi & Program Studi + Merge)
    Route::post('/dashboard/settings/institutions', [AcademicMasterController::class, 'storeInstitution'])->name('dashboard.settings.institutions.store');
    Route::patch('/dashboard/settings/institutions/{institution}', [AcademicMasterController::class, 'updateInstitution'])->name('dashboard.settings.institutions.update');
    Route::post('/dashboard/settings/institutions/{institution}/merge', [AcademicMasterController::class, 'mergeInstitution'])->name('dashboard.settings.institutions.merge');
    Route::delete('/dashboard/settings/institutions/{institution}', [AcademicMasterController::class, 'destroyInstitution'])->name('dashboard.settings.institutions.destroy');
    Route::post('/dashboard/settings/majors', [AcademicMasterController::class, 'storeMajor'])->name('dashboard.settings.majors.store');
    Route::patch('/dashboard/settings/majors/{major}', [AcademicMasterController::class, 'updateMajor'])->name('dashboard.settings.majors.update');
    Route::post('/dashboard/settings/majors/{major}/merge', [AcademicMasterController::class, 'mergeMajor'])->name('dashboard.settings.majors.merge');
    Route::delete('/dashboard/settings/majors/{major}', [AcademicMasterController::class, 'destroyMajor'])->name('dashboard.settings.majors.destroy');
    Route::post('/dashboard/accounts', [AccountController::class, 'storeStaffAccount'])->name('dashboard.accounts.store');
    Route::patch('/dashboard/accounts/{account}', [AccountController::class, 'updateAccount'])->name('dashboard.accounts.update');
});
