<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketChannel;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable|null $first_response_at
 * @property CarbonImmutable|null $resolved_at
 * @property TicketChannel $channel
 * @property TicketStatus $status
 * @property TicketPriority $priority
 * @property TicketCategory $category
 */
#[Fillable([
    'reference',
    'merchant_id',
    'webhook_event_id',
    'assignee_id',
    'channel',
    'subject',
    'status',
    'priority',
    'category',
    'first_response_at',
    'resolved_at',
    'escalated_issue_ref',
])]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    public const FIRST_RESPONSE_MINUTES = 60;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'channel' => TicketChannel::class,
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'category' => TicketCategory::class,
            'first_response_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<WebhookEvent, $this> */
    public function webhookEvent(): BelongsTo
    {
        return $this->belongsTo(WebhookEvent::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<TicketMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class);
    }

    /** @return HasMany<EscalationLog, $this> */
    public function escalationLogs(): HasMany
    {
        return $this->hasMany(EscalationLog::class);
    }

    public function firstResponseDueAt(): CarbonImmutable
    {
        return $this->created_at->addMinutes(self::FIRST_RESPONSE_MINUTES);
    }

    public function isOverdue(): bool
    {
        return $this->status !== TicketStatus::Resolved && $this->first_response_at === null
            && $this->firstResponseDueAt()->lessThanOrEqualTo(now());
    }

    /** @param Builder<Ticket> $query */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->where('status', '!=', TicketStatus::Resolved)
            ->whereNull('first_response_at')
            ->where('created_at', '<=', now()->subMinutes(self::FIRST_RESPONSE_MINUTES));
    }

    /** @param Builder<Ticket> $query */
    #[Scope]
    protected function search(Builder $query, string $search): void
    {
        $term = '%'.$search.'%';
        $query->where(fn (Builder $query) => $query
            ->whereLike('reference', $term)
            ->orWhereLike('subject', $term)
            ->orWhereHas('merchant', fn ($merchant) => $merchant->whereLike('name', $term)));
    }
}
