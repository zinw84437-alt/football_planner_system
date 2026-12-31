<?php

/**
 * Validation rules for marking a notification as read.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : Notifications
 */
class MarkNotificationReadRequest extends FormRequest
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
            'category' => 'required|string|in:match_soon,match_schedule,training,notice,report',
            'target_type' => 'required|string|in:fixture,competition,session,announcement,report_admin,report_coach',
            'target_id' => 'required|integer|min:1',
        ];
    }
}
