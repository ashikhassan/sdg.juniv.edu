<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\NewsletterSubscriptionController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriberController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Public Frontend Portal Routes
Route::get('/', [FrontendController::class, 'index'])->name('home');
Route::get('/goals/{id}', [FrontendController::class, 'goal'])->name('goals.show');
Route::get('/sdg/{id}', [FrontendController::class, 'goal'])->name('sdg.show');
Route::get('/initiatives', [FrontendController::class, 'activities'])->name('frontend.activities');
Route::get('/initiatives/{activity}', [FrontendController::class, 'activityShow'])->name('frontend.activities.show');

// Newsletter subscription (double opt-in)
Route::post('/newsletter/subscribe', [NewsletterSubscriptionController::class, 'store'])->middleware('throttle:5,10')->name('subscribe.store');
Route::get('/newsletter/confirm/{token}', [NewsletterSubscriptionController::class, 'confirm'])->name('subscribe.confirm');
Route::get('/newsletter/unsubscribe/{token}', [NewsletterSubscriptionController::class, 'showUnsubscribe'])->name('subscribe.unsubscribe');
Route::post('/newsletter/unsubscribe/{token}', [NewsletterSubscriptionController::class, 'unsubscribe'])->middleware('throttle:20,10')->name('subscribe.unsubscribe.store');
Route::post('/newsletter/resubscribe/{token}', [NewsletterSubscriptionController::class, 'resubscribe'])->middleware('throttle:10,10')->name('subscribe.resubscribe');
Route::get('/newsletter/privacy', [NewsletterSubscriptionController::class, 'policy'])->name('subscribe.policy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);

    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,60');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,15')->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,15')->name('password.store');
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
    Route::patch('users/{user}/approve', [UserController::class, 'approve'])->name('users.approve');
    Route::resource('users', UserController::class)->except('show');

    // Monthly PDF Newsletters (Admin)
    Route::get('newsletters/{newsletter}/pdf', [NewsletterController::class, 'pdf'])->name('newsletters.pdf');
    Route::resource('newsletters', NewsletterController::class)->except('show');

    // Newsletter subscribers (admins and moderators)
    Route::get('subscribers/export', [SubscriberController::class, 'export'])->name('subscribers.export');
    Route::patch('subscribers/{subscriber}/status', [SubscriberController::class, 'updateStatus'])->name('subscribers.status');
    Route::post('subscribers/{subscriber}/resend', [SubscriberController::class, 'resend'])->name('subscribers.resend');
    Route::resource('subscribers', SubscriberController::class)->only(['index', 'store', 'destroy']);

    // Audit Trail
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
    Route::get('audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');

    // System & AI Settings (Admin)
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/test-ai', [SettingController::class, 'testAi'])->name('settings.test-ai');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
