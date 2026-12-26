<?php

/**
 * Data access contract for club settings and team profile.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
interface ClubSettingsDaoInterface
{
    /**
     * Get the club settings singleton record.
     *
     * @return array<string, mixed>
     */
    public function getClubSettings(): array;

    /**
     * Get the team profile singleton record.
     *
     * @return array<string, mixed>
     */
    public function getTeamProfile(): array;

    /**
     * Update both club_settings and team_profile records.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateProfile(array $data): array;

    /**
     * Update the team logo path in team_profile.
     *
     * @return array<string, mixed>
     */
    public function updateLogo(string $logoPath): array;
}
