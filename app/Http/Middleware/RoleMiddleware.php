<?php

/**
 * Middleware to enforce strict role-based access control (401 / 403).
 *
 * @category Middleware
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class RoleMiddleware
{
    /**
     * Handle an incoming request and check allowed roles.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Please sign in first.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->isActive()) {
            Auth::logout();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'This account is disabled.',
                ], 403);
            }

            return response()->view('errors.403', [], 403);
        }

        if ($roles !== [] && ! $user->hasRole($roles)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'You do not have permission to do this.',
                ], 403);
            }

            return response()->view('errors.403', [], 403);
        }

        return $next($request);
    }
}
