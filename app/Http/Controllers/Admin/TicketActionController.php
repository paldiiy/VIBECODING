<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ticket\ChangePriorityRequest;
use App\Http\Requests\Ticket\ClaimTicketRequest;
use App\Http\Requests\Ticket\ReleaseTicketRequest;
use App\Http\Requests\Ticket\ResolveTicketRequest;
use App\Http\Requests\Ticket\TransferTicketRequest;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\RedirectResponse;

class TicketActionController extends Controller
{
    public function __construct(private readonly TicketService $tickets) {}

    public function claim(ClaimTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $updated = $this->tickets->claim($ticket, $request->user(), (int) $request->validated('version'));

        return redirect()
            ->route('admin.tickets.show', $updated)
            ->with('success', "Tiket {$updated->code} berhasil diambil.");
    }

    public function release(ReleaseTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $updated = $this->tickets->release(
            $ticket,
            $request->user(),
            (int) $data['version'],
            $data['reason'],
        );

        return redirect()
            ->route('admin.tickets.show', $updated)
            ->with('success', 'Tiket dilepas dan kembali ke antrean.');
    }

    public function transfer(TransferTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $target = User::query()->findOrFail($data['assignee_id']);

        $updated = $this->tickets->transfer(
            $ticket,
            $request->user(),
            (int) $data['version'],
            $target,
            $data['reason'],
        );

        return redirect()
            ->route('admin.tickets.show', $updated)
            ->with('success', "Tiket dialihkan kepada {$target->name}.");
    }

    public function resolve(ResolveTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $updated = $this->tickets->resolve(
            $ticket,
            $request->user(),
            (int) $data['version'],
            ResolutionType::from($data['resolution_type']),
            $data['note'],
        );

        return redirect()
            ->route('admin.tickets.show', $updated)
            ->with('success', "Tiket {$updated->code} ditandai selesai.");
    }

    public function priority(ChangePriorityRequest $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validated();

        $updated = $this->tickets->changePriority(
            $ticket,
            $request->user(),
            (int) $data['version'],
            Priority::from($data['priority']),
        );

        return redirect()
            ->route('admin.tickets.show', $updated)
            ->with('success', 'Prioritas diperbarui dan target SLA dihitung ulang.');
    }
}
