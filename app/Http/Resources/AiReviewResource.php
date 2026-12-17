<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class AiReviewResource extends TicketMessageResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'ticket' => [
                ...$this->ticket->only(['id', 'reference', 'subject', 'channel', 'status', 'priority']),
                'merchant' => $this->ticket->merchant->name,
            ],
        ];
    }
}
