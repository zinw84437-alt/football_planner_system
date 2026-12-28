<?php

/**
 * HTTP controller for coach squad and lineup management.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\SquadServiceInterface;
use App\Http\Requests\StoreSquadPlayerRequest;
use App\Http\Requests\UpdateSquadPlayerRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
class SquadController extends Controller
{
    /**
     * Squad service instance.
     *
     * @var SquadServiceInterface
     */
    private SquadServiceInterface $squadService;

    /**
     * Create a new controller instance.
     */
    public function __construct(SquadServiceInterface $squadService)
    {
        $this->squadService = $squadService;
    }

    /**
     * Render the coach squad management page.
     */
    public function index(Request $request): View
    {
        $overview = $this->squadService->getSquadOverview($request->user());

        return view('squad.index', [
            'overview' => $overview,
            'currentRole' => $request->user()?->role ?? 'guest',
        ]);
    }

    /**
     * Return team-scoped squad data as JSON.
     */
    public function list(Request $request): JsonResponse
    {
        $overview = $this->squadService->getSquadOverview($request->user());

        return response()->json([
            'status' => 'ok',
            'data' => $overview,
        ]);
    }

    /**
     * Store a new squad player for the coach's team.
     */
    public function store(StoreSquadPlayerRequest $request): JsonResponse
    {
        try {
            $player = $this->squadService->createPlayer(
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'created',
                'data' => $player,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Update an existing squad player in the coach's team.
     */
    public function update(
        UpdateSquadPlayerRequest $request,
        int $id
    ): JsonResponse {
        try {
            $player = $this->squadService->updatePlayer(
                $id,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $player,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Remove a squad player from the coach's team.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $this->squadService->deletePlayer($id, $request->user());

            return response()->json([
                'status' => 'ok',
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}
