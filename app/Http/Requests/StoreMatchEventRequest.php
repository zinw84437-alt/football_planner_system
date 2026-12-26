<?php

/**
 * Validation rules for recording a match goal, card, or injury event.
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
class StoreMatchEventRequest extends FormRequest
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
            'event_type' => 'required|string|in:goal,card,injury',
            'player_id' => 'nullable|integer',
            'player_name' => 'required|string|max:120',
            'team_name' => 'nullable|string|max:120',
            'minute' => 'required|integer|min:1|max:130',
            'card_type' => 'required_if:event_type,card|nullable|string|in:yellow,red',
            'note' => 'nullable|string|max:255',
        ];
    }
}
