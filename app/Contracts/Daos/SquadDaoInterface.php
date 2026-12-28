<?php

/**
 * Data access contract for coach squad and lineup management.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
interface SquadDaoInterface
{
    /**
     * Get players scoped to a team ID.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlayersByTeam(int $teamId): array;

    /**
     * Find a player by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findPlayer(int $id): ?array;

    /**
     * Create a player and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createPlayer(array $data): int;

    /**
     * Update a player by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updatePlayer(int $id, array $data): bool;

    /**
     * Clear captain flag for all players in a team.
     */
    public function clearTeamCaptain(int $teamId, ?int $exceptPlayerId = null): void;

    /**
     * Delete a player by ID.
     */
    public function deletePlayer(int $id): bool;

    /**
     * Check if a shirt number is already taken in the team.
     */
    public function shirtNumberExists(
        int $teamId,
        int $shirtNumber,
        ?int $exceptPlayerId = null
    ): bool;
}
