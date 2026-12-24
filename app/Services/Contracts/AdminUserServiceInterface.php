<?php

/**
 * Service contract for admin user management operations.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services\Contracts;

/**
 * SystemName : Football Planner System
 * ModuleName : AdminUser
 */
interface AdminUserServiceInterface
{
    /**
     * Get users, unlinked players, competition teams, and club name.
     *
     * @return array<string, mixed>
     */
    public function getManageData(): array;

    /**
     * Create a new Admin, Coach, or Player account.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createAccount(array $data): array;

    /**
     * Update an existing user account.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateAccount(
        int $id,
        array $data,
        int $currentUserId
    ): array;

    /**
     * Toggle active status of an account.
     *
     * @return array<string, mixed>
     */
    public function toggleActive(
        int $id,
        bool $isActive,
        int $currentUserId
    ): array;

    /**
     * Delete a user account.
     *
     * @return array<string, mixed>
     */
    public function deleteAccount(int $id, int $currentUserId): array;
}
