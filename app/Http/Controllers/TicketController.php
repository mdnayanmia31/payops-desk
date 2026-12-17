<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\TicketIndexRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketMessageResource;
use App\Http\Resources\TicketResource;
use App\Http\Resources\WebhookDetailResource;
use App\Models\Merchant;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\TicketOpeningService;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    public function index(TicketIndexRequest $request): Response
    {
        $filters = $request->safe()->except('page');
        $query = Ticket::with(['merchant:id,name,environment', 'assignee:id,name'])
            ->where(array_filter(Arr::only($filters, ['priority', 'channel', 'status'])))
            ->when($request->filled('search'), fn ($query) => $query->search($request->search));

        $views = [
            'all' => $query,
            'mine' => (clone $query)->where('assignee_id', $request->user()->id),
            'unassigned' => (clone $query)->whereNull('assignee_id'),
            'breached' => (clone $query)->overdue(),
        ];

        $counts = array_map(fn ($view) => $view->count(), $views);
        $tickets = $views[$filters['view'] ?? 'all']->latest('updated_at')->latest('id')
            ->paginate(10, total: $counts[$filters['view'] ?? 'all'])->appends($filters);

        return Inertia::render('tickets/index', [
            'filters' => $filters,
            'counts' => $counts,
            'tickets' => TicketResource::collection($tickets),
            'merchants' => Merchant::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(StoreTicketRequest $request, TicketOpeningService $service): RedirectResponse
    {
        $ticket = $service->fromMessage($request->validated());

        return to_route('tickets.show', $ticket)->with('notice', ['message' => "{$ticket->reference} opened."]);
    }

    public function show(Ticket $ticket): Response
    {
        $ticket->load(['merchant', 'assignee:id,name', 'webhookEvent.merchant:id,name,environment']);
        $messages = $ticket->messages()->with('author:id,name')->oldest()->oldest('id')->get();

        return Inertia::render('tickets/show', [
            'ticket' => TicketResource::make($ticket)->resolve(),
            'contact' => $ticket->merchant->only('contact_email', 'telegram_handle', 'plan_tier'),
            'messages' => TicketMessageResource::collection($messages)->resolve(),
            'engineers' => User::orderBy('name')->get(['id', 'name']),
            'webhook' => $ticket->webhookEvent ? WebhookDetailResource::make($ticket->webhookEvent)->resolve() : null,
            'linkableEvents' => WebhookEvent::failures()->where('merchant_id', $ticket->merchant_id)
                ->latest('received_at')->limit(30)->get(['event_uid', 'event_type', 'received_at', 'http_status']),
            'escalations' => $ticket->escalationLogs()->oldest()->get([
                'id', 'target', 'external_ref', 'delivery_status', 'payload_sent', 'created_at',
            ]),
            'relayConfigured' => filled(config('services.payops_desk.escalation_webhook_url')),
        ]);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $service->update($ticket, $request->validated());

        return back()->with('notice', ['message' => "{$ticket->reference} updated."]);
    }
}
