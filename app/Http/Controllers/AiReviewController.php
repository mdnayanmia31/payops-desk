<?php

namespace App\Http\Controllers;

use App\Enums\AiReviewStatus;
use App\Http\Requests\AiReviewIndexRequest;
use App\Http\Requests\ReviewDraftRequest;
use App\Http\Requests\StoreDraftRequest;
use App\Http\Resources\AiReviewResource;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Queries\DraftQueue;
use App\Services\AiReviewService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AiReviewController extends Controller
{
    public function index(AiReviewIndexRequest $request): Response
    {
        $filters = $request->safe()->except('page');
        $queue = new DraftQueue($filters);
        $counts = $queue->counts();
        $counts['all'] = array_sum($counts);
        $drafts = $queue->paginate($counts[$filters['ai_review_status'] ?? 'all']);

        return Inertia::render('ai-reviews/index', [
            'drafts' => AiReviewResource::collection($drafts),
            'filters' => $filters,
            'counts' => $counts,
        ]);
    }

    public function store(StoreDraftRequest $request, Ticket $ticket, AiReviewService $service): RedirectResponse
    {
        $service->queue($ticket, $request->validated('body'));

        return back()->with('notice', ['message' => 'Draft added to the review queue.']);
    }

    public function update(ReviewDraftRequest $request, TicketMessage $message, AiReviewService $service): RedirectResponse
    {
        $service->review($message, $request->user(), $request->validated());

        return back()->with('notice', [
            'message' => $request->validated('ai_review_status') === AiReviewStatus::Rejected->value
                ? 'Draft rejected. No reply was posted.'
                : 'Review saved and public reply posted.',
        ]);
    }
}
