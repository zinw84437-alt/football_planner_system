<?php

/**
 * HTTP controller for the Player Dashboard and personal profile updates.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\PlayerDashboardServiceInterface;
use App\Http\Requests\UpdatePlayerProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
class PlayerDashboardController extends Controller
{
    /**
     * Player dashboard service instance.
     *
     * @var PlayerDashboardServiceInterface
     */
    private PlayerDashboardServiceInterface $playerDashboardService;

    /**
     * Create a new controller instance.
     */
    public function __construct(
        PlayerDashboardServiceInterface $playerDashboardService
    ) {
        $this->playerDashboardService = $playerDashboardService;
    }

    /**
     * Render the Player Dashboard & Profile page.
     */
    public function index(Request $request): View
    {
        $dashboard = $this->playerDashboardService->getDashboard($request->user());

        return view('player.index', [
            'dashboard' => $dashboard,
        ]);
    }

    /**
     * Return team-scoped dashboard data as JSON.
     */
    public function data(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->playerDashboardService->getDashboard($request->user()),
        ]);
    }

    /**
     * Update the authenticated player's profile and availability.
     */
    public function updateProfile(
        UpdatePlayerProfileRequest $request
    ): JsonResponse {
        $profile = $this->playerDashboardService->updateProfile(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'status' => 'ok',
            'data' => $profile,
        ]);
    }

    /**
     * Acknowledge a Coach notice as the authenticated player.
     */
    public function acknowledgeNotice(
        Request $request,
        int $id
    ): JsonResponse {
        $dashboard = $this->playerDashboardService->acknowledgeNotice(
            $request->user(),
            $id
        );

        return response()->json([
            'status' => 'ok',
            'data' => $dashboard,
        ]);
    }
}
