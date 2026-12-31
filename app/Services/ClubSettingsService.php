<?php

/**
 * Service implementation for club settings and team profile.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\ClubSettingsDaoInterface;
use App\Contracts\Services\ClubSettingsServiceInterface;
use Illuminate\Http\UploadedFile;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class ClubSettingsService implements ClubSettingsServiceInterface
{
    private ClubSettingsDaoInterface $clubSettingsDao;

    /**
     * Create a new ClubSettingsService instance.
     */
    public function __construct(ClubSettingsDaoInterface $clubSettingsDao)
    {
        $this->clubSettingsDao = $clubSettingsDao;
    }

    /**
     * Get combined club settings and team profile data.
     *
     * @return array<string, mixed>
     */
    public function getProfileData(): array
    {
        return [
            'settings' => $this->clubSettingsDao->getClubSettings(),
            'team_profile' => $this->clubSettingsDao->getTeamProfile(),
        ];
    }

    /**
     * Update club settings and team profile fields.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateProfile(array $data): array
    {
        $clean = [
            'team_name' => trim((string) ($data['team_name'] ?? '')),
            'coach_name' => trim((string) ($data['coach_name'] ?? '')),
            'home_venue' => trim((string) ($data['home_venue'] ?? '')),
            'competition' => trim((string) ($data['competition'] ?? '')),
            'season' => trim((string) ($data['season'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
        ];

        $profile = $this->clubSettingsDao->updateProfile($clean);

        return [
            'settings' => $this->clubSettingsDao->getClubSettings(),
            'team_profile' => $profile,
        ];
    }

    /**
     * Store an uploaded team logo and update team_profile.
     *
     * @return array<string, mixed>
     */
    public function updateLogo(UploadedFile $file): array
    {
        $dir = public_path('uploads/teams');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'team_logo_' . time() . '.' . $ext;
        $file->move($dir, $filename);

        $relativePath = 'uploads/teams/' . $filename;
        $profile = $this->clubSettingsDao->updateLogo($relativePath);

        return [
            'team_profile' => $profile,
        ];
    }
}
