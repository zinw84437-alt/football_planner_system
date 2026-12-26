<?php

/**
 * Data access implementation for coach squad and lineup management.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\SquadDaoInterface;
use App\Models\Player;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
class SquadDao implements SquadDaoInterface
{
    /**
     * Get players scoped to a team ID.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlayersByTeam(int $teamId): array
    {
        return Player::query()
            ->where('team_id', $teamId)
            ->orderByRaw(
                "CASE lineup_role
                    WHEN 'starter' THEN 1
                    WHEN 'bench' THEN 2
                    ELSE 3
                END"
            )
            ->orderByDesc('is_captain')
            ->orderBy('shirt_number')
            ->get()
            ->map(function (Player $player) {
                return $player->toArray();
            })
            ->all();
    }

    /**
     * Find a player by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findPlayer(int $id): ?array
    {
        $player = Player::query()->find($id);

        return $player ? $player->toArray() : null;
    }

    /**
     * Create a player and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createPlayer(array $data): int
    {
        $player = Player::query()->create($data);

        return (int) $player->id;
    }

    /**
     * Update a player by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updatePlayer(int $id, array $data): bool
    {
        $player = Player::query()->find($id);
        if (!$player) {
            return false;
        }

        return (bool) $player->update($data);
    }

    /**
     * Clear captain flag for all players in a team.
     */
    public function clearTeamCaptain(int $teamId, ?int $exceptPlayerId = null): void
    {
        $query = Player::query()->where('team_id', $teamId);
        if ($exceptPlayerId !== null) {
            $query->where('id', '!=', $exceptPlayerId);
        }
        $query->update(['is_captain' => false]);
    }

    /**
     * Delete a player by ID.
     */
    public function deletePlayer(int $id): bool
    {
        return Player::query()->where('id', $id)->delete() > 0;
    }

    /**
     * Check if a shirt number is already taken in the team.
     */
    public function shirtNumberExists(
        int $teamId,
        int $shirtNumber,
        ?int $exceptPlayerId = null
    ): bool {
        $query = Player::query()
            ->where('team_id', $teamId)
            ->where('shirt_number', $shirtNumber);

        if ($exceptPlayerId !== null) {
            $query->where('id', '!=', $exceptPlayerId);
        }

        return $query->exists();
    }
}
