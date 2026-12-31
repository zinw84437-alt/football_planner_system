<?php

/**
 * Service contract for personal account profile editing across all roles.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;

/**
 * SystemName : Football Planner System
 * ModuleName : Profile
 */
interface ProfileServiceInterface
{
    /**
     * Get the authenticated user's profile data.
     */
    public function getProfile(?User $user): array;

    /**
     * Update personal profile fields and optional password.
     */
    public function updateProfile(?User $user, array $payload): array;

    /**
     * Store uploaded profile avatar image and return updated profile.
     */
    public function uploadAvatar(?User $user, UploadedFile $file): array;
}
