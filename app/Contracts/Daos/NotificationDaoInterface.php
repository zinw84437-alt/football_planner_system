<?php

/**
 * Data access contract for unified match, training, and notice notifications.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
interface NotificationDaoInterface
{
    /**
     * Auto-clear notifications for completed or cancelled matches and sessions.
     */
    public function clearCompletedNotifications(int $userId): void;

    /**
     * Sync deduplicated schedule alerts for upcoming fixtures and matches.
     */
    public function syncMatchScheduleNotifications(int $userId): void;

    /**
     * Sync deduplicated training alerts for a user.
     */
    public function syncTrainingNotifications(int $userId, ?int $teamId): void;

    /**
     * Sync deduplicated announcement alerts for a user.
     */
    public function syncAnnouncementNotifications(
        int $userId,
        string $role,
        ?int $teamId
    ): void;

    /**
     * Fetch match schedule notification items for a user.
     *
     * @return list<array<string, mixed>>
     */
    public function getMatchScheduleItems(int $userId): array;

    /**
     * Fetch 24-hour starting-soon match alerts for a user.
     *
     * @return list<array<string, mixed>>
     */
    public function getStartingSoonMatchItems(int $userId): array;

    /**
     * Fetch training notification items for a user.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrainingItems(int $userId): array;

    /**
     * Fetch announcement notification items for a user.
     *
     * @return list<array<string, mixed>>
     */
    public function getAnnouncementItems(int $userId): array;

    /**
     * Fetch private Coach/Admin report notifications scoped by role.
     *
     * @return list<array<string, mixed>>
     */
    public function getReportItems(int $userId, string $role): array;

    /**
     * Mark a single notification as read persistently.
     */
    public function markNotificationRead(
        int $userId,
        string $category,
        string $targetType,
        int $targetId
    ): void;

    /**
     * Mark all active notifications read persistently for a user.
     */
    public function markAllRead(int $userId): void;

    /**
     * Clear unseen/unread report flags for Admin or submitting Coach.
     */
    public function markAllReportRead(int $userId, string $role): void;
}
