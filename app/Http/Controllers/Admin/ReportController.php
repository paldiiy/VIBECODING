<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Support\SlaStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(ReportRequest $request): View
    {
        [$from, $to] = $this->period($request->validated());

        $tickets = Ticket::query()->whereBetween('created_at', [$from, $to]);

        $byStatus = (clone $tickets)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $byPriority = (clone $tickets)
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $byCategory = Category::query()
            ->withCount(['tickets' => fn ($query) => $query->whereBetween('created_at', [$from, $to])])
            ->orderByDesc('tickets_count')
            ->get();

        $driver = $tickets->getConnection()->getDriverName();
        $avgResolutionExpression = $driver === 'sqlite'
            ? '(julianday(resolved_at) - julianday(created_at)) * 24'
            : 'AVG(TIMESTAMPDIFF(MINUTE, created_at, resolved_at)) / 60';

        $avgResolutionHours = $driver === 'sqlite'
            ? (float) (clone $tickets)->whereNotNull('resolved_at')->selectRaw("AVG({$avgResolutionExpression}) AS avg_hours")->value('avg_hours')
            : (float) (clone $tickets)->whereNotNull('resolved_at')->selectRaw("{$avgResolutionExpression} AS avg_hours")->value('avg_hours');

        $total = (clone $tickets)->count();
        $resolved = (int) ($byStatus[TicketStatus::Resolved->value] ?? 0);

        return view('admin.reports.index', [
            'from' => $from,
            'to' => $to,
            'total' => $total,
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
            'byCategory' => $byCategory,
            'avgRating' => round((float) (clone $tickets)->whereNotNull('rating')->avg('rating'), 1),
            'ratedCount' => (clone $tickets)->whereNotNull('rating')->count(),
            'avgResolutionHours' => round($avgResolutionHours, 1),
            'overdueCount' => (clone $tickets)->overdue()->count(),
            'responseBreachedCount' => (clone $tickets)
                ->whereNull('responded_at')
                ->whereNotNull('response_due_at')
                ->where('response_due_at', '<', now())
                ->count(),
            'resolutionRate' => $total > 0 ? round($resolved / $total * 100) : 0,
            'commentCount' => TicketComment::query()
                ->whereHas('ticket', fn ($query) => $query->whereBetween('created_at', [$from, $to]))
                ->count(),
            'statuses' => TicketStatus::cases(),
            'priorities' => Priority::cases(),
        ]);
    }

    public function export(ReportRequest $request): StreamedResponse
    {
        [$from, $to] = $this->period($request->validated());

        $query = Ticket::query()
            ->with(['reporter', 'category', 'location', 'assignee'])
            ->withCount('comments')
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at');

        $filename = 'laporan-campuscare-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Kode', 'Judul', 'Pelapor', 'Kategori', 'Lokasi', 'Prioritas',
                'Status', 'Penangani', 'Dibuat', 'Target Respons', 'Respons',
                'Target Selesai', 'Selesai', 'Hasil', 'Rating', 'Ulasan',
                'Indikator SLA', 'Komentar', 'Versi',
            ]);

            $query->chunk(200, function ($tickets) use ($out) {
                foreach ($tickets as $ticket) {
                    fputcsv($out, [
                        $ticket->code,
                        $ticket->title,
                        $ticket->reporter?->name,
                        $ticket->category?->name,
                        $ticket->location?->label(),
                        $ticket->priority->label(),
                        $ticket->status->label(),
                        $ticket->assignee?->name ?? '-',
                        $ticket->created_at?->format('Y-m-d H:i'),
                        $ticket->response_due_at?->format('Y-m-d H:i') ?? '-',
                        $ticket->responded_at?->format('Y-m-d H:i') ?? '-',
                        $ticket->resolution_due_at?->format('Y-m-d H:i') ?? '-',
                        $ticket->resolved_at?->format('Y-m-d H:i') ?? '-',
                        $ticket->resolution_type?->label() ?? '-',
                        $ticket->rating ?? '-',
                        $ticket->review ?? '-',
                        SlaStatus::for($ticket)['label'],
                        $ticket->comments_count,
                        $ticket->version,
                    ]);
                }
            });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array{from?: string|null, to?: string|null}  $validated
     * @return array{0: Carbon, 1: Carbon}
     */
    private function period(array $validated): array
    {
        $from = ! empty($validated['from'])
            ? Carbon::parse($validated['from'])->startOfDay()
            : now()->startOfMonth();

        $to = ! empty($validated['to'])
            ? Carbon::parse($validated['to'])->endOfDay()
            : now()->endOfDay();

        return [$from, $to];
    }
}
