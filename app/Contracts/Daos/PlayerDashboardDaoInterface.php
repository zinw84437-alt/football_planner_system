<?php

/**
 * Data access contract for player dashboard and editable profile.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
interface PlayerDashboardDaoInterface
{
    /**
     * Find user account and linked player profile data.
     */
    public function findPlayerProfile(int $userId): array;

    /**
     * Update personal profile fields and linked player availability.
     */
    public function updatePlayerProfile(
        int $userId,
        ?int $playerId,
        array $userFields,
        array $playerFields
    ): void;

    /**
     * Resolve team display name for a given team ID.
     */
    public function resolveTeamName(int $teamId): string;

    /**
     * List read-only fixtures scoped to the player's team.
     */
    public function listTeamFixtures(
        string $teamName,
        ?int $competitionTeamId = null
    ): array;

    /**
     * List completed fixtures for standings calculation.
     */
    public function listCompletedFixtures(): array;

    /**
     * List read-only training sessions scoped to the player's team.
     */
    public function listTeamTraining(?int $teamId, int $userId): array;

    /**
     * List published Coach-to-Player notices for the player's team.
     */
    public function listCoachNotices(
        ?int $teamId,
        int $userId,
        ?int $competitionTeamId = null
    ): array;

    /**
     * List unread notification badges and recent alert items for the player.
     */
    public function getPlayerNotificationSummary(
        int $userId,
        ?int $teamId
    ): array;

    /**
     * Acknowledge a Coach notice on behalf of the player.
     */
    public function acknowledgeNotice(int $noticeId, int $userId): void;

    /**
     * Add a reply to a Coach notice on behalf of the player.
     */
    public function addNoticeReply(
        int $noticeId,
        int $userId,
        string $replyText
    ): void;

    /**
     * Update club team profile fields when requested by a team Captain.
     */
    public function updateTeamProfileByCaptain(int $teamId, array $data): void;
}
