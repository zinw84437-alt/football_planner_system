<?php

/**
 * Data access implementation for unified match, training, and notice notifications.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\NotificationDaoInterface;
use App\Models\AnnouncementNotification;
use App\Models\MatchNotification;
use App\Models\MatchScheduleNotification;
use App\Models\TrainingNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
class NotificationDao implements NotificationDaoInterface
{
    /**
     * Auto-clear notifications for completed or cancelled matches and sessions.
     */
    public function clearCompletedNotifications(int $userId): void
    {
        $doneFixtures = DB::table('fixtures')
            ->whereIn('status', ['completed', 'cancelled'])
            ->pluck('id')
            ->all();

        if ($doneFixtures !== []) {
            MatchScheduleNotification::query()
                ->where('user_id', $userId)
                ->where('match_type', 'fixture')
                ->whereIn('match_id', $doneFixtures)
                ->delete();

            MatchNotification::query()
                ->where('user_id', $userId)
                ->where('match_type', 'fixture')
                ->whereIn('match_id', $doneFixtures)
                ->delete();
        }

        if (Schema::hasTable('competition_matches')) {
            $doneCompMatches = DB::table('competition_matches')
                ->whereIn('status', ['completed', 'cancelled'])
                ->pluck('id')
                ->all();

            if ($doneCompMatches !== []) {
                MatchScheduleNotification::query()
                    ->where('user_id', $userId)
                    ->where('match_type', 'competition')
                    ->whereIn('match_id', $doneCompMatches)
                    ->delete();

                MatchNotification::query()
                    ->where('user_id', $userId)
                    ->where('match_type', 'competition')
                    ->whereIn('match_id', $doneCompMatches)
                    ->delete();
            }
        }

        if (Schema::hasTable('training_sessions')) {
            $doneTraining = DB::table('training_sessions')
                ->whereIn('status', ['completed', 'cancelled'])
                ->pluck('id')
                ->all();

            if ($doneTraining !== []) {
                TrainingNotification::query()
                    ->where('user_id', $userId)
                    ->whereIn('session_id', $doneTraining)
                    ->delete();
            }
        }
    }

    /**
     * Sync deduplicated schedule alerts for upcoming fixtures and matches.
     */
    public function syncMatchScheduleNotifications(
        int $userId,
        array $scope = []
    ): void {
        $nowYgn = now('Asia/Yangon');
        $windowStart = $nowYgn->copy()->subMinutes(15)->format('Y-m-d H:i:s');
        $now = $nowYgn->format('Y-m-d H:i:s');
        $includeVarsity = $scope['include_varsity'] ?? true;
        $includeComp = $scope['include_competition'] ?? true;
        $teamId = $scope['team_id'] ?? null;
        $compTeamIds = $scope['competition_team_ids'] ?? null;
        $rows = [];

        if ($includeVarsity) {
            $fixtureQuery = DB::table('fixtures')
                ->where('status', 'scheduled')
                ->where('kickoff', '>=', $windowStart);
            if ($teamId !== null && Schema::hasColumn('fixtures', 'team_id')) {
                $fixtureQuery->where('team_id', $teamId);
            }
            foreach ($fixtureQuery->pluck('id') as $id) {
                $rows[] = [
                    'match_type' => 'fixture',
                    'match_id' => (int) $id,
                    'user_id' => $userId,
                    'is_read' => false,
                    'created_at' => $now,
                ];
            }
        }

        if ($includeComp && Schema::hasTable('competition_matches')) {
            $compQuery = DB::table('competition_matches')
                ->where('status', 'scheduled')
                ->where('kickoff', '>=', $windowStart);
            if (is_array($compTeamIds) && $compTeamIds !== []) {
                $compQuery->where(function ($q) use ($compTeamIds) {
                    $q->whereIn('home_team_id', $compTeamIds)
                        ->orWhereIn('away_team_id', $compTeamIds);
                });
            }

            foreach ($compQuery->pluck('id') as $id) {
                $rows[] = [
                    'match_type' => 'competition',
                    'match_id' => (int) $id,
                    'user_id' => $userId,
                    'is_read' => false,
                    'created_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('match_schedule_notifications')->insertOrIgnore($rows);
        }
    }

    /**
     * Sync deduplicated training alerts for a user.
     */
    public function syncTrainingNotifications(int $userId, ?int $teamId): void
    {
        if (!Schema::hasTable('training_sessions')) {
            return;
        }

        $nowYgn = now('Asia/Yangon');
        $now = $nowYgn->format('Y-m-d H:i:s');
        $query = DB::table('training_sessions')
            ->where('status', 'scheduled')
            ->where('starts_at', '>=', $now);

        if ($teamId !== null) {
            $query->where('team_id', $teamId);
        }

        $rows = [];
        foreach ($query->pluck('id') as $sessionId) {
            $rows[] = [
                'session_id' => (int) $sessionId,
                'user_id' => $userId,
                'is_read' => false,
                'created_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('training_notifications')->insertOrIgnore($rows);
        }
    }

    /**
     * Sync deduplicated announcement alerts for a user.
     */
    public function syncAnnouncementNotifications(
        int $userId,
        string $role,
        ?int $teamId,
        ?int $competitionTeamId = null
    ): void {
        if (!Schema::hasTable('news_announcements')) {
            return;
        }

        $hasCompCol = Schema::hasColumn(
            'news_announcements',
            'competition_team_id'
        );
        $query = DB::table('news_announcements')
            ->where('is_published', true);

        if ($role === 'player') {
            $query->whereIn('target_audience', ['all', 'player', 'team']);
        } elseif ($role === 'coach') {
            $query->whereIn('target_audience', ['all', 'coach', 'team']);
        }

        if ($competitionTeamId !== null && $hasCompCol) {
            $query->where(function ($q) use ($competitionTeamId) {
                $q->where('competition_team_id', $competitionTeamId)
                    ->orWhere(function ($g) {
                        $g->whereNull('team_id')
                            ->whereNull('competition_team_id');
                    });
            });
        } elseif ($teamId !== null) {
            $query->where(function ($q) use ($teamId, $hasCompCol) {
                $q->where('team_id', $teamId)->orWhere(function ($g) use ($hasCompCol) {
                    $g->whereNull('team_id');
                    if ($hasCompCol) {
                        $g->whereNull('competition_team_id');
                    }
                });
            });
        }

        $now = now('Asia/Yangon')->format('Y-m-d H:i:s');
        $rows = [];
        foreach ($query->pluck('id') as $announcementId) {
            $rows[] = [
                'announcement_id' => (int) $announcementId,
                'user_id' => $userId,
                'is_read' => false,
                'created_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('announcement_notifications')->insertOrIgnore($rows);
        }
    }

    /**
     * Fetch match schedule notification items for a user.
     */
    public function getMatchScheduleItems(
        int $userId,
        array $scope = []
    ): array {
        $includeVarsity = $scope['include_varsity'] ?? true;
        $includeComp = $scope['include_competition'] ?? true;
        $teamId = $scope['team_id'] ?? null;
        $compTeamIds = $scope['competition_team_ids'] ?? null;
        $items = [];

        if ($includeVarsity) {
            $fixtureQuery = DB::table('match_schedule_notifications as n')
                ->join('fixtures as f', 'f.id', '=', 'n.match_id')
                ->where('n.user_id', $userId)
                ->where('n.match_type', 'fixture')
                ->where('f.status', 'scheduled');
            if ($teamId !== null && Schema::hasColumn('fixtures', 'team_id')) {
                $fixtureQuery->where('f.team_id', $teamId);
            }
            $fixtureRows = $fixtureQuery->select([
                'n.match_id',
                'n.is_read',
                'n.created_at',
                'f.home_team',
                'f.away_team',
                'f.kickoff',
                'f.venue',
                'f.competition',
            ])->get();

            foreach ($fixtureRows as $row) {
                $items[] = [
                    'uid' => 'match_schedule:fixture:' . $row->match_id,
                    'category' => 'match_schedule',
                    'target_type' => 'fixture',
                    'target_id' => (int) $row->match_id,
                    'title' => $row->home_team . ' vs ' . $row->away_team,
                    'subtitle' => 'New fixture scheduled · ' . $row->kickoff,
                    'meta' => $row->venue ?: $row->competition,
                    'is_read' => (bool) $row->is_read,
                    'sort_at' => (string) $row->kickoff,
                    'url' => '/fixtures',
                ];
            }
        }

        if ($includeComp && Schema::hasTable('competition_matches')) {
            $compQuery = DB::table('match_schedule_notifications as n')
                ->join('competition_matches as m', 'm.id', '=', 'n.match_id')
                ->join('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
                ->join('competition_teams as at', 'at.id', '=', 'm.away_team_id')
                ->where('n.user_id', $userId)
                ->where('n.match_type', 'competition')
                ->where('m.status', 'scheduled');
            if (is_array($compTeamIds) && $compTeamIds !== []) {
                $compQuery->where(function ($q) use ($compTeamIds) {
                    $q->whereIn('m.home_team_id', $compTeamIds)
                        ->orWhereIn('m.away_team_id', $compTeamIds);
                });
            }
            $compRows = $compQuery->select([
                'n.match_id',
                'n.is_read',
                'm.kickoff',
                'm.venue',
                'ht.team_name as home_team',
                'at.team_name as away_team',
            ])->get();

            foreach ($compRows as $row) {
                $items[] = [
                    'uid' => 'match_schedule:competition:' . $row->match_id,
                    'category' => 'match_schedule',
                    'target_type' => 'competition',
                    'target_id' => (int) $row->match_id,
                    'title' => $row->home_team . ' vs ' . $row->away_team,
                    'subtitle' => 'Competition fixture · ' . $row->kickoff,
                    'meta' => $row->venue ?: 'Competition Pitch',
                    'is_read' => (bool) $row->is_read,
                    'sort_at' => (string) $row->kickoff,
                    'url' => '/fixtures',
                ];
            }
        }

        return $items;
    }

    /**
     * Fetch -15m to +24h (Asia/Yangon) starting-soon match alerts for a user.
     */
    public function getStartingSoonMatchItems(
        int $userId,
        array $scope = []
    ): array {
        $nowYgn = now('Asia/Yangon');
        $startWindow = $nowYgn->copy()->subMinutes(15)->format('Y-m-d H:i:s');
        $endWindow = $nowYgn->copy()->addHours(24)->format('Y-m-d H:i:s');
        $includeVarsity = $scope['include_varsity'] ?? true;
        $includeComp = $scope['include_competition'] ?? true;
        $teamId = $scope['team_id'] ?? null;
        $compTeamIds = $scope['competition_team_ids'] ?? null;
        $items = [];

        if ($includeVarsity) {
            $fixtureQuery = DB::table('fixtures as f')
                ->leftJoin('match_notifications as mn', function ($join) use ($userId) {
                    $join->on('mn.match_id', '=', 'f.id')
                        ->where('mn.match_type', '=', 'fixture')
                        ->where('mn.user_id', '=', $userId);
                })
                ->where('f.status', 'scheduled')
                ->whereBetween('f.kickoff', [$startWindow, $endWindow]);
            if ($teamId !== null && Schema::hasColumn('fixtures', 'team_id')) {
                $fixtureQuery->where('f.team_id', $teamId);
            }
            $fixtures = $fixtureQuery->select([
                'f.id',
                'f.home_team',
                'f.away_team',
                'f.kickoff',
                'f.venue',
                'mn.dismissed_kickoff',
            ])->get();

            foreach ($fixtures as $row) {
                $dismissed = $row->dismissed_kickoff !== null
                    && (string) $row->dismissed_kickoff === (string) $row->kickoff;
                $items[] = [
                    'uid' => 'match_soon:fixture:' . $row->id,
                    'category' => 'match_soon',
                    'target_type' => 'fixture',
                    'target_id' => (int) $row->id,
                    'title' => $row->home_team . ' vs ' . $row->away_team,
                    'subtitle' => 'Kickoff: ' . $row->kickoff,
                    'meta' => $row->venue ?: 'Matchday',
                    'kickoff' => (string) $row->kickoff,
                    'venue' => (string) ($row->venue ?: 'Matchday'),
                    'is_read' => $dismissed,
                    'sort_at' => (string) $row->kickoff,
                    'url' => '/fixtures',
                ];
            }
        }

        if ($includeComp && Schema::hasTable('competition_matches')) {
            $compQuery = DB::table('competition_matches as m')
                ->join('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
                ->join('competition_teams as at', 'at.id', '=', 'm.away_team_id')
                ->leftJoin('match_notifications as mn', function ($join) use ($userId) {
                    $join->on('mn.match_id', '=', 'm.id')
                        ->where('mn.match_type', '=', 'competition')
                        ->where('mn.user_id', '=', $userId);
                })
                ->where('m.status', 'scheduled')
                ->whereBetween('m.kickoff', [$startWindow, $endWindow]);
            if (is_array($compTeamIds) && $compTeamIds !== []) {
                $compQuery->where(function ($q) use ($compTeamIds) {
                    $q->whereIn('m.home_team_id', $compTeamIds)
                        ->orWhereIn('m.away_team_id', $compTeamIds);
                });
            }
            $compRows = $compQuery->select([
                'm.id',
                'ht.team_name as home_team',
                'at.team_name as away_team',
                'm.kickoff',
                'm.venue',
                'mn.dismissed_kickoff',
            ])->get();

            foreach ($compRows as $row) {
                $dismissed = $row->dismissed_kickoff !== null
                    && (string) $row->dismissed_kickoff === (string) $row->kickoff;
                $items[] = [
                    'uid' => 'match_soon:competition:' . $row->id,
                    'category' => 'match_soon',
                    'target_type' => 'competition',
                    'target_id' => (int) $row->id,
                    'title' => $row->home_team . ' vs ' . $row->away_team,
                    'subtitle' => 'Kickoff: ' . $row->kickoff,
                    'meta' => $row->venue ?: 'Matchday',
                    'kickoff' => (string) $row->kickoff,
                    'venue' => (string) ($row->venue ?: 'Matchday'),
                    'is_read' => $dismissed,
                    'sort_at' => (string) $row->kickoff,
                    'url' => '/fixtures',
                ];
            }
        }

        return $items;
    }

    /**
     * Fetch training notification items for a user.
     *
     * @return list<array<string, mixed>>
     */
    public function getTrainingItems(int $userId): array
    {
        if (!Schema::hasTable('training_sessions')) {
            return [];
        }

        return DB::table('training_notifications as tn')
            ->join('training_sessions as ts', 'ts.id', '=', 'tn.session_id')
            ->where('tn.user_id', $userId)
            ->where('ts.status', 'scheduled')
            ->select([
                'tn.session_id',
                'tn.is_read',
                'ts.title',
                'ts.starts_at',
                'ts.location',
            ])
            ->orderByDesc('ts.starts_at')
            ->get()
            ->map(function ($row) {
                return [
                    'uid' => 'training:session:' . $row->session_id,
                    'category' => 'training',
                    'target_type' => 'session',
                    'target_id' => (int) $row->session_id,
                    'title' => 'Training: ' . $row->title,
                    'subtitle' => (string) $row->starts_at,
                    'meta' => $row->location ?: 'Training Pitch',
                    'is_read' => (bool) $row->is_read,
                    'sort_at' => (string) $row->starts_at,
                    'url' => '/training',
                ];
            })
            ->all();
    }

    /**
     * Fetch announcement notification items for a user.
     */
    public function getAnnouncementItems(
        int $userId,
        string $role = 'player'
    ): array {
        if (!Schema::hasTable('news_announcements')) {
            return [];
        }

        $noticeUrl = $role === 'player' ? '/player' : '/notices';

        return DB::table('announcement_notifications as an')
            ->join('news_announcements as na', 'na.id', '=', 'an.announcement_id')
            ->where('an.user_id', $userId)
            ->where('na.is_published', true)
            ->select([
                'an.announcement_id',
                'an.is_read',
                'na.title',
                'na.target_audience',
                'na.created_at',
            ])
            ->orderByDesc('na.created_at')
            ->get()
            ->map(function ($row) use ($noticeUrl) {
                return [
                    'uid' => 'notice:announcement:' . $row->announcement_id,
                    'category' => 'notice',
                    'target_type' => 'announcement',
                    'target_id' => (int) $row->announcement_id,
                    'title' => 'Notice: ' . $row->title,
                    'subtitle' => 'Audience: ' . $row->target_audience,
                    'meta' => (string) $row->created_at,
                    'is_read' => (bool) $row->is_read,
                    'sort_at' => (string) $row->created_at,
                    'url' => $noticeUrl,
                ];
            })
            ->all();
    }

    /**
     * Fetch private Coach/Admin report notifications scoped by role.
     *
     * @return list<array<string, mixed>>
     */
    public function getReportItems(int $userId, string $role): array
    {
        if (!in_array($role, ['admin', 'coach'], true)) {
            return [];
        }
        if (!Schema::hasTable('team_requirements')) {
            return [];
        }

        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        $query = DB::table('team_requirements as r')
            ->leftJoin('users as u', 'u.id', '=', 'r.requested_by')
            ->select([
                'r.id',
                'r.title',
                'r.priority',
                'r.status',
                'r.admin_seen',
                'r.coach_unread',
                'r.admin_reply',
                'r.team_name',
                'r.created_at',
                'r.replied_at',
                "u.{$userCol} as coach_name",
            ])
            ->orderByDesc('r.updated_at');

        if ($role === 'coach') {
            $query->where('r.requested_by', $userId)
                ->where(function ($q) {
                    $q->where('r.coach_unread', true)
                        ->orWhereNotNull('r.replied_at');
                });
        }

        return $query->get()->map(function ($row) use ($role) {
            if ($role === 'admin') {
                return [
                    'uid' => 'report:admin:' . $row->id,
                    'category' => 'report',
                    'target_type' => 'report_admin',
                    'target_id' => (int) $row->id,
                    'title' => 'Report: ' . $row->title,
                    'subtitle' => 'From ' . ($row->coach_name ?? 'Coach')
                        . ' · Priority: ' . $row->priority,
                    'meta' => 'Status: ' . $row->status,
                    'is_read' => (bool) $row->admin_seen,
                    'sort_at' => (string) $row->created_at,
                    'url' => '/reports',
                ];
            }

            return [
                'uid' => 'report:coach:' . $row->id,
                'category' => 'report',
                'target_type' => 'report_coach',
                'target_id' => (int) $row->id,
                'title' => 'Admin Reply: ' . $row->title,
                'subtitle' => $row->admin_reply
                    ? (string) $row->admin_reply
                    : 'Status updated to ' . $row->status,
                'meta' => 'Status: ' . $row->status,
                'is_read' => !((bool) $row->coach_unread),
                'sort_at' => (string) ($row->replied_at ?: $row->created_at),
                'url' => '/reports',
            ];
        })->all();
    }

    /**
     * Mark a single notification as read persistently.
     */
    public function markNotificationRead(
        int $userId,
        string $category,
        string $targetType,
        int $targetId
    ): void {
        $now = now();

        if ($category === 'match_soon') {
            $kickoff = $targetType === 'competition'
                ? DB::table('competition_matches')->where('id', $targetId)->value('kickoff')
                : DB::table('fixtures')->where('id', $targetId)->value('kickoff');

            if ($kickoff) {
                MatchNotification::query()->updateOrCreate(
                    [
                        'match_type' => $targetType === 'competition'
                            ? 'competition'
                            : 'fixture',
                        'match_id' => $targetId,
                        'user_id' => $userId,
                    ],
                    [
                        'dismissed_kickoff' => $kickoff,
                        'dismissed_at' => $now,
                    ]
                );
            }

            return;
        }

        if ($category === 'match_schedule') {
            MatchScheduleNotification::query()
                ->where('user_id', $userId)
                ->where(
                    'match_type',
                    $targetType === 'competition' ? 'competition' : 'fixture'
                )
                ->where('match_id', $targetId)
                ->update(['is_read' => true, 'read_at' => $now]);

            return;
        }

        if ($category === 'training') {
            TrainingNotification::query()->updateOrCreate(
                ['session_id' => $targetId, 'user_id' => $userId],
                ['is_read' => true, 'read_at' => $now]
            );

            return;
        }

        if ($category === 'notice') {
            AnnouncementNotification::query()->updateOrCreate(
                ['announcement_id' => $targetId, 'user_id' => $userId],
                ['is_read' => true, 'read_at' => $now]
            );

            return;
        }

        if ($category === 'report' && Schema::hasTable('team_requirements')) {
            if ($targetType === 'report_admin') {
                $role = DB::table('users')->where('id', $userId)->value('role');
                if ($role === 'admin') {
                    DB::table('team_requirements')
                        ->where('id', $targetId)
                        ->update([
                            'admin_seen' => true,
                            'reviewed_by' => $userId,
                            'reviewed_at' => $now,
                        ]);
                }
            } elseif ($targetType === 'report_coach') {
                DB::table('team_requirements')
                    ->where('id', $targetId)
                    ->where('requested_by', $userId)
                    ->update(['coach_unread' => false]);
            }
        }
    }

    /**
     * Mark all active notifications read persistently for a user.
     */
    public function markAllRead(int $userId): void
    {
        $now = now();

        MatchScheduleNotification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => $now]);

        TrainingNotification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => $now]);

        AnnouncementNotification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => $now]);

        foreach ($this->getStartingSoonMatchItems($userId) as $item) {
            if (!$item['is_read']) {
                $this->markNotificationRead(
                    $userId,
                    'match_soon',
                    $item['target_type'],
                    (int) $item['target_id']
                );
            }
        }
    }

    /**
     * Clear unseen/unread report flags for Admin or submitting Coach.
     */
    public function markAllReportRead(int $userId, string $role): void
    {
        if (!Schema::hasTable('team_requirements')) {
            return;
        }

        if ($role === 'admin') {
            DB::table('team_requirements')
                ->where('admin_seen', false)
                ->update([
                    'admin_seen' => true,
                    'reviewed_by' => $userId,
                    'reviewed_at' => now(),
                ]);
        } elseif ($role === 'coach') {
            DB::table('team_requirements')
                ->where('requested_by', $userId)
                ->where('coach_unread', true)
                ->update(['coach_unread' => false]);
        }
    }
}
