<?php

/**
 * Validation rules for updating a training session.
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
class UpdateTrainingSessionRequest extends FormRequest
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
            'title' => 'sometimes|required|string|max:150',
            'coach_name' => 'nullable|string|max:120',
            'starts_at' => 'sometimes|required|date',
            'location' => 'nullable|string|max:190',
            'notes' => 'nullable|string|max:2000',
            'status' => 'nullable|string|in:scheduled,completed,cancelled',
        ];
    }
}
