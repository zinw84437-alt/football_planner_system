<?php

/**
 * Service implementation for player dashboard and profile updates.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\PlayerDashboardDaoInterface;
use App\Contracts\Services\PlayerDashboardServiceInterface;
use App\Models\User;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
class PlayerDashboardService implements PlayerDashboardServiceInterface
{
    /**
     * Player dashboard DAO instance.
     *
     * @var PlayerDashboardDaoInterface
     */
    private PlayerDashboardDaoInterface $dao;

    /**
     * Create a new service instance.
     */
    public function __construct(PlayerDashboardDaoInterface $dao)
    {
        $this->dao = $dao;
    }

    /**
     * Load team-scoped read-only dashboard data and player profile.
     */
    public function getDashboard(?User $user): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $profile = $this->dao->findPlayerProfile((int) $user->id);
        $teamId = $profile['team_id'] ?? null;
        $compTeamId = $profile['competition_team_id'] ?? null;
        $teamName = (string) ($profile['team_name'] ?? 'Team #1');

        $fixtures = $this->dao->listTeamFixtures(
            $teamName,
            $teamId === null ? $compTeamId : null
        );
        $training = $this->dao->listTeamTraining($teamId, (int) $user->id);
        $notices = $this->dao->listCoachNotices(
            $teamId,
            (int) $user->id,
            $teamId === null ? $compTeamId : null
        );
        $standings = $this->computeStandings(
            $this->dao->listCompletedFixtures()
        );
        $notifBadges = $this->dao->getPlayerNotificationSummary(
            (int) $user->id,
            $teamId
        );

        return [
            'profile' => $profile,
            'fixtures' => $fixtures,
            'training' => $training,
            'notices' => $notices,
            'standings' => $standings,
            'notifications' => $notifBadges,
        ];
    }

    /**
     * Update the authenticated player's profile and availability.
     */
    public function updateProfile(?User $user, array $payload): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $existing = $this->dao->findPlayerProfile((int) $user->id);
        $fullName = trim((string) (
            $payload['full_name'] ?? ($existing['full_name'] ?? '')
        ));

        $userFields = [
            'full_name' => $fullName,
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'bio' => trim((string) ($payload['bio'] ?? '')),
        ];

        $playerFields = [];
        if (!empty($existing['player_id'])) {
            $playerFields = [
                'full_name' => $fullName,
                'availability' => $payload['availability']
                    ?? ($existing['availability'] ?? 'available'),
                'availability_note' => trim(
                    (string) ($payload['availability_note'] ?? '')
                ),
                'availability_updated_at' => now(),
            ];
        }

        $this->dao->updatePlayerProfile(
            (int) $user->id,
            $existing['player_id'] ?? null,
            $userFields,
            $playerFields
        );

        return $this->dao->findPlayerProfile((int) $user->id);
    }

    /**
     * Acknowledge a Coach-to-Player notice as the current player.
     */
    public function acknowledgeNotice(?User $user, int $noticeId): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $this->dao->acknowledgeNotice($noticeId, (int) $user->id);

        return $this->getDashboard($user);
    }

    /**
     * Reply to a Coach-to-Player notice as the current player.
     */
    public function replyNotice(
        ?User $user,
        int $noticeId,
        string $replyText
    ): array {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $trimmed = trim($replyText);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Reply text cannot be empty.');
        }

        $this->dao->addNoticeReply($noticeId, (int) $user->id, $trimmed);

        return $this->getDashboard($user);
    }

    /**
     * Update team profile fields when authorized as team Captain.
     */
    public function updateCaptainTeam(?User $user, array $payload): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $profile = $this->dao->findPlayerProfile((int) $user->id);
        if (empty($profile['is_captain']) || empty($profile['team_id'])) {
            throw new InvalidArgumentException(
                'Only an assigned Varsity Captain can update team profile.'
            );
        }

        $this->dao->updateTeamProfileByCaptain((int) $profile['team_id'], [
            'team_name' => trim((string) $payload['team_name']),
            'coach_name' => trim((string) ($payload['coach_name'] ?? '')),
            'home_venue' => trim((string) ($payload['home_venue'] ?? '')),
            'description' => trim((string) ($payload['description'] ?? '')),
        ]);

        return $this->dao->findPlayerProfile((int) $user->id);
    }

    /**
     * Compute league standings from completed match rows.
     */
    private function computeStandings(array $matches): array
    {
        $table = [];

        foreach ($matches as $match) {
            $home = (string) $match['home_team'];
            $away = (string) $match['away_team'];
            $hg = (int) $match['home_score'];
            $ag = (int) $match['away_score'];

            $this->ensureTeam($table, $home);
            $this->ensureTeam($table, $away);

            $table[$home]['played']++;
            $table[$away]['played']++;
            $table[$home]['gf'] += $hg;
            $table[$home]['ga'] += $ag;
            $table[$away]['gf'] += $ag;
            $table[$away]['ga'] += $hg;

            if ($hg > $ag) {
                $table[$home]['won']++;
                $table[$home]['points'] += 3;
                $table[$away]['lost']++;
            } elseif ($hg < $ag) {
                $table[$away]['won']++;
                $table[$away]['points'] += 3;
                $table[$home]['lost']++;
            } else {
                $table[$home]['drawn']++;
                $table[$away]['drawn']++;
                $table[$home]['points']++;
                $table[$away]['points']++;
            }
        }

        $rows = array_values(array_map(function ($row) {
            $row['gd'] = $row['gf'] - $row['ga'];

            return $row;
        }, $table));

        usort($rows, function ($a, $b) {
            if ($a['points'] !== $b['points']) {
                return $b['points'] <=> $a['points'];
            }
            if ($a['gd'] !== $b['gd']) {
                return $b['gd'] <=> $a['gd'];
            }

            return $b['gf'] <=> $a['gf'];
        });

        return $rows;
    }

    /**
     * Ensure team row exists in standings map.
     */
    private function ensureTeam(array &$table, string $name): void
    {
        if (isset($table[$name])) {
            return;
        }

        $table[$name] = [
            'team_name' => $name,
            'played' => 0,
            'won' => 0,
            'drawn' => 0,
            'lost' => 0,
            'gf' => 0,
            'ga' => 0,
            'gd' => 0,
            'points' => 0,
        ];
    }
}
