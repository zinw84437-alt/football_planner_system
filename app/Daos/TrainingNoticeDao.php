<?php

/**
 * Data access implementation for training plans and coach-to-player notices.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\TrainingNoticeDaoInterface;
use App\Models\NoticeAcknowledgement;
use App\Models\NoticeReply;
use App\Models\TeamNotice;
use App\Models\TrainingSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
class TrainingNoticeDao implements TrainingNoticeDaoInterface
{
    /**
     * List training sessions scoped by team ID when provided.
     *
     * @return list<array<string, mixed>>
     */
    public function listTrainingSessions(?int $teamId, int $userId): array
    {
        $query = TrainingSession::query()->orderByDesc('starts_at');
        if ($teamId !== null) {
            $query->where('team_id', $teamId);
        }

        $sessions = $query->get();
        $notifMap = collect();
        if (Schema::hasTable('training_notifications')) {
            $notifMap = DB::table('training_notifications')
                ->where('user_id', $userId)
                ->get()
                ->keyBy('session_id');
        }

        return $sessions->map(function (TrainingSession $session) use ($notifMap) {
            $row = $session->toArray();
            $notif = $notifMap[$session->id] ?? null;
            $row['is_read'] = $notif ? (bool) $notif->is_read : true;

            return $row;
        })->all();
    }

    /**
     * Find a training session by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTrainingSession(int $id): ?array
    {
        $session = TrainingSession::query()->find($id);

        return $session ? $session->toArray() : null;
    }

    /**
     * Create a training session and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTrainingSession(array $data): int
    {
        $session = TrainingSession::query()->create($data);

        return (int) $session->id;
    }

    /**
     * Update a training session by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateTrainingSession(int $id, array $data): bool
    {
        $session = TrainingSession::query()->find($id);
        if (!$session) {
            return false;
        }

        return (bool) $session->update($data);
    }

    /**
     * Delete a training session by ID.
     */
    public function deleteTrainingSession(int $id): bool
    {
        return TrainingSession::query()->where('id', $id)->delete() > 0;
    }

    /**
     * Create unread training notifications for players in a team.
     */
    public function notifyTeamPlayersForTraining(int $sessionId, int $teamId): void
    {
        if (!Schema::hasTable('training_notifications')) {
            return;
        }

        $userIds = DB::table('users as u')
            ->leftJoin('players as p', 'p.id', '=', 'u.player_id')
            ->where('u.role', 'player')
            ->where('u.is_active', true)
            ->where(function ($q) use ($teamId) {
                $q->where('p.team_id', $teamId)
                    ->orWhereNull('u.player_id');
            })
            ->pluck('u.id');

        $rows = [];
        $now = now();
        foreach ($userIds as $uid) {
            $rows[] = [
                'session_id' => $sessionId,
                'user_id' => (int) $uid,
                'is_read' => false,
                'created_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('training_notifications')->insertOrIgnore($rows);
        }
    }

    /**
     * Mark a training session notification as read for a user.
     */
    public function markTrainingNotificationRead(int $sessionId, int $userId): void
    {
        if (!Schema::hasTable('training_notifications')) {
            return;
        }

        DB::table('training_notifications')
            ->updateOrInsert(
                ['session_id' => $sessionId, 'user_id' => $userId],
                ['is_read' => true, 'read_at' => now()]
            );
    }

    /**
     * List team notices with acknowledgements and replies.
     *
     * @return list<array<string, mixed>>
     */
    public function listTeamNotices(?int $teamId, int $userId, string $role): array
    {
        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        $query = DB::table('news_announcements as n')
            ->leftJoin('users as u', 'u.id', '=', 'n.created_by')
            ->select([
                'n.id',
                'n.title',
                'n.body',
                'n.is_published',
                'n.target_audience',
                'n.team_id',
                'n.created_by',
                'n.created_at',
                "u.{$userCol} as author_name",
                'u.role as author_role',
            ])
            ->where('n.is_published', true)
            ->orderByDesc('n.created_at');

        if ($role === 'player') {
            $query->whereIn('n.target_audience', ['all', 'player', 'team']);
        }
        if ($teamId !== null) {
            $query->where(function ($q) use ($teamId) {
                $q->whereNull('n.team_id')->orWhere('n.team_id', $teamId);
            });
        }

        $notices = $query->get();
        $noticeIds = $notices->pluck('id')->all();

        $acks = collect();
        $userAckSet = [];
        if ($noticeIds !== [] && Schema::hasTable('notice_acknowledgements')) {
            $ackRows = DB::table('notice_acknowledgements')
                ->where('notice_type', 'announcement')
                ->whereIn('notice_id', $noticeIds)
                ->get();
            $acks = $ackRows->groupBy('notice_id');
            foreach ($ackRows as $ack) {
                if ((int) $ack->user_id === $userId) {
                    $userAckSet[(int) $ack->notice_id] = true;
                }
            }
        }

        $replies = collect();
        if ($noticeIds !== [] && Schema::hasTable('notice_replies')) {
            $replies = DB::table('notice_replies as r')
                ->join('users as ru', 'ru.id', '=', 'r.user_id')
                ->select([
                    'r.id',
                    'r.notice_id',
                    'r.user_id',
                    'r.reply_text',
                    'r.created_at',
                    "ru.{$userCol} as user_name",
                    'ru.role as user_role',
                ])
                ->where('r.notice_type', 'announcement')
                ->whereIn('r.notice_id', $noticeIds)
                ->orderBy('r.created_at')
                ->get()
                ->groupBy('notice_id');
        }

        return $notices->map(function ($notice) use ($acks, $userAckSet, $replies) {
            $ackList = $acks[$notice->id] ?? collect();
            $replyList = ($replies[$notice->id] ?? collect())->map(function ($r) {
                return (array) $r;
            })->values()->all();

            return [
                'id' => (int) $notice->id,
                'title' => $notice->title,
                'body' => $notice->body,
                'target_audience' => $notice->target_audience,
                'team_id' => $notice->team_id ? (int) $notice->team_id : null,
                'created_by' => $notice->created_by ? (int) $notice->created_by : null,
                'author_name' => $notice->author_name ?? 'Staff',
                'author_role' => $notice->author_role ?? 'coach',
                'created_at' => (string) $notice->created_at,
                'ack_count' => $ackList->count(),
                'user_acknowledged' => isset($userAckSet[(int) $notice->id]),
                'replies' => $replyList,
            ];
        })->all();
    }

    /**
     * Find a team notice by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTeamNotice(int $id): ?array
    {
        $notice = TeamNotice::query()->find($id);

        return $notice ? $notice->toArray() : null;
    }

    /**
     * Create a team notice and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTeamNotice(array $data): int
    {
        $notice = TeamNotice::query()->create($data);

        return (int) $notice->id;
    }

    /**
     * Delete a team notice by ID.
     */
    public function deleteTeamNotice(int $id): bool
    {
        return TeamNotice::query()->where('id', $id)->delete() > 0;
    }

    /**
     * Acknowledge a notice on behalf of a user.
     */
    public function acknowledgeNotice(int $noticeId, int $userId): void
    {
        NoticeAcknowledgement::query()->updateOrCreate(
            [
                'notice_type' => 'announcement',
                'notice_id' => $noticeId,
                'user_id' => $userId,
            ],
            ['acknowledged_at' => now()]
        );
    }

    /**
     * Add a reply to a notice.
     *
     * @return array<string, mixed>
     */
    public function addNoticeReply(int $noticeId, int $userId, string $replyText): array
    {
        $reply = NoticeReply::query()->create([
            'notice_type' => 'announcement',
            'notice_id' => $noticeId,
            'user_id' => $userId,
            'reply_text' => $replyText,
        ]);

        return $reply->toArray();
    }
}
