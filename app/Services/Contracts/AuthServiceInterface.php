<?php

/**
 * Service contract for authentication operations.
 *
 * @category Contract
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services\Contracts;

use App\Models\User;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
interface AuthServiceInterface
{
    /**
     * Attempt to authenticate a user using email and password.
     */
    public function attemptLogin(string $email, string $password): ?User;

    /**
     * Log out the current user and clear session state.
     */
    public function logout(): void;

    /**
     * Get the currently authenticated user, or null for guests.
     */
    public function currentUser(): ?User;
}
