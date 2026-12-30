<?php

/**
 * Validation rules for storing a squad player.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : Squad
 */
class StoreSquadPlayerRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $isInternalCoach = $user
            && $user->role === 'coach'
            && !empty($user->coach_competition_team_id)
            && empty($user->coach_team_id);

        return !$isInternalCoach;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => 'required|string|max:120',
            'shirt_number' => 'required|integer|min:1|max:99',
            'position' => 'required|string|in:GK,DF,MF,FW',
            'lineup_role' => 'required|string|in:starter,bench,reserve',
            'availability' => 'nullable|string|in:available,injured,unavailable',
            'availability_note' => 'nullable|string|max:255',
            'appearances' => 'nullable|integer|min:0|max:999',
            'goals' => 'nullable|integer|min:0|max:999',
            'is_captain' => 'nullable|boolean',
        ];
    }
}
