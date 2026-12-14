<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Support\SlaStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $statusCounts = Ticket::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $unresolved = Ticket::query()
            ->where('status', '!=', TicketStatus::Resolved)
            ->get(['status', 'created_at', 'reopened_at', 'resolution_due_at']);

        $byCategory = Category::query()
            ->withCount('tickets')
            ->orderByDesc('tickets_count')
            ->take(6)
            ->get();

        $atRisk = Ticket::query()
            ->with(['category', 'location', 'assignee', 'reporter'])
            ->where('status', '!=', TicketStatus::Resolved)
            ->whereNotNull('resolution_due_at')
            ->orderBy('resolution_due_at')
            ->take(6)
            ->get();

        $trendStart = now()->subDays(6)->startOfDay();
        $trendRows = Ticket::query()
            ->where('created_at', '>=', $trendStart)
            ->get(['created_at'])
            ->countBy(fn (Ticket $ticket) => $ticket->created_at->format('Y-m-d'));

        $trend = collect(range(6, 0))->map(function (int $daysAgo) use ($trendRows) {
            $day = now()->subDays($daysAgo)->startOfDay();

            return [
                'label' => $day->translatedFormat('D'),
                'date' => $day->translatedFormat('d M'),
                'count' => (int) ($trendRows[$day->format('Y-m-d')] ?? 0),
            ];
        });

        return view('admin.dashboard', [
            'openCount' => (int) ($statusCounts[TicketStatus::Open->value] ?? 0),
            'progressCount' => (int) ($statusCounts[TicketStatus::InProgress->value] ?? 0),
            'resolvedCount' => (int) ($statusCounts[TicketStatus::Resolved->value] ?? 0),
            'totalCount' => (int) $statusCounts->sum(),
            'overdueCount' => Ticket::query()->overdue()->count(),
            'unassignedCount' => Ticket::query()->where('status', TicketStatus::Open->value)->whereNull('assignee_id')->count(),
            'mineCount' => Ticket::query()->where('assignee_id', $user->id)->where('status', TicketStatus::InProgress->value)->count(),
            'responseBreachedCount' => Ticket::query()
                ->where('status', '!=', TicketStatus::Resolved->value)
                ->whereNull('responded_at')
                ->whereNotNull('response_due_at')
                ->where('response_due_at', '<', now())
                ->count(),
            'todayCount' => Ticket::query()->whereDate('created_at', now()->today())->count(),
            'avgRating' => round((float) Ticket::query()->whereNotNull('rating')->avg('rating'), 1),
            'ratedCount' => Ticket::query()->whereNotNull('rating')->count(),
            'slaSummary' => SlaStatus::summarize($unresolved),
            'slaTotal' => $unresolved->count(),
            'byCategory' => $byCategory,
            'atRisk' => $atRisk,
            'trend' => $trend,
            'recentHistories' => TicketHistory::query()
                ->with(['ticket', 'user'])
                ->latest('created_at')
                ->take(8)
                ->get(),
            'adminCount' => User::query()->where('role', 'admin')->where('is_active', true)->count(),
        ]);
    }
}
