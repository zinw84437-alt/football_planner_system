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
     * Display the club settings page.
     */
    public function index(): View
    {
        $data = $this->clubSettingsService->getProfileData();

        return view('settings.index', [
            'teamProfile' => $data['team_profile'],
        ]);
    }

    /**
     * Return club settings and team profile as JSON.
     */
    public function show(): JsonResponse
    {
        return response()->json(
            $this->clubSettingsService->getProfileData()
        );
    }

    /**
     * Update club settings and team profile.
     */
    public function update(UpdateClubSettingsRequest $request): JsonResponse
    {
        $result = $this->clubSettingsService->updateProfile(
            $request->validated()
        );

        return response()->json($result);
    }

    /**
     * Upload and update the club team logo.
     */
    public function uploadLogo(UploadClubLogoRequest $request): JsonResponse
    {
        $file = $request->file('logo');
        $result = $this->clubSettingsService->updateLogo($file);

        return response()->json($result);
    }
}
