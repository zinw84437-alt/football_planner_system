<?php

/**
 * Data access contract for private coach-to-admin requirement reports.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
interface ReportDaoInterface
{
    /**
     * List all reports for Admin or reports submitted by a specific Coach.
     */
    public function listReports(
        ?int $submittedByUserId = null,
        ?int $teamId = null,
        ?int $competitionTeamId = null
    ): array;

    /**
     * Find a single report by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findReport(int $id): ?array;

    /**
     * Create a new private report and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createReport(array $data): int;

    /**
     * Update a report by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateReport(int $id, array $data): bool;

    /**
     * Delete a report by ID.
     */
    public function deleteReport(int $id): bool;

    /**
     * Resolve team display name for a varsity or competition team ID.
     */
    public function resolveTeamName(
        int $teamId,
        ?int $competitionTeamId = null
    ): string;
}
