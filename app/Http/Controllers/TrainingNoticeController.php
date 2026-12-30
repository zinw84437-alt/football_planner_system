<?php

/**
 * HTTP controller for training plans and coach-to-player team notices.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\TrainingNoticeServiceInterface;
use App\Http\Requests\StoreNoticeReplyRequest;
use App\Http\Requests\StoreTeamNoticeRequest;
use App\Http\Requests\StoreTrainingSessionRequest;
use App\Http\Requests\UpdateTeamNoticeRequest;
use App\Http\Requests\UpdateTrainingSessionRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
class TrainingNoticeController extends Controller
{
    /**
     * Training and notice service instance.
     *
     * @var TrainingNoticeServiceInterface
     */
    private TrainingNoticeServiceInterface $service;

    /**
     * Create a new controller instance.
     */
    public function __construct(TrainingNoticeServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Render the training sessions management page.
     */
    public function trainingIndex(Request $request): View|Response
    {
        if ($this->isInternalCoach($request->user())) {
            return response()->view('errors.403', [], 403);
        }

        $overview = $this->service->getTrainingOverview($request->user());

        return view('training.index', [
            'overview' => $overview,
            'currentRole' => $request->user()?->role ?? 'guest',
        ]);
    }

    /**
     * Return training sessions overview as JSON.
     */
    public function trainingList(Request $request): JsonResponse
    {
        if ($this->isInternalCoach($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Training management is restricted to Varsity scope.',
            ], 403);
        }

        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getTrainingOverview($request->user()),
        ]);
    }

    /**
     * Create a training session.
     */
    public function storeTraining(
        StoreTrainingSessionRequest $request
    ): JsonResponse {
        if ($this->isInternalCoach($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Training management is restricted to Varsity scope.',
            ], 403);
        }

        $session = $this->service->createTrainingSession(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'status' => 'created',
            'data' => $session,
        ], 201);
    }

    /**
     * Update a training session.
     */
    public function updateTraining(
        UpdateTrainingSessionRequest $request,
        int $id
    ): JsonResponse {
        if ($this->isInternalCoach($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Training management is restricted to Varsity scope.',
            ], 403);
        }

        try {
            $session = $this->service->updateTrainingSession(
                $id,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $session,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete a training session.
     */
    public function destroyTraining(Request $request, int $id): JsonResponse
    {
        if ($this->isInternalCoach($request->user())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Training management is restricted to Varsity scope.',
            ], 403);
        }

        try {
            $deleted = $this->service->deleteTrainingSession(
                $id,
                $request->user()
            );

            return response()->json([
                'status' => $deleted ? 'ok' : 'error',
            ], $deleted ? 200 : 404);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Mark a training session notification as read.
     */
    public function markTrainingRead(Request $request, int $id): JsonResponse
    {
        $this->service->markTrainingRead($id, $request->user());

        return response()->json(['status' => 'ok']);
    }

    /**
     * Mark all training notifications as read for the signed-in user.
     */
    public function markAllTrainingRead(Request $request): JsonResponse
    {
        $this->service->markAllTrainingRead($request->user());

        return response()->json(['status' => 'ok']);
    }

    /**
     * Render the dedicated team notices workspace for Admin & Coaches.
     */
    public function noticesIndex(Request $request): View
    {
        $user = $request->user();

        return view('notices.index', [
            'notices' => $this->service->getStaffNotices($user),
            'currentRole' => $user?->role ?? 'guest',
            'currentUserId' => (int) ($user?->id ?? 0),
        ]);
    }

    /**
     * List team notices for #staffNoticesPanel.
     */
    public function listNotices(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getStaffNotices($request->user()),
        ]);
    }

    /**
     * Publish a coach-to-player team notice.
     */
    public function storeNotice(StoreTeamNoticeRequest $request): JsonResponse
    {
        $notice = $this->service->createStaffNotice(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'status' => 'created',
            'data' => $notice,
        ], 201);
    }

    /**
     * Update a team notice.
     */
    public function updateNotice(
        UpdateTeamNoticeRequest $request,
        int $id
    ): JsonResponse {
        try {
            $notice = $this->service->updateStaffNotice(
                $id,
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $notice,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 403);
        }
    }

    /**
     * Delete a team notice.
     */
    public function destroyNotice(Request $request, int $id): JsonResponse
    {
        try {
            $deleted = $this->service->deleteStaffNotice($id, $request->user());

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

    /**
     * Acknowledge a team notice.
     */
    public function acknowledgeNotice(
        Request $request,
        int $id
    ): JsonResponse {
        try {
            $this->service->acknowledgeNotice($id, $request->user());

            return response()->json(['status' => 'ok']);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 404);
        }
    }

    /**
     * Reply to a team notice.
     */
    public function replyNotice(
        StoreNoticeReplyRequest $request,
        int $id
    ): JsonResponse {
        try {
            $reply = $this->service->replyNotice(
                $id,
                (string) $request->validated('reply_text'),
                $request->user()
            );

            return response()->json([
                'status' => 'created',
                'data' => $reply,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 404);
        }
    }

    /**
     * Determine whether the signed-in user is a competition-only coach.
     */
    private function isInternalCoach(?User $user): bool
    {
        return $user !== null
            && $user->role === 'coach'
            && !empty($user->coach_competition_team_id);
    }
}
