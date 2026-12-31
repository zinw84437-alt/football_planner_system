<?php

/**
 * TrainingNotification model for training session alerts.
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
class TrainingNotification extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'training_notifications';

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
        'session_id',
        'user_id',
        'is_read',
        'read_at',
    ];
}
