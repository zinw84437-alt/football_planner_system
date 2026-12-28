<?php

/**
 * Eloquent model for public fan announcements in news_announcements.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
class FanAnnouncement extends Model
{
    /**
     * Table associated with the model.
     */
    protected $table = 'news_announcements';

    /**
     * Mass-assignable attributes.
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

    /**
     * Attribute type casts.
     */
    protected $casts = [
        'is_published' => 'boolean',
    ];
}
