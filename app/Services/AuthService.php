<?php

/**
 * Service implementation for session authentication.
 *
 * @category Service
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Services;

use App\Contracts\Daos\AuthDaoInterface;
use App\Models\User;
use App\Contracts\Services\AuthServiceInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class AuthService implements AuthServiceInterface
{
    private AuthDaoInterface $authDao;

    /**
     * Create a new AuthService instance.
     */
    public function __construct(AuthDaoInterface $authDao)
    {
        $this->authDao = $authDao;
    }

    /**
     * Attempt to authenticate a user using username and password.
     */
    public function attemptLogin(string $username, string $password): ?User
    {
        $user = $this->authDao->findByUsername(trim($username));

        if (! $user || ! $user->isActive()) {
            return null;
        }

        if (! Hash::check($password, $user->getAuthPassword())) {
            return null;
        }

        Auth::login($user);

        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        return $user;
    }

    /**
     * Log out the current user and clear session state.
     */
    public function logout(): void
    {
        Auth::logout();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    /**
     * Get the currently authenticated user, or null for guests.
     */
    public function currentUser(): ?User
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user;
    }
}
