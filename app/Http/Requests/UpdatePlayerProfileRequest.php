<?php

/**
 * Validation rules for updating a player's profile and availability.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : PlayerDashboard
 */
class UpdatePlayerProfileRequest extends FormRequest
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
            'full_name' => 'required|string|max:120',
            'phone' => 'nullable|string|max:30',
            'bio' => 'nullable|string|max:500',
            'availability' => 'required|string|in:available,injured,unavailable',
            'availability_note' => 'nullable|string|max:255',
        ];
    }
}
