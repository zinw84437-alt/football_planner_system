<?php

/**
 * Validation rules for creating an individual fixture or competition match.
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
class StoreFixtureRequest extends FormRequest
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
            'match_type' => 'nullable|string|in:fixture,competition_match',
            'competition_id' => 'required_if:match_type,competition_match|nullable|integer',
            'home_team_id' => 'required_if:match_type,competition_match|nullable|integer',
            'away_team_id' => 'required_if:match_type,competition_match|nullable|integer',
            'group_name' => 'nullable|string|max:80',
            'home_team' => 'required_unless:match_type,competition_match|nullable|string|max:120',
            'away_team' => 'required_unless:match_type,competition_match|nullable|string|max:120',
            'competition' => 'nullable|string|max:120',
            'scope' => 'nullable|string|in:varsity,internal',
            'kickoff' => 'required|date',
            'venue' => 'nullable|string|max:190',
        ];
    }
}
