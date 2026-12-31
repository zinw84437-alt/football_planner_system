<?php

/**
 * TeamProfile model for team_profile table.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class TeamProfile extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'team_profile';

    /**
     * Disable automatic timestamps.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Disable auto-incrementing for singleton row id = 1.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'team_name',
        'team_logo',
        'description',
        'coach_name',
        'home_venue',
        'competition',
        'season',
    ];
}
