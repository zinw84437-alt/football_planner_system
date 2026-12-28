<?php

/**
 * Web and session API routes for the Football Planner System.
 *
 * @category Routes
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FanPortalController;
use App\Http\Controllers\SquadController;
use Illuminate\Support\Facades\Route;

// Public / Fan (Guest) Home Page
Route::get('/', [FanPortalController::class, 'home'])->name('home');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('planner.auth')
    ->name('logout');

Route::get('/api/auth/me', [AuthController::class, 'me'])
    ->name('auth.me');

// Role-Isolated RBAC Endpoints (401 for Guest, 403 for wrong role)
Route::middleware(['planner.auth', 'role:admin'])->group(function () {
    Route::get('/api/rbac/admin-only', function () {
        return response()->json(['area' => 'admin']);
    })->name('rbac.admin');
});

Route::middleware(['planner.auth', 'role:admin,coach'])->group(function () {
    Route::get('/api/rbac/coach-area', function () {
        return response()->json(['area' => 'coach']);
    })->name('rbac.coach');
});

Route::middleware(['planner.auth', 'role:player'])->group(function () {
    Route::get('/api/rbac/player-area', function () {
        return response()->json(['area' => 'player']);
    })->name('rbac.player');
});

// Module 6: Coach Squad & Lineup Management
Route::middleware(['planner.auth', 'role:admin,coach,player'])->group(function () {
    Route::get('/squad', [SquadController::class, 'index'])
        ->name('squad.index');
    Route::get('/api/squad', [SquadController::class, 'list'])
        ->name('api.squad.index');
});

Route::middleware(['planner.auth', 'role:admin,coach'])->group(function () {
    Route::post('/api/squad/players', [SquadController::class, 'store'])
        ->name('api.squad.store');
    Route::put('/api/squad/players/{id}', [SquadController::class, 'update'])
        ->name('api.squad.update');
    Route::delete('/api/squad/players/{id}', [SquadController::class, 'destroy'])
        ->name('api.squad.destroy');
});

// FP-011: Public Fan Portal & Fan Announcements
Route::get('/fans', [FanPortalController::class, 'index'])
    ->name('fans.index');
Route::get('/api/fans/overview', [FanPortalController::class, 'overview'])
    ->name('api.fans.overview');
Route::get(
    '/api/fans/announcements',
    [FanPortalController::class, 'listAnnouncements']
)->name('api.fans.announcements.index');

Route::middleware(['planner.auth', 'role:admin'])->group(function () {
    Route::post(
        '/api/fans/announcements',
        [FanPortalController::class, 'storeAnnouncement']
    )->name('api.fans.announcements.store');
    Route::put(
        '/api/fans/announcements/{id}',
        [FanPortalController::class, 'updateAnnouncement']
    )->name('api.fans.announcements.update');
    Route::delete(
        '/api/fans/announcements/{id}',
        [FanPortalController::class, 'destroyAnnouncement']
    )->name('api.fans.announcements.destroy');
});
