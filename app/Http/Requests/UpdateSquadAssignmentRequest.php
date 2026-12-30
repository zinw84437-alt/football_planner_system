<?php

/**
 * Form request for updating a competition squad player assignment.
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
class UpdateSquadAssignmentRequest extends FormRequest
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
            'competition_team_id' => ['required', 'integer'],
            'player_name' => ['nullable', 'string', 'max:120'],
            'shirt_number' => ['nullable', 'integer', 'min:1', 'max:99'],
            'position' => ['nullable', 'string', 'max:50'],
            'lineup_role' => ['nullable', 'in:starter,bench,reserve'],
        ];
    }
}
