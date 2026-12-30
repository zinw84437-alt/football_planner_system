<?php

/**
 * Service contract for training plans and coach-to-player notices.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
interface TrainingNoticeServiceInterface
{
    /**
     * Get training sessions overview scoped to the user's team.
     *
     * @return array<string, mixed>
     */
    public function getTrainingOverview(?User $user): array;

    /**
     * Create a training session and notify players in the team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createTrainingSession(array $payload, ?User $user): array;

    /**
     * Update an existing training session.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateTrainingSession(
        int $id,
        array $payload,
        ?User $user
    ): array;

    /**
     * Delete a training session.
     */
    public function deleteTrainingSession(int $id, ?User $user): bool;

    /**
     * Mark a training session notification as read.
     */
    public function markTrainingRead(int $id, ?User $user): void;

    /**
     * Mark all visible training notifications as read for a user.
     */
    public function markAllTrainingRead(?User $user): void;

    /**
     * List team notices for #staffNoticesPanel.
     *
     * @return list<array<string, mixed>>
     */
    public function getStaffNotices(?User $user): array;

    /**
     * Publish a coach/admin team notice.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createStaffNotice(array $payload, ?User $user): array;

    /**
     * Update a team notice owned by the creator (or any notice for Admin).
     */
    public function updateStaffNotice(
        int $id,
        array $payload,
        ?User $user
    ): array;

    /**
     * Delete a team notice.
     */
    public function deleteStaffNotice(int $id, ?User $user): bool;

    /**
     * Acknowledge a team notice.
     */
    public function acknowledgeNotice(int $id, ?User $user): void;

    /**
     * Reply to a team notice.
     *
     * @return array<string, mixed>
     */
    public function replyNotice(int $id, string $replyText, ?User $user): array;
}
