<?php

namespace App\Http\Controllers;

use App\Http\Requests\WebhookIndexRequest;
use App\Http\Resources\WebhookDetailResource;
use App\Http\Resources\WebhookResource;
use App\Models\WebhookEvent;
use App\Services\WebhookReplayService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class WebhookController extends Controller
{
    public function index(WebhookIndexRequest $request): Response
    {
        $filters = $request->safe()->except(['event', 'page']);
        $events = WebhookEvent::with('merchant:id,name,environment')
            ->when($request->filled('source'), fn ($query) => $query->where('source', $request->source))
            ->when($request->filled('period'), fn ($query) => $query->inWindow($request->period))
            ->when($request->filled('search'), function (Builder $query) use ($request) {
                $term = '%'.$request->search.'%';
                $query->where(fn (Builder $query) => $query
                    ->whereLike('event_uid', $term)
                    ->orWhereLike('event_type', $term)
                    ->orWhereHas('merchant', fn ($merchant) => $merchant->whereLike('name', $term)));
            });

        match ($request->status) {
            'failed' => $events->failures(),
            'invalid' => $events->where('signature_valid', false),
            '2xx', '4xx', '5xx' => $events->whereBetween('http_status', [(int) $request->status * 100, (int) $request->status * 100 + 99]),
            default => null,
        };

        $selected = $request->filled('event')
            ? WebhookEvent::with(['merchant:id,name,environment', 'tickets:id,webhook_event_id,reference'])
                ->where('event_uid', $request->event)->first()
            : null;

        return Inertia::render('webhooks/index', [
            'events' => WebhookResource::collection($events->latest('received_at')->latest('id')->paginate(12)->appends($filters)),
            'filters' => $filters,
            'selected' => $selected ? WebhookDetailResource::make($selected)->resolve() : null,
        ]);
    }

    public function replay(WebhookEvent $webhookEvent, WebhookReplayService $service): RedirectResponse
    {
        $event = $service->replay($webhookEvent);

        return back()->with('notice', [
            'level' => $event->signature_valid ? 'success' : 'warning',
            'message' => "Simulated replay #{$event->attempt_count} returned HTTP {$event->http_status}. No payment was executed.",
        ]);
    }
}
