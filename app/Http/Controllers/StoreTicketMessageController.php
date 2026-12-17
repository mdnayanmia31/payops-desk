<?php

namespace App\Http\Controllers;

use App\Enums\MessageVisibility;
use App\Http\Requests\StoreTicketMessageRequest;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;

class StoreTicketMessageController extends Controller
{
    public function __invoke(StoreTicketMessageRequest $request, Ticket $ticket, TicketService $service): RedirectResponse
    {
        $visibility = MessageVisibility::from($request->validated('visibility'));
        $service->reply($ticket, $request->user(), $visibility, $request->validated('body'));

        return back()->with('notice', [
            'message' => $visibility === MessageVisibility::Public ? 'Public reply posted.' : 'Internal note added.',
        ]);
    }
}
