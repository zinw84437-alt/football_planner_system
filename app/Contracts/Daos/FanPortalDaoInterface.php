<?php

/**
 * Data access contract for public fan portal and fan announcements.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
interface FanPortalDaoInterface
{
    /**
     * Fetch public club and team summary metadata.
     */
    public function getClubSummary(): array;

    /**
     * List club and competition fixtures with events.
     */
    public function listAllMatches(): array;

    /**
     * List public club squad players without private notes.
     */
    public function listPublicSquads(): array;

    /**
     * List school competitions with teams and rosters.
     */
    public function listTournaments(): array;

    /**
     * List fan-targeted announcements from news_announcements.
     */
    public function listFanAnnouncements(bool $includeDrafts): array;

    /**
     * Find a fan-targeted announcement by ID.
     */
    public function findFanAnnouncement(int $id): ?array;

    /**
     * Create a new fan-targeted announcement and return its ID.
     */
    public function createFanAnnouncement(array $data): int;

    /**
     * Update an existing fan-targeted announcement.
     */
    public function updateFanAnnouncement(int $id, array $data): bool;

    /**
     * Delete a fan-targeted announcement by ID.
     */
    public function deleteFanAnnouncement(int $id): bool;
}
