<?php

namespace App\Models;

use App\Enums\WebhookSource;
use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property WebhookSource $source
 */
#[Fillable([
    'event_uid',
    'merchant_id',
    'source',
    'event_type',
    'endpoint_url',
    'http_status',
    'signature_valid',
    'latency_ms',
    'attempt_count',
    'request_headers',
    'request_payload',
    'response_body',
    'received_at',
])]
class WebhookEvent extends Model
{
    /** @use HasFactory<WebhookEventFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'source' => WebhookSource::class,
            'signature_valid' => 'boolean',
            'received_at' => 'immutable_datetime',
            'request_headers' => 'array',
            'request_payload' => 'array',
            'response_body' => 'array',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
