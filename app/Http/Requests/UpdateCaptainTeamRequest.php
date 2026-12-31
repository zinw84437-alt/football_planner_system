<?php

/**
 * Validation rules for Captain updates to the team profile.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
class UpdateCaptainTeamRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'team_name' => 'required|string|max:120',
            'coach_name' => 'nullable|string|max:120',
            'home_venue' => 'nullable|string|max:160',
            'description' => 'nullable|string|max:1000',
        ];
    }
}
