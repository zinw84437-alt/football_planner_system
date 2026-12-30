<?php

/**
 * Data access contract for training plans and coach-to-player notices.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
interface TrainingNoticeDaoInterface
{
    /**
     * List training sessions scoped by team ID when provided.
     *
     * @return list<array<string, mixed>>
     */
    public function listTrainingSessions(?int $teamId, int $userId): array;

    /**
     * Find a training session by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTrainingSession(int $id): ?array;

    /**
     * Create a training session and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTrainingSession(array $data): int;

    /**
     * Update a training session by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateTrainingSession(int $id, array $data): bool;

    /**
     * Delete a training session by ID.
     */
    public function deleteTrainingSession(int $id): bool;

    /**
     * Create unread training notifications for players in a team.
     */
    public function notifyTeamPlayersForTraining(
        int $sessionId,
        int $teamId,
        bool $resetExisting = false
    ): void;

    /**
     * Mark a training session notification as read for a user.
     */
    public function markTrainingNotificationRead(int $sessionId, int $userId): void;

    /**
     * Mark all training notifications as read for a user.
     */
    public function markAllTrainingNotificationsRead(
        ?int $teamId,
        int $userId
    ): void;

    /**
     * List team notices with acknowledgements and replies.
     */
    public function listTeamNotices(
        ?int $teamId,
        int $userId,
        string $role,
        ?int $competitionTeamId = null
    ): array;

    /**
     * Find a team notice by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTeamNotice(int $id): ?array;

    /**
     * Create a team notice and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTeamNotice(array $data): int;

    /**
     * Update an existing team notice by ID.
     */
    public function updateTeamNotice(int $id, array $data): bool;

    /**
     * Delete a team notice by ID.
     */
    public function deleteTeamNotice(int $id): bool;

    /**
     * Acknowledge a notice on behalf of a user.
     */
    public function acknowledgeNotice(int $noticeId, int $userId): void;

    /**
     * Add a reply to a notice.
     *
     * @return array<string, mixed>
     */
    public function addNoticeReply(int $noticeId, int $userId, string $replyText): array;
}
