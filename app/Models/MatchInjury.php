<?php

/**
 * MatchInjury model for match_injuries table.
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
class MatchInjury extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'match_injuries';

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
        'note',
        'created_by',
    ];
}
