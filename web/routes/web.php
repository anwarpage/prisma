<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'marketing.home')->name('landing');
Route::view('/tentang', 'marketing.tentang')->name('tentang');
Route::view('/fitur', 'marketing.fitur')->name('fitur');
Route::view('/panduan', 'marketing.panduan')->name('panduan');
Route::view('/docs', 'marketing.docs')->name('docs');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/dashboard/interns', [DashboardController::class, 'storeIntern'])->name('dashboard.interns.store');
    Route::patch('/dashboard/interns/{intern}/status', [DashboardController::class, 'updateInternStatus'])->name('dashboard.interns.status');
    Route::patch('/dashboard/interns/{intern}/metadata', [DashboardController::class, 'updateInternMetadata'])->name('dashboard.interns.metadata');

    Route::post('/dashboard/master-entity', [DashboardController::class, 'storeMasterEntity'])->name('dashboard.master.store');

    Route::post('/dashboard/letters', [DashboardController::class, 'storeLetter'])->name('dashboard.letters.store');
    Route::get('/dashboard/archives/{type}/{id}/preview', [DashboardController::class, 'previewArchive'])->name('dashboard.archives.preview');
    Route::get('/dashboard/archives/{type}/{id}/download', [DashboardController::class, 'downloadArchive'])->name('dashboard.archives.download');

    Route::post('/dashboard/projects', [DashboardController::class, 'updateProject'])->name('dashboard.projects.update');
    Route::patch('/dashboard/interns/{intern}/project', [DashboardController::class, 'toggleInternProject'])->name('dashboard.interns.project');
    Route::post('/dashboard/reviews', [DashboardController::class, 'storeReview'])->name('dashboard.reviews.store');
    Route::post('/dashboard/mentors', [DashboardController::class, 'storeMentor'])->name('dashboard.mentors.store');
    Route::post('/dashboard/mentors/assign', [DashboardController::class, 'assignInternsToMentor'])->name('dashboard.mentors.assign');
    Route::patch('/dashboard/mentors/interns/{intern}/unassign', [DashboardController::class, 'unassignInternFromMentor'])->name('dashboard.mentors.unassign');
    Route::delete('/dashboard/mentors/{mentor}', [DashboardController::class, 'destroyMentor'])->name('dashboard.mentors.destroy');
    Route::post('/dashboard/profile', [DashboardController::class, 'updateProfile'])->name('dashboard.profile.update');
    Route::post('/dashboard/profile/credentials', [DashboardController::class, 'updateCredentials'])->name('dashboard.credentials.update');
    Route::post('/dashboard/settings', [DashboardController::class, 'updateSettings'])->name('dashboard.settings.update');
    Route::patch('/dashboard/accounts/{account}', [DashboardController::class, 'updateAccount'])->name('dashboard.accounts.update');
});
