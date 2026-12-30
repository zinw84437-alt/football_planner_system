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
     * Update a participating team in a competition.
     */
    public function updateTeam(int $teamId, array $data): array;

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
     * Update an existing competition squad player assignment.
     */
    public function updateSquadPlayer(int $assignmentId, array $data): array;

    /**
     * Update competition status with unfinished-match guard.
     */
    public function updateCompetitionStatus(int $id, string $status): array;

    /**
     * Randomly assign participating teams into Group A and Group B.
     */
    public function randomDrawGroups(int $competitionId): array;

    /**
     * Generate randomized round-robin fixtures for a competition.
     */
    public function randomDrawFixtures(int $competitionId): array;

    /**
     * Create a single match inside a competition.
     */
    public function createSingleMatch(int $competitionId, array $data): array;

    /**
     * Save scoring and fair-play rules for a competition.
     */
    public function updateRules(int $id, array $data): array;

    /**
     * Clear scoring and fair-play rules for a competition.
     */
    public function clearRules(int $id): array;

    /**
     * Remove a player from a competition squad.
     *
     * @return array<string, mixed>
     */
    public function removeSquadPlayer(int $assignmentId): array;
}
