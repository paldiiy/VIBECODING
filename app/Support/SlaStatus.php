<?php

namespace App\Support;

use App\Enums\TicketStatus;
use App\Models\Ticket;

/**
 * Indikator SLA berdasarkan target penyelesaian tiket.
 */
class SlaStatus
{
    public const AMAN = 'aman';

    public const HAMPIR_TERLAMBAT = 'hampir_terlambat';

    public const TERLAMBAT = 'terlambat';

    public const SELESAI = 'selesai';

    /**
     * @return array{state: string, label: string, badge: string, percent: float}
     */
    public static function for(Ticket $ticket): array
    {
        if ($ticket->status === TicketStatus::Resolved) {
            return [
                'state' => self::SELESAI,
                'label' => 'Selesai',
                'badge' => 'success',
                'percent' => 100.0,
            ];
        }

        $start = $ticket->reopened_at ?? $ticket->created_at;
        $due = $ticket->resolution_due_at;

        if (! $due || ! $start) {
            return [
                'state' => self::AMAN,
                'label' => 'Aman',
                'badge' => 'success',
                'percent' => 0.0,
            ];
        }

        $total = max(1, $due->getTimestamp() - $start->getTimestamp());
        $used = now()->getTimestamp() - $start->getTimestamp();
        $percent = round(max(0, $used) / $total * 100, 1);

        if (now()->greaterThan($due)) {
            return [
                'state' => self::TERLAMBAT,
                'label' => 'Terlambat',
                'badge' => 'danger',
                'percent' => max($percent, 100.0),
            ];
        }

        if ($percent >= 75) {
            return [
                'state' => self::HAMPIR_TERLAMBAT,
                'label' => 'Hampir Terlambat',
                'badge' => 'warning',
                'percent' => $percent,
            ];
        }

        return [
            'state' => self::AMAN,
            'label' => 'Aman',
            'badge' => 'success',
            'percent' => $percent,
        ];
    }

    public static function responseBreached(Ticket $ticket): bool
    {
        return $ticket->responded_at === null
            && $ticket->response_due_at !== null
            && now()->greaterThan($ticket->response_due_at);
    }

    /**
     * Hitung banyak tiket untuk setiap indikator SLA.
     *
     * @param  iterable<int, Ticket>  $tickets
     * @return array{aman: int, hampir_terlambat: int, terlambat: int, selesai: int}
     */
    public static function summarize(iterable $tickets): array
    {
        $summary = [
            self::AMAN => 0,
            self::HAMPIR_TERLAMBAT => 0,
            self::TERLAMBAT => 0,
            self::SELESAI => 0,
        ];

        foreach ($tickets as $ticket) {
            $summary[self::for($ticket)['state']]++;
        }

        return $summary;
    }
}
