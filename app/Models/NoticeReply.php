<?php

/**
 * NoticeReply model for notice_replies table.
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
class NoticeReply extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'notice_replies';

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
        'reply_text',
    ];
}
