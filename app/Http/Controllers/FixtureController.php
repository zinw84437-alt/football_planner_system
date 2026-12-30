<?php

/**
 * HTTP controller for fixtures, results, match events, and standings.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\FixtureServiceInterface;
use App\Http\Requests\BatchScheduleFixturesRequest;
use App\Http\Requests\StoreFixtureRequest;
use App\Http\Requests\StoreMatchEventRequest;
use App\Http\Requests\UpdateMatchResultRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
class FixtureController extends Controller
{
    /**
     * Fixture service instance.
     *
     * @var FixtureServiceInterface
     */
    private FixtureServiceInterface $fixtureService;

    /**
     * Create a new controller instance.
     */
    public function __construct(FixtureServiceInterface $fixtureService)
    {
        $this->fixtureService = $fixtureService;
    }

    /**
     * Render the fixtures, results, events, and standings workspace.
     */
    public function index(Request $request): View
    {
        $compId = $request->query('competition_id');
        $overview = $this->fixtureService->getOverview(
            $compId !== null && $compId !== '' ? (int) $compId : null
        );

        return view('fixtures.index', [
            'overview' => $overview,
            'currentRole' => $request->user()?->role ?? 'guest',
        ]);
    }

    /**
     * Render the tournament league standings and published rules page.
     */
    public function league(Request $request): View|Response
    {
        $user = $request->user();
        $isVarsityCoach = $user
            && $user->role === 'coach'
            && empty($user->coach_competition_team_id);

        if ($isVarsityCoach) {
            return response()->view('errors.403', [], 403);
        }

        return view('league.index', [
            'league' => $this->fixtureService->getLeagueData(),
            'currentRole' => $user?->role ?? 'guest',
        ]);
    }

    /**
     * Return fixtures, standings, and player stats as JSON.
     */
    public function overview(Request $request): JsonResponse
    {
        $compId = $request->query('competition_id');
        $overview = $this->fixtureService->getOverview(
            $compId !== null && $compId !== '' ? (int) $compId : null
        );

        return response()->json([
            'status' => 'ok',
            'data' => $overview,
        ]);
    }

    /**
     * Create an individual fixture or competition match.
     */
    public function store(StoreFixtureRequest $request): JsonResponse
    {
        try {
            $match = $this->fixtureService->createMatch($request->validated());

            return response()->json([
                'status' => 'created',
                'data' => $match,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Generate batch-randomized round-robin fixtures.
     */
    public function batchSchedule(
        BatchScheduleFixturesRequest $request
    ): JsonResponse {
        try {
            $matches = $this->fixtureService->generateBatchSchedule(
                $request->validated()
            );

            return response()->json([
                'status' => 'created',
                'data' => $matches,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Update match score and status.
     */
    public function updateResult(
        UpdateMatchResultRequest $request,
        string $matchType,
        int $id
    ): JsonResponse {
        try {
            $match = $this->fixtureService->updateResult(
                $matchType,
                $id,
                $request->validated()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $match,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a fixture or competition match.
     */
    public function destroy(string $matchType, int $id): JsonResponse
    {
        $deleted = $this->fixtureService->deleteMatch($matchType, $id);

        return response()->json([
            'status' => $deleted ? 'ok' : 'error',
        ], $deleted ? 200 : 404);
    }

    /**
     * List all events for a match.
     */
    public function events(string $matchType, int $id): JsonResponse
    {
        try {
            $data = $this->fixtureService->getMatchEvents($matchType, $id);

            return response()->json([
                'status' => 'ok',
                'data' => $data,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 404);
        }
    }

    /**
     * Store a goal, card, or injury event.
     */
    public function storeEvent(
        StoreMatchEventRequest $request,
        string $matchType,
        int $id
    ): JsonResponse {
        try {
            $data = $this->fixtureService->recordEvent(
                $matchType,
                $id,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'created',
                'data' => $data,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a goal, card, or injury event.
     */
    public function destroyEvent(string $eventType, int $eventId): JsonResponse
    {
        $deleted = $this->fixtureService->deleteEvent($eventType, $eventId);

        return response()->json([
            'status' => $deleted ? 'ok' : 'error',
        ], $deleted ? 200 : 404);
    }
}
