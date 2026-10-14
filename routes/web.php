<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Frontend Portal Routes
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/goals/{id}', [FrontendController::class, 'goal'])->name('goals.show');
Route::get('/sdg/{id}', [FrontendController::class, 'goal'])->name('sdg.show');
Route::get('/initiatives', [FrontendController::class, 'activities'])->name('frontend.activities');
Route::get('/initiatives/{activity}', [FrontendController::class, 'activityShow'])->name('frontend.activities.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/admin/register', [RegisteredUserController::class, 'create']);
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Activities Resource, Moderation & AI Assistant
    Route::post('activities/suggest-sdgs', [ActivityController::class, 'suggestSdgs'])->name('activities.suggest-sdgs');
    Route::post('activities/ai-generate', [ActivityController::class, 'aiGenerate'])->name('activities.ai-generate');
    Route::post('activities/{activity}/moderate', [ActivityController::class, 'moderate'])->name('activities.moderate');
    Route::resource('activities', ActivityController::class);
    Route::get('activity', [ActivityController::class, 'index'])->name('activity');

    // User Management (Admin CRUD)
    Route::resource('users', UserController::class);

    // Monthly PDF Newsletters (Admin)
    Route::get('newsletters/{newsletter}/pdf', [NewsletterController::class, 'pdf'])->name('newsletters.pdf');
    Route::resource('newsletters', NewsletterController::class)->except('show');

    // Audit Trail
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // System & AI Settings (Admin)
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/test-ai', [SettingController::class, 'testAi'])->name('settings.test-ai');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
