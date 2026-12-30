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
use Illuminate\Support\Facades\Schema;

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
        $teamIds = CompetitionTeam::where('competition_id', $id)
            ->pluck('id')
            ->all();

        if ($teamIds !== []) {
            DB::table('users')
                ->whereIn('coach_competition_team_id', $teamIds)
                ->update(['coach_competition_team_id' => null]);
        }

        SchoolCompetition::where('id', $id)->delete();
    }

    /**
     * List participating teams in a competition.
     *
     * @return list<array<string, mixed>>
     */
    public function listTeams(int $competitionId): array
    {
        $hasCoachCol = Schema::hasColumn('competition_teams', 'coach_id');
        $userCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        $query = DB::table('competition_teams as ct')
            ->leftJoin(
                'competition_team_players as ctp',
                'ctp.competition_team_id',
                '=',
                'ct.id'
            );

        if ($hasCoachCol) {
            $query->leftJoin('users as cu', 'cu.id', '=', 'ct.coach_id');
        }

        $selects = [
            'ct.id',
            'ct.competition_id',
            'ct.team_name',
            'ct.group_name',
            $hasCoachCol ? 'ct.coach_id' : DB::raw('NULL as coach_id'),
            $hasCoachCol
                ? "cu.{$userCol} as coach_name"
                : DB::raw('NULL as coach_name'),
            DB::raw('COUNT(ctp.id) as squad_count'),
        ];

        $groupCols = [
            'ct.id',
            'ct.competition_id',
            'ct.team_name',
            'ct.group_name',
        ];
        if ($hasCoachCol) {
            $groupCols[] = 'ct.coach_id';
            $groupCols[] = "cu.{$userCol}";
        }

        $rows = $query
            ->select($selects)
            ->where('ct.competition_id', $competitionId)
            ->groupBy($groupCols)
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
        string $teamName,
        ?int $exceptTeamId = null
    ): bool {
        $query = CompetitionTeam::where('competition_id', $competitionId)
            ->where('team_name', $teamName);

        if ($exceptTeamId !== null) {
            $query->where('id', '!=', $exceptTeamId);
        }

        return $query->exists();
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
     * Update a participating team by ID.
     */
    public function updateTeam(int $teamId, array $data): void
    {
        CompetitionTeam::where('id', $teamId)->update($data);
    }

    /**
     * Delete a participating team by ID.
     */
    public function deleteTeam(int $teamId): void
    {
        DB::transaction(function () use ($teamId) {
            DB::table('users')
                ->where('coach_competition_team_id', $teamId)
                ->update(['coach_competition_team_id' => null]);

            $customPlayerIds = CompetitionTeamPlayer::where(
                'competition_team_id',
                $teamId
            )->pluck('player_id')->all();

            CompetitionTeam::where('id', $teamId)->delete();

            if ($customPlayerIds !== []) {
                $stillAssignedIds = CompetitionTeamPlayer::whereIn(
                    'player_id',
                    $customPlayerIds
                )->pluck('player_id')->all();
                $orphanIds = array_diff($customPlayerIds, $stillAssignedIds);
                if ($orphanIds !== []) {
                    Player::whereIn('id', $orphanIds)
                        ->whereNull('team_id')
                        ->delete();
                }
            }
        });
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
                'p.team_id as player_team_id',
                'p.availability',
                'ct.team_name',
                'ct.group_name',
            ])
            ->where('ctp.competition_id', $competitionId)
            ->orderBy('ct.id')
            ->orderBy('ctp.id')
            ->get();

        return $rows->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * List all school players available for squad assignment.
     *
     * @return list<array<string, mixed>>
     */
    public function listAvailablePlayers(): array
    {
        return Player::whereNotNull('team_id')
            ->orderBy('full_name')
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
     * Find a school team player by exact case-insensitive name.
     */
    public function findSchoolPlayerByName(string $fullName): ?array
    {
        $row = Player::whereNotNull('team_id')
            ->whereRaw('LOWER(full_name) = ?', [strtolower(trim($fullName))])
            ->first([
                'id',
                'full_name',
                'shirt_number',
                'position',
            ]);

        return $row ? $row->toArray() : null;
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
     * Create a tournament-only custom player and return its ID.
     */
    public function createCustomPlayer(array $data): int
    {
        $player = Player::create($data);

        return (int) $player->id;
    }

    /**
     * Find a squad assignment with player metadata.
     */
    public function findAssignment(int $assignmentId): ?array
    {
        $row = DB::table('competition_team_players as ctp')
            ->join('players as p', 'p.id', '=', 'ctp.player_id')
            ->select([
                'ctp.id',
                'ctp.competition_id',
                'ctp.competition_team_id',
                'ctp.player_id',
                'ctp.shirt_number',
                'ctp.position',
                'ctp.lineup_role',
                'p.full_name',
                'p.team_id as player_team_id',
            ])
            ->where('ctp.id', $assignmentId)
            ->first();

        return $row ? (array) $row : null;
    }

    /**
     * Update an existing squad assignment and optional custom player name.
     */
    public function updateSquadPlayer(
        int $assignmentId,
        array $assignData,
        ?string $customPlayerName = null
    ): void {
        DB::transaction(function () use (
            $assignmentId,
            $assignData,
            $customPlayerName
        ) {
            $row = CompetitionTeamPlayer::find($assignmentId);
            if (!$row) {
                return;
            }
            $row->update($assignData);

            if ($customPlayerName !== null && $customPlayerName !== '') {
                Player::where('id', $row->player_id)
                    ->whereNull('team_id')
                    ->update([
                        'full_name' => $customPlayerName,
                        'shirt_number' => $assignData['shirt_number'] ?? null,
                        'position' => $assignData['position'] ?? '',
                        'lineup_role' => $assignData['lineup_role'] ?? 'starter',
                    ]);
            }
        });
    }

    /**
     * Check whether a competition with the same name and season exists.
     */
    public function competitionNameSeasonExists(
        string $name,
        string $season,
        ?int $exceptId = null
    ): bool {
        $query = SchoolCompetition::where('name', $name)
            ->where('season', $season);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        return $query->exists();
    }

    /**
     * Count unfinished scheduled matches in a competition.
     */
    public function countUnfinishedMatches(int $competitionId): int
    {
        if (! Schema::hasTable('competition_matches')) {
            return 0;
        }

        return (int) DB::table('competition_matches')
            ->where('competition_id', $competitionId)
            ->where('status', 'scheduled')
            ->count();
    }

    /**
     * Assign a group label to a competition team.
     */
    public function updateTeamGroup(int $teamId, string $groupName): void
    {
        CompetitionTeam::where('id', $teamId)->update([
            'group_name' => $groupName,
        ]);
    }

    /**
     * Insert generated competition matches in batch.
     */
    public function createCompetitionMatches(array $rows): int
    {
        if ($rows === []) {
            return 0;
        }

        DB::table('competition_matches')->insert($rows);

        return count($rows);
    }

    /**
     * List active coach user accounts for assignment.
     */
    public function listCoaches(): array
    {
        $nameCol = Schema::hasColumn('users', 'full_name')
            ? 'full_name'
            : 'name';

        return DB::table('users')
            ->where('role', 'coach')
            ->where('is_active', true)
            ->select(['id', DB::raw("{$nameCol} as full_name"), 'email'])
            ->orderBy($nameCol)
            ->get()
            ->map(function ($row) {
                return (array) $row;
            })
            ->all();
    }

    /**
     * List matches belonging to a competition.
     */
    public function listCompetitionMatches(int $competitionId): array
    {
        if (! Schema::hasTable('competition_matches')) {
            return [];
        }

        $hasStage = Schema::hasColumn('competition_matches', 'stage');
        $hasPlaceholders = Schema::hasColumn(
            'competition_matches',
            'home_placeholder'
        );

        return DB::table('competition_matches as m')
            ->leftJoin('competition_teams as ht', 'ht.id', '=', 'm.home_team_id')
            ->leftJoin('competition_teams as at', 'at.id', '=', 'm.away_team_id')
            ->select([
                'm.id',
                'm.group_name',
                $hasStage ? 'm.stage' : DB::raw("'group' as stage"),
                'm.home_team_id',
                'm.away_team_id',
                'm.kickoff',
                'm.venue',
                'm.home_score',
                'm.away_score',
                'm.status',
                $hasPlaceholders
                    ? DB::raw(
                        "COALESCE(ht.team_name, m.home_placeholder, 'TBD') as home_team"
                    )
                    : DB::raw("COALESCE(ht.team_name, 'TBD') as home_team"),
                $hasPlaceholders
                    ? DB::raw(
                        "COALESCE(at.team_name, m.away_placeholder, 'TBD') as away_team"
                    )
                    : DB::raw("COALESCE(at.team_name, 'TBD') as away_team"),
            ])
            ->where('m.competition_id', $competitionId)
            ->orderBy('m.kickoff')
            ->get()
            ->map(function ($row) {
                return (array) $row;
            })
            ->all();
    }

    /**
     * Link or clear coach assignment for a competition team.
     */
    public function assignCoachToTeam(?int $coachId, int $teamId): void
    {
        DB::transaction(function () use ($coachId, $teamId) {
            DB::table('users')
                ->where('coach_competition_team_id', $teamId)
                ->update(['coach_competition_team_id' => null]);

            if ($coachId !== null && $coachId > 0) {
                DB::table('users')
                    ->where('id', $coachId)
                    ->where('role', 'coach')
                    ->update(['coach_competition_team_id' => $teamId]);
            }
        });
    }

    /**
     * Remove a squad assignment by ID.
     */
    public function removeSquadPlayer(int $assignmentId): void
    {
        DB::transaction(function () use ($assignmentId) {
            $row = CompetitionTeamPlayer::find($assignmentId);
            if (!$row) {
                return;
            }
            $playerId = (int) $row->player_id;
            $row->delete();

            $stillUsed = CompetitionTeamPlayer::where('player_id', $playerId)
                ->exists();
            if (!$stillUsed) {
                Player::where('id', $playerId)->whereNull('team_id')->delete();
            }
        });
    }

    /**
     * Check whether a squad assignment exists by ID.
     */
    public function assignmentExists(int $assignmentId): bool
    {
        return CompetitionTeamPlayer::where('id', $assignmentId)->exists();
    }
}
