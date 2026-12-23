<?php

/**
 * User model for authentication and role-based access control.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * SystemName : Football Planner System
 * ModuleName : Auth
 */
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    /**
     * Disable automatic timestamps for schema compatibility.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'full_name',
        'email',
        'password',
        'password_hash',
        'role',
        'player_id',
        'coach_team_id',
        'coach_competition_team_id',
        'profile_image',
        'phone',
        'bio',
        'is_active',
    ];

    /**
     * Attributes hidden from serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'password_hash',
        'remember_token',
    ];

    /**
     * Get the password hash for Laravel authentication.
     */
    public function getAuthPassword(): string
    {
        $hash = $this->attributes['password_hash']
            ?? $this->attributes['password']
            ?? '';

        return (string) $hash;
    }

    /**
     * Get the display name across Laravel and legacy schemas.
     */
    public function getDisplayName(): string
    {
        $name = $this->attributes['full_name']
            ?? $this->attributes['name']
            ?? 'User';

        return (string) $name;
    }

    /**
     * Check whether the account is active.
     */
    public function isActive(): bool
    {
        return (bool) ($this->attributes['is_active'] ?? true);
    }

    /**
     * Check whether the user has any of the allowed roles.
     *
     * @param string|list<string> $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $allowed = is_array($roles) ? $roles : [$roles];

        return in_array((string) $this->role, $allowed, true);
    }
}
