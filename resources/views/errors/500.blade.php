@extends('layouts.error')

@section('title', '500 Kesalahan Server')

@section('content')
<x-error-card code="500" title="Terjadi kesalahan pada server" tone="danger" icon="bi-cloud-slash">
    <p class="cc-error-lead">
        Permintaan Anda tidak dapat diproses saat ini. Tim teknis dapat memeriksa catatan aplikasi untuk mengetahui penyebabnya.
    </p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-tools me-1"></i>Langkah aman</div>
        Muat ulang halaman beberapa saat lagi. Bila masalah berulang, hubungi admin kampus dan sertakan
        waktu kejadian agar penelusuran lebih cepat.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <button class="btn btn-primary" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise me-1"></i> Muat ulang</button>
        <a href="{{ route('home') }}" class="btn btn-soft"><i class="bi bi-house me-1"></i> Ke beranda</a>
    </div>
</x-error-card>
@endsection
