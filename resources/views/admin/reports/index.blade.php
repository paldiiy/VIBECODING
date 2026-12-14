@extends('layouts.app')

@section('title', 'Laporan')
@section('heading', 'Laporan & Ekspor')
@section('subheading', 'Ringkasan tiket per periode dan unduhan CSV')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger border-0" style="border-radius:12px">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <div class="fw-semibold mb-1" style="font-size:.85rem">Periode laporan tidak valid:</div>
                <ul class="mb-0 ps-3" style="font-size:.82rem">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="cc-card mb-4">
    <div class="cc-card-body">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-lg-3">
                <label class="form-label">Dari tanggal</label>
                <input type="date" name="from" value="{{ $from->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-6 col-lg-3">
                <label class="form-label">Sampai tanggal</label>
                <input type="date" name="to" value="{{ $to->format('Y-m-d') }}" class="form-control">
            </div>
            <div class="col-12 col-lg-2">
                <button class="btn btn-primary w-100">Terapkan</button>
            </div>
            <div class="col-12 col-lg-4 d-flex gap-2">
                <a href="{{ route('admin.reports.export', ['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d')]) }}"
                   class="btn btn-outline-primary flex-grow-1"><i class="bi bi-filetype-csv me-1"></i> Ekspor CSV</a>
                <button type="button" class="btn btn-soft" onclick="window.print()" aria-label="Cetak ringkasan laporan" title="Cetak ringkasan">
                    <i class="bi bi-printer" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Tiket dibuat</span>
                <span class="cc-stat-icon tone-primary mb-0"><i class="bi bi-ticket-perforated"></i></span>
            </div>
            <div class="cc-kpi-value">{{ number_format($total, 0, ',', '.') }}</div>
            <div class="cc-kpi-foot">Periode terpilih</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Selesai</span>
                <span class="cc-stat-icon tone-success mb-0"><i class="bi bi-check2-circle"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $byStatus[\App\Enums\TicketStatus::Resolved->value] ?? 0 }}</div>
            <div class="cc-kpi-foot">{{ $resolutionRate }}% dari tiket periode</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Rata-rata selesai</span>
                <span class="cc-stat-icon tone-warning mb-0"><i class="bi bi-stopwatch"></i></span>
            </div>
            <div class="cc-kpi-value">{{ number_format($avgResolutionHours, 1, ',', '.') }}<span style="font-size:.9rem"> jam</span></div>
            <div class="cc-kpi-foot">Dihitung dari tiket Resolved</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Rata-rata rating</span>
                <span class="cc-stat-icon tone-info mb-0"><i class="bi bi-star"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $avgRating > 0 ? number_format($avgRating, 1, ',', '.') : '-' }}</div>
            <div class="cc-kpi-foot">{{ $ratedCount }} tiket sudah dinilai</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Lewat SLA</span>
                <span class="cc-stat-icon tone-danger mb-0"><i class="bi bi-alarm"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $overdueCount }}</div>
            <div class="cc-kpi-foot">Tiket aktif yang terlambat</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Respons terlambat</span>
                <span class="cc-stat-icon tone-warning mb-0"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $responseBreachedCount }}</div>
            <div class="cc-kpi-foot">Belum direspons melewati target</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Komentar</span>
                <span class="cc-stat-icon tone-info mb-0"><i class="bi bi-chat-dots"></i></span>
            </div>
            <div class="cc-kpi-value">{{ number_format($commentCount, 0, ',', '.') }}</div>
            <div class="cc-kpi-foot">Diskusi pada tiket periode</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Tingkat penyelesaian</span>
                <span class="cc-stat-icon tone-success mb-0"><i class="bi bi-graph-up-arrow"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $resolutionRate }}%</div>
            <div class="cc-kpi-foot">Resolved / total tiket</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="cc-card h-100">
            <div class="cc-card-header"><h2 class="cc-card-title">Distribusi status</h2></div>
            <div class="cc-card-body">
                @foreach ($statuses as $status)
                    @php($value = (int) ($byStatus[$status->value] ?? 0))
                    @php($percent = $total > 0 ? round($value / $total * 100) : 0)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <x-status-badge :status="$status" />
                            <span class="fw-semibold" style="font-size:.8rem">{{ $value }} <span class="cc-muted fw-normal">({{ $percent }}%)</span></span>
                        </div>
                        <div class="cc-progress"><span style="width: {{ $percent }}%; background:#1d4ed8"></span></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="cc-card h-100">
            <div class="cc-card-header"><h2 class="cc-card-title">Distribusi prioritas</h2></div>
            <div class="cc-card-body">
                @foreach ($priorities as $priority)
                    @php($value = (int) ($byPriority[$priority->value] ?? 0))
                    @php($percent = $total > 0 ? round($value / $total * 100) : 0)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <x-priority-badge :priority="$priority" />
                            <span class="fw-semibold" style="font-size:.8rem">{{ $value }} <span class="cc-muted fw-normal">({{ $percent }}%)</span></span>
                        </div>
                        <div class="cc-progress"><span style="width: {{ $percent }}%; background:#0ea5e9"></span></div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="cc-card">
            <div class="cc-card-header">
                <h2 class="cc-card-title">Tiket per kategori</h2>
                <span class="cc-muted" style="font-size:.76rem">Periode {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}</span>
            </div>
            <div class="table-responsive">
                <table class="table cc-table">
                    <thead><tr><th>Kategori</th><th>Grup</th><th class="text-end">Jumlah tiket</th></tr></thead>
                    <tbody>
                        @foreach ($byCategory as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td><span class="cc-badge badge-soft-{{ $category->group->badge() }}">{{ $category->group->value }}</span></td>
                                <td class="text-end fw-semibold">{{ $category->tickets_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
