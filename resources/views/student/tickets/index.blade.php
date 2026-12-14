@extends('layouts.app')

@section('title', 'Tiket Saya')
@section('heading', 'Tiket Saya')
@section('subheading', 'Cari nomor atau judul, lalu filter berdasarkan status')

@section('content')
<div class="cc-card mb-4">
    <div class="cc-card-body">
        <form method="GET" action="{{ route('tickets.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-5">
                <label class="form-label">Cari tiket</label>
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search cc-muted"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control border-start-0"
                           placeholder="Nomor tiket atau judul...">
                </div>
            </div>
            <div class="col-7 col-lg-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    <option value="open" @selected(($filters['status'] ?? '') === 'open')>Open</option>
                    <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>In Progress</option>
                    <option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>Resolved</option>
                </select>
            </div>
            <div class="col-5 col-lg-2">
                <label class="form-label">Urutkan</label>
                <select name="sort" class="form-select">
                    <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>Terbaru</option>
                    <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Terlama</option>
                    <option value="sla" @selected(($filters['sort'] ?? '') === 'sla')>Tenggat SLA</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1">Terapkan</button>
                <a href="{{ route('tickets.index') }}" class="btn btn-soft"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="cc-pill-tabs">
        <a href="{{ route('tickets.index') }}" class="{{ empty($filters['status']) ? 'active' : '' }}">Semua</a>
        <a href="{{ route('tickets.index', ['status' => 'open'] + $filters) }}" class="{{ ($filters['status'] ?? '') === 'open' ? 'active' : '' }}">Open</a>
        <a href="{{ route('tickets.index', ['status' => 'in_progress'] + $filters) }}" class="{{ ($filters['status'] ?? '') === 'in_progress' ? 'active' : '' }}">In Progress</a>
        <a href="{{ route('tickets.index', ['status' => 'resolved'] + $filters) }}" class="{{ ($filters['status'] ?? '') === 'resolved' ? 'active' : '' }}">Resolved</a>
    </div>
    <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Buat Pengaduan</a>
</div>

<div class="cc-card">
    @if ($tickets->isEmpty())
        <div class="cc-empty">
            <i class="bi bi-search"></i>
            <div class="fw-semibold text-dark mb-1">Tidak ada tiket yang cocok</div>
            <p class="mb-0" style="font-size:.84rem">Ubah kata kunci atau filter status Anda.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table cc-table">
                <thead>
                    <tr>
                        <th>Tiket</th>
                        <th>Kategori &amp; Lokasi</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>SLA</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr>
                            <td>
                                <a href="{{ route('tickets.show', $ticket) }}" class="ticket-code">{{ $ticket->code }}</a>
                                <span class="ticket-title d-block text-truncate" style="max-width:280px">{{ $ticket->title }}</span>
                                <span class="cc-muted" style="font-size:.72rem">{{ $ticket->created_at->translatedFormat('d M Y, H:i') }}</span>
                            </td>
                            <td>
                                <div style="font-size:.82rem">{{ $ticket->category->name }}</div>
                                <div class="cc-muted" style="font-size:.74rem">{{ $ticket->location->label() }}</div>
                            </td>
                            <td><x-priority-badge :priority="$ticket->priority" /></td>
                            <td><x-status-badge :status="$ticket->status" /></td>
                            <td><x-sla-badge :sla="$ticket->slaIndicator()" /></td>
                            <td class="text-end">
                                <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">Lacak</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2 border-top">
            {{ $tickets->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
@endsection
