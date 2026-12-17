<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\EscalationTarget;
use Database\Factories\EscalationLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property EscalationTarget $target
 * @property DeliveryStatus $delivery_status
 * @property array<string, mixed> $payload_sent
 */
#[Fillable([
    'ticket_id',
    'target',
    'external_ref',
    'payload_sent',
    'delivery_status',
])]
class EscalationLog extends Model
{
    /** @use HasFactory<EscalationLogFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target' => EscalationTarget::class,
            'payload_sent' => 'array',
            'delivery_status' => DeliveryStatus::class,
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }
}
