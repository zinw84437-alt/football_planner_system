<?php

/**
 * SchoolCompetition model for school_competitions table.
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
class SchoolCompetition extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'school_competitions';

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
        'name',
        'season',
        'format',
        'starts_on',
        'ends_on',
        'venue',
        'status',
        'notes',
        'rules_json',
        'created_by',
    ];
}
