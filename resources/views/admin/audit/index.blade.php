@extends('layouts.app')

@section('title', 'Audit Trail')
@section('heading', 'Audit Trail')
@section('subheading', 'Semua perubahan tiket tercatat permanen: siapa, apa, kapan, dan dari mana')

@section('content')
<div class="cc-card mb-4">
    <div class="cc-card-body">
        <form method="GET" action="{{ route('admin.audit.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label class="form-label">Cari tiket</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Kode atau judul">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Aksi</label>
                <select name="action" class="form-select">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ ucfirst(str_replace('_', ' ', $action)) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Pelaku</label>
                <select name="user_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected(($filters['user_id'] ?? '') == $user->id)>{{ $user->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Dari</label>
                <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Sampai</label>
                <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-12 col-lg-1 d-flex gap-2">
                <button class="btn btn-primary w-100" aria-label="Terapkan filter"><i class="bi bi-funnel" aria-hidden="true"></i></button>
                <a href="{{ route('admin.audit.index') }}" class="btn btn-soft" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="cc-card">
    <div class="cc-card-header">
        <h2 class="cc-card-title">Catatan audit</h2>
        <span class="cc-muted" style="font-size:.76rem">{{ $histories->total() }} entri · append-only</span>
    </div>
    <div class="table-responsive">
        <table class="table cc-table">
            <thead>
                <tr><th>Waktu</th><th>Tiket</th><th>Aksi</th><th>Status</th><th>Versi</th><th>Pelaku</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @forelse ($histories as $history)
                    <tr>
                        <td style="font-size:.76rem; white-space:nowrap">
                            {{ $history->created_at->translatedFormat('d M Y') }}
                            <span class="cc-muted d-block">{{ $history->created_at->format('H:i:s') }}</span>
                        </td>
                        <td>
                            @if ($history->ticket)
                                <a href="{{ route('admin.tickets.show', $history->ticket) }}" class="ticket-code" style="font-size:.75rem">{{ $history->ticket->code }}</a>
                                <span class="d-block cc-muted text-truncate" style="font-size:.7rem; max-width:200px">{{ $history->ticket->title }}</span>
                            @else
                                <span class="cc-muted">-</span>
                            @endif
                        </td>
                        <td><span class="cc-badge badge-soft-{{ $history->badge() }}">{{ $history->actionLabel() }}</span></td>
                        <td style="font-size:.74rem">
                            @if ($history->from_status || $history->to_status)
                                <span class="cc-muted">{{ $history->from_status ?? '—' }}</span>
                                <i class="bi bi-arrow-right cc-muted"></i>
                                <strong>{{ $history->to_status ?? '—' }}</strong>
                            @else
                                <span class="cc-muted">—</span>
                            @endif
                        </td>
                        <td style="font-size:.74rem; white-space:nowrap">
                            <span class="cc-muted">v{{ $history->from_version ?? '—' }}</span>
                            <i class="bi bi-arrow-right cc-muted"></i>
                            <strong>v{{ $history->to_version ?? '—' }}</strong>
                        </td>
                        <td style="font-size:.78rem">
                            {{ $history->user?->name ?? 'Sistem' }}
                            <span class="d-block cc-muted" style="font-size:.68rem">{{ $history->ip_address ?? '-' }}</span>
                        </td>
                        <td class="cc-muted" style="font-size:.76rem; max-width:280px">{{ \Illuminate\Support\Str::limit($history->note, 120) ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center cc-muted py-4">Tidak ada catatan audit pada filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-3 py-2 border-top">{{ $histories->links('pagination::bootstrap-5') }}</div>
</div>
@endsection
