<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Notification;

class TicketActivityNotification extends Notification
{
    public function __construct(
        public Ticket $ticket,
        public string $message,
        public string $kind = 'status',
        public ?User $actor = null,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $isAdmin = method_exists($notifiable, 'isAdmin') && $notifiable->isAdmin();

        return [
            'ticket_id' => $this->ticket->id,
            'code' => $this->ticket->code,
            'title' => $this->ticket->title,
            'message' => $this->message,
            'kind' => $this->kind,
            'actor' => $this->actor?->name,
            'url' => $isAdmin
                ? route('admin.tickets.show', $this->ticket->id)
                : route('tickets.show', $this->ticket->id),
            'status' => $this->ticket->status->value,
        ];
    }
}
