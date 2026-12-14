@extends('layouts.app')

@section('title', 'Pengaturan SLA')
@section('heading', 'Pengaturan SLA')
@section('subheading', 'Target respons dan penyelesaian dihitung dalam jam kalender sejak tiket dibuat')

@section('content')
@php
    $health = [
        ['key' => 'aman', 'label' => 'Aman', 'dot' => 'aman'],
        ['key' => 'hampir_terlambat', 'label' => 'Hampir Terlambat', 'dot' => 'hampir'],
        ['key' => 'terlambat', 'label' => 'Terlambat', 'dot' => 'terlambat'],
    ];
    $percent = fn (int $value) => $activeTotal > 0 ? round($value / $activeTotal * 100) : 0;
@endphp

@if ($errors->any())
    <div class="alert alert-danger border-0" style="border-radius:12px">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <div class="fw-semibold mb-1" style="font-size:.85rem">Kebijakan SLA belum disimpan:</div>
                <ul class="mb-0 ps-3" style="font-size:.82rem">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="cc-kpi">
            <div class="cc-kpi-top">
                <span class="cc-kpi-label">Tiket aktif</span>
                <span class="cc-stat-icon tone-primary mb-0"><i class="bi bi-ticket-perforated"></i></span>
            </div>
            <div class="cc-kpi-value">{{ $activeTotal }}</div>
            <div class="cc-kpi-foot">Belum Resolved</div>
        </div>
    </div>
    @foreach ($health as $item)
        <div class="col-6 col-xl-3">
            <div class="cc-kpi">
                <div class="cc-kpi-top">
                    <span class="cc-kpi-label">{{ $item['label'] }}</span>
                    <span class="cc-dot-{{ $item['dot'] }}"></span>
                </div>
                <div class="cc-kpi-value">{{ $summary[$item['key']] }}</div>
                <div class="cc-kpi-foot">{{ $percent($summary[$item['key']]) }}% dari tiket aktif</div>
            </div>
        </div>
    @endforeach
</div>

<form method="POST" action="{{ route('admin.sla.update') }}">
    @csrf @method('PUT')

    <div class="cc-card mb-4">
        <div class="cc-card-header">
            <div>
                <h2 class="cc-card-title">Target per prioritas</h2>
                <div class="cc-muted" style="font-size:.76rem">Perubahan berlaku untuk tiket baru; tiket berjalan hanya berubah saat prioritas diubah.</div>
            </div>
            <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan</button>
        </div>
        <div class="table-responsive">
            <table class="table cc-table">
                <thead>
                    <tr>
                        <th>Prioritas</th>
                        <th>Contoh kasus</th>
                        <th class="text-center">Tiket</th>
                        <th style="width:200px">Target diambil (jam)</th>
                        <th style="width:200px">Target selesai (jam)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($priorities as $priority)
                        @php($policy = $policies[$priority->value])
                        <tr>
                            <td><x-priority-badge :priority="$priority" /></td>
                            <td class="cc-muted" style="font-size:.8rem">
                                {{ match ($priority->value) {
                                    'darurat' => 'Korsleting, kebocoran besar',
                                    'tinggi' => 'Internet satu gedung mati',
                                    'sedang' => 'Proyektor atau AC kelas rusak',
                                    default => 'Kursi rusak, cat mengelupas',
                                } }}
                            </td>
                            <td class="text-center cc-muted">{{ (int) ($ticketCounts[$priority->value] ?? 0) }}</td>
                            <td>
                                <input type="number" min="1" max="720"
                                       class="form-control @error('policies.'.$priority->value.'.response_hours') is-invalid @enderror"
                                       name="policies[{{ $priority->value }}][response_hours]"
                                       value="{{ old("policies.{$priority->value}.response_hours", $policy->response_hours) }}" required>
                                @error('policies.'.$priority->value.'.response_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </td>
                            <td>
                                <input type="number" min="1" max="1440"
                                       class="form-control @error('policies.'.$priority->value.'.resolution_hours') is-invalid @enderror"
                                       name="policies[{{ $priority->value }}][resolution_hours]"
                                       value="{{ old("policies.{$priority->value}.resolution_hours", $policy->resolution_hours) }}" required>
                                @error('policies.'.$priority->value.'.resolution_hours')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="cc-card h-100">
                <div class="cc-card-header"><h2 class="cc-card-title">Cara indikator dihitung</h2></div>
                <div class="cc-card-body">
                    <div class="d-flex gap-2 mb-2"><span class="cc-badge badge-soft-success">Aman</span><span class="cc-muted" style="font-size:.82rem">Pemakaian waktu &lt; 75%.</span></div>
                    <div class="d-flex gap-2 mb-2"><span class="cc-badge badge-soft-warning">Hampir Terlambat</span><span class="cc-muted" style="font-size:.82rem">Pemakaian 75%–100%.</span></div>
                    <div class="d-flex gap-2"><span class="cc-badge badge-soft-danger">Terlambat</span><span class="cc-muted" style="font-size:.82rem">Melewati target penyelesaian.</span></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="cc-card h-100">
                <div class="cc-card-header"><h2 class="cc-card-title">Saat tiket dibuka ulang</h2></div>
                <div class="cc-card-body cc-muted" style="font-size:.83rem">
                    Target respons dan penyelesaian dihitung ulang dari waktu pembukaan ulang.
                    Penangani dilepas dan tiket kembali ke antrean sebagai <strong>Open</strong>.
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="cc-card h-100">
                <div class="cc-card-header"><h2 class="cc-card-title">Saat prioritas berubah</h2></div>
                <div class="cc-card-body cc-muted" style="font-size:.83rem">
                    Admin dapat mengubah prioritas tiket yang belum Resolved. Target SLA langsung
                    dihitung ulang dan perubahan tercatat lengkap di audit trail.
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
