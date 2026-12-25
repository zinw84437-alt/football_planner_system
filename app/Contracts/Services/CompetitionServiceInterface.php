<?php

/**
 * Service contract for school competitions and squad assignments.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
interface CompetitionServiceInterface
{
    /**
     * Get competitions, selected competition, teams, and squad lists.
     *
     * @return array<string, mixed>
     */
    public function getOverviewData(?int $competitionId = null): array;

    /**
     * Create a new school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createCompetition(array $data, int $userId): array;

    /**
     * Update an existing school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateCompetition(int $id, array $data): array;

    /**
     * Delete a school competition.
     *
     * @return array<string, mixed>
     */
    public function deleteCompetition(int $id): array;

    /**
     * Add a participating team to a competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createTeam(int $competitionId, array $data): array;

    /**
     * Delete a participating team from a competition.
     *
     * @return array<string, mixed>
     */
    public function deleteTeam(int $teamId): array;

    /**
     * Assign a player to a participating competition team.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function assignSquadPlayer(int $competitionId, array $data): array;

    /**
     * Remove a player from a competition squad.
     *
     * @return array<string, mixed>
     */
    public function removeSquadPlayer(int $assignmentId): array;
}
