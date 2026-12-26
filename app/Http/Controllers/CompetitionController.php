<?php

/**
 * Controller for school competitions, teams, and squad assignments.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Http\Requests\AssignSquadPlayerRequest;
use App\Http\Requests\StoreCompetitionRequest;
use App\Http\Requests\StoreCompetitionTeamRequest;
use App\Contracts\Services\CompetitionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class CompetitionController extends Controller
{
    private CompetitionServiceInterface $competitionService;

    /**
     * Create a new CompetitionController instance.
     */
    public function __construct(
        CompetitionServiceInterface $competitionService
    ) {
        $this->competitionService = $competitionService;
    }

    /**
     * Display the competitions and squad assignment page.
     */
    public function index(Request $request): View
    {
        $compId = $request->integer('id') ?: null;
        $data = $this->competitionService->getOverviewData($compId);

        return view('competitions.index', $data);
    }

    /**
     * Return competitions, teams, and squad data as JSON.
     */
    public function list(Request $request): JsonResponse
    {
        $compId = $request->integer('id') ?: null;
        $data = $this->competitionService->getOverviewData($compId);

        return response()->json($data);
    }

    /**
     * Create a new school competition.
     */
    public function store(StoreCompetitionRequest $request): JsonResponse
    {
        $result = $this->competitionService->createCompetition(
            $request->validated(),
            (int) Auth::id()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Update an existing school competition.
     */
    public function update(
        StoreCompetitionRequest $request,
        int $id
    ): JsonResponse {
        $result = $this->competitionService->updateCompetition(
            $id,
            $request->validated()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Delete a school competition.
     */
    public function destroy(int $id): JsonResponse
    {
        $result = $this->competitionService->deleteCompetition($id);

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Add a participating team to a competition.
     */
    public function storeTeam(
        StoreCompetitionTeamRequest $request,
        int $competitionId
    ): JsonResponse {
        $result = $this->competitionService->createTeam(
            $competitionId,
            $request->validated()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Delete a participating team.
     */
    public function destroyTeam(int $teamId): JsonResponse
    {
        $result = $this->competitionService->deleteTeam($teamId);

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Assign a player to a participating team squad.
     */
    public function assignPlayer(
        AssignSquadPlayerRequest $request,
        int $competitionId
    ): JsonResponse {
        $result = $this->competitionService->assignSquadPlayer(
            $competitionId,
            $request->validated()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Remove a player from a competition squad.
     */
    public function removePlayer(int $assignmentId): JsonResponse
    {
        $result = $this->competitionService->removeSquadPlayer($assignmentId);

        return response()->json($result, (int) $result['status']);
    }
}
