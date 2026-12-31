<?php

/**
 * HTTP controller for public fan portal and admin fan announcements.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\FanPortalServiceInterface;
use App\Http\Requests\StoreFanAnnouncementRequest;
use App\Http\Requests\UpdateFanAnnouncementRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
class FanPortalController extends Controller
{
    /**
     * Fan portal service instance.
     */
    private FanPortalServiceInterface $fanPortalService;

    /**
     * Create a new controller instance.
     */
    public function __construct(FanPortalServiceInterface $fanPortalService)
    {
        $this->fanPortalService = $fanPortalService;
    }

    /**
     * Render the public overview page or redirect guests to Fan Portal.
     */
    public function home(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('fans.index');
        }
        if ($user->role === 'player') {
            return redirect()->route('player.dashboard');
        }

        $announcements = $this->fanPortalService->getFanAnnouncements($user);
        $overview = $this->fanPortalService->getPortalOverview($user);

        return view('welcome', [
            'fanNews' => $announcements['fanNews'],
            'adminAnnouncements' => $announcements['adminAnnouncements'],
            'overview' => $overview,
        ]);
    }

    /**
     * Render the dedicated Admin Fan Announcements management page.
     */
    public function announcementsIndex(Request $request): View
    {
        $announcements = $this->fanPortalService->getFanAnnouncements(
            $request->user()
        );

        return view('fans.announcements_admin', [
            'fanNews' => $announcements['fanNews'],
            'adminAnnouncements' => $announcements['adminAnnouncements'],
        ]);
    }

    /**
     * Render the public Fan Portal page.
     */
    public function index(Request $request): View
    {
        $overview = $this->fanPortalService->getPortalOverview(
            $request->user()
        );

        return view('fans.index', [
            'overview' => $overview,
            'currentRole' => $request->user()?->role ?? 'guest',
        ]);
    }

    /**
     * Return full public fan portal overview payload as JSON.
     */
    public function overview(Request $request): JsonResponse
    {
        $overview = $this->fanPortalService->getPortalOverview(
            $request->user()
        );

        return response()->json([
            'status' => 'ok',
            'data' => $overview,
        ]);
    }

    /**
     * Return fan-targeted announcements for news feed or admin panel.
     */
    public function listAnnouncements(Request $request): JsonResponse
    {
        $data = $this->fanPortalService->getFanAnnouncements(
            $request->user()
        );

        return response()->json([
            'status' => 'ok',
            'data' => $data,
        ]);
    }

    /**
     * Store a new fan announcement (admin only, target_audience = fan).
     */
    public function storeAnnouncement(
        StoreFanAnnouncementRequest $request
    ): JsonResponse {
        try {
            $item = $this->fanPortalService->createAnnouncement(
                $request->validated(),
                $request->user()
            );

            return response()->json([
                'status' => 'created',
                'data' => $item,
            ], 201);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Update an existing fan announcement (admin only).
     */
    public function updateAnnouncement(
        UpdateFanAnnouncementRequest $request,
        int $id
    ): JsonResponse {
        try {
            $item = $this->fanPortalService->updateAnnouncement(
                $id,
                $request->validated()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $item,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Delete an existing fan announcement (admin only).
     */
    public function destroyAnnouncement(int $id): JsonResponse
    {
        try {
            $this->fanPortalService->deleteAnnouncement($id);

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
