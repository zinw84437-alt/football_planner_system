<?php

/**
 * AnnouncementNotification model for team notice alerts.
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
class AnnouncementNotification extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'announcement_notifications';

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
        'announcement_id',
        'user_id',
        'is_read',
        'read_at',
    ];
}
