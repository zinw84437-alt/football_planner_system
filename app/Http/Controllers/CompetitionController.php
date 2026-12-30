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
use App\Http\Requests\UpdateSquadAssignmentRequest;
use App\Contracts\Services\CompetitionServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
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
     * Block Varsity-only coaches from internal tournament views.
     */
    private function denyIfVarsityCoach(
        Request $request
    ): JsonResponse|Response|null {
        $user = $request->user();
        $isVarsityCoach = $user
            && $user->role === 'coach'
            && empty($user->coach_competition_team_id);

        if (!$isVarsityCoach) {
            return null;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->view('errors.403', [], 403);
    }

    /**
     * Display the competitions and squad assignment page.
     */
    public function index(Request $request): View|Response
    {
        $denied = $this->denyIfVarsityCoach($request);
        if ($denied !== null) {
            return $denied;
        }

        $compId = $request->integer('id') ?: null;
        $data = $this->competitionService->getOverviewData($compId);

        return view('competitions.index', $data);
    }

    /**
     * Return competitions, teams, and squad data as JSON.
     */
    public function list(Request $request): JsonResponse|Response
    {
        $denied = $this->denyIfVarsityCoach($request);
        if ($denied !== null) {
            return $denied;
        }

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
     * Update a participating team in a competition.
     */
    public function updateTeam(
        StoreCompetitionTeamRequest $request,
        int $teamId
    ): JsonResponse {
        $result = $this->competitionService->updateTeam(
            $teamId,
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
     * Update a competition squad player assignment.
     */
    public function updatePlayer(
        UpdateSquadAssignmentRequest $request,
        int $assignmentId
    ): JsonResponse {
        $result = $this->competitionService->updateSquadPlayer(
            $assignmentId,
            $request->validated()
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Update competition status.
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $status = (string) $request->input('status', '');
        $result = $this->competitionService->updateCompetitionStatus(
            $id,
            $status
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Randomly draw teams into Group A / Group B.
     */
    public function drawGroups(int $competitionId): JsonResponse
    {
        $result = $this->competitionService->randomDrawGroups(
            $competitionId
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Generate randomized round-robin fixtures for a competition.
     */
    public function drawFixtures(int $competitionId): JsonResponse
    {
        $result = $this->competitionService->randomDrawFixtures(
            $competitionId
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Store a single competition match with stage metadata.
     */
    public function storeMatch(
        Request $request,
        int $competitionId
    ): JsonResponse {
        $result = $this->competitionService->createSingleMatch(
            $competitionId,
            $request->only([
                'home_team_id',
                'home_placeholder',
                'away_team_id',
                'away_placeholder',
                'stage',
                'group_name',
                'kickoff',
                'venue',
            ])
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Save scoring and fair-play rules for a competition.
     */
    public function updateRules(Request $request, int $id): JsonResponse
    {
        $result = $this->competitionService->updateRules(
            $id,
            $request->only([
                'points_win',
                'points_draw',
                'points_loss',
                'tie_breakers',
                'card_yellow_pts',
                'card_red_pts',
                'rules_text',
            ])
        );

        return response()->json($result, (int) $result['status']);
    }

    /**
     * Clear scoring and fair-play rules for a competition.
     */
    public function clearRules(int $id): JsonResponse
    {
        $result = $this->competitionService->clearRules($id);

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
