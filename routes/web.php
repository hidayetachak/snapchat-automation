<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Api\BotController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\User\DashboardController;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────────────────────

Route::get('/', fn() => redirect()->route('login'));

// ── Auth ──────────────────────────────────────────────────────────────────────

Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',   [AuthController::class, 'login']);
    // Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    // Route::post('/register',[AuthController::class, 'register']);
});

Route::middleware('auth')->group(function () {
    Route::get('/account/password', [AuthController::class, 'showChangePassword'])->name('account.password');
    Route::put('/account/password', [AuthController::class, 'updatePassword'])->name('account.password.update');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ── User Panel ────────────────────────────────────────────────────────────────

Route::middleware(['auth'])->prefix('dashboard')->name('user.')->group(function () {
    Route::get('/',              [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/packages',      [DashboardController::class, 'packages'])->name('packages');
    Route::post('/packages/{package}/subscribe', [DashboardController::class, 'subscribe'])->name('subscribe');
    Route::get('/api-keys',      [DashboardController::class, 'apiKeys'])->name('api-keys');
    Route::post('/api-keys',     [DashboardController::class, 'generateApiKey'])->name('api-keys.generate');
    Route::delete('/api-keys/{apiKey}', [DashboardController::class, 'revokeApiKey'])->name('api-keys.revoke');
    Route::get('/history',       [DashboardController::class, 'uploadHistory'])->name('history');
});

// ── Admin Panel ───────────────────────────────────────────────────────────────

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/',  [AdminController::class, 'dashboard'])->name('dashboard');

    // Users
    Route::get('/users',                    [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}',             [AdminController::class, 'showUser'])->name('users.show');
    Route::post('/users/{user}/toggle',     [AdminController::class, 'toggleUser'])->name('users.toggle');
    Route::post('/users/{user}/grant-sub',  [AdminController::class, 'grantSubscription'])->name('users.grant-sub');
    Route::post('/subscriptions/{subscription}/activate', [AdminController::class, 'activateSubscription'])->name('subscriptions.activate');

    // Packages
    Route::get('/packages',              [AdminController::class, 'packages'])->name('packages');
    Route::get('/packages/create',       [AdminController::class, 'createPackage'])->name('packages.create');
    Route::post('/packages',             [AdminController::class, 'storePackage'])->name('packages.store');
    Route::get('/packages/{package}/edit',   [AdminController::class, 'editPackage'])->name('packages.edit');
    Route::put('/packages/{package}',        [AdminController::class, 'updatePackage'])->name('packages.update');
    Route::post('/packages/{package}/toggle',[AdminController::class, 'togglePackage'])->name('packages.toggle');

    // Subscriptions
    Route::get('/subscriptions', [AdminController::class, 'subscriptions'])->name('subscriptions');
});
