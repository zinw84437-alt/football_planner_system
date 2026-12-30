<?php

/**
 * Form request for creating or updating a competition participating team.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : Competition
 */
class StoreCompetitionTeamRequest extends FormRequest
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
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'team_name' => ['required', 'string', 'max:120'],
            'group_name' => ['nullable', 'string', 'max:80'],
            'coach_id' => ['nullable', 'integer'],
        ];
    }
}
