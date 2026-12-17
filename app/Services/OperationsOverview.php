<?php

namespace App\Services;

use App\Enums\AiFailureReason;
use App\Enums\AiReviewStatus;
use App\Enums\TicketStatus;
use App\Enums\WebhookSource;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\WebhookEvent;
use App\Queries\DraftQueue;
use Illuminate\Database\Eloquent\Builder;

class OperationsOverview
{
    /** @return array<string, mixed> */
    public function metrics(): array
    {
        return [
            'asOf' => now()->toISOString(),
            'openTickets' => Ticket::where('status', TicketStatus::Open)->count(),
            'overdueTickets' => Ticket::overdue()->count(),
            'oldestOverdue' => Ticket::overdue()->with('merchant:id,name')->oldest()->limit(5)
                ->get(['id', 'reference', 'subject', 'priority', 'merchant_id', 'created_at']),
            'webhooks' => [
                '24h' => $this->webhooks('24h'),
                '7d' => $this->webhooks('7d'),
            ],
            'reviews' => $this->reviews(),
        ];
    }

    /** @return array<string, mixed> */
    private function webhooks(string $period): array
    {
        $totals = $this->byRail(WebhookEvent::inWindow($period));
        $failures = $this->byRail(WebhookEvent::inWindow($period)->failures());
        $rails = [];
        foreach (WebhookSource::cases() as $rail) {
            $rails[] = [
                'source' => $rail,
                ...$this->failureRate($totals[$rail->value] ?? 0, $failures[$rail->value] ?? 0),
            ];
        }

        return [
            ...$this->failureRate(array_sum($totals), array_sum($failures)),
            'rails' => $rails,
        ];
    }

    /**
     * @param  Builder<WebhookEvent>  $query
     * @return array<string, int>
     */
    private function byRail(Builder $query): array
    {
        return $query->groupBy('source')->selectRaw('source, count(*) as total')
            ->toBase()->pluck('total', 'source')->all();
    }

    /** @return array{total: int, failed: int, rate: float|null} */
    private function failureRate(int $total, int $failed): array
    {
        return ['total' => $total, 'failed' => $failed, 'rate' => $total ? round(100 * $failed / $total, 1) : null];
    }

    /** @return array<string, mixed> */
    private function reviews(): array
    {
        $counts = (new DraftQueue)->counts();
        $reviewed = $counts['approved'] + $counts['edited'] + $counts['rejected'];
        $reasons = TicketMessage::drafts()->whereIn('ai_review_status', [AiReviewStatus::Edited, AiReviewStatus::Rejected])
            ->where('ai_failure_reason', '!=', AiFailureReason::None)
            ->selectRaw('ai_failure_reason as reason, count(*) as total')
            ->groupBy('ai_failure_reason')->orderByDesc('total')->orderBy('ai_failure_reason')
            ->toBase()->get();

        return [
            'counts' => $counts,
            'reviewed' => $reviewed,
            'approval_rate' => $reviewed ? round(100 * $counts['approved'] / $reviewed, 1) : null,
            'reasons' => $reasons,
        ];
    }
}
