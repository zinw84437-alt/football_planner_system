<?php

/**
 * TeamRequirement model for private coach-to-admin reports.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
class TeamRequirement extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'team_requirements';

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'team_id',
        'competition_team_id',
        'team_name',
        'title',
        'category',
        'quantity',
        'priority',
        'status',
        'admin_seen',
        'coach_unread',
        'reviewed_by',
        'reviewed_at',
        'replied_at',
        'admin_note',
        'admin_reply',
        'notes',
        'requested_by',
    ];
}
