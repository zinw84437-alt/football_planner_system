<?php

/**
 * Middleware to require an authenticated session (401 on API/JSON).
 *
 * @category Middleware
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class EnsureAuthenticated
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Please sign in first.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        return $next($request);
    }
}
