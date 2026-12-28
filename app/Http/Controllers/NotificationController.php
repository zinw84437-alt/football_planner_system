<?php

/**
 * HTTP controller for the unified notification engine.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\NotificationServiceInterface;
use App\Http\Requests\MarkNotificationReadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
class NotificationController extends Controller
{
    /**
     * Notification service instance.
     *
     * @var NotificationServiceInterface
     */
    private NotificationServiceInterface $service;

    /**
     * Create a new controller instance.
     */
    public function __construct(NotificationServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Sync automated notifications and return items with badge counts.
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getFeed($request->user()),
        ]);
    }

    /**
     * Persist read state for a single notification.
     */
    public function markRead(MarkNotificationReadRequest $request): JsonResponse
    {
        $data = $request->validated();
        $this->service->markRead(
            $request->user(),
            (string) $data['category'],
            (string) $data['target_type'],
            (int) $data['target_id']
        );

        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getFeed($request->user()),
        ]);
    }

    /**
     * Persist read state for all active notifications.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        $this->service->markAllRead($request->user());

        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getFeed($request->user()),
        ]);
    }
}
