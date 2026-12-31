<?php

/**
 * ClubSetting model for club_settings table.
 *
 * @category Model
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class ClubSetting extends Model
{
    /**
     * Table associated with the model.
     *
     * @var string
     */
    protected $table = 'club_settings';

    /**
     * Disable automatic timestamps.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Disable auto-incrementing for singleton row id = 1.
     *
     * @var bool
     */
    public $incrementing = false;

    /**
     * Mass-assignable attributes.
     *
     * @var list<string>
     */
    protected $fillable = [
        'id',
        'club_name',
        'competition',
        'home_ground',
        'season',
    ];
}
