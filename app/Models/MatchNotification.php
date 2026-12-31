<?php

/**
 * MatchNotification model for 24-hour starting soon dismissals.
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
class MatchNotification extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'match_notifications';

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
        'dismissed_kickoff',
        'dismissed_at',
    ];
}
