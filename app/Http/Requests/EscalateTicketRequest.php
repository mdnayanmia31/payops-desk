<?php

namespace App\Http\Requests;

use App\Enums\EscalationTarget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EscalateTicketRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'target' => ['required', Rule::enum(EscalationTarget::class)],
            'reproduction_steps' => ['required', 'string', 'max:4000'],
        ];
    }
}
