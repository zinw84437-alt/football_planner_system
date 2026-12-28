<?php

/**
 * Web and session API routes for the Football Planner System.
 *
 * @category Routes
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SquadController;
use Illuminate\Support\Facades\Route;

// Public / Fan (Guest) Home Page
Route::get('/', function () {
    return view('welcome');
})->name('home');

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

// Account Profile Editor (Admin, Coach & Player)
Route::middleware(['planner.auth', 'role:admin,coach,player'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'index'])
        ->name('profile.index');
    Route::get('/api/profile', [ProfileController::class, 'show'])
        ->name('api.profile.show');
    Route::put('/api/profile', [ProfileController::class, 'update'])
        ->name('api.profile.update');
    Route::post(
        '/api/profile/avatar',
        [ProfileController::class, 'uploadAvatar']
    )->name('api.profile.avatar');
});
