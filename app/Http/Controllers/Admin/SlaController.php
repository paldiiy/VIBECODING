<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSlaPolicyRequest;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Support\SlaStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SlaController extends Controller
{
    public function index(): View
    {
        $policies = collect(Priority::cases())->mapWithKeys(function (Priority $priority) {
            $policy = SlaPolicy::query()->firstOrCreate(
                ['priority' => $priority->value],
                [
                    'response_hours' => $priority->defaultHours()['response'],
                    'resolution_hours' => $priority->defaultHours()['resolution'],
                ],
            );

            return [$priority->value => $policy];
        });

        $activeTickets = Ticket::query()
            ->where('status', '!=', TicketStatus::Resolved)
            ->get(['status', 'created_at', 'reopened_at', 'resolution_due_at']);

        return view('admin.sla.index', [
            'priorities' => Priority::cases(),
            'policies' => $policies,
            'activeTotal' => $activeTickets->count(),
            'summary' => SlaStatus::summarize($activeTickets),
            'ticketCounts' => Ticket::query()
                ->selectRaw('priority, COUNT(*) as total')
                ->groupBy('priority')
                ->pluck('total', 'priority'),
        ]);
    }

    public function update(UpdateSlaPolicyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            foreach (Priority::cases() as $priority) {
                SlaPolicy::query()->updateOrCreate(
                    ['priority' => $priority->value],
                    [
                        'response_hours' => (int) $data['policies'][$priority->value]['response_hours'],
                        'resolution_hours' => (int) $data['policies'][$priority->value]['resolution_hours'],
                    ],
                );
            }
        });

        return back()->with('success', 'Kebijakan SLA diperbarui. Tiket baru akan memakai angka terbaru.');
    }
}
