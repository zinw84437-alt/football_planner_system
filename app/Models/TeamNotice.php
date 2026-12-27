<?php

/**
 * TeamNotice model for news_announcements table.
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
class TeamNotice extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'news_announcements';

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'body',
        'is_published',
        'target_audience',
        'team_id',
        'competition_team_id',
        'created_by',
    ];
}
