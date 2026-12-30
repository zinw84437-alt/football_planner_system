<?php

/**
 * Data access contract for fixtures, results, events, and standings.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
interface FixtureDaoInterface
{
    /**
     * List all club/varsity and internal fixtures ordered by kickoff.
     *
     * @return list<array<string, mixed>>
     */
    public function listFixtures(): array;

    /**
     * Find a single fixture by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findFixture(int $id): ?array;

    /**
     * Create a fixture and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createFixture(array $data): int;

    /**
     * Update a fixture by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateFixture(int $id, array $data): bool;

    /**
     * Delete a fixture by ID.
     */
    public function deleteFixture(int $id): bool;

    /**
     * List all school competitions with their teams for scheduling.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionsWithTeams(): array;

    /**
     * List competition matches with team names resolved.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionMatches(?int $competitionId = null): array;

    /**
     * Find a single competition match by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findCompetitionMatch(int $id): ?array;

    /**
     * Create a competition match and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCompetitionMatch(array $data): int;

    /**
     * Update a competition match by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updateCompetitionMatch(int $id, array $data): bool;

    /**
     * Delete a competition match by ID.
     */
    public function deleteCompetitionMatch(int $id): bool;

    /**
     * List goal, card, and injury events for a fixture or competition match.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function listMatchEvents(string $matchType, int $matchId): array;

    /**
     * Create a goal event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createGoalEvent(array $data): int;

    /**
     * Create a card event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCardEvent(array $data): int;

    /**
     * Create an injury event and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createInjuryEvent(array $data): int;

    /**
     * Delete an event by category and ID.
     *
     * @return array<string, mixed>|null
     */
    public function deleteEvent(string $eventType, int $eventId): ?array;

    /**
     * List players with goal and discipline stats.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlayersWithStats(): array;

    /**
     * List yellow and red card totals per team inside a competition.
     */
    public function listCompetitionCardCounts(int $competitionId): array;

    /**
     * Increment a player's goal count.
     */
    public function incrementPlayerGoals(int $playerId, int $delta): void;

    /**
     * Increment appearances for active players in a team.
     */
    public function incrementTeamAppearances(int $teamId = 1): void;

    /**
     * Mark a player as injured with optional note.
     */
    public function markPlayerInjured(int $playerId, string $note): void;
}
