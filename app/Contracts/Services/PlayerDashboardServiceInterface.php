<?php

/**
 * Service contract for player dashboard and personal profile updates.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
interface PlayerDashboardServiceInterface
{
    /**
     * Load team-scoped read-only dashboard data and player profile.
     */
    public function getDashboard(?User $user): array;

    /**
     * Update the authenticated player's profile and availability.
     */
    public function updateProfile(?User $user, array $payload): array;

    /**
     * Acknowledge a Coach-to-Player notice as the current player.
     */
    public function acknowledgeNotice(?User $user, int $noticeId): array;

    /**
     * Reply to a Coach-to-Player notice as the current player.
     */
    public function replyNotice(
        ?User $user,
        int $noticeId,
        string $replyText
    ): array;

    /**
     * Update team profile fields when authorized as team Captain.
     */
    public function updateCaptainTeam(?User $user, array $payload): array;
}
