<?php

/**
 * Validation rules for updating a fixture or competition match score.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : Fixtures
 */
class UpdateMatchResultRequest extends FormRequest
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
            'home_score' => 'required|integer|min:0|max:99',
            'away_score' => 'required|integer|min:0|max:99',
            'decided_winner_id' => 'nullable|integer',
            'status' => 'required|string|in:scheduled,completed,cancelled',
        ];
    }
}
