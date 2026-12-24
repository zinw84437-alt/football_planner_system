<?php

/**
 * Data access implementation for club settings and team profile.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\ClubSettingsDaoInterface;
use App\Models\ClubSetting;
use App\Models\TeamProfile;
use Illuminate\Support\Facades\DB;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class ClubSettingsDao implements ClubSettingsDaoInterface
{
    /**
     * Get the club settings singleton record.
     *
     * @return array<string, mixed>
     */
    public function getClubSettings(): array
    {
        $row = ClubSetting::find(1);

        if (! $row) {
            $row = ClubSetting::create([
                'id' => 1,
                'club_name' => 'ကျွန်ုပ်တို့အသင်း',
                'competition' => '',
                'home_ground' => '',
                'season' => '2026/27',
            ]);
        }

        return $row->toArray();
    }

    /**
     * Get the team profile singleton record.
     *
     * @return array<string, mixed>
     */
    public function getTeamProfile(): array
    {
        $row = TeamProfile::find(1);

        if (! $row) {
            $club = $this->getClubSettings();
            $row = TeamProfile::create([
                'id' => 1,
                'team_name' => $club['club_name'] ?? 'ကျွန်ုပ်တို့အသင်း',
                'team_logo' => null,
                'description' => '',
                'coach_name' => '',
                'home_venue' => $club['home_ground'] ?? '',
                'competition' => $club['competition'] ?? '',
                'season' => $club['season'] ?? '2026/27',
            ]);
        }

        return $row->toArray();
    }

    /**
     * Update both club_settings and team_profile records.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateProfile(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $this->getClubSettings();
            $this->getTeamProfile();

            $teamName = (string) ($data['team_name'] ?? '');
            $competition = (string) ($data['competition'] ?? '');
            $homeVenue = (string) ($data['home_venue'] ?? '');
            $season = (string) ($data['season'] ?? '');
            $coachName = (string) ($data['coach_name'] ?? '');
            $description = (string) ($data['description'] ?? '');

            ClubSetting::where('id', 1)->update([
                'club_name' => $teamName,
                'competition' => $competition,
                'home_ground' => $homeVenue,
                'season' => $season,
            ]);

            TeamProfile::where('id', 1)->update([
                'team_name' => $teamName,
                'coach_name' => $coachName,
                'home_venue' => $homeVenue,
                'competition' => $competition,
                'season' => $season,
                'description' => $description,
            ]);

            return $this->getTeamProfile();
        });
    }

    /**
     * Update the team logo path in team_profile.
     *
     * @return array<string, mixed>
     */
    public function updateLogo(string $logoPath): array
    {
        $this->getTeamProfile();

        TeamProfile::where('id', 1)->update([
            'team_logo' => $logoPath,
        ]);

        return $this->getTeamProfile();
    }
}
