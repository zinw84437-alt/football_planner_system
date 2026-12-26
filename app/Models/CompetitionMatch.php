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
 * ModuleName : Fixtures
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
        'home_team_id',
        'away_team_id',
        'kickoff',
        'venue',
        'home_score',
        'away_score',
        'status',
    ];
}
