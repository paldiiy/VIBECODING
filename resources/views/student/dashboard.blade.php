@extends('layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Dashboard Mahasiswa')
@section('subheading', 'Halo, ' . auth()->user()->name . ' · ' . (auth()->user()->nim ?? ''))

@section('content')
@php
    $health = [
        ['key' => 'aman', 'label' => 'Aman', 'dot' => 'aman'],
        ['key' => 'hampir_terlambat', 'label' => 'Hampir Terlambat', 'dot' => 'hampir'],
        ['key' => 'terlambat', 'label' => 'Terlambat', 'dot' => 'terlambat'],
    ];
    $slaPercent = fn (int $value) => $slaTotal > 0 ? round($value / $slaTotal * 100) : 0;
@endphp

<div class="cc-dash-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="cc-dash-eyebrow">{{ now()->translatedFormat('l, d F Y') }}</div>
            <h2 class="cc-dash-title">Halo, {{ auth()->user()->name }}</h2>
            <p class="cc-dash-sub">Laporkan kerusakan fasilitas dan pantau setiap perkembangan tiket Anda di satu tempat.</p>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <span class="cc-dash-hero-chip"><i class="bi bi-ticket-perforated"></i>{{ $totalCount }} tiket saya</span>
                <span class="cc-dash-hero-chip"><i class="bi bi-activity"></i>{{ $slaTotal }} sedang berjalan</span>
                @if ($avgRating > 0)
                    <span class="cc-dash-hero-chip"><i class="bi bi-star-fill"></i>{{ number_format($avgRating, 1, ',', '.') }}/5 rating</span>
                @endif
            </div>
        </div>
        <a href="{{ route('tickets.create') }}" class="btn btn-light">
            <i class="bi bi-plus-lg me-1"></i> Buat pengaduan
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Open</span>
                <span class="cc-stat-icon tone-danger mb-0"><i class="bi bi-inbox"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $openCount }}</div>
            <div class="cc-kpi-foot">Menunggu teknisi</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Diproses</span>
                <span class="cc-stat-icon tone-warning mb-0"><i class="bi bi-tools"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $progressCount }}</div>
            <div class="cc-kpi-foot">Sedang ditangani</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Selesai</span>
                <span class="cc-stat-icon tone-success mb-0"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $resolvedCount }}</div>
            <div class="cc-kpi-foot">{{ $ratedCount }} sudah dinilai</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Lewat SLA</span>
                <span class="cc-stat-icon tone-info mb-0"><i class="bi bi-clock-history"></i></span>
            </div>
            <div class="cc-kpi-value {{ $overdueCount > 0 ? 'text-danger' : '' }}">{{ $overdueCount }}</div>
            <div class="cc-kpi-foot">Dari tiket aktif</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <div>
                    <h2 class="cc-card-title">Tiket terbaru saya</h2>
                    <div class="cc-muted" style="font-size:.76rem">Pantau status dan target penyelesaian</div>
                </div>
                <a href="{{ route('tickets.index') }}" class="btn btn-soft btn-sm">Semua tiket <i class="bi bi-arrow-right"></i></a>
            </div>

            @if ($tickets->isEmpty())
                <div class="cc-empty">
                    <i class="bi bi-ticket-perforated"></i>
                    <div class="fw-semibold text-dark mb-1">Belum ada tiket</div>
                    <p class="mb-3" style="font-size:.84rem">Laporkan kerusakan pertama Anda dan pantau prosesnya di sini.</p>
                    <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg"></i> Buat pengaduan</a>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table cc-table">
                        <thead>
                            <tr>
                                <th>Tiket</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>SLA</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($tickets as $ticket)
                                <tr>
                                    <td>
                                        <a href="{{ route('tickets.show', $ticket) }}" class="ticket-code d-block">{{ $ticket->code }}</a>
                                        <span class="ticket-title d-block text-truncate" style="max-width:260px">{{ $ticket->title }}</span>
                                        <span class="cc-muted" style="font-size:.72rem">{{ $ticket->created_at->diffForHumans() }}</span>
                                    </td>
                                    <td class="cc-muted">{{ $ticket->category->name }}</td>
                                    <td><x-status-badge :status="$ticket->status" /></td>
                                    <td><x-sla-badge :sla="$ticket->slaIndicator()" /></td>
                                    <td class="text-end">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="cc-card">
            <div class="cc-card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="cc-stat-icon tone-primary mb-0"><i class="bi bi-lightbulb"></i></span>
                    <div>
                        <div class="fw-semibold" style="font-size:.9rem">Ada kerusakan baru?</div>
                        <div class="cc-muted" style="font-size:.8rem">Sertakan foto agar teknisi lebih cepat memahami kondisi.</div>
                    </div>
                </div>
                <a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Buat Pengaduan</a>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Kesehatan SLA saya</h2>
                <span class="cc-muted" style="font-size:.76rem">{{ $slaTotal }} aktif</span>
            </div>
            <div class="cc-card-body">
                <div class="cc-seg-bar mb-3">
                    @foreach ($health as $item)
                        <span class="cc-seg-{{ $item['dot'] }}" style="width: {{ $slaPercent($slaSummary[$item['key']]) }}%"></span>
                    @endforeach
                </div>
                @foreach ($health as $item)
                    <div class="cc-health-row">
                        <span class="d-flex align-items-center gap-2">
                            <span class="cc-dot-{{ $item['dot'] }}"></span>
                            {{ $item['label'] }}
                        </span>
                        <span class="fw-semibold">{{ $slaSummary[$item['key']] }} <span class="cc-muted fw-normal">({{ $slaPercent($slaSummary[$item['key']]) }}%)</span></span>
                    </div>
                @endforeach
                <div class="cc-muted mt-3" style="font-size:.74rem">
                    Indikator berubah menjadi <span class="cc-badge badge-soft-warning">Hampir Terlambat</span> saat 75% waktu terpakai.
                </div>
            </div>
        </div>

        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Notifikasi</h2>
                <a href="{{ route('notifications.index') }}" class="cc-link" style="font-size:.76rem">Lihat semua</a>
            </div>
            <div class="cc-card-body pt-2">
                @forelse ($notifications as $notification)
                    <a href="{{ route('notifications.read', $notification->id) }}" class="d-block py-2 border-bottom text-decoration-none">
                        <div class="text-dark" style="font-size:.8rem">{{ $notification->data['message'] }}</div>
                        <div class="cc-muted" style="font-size:.7rem">{{ $notification->created_at->diffForHumans() }}</div>
                    </a>
                @empty
                    <div class="text-center cc-muted py-4" style="font-size:.82rem">
                        <i class="bi bi-bell-slash d-block mb-1"></i>Belum ada notifikasi.
                    </div>
                @endforelse
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Target SLA</h2></div>
            <div class="cc-card-body">
                <p class="cc-muted" style="font-size:.8rem">Target dihitung sejak tiket dibuat dan dihitung ulang saat tiket dibuka ulang.</p>
                <div class="vstack gap-2">
                    @foreach (\App\Enums\Priority::cases() as $priority)
                        @php($policy = $policies->get($priority->value))
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="cc-badge badge-soft-{{ $priority->badge() }}">{{ $priority->label() }}</span>
                            <span class="cc-muted" style="font-size:.78rem">
                                {{ $policy?->response_hours ?? $priority->defaultHours()['response'] }} jam /
                                {{ $policy?->resolution_hours ?? $priority->defaultHours()['resolution'] }} jam
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
