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

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class AuthDao implements AuthDaoInterface
{
    /**
     * Find a user record by email address.
     */
    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    /**
     * Find a user record by primary key.
     */
    public function findById(int $id): ?User
    {
        return User::find($id);
    }
}
