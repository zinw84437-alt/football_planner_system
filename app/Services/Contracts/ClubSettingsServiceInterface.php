<?php

/**
 * Service contract for club settings and team profile operations.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services\Contracts;

use Illuminate\Http\UploadedFile;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
interface ClubSettingsServiceInterface
{
    /**
     * Get combined club settings and team profile data.
     *
     * @return array<string, mixed>
     */
    public function getProfileData(): array;

    /**
     * Update club settings and team profile fields.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateProfile(array $data): array;

    /**
     * Store an uploaded team logo and update team_profile.
     *
     * @return array<string, mixed>
     */
    public function updateLogo(UploadedFile $file): array;
}
