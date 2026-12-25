<?php

/**
 * CompetitionTeamPlayer model for competition_team_players table.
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
class CompetitionTeamPlayer extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'competition_team_players';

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
        'competition_team_id',
        'player_id',
        'shirt_number',
        'position',
        'lineup_role',
    ];
}
