<?php

namespace App\Queries;

use App\Enums\AiReviewStatus;
use App\Models\TicketMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class DraftQueue
{
    /** @var Builder<TicketMessage> */
    private readonly Builder $query;

    /** @param array<string, string|null> $filters */
    public function __construct(private readonly array $filters = [])
    {
        $this->query = TicketMessage::drafts();
        if (filled($filters['ai_failure_reason'] ?? null)) {
            $this->query->where('ai_failure_reason', $filters['ai_failure_reason']);
        }
        if (filled($filters['search'] ?? null)) {
            $this->query->whereHas('ticket', fn ($ticket) => $ticket->search($filters['search']));
        }
    }

    /** @return array<string, int> */
    public function counts(): array
    {
        $counts = (clone $this->query)->groupBy('ai_review_status')
            ->selectRaw('ai_review_status, count(*) as total')->toBase()->pluck('total', 'ai_review_status')->all();

        return $counts + array_fill_keys(array_column(AiReviewStatus::cases(), 'value'), 0);
    }

    /** @return LengthAwarePaginator<int, TicketMessage> */
    public function paginate(int $total): LengthAwarePaginator
    {
        return (clone $this->query)->with(['ticket.merchant:id,name', 'author:id,name'])
            ->when($this->filters['ai_review_status'] ?? null, fn ($query, $status) => $query->where('ai_review_status', $status))
            ->orderByRaw('case when ai_review_status = ? then 0 else 1 end', [AiReviewStatus::Pending->value])
            ->latest()->latest('id')
            ->paginate(8, total: $total)->appends($this->filters);
    }
}
