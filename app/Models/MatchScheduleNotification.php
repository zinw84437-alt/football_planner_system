<?php

/**
 * MatchScheduleNotification model for new fixture alerts.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
class MatchScheduleNotification extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'match_schedule_notifications';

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
        'match_type',
        'match_id',
        'user_id',
        'is_read',
        'read_at',
    ];
}
