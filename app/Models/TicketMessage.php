<?php

namespace App\Models;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use App\Enums\MessageAuthor;
use App\Enums\MessageVisibility;
use Database\Factories\TicketMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MessageAuthor $author_type
 * @property MessageVisibility $visibility
 * @property AiReviewStatus|null $ai_review_status
 * @property AiFailureReason|null $ai_failure_reason
 */
#[Fillable([
    'ticket_id',
    'author_type',
    'author_id',
    'visibility',
    'body',
    'ai_review_status',
    'ai_failure_reason',
    'edited_body',
])]
class TicketMessage extends Model
{
    /** @use HasFactory<TicketMessageFactory> */
    use HasFactory;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'author_type' => MessageAuthor::class,
            'visibility' => MessageVisibility::class,
            'ai_review_status' => AiReviewStatus::class,
            'ai_failure_reason' => AiFailureReason::class,
        ];
    }

    /** @return BelongsTo<Ticket, $this> */
    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param Builder<TicketMessage> $query */
    #[Scope]
    protected function drafts(Builder $query): void
    {
        $query->where('author_type', MessageAuthor::AiDraft);
    }
}
