<?php

/**
 * Controller for club settings and team profile management.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Http\Requests\UpdateClubSettingsRequest;
use App\Http\Requests\UploadClubLogoRequest;
use App\Contracts\Services\ClubSettingsServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class ClubSettingsController extends Controller
{
    private ClubSettingsServiceInterface $clubSettingsService;

    /**
     * Create a new ClubSettingsController instance.
     */
    public function __construct(
        ClubSettingsServiceInterface $clubSettingsService
    ) {
        $this->clubSettingsService = $clubSettingsService;
    }

    /**
     * Block competition-only coaches from Varsity club settings endpoints.
     */
    private function denyIfInternalCoach(Request $request): JsonResponse|Response|null
    {
        $user = $request->user();
        $isInternalCoach = $user
            && $user->role === 'coach'
            && !empty($user->coach_competition_team_id)
            && empty($user->coach_team_id);

        if (!$isInternalCoach) {
            return null;
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->view('errors.403', [], 403);
    }

    /**
     * Display the club settings page.
     */
    public function index(Request $request): View|Response
    {
        $denied = $this->denyIfInternalCoach($request);
        if ($denied !== null) {
            return $denied;
        }

        $data = $this->clubSettingsService->getProfileData();

        return view('settings.index', [
            'teamProfile' => $data['team_profile'],
        ]);
    }

    /**
     * Return club settings and team profile as JSON.
     */
    public function show(Request $request): JsonResponse|Response
    {
        $denied = $this->denyIfInternalCoach($request);
        if ($denied !== null) {
            return $denied;
        }

        return response()->json(
            $this->clubSettingsService->getProfileData()
        );
    }

    /**
     * Update club settings and team profile.
     */
    public function update(UpdateClubSettingsRequest $request): JsonResponse|Response
    {
        $denied = $this->denyIfInternalCoach($request);
        if ($denied !== null) {
            return $denied;
        }

        $result = $this->clubSettingsService->updateProfile(
            $request->validated()
        );

        return response()->json($result);
    }

    /**
     * Upload and update the club team logo.
     */
    public function uploadLogo(UploadClubLogoRequest $request): JsonResponse|Response
    {
        $denied = $this->denyIfInternalCoach($request);
        if ($denied !== null) {
            return $denied;
        }

        $file = $request->file('logo');
        $result = $this->clubSettingsService->updateLogo($file);

        return response()->json($result);
    }
}
