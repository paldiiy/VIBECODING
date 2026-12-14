@extends('layouts.error')

@section('title', '422 Transisi Ditolak')

@section('content')
@php($detail = $message ?? (isset($exception) ? $exception->getMessage() : 'Perubahan status tidak diizinkan.'))

<x-error-card code="422" title="Perubahan tidak diizinkan" tone="warning" icon="bi-sign-stop">
    <p class="cc-error-lead">{{ $detail }}</p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-2"><i class="bi bi-diagram-3 me-1"></i>Transisi status yang sah</div>
        <ul class="mb-0 ps-3">
            <li>Open &rarr; In Progress (ambil tiket)</li>
            <li>In Progress &rarr; Open (lepas, wajib alasan)</li>
            <li>In Progress &rarr; In Progress (alihkan ke admin lain)</li>
            <li>In Progress &rarr; Resolved (wajib catatan)</li>
            <li>Resolved &rarr; Open (buka ulang oleh pelapor, maks. 3 hari)</li>
        </ul>
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ url()->previous() }}" class="btn btn-primary"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        <a href="{{ auth()->user()?->isAdmin() ? route('admin.tickets.index') : route('tickets.index') }}" class="btn btn-soft">
            Daftar tiket
        </a>
    </div>
</x-error-card>
@endsection
