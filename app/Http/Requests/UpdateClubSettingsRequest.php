<?php

/**
 * Form request for updating club settings and team profile.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : ClubSettings
 */
class UpdateClubSettingsRequest extends FormRequest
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
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'team_name' => ['required', 'string', 'max:120'],
            'coach_name' => ['nullable', 'string', 'max:120'],
            'home_venue' => ['nullable', 'string', 'max:190'],
            'competition' => ['nullable', 'string', 'max:120'],
            'season' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
