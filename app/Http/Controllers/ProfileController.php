<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        $base = $user->tickets();

        $handled = Ticket::query()->where('assignee_id', $user->id);

        return view('profile.edit', [
            'user' => $user,
            'totalTickets' => (clone $base)->count(),
            'resolvedTickets' => (clone $base)->where('status', TicketStatus::Resolved)->count(),
            'avgRating' => round((float) (clone $base)->whereNotNull('rating')->avg('rating'), 1),
            'handledTickets' => $user->isAdmin() ? (clone $handled)->count() : 0,
            'handledResolved' => $user->isAdmin() ? (clone $handled)->where('status', TicketStatus::Resolved)->count() : 0,
        ]);
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back()->with('success', 'Profil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $request->user()->update([
            'password' => Hash::make($request->validated()['password']),
        ]);

        return back()->with('success', 'Password berhasil diubah.');
    }
}
