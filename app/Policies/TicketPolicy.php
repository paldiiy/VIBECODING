<?php

namespace App\Policies;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $ticket->user_id === $user->id;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $ticket->user_id === $user->id;
    }

    /*
     * Catatan: untuk aksi transisi, policy sengaja hanya memeriksa role.
     * Invarian status/penangani dan bentrok versi diperiksa di TicketService
     * (klausa WHERE) agar permintaan dengan versi lama menghasilkan 409,
     * bukan 403.
     */

    public function claim(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function release(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function transfer(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function resolve(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function changePriority(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function reopen(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id;
    }

    public function rate(User $user, Ticket $ticket): bool
    {
        return $ticket->user_id === $user->id
            && $ticket->status === TicketStatus::Resolved;
    }

    public function downloadAttachment(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin() || $ticket->user_id === $user->id;
    }
}
