<?php

/**
 * TrainingSession model for training_sessions table.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
class TrainingSession extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'training_sessions';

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
        'competition_team_id',
        'coach_name',
        'title',
        'starts_at',
        'location',
        'notes',
        'status',
        'created_by',
    ];
}
