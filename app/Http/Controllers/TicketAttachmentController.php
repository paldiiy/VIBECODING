<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketAttachmentController extends Controller
{
    public function show(Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        $this->authorize('downloadAttachment', $ticket);

        abort_unless($attachment->ticket_id === $ticket->id, 404);
        abort_unless(Storage::disk('local')->exists($attachment->file_path), 404, 'Lampiran tidak ditemukan.');

        return Storage::disk('local')->download($attachment->file_path, $attachment->original_name);
    }
}
