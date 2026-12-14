<?php

namespace App\Services;

use App\Enums\Priority;
use App\Enums\ResolutionType;
use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Exceptions\InvalidTransitionException;
use App\Exceptions\TicketConflictException;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\TicketHistory;
use App\Models\User;
use App\Notifications\TicketActivityNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class TicketService
{
    public function __construct(private readonly SlaService $sla) {}

    /**
     * Buat tiket baru beserta catatan audit, dalam satu transaksi.
     *
     * @param  array{title: string, description: string, priority: string, category_id: int, location_id: int}  $data
     */
    public function create(User $reporter, array $data): Ticket
    {
        $ticket = DB::transaction(function () use ($reporter, $data) {
            $base = now();
            $priority = Priority::from($data['priority']);
            [$responseDue, $resolutionDue] = $this->sla->dueDates($priority, $base);

            $ticket = Ticket::create([
                'code' => $this->nextCode(),
                'user_id' => $reporter->id,
                'category_id' => $data['category_id'],
                'location_id' => $data['location_id'],
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $priority,
                'status' => TicketStatus::Open,
                'version' => 1,
                'response_due_at' => $responseDue,
                'resolution_due_at' => $resolutionDue,
            ]);

            $this->record($ticket, $reporter, 'created', null, TicketStatus::Open, 0, 1, 'Tiket dibuat.');

            return $ticket;
        });

        $admins = User::query()
            ->where('role', Role::Admin)
            ->where('is_active', true)
            ->get();

        $this->notify($ticket, $reporter, "Tiket baru {$ticket->code}: {$ticket->title}", $admins->all(), 'created');

        return $ticket->fresh();
    }

    /**
     * Tambahkan lampiran tiket (file sudah disimpan oleh pemanggil).
     */
    public function attach(Ticket $ticket, string $path, string $originalName, int $size, ?string $mime): TicketAttachment
    {
        return $ticket->attachments()->create([
            'file_path' => $path,
            'original_name' => $originalName,
            'size' => $size,
            'mime_type' => $mime,
        ]);
    }

    public function claim(Ticket $ticket, User $admin, int $version): Ticket
    {
        $updated = DB::transaction(function () use ($ticket, $admin, $version) {
            $this->apply($ticket, $version, [
                'status' => TicketStatus::Open->value,
                'assignee_id' => null,
            ], [
                'status' => TicketStatus::InProgress->value,
                'assignee_id' => $admin->id,
                'responded_at' => $ticket->responded_at ?? now(),
            ]);

            $this->record($ticket, $admin, 'claimed', TicketStatus::Open, TicketStatus::InProgress, $version, $version + 1, "Tiket diambil oleh {$admin->name}.");

            return Ticket::query()->findOrFail($ticket->id);
        });

        $this->notify($updated, $admin, "Tiket {$updated->code} sedang ditangani oleh {$admin->name}.", [], 'status');

        return $updated;
    }

    public function release(Ticket $ticket, User $admin, int $version, string $reason): Ticket
    {
        $updated = DB::transaction(function () use ($ticket, $admin, $version, $reason) {
            $this->apply($ticket, $version, [
                'status' => TicketStatus::InProgress->value,
                'assignee_id' => $admin->id,
            ], [
                'status' => TicketStatus::Open->value,
                'assignee_id' => null,
            ]);

            $this->record($ticket, $admin, 'released', TicketStatus::InProgress, TicketStatus::Open, $version, $version + 1, $reason);

            return Ticket::query()->findOrFail($ticket->id);
        });

        $this->notify($updated, $admin, "Tiket {$updated->code} dilepas kembali ke antrean. Alasan: {$reason}", [], 'status');

        return $updated;
    }

    public function transfer(Ticket $ticket, User $actor, int $version, User $target, string $reason): Ticket
    {
        $previous = $ticket->assignee?->name ?? 'belum ada';

        $updated = DB::transaction(function () use ($ticket, $actor, $version, $target, $reason, $previous) {
            $this->apply($ticket, $version, [
                'status' => TicketStatus::InProgress->value,
            ], [
                'assignee_id' => $target->id,
            ]);

            $this->record(
                $ticket,
                $actor,
                'transferred',
                TicketStatus::InProgress,
                TicketStatus::InProgress,
                $version,
                $version + 1,
                "Dialihkan dari {$previous} ke {$target->name}. Alasan: {$reason}",
            );

            return Ticket::query()->findOrFail($ticket->id);
        });

        $this->notify($updated, $actor, "Tiket {$updated->code} dialihkan kepada {$target->name}.", [], 'status');

        return $updated;
    }

    public function resolve(Ticket $ticket, User $admin, int $version, ResolutionType $type, string $note): Ticket
    {
        $updated = DB::transaction(function () use ($ticket, $admin, $version, $type, $note) {
            $this->apply($ticket, $version, [
                'status' => TicketStatus::InProgress->value,
                'assignee_id' => $admin->id,
            ], [
                'status' => TicketStatus::Resolved->value,
                'resolved_at' => now(),
                'resolution_type' => $type->value,
                'resolution_note' => $note,
                'rating' => null,
                'review' => null,
            ]);

            $action = $type === ResolutionType::Repaired ? 'resolved' : 'rejected';

            $this->record(
                $ticket,
                $admin,
                $action,
                TicketStatus::InProgress,
                TicketStatus::Resolved,
                $version,
                $version + 1,
                $type->label().': '.$note,
            );

            return Ticket::query()->findOrFail($ticket->id);
        });

        $this->notify($updated, $admin, "Tiket {$updated->code} telah {$type->label()}. Catatan: {$note}", [], 'status');

        return $updated;
    }

    public function reopen(Ticket $ticket, User $student, int $version, string $reason): Ticket
    {
        if (! $ticket->canBeReopenedBy($student)) {
            throw new InvalidTransitionException('Tiket hanya dapat dibuka ulang maksimal 3 hari setelah Resolved oleh pelapor.');
        }

        $updated = DB::transaction(function () use ($ticket, $student, $version, $reason) {
            $base = now();
            [$responseDue, $resolutionDue] = $this->sla->dueDates($ticket->priority, $base);

            $this->apply($ticket, $version, [
                'status' => TicketStatus::Resolved->value,
                'user_id' => $student->id,
            ], [
                'status' => TicketStatus::Open->value,
                'assignee_id' => null,
                'responded_at' => null,
                'resolved_at' => null,
                'resolution_type' => null,
                'resolution_note' => null,
                'rating' => null,
                'review' => null,
                'reopened_at' => $base,
                'response_due_at' => $responseDue,
                'resolution_due_at' => $resolutionDue,
            ]);

            $this->record(
                $ticket,
                $student,
                'reopened',
                TicketStatus::Resolved,
                TicketStatus::Open,
                $version,
                $version + 1,
                $reason,
            );

            return Ticket::query()->findOrFail($ticket->id);
        });

        $admins = User::query()
            ->where('role', Role::Admin)
            ->where('is_active', true)
            ->get();

        $this->notify($updated, $student, "Tiket {$updated->code} dibuka ulang. Alasan: {$reason}", $admins->all(), 'status');

        return $updated;
    }

    public function changePriority(Ticket $ticket, User $admin, int $version, Priority $priority): Ticket
    {
        $from = $ticket->priority;

        if ($from === $priority) {
            $currentVersion = (int) Ticket::query()->whereKey($ticket->id)->value('version');

            if ($currentVersion !== $version) {
                throw new TicketConflictException(
                    "Tiket {$ticket->code} sudah diubah pengguna lain (versi sekarang {$currentVersion}, Anda mengirim versi {$version}). Muat ulang halaman."
                );
            }

            return $ticket;
        }

        $updated = DB::transaction(function () use ($ticket, $admin, $version, $priority, $from) {
            $base = $ticket->reopened_at ?? $ticket->created_at;
            [$responseDue, $resolutionDue] = $this->sla->dueDates($priority, $base);

            $this->apply($ticket, $version, [
                'status' => ['!=', TicketStatus::Resolved->value],
            ], [
                'priority' => $priority->value,
                'response_due_at' => $responseDue,
                'resolution_due_at' => $resolutionDue,
            ]);

            $this->record(
                $ticket,
                $admin,
                'priority_changed',
                $ticket->status,
                $ticket->status,
                $version,
                $version + 1,
                "Prioritas diubah dari {$from->label()} menjadi {$priority->label()}. SLA dihitung ulang.",
            );

            return Ticket::query()->findOrFail($ticket->id);
        });

        $this->notify($updated, $admin, "Prioritas tiket {$updated->code} diubah menjadi {$priority->label()}.", [], 'status');

        return $updated;
    }

    public function comment(Ticket $ticket, User $user, string $body): TicketComment
    {
        $comment = DB::transaction(function () use ($ticket, $user, $body) {
            $comment = $ticket->comments()->create([
                'user_id' => $user->id,
                'body' => $body,
            ]);

            $this->record(
                $ticket,
                $user,
                'commented',
                $ticket->status,
                $ticket->status,
                $ticket->version,
                $ticket->version,
                Str::limit($body, 200),
            );

            return $comment;
        });

        $extraRecipients = $user->isAdmin()
            ? []
            : User::query()->where('role', Role::Admin)->where('is_active', true)->get()->all();

        $this->notify(
            $ticket,
            $user,
            "Komentar baru dari {$user->name} pada tiket {$ticket->code}.",
            $extraRecipients,
            'comment',
        );

        return $comment;
    }

    public function rate(Ticket $ticket, User $student, int $version, int $rating, ?string $review): Ticket
    {
        if ($ticket->rating !== null) {
            throw new InvalidTransitionException('Tiket ini sudah pernah dinilai.');
        }

        $updated = DB::transaction(function () use ($ticket, $student, $version, $rating, $review) {
            $this->apply($ticket, $version, [
                'user_id' => $student->id,
                'status' => TicketStatus::Resolved->value,
                'rating' => null,
            ], [
                'rating' => $rating,
                'review' => $review,
            ]);

            $this->record(
                $ticket,
                $student,
                'rated',
                TicketStatus::Resolved,
                TicketStatus::Resolved,
                $version,
                $version + 1,
                "Rating {$rating}/5 bintang".($review ? ': '.$review : '.'),
            );

            return Ticket::query()->findOrFail($ticket->id);
        });

        $admins = User::query()->where('role', Role::Admin)->where('is_active', true)->get();

        $this->notify(
            $updated,
            $student,
            "Rating {$rating}/5 diterima untuk tiket {$updated->code}.",
            $admins->all(),
            'rating',
        );

        return $updated;
    }

    /**
     * Daftar tiket dengan filter yang dipakai web maupun API.
     *
     * @param  array<string, mixed>  $filters
     */
    public function filtered(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Ticket::query()
            ->with(['reporter', 'category', 'location', 'assignee'])
            ->visibleTo($user);

        if (! empty($filters['q'])) {
            $term = mb_substr(trim((string) $filters['q']), 0, 100);
            $query->where(function (Builder $builder) use ($term) {
                $builder->where('code', 'like', "%{$term}%")
                    ->orWhere('title', 'like', "%{$term}%");
            });
        }

        if (! empty($filters['status']) && in_array($filters['status'], ['open', 'in_progress', 'resolved'], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['priority'])) {
            $query->where('priority', $filters['priority']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['sla'])) {
            $driver = $query->getConnection()->getDriverName();
            $now = $driver === 'sqlite' ? "julianday('now')" : 'NOW()';
            $remaining = $driver === 'sqlite'
                ? "(julianday(resolution_due_at) - {$now}) * 86400"
                : "TIMESTAMPDIFF(SECOND, {$now}, resolution_due_at)";
            $total = $driver === 'sqlite'
                ? '(julianday(resolution_due_at) - julianday(COALESCE(reopened_at, created_at))) * 86400'
                : 'TIMESTAMPDIFF(SECOND, COALESCE(reopened_at, created_at), resolution_due_at)';

            match ($filters['sla']) {
                'terlambat' => $query->overdue(),
                'hampir' => $query->where('status', '!=', TicketStatus::Resolved->value)
                    ->whereNotNull('resolution_due_at')
                    ->where('resolution_due_at', '>', now())
                    ->whereRaw("{$remaining} <= 0.25 * {$total}"),
                'aman' => $query->where('status', '!=', TicketStatus::Resolved->value)
                    ->whereNotNull('resolution_due_at')
                    ->whereRaw("{$remaining} > 0.25 * {$total}"),
                default => null,
            };
        }

        if (! empty($filters['assignee'])) {
            match ($filters['assignee']) {
                'me' => $query->where('assignee_id', $user->id),
                'unassigned' => $query->whereNull('assignee_id'),
                default => $query->where('assignee_id', (int) $filters['assignee']),
            };
        }

        $sort = $filters['sort'] ?? 'latest';
        match ($sort) {
            'oldest' => $query->oldest(),
            'sla' => $query->orderByRaw('resolution_due_at IS NULL, resolution_due_at ASC'),
            'priority' => $query->orderByRaw("CASE priority WHEN 'darurat' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END"),
            default => $query->latest(),
        };

        return $query->paginate(10)->withQueryString();
    }

    /**
     * Versi WHERE yang menjaga optimistic locking sekaligus invarian status.
     *
     * @param  array<string, mixed>  $constraints
     * @param  array<string, mixed>  $values
     */
    private function apply(Ticket $ticket, int $version, array $constraints, array $values): void
    {
        $query = Ticket::query()
            ->whereKey($ticket->id)
            ->where('version', $version);

        foreach ($constraints as $column => $expected) {
            if (is_array($expected) && count($expected) === 2) {
                $query->where($column, $expected[0], $expected[1]);

                continue;
            }

            if ($expected === null) {
                $query->whereNull($column);
            } elseif ($expected instanceof \BackedEnum) {
                $query->where($column, $expected->value);
            } else {
                $query->where($column, $expected);
            }
        }

        $affected = $query->update([...$values, 'version' => $version + 1]);

        if ($affected === 0) {
            $this->failTransition($ticket, $version);
        }
    }

    private function failTransition(Ticket $ticket, int $version): never
    {
        $current = Ticket::query()->find($ticket->id);

        if ($current && $current->version !== $version) {
            throw new TicketConflictException(
                "Tiket {$ticket->code} sudah diubah pengguna lain (versi sekarang {$current->version}, Anda mengirim versi {$version}). Muat ulang halaman."
            );
        }

        throw new InvalidTransitionException('Perubahan status tidak diizinkan untuk tiket ini.');
    }

    private function record(
        Ticket $ticket,
        ?User $actor,
        string $action,
        TicketStatus|string|null $fromStatus,
        TicketStatus|string|null $toStatus,
        ?int $fromVersion,
        ?int $toVersion,
        ?string $note = null,
    ): TicketHistory {
        return TicketHistory::create([
            'ticket_id' => $ticket->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'from_status' => $fromStatus instanceof TicketStatus ? $fromStatus->value : $fromStatus,
            'to_status' => $toStatus instanceof TicketStatus ? $toStatus->value : $toStatus,
            'from_version' => $fromVersion,
            'to_version' => $toVersion,
            'note' => $note,
            'ip_address' => $this->requestIpAddress(),
        ]);
    }

    /**
     * Simpan IP hanya bila aksi benar-benar berasal dari permintaan HTTP.
     * Aksi dari CLI (seeder, perintah artisan, job) tidak punya IP.
     */
    private function requestIpAddress(): ?string
    {
        $request = request();

        return $request->server('REQUEST_METHOD') !== null ? $request->ip() : null;
    }

    /**
     * @param  array<int, User>  $extraRecipients
     */
    private function notify(Ticket $ticket, User $actor, string $message, array $extraRecipients = [], string $kind = 'status'): void
    {
        try {
            $recipients = collect([$ticket->reporter, $ticket->assignee])
                ->filter()
                ->merge($extraRecipients)
                ->unique('id')
                ->reject(fn (?User $user) => $user === null || $user->id === $actor->id);

            if ($recipients->isEmpty()) {
                return;
            }

            Notification::send(
                $recipients,
                new TicketActivityNotification($ticket, $message, $kind, $actor),
            );
        } catch (\Throwable) {
            // Notifikasi bersifat tambahan; jangan menggagalkan aksi utama.
        }
    }

    private function nextCode(): string
    {
        $prefix = 'CC-'.now()->year.'-';

        $last = Ticket::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->lockForUpdate()
            ->value('code');

        $sequence = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}
