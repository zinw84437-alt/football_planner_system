<?php

/**
 * Service contract for fixtures, results, events, and standings.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Services;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
interface FixtureServiceInterface
{
    /**
     * Get overview data including fixtures, matches, standings, and stats.
     *
     * @return array<string, mixed>
     */
    public function getOverview(?int $competitionId = null): array;

    /**
     * Get tournament standings, rules, podiums, and club table for /league.
     */
    public function getLeagueData(): array;

    /**
     * Create an individual fixture or competition match.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createMatch(array $payload): array;

    /**
     * Generate randomized round-robin fixtures in batch.
     *
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    public function generateBatchSchedule(array $payload): array;

    /**
     * Update match score and status, updating player appearances if needed.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateResult(
        string $matchType,
        int $matchId,
        array $payload
    ): array;

    /**
     * Delete a fixture or competition match.
     */
    public function deleteMatch(string $matchType, int $matchId): bool;

    /**
     * Get events for a specific fixture or competition match.
     *
     * @return array<string, mixed>
     */
    public function getMatchEvents(string $matchType, int $matchId): array;

    /**
     * Record a goal, card, or injury event and update player stats.
     *
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function recordEvent(
        string $matchType,
        int $matchId,
        array $payload,
        ?User $user
    ): array;

    /**
     * Delete a match event and adjust stats if needed.
     */
    public function deleteEvent(string $eventType, int $eventId): bool;
}
