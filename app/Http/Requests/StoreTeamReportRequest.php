<?php

/**
 * Validation rules for submitting a private coach-to-admin report.
 *
 * @category Request
 * @package  FootballPlannerSystem
 * @author   Football Planner Team
 */

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SystemName : Football Planner System
 * ModuleName : Reports
 */
class StoreTeamReportRequest extends FormRequest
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
            'title' => 'required|string|max:150',
            'category' => 'required|string|in:equipment,medical,logistics,tactical,other',
            'quantity' => 'nullable|string|max:60',
            'priority' => 'required|string|in:low,medium,high',
            'team_name' => 'nullable|string|max:120',
            'notes' => 'nullable|string|max:2000',
        ];
    }
}
