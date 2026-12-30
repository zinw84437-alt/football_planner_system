<?php

/**
 * Player model for players table.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition / Squad
 */
class Player extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'players';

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
        'team_id',
        'full_name',
        'shirt_number',
        'position',
        'availability',
        'availability_note',
        'lineup_role',
        'is_captain',
        'appearances',
        'goals',
    ];
}
