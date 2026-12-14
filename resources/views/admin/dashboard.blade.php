@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('subheading', 'Ringkasan antrean, SLA, dan aktivitas tiket hari ini')

@section('content')
@php
    $health = [
        ['key' => 'aman', 'label' => 'Aman', 'dot' => 'aman', 'tone' => 'success'],
        ['key' => 'hampir_terlambat', 'label' => 'Hampir Terlambat', 'dot' => 'hampir', 'tone' => 'warning'],
        ['key' => 'terlambat', 'label' => 'Terlambat', 'dot' => 'terlambat', 'tone' => 'danger'],
    ];
    $slaPercent = fn (int $value) => $slaTotal > 0 ? round($value / $slaTotal * 100) : 0;
    $trendMax = max(1, (int) $trend->max('count'));
@endphp

<div class="cc-dash-hero mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <div class="cc-dash-eyebrow">{{ now()->translatedFormat('l, d F Y') }}</div>
            <h2 class="cc-dash-title">Selamat datang, {{ auth()->user()->name }}</h2>
            <p class="cc-dash-sub">Pantau antrean, jaga target SLA, dan pastikan setiap laporan mahasiswa ditangani.</p>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <span class="cc-dash-hero-chip"><i class="bi bi-inbox"></i>{{ $unassignedCount }} belum diambil</span>
                <span class="cc-dash-hero-chip"><i class="bi bi-activity"></i>{{ $todayCount }} tiket masuk hari ini</span>
                <span class="cc-dash-hero-chip"><i class="bi bi-alarm"></i>{{ $responseBreachedCount }} respons terlambat</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.tickets.index', ['assignee' => 'unassigned', 'status' => 'open']) }}" class="btn btn-light">
                <i class="bi bi-hand-index-thumb me-1"></i> Ambil tiket
            </a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-outline-light">
                <i class="bi bi-download me-1"></i> Laporan
            </a>
        </div>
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
            <div class="cc-kpi-foot">{{ $unassignedCount }} belum diambil</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">In Progress</span>
                <span class="cc-stat-icon tone-warning mb-0"><i class="bi bi-tools"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $progressCount }}</div>
            <div class="cc-kpi-foot">{{ $mineCount }} tugas saya</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Lewat SLA</span>
                <span class="cc-stat-icon tone-info mb-0"><i class="bi bi-alarm"></i></span>
            </div>
            <div class="cc-kpi-value {{ $overdueCount > 0 ? 'text-danger' : '' }}">{{ $overdueCount }}</div>
            <div class="cc-kpi-foot">dari {{ $slaTotal }} tiket aktif</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Resolved</span>
                <span class="cc-stat-icon tone-success mb-0"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $resolvedCount }}</div>
            <div class="cc-kpi-foot">
                @if ($avgRating > 0)
                    <i class="bi bi-star-fill text-warning"></i> {{ number_format($avgRating, 1, ',', '.') }}/5 · {{ $ratedCount }} rating
                @else
                    Belum ada rating
                @endif
            </div>
        </div>
    </div>
</div>

@if ($overdueCount > 0)
    <div class="alert border-0 d-flex align-items-center gap-2" style="background:#fdecec; color:#991b1b; border-radius:12px">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div class="flex-grow-1" style="font-size:.85rem"><strong>{{ $overdueCount }} tiket</strong> sudah melewati target penyelesaian. Prioritaskan penanganannya.</div>
        <a href="{{ route('admin.tickets.index', ['sla' => 'terlambat']) }}" class="btn btn-sm btn-danger">Lihat</a>
    </div>
@endif

<div class="row g-4">
    <div class="col-xl-8">
        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <div>
                    <h2 class="cc-card-title">Tiket mendekati / melewati tenggat</h2>
                    <div class="cc-muted" style="font-size:.76rem">Diurutkan berdasarkan target selesai terdekat</div>
                </div>
                <a href="{{ route('admin.tickets.index', ['sort' => 'sla']) }}" class="btn btn-soft btn-sm">Antrean</a>
            </div>
            @if ($atRisk->isEmpty())
                <div class="cc-empty"><i class="bi bi-check2-all"></i><div class="fw-semibold text-dark">Tidak ada tiket berisiko</div></div>
            @else
                <div class="table-responsive">
                    <table class="table cc-table">
                        <thead><tr><th>Tiket</th><th>Penangani</th><th>Prioritas</th><th>SLA</th><th class="text-end"></th></tr></thead>
                        <tbody>
                            @foreach ($atRisk as $ticket)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.tickets.show', $ticket) }}" class="ticket-code">{{ $ticket->code }}</a>
                                        <span class="ticket-title d-block text-truncate" style="max-width:280px">{{ $ticket->title }}</span>
                                        <span class="cc-muted" style="font-size:.72rem">{{ $ticket->category->name }} · {{ $ticket->location->label() }}</span>
                                    </td>
                                    <td>
                                        @if ($ticket->assignee)
                                            <div class="d-flex align-items-center gap-2">
                                                <x-avatar :user="$ticket->assignee" size="sm" />
                                                <span style="font-size:.8rem">{{ $ticket->assignee->name }}</span>
                                            </div>
                                        @else
                                            <span class="cc-badge badge-soft-secondary">Belum diambil</span>
                                        @endif
                                    </td>
                                    <td><x-priority-badge :priority="$ticket->priority" /></td>
                                    <td><x-sla-badge :sla="$ticket->slaIndicator()" /></td>
                                    <td class="text-end"><a href="{{ route('admin.tickets.show', $ticket) }}" class="btn btn-outline-primary btn-sm">Buka</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="cc-card h-100">
                    <div class="cc-card-header">
                        <h2 class="cc-card-title">Tiket per kategori</h2>
                        <span class="cc-muted" style="font-size:.76rem">{{ $adminCount }} admin aktif</span>
                    </div>
                    <div class="cc-card-body">
                        @php($maxCategory = max(1, (int) $byCategory->max('tickets_count')))
                        @forelse ($byCategory as $category)
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span style="font-size:.82rem">
                                        <i class="bi {{ $category->group->value === 'IT' ? 'bi-pc-display' : 'bi-building' }} cc-muted me-1"></i>
                                        {{ $category->name }}
                                    </span>
                                    <span class="fw-semibold" style="font-size:.8rem">{{ $category->tickets_count }}</span>
                                </div>
                                <div class="cc-progress">
                                    <span style="width: {{ round($category->tickets_count / $maxCategory * 100) }}%; background: linear-gradient(90deg,#2A1C87,#38bdf8)"></span>
                                </div>
                            </div>
                        @empty
                            <div class="cc-muted" style="font-size:.82rem">Belum ada data kategori.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="cc-card h-100">
                    <div class="cc-card-header">
                        <h2 class="cc-card-title">Tiket masuk 7 hari</h2>
                        <span class="cc-muted" style="font-size:.76rem">{{ $totalCount }} total tiket</span>
                    </div>
                    <div class="cc-card-body">
                        <div class="cc-mini-chart">
                            @foreach ($trend as $day)
                                <div class="bar" title="{{ $day['date'] }}: {{ $day['count'] }} tiket">
                                    <span style="height: {{ max(4, round($day['count'] / $trendMax * 100)) }}%"></span>
                                    <small>{{ $day['label'] }}</small>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="cc-card mb-4">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Kesehatan SLA</h2>
                <a href="{{ route('admin.sla.index') }}" class="cc-link" style="font-size:.76rem">Atur</a>
            </div>
            <div class="cc-card-body">
                <div class="d-flex justify-content-between align-items-end mb-2">
                    <div>
                        <div class="cc-muted" style="font-size:.72rem">Tiket aktif</div>
                        <div class="fw-bold" style="font-size:1.4rem">{{ $slaTotal }}</div>
                    </div>
                    <span class="cc-badge badge-soft-{{ $overdueCount > 0 ? 'danger' : 'success' }}">
                        {{ $overdueCount > 0 ? 'Perlu perhatian' : 'Sehat' }}
                    </span>
                </div>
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
            </div>
        </div>

        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Aksi cepat</h2></div>
            <div class="cc-card-body d-grid gap-2">
                <a href="{{ route('admin.tickets.index', ['assignee' => 'unassigned', 'status' => 'open']) }}" class="btn btn-soft text-start">
                    <i class="bi bi-inbox me-1"></i> Ambil tiket dari antrean <span class="cc-muted">({{ $unassignedCount }})</span>
                </a>
                <a href="{{ route('admin.tickets.index', ['assignee' => 'me']) }}" class="btn btn-soft text-start">
                    <i class="bi bi-person-check me-1"></i> Tugas saya <span class="cc-muted">({{ $mineCount }})</span>
                </a>
                <a href="{{ route('admin.audit.index') }}" class="btn btn-soft text-start">
                    <i class="bi bi-journal-text me-1"></i> Audit trail terbaru
                </a>
                <a href="{{ route('admin.reports.index') }}" class="btn btn-soft text-start">
                    <i class="bi bi-download me-1"></i> Laporan periode
                </a>
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Aktivitas terbaru</h2></div>
            <div class="cc-card-body">
                @forelse ($recentHistories as $history)
                    <div class="d-flex gap-2 py-2 border-bottom">
                        <span class="cc-badge badge-soft-{{ $history->badge() }} align-self-start mt-1" style="font-size:.6rem">
                            <i class="bi bi-activity"></i>
                        </span>
                        <div class="min-w-0">
                            <div style="font-size:.79rem">
                                <strong>{{ $history->user?->name ?? 'Sistem' }}</strong> · {{ $history->actionLabel() }}
                            </div>
                            <div class="cc-muted text-truncate" style="font-size:.73rem">
                                {{ $history->ticket?->code ?? '-' }} · {{ $history->created_at->diffForHumans() }}
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="cc-muted" style="font-size:.82rem">Belum ada aktivitas.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
