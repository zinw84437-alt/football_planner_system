<?php

/**
 * Validation rules for batch-randomized fixture scheduling.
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
class BatchScheduleFixturesRequest extends FormRequest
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
            'competition_id' => 'nullable|integer',
            'competition' => 'nullable|string|max:120',
            'scope' => 'nullable|string|in:varsity,internal',
            'teams' => 'required_without:competition_id|nullable|array|min:2',
            'teams.*' => 'string|max:120',
            'start_date' => 'required|date',
            'interval_days' => 'nullable|integer|min:1|max:30',
            'venue' => 'nullable|string|max:190',
        ];
    }
}
