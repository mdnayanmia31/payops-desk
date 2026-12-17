<?php

namespace App\Http\Requests;

use App\Enums\RuleField;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TriageRuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'match_field' => ['required', Rule::enum(RuleField::class)],
            'match_pattern' => ['required', 'string', 'max:150'],
            'assign_priority' => ['required', Rule::enum(TicketPriority::class)],
            'assign_category' => ['required', Rule::enum(TicketCategory::class)],
            'auto_escalate' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
