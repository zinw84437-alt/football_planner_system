<?php

/**
 * Data access implementation for coach squad and lineup management.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\SquadDaoInterface;
use App\Models\Player;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
class SquadDao implements SquadDaoInterface
{
    /**
     * Get players scoped to a team ID.
     *
     * @return list<array<string, mixed>>
     */
    public function listPlayersByTeam(int $teamId): array
    {
        return Player::query()
            ->where('team_id', $teamId)
            ->orderByRaw(
                "CASE lineup_role
                    WHEN 'starter' THEN 1
                    WHEN 'bench' THEN 2
                    ELSE 3
                END"
            )
            ->orderByDesc('is_captain')
            ->orderBy('shirt_number')
            ->get()
            ->map(function (Player $player) {
                return $player->toArray();
            })
            ->all();
    }

    /**
     * Get competition teammates for a school-competition-only player.
     */
    public function listCompetitionTeammates(int $playerId): array
    {
        if (!Schema::hasTable('competition_team_players')) {
            return [];
        }

        $compTeamIds = DB::table('competition_team_players')
            ->where('player_id', $playerId)
            ->pluck('competition_team_id')
            ->all();

        if ($compTeamIds === []) {
            return [];
        }

        return DB::table('competition_team_players as ctp')
            ->join('players as p', 'p.id', '=', 'ctp.player_id')
            ->join(
                'competition_teams as ct',
                'ct.id',
                '=',
                'ctp.competition_team_id'
            )
            ->whereIn('ctp.competition_team_id', $compTeamIds)
            ->select([
                'p.id',
                'p.full_name',
                DB::raw('COALESCE(ctp.shirt_number, p.shirt_number) as shirt_number'),
                DB::raw(
                    "CASE WHEN COALESCE(ctp.position, '') <> '' THEN ctp.position ELSE p.position END as position"
                ),
                'ctp.lineup_role',
                'p.availability',
                'p.availability_note',
                'p.appearances',
                'p.goals',
                DB::raw('0 as is_captain'),
                'ct.team_name',
            ])
            ->orderBy('ct.id')
            ->orderBy('p.full_name')
            ->get()
            ->map(function ($row) {
                return (array) $row;
            })
            ->all();
    }

    /**
     * Check if a player is linked to a user account.
     */
    public function isPlayerLinkedToUser(int $id): bool
    {
        return DB::table('users')->where('player_id', $id)->exists();
    }

    /**
     * Find a player by ID.
     *
     * @return array<string, mixed>|null
     */
    public function findPlayer(int $id): ?array
    {
        $player = Player::query()->find($id);

        return $player ? $player->toArray() : null;
    }

    /**
     * Create a player and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createPlayer(array $data): int
    {
        $player = Player::query()->create($data);

        return (int) $player->id;
    }

    /**
     * Update a player by ID.
     *
     * @param array<string, mixed> $data
     */
    public function updatePlayer(int $id, array $data): bool
    {
        $player = Player::query()->find($id);
        if (!$player) {
            return false;
        }

        return (bool) $player->update($data);
    }

    /**
     * Clear captain flag for all players in a team.
     */
    public function clearTeamCaptain(int $teamId, ?int $exceptPlayerId = null): void
    {
        $query = Player::query()->where('team_id', $teamId);
        if ($exceptPlayerId !== null) {
            $query->where('id', '!=', $exceptPlayerId);
        }
        $query->update(['is_captain' => false]);
    }

    /**
     * Delete a player by ID.
     */
    public function deletePlayer(int $id): bool
    {
        return Player::query()->where('id', $id)->delete() > 0;
    }

    /**
     * Check if a shirt number is already taken in the team.
     */
    public function shirtNumberExists(
        int $teamId,
        int $shirtNumber,
        ?int $exceptPlayerId = null
    ): bool {
        $query = Player::query()
            ->where('team_id', $teamId)
            ->where('shirt_number', $shirtNumber);

        if ($exceptPlayerId !== null) {
            $query->where('id', '!=', $exceptPlayerId);
        }

        return $query->exists();
    }
}
