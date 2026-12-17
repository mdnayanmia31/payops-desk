<?php

namespace App\Http\Resources;

use App\Models\TicketMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketMessage */
class TicketMessageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'author' => $this->author?->only(['id', 'name']),
            'author_type' => $this->author_type,
            'visibility' => $this->visibility,
            'body' => $this->body,
            'ai_review_status' => $this->ai_review_status,
            'ai_failure_reason' => $this->ai_failure_reason,
            'edited_body' => $this->edited_body,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
