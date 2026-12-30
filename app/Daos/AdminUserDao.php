<?php

/**
 * Data access implementation for admin user management.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\AdminUserDaoInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : AdminUser
 */
class AdminUserDao implements AdminUserDaoInterface
{
    /**
     * List all user accounts with linked player and team info.
     *
     * @return list<array<string, mixed>>
     */
    public function listUsers(): array
    {
        $nameCol = $this->nameColumn();

        $rows = DB::table('users as u')
            ->leftJoin('players as p', 'p.id', '=', 'u.player_id')
            ->leftJoin(
                'competition_teams as ct',
                'ct.id',
                '=',
                'u.coach_competition_team_id'
            )
            ->leftJoin(
                'school_competitions as sc',
                'sc.id',
                '=',
                'ct.competition_id'
            )
            ->select([
                'u.id',
                DB::raw("u.{$nameCol} as full_name"),
                'u.email',
                'u.role',
                'u.player_id',
                'u.coach_team_id',
                'u.coach_competition_team_id',
                'u.is_active',
                'p.full_name as player_name',
                'p.shirt_number as player_shirt_number',
                'p.position as player_position',
                'ct.team_name as coach_comp_team_name',
                'sc.name as coach_comp_name',
            ])
            ->orderBy('u.role')
            ->orderBy("u.{$nameCol}")
            ->get();

        return $rows->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * List players available for linking to a player account.
     *
     * @return list<array<string, mixed>>
     */
    public function listUnlinkedPlayers(?int $includeUserId = null): array
    {
        $query = DB::table('players as p')
            ->leftJoin('users as u', 'u.player_id', '=', 'p.id')
            ->select([
                'p.id',
                'p.team_id',
                'p.full_name',
                'p.shirt_number',
                'p.position',
            ])
            ->where(function ($q) use ($includeUserId) {
                $q->whereNull('u.id');
                if ($includeUserId !== null) {
                    $q->orWhere('u.id', '=', $includeUserId);
                }
            })
            ->orderBy('p.full_name')
            ->orderBy('p.id');

        return $query->get()->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * List competition teams for coach assignment.
     *
     * @return list<array<string, mixed>>
     */
    public function listCompetitionTeams(): array
    {
        if (! Schema::hasTable('competition_teams')) {
            return [];
        }

        $rows = DB::table('competition_teams as ct')
            ->join(
                'school_competitions as sc',
                'sc.id',
                '=',
                'ct.competition_id'
            )
            ->select([
                'ct.id',
                'ct.competition_id',
                'ct.team_name',
                'ct.group_name',
                'sc.name as competition_name',
            ])
            ->orderBy('sc.id')
            ->orderBy('ct.id')
            ->get();

        return $rows->map(function ($row) {
            return (array) $row;
        })->all();
    }

    /**
     * Find a user account by ID.
     */
    public function findUserById(int $id): ?User
    {
        return User::find($id);
    }

    /**
     * Check whether an email already exists.
     */
    public function emailExists(string $email, ?int $ignoreUserId = null): bool
    {
        $query = DB::table('users')->where('email', $email);

        if ($ignoreUserId !== null) {
            $query->where('id', '<>', $ignoreUserId);
        }

        return $query->exists();
    }

    /**
     * Check whether a username already exists.
     */
    public function fullNameExists(
        string $fullName,
        ?int $ignoreUserId = null
    ): bool {
        $nameCol = $this->nameColumn();
        $query = DB::table('users')
            ->whereRaw("LOWER({$nameCol}) = ?", [strtolower(trim($fullName))]);

        if ($ignoreUserId !== null) {
            $query->where('id', '<>', $ignoreUserId);
        }

        return $query->exists();
    }

    /**
     * Check whether a player ID exists.
     */
    public function playerExists(int $playerId): bool
    {
        return DB::table('players')->where('id', $playerId)->exists();
    }

    /**
     * Check whether a player is already linked to another account.
     */
    public function isPlayerLinked(
        int $playerId,
        ?int $ignoreUserId = null
    ): bool {
        $query = DB::table('users')->where('player_id', $playerId);

        if ($ignoreUserId !== null) {
            $query->where('id', '<>', $ignoreUserId);
        }

        return $query->exists();
    }

    /**
     * Check whether a competition team ID exists.
     */
    public function competitionTeamExists(int $compTeamId): bool
    {
        return DB::table('competition_teams')
            ->where('id', $compTeamId)
            ->exists();
    }

    /**
     * Count other active admin accounts excluding the given ID.
     */
    public function countOtherActiveAdmins(int $excludeUserId): int
    {
        return DB::table('users')
            ->where('role', 'admin')
            ->where('is_active', 1)
            ->where('id', '<>', $excludeUserId)
            ->count();
    }

    /**
     * Create a new user account and return its ID.
     *
     * @param array<string, mixed> $data
     */
    public function createUser(array $data): int
    {
        $payload = $this->mapUserPayload($data);

        return (int) DB::table('users')->insertGetId($payload);
    }

    /**
     * Update an existing user account.
     *
     * @param array<string, mixed> $data
     */
    public function updateUser(int $id, array $data): void
    {
        $payload = $this->mapUserPayload($data);

        DB::table('users')->where('id', $id)->update($payload);
    }

    /**
     * Toggle active status of a user account.
     */
    public function updateActiveStatus(int $id, bool $isActive): void
    {
        DB::table('users')
            ->where('id', $id)
            ->update(['is_active' => $isActive ? 1 : 0]);
    }

    /**
     * Delete a user account by ID.
     */
    public function deleteUser(int $id): void
    {
        DB::table('users')->where('id', $id)->delete();
    }

    /**
     * Resolve the active name column on the users table.
     */
    private function nameColumn(): string
    {
        if (Schema::hasColumn('users', 'full_name')) {
            return 'full_name';
        }

        return 'name';
    }

    /**
     * Resolve the active password column on the users table.
     */
    private function passwordColumn(): string
    {
        if (Schema::hasColumn('users', 'password_hash')) {
            return 'password_hash';
        }

        return 'password';
    }

    /**
     * Map normalized account fields to the database columns.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function mapUserPayload(array $data): array
    {
        $payload = [
            $this->nameColumn() => $data['full_name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'player_id' => $data['player_id'],
            'coach_team_id' => $data['coach_team_id'],
            'coach_competition_team_id' => $data['coach_competition_team_id'],
        ];

        if (! empty($data['password_hash'])) {
            $payload[$this->passwordColumn()] = $data['password_hash'];
        }

        if (isset($data['is_active'])) {
            $payload['is_active'] = $data['is_active'] ? 1 : 0;
        }

        return $payload;
    }
}
