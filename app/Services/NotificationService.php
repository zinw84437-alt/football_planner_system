<?php

/**
 * Service implementation for automated match, training, and notice alerts.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\NotificationDaoInterface;
use App\Contracts\Services\NotificationServiceInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
class NotificationService implements NotificationServiceInterface
{
    /**
     * Notification DAO instance.
     *
     * @var NotificationDaoInterface
     */
    private NotificationDaoInterface $dao;

    /**
     * Create a new service instance.
     */
    public function __construct(NotificationDaoInterface $dao)
    {
        $this->dao = $dao;
    }

    /**
     * Sync automated alerts and return notification feed with badges.
     *
     * @return array<string, mixed>
     */
    public function getFeed(?User $user): array
    {
        if (!$user) {
            return [
                'items' => [],
                'badges' => [
                    'total_unread' => 0,
                    'match_unread' => 0,
                    'training_unread' => 0,
                    'notice_unread' => 0,
                    'report_unread' => 0,
                ],
            ];
        }

        $userId = (int) $user->id;
        $teamId = $this->resolveTeamId($user);

        $this->dao->clearCompletedNotifications($userId);
        $this->dao->syncMatchScheduleNotifications($userId);
        $this->dao->syncTrainingNotifications($userId, $teamId);
        $this->dao->syncAnnouncementNotifications(
            $userId,
            (string) $user->role,
            $teamId
        );

        $soonItems = $this->dao->getStartingSoonMatchItems($userId);
        $schedItems = $this->dao->getMatchScheduleItems($userId);
        $trainingItems = $this->dao->getTrainingItems($userId);
        $noticeItems = $this->dao->getAnnouncementItems($userId);
        $reportItems = $this->dao->getReportItems(
            $userId,
            (string) $user->role
        );

        // Deduplicate: if a match already has a 24h starting-soon alert,
        // suppress its generic schedule alert unless the schedule alert is newer.
        $soonKeys = [];
        foreach ($soonItems as $item) {
            $soonKeys[$item['target_type'] . ':' . $item['target_id']] = true;
        }
        $filteredSched = array_values(array_filter(
            $schedItems,
            function ($item) use ($soonKeys) {
                $key = $item['target_type'] . ':' . $item['target_id'];

                return !isset($soonKeys[$key]);
            }
        ));

        $all = array_merge(
            $soonItems,
            $filteredSched,
            $trainingItems,
            $noticeItems,
            $reportItems
        );
        usort($all, function ($a, $b) {
            if ($a['is_read'] !== $b['is_read']) {
                return $a['is_read'] ? 1 : -1;
            }

            return strcmp((string) $b['sort_at'], (string) $a['sort_at']);
        });

        $matchUnread = count(array_filter(
            array_merge($soonItems, $filteredSched),
            fn ($item) => !$item['is_read']
        ));
        $trainingUnread = count(array_filter(
            $trainingItems,
            fn ($item) => !$item['is_read']
        ));
        $noticeUnread = count(array_filter(
            $noticeItems,
            fn ($item) => !$item['is_read']
        ));
        $reportUnread = count(array_filter(
            $reportItems,
            fn ($item) => !$item['is_read']
        ));

        return [
            'items' => $all,
            'badges' => [
                'total_unread' => $matchUnread + $trainingUnread
                    + $noticeUnread + $reportUnread,
                'match_unread' => $matchUnread,
                'training_unread' => $trainingUnread,
                'notice_unread' => $noticeUnread,
                'report_unread' => $reportUnread,
            ],
        ];
    }

    /**
     * Persist read state for a single notification.
     */
    public function markRead(
        ?User $user,
        string $category,
        string $targetType,
        int $targetId
    ): void {
        if (!$user) {
            return;
        }

        $this->dao->markNotificationRead(
            (int) $user->id,
            $category,
            $targetType,
            $targetId
        );
    }

    /**
     * Persist read state for all active notifications of the user.
     */
    public function markAllRead(?User $user): void
    {
        if (!$user) {
            return;
        }

        $this->dao->markAllRead((int) $user->id);
        $this->dao->markAllReportRead((int) $user->id, (string) $user->role);
    }

    /**
     * Resolve team ID scope for the user (null for Admin).
     */
    private function resolveTeamId(User $user): ?int
    {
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
}
