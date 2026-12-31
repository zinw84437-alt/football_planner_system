<?php

/**
 * Data access implementation for player dashboard and profile updates.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\PlayerDashboardDaoInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
class PlayerDashboardDao implements PlayerDashboardDaoInterface
{
    /**
     * Find user account and linked player profile data.
     */
    public function findPlayerProfile(int $userId): array
    {
        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user) {
            return [];
        }

        $player = null;
        if (!empty($user->player_id)) {
            $player = DB::table('players')
                ->where('id', (int) $user->player_id)
                ->first();
        }

        $compAssignment = null;
        if (
            !empty($user->player_id)
            && Schema::hasTable('competition_team_players')
            && Schema::hasTable('competition_teams')
        ) {
            $compAssignment = DB::table('competition_team_players as ctp')
                ->join(
                    'competition_teams as ct',
                    'ct.id',
                    '=',
                    'ctp.competition_team_id'
                )
                ->where('ctp.player_id', (int) $user->player_id)
                ->select([
                    'ctp.competition_team_id',
                    'ctp.shirt_number',
                    'ctp.position',
                    'ctp.lineup_role',
                    'ctp.is_captain',
                    'ct.team_name',
                ])
                ->first();
        }

        $compTeamId = $compAssignment
            ? (int) $compAssignment->competition_team_id
            : null;
        $hasVarsity = $player && !empty($player->team_id);
        $isUnlinked = !$player && !$compAssignment;
        $teamId = $hasVarsity
            ? (int) $player->team_id
            : ($isUnlinked ? (int) ($user->coach_team_id ?: 1) : null);

        $teamName = $teamId !== null
            ? $this->resolveTeamName($teamId)
            : (string) ($compAssignment?->team_name ?? 'Competition Team');

        $teamProfile = [];
        if ($teamId !== null && Schema::hasTable('team_profile')) {
            $tp = DB::table('team_profile')->where('id', $teamId)->first();
            if ($tp) {
                $teamProfile = [
                    'team_name' => (string) ($tp->team_name ?? ''),
                    'description' => (string) ($tp->description ?? ''),
                    'coach_name' => (string) ($tp->coach_name ?? ''),
                    'home_venue' => (string) ($tp->home_venue ?? ''),
                ];
            }
        }

        $displayName = $user->full_name ?? $user->name ?? 'Player';

        return [
            'user_id' => (int) $user->id,
            'player_id' => $player ? (int) $player->id : null,
            'team_id' => $teamId,
            'competition_team_id' => $compTeamId,
            'team_name' => $teamName,
            'team_profile' => $teamProfile,
            'full_name' => $player->full_name ?? $displayName,
            'email' => (string) $user->email,
            'phone' => (string) ($user->phone ?? ''),
            'bio' => (string) ($user->bio ?? ''),
            'shirt_number' => $player?->shirt_number
                ?? ($compAssignment?->shirt_number ?? null),
            'position' => (string) (
                $player?->position ?: ($compAssignment?->position ?? '')
            ),
            'lineup_role' => (string) (
                $player?->lineup_role ?: ($compAssignment?->lineup_role ?? 'reserve')
            ),
            'availability' => (string) ($player->availability ?? 'available'),
            'availability_note' => (string) ($player->availability_note ?? ''),
            'availability_updated_at' => $player->availability_updated_at ?? null,
            'appearances' => (int) ($player->appearances ?? 0),
            'goals' => (int) ($player->goals ?? 0),
            'is_captain' => (bool) (
                ($player->is_captain ?? false)
                || ($compAssignment->is_captain ?? false)
            ),
        ];
    }

    /**
     * Update personal profile fields and linked player availability.
     */
    public function updatePlayerProfile(
        int $userId,
        ?int $playerId,
        array $userFields,
        array $playerFields
    ): void {
        DB::transaction(function () use (
            $userId,
            $playerId,
            $userFields,
            $playerFields
        ) {
            $nameCol = Schema::hasColumn('users', 'full_name')
                ? 'full_name'
                : 'name';

            $userUpdate = [];
            if (isset($userFields['full_name'])) {
                $userUpdate[$nameCol] = $userFields['full_name'];
            }
            if (array_key_exists('phone', $userFields)) {
                $userUpdate['phone'] = $userFields['phone'];
            }
            if (array_key_exists('bio', $userFields)) {
                $userUpdate['bio'] = $userFields['bio'];
            }

            if ($userUpdate !== []) {
                DB::table('users')->where('id', $userId)->update($userUpdate);
            }

            if ($playerId !== null && $playerFields !== []) {
                DB::table('players')
                    ->where('id', $playerId)
                    ->update($playerFields);
            }
        });
    }

    /**
     * Resolve team display name for a given team ID.
     */
    public function resolveTeamName(int $teamId): string
    {
        if (Schema::hasTable('team_profile')) {
            $name = DB::table('team_profile')
                ->where('id', $teamId)
                ->value('team_name');
            if ($name) {
                return (string) $name;
            }
        }

        return 'Team #' . $teamId;
    }

    /**
     * List read-only fixtures scoped to the player's team.
     */
    public function listTeamFixtures(
        string $teamName,
        ?int $competitionTeamId = null
    ): array {
        if (
            $competitionTeamId !== null
            && Schema::hasTable('competition_matches')
            && Schema::hasTable('competition_teams')
        ) {
            return DB::table('competition_matches as m')
                ->join('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
                ->join('competition_teams as at', 'at.id', '=', 'm.away_team_id')
                ->where(function ($q) use ($competitionTeamId) {
                    $q->where('m.home_team_id', $competitionTeamId)
                        ->orWhere('m.away_team_id', $competitionTeamId);
                })
                ->select([
                    'm.id',
                    'ht.team_name as home_team',
                    'at.team_name as away_team',
                    'm.kickoff',
                    'm.venue',
                    'm.home_score',
                    'm.away_score',
                    'm.status',
                ])
                ->orderByDesc('m.kickoff')
                ->get()
                ->map(fn ($row) => (array) $row)
                ->all();
        }

        $needle = mb_strtolower(trim($teamName));

        return DB::table('fixtures')
            ->orderByDesc('kickoff')
            ->get()
            ->filter(function ($row) use ($needle) {
                if ($needle === '' || str_starts_with($needle, 'team #')) {
                    return true;
                }
                $home = mb_strtolower(trim((string) $row->home_team));
                $away = mb_strtolower(trim((string) $row->away_team));

                return $home === $needle || $away === $needle;
            })
            ->map(function ($row) {
                return (array) $row;
            })
            ->values()
            ->all();
    }

    /**
     * List completed fixtures for standings calculation.
     */
    public function listCompletedFixtures(): array
    {
        return DB::table('fixtures')
            ->where('status', 'completed')
            ->whereNotNull('home_score')
            ->whereNotNull('away_score')
            ->get()
            ->map(function ($row) {
                return (array) $row;
            })
            ->all();
    }

    /**
     * List read-only training sessions scoped to the player's team.
     */
    public function listTeamTraining(?int $teamId, int $userId): array
    {
        if ($teamId === null || !Schema::hasTable('training_sessions')) {
            return [];
        }

        $readMap = collect();
        if (Schema::hasTable('training_notifications')) {
            $readMap = DB::table('training_notifications')
                ->where('user_id', $userId)
                ->get()
                ->keyBy('session_id');
        }

        return DB::table('training_sessions')
            ->where('team_id', $teamId)
            ->orderByDesc('starts_at')
            ->get()
            ->map(function ($row) use ($readMap) {
                $item = (array) $row;
                $notif = $readMap[$row->id] ?? null;
                $item['is_read'] = $notif ? (bool) $notif->is_read : true;

                return $item;
            })
            ->all();
    }

    /**
     * List published Coach-to-Player notices for the player's team.
     */
    public function listCoachNotices(
        ?int $teamId,
        int $userId,
        ?int $competitionTeamId = null
    ): array {
        if (!Schema::hasTable('news_announcements')) {
            return [];
        }

        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';
        $hasCompCol = Schema::hasColumn(
            'news_announcements',
            'competition_team_id'
        );

        $query = DB::table('news_announcements as n')
            ->leftJoin('users as u', 'u.id', '=', 'n.created_by')
            ->select([
                'n.id',
                'n.title',
                'n.body',
                'n.target_audience',
                'n.created_at',
                "u.{$userCol} as author_name",
            ])
            ->where('n.is_published', true)
            ->whereIn('n.target_audience', ['all', 'player', 'team'])
            ->orderByDesc('n.created_at');

        if ($competitionTeamId !== null && $hasCompCol) {
            $query->where(function ($q) use ($competitionTeamId) {
                $q->where('n.competition_team_id', $competitionTeamId)
                    ->orWhere(function ($g) {
                        $g->whereNull('n.team_id')
                            ->whereNull('n.competition_team_id');
                    });
            });
        } elseif ($teamId !== null) {
            $query->where(function ($q) use ($teamId, $hasCompCol) {
                $q->where('n.team_id', $teamId)->orWhere(function ($g) use ($hasCompCol) {
                    $g->whereNull('n.team_id');
                    if ($hasCompCol) {
                        $g->whereNull('n.competition_team_id');
                    }
                });
            });
        }

        $notices = $query->get();
        $noticeIds = $notices->pluck('id')->all();

        $ackSet = [];
        $ackCounts = [];
        if ($noticeIds !== [] && Schema::hasTable('notice_acknowledgements')) {
            $rows = DB::table('notice_acknowledgements')
                ->where('notice_type', 'announcement')
                ->whereIn('notice_id', $noticeIds)
                ->get();
            foreach ($rows as $row) {
                $nid = (int) $row->notice_id;
                $ackCounts[$nid] = ($ackCounts[$nid] ?? 0) + 1;
                if ((int) $row->user_id === $userId) {
                    $ackSet[$nid] = true;
                }
            }
        }

        $repliesMap = collect();
        if ($noticeIds !== [] && Schema::hasTable('notice_replies')) {
            $repliesMap = DB::table('notice_replies as r')
                ->join('users as ru', 'ru.id', '=', 'r.user_id')
                ->select([
                    'r.id',
                    'r.notice_id',
                    'r.reply_text',
                    'r.created_at',
                    "ru.{$userCol} as user_name",
                ])
                ->where('r.notice_type', 'announcement')
                ->whereIn('r.notice_id', $noticeIds)
                ->orderBy('r.created_at')
                ->get()
                ->groupBy('notice_id');
        }

        return $notices->map(function ($row) use ($ackSet, $ackCounts, $repliesMap) {
            $id = (int) $row->id;
            $replies = ($repliesMap[$id] ?? collect())->map(function ($r) {
                return (array) $r;
            })->values()->all();

            return [
                'id' => $id,
                'title' => $row->title,
                'body' => $row->body,
                'target_audience' => $row->target_audience,
                'author_name' => $row->author_name ?? 'Coach',
                'created_at' => (string) $row->created_at,
                'ack_count' => $ackCounts[$id] ?? 0,
                'user_acknowledged' => isset($ackSet[$id]),
                'replies' => $replies,
            ];
        })->all();
    }

    /**
     * List unread notification badges and recent alert items for the player.
     */
    public function getPlayerNotificationSummary(
        int $userId,
        ?int $teamId
    ): array {
        $matchUnread = 0;
        if (Schema::hasTable('match_schedule_notifications')) {
            $matchUnread += (int) DB::table('match_schedule_notifications')
                ->where('user_id', $userId)
                ->where('is_read', false)
                ->count();
        }

        $trainingUnread = 0;
        if ($teamId !== null && Schema::hasTable('training_notifications')) {
            $trainingUnread = (int) DB::table('training_notifications as tn')
                ->join('training_sessions as ts', 'ts.id', '=', 'tn.session_id')
                ->where('tn.user_id', $userId)
                ->where('ts.team_id', $teamId)
                ->where('ts.status', 'scheduled')
                ->where('tn.is_read', false)
                ->count();
        }

        $noticeUnread = 0;
        if (Schema::hasTable('announcement_notifications')) {
            $noticeUnread = (int) DB::table('announcement_notifications')
                ->where('user_id', $userId)
                ->where('is_read', false)
                ->count();
        }

        return [
            'total_unread' => $matchUnread + $trainingUnread + $noticeUnread,
            'match_unread' => $matchUnread,
            'training_unread' => $trainingUnread,
            'notice_unread' => $noticeUnread,
        ];
    }

    /**
     * Acknowledge a Coach notice on behalf of the player.
     */
    public function acknowledgeNotice(int $noticeId, int $userId): void
    {
        if (!Schema::hasTable('notice_acknowledgements')) {
            return;
        }

        DB::table('notice_acknowledgements')->updateOrInsert(
            [
                'notice_type' => 'announcement',
                'notice_id' => $noticeId,
                'user_id' => $userId,
            ],
            ['acknowledged_at' => now()]
        );
    }

    /**
     * Add a reply to a Coach notice on behalf of the player.
     */
    public function addNoticeReply(
        int $noticeId,
        int $userId,
        string $replyText
    ): void {
        if (!Schema::hasTable('notice_replies')) {
            return;
        }

        DB::table('notice_replies')->insert([
            'notice_type' => 'announcement',
            'notice_id' => $noticeId,
            'user_id' => $userId,
            'reply_text' => $replyText,
            'created_at' => now(),
        ]);
    }

    /**
     * Update club team profile fields when requested by a team Captain.
     */
    public function updateTeamProfileByCaptain(int $teamId, array $data): void
    {
        if (!Schema::hasTable('team_profile')) {
            return;
        }

        DB::table('team_profile')->where('id', $teamId)->update([
            'team_name' => $data['team_name'],
            'coach_name' => $data['coach_name'] ?? '',
            'home_venue' => $data['home_venue'] ?? '',
            'description' => $data['description'] ?? '',
            'updated_at' => now(),
        ]);
    }
}
