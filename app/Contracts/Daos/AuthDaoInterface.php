<?php

/**
 * Data access contract for authentication queries.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Contracts\Daos;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
interface AuthDaoInterface
{
    /**
     * Find a user record by username or display name.
     */
    public function findByUsername(string $username): ?User;

    /**
     * Find a user record by primary key.
     */
    public function findById(int $id): ?User;
}
