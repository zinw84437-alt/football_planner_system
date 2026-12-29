<?php

/**
 * Controller for session login, logout, and current user state.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Contracts\Services\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class AuthController extends Controller
{
    private AuthServiceInterface $authService;

    /**
     * Create a new AuthController instance.
     */
    public function __construct(AuthServiceInterface $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Display the login page or redirect authenticated users.
     */
    public function showLogin(): View|RedirectResponse
    {
        $current = $this->authService->currentUser();
        if ($current) {
            if ($current->role === 'player') {
                return redirect()->route('player.dashboard');
            }

            return redirect()->intended('/');
        }

        return view('auth.login');
    }

    /**
     * Handle user login via session authentication.
     */
    public function login(LoginRequest $request): JsonResponse|RedirectResponse
    {
        $username = (string) $request->input('username');
        $password = (string) $request->input('password');
        $user = $this->authService->attemptLogin($username, $password);

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Username or password is incorrect.',
                ], 401);
            }

            return back()
                ->withInput($request->only('username'))
                ->withErrors([
                    'username' => 'အသုံးပြုသူအမည် သို့မဟုတ် စကားဝှက် မှားယွင်းနေပါသည်။',
                ]);
        }

        $targetUrl = $user->role === 'player'
            ? route('player.dashboard')
            : '/';

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'user' => [
                    'id' => $user->id,
                    'name' => $user->getDisplayName(),
                    'email' => $user->email,
                    'role' => $user->role,
                ],
                'redirect' => $targetUrl,
            ]);
        }

        if ($user->role === 'player') {
            return redirect()->route('player.dashboard');
        }

        return redirect()->intended('/');
    }

    /**
     * Log out the current user and clear session data.
     */
    public function logout(Request $request): JsonResponse|RedirectResponse
    {
        $this->authService->logout();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['ok' => true]);
        }

        return redirect()->route('login');
    }

    /**
     * Return the currently authenticated user or 401 for guests.
     */
    public function me(): JsonResponse
    {
        $user = $this->authService->currentUser();

        if (! $user) {
            return response()->json([
                'message' => 'Please sign in first.',
            ], 401);
        }

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->getDisplayName(),
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
