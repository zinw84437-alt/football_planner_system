<?php

/**
 * Service contract for the unified notification engine.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
interface NotificationServiceInterface
{
    /**
     * Sync automated alerts and return notification feed with badges.
     *
     * @return array<string, mixed>
     */
    public function getFeed(?User $user): array;

    /**
     * Persist read state for a single notification.
     */
    public function markRead(
        ?User $user,
        string $category,
        string $targetType,
        int $targetId
    ): void;

    /**
     * Persist read state for all active notifications of the user.
     */
    public function markAllRead(?User $user): void;
}
