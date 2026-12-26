<?php

/**
 * Service implementation for competitions, teams, and squad assignments.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\CompetitionDaoInterface;
use App\Contracts\Services\CompetitionServiceInterface;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class CompetitionService implements CompetitionServiceInterface
{
    private CompetitionDaoInterface $competitionDao;

    /**
     * Create a new CompetitionService instance.
     */
    public function __construct(CompetitionDaoInterface $competitionDao)
    {
        $this->competitionDao = $competitionDao;
    }

    /**
     * Get competitions, selected competition, teams, and squad lists.
     *
     * @return array<string, mixed>
     */
    public function getOverviewData(?int $competitionId = null): array
    {
        $competitions = $this->competitionDao->listCompetitions();
        $selected = null;

        if ($competitionId !== null && $competitionId > 0) {
            foreach ($competitions as $comp) {
                if ((int) $comp['id'] === $competitionId) {
                    $selected = $comp;
                    break;
                }
            }
        }

        if (! $selected && $competitions !== []) {
            $selected = $competitions[0];
        }

        $selectedId = $selected ? (int) $selected['id'] : 0;

        return [
            'competitions' => $competitions,
            'selected' => $selected,
            'teams' => $selectedId > 0
                ? $this->competitionDao->listTeams($selectedId)
                : [],
            'squad_players' => $selectedId > 0
                ? $this->competitionDao->listSquadPlayers($selectedId)
                : [],
            'available_players' => $this->competitionDao
                ->listAvailablePlayers(),
        ];
    }

    /**
     * Create a new school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createCompetition(array $data, int $userId): array
    {
        $id = $this->competitionDao->createCompetition([
            'name' => trim((string) ($data['name'] ?? '')),
            'season' => trim((string) ($data['season'] ?? '')),
            'format' => (string) ($data['format'] ?? 'round_robin'),
            'starts_on' => ! empty($data['starts_on'])
                ? $data['starts_on']
                : null,
            'ends_on' => ! empty($data['ends_on'])
                ? $data['ends_on']
                : null,
            'venue' => trim((string) ($data['venue'] ?? '')),
            'status' => (string) ($data['status'] ?? 'planning'),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'created_by' => $userId > 0 ? $userId : null,
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Update an existing school competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function updateCompetition(int $id, array $data): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $this->competitionDao->updateCompetition($id, [
            'name' => trim((string) ($data['name'] ?? '')),
            'season' => trim((string) ($data['season'] ?? '')),
            'format' => (string) ($data['format'] ?? 'round_robin'),
            'starts_on' => ! empty($data['starts_on'])
                ? $data['starts_on']
                : null,
            'ends_on' => ! empty($data['ends_on'])
                ? $data['ends_on']
                : null,
            'venue' => trim((string) ($data['venue'] ?? '')),
            'status' => (string) ($data['status'] ?? 'planning'),
            'notes' => trim((string) ($data['notes'] ?? '')),
        ]);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Delete a school competition.
     *
     * @return array<string, mixed>
     */
    public function deleteCompetition(int $id): array
    {
        if (! $this->competitionDao->findCompetition($id)) {
            return $this->fail(404, 'Competition not found.');
        }

        $this->competitionDao->deleteCompetition($id);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Add a participating team to a competition.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createTeam(int $competitionId, array $data): array
    {
        if (! $this->competitionDao->findCompetition($competitionId)) {
            return $this->fail(404, 'Competition not found.');
        }

        $teamName = trim((string) ($data['team_name'] ?? ''));
        if ($this->competitionDao->teamNameExists($competitionId, $teamName)) {
            return $this->fail(409, 'Team name already exists in tournament.');
        }

        $id = $this->competitionDao->createTeam([
            'competition_id' => $competitionId,
            'team_name' => $teamName,
            'group_name' => trim((string) ($data['group_name'] ?? '')),
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Delete a participating team from a competition.
     *
     * @return array<string, mixed>
     */
    public function deleteTeam(int $teamId): array
    {
        if (! $this->competitionDao->findTeam($teamId)) {
            return $this->fail(404, 'Competition team not found.');
        }

        $this->competitionDao->deleteTeam($teamId);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Assign a player to a participating competition team.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function assignSquadPlayer(int $competitionId, array $data): array
    {
        if (! $this->competitionDao->findCompetition($competitionId)) {
            return $this->fail(404, 'Competition not found.');
        }

        $teamId = (int) ($data['competition_team_id'] ?? 0);
        $team = $this->competitionDao->findTeam($teamId);
        if (! $team || (int) $team['competition_id'] !== $competitionId) {
            return $this->fail(422, 'Selected team is not in this competition.');
        }

        $playerId = (int) ($data['player_id'] ?? 0);
        if (! $this->competitionDao->playerExists($playerId)) {
            return $this->fail(422, 'Selected player was not found.');
        }

        if ($this->competitionDao->playerAssignedInCompetition(
            $competitionId,
            $playerId
        )) {
            return $this->fail(
                409,
                'Player is already assigned in this competition.'
            );
        }

        $shirt = $data['shirt_number'] ?? null;
        $id = $this->competitionDao->assignPlayer([
            'competition_id' => $competitionId,
            'competition_team_id' => $teamId,
            'player_id' => $playerId,
            'shirt_number' => $shirt !== '' && $shirt !== null
                ? (int) $shirt
                : null,
            'position' => trim((string) ($data['position'] ?? '')),
            'lineup_role' => (string) ($data['lineup_role'] ?? 'starter'),
        ]);

        return ['ok' => true, 'status' => 201, 'id' => $id];
    }

    /**
     * Remove a player from a competition squad.
     *
     * @return array<string, mixed>
     */
    public function removeSquadPlayer(int $assignmentId): array
    {
        if (! $this->competitionDao->assignmentExists($assignmentId)) {
            return $this->fail(404, 'Squad assignment not found.');
        }

        $this->competitionDao->removeSquadPlayer($assignmentId);

        return ['ok' => true, 'status' => 200];
    }

    /**
     * Build a standard failure response array.
     *
     * @return array<string, mixed>
     */
    private function fail(int $status, string $message): array
    {
        return [
            'ok' => false,
            'status' => $status,
            'message' => $message,
        ];
    }
}
