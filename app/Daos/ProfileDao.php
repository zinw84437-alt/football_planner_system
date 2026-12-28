<?php

/**
 * Data access implementation for personal account profile management.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\ProfileDaoInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Profile
 */
class ProfileDao implements ProfileDaoInterface
{
    /**
     * Find profile details for a user by ID.
     */
    public function findUserProfile(int $userId): array
    {
        $user = DB::table('users')->where('id', $userId)->first();
        if (!$user) {
            return [];
        }

        $displayName = $user->full_name ?? $user->name ?? 'User';

        return [
            'id' => (int) $user->id,
            'full_name' => (string) $displayName,
            'email' => (string) $user->email,
            'role' => (string) ($user->role ?? 'player'),
            'phone' => (string) ($user->phone ?? ''),
            'bio' => (string) ($user->bio ?? ''),
            'profile_image' => $user->profile_image
                ? (string) $user->profile_image
                : null,
            'player_id' => $user->player_id ? (int) $user->player_id : null,
            'coach_team_id' => $user->coach_team_id
                ? (int) $user->coach_team_id
                : null,
        ];
    }

    /**
     * Check whether an email is already used by another user.
     */
    public function emailExistsForOther(string $email, int $exceptUserId): bool
    {
        return DB::table('users')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])
            ->where('id', '!=', $exceptUserId)
            ->exists();
    }

    /**
     * Update personal profile fields and sync linked player name if present.
     */
    public function updateUserProfile(int $userId, array $data): void
    {
        DB::transaction(function () use ($userId, $data) {
            $update = [
                'email' => $data['email'],
                'phone' => $data['phone'],
                'bio' => $data['bio'],
            ];

            if (Schema::hasColumn('users', 'full_name')) {
                $update['full_name'] = $data['full_name'];
            }
            if (Schema::hasColumn('users', 'name')) {
                $update['name'] = $data['full_name'];
            }

            if (!empty($data['hashed_password'])) {
                if (Schema::hasColumn('users', 'password_hash')) {
                    $update['password_hash'] = $data['hashed_password'];
                }
                if (Schema::hasColumn('users', 'password')) {
                    $update['password'] = $data['hashed_password'];
                }
            }

            DB::table('users')->where('id', $userId)->update($update);

            $playerId = DB::table('users')
                ->where('id', $userId)
                ->value('player_id');
            if ($playerId && Schema::hasTable('players')) {
                DB::table('players')
                    ->where('id', (int) $playerId)
                    ->update(['full_name' => $data['full_name']]);
            }
        });
    }

    /**
     * Update user avatar image path.
     */
    public function updateProfileImage(int $userId, string $imagePath): void
    {
        DB::table('users')
            ->where('id', $userId)
            ->update(['profile_image' => $imagePath]);
    }
}
