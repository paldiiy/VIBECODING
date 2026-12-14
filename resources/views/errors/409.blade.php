@extends('layouts.error')

@section('title', '409 Conflict')

@section('content')
@php($detail = $message ?? (isset($exception) ? $exception->getMessage() : 'Tiket sudah diubah pengguna lain.'))

<x-error-card code="409" title="Tiket sudah diubah" tone="danger" icon="bi-shield-exclamation">
    <p class="cc-error-lead">{{ $detail }}</p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Apa yang terjadi?</div>
        Admin lain menyimpan perubahan lebih dulu sehingga versi yang Anda kirim sudah kedaluwarsa.
        Permintaan Anda ditolak dan <strong>tidak ada data yang berubah</strong>. Muat ulang halaman
        untuk melihat versi terbaru, lalu ulangi aksi bila masih diperlukan.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <button class="btn btn-primary" onclick="window.location.reload()">
            <i class="bi bi-arrow-clockwise me-1"></i> Muat ulang halaman
        </button>
        <a href="{{ auth()->user()?->isAdmin() ? route('admin.tickets.index') : route('tickets.index') }}" class="btn btn-soft">
            Kembali ke daftar tiket
        </a>
    </div>
</x-error-card>
@endsection
