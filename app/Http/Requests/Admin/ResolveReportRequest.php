<?php

namespace App\Http\Requests\Admin;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(Report::ACTIONS)],
            'duration_hours' => ['nullable', 'required_if:action,mute', 'integer', 'min:1', 'max:720'],
            'duration_days' => ['nullable', 'required_if:action,temp_ban', 'integer', 'min:1', 'max:3650'],
            'report_ban_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'punishment_reason' => [
                'nullable',
                'required_if:action,warning,mute,temp_ban,perm_ban',
                'string',
                'max:500',
            ],
            'resolution_note' => ['nullable', 'string', 'max:2000'],
            'reporter_message' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
