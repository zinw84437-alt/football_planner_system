<?php

/**
 * Web and session API routes for the Football Planner System.
 *
 * @category Routes
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClubSettingsController;
use App\Http\Controllers\CompetitionController;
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

    // Admin User Management (Module 4)
    Route::get('/admin/users', [AdminUserController::class, 'index'])
        ->name('admin.users');
    Route::get('/api/admin/users', [AdminUserController::class, 'list'])
        ->name('api.admin.users.list');
    Route::post('/api/admin/users', [AdminUserController::class, 'store'])
        ->name('api.admin.users.store');
    Route::put('/api/admin/users/{id}', [AdminUserController::class, 'update'])
        ->name('api.admin.users.update');
    Route::patch(
        '/api/admin/users/{id}/status',
        [AdminUserController::class, 'toggleStatus']
    )->name('api.admin.users.status');
    Route::delete(
        '/api/admin/users/{id}',
        [AdminUserController::class, 'destroy']
    )->name('api.admin.users.destroy');
});

Route::middleware(['planner.auth', 'role:admin,coach'])->group(function () {
    Route::get('/api/rbac/coach-area', function () {
        return response()->json(['area' => 'coach']);
    })->name('rbac.coach');

    // Club Settings & Team Profile (Module 4)
    Route::get('/settings', [ClubSettingsController::class, 'index'])
        ->name('settings.index');
    Route::get('/api/club-settings', [ClubSettingsController::class, 'show'])
        ->name('api.settings.show');
    Route::put('/api/club-settings', [ClubSettingsController::class, 'update'])
        ->name('api.settings.update');
    Route::post(
        '/api/club-settings/logo',
        [ClubSettingsController::class, 'uploadLogo']
    )->name('api.settings.logo');

    // Competitions & Squad Assignment Management (Module 5 - Admin & Coach)
    Route::post('/api/competitions', [CompetitionController::class, 'store'])
        ->name('api.competitions.store');
    Route::put(
        '/api/competitions/{id}',
        [CompetitionController::class, 'update']
    )->name('api.competitions.update');
    Route::delete(
        '/api/competitions/{id}',
        [CompetitionController::class, 'destroy']
    )->name('api.competitions.destroy');
    Route::post(
        '/api/competitions/{competitionId}/teams',
        [CompetitionController::class, 'storeTeam']
    )->name('api.competitions.teams.store');
    Route::delete(
        '/api/competition-teams/{teamId}',
        [CompetitionController::class, 'destroyTeam']
    )->name('api.competitions.teams.destroy');
    Route::post(
        '/api/competitions/{competitionId}/squad',
        [CompetitionController::class, 'assignPlayer']
    )->name('api.competitions.squad.assign');
    Route::delete(
        '/api/competition-squad/{assignmentId}',
        [CompetitionController::class, 'removePlayer']
    )->name('api.competitions.squad.remove');
});

Route::middleware(['planner.auth', 'role:admin,coach,player'])->group(
    function () {
        // Competitions & Squad Assignment View (Module 5 - All Members)
        Route::get('/competitions', [CompetitionController::class, 'index'])
            ->name('competitions.index');
        Route::get('/api/competitions', [CompetitionController::class, 'list'])
            ->name('api.competitions.list');
    }
);

Route::middleware(['planner.auth', 'role:player'])->group(function () {
    Route::get('/api/rbac/player-area', function () {
        return response()->json(['area' => 'player']);
    })->name('rbac.player');
});
