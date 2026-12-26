<?php

/**
 * Service implementation for coach squad and lineup management.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\SquadDaoInterface;
use App\Contracts\Services\SquadServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
class SquadService implements SquadServiceInterface
{
    /**
     * Squad DAO instance.
     *
     * @var SquadDaoInterface
     */
    private SquadDaoInterface $squadDao;

    /**
     * Create a new service instance.
     */
    public function __construct(SquadDaoInterface $squadDao)
    {
        $this->squadDao = $squadDao;
    }

    /**
     * Get squad overview data scoped to the user's team.
     *
     * @return array<string, mixed>
     */
    public function getSquadOverview(?User $user): array
    {
        $teamId = $this->resolveTeamId($user);
        $players = $this->squadDao->listPlayersByTeam($teamId);

        $starters = array_values(array_filter($players, function ($p) {
            return ($p['lineup_role'] ?? '') === 'starter';
        }));
        $bench = array_values(array_filter($players, function ($p) {
            return ($p['lineup_role'] ?? '') === 'bench';
        }));
        $reserve = array_values(array_filter($players, function ($p) {
            return ($p['lineup_role'] ?? '') === 'reserve';
        }));

        return [
            'teamId' => $teamId,
            'players' => $players,
            'counts' => [
                'total' => count($players),
                'starter' => count($starters),
                'bench' => count($bench),
                'reserve' => count($reserve),
            ],
        ];
    }

    /**
     * Create a player in the user's team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPlayer(array $payload, ?User $user): array
    {
        $teamId = $this->resolveTeamId($user);
        $shirtNumber = (int) $payload['shirt_number'];

        if ($this->squadDao->shirtNumberExists($teamId, $shirtNumber)) {
            throw new InvalidArgumentException(
                'Shirt number is already assigned in this team.'
            );
        }

        $isCaptain = (bool) ($payload['is_captain'] ?? false);

        $id = DB::transaction(function () use ($teamId, $payload, $isCaptain) {
            if ($isCaptain) {
                $this->squadDao->clearTeamCaptain($teamId);
            }

            return $this->squadDao->createPlayer([
                'team_id' => $teamId,
                'full_name' => trim((string) $payload['full_name']),
                'shirt_number' => (int) $payload['shirt_number'],
                'position' => $payload['position'],
                'availability' => $payload['availability'] ?? 'available',
                'availability_note' => $payload['availability_note'] ?? '',
                'lineup_role' => $payload['lineup_role'] ?? 'reserve',
                'is_captain' => $isCaptain,
                'appearances' => (int) ($payload['appearances'] ?? 0),
                'goals' => (int) ($payload['goals'] ?? 0),
            ]);
        });

        return $this->squadDao->findPlayer($id) ?? [];
    }

    /**
     * Update a player in the user's team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updatePlayer(int $id, array $payload, ?User $user): array
    {
        $teamId = $this->resolveTeamId($user);
        $existing = $this->squadDao->findPlayer($id);

        if (!$existing || (int) $existing['team_id'] !== $teamId) {
            throw new InvalidArgumentException(
                'Player does not belong to your team.'
            );
        }

        if (isset($payload['shirt_number'])) {
            $shirtNumber = (int) $payload['shirt_number'];
            if ($this->squadDao->shirtNumberExists($teamId, $shirtNumber, $id)) {
                throw new InvalidArgumentException(
                    'Shirt number is already assigned in this team.'
                );
            }
        }

        $isCaptain = array_key_exists('is_captain', $payload)
            ? (bool) $payload['is_captain']
            : (bool) ($existing['is_captain'] ?? false);

        DB::transaction(function () use ($id, $teamId, $payload, $isCaptain) {
            if ($isCaptain) {
                $this->squadDao->clearTeamCaptain($teamId, $id);
            }

            $data = array_filter([
                'full_name' => isset($payload['full_name'])
                    ? trim((string) $payload['full_name'])
                    : null,
                'shirt_number' => $payload['shirt_number'] ?? null,
                'position' => $payload['position'] ?? null,
                'availability' => $payload['availability'] ?? null,
                'availability_note' => $payload['availability_note'] ?? null,
                'lineup_role' => $payload['lineup_role'] ?? null,
                'is_captain' => $isCaptain,
            ], function ($value) {
                return $value !== null;
            });

            $this->squadDao->updatePlayer($id, $data);
        });

        return $this->squadDao->findPlayer($id) ?? [];
    }

    /**
     * Delete a player in the user's team.
     */
    public function deletePlayer(int $id, ?User $user): bool
    {
        $teamId = $this->resolveTeamId($user);
        $existing = $this->squadDao->findPlayer($id);

        if (!$existing || (int) $existing['team_id'] !== $teamId) {
            throw new InvalidArgumentException(
                'Player does not belong to your team.'
            );
        }

        return $this->squadDao->deletePlayer($id);
    }

    /**
     * Resolve the team ID strictly from the authenticated user.
     */
    private function resolveTeamId(?User $user): int
    {
        if ($user && $user->coach_team_id) {
            return (int) $user->coach_team_id;
        }

        if ($user && $user->player_id) {
            $player = $this->squadDao->findPlayer((int) $user->player_id);
            if ($player && isset($player['team_id'])) {
                return (int) $player['team_id'];
            }
        }

        return 1;
    }
}
