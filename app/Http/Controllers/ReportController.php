<?php

/**
 * HTTP controller for private coach-to-admin team requirement reports.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\ReportServiceInterface;
use App\Http\Requests\AdminUpdateReportRequest;
use App\Http\Requests\StoreTeamReportRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
class ReportController extends Controller
{
    /**
     * Report service instance.
     *
     * @var ReportServiceInterface
     */
    private ReportServiceInterface $reportService;

    /**
     * Create a new controller instance.
     */
    public function __construct(ReportServiceInterface $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * Render the private coach-to-admin reports workspace.
     */
    public function index(Request $request): View
    {
        $overview = $this->reportService->getOverview($request->user());

        return view('reports.index', [
            'overview' => $overview,
            'currentRole' => $request->user()?->role ?? 'guest',
            'currentUserId' => $request->user()?->id ?? 0,
        ]);
    }

    /**
     * Return role-scoped private reports as JSON.
     */
    public function list(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->reportService->getOverview($request->user()),
        ]);
    }

    /**
     * Store a new private coach-to-admin report.
     */
    public function store(StoreTeamReportRequest $request): JsonResponse
    {
        $report = $this->reportService->submitReport(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'status' => 'created',
            'data' => $report,
        ], 201);
    }

    /**
     * Admin reviews report status and submits inline reply.
     */
    public function review(
        AdminUpdateReportRequest $request,
        int $id
    ): JsonResponse {
        try {
            $report = $this->reportService->reviewReport(
                $id,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $report,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Mark report as seen by Admin.
     */
    public function markAdminSeen(Request $request, int $id): JsonResponse
    {
        try {
            $report = $this->reportService->markAdminSeen($id, $request->user());

            return response()->json([
                'status' => 'ok',
                'data' => $report,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Clear coach_unread strictly for the submitting Coach.
     */
    public function markCoachRead(Request $request, int $id): JsonResponse
    {
        try {
            $report = $this->reportService->markCoachRead($id, $request->user());

            return response()->json([
                'status' => 'ok',
                'data' => $report,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a report.
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        try {
            $deleted = $this->reportService->deleteReport($id, $request->user());

            return response()->json([
                'status' => $deleted ? 'ok' : 'error',
            ], $deleted ? 200 : 404);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 403);
        }
    }
}
