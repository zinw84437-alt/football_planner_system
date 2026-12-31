<?php

/**
 * Service contract for private coach-to-admin requirement reports.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
interface ReportServiceInterface
{
    /**
     * Get role-scoped reports overview and badge counts.
     *
     * @return array<string, mixed>
     */
    public function getOverview(?User $user): array;

    /**
     * Submit a private coach-to-admin report with admin_seen = 0.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function submitReport(array $payload, ?User $user): array;

    /**
     * Admin reviews a report: sets status, inline reply, admin_seen = 1,
     * and coach_unread = 1 strictly for the submitting Coach.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function reviewReport(int $id, array $payload, ?User $admin): array;

    /**
     * Mark report as seen by Admin without changing reply.
     *
     * @return array<string, mixed>
     */
    public function markAdminSeen(int $id, ?User $admin): array;

    /**
     * Clear coach_unread strictly for the submitting Coach.
     *
     * @return array<string, mixed>
     */
    public function markCoachRead(int $id, ?User $coach): array;

    /**
     * Delete a report (Admin or submitting Coach).
     */
    public function deleteReport(int $id, ?User $user): bool;
}
