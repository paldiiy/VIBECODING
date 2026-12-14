<?php

namespace App\Http\Controllers\Student;

use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\Ticket\RateTicketRequest;
use App\Http\Requests\Ticket\ReopenTicketRequest;
use App\Http\Requests\Ticket\StoreTicketCommentRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function index(Request $request): View
    {
        return view('student.tickets.index', [
            'tickets' => $this->tickets->filtered($request->user(), $request->only(['q', 'status', 'sort'])),
            'filters' => $request->only(['q', 'status', 'sort']),
        ]);
    }

    public function create(): View
    {
        return view('student.tickets.create', [
            'categories' => Category::query()->where('is_active', true)->orderBy('group')->orderBy('name')->get(),
            'locations' => Location::query()->where('is_active', true)->orderBy('building')->orderBy('room')->get(),
            'priorities' => Priority::cases(),
        ]);
    }

    public function store(StoreTicketRequest $request): RedirectResponse
    {
        $ticket = $this->tickets->create($request->user(), $request->validated());

        foreach ($request->file('photos', []) as $photo) {
            $path = $photo->store("tickets/{$ticket->id}", 'local');

            $this->tickets->attach(
                $ticket,
                $path,
                $photo->getClientOriginalName(),
                (int) $photo->getSize(),
                $photo->getMimeType(),
            );
        }

        return redirect()
            ->route('tickets.show', $ticket)
            ->with('success', "Tiket {$ticket->code} berhasil dibuat. Pantau statusnya di halaman ini.");
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);

        $ticket->load([
            'category', 'location', 'assignee', 'reporter', 'attachments',
            'comments.user', 'histories.user',
        ]);

        return view('student.tickets.show', [
            'ticket' => $ticket,
            'sla' => $ticket->slaIndicator(),
            'canRate' => $request->user()->can('rate', $ticket),
            'canReopen' => $ticket->canBeReopenedBy($request->user()),
        ]);
    }

    public function comment(StoreTicketCommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->tickets->comment($ticket, $request->user(), $request->validated('body'));

        return back()->with('success', 'Komentar terkirim.');
    }

    public function reopen(ReopenTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $this->tickets->reopen($ticket, $request->user(), (int) $data['version'], $data['reason']);

        return back()->with('success', 'Tiket berhasil dibuka ulang.');
    }

    public function rate(RateTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $this->tickets->rate(
            $ticket,
            $request->user(),
            (int) $data['version'],
            (int) $data['rating'],
            $data['review'] ?? null,
        );

        return back()->with('success', 'Terima kasih, rating Anda tersimpan.');
    }
}
