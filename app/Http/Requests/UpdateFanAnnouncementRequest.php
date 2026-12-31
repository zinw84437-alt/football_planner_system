<?php

/**
 * Validation rules for updating a fan announcement.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : FanPortal
 */
class UpdateFanAnnouncementRequest extends FormRequest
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
            'title' => 'sometimes|required|string|max:180',
            'body' => 'sometimes|required|string|max:5000',
            'is_published' => 'sometimes|boolean',
        ];
    }
}
