<?php

/**
 * CompetitionTeam model for competition_teams table.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class CompetitionTeam extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'competition_teams';

    /**
     * Disable automatic timestamps.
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
        'competition_id',
        'team_name',
        'group_name',
        'coach_id',
    ];
}
