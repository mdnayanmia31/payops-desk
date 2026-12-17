<?php

namespace App\Models;

use App\Enums\WebhookSource;
use Carbon\CarbonImmutable;
use Database\Factories\WebhookEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property WebhookSource $source
 * @property array<string, mixed> $request_payload
 * @property array<string, string> $request_headers
 * @property array<array-key, mixed> $response_body
 * @property CarbonImmutable $received_at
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

    private const FAILURE_TERMS = ['failed', 'timeout', 'reversed', 'rejected', 'dispute'];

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

    public function isFailure(): bool
    {
        return $this->http_status >= 400 || Str::contains($this->event_type, self::FAILURE_TERMS, ignoreCase: true);
    }

    /** @param Builder<WebhookEvent> $query */
    #[Scope]
    protected function failures(Builder $query): void
    {
        $query->where(function (Builder $query) {
            $query->where('http_status', '>=', 400);
            foreach (self::FAILURE_TERMS as $term) {
                $query->orWhereLike('event_type', "%{$term}%");
            }
        });
    }

    /** @param Builder<WebhookEvent> $query */
    #[Scope]
    protected function inWindow(Builder $query, string $window): void
    {
        $query->whereBetween('received_at', [
            $window === '24h' ? now()->subDay() : now()->subDays(7),
            now(),
        ]);
    }
}
