<?php

/**
 * CompetitionMatch model for competition_matches table.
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
class CompetitionMatch extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'competition_matches';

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
        'group_name',
        'stage',
        'home_team_id',
        'home_placeholder',
        'away_team_id',
        'away_placeholder',
        'kickoff',
        'venue',
        'home_score',
        'away_score',
        'decided_winner_id',
        'status',
    ];
}
