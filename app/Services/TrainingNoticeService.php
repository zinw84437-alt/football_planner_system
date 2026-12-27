<?php

/**
 * Service implementation for training plans and coach-to-player notices.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\TrainingNoticeDaoInterface;
use App\Contracts\Services\TrainingNoticeServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
class TrainingNoticeService implements TrainingNoticeServiceInterface
{
    /**
     * Training and notice DAO instance.
     *
     * @var TrainingNoticeDaoInterface
     */
    private TrainingNoticeDaoInterface $dao;

    /**
     * Create a new service instance.
     */
    public function __construct(TrainingNoticeDaoInterface $dao)
    {
        $this->dao = $dao;
    }

    /**
     * Get training sessions overview scoped to the user's team.
     *
     * @return array<string, mixed>
     */
    public function getTrainingOverview(?User $user): array
    {
        $teamId = $this->resolveReadTeamId($user);
        $userId = (int) ($user?->id ?? 0);
        $sessions = $this->dao->listTrainingSessions($teamId, $userId);

        $scheduled = count(array_filter($sessions, function ($s) {
            return ($s['status'] ?? '') === 'scheduled';
        }));
        $completed = count(array_filter($sessions, function ($s) {
            return ($s['status'] ?? '') === 'completed';
        }));
        $unread = count(array_filter($sessions, function ($s) {
            return !($s['is_read'] ?? true);
        }));

        return [
            'teamId' => $teamId ?? 1,
            'sessions' => $sessions,
            'counts' => [
                'total' => count($sessions),
                'scheduled' => $scheduled,
                'completed' => $completed,
                'unread' => $unread,
            ],
        ];
    }

    /**
     * Create a training session and notify players in the team.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createTrainingSession(array $payload, ?User $user): array
    {
        $teamId = $this->resolveWriteTeamId($user);

        $id = DB::transaction(function () use ($payload, $user, $teamId) {
            $sessionId = $this->dao->createTrainingSession([
                'team_id' => $teamId,
                'coach_name' => trim((string) (
                    !empty($payload['coach_name'])
                        ? $payload['coach_name']
                        : ($user?->full_name ?? $user?->name ?? 'Coach')
                )),
                'title' => trim((string) $payload['title']),
                'starts_at' => $payload['starts_at'],
                'location' => trim((string) ($payload['location'] ?? '')),
                'notes' => trim((string) ($payload['notes'] ?? '')),
                'status' => $payload['status'] ?? 'scheduled',
                'created_by' => $user?->id,
            ]);

            $this->dao->notifyTeamPlayersForTraining($sessionId, $teamId);

            return $sessionId;
        });

        return $this->dao->findTrainingSession($id) ?? [];
    }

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
    ): array {
        $existing = $this->dao->findTrainingSession($id);
        if (!$existing) {
            throw new InvalidArgumentException('Training session not found.');
        }

        if ($user && $user->role === 'coach') {
            $coachTeam = $this->resolveWriteTeamId($user);
            if ((int) $existing['team_id'] !== $coachTeam) {
                throw new InvalidArgumentException(
                    'Training session does not belong to your team.'
                );
            }
        }

        $data = array_filter([
            'title' => isset($payload['title'])
                ? trim((string) $payload['title'])
                : null,
            'coach_name' => isset($payload['coach_name'])
                ? trim((string) $payload['coach_name'])
                : null,
            'starts_at' => $payload['starts_at'] ?? null,
            'location' => isset($payload['location'])
                ? trim((string) $payload['location'])
                : null,
            'notes' => isset($payload['notes'])
                ? trim((string) $payload['notes'])
                : null,
            'status' => $payload['status'] ?? null,
        ], function ($value) {
            return $value !== null;
        });

        $this->dao->updateTrainingSession($id, $data);

        return $this->dao->findTrainingSession($id) ?? [];
    }

    /**
     * Delete a training session.
     */
    public function deleteTrainingSession(int $id, ?User $user): bool
    {
        $existing = $this->dao->findTrainingSession($id);
        if (!$existing) {
            return false;
        }

        if ($user && $user->role === 'coach') {
            $coachTeam = $this->resolveWriteTeamId($user);
            if ((int) $existing['team_id'] !== $coachTeam) {
                throw new InvalidArgumentException(
                    'Training session does not belong to your team.'
                );
            }
        }

        return $this->dao->deleteTrainingSession($id);
    }

    /**
     * Mark a training session notification as read.
     */
    public function markTrainingRead(int $id, ?User $user): void
    {
        if (!$user) {
            return;
        }

        $this->dao->markTrainingNotificationRead($id, (int) $user->id);
    }

    /**
     * List team notices for #staffNoticesPanel.
     *
     * @return list<array<string, mixed>>
     */
    public function getStaffNotices(?User $user): array
    {
        if (!$user) {
            return [];
        }

        $teamId = $this->resolveReadTeamId($user);

        return $this->dao->listTeamNotices(
            $teamId,
            (int) $user->id,
            (string) $user->role
        );
    }

    /**
     * Publish a coach/admin team notice.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createStaffNotice(array $payload, ?User $user): array
    {
        $teamId = $this->resolveWriteTeamId($user);

        $id = $this->dao->createTeamNotice([
            'title' => trim((string) $payload['title']),
            'body' => trim((string) $payload['body']),
            'is_published' => true,
            'target_audience' => $payload['target_audience'] ?? 'player',
            'team_id' => $teamId,
            'created_by' => $user?->id,
        ]);

        return $this->dao->findTeamNotice($id) ?? [];
    }

    /**
     * Delete a team notice.
     */
    public function deleteStaffNotice(int $id, ?User $user): bool
    {
        $existing = $this->dao->findTeamNotice($id);
        if (!$existing) {
            return false;
        }

        if ($user && $user->role === 'coach') {
            $coachTeam = $this->resolveWriteTeamId($user);
            if ($existing['team_id'] !== null && (int) $existing['team_id'] !== $coachTeam) {
                throw new InvalidArgumentException(
                    'Notice does not belong to your team.'
                );
            }
        }

        return $this->dao->deleteTeamNotice($id);
    }

    /**
     * Acknowledge a team notice.
     */
    public function acknowledgeNotice(int $id, ?User $user): void
    {
        if (!$user) {
            return;
        }
        if (!$this->dao->findTeamNotice($id)) {
            throw new InvalidArgumentException('Notice not found.');
        }

        $this->dao->acknowledgeNotice($id, (int) $user->id);
    }

    /**
     * Reply to a team notice.
     *
     * @return array<string, mixed>
     */
    public function replyNotice(int $id, string $replyText, ?User $user): array
    {
        if (!$user) {
            throw new InvalidArgumentException('Authentication required.');
        }
        if (!$this->dao->findTeamNotice($id)) {
            throw new InvalidArgumentException('Notice not found.');
        }

        return $this->dao->addNoticeReply(
            $id,
            (int) $user->id,
            trim($replyText)
        );
    }

    /**
     * Resolve team ID for reads (null means all teams for Admin).
     */
    private function resolveReadTeamId(?User $user): ?int
    {
        if (!$user) {
            return null;
        }
        if ($user->role === 'admin') {
            return null;
        }
        if ($user->role === 'coach' && $user->coach_team_id) {
            return (int) $user->coach_team_id;
        }
        if ($user->player_id) {
            $teamId = DB::table('players')
                ->where('id', $user->player_id)
                ->value('team_id');
            if ($teamId) {
                return (int) $teamId;
            }
        }

        return $user->coach_team_id ? (int) $user->coach_team_id : 1;
    }

    /**
     * Resolve team ID for write operations.
     */
    private function resolveWriteTeamId(?User $user): int
    {
        if ($user && $user->coach_team_id) {
            return (int) $user->coach_team_id;
        }

        return 1;
    }
}
