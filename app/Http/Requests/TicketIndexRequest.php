<?php

namespace App\Http\Requests;

use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketIndexRequest extends FormRequest
{
    protected $redirectRoute = 'tickets.index';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'view' => ['nullable', Rule::in(['mine', 'unassigned', 'breached'])],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'channel' => ['nullable', Rule::enum(TicketChannel::class)],
            'search' => ['nullable', 'string', 'max:150'],
            'page' => ['nullable', 'integer', 'between:1,1000000'],
        ];
    }
}
