<?php

/**
 * HTTP controller for personal profile editing across all user roles.
 *
 * @category Controller
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Controllers;

use App\Contracts\Services\ProfileServiceInterface;
use App\Http\Requests\UpdateAccountProfileRequest;
use App\Http\Requests\UploadProfileAvatarRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Profile
 */
class ProfileController extends Controller
{
    /**
     * Profile service instance.
     *
     * @var ProfileServiceInterface
     */
    private ProfileServiceInterface $service;

    /**
     * Create a new controller instance.
     */
    public function __construct(ProfileServiceInterface $service)
    {
        $this->service = $service;
    }

    /**
     * Render the personal account profile page.
     */
    public function index(Request $request): View
    {
        return view('profile.index', [
            'profile' => $this->service->getProfile($request->user()),
        ]);
    }

    /**
     * Return the authenticated user's profile as JSON.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'data' => $this->service->getProfile($request->user()),
        ]);
    }

    /**
     * Update the authenticated user's profile details.
     */
    public function update(
        UpdateAccountProfileRequest $request
    ): JsonResponse {
        try {
            $profile = $this->service->updateProfile(
                $request->user(),
                $request->validated()
            );

            return response()->json([
                'status' => 'ok',
                'data' => $profile,
            ]);
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'status' => 'error',
                'message' => $exception->getMessage(),
            ], 422);
        }
    }

    /**
     * Upload a new profile avatar for the authenticated user.
     */
    public function uploadAvatar(
        UploadProfileAvatarRequest $request
    ): JsonResponse {
        $profile = $this->service->uploadAvatar(
            $request->user(),
            $request->file('avatar')
        );

        return response()->json([
            'status' => 'ok',
            'data' => $profile,
        ]);
    }
}
