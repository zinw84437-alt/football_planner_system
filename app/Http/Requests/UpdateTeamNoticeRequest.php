<?php

/**
 * Validation rules for updating an existing team notice.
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
class UpdateTeamNoticeRequest extends FormRequest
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
            'title' => 'required|string|max:180',
            'body' => 'required|string|max:5000',
            'target_audience' => 'nullable|string|in:all,player,team,coach,fan',
        ];
    }
}
