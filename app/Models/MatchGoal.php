<?php

/**
 * MatchGoal model for match_goals table.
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
class MatchGoal extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'match_goals';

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
        'player_id',
        'fixture_id',
        'competition_match_id',
        'player_name',
        'team_name',
        'minute',
        'created_by',
    ];
}
