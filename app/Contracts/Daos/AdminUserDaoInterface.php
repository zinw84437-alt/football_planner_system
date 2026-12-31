<?php

/**
 * Data access contract for admin user management.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : AdminUser
 */
interface AdminUserDaoInterface
{
    /**
     * List all user accounts with linked player and team info.
     *
     * @return list<array<string, mixed>>
     */
    public function listUsers(): array;

    /**
     * List players available for linking to a player account.
     *
     * @return list<array<string, mixed>>
     */
    public function listUnlinkedPlayers(?int $includeUserId = null): array;

    /**
     * List competition teams for coach assignment.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionTeams(): array;

    /**
     * Find a user account by ID.
     */
    public function findUserById(int $id): ?User;

    /**
     * Check whether an email already exists.
     */
    public function emailExists(string $email, ?int $ignoreUserId = null): bool;

    /**
     * Check whether a username already exists.
     */
    public function fullNameExists(
        string $fullName,
        ?int $ignoreUserId = null
    ): bool;

    /**
     * Check whether a player ID exists.
     */
    public function playerExists(int $playerId): bool;

    /**
     * Check whether a player is already linked to another account.
     */
    public function isPlayerLinked(
        int $playerId,
        ?int $ignoreUserId = null
    ): bool;

    /**
     * Check whether a competition team ID exists.
     */
    public function competitionTeamExists(int $compTeamId): bool;

    /**
     * Count other active admin accounts excluding the given ID.
     */
    public function countOtherActiveAdmins(int $excludeUserId): int;

    /**
     * Create a new user account and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createUser(array $data): int;

    /**
     * Update an existing user account.
     *
     * @param array<string, mixed> $data
     */
    public function updateUser(int $id, array $data): void;

    /**
     * Toggle active status of a user account.
     */
    public function updateActiveStatus(int $id, bool $isActive): void;

    /**
     * Delete a user account by ID.
     */
    public function deleteUser(int $id): void;
}
