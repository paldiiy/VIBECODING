@extends('layouts.app')

@section('title', 'Antrean Tiket')
@section('heading', 'Antrean Tiket')
@section('subheading', 'Filter berdasarkan status, prioritas, SLA, dan penangani')

@section('content')
<div class="cc-card mb-4">
    <div class="cc-card-body">
        <form method="GET" action="{{ route('admin.tickets.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-lg-3">
                <label class="form-label">Cari</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Kode atau judul tiket">
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua</option>
                    <option value="open" @selected(($filters['status'] ?? '') === 'open')>Open</option>
                    <option value="in_progress" @selected(($filters['status'] ?? '') === 'in_progress')>In Progress</option>
                    <option value="resolved" @selected(($filters['status'] ?? '') === 'resolved')>Resolved</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Prioritas</label>
                <select name="priority" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($priorities as $priority)
                        <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Kategori</label>
                <select name="category_id" class="form-select">
                    <option value="">Semua</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(($filters['category_id'] ?? '') == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label">SLA</label>
                <select name="sla" class="form-select">
                    <option value="">Semua</option>
                    <option value="aman" @selected(($filters['sla'] ?? '') === 'aman')>Aman</option>
                    <option value="hampir" @selected(($filters['sla'] ?? '') === 'hampir')>Hampir terlambat</option>
                    <option value="terlambat" @selected(($filters['sla'] ?? '') === 'terlambat')>Terlambat</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Penangani</label>
                <select name="assignee" class="form-select">
                    <option value="">Semua</option>
                    <option value="me" @selected(($filters['assignee'] ?? '') === 'me')>Saya</option>
                    <option value="unassigned" @selected(($filters['assignee'] ?? '') === 'unassigned')>Belum diambil</option>
                    @foreach ($admins as $admin)
                        <option value="{{ $admin->id }}" @selected(($filters['assignee'] ?? '') == $admin->id)>{{ $admin->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label class="form-label">Urutkan</label>
                <select name="sort" class="form-select">
                    <option value="latest" @selected(($filters['sort'] ?? '') === 'latest')>Terbaru</option>
                    <option value="oldest" @selected(($filters['sort'] ?? '') === 'oldest')>Terlama</option>
                    <option value="sla" @selected(($filters['sort'] ?? '') === 'sla')>Tenggat SLA</option>
                    <option value="priority" @selected(($filters['sort'] ?? '') === 'priority')>Prioritas</option>
                </select>
            </div>
            <div class="col-12 col-lg d-flex gap-2">
                <button class="btn btn-primary flex-grow-1">Terapkan</button>
                <a href="{{ route('admin.tickets.index') }}" class="btn btn-soft"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="cc-muted" style="font-size:.8rem">{{ $tickets->total() }} tiket ditemukan</div>
    <a href="{{ route('admin.tickets.index', ['assignee' => 'unassigned']) }}" class="cc-link" style="font-size:.8rem">Belum diambil</a>
</div>

<div class="cc-card">
    @if ($tickets->isEmpty())
        <div class="cc-empty">
            <i class="bi bi-inbox"></i>
            <div class="fw-semibold text-dark mb-1">Tidak ada tiket pada filter ini</div>
            <p class="mb-0" style="font-size:.84rem">Coba ubah kombinasi filter.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table cc-table">
                <thead>
                    <tr>
                        <th>Tiket</th>
                        <th>Pelapor</th>
                        <th>Kategori</th>
                        <th>Prioritas</th>
                        <th>Status</th>
                        <th>SLA</th>
                        <th>Penangani</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr>
                            <td>
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="ticket-code">{{ $ticket->code }}</a>
                                <span class="ticket-title d-block text-truncate" style="max-width:240px">{{ $ticket->title }}</span>
                                <span class="cc-muted" style="font-size:.72rem">{{ $ticket->created_at->diffForHumans() }} · v{{ $ticket->version }}</span>
                            </td>
                            <td style="font-size:.8rem">{{ $ticket->reporter->name }}</td>
                            <td>
                                <div style="font-size:.8rem">{{ $ticket->category->name }}</div>
                                <div class="cc-muted" style="font-size:.72rem">{{ $ticket->location->label() }}</div>
                            </td>
                            <td><x-priority-badge :priority="$ticket->priority" /></td>
                            <td><x-status-badge :status="$ticket->status" /></td>
                            <td><x-sla-badge :sla="$ticket->slaIndicator()" /></td>
                            <td>
                                @if ($ticket->assignee)
                                    <div class="d-flex align-items-center gap-2">
                                        <x-avatar :user="$ticket->assignee" size="sm" />
                                        <span style="font-size:.78rem">{{ $ticket->assignee->name }}</span>
                                    </div>
                                @elseif ($ticket->status->value === 'open')
                                    <form method="POST" action="{{ route('admin.tickets.claim', $ticket) }}" class="d-inline">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $ticket->version }}">
                                        <button class="btn btn-primary btn-sm" title="Ambil tiket versi {{ $ticket->version }}">
                                            <i class="bi bi-hand-index-thumb me-1"></i>Ambil
                                        </button>
                                    </form>
                                @else
                                    <span class="cc-badge badge-soft-secondary">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="px-3 py-2 border-top">{{ $tickets->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
