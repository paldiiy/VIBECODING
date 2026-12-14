<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\StoreTicketCommentRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use App\Support\SlaStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'q', 'status', 'priority', 'category_id', 'sla', 'assignee', 'sort',
        ]);

        return view('admin.tickets.index', [
            'tickets' => $this->tickets->filtered($request->user(), $filters),
            'filters' => $filters,
            'categories' => Category::query()->orderBy('name')->get(),
            'priorities' => Priority::cases(),
            'admins' => User::query()->where('role', 'admin')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'category', 'location', 'assignee', 'reporter', 'attachments',
            'comments.user', 'histories.user',
        ]);

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'sla' => $ticket->slaIndicator(),
            'responseBreached' => SlaStatus::responseBreached($ticket),
            'admins' => User::query()
                ->where('role', 'admin')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function comment(StoreTicketCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->comment($ticket, $request->user(), $request->validated('body'));

        return back()->with('success', 'Komentar terkirim.');
    }
}
