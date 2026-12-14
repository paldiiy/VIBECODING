<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * Audit trail tiket. Bersifat append-only: aplikasi tidak menyediakan
 * operasi ubah atau hapus.
 */
class TicketHistory extends Model
{
    protected $fillable = [
        'ticket_id', 'user_id', 'action', 'from_status', 'to_status',
        'from_version', 'to_version', 'note', 'ip_address',
    ];

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Audit trail bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new RuntimeException('Audit trail bersifat append-only dan tidak boleh dihapus.');
        });
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionLabel(): string
    {
        return match ($this->action) {
            'created' => 'Tiket dibuat',
            'claimed' => 'Mengambil tiket',
            'released' => 'Melepas tiket',
            'transferred' => 'Mengalihkan tiket',
            'resolved' => 'Menyelesaikan tiket',
            'rejected' => 'Menolak tiket',
            'reopened' => 'Membuka ulang tiket',
            'priority_changed' => 'Mengubah prioritas',
            'commented' => 'Menambahkan komentar',
            'rated' => 'Memberi rating',
            default => ucfirst(str_replace('_', ' ', $this->action)),
        };
    }

    public function badge(): string
    {
        return match ($this->action) {
            'created' => 'primary',
            'claimed' => 'info',
            'released' => 'secondary',
            'transferred' => 'warning',
            'resolved' => 'success',
            'rejected' => 'dark',
            'reopened' => 'danger',
            'priority_changed' => 'warning',
            'rated' => 'success',
            default => 'secondary',
        };
    }
}
