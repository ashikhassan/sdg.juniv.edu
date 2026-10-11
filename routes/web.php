<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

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

    // Events Resource, Moderation & AI Assistant
    Route::post('events/suggest-sdgs', [EventController::class, 'suggestSdgs'])->name('events.suggest-sdgs');
    Route::post('events/{event}/moderate', [EventController::class, 'moderate'])->name('events.moderate');
    Route::resource('events', EventController::class);
    Route::get('event', [EventController::class, 'index'])->name('event');

    // User Management (Admin CRUD)
    Route::resource('users', UserController::class);

    // Audit Trail
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // System & AI Settings (Admin)
    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::post('settings/test-ai', [SettingController::class, 'testAi'])->name('settings.test-ai');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
