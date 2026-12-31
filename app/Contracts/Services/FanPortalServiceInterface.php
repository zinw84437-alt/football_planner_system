<?php

/**
 * Business service contract for public fan portal and fan announcements.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
interface FanPortalServiceInterface
{
    /**
     * Build complete public fan portal overview payload.
     */
    public function getPortalOverview(?User $user): array;

    /**
     * List fan announcements scoped for public or admin management.
     */
    public function getFanAnnouncements(?User $user): array;

    /**
     * Create a fan announcement restricted to target_audience = fan.
     */
    public function createAnnouncement(array $data, User $admin): array;

    /**
     * Update an existing fan announcement restricted to fan audience.
     */
    public function updateAnnouncement(int $id, array $data): array;

    /**
     * Delete a fan announcement by ID.
     */
    public function deleteAnnouncement(int $id): void;
}
