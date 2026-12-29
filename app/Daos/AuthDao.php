<?php

/**
 * Data access implementation for authentication queries.
 *
 * @category Dao
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Daos;

use App\Contracts\Daos\AuthDaoInterface;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class AuthDao implements AuthDaoInterface
{
    /**
     * Find a user record by username or display name.
     */
    public function findByUsername(string $username): ?User
    {
        $clean = mb_strtolower(trim($username));
        if ($clean === '') {
            return null;
        }

        $cols = array_values(array_filter(
            ['username', 'full_name', 'name'],
            fn (string $col) => Schema::hasColumn('users', $col)
        ));

        if ($cols === []) {
            return null;
        }

        return User::query()
            ->where(function ($query) use ($cols, $clean) {
                foreach ($cols as $idx => $col) {
                    if ($idx === 0) {
                        $query->whereRaw('LOWER(' . $col . ') = ?', [$clean]);
                    } else {
                        $query->orWhereRaw('LOWER(' . $col . ') = ?', [$clean]);
                    }
                }
            })
            ->first();
    }

    /**
     * Find a user record by primary key.
     */
    public function findById(int $id): ?User
    {
        return User::find($id);
    }
}
