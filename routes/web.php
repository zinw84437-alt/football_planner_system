<?php

/**
 * Web and session API routes for the Football Planner System.
 *
 * @category Routes
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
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

// FP-009: Private Coach-to-Admin Reporting (Coach & Admin Only)
Route::middleware(['planner.auth', 'role:admin,coach'])->group(function () {
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');
    Route::get('/api/reports', [ReportController::class, 'list'])
        ->name('api.reports.index');
    Route::post('/api/reports', [ReportController::class, 'store'])
        ->name('api.reports.store');
    Route::post(
        '/api/reports/{id}/read',
        [ReportController::class, 'markCoachRead']
    )->name('api.reports.coachRead');
    Route::delete('/api/reports/{id}', [ReportController::class, 'destroy'])
        ->name('api.reports.destroy');
});

Route::middleware(['planner.auth', 'role:admin'])->group(function () {
    Route::put('/api/reports/{id}/review', [ReportController::class, 'review'])
        ->name('api.reports.review');
    Route::post('/api/reports/{id}/seen', [ReportController::class, 'markAdminSeen'])
        ->name('api.reports.adminSeen');
});
