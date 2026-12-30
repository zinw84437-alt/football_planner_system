<?php

/**
 * Validation rules for creating a coach-to-player team notice.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : TrainingNotices
 */
class StoreTeamNoticeRequest extends FormRequest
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
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:180',
            'body' => 'required|string|max:5000',
            'target_audience' => 'nullable|string|in:all,player,team,coach,fan',
            'scope' => 'nullable|string|in:varsity,internal',
            'competition_team_id' => 'nullable|integer',
        ];
    }
}
