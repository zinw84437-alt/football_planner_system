<?php

/**
 * Data access implementation for competitions, teams, and squads.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\CompetitionDaoInterface;
use App\Models\CompetitionTeam;
use App\Models\CompetitionTeamPlayer;
use App\Models\Player;
use App\Models\SchoolCompetition;
use Illuminate\Support\Facades\DB;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class CompetitionDao implements CompetitionDaoInterface
{
    /**
     * List all school competitions.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitions(): array
    {
        return SchoolCompetition::orderByDesc('id')
            ->get()
            ->toArray();
    }

    /**
     * Find a single competition by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findCompetition(int $id): ?array
    {
        $row = SchoolCompetition::find($id);

        return $row ? $row->toArray() : null;
    }

    /**
     * Create a new school competition and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createCompetition(array $data): int
    {
        $row = SchoolCompetition::create($data);

        return (int) $row->id;
    }

    /**
     * Update an existing school competition.
     *
     * @param array<string, mixed> $data
     */
    public function updateCompetition(int $id, array $data): void
    {
        SchoolCompetition::where('id', $id)->update($data);
    }

    /**
     * Delete a school competition by ID.
     */
    public function deleteCompetition(int $id): void
    {
        SchoolCompetition::where('id', $id)->delete();
    }

    /**
     * List participating teams in a competition.
     *
     * @return list<array<string, mixed>>
     */
    public function listTeams(int $competitionId): array
    {
        $rows = DB::table('competition_teams as ct')
            ->leftJoin(
                'competition_team_players as ctp',
                'ctp.competition_team_id',
                '=',
                'ct.id'
            )
            ->select([
                'ct.id',
                'ct.competition_id',
                'ct.team_name',
                'ct.group_name',
                DB::raw('COUNT(ctp.id) as squad_count'),
            ])
            ->where('ct.competition_id', $competitionId)
            ->groupBy(
                'ct.id',
                'ct.competition_id',
                'ct.team_name',
                'ct.group_name'
            )
            ->orderBy('ct.id')
            ->get();

        return $rows->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * Find a competition team by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findTeam(int $teamId): ?array
    {
        $row = CompetitionTeam::find($teamId);

        return $row ? $row->toArray() : null;
    }

    /**
     * Check whether a team name already exists in a competition.
     */
    public function teamNameExists(
        int $competitionId,
        string $teamName
    ): bool {
        return CompetitionTeam::where('competition_id', $competitionId)
            ->where('team_name', $teamName)
            ->exists();
    }

    /**
     * Create a participating team and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createTeam(array $data): int
    {
        $row = CompetitionTeam::create($data);

        return (int) $row->id;
    }

    /**
     * Delete a participating team by ID.
     */
    public function deleteTeam(int $teamId): void
    {
        CompetitionTeam::where('id', $teamId)->delete();
    }

    /**
     * List squad members assigned to a competition.
     *
     * @return list<array<string, mixed>>
     */
    public function listSquadPlayers(int $competitionId): array
    {
        $rows = DB::table('competition_team_players as ctp')
            ->join('players as p', 'p.id', '=', 'ctp.player_id')
            ->join(
                'competition_teams as ct',
                'ct.id',
                '=',
                'ctp.competition_team_id'
            )
            ->select([
                'ctp.id',
                'ctp.competition_id',
                'ctp.competition_team_id',
                'ctp.player_id',
                'ctp.shirt_number',
                'ctp.position',
                'ctp.lineup_role',
                'p.full_name',
                'p.availability',
                'ct.team_name',
                'ct.group_name',
            ])
            ->where('ctp.competition_id', $competitionId)
            ->orderBy('ct.id')
            ->orderBy('p.full_name')
            ->get();

        return $rows->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * List all players available for squad assignment.
     *
     * @return list<array<string, mixed>>
     */
    public function listAvailablePlayers(): array
    {
        return Player::orderBy('full_name')
            ->orderBy('id')
            ->get([
                'id',
                'full_name',
                'shirt_number',
                'position',
                'availability',
            ])
            ->toArray();
    }

    /**
     * Check whether a player exists in the players table.
     */
    public function playerExists(int $playerId): bool
    {
        return Player::where('id', $playerId)->exists();
    }

    /**
     * Check whether a player is already assigned in the competition.
     */
    public function playerAssignedInCompetition(
        int $competitionId,
        int $playerId
    ): bool {
        return CompetitionTeamPlayer::where('competition_id', $competitionId)
            ->where('player_id', $playerId)
            ->exists();
    }

    /**
     * Assign a player to a competition team and return assignment ID.
     *
     * @param array<string, mixed> $data
     */
    public function assignPlayer(array $data): int
    {
        $row = CompetitionTeamPlayer::create($data);

        return (int) $row->id;
    }

    /**
     * Remove a squad assignment by ID.
     */
    public function removeSquadPlayer(int $assignmentId): void
    {
        CompetitionTeamPlayer::where('id', $assignmentId)->delete();
    }

    /**
     * Check whether a squad assignment exists by ID.
     */
    public function assignmentExists(int $assignmentId): bool
    {
        return CompetitionTeamPlayer::where('id', $assignmentId)->exists();
    }
}
