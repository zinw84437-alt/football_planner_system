<?php

/**
 * Data access contract for competitions, teams, and squad assignments.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
interface CompetitionDaoInterface
{
    /**
     * List all school competitions.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitions(): array;

    /**
     * Find a single competition by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findCompetition(int $id): ?array;

    /**
     * Create a new school competition and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCompetition(array $data): int;

    /**
     * Update an existing school competition.
     *
     * @param array<string, mixed> $data
     */
    public function updateCompetition(int $id, array $data): void;

    /**
     * Delete a school competition by ID.
     */
    public function deleteCompetition(int $id): void;

    /**
     * List participating teams in a competition.
     *
     * @return list<array<string, mixed>>
     */
    public function listTeams(int $competitionId): array;

    /**
     * Find a competition team by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTeam(int $teamId): ?array;

    /**
     * Check whether a team name already exists in a competition.
     */
    public function teamNameExists(
        int $competitionId,
        string $teamName,
        ?int $exceptTeamId = null
    ): bool;

    /**
     * Create a participating team and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTeam(array $data): int;

    /**
     * Update a participating team by ID.
     */
    public function updateTeam(int $teamId, array $data): void;

    /**
     * Delete a participating team by ID.
     */
    public function deleteTeam(int $teamId): void;

    /**
     * List squad members assigned to a competition.
     *
     * @return list<array<string, mixed>>
     */
    public function listSquadPlayers(int $competitionId): array;

    /**
     * List all school players available for squad assignment.
     *
     * @return list<array<string, mixed>>
     */
    public function listAvailablePlayers(): array;

    /**
     * Check whether a player exists in the players table.
     */
    public function playerExists(int $playerId): bool;

    /**
     * Find a school team player by exact case-insensitive name.
     */
    public function findSchoolPlayerByName(string $fullName): ?array;

    /**
     * Check whether a player is already assigned in the competition.
     */
    public function playerAssignedInCompetition(
        int $competitionId,
        int $playerId
    ): bool;

    /**
     * Assign a player to a competition team and return assignment ID.
     *
     * @param array<string, mixed> $data
     */
    public function assignPlayer(array $data): int;

    /**
     * Create a tournament-only custom player and return its ID.
     */
    public function createCustomPlayer(array $data): int;

    /**
     * Find a squad assignment with player metadata.
     */
    public function findAssignment(int $assignmentId): ?array;

    /**
     * Update an existing squad assignment and optional custom player name.
     */
    public function updateSquadPlayer(
        int $assignmentId,
        array $assignData,
        ?string $customPlayerName = null
    ): void;

    /**
     * Check whether a competition with the same name and season exists.
     */
    public function competitionNameSeasonExists(
        string $name,
        string $season,
        ?int $exceptId = null
    ): bool;

    /**
     * Count unfinished scheduled matches in a competition.
     */
    public function countUnfinishedMatches(int $competitionId): int;

    /**
     * Assign a group label to a competition team.
     */
    public function updateTeamGroup(int $teamId, string $groupName): void;

    /**
     * Insert generated competition matches in batch.
     */
    public function createCompetitionMatches(array $rows): int;

    /**
     * List active coach user accounts for assignment.
     */
    public function listCoaches(): array;

    /**
     * List matches belonging to a competition.
     */
    public function listCompetitionMatches(int $competitionId): array;

    /**
     * Link a coach account to a competition team.
     */
    public function assignCoachToTeam(?int $coachId, int $teamId): void;

    /**
     * Remove a squad assignment by ID.
     */
    public function removeSquadPlayer(int $assignmentId): void;

    /**
     * Check whether a squad assignment exists by ID.
     */
    public function assignmentExists(int $assignmentId): bool;
}
