<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\EventController;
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
    Route::get('/dashboard', function () {
        return view('admin.dashboard');
    })->name('dashboard');

    // Events Resource & Moderation
    Route::post('events/{event}/moderate', [EventController::class, 'moderate'])->name('events.moderate');
    Route::resource('events', EventController::class);
    Route::get('event', [EventController::class, 'index'])->name('event');

    // User Management (Admin CRUD)
    Route::resource('users', UserController::class);

    // Audit Trail
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
