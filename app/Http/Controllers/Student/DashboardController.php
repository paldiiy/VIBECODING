<?php

namespace App\Http\Controllers\Student;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\SlaPolicy;
use App\Support\SlaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $base = $user->tickets();

        $statusCounts = (clone $base)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $unresolved = (clone $base)
            ->where('status', '!=', TicketStatus::Resolved)
            ->get(['status', 'created_at', 'reopened_at', 'resolution_due_at']);

        return view('student.dashboard', [
            'openCount' => (int) ($statusCounts[TicketStatus::Open->value] ?? 0),
            'progressCount' => (int) ($statusCounts[TicketStatus::InProgress->value] ?? 0),
            'resolvedCount' => (int) ($statusCounts[TicketStatus::Resolved->value] ?? 0),
            'totalCount' => (int) $statusCounts->sum(),
            'overdueCount' => (clone $base)->overdue()->count(),
            'slaSummary' => SlaStatus::summarize($unresolved),
            'slaTotal' => $unresolved->count(),
            'avgRating' => round((float) (clone $base)->whereNotNull('rating')->avg('rating'), 1),
            'ratedCount' => (clone $base)->whereNotNull('rating')->count(),
            'tickets' => $user->tickets()
                ->with(['category', 'location', 'assignee'])
                ->latest()
                ->take(5)
                ->get(),
            'notifications' => $user->notifications()->latest()->take(5)->get(),
            'policies' => SlaPolicy::query()->get()->keyBy(fn (SlaPolicy $policy) => $policy->priority->value),
        ]);
    }
}
