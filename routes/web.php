<?php

/**
 * Web and session API routes for the Football Planner System.
 *
 * @category Routes
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

use App\Http\Controllers\AuthController;
use App\Http\Controllers\SquadController;
use App\Http\Controllers\TrainingNoticeController;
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

// FP-007: Training Plans & Coach-to-Player Team Notices
Route::middleware(['planner.auth', 'role:admin,coach,player'])->group(function () {
    Route::get('/training', [TrainingNoticeController::class, 'trainingIndex'])
        ->name('training.index');
    Route::get(
        '/api/training',
        [TrainingNoticeController::class, 'trainingList']
    )->name('api.training.index');
    Route::post(
        '/api/training/mark-all-read',
        [TrainingNoticeController::class, 'markAllTrainingRead']
    )->name('api.training.readAll');
    Route::post(
        '/api/training/{id}/read',
        [TrainingNoticeController::class, 'markTrainingRead']
    )->name('api.training.read');

    Route::get('/api/notices', [TrainingNoticeController::class, 'listNotices'])
        ->name('api.notices.index');
    Route::post(
        '/api/notices/{id}/acknowledge',
        [TrainingNoticeController::class, 'acknowledgeNotice']
    )->name('api.notices.acknowledge');
    Route::post(
        '/api/notices/{id}/reply',
        [TrainingNoticeController::class, 'replyNotice']
    )->name('api.notices.reply');
});

Route::middleware(['planner.auth', 'role:admin,coach'])->group(function () {
    Route::get('/notices', [TrainingNoticeController::class, 'noticesIndex'])
        ->name('notices.index');
    Route::post(
        '/api/training',
        [TrainingNoticeController::class, 'storeTraining']
    )->name('api.training.store');
    Route::put(
        '/api/training/{id}',
        [TrainingNoticeController::class, 'updateTraining']
    )->name('api.training.update');
    Route::delete(
        '/api/training/{id}',
        [TrainingNoticeController::class, 'destroyTraining']
    )->name('api.training.destroy');

    Route::post(
        '/api/notices',
        [TrainingNoticeController::class, 'storeNotice']
    )->name('api.notices.store');
    Route::put(
        '/api/notices/{id}',
        [TrainingNoticeController::class, 'updateNotice']
    )->name('api.notices.update');
    Route::delete(
        '/api/notices/{id}',
        [TrainingNoticeController::class, 'destroyNotice']
    )->name('api.notices.destroy');
});
