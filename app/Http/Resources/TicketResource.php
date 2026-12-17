<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
class TicketResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'merchant' => $this->merchant->only(['id', 'name', 'environment']),
            'assignee' => $this->assignee?->only(['id', 'name']),
            'channel' => $this->channel,
            'subject' => $this->subject,
            'status' => $this->status,
            'priority' => $this->priority,
            'category' => $this->category,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'escalated_issue_ref' => $this->escalated_issue_ref,
            'first_response_at' => $this->first_response_at,
            'first_response_due_at' => $this->firstResponseDueAt(),
            'sla_breached' => $this->isOverdue(),
            'resolved_at' => $this->resolved_at,
        ];
    }
}
