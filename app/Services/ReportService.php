<?php

/**
 * Service implementation for private coach-to-admin requirement reports.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\ReportDaoInterface;
use App\Contracts\Services\ReportServiceInterface;
use App\Models\User;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
class ReportService implements ReportServiceInterface
{
    /**
     * Report DAO instance.
     *
     * @var ReportDaoInterface
     */
    private ReportDaoInterface $reportDao;

    /**
     * Create a new service instance.
     */
    public function __construct(ReportDaoInterface $reportDao)
    {
        $this->reportDao = $reportDao;
    }

    /**
     * Get role-scoped reports overview and badge counts.
     *
     * @return array<string, mixed>
     */
    public function getOverview(?User $user): array
    {
        if (!$user || !in_array($user->role, ['admin', 'coach'], true)) {
            throw new InvalidArgumentException(
                'Private reports are restricted to Coach and Admin.'
            );
        }

        $scopeUserId = null;
        $scopeTeamId = null;
        $scopeCompTeamId = null;

        if ($user->role === 'coach') {
            $scopeUserId = (int) $user->id;
            if (!empty($user->coach_competition_team_id)) {
                $scopeCompTeamId = (int) $user->coach_competition_team_id;
            } else {
                $scopeTeamId = (int) ($user->coach_team_id ?: 1);
            }
        }

        $reports = $this->reportDao->listReports(
            $scopeUserId,
            $scopeTeamId,
            $scopeCompTeamId
        );

        $adminUnseen = count(array_filter($reports, function ($r) {
            return !($r['admin_seen'] ?? false);
        }));
        $coachUnread = count(array_filter($reports, function ($r) use ($user) {
            return ($r['coach_unread'] ?? false)
                && (int) ($r['requested_by'] ?? 0) === (int) $user->id;
        }));
        $readyCount = count(array_filter($reports, function ($r) {
            return ($r['status'] ?? '') === 'ready';
        }));

        return [
            'reports' => $reports,
            'counts' => [
                'total' => count($reports),
                'admin_unseen' => $adminUnseen,
                'coach_unread' => $coachUnread,
                'ready' => $readyCount,
            ],
        ];
    }

    /**
     * Submit a private coach-to-admin report with admin_seen = 0.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function submitReport(array $payload, ?User $user): array
    {
        if (!$user || !in_array($user->role, ['admin', 'coach'], true)) {
            throw new InvalidArgumentException(
                'Only Coach or Admin can submit requirement reports.'
            );
        }

        $isInternalCoach = $user->role === 'coach'
            && !empty($user->coach_competition_team_id);
        $compTeamId = $isInternalCoach
            ? (int) $user->coach_competition_team_id
            : null;
        $teamId = $isInternalCoach
            ? null
            : (int) ($user->coach_team_id ?: 1);
        $teamName = !empty($payload['team_name'])
            ? trim((string) $payload['team_name'])
            : $this->reportDao->resolveTeamName($teamId ?? 1, $compTeamId);

        $id = $this->reportDao->createReport([
            'team_id' => $teamId,
            'competition_team_id' => $compTeamId,
            'team_name' => $teamName,
            'title' => trim((string) $payload['title']),
            'category' => $payload['category'] ?? 'equipment',
            'quantity' => trim((string) ($payload['quantity'] ?? '')),
            'priority' => $payload['priority'] ?? 'medium',
            'status' => 'needed',
            'admin_seen' => false,
            'coach_unread' => false,
            'admin_note' => '',
            'admin_reply' => '',
            'notes' => trim((string) ($payload['notes'] ?? '')),
            'requested_by' => (int) $user->id,
        ]);

        return $this->reportDao->findReport($id) ?? [];
    }

    /**
     * Admin reviews a report: sets status, inline reply, admin_seen = 1,
     * and coach_unread = 1 strictly for the submitting Coach.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function reviewReport(int $id, array $payload, ?User $admin): array
    {
        if (!$admin || $admin->role !== 'admin') {
            throw new InvalidArgumentException(
                'Only Admin can update report status or send inline replies.'
            );
        }

        $existing = $this->reportDao->findReport($id);
        if (!$existing) {
            throw new InvalidArgumentException('Report not found.');
        }

        $reply = trim((string) ($payload['admin_reply'] ?? ''));
        $note = trim((string) ($payload['admin_note'] ?? ''));
        $hasCoach = !empty($existing['requested_by']);
        $now = now();

        $this->reportDao->updateReport($id, [
            'status' => $payload['status'],
            'admin_note' => $note !== '' ? $note : ($existing['admin_note'] ?? ''),
            'admin_reply' => $reply !== ''
                ? $reply
                : ($existing['admin_reply'] ?? ''),
            'admin_seen' => true,
            'coach_unread' => $hasCoach ? true : false,
            'reviewed_by' => (int) $admin->id,
            'reviewed_at' => $now,
            'replied_at' => $reply !== '' ? $now : ($existing['replied_at'] ?? null),
        ]);

        return $this->reportDao->findReport($id) ?? [];
    }

    /**
     * Mark report as seen by Admin without changing reply.
     *
     * @return array<string, mixed>
     */
    public function markAdminSeen(int $id, ?User $admin): array
    {
        if (!$admin || $admin->role !== 'admin') {
            throw new InvalidArgumentException('Admin access required.');
        }

        $existing = $this->reportDao->findReport($id);
        if (!$existing) {
            throw new InvalidArgumentException('Report not found.');
        }

        if (!$existing['admin_seen']) {
            $this->reportDao->updateReport($id, [
                'admin_seen' => true,
                'reviewed_by' => (int) $admin->id,
                'reviewed_at' => now(),
            ]);
        }

        return $this->reportDao->findReport($id) ?? [];
    }

    /**
     * Clear coach_unread strictly for the submitting Coach.
     *
     * @return array<string, mixed>
     */
    public function markCoachRead(int $id, ?User $coach): array
    {
        if (!$coach) {
            throw new InvalidArgumentException('Authentication required.');
        }

        $existing = $this->reportDao->findReport($id);
        if (!$existing) {
            throw new InvalidArgumentException('Report not found.');
        }

        if ((int) ($existing['requested_by'] ?? 0) !== (int) $coach->id) {
            throw new InvalidArgumentException(
                'Only the submitting Coach can acknowledge this reply.'
            );
        }

        $this->reportDao->updateReport($id, ['coach_unread' => false]);

        return $this->reportDao->findReport($id) ?? [];
    }

    /**
     * Delete a report (Admin or submitting Coach).
     */
    public function deleteReport(int $id, ?User $user): bool
    {
        $existing = $this->reportDao->findReport($id);
        if (!$existing || !$user) {
            return false;
        }

        if (
            $user->role !== 'admin'
            && (int) ($existing['requested_by'] ?? 0) !== (int) $user->id
        ) {
            throw new InvalidArgumentException(
                'You can only delete your own submitted reports.'
            );
        }

        return $this->reportDao->deleteReport($id);
    }
}
