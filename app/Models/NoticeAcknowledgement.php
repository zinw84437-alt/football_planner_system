<?php

/**
 * NoticeAcknowledgement model for notice_acknowledgements table.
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
class NoticeAcknowledgement extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'notice_acknowledgements';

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
        'notice_type',
        'notice_id',
        'user_id',
        'acknowledged_at',
    ];
}
