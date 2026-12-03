<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ResolveTicket;
use App\Http\Controllers\Controller;
use App\Http\Requests\ResolveTicketRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ticket::class);

        $filter = in_array($request->query('status'), ['open', 'resolved', 'all'], true) ? $request->query('status') : 'open';
        $tickets = Ticket::query()
            ->when($filter !== 'all', fn ($q) => $q->where('status', $filter))
            ->latest('id')
            ->get();

        return view('admin.tickets.index', compact('tickets', 'filter'));
    }

    public function show(Ticket $ticket): View
    {
        Gate::authorize('view', $ticket);

        return view('admin.tickets.show', ['ticket' => $ticket->load('resolver', 'session')]);
    }

    public function resolve(ResolveTicketRequest $request, Ticket $ticket, ResolveTicket $action): RedirectResponse
    {
        $action->handle($ticket, $request->user(), $request->validated('resolution_note'));

        return redirect()->route('admin.tickets.show', $ticket)->with('status', 'Ticket resolved.');
    }

    public function reopen(Ticket $ticket, ResolveTicket $action): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $action->reopen($ticket);

        return redirect()->route('admin.tickets.show', $ticket)->with('status', 'Ticket reopened.');
    }
}
