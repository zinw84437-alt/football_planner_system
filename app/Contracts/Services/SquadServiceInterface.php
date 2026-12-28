<?php

/**
 * Service contract for coach squad and lineup management.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
interface SquadServiceInterface
{
    /**
     * Get squad overview data scoped to the user's team.
     *
     * @return array<string, mixed>
     */
    public function getSquadOverview(?User $user): array;

    /**
     * Create a player in the user's team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createPlayer(array $payload, ?User $user): array;

    /**
     * Update a player in the user's team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updatePlayer(int $id, array $payload, ?User $user): array;

    /**
     * Delete a player in the user's team.
     */
    public function deletePlayer(int $id, ?User $user): bool;
}
