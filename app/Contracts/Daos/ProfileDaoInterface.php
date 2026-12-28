<?php

/**
 * Data access contract for personal account profile management.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Profile
 */
interface ProfileDaoInterface
{
    /**
     * Find profile details for a user by ID.
     */
    public function findUserProfile(int $userId): array;

    /**
     * Check whether an email is already used by another user.
     */
    public function emailExistsForOther(string $email, int $exceptUserId): bool;

    /**
     * Update personal profile fields and sync linked player name if present.
     */
    public function updateUserProfile(int $userId, array $data): void;

    /**
     * Update user avatar image path.
     */
    public function updateProfileImage(int $userId, string $imagePath): void;
}
