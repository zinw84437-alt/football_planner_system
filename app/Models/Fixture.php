<?php

/**
 * Fixture model for fixtures table.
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
class Fixture extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'fixtures';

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
        'home_team',
        'away_team',
        'kickoff',
        'competition',
        'scope',
        'venue',
        'home_score',
        'away_score',
        'status',
    ];
}
