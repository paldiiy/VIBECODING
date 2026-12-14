@extends('layouts.error')

@section('title', '429 Terlalu Banyak Permintaan')

@section('content')
<x-error-card code="429" title="Terlalu banyak permintaan" tone="warning" icon="bi-speedometer2">
    <p class="cc-error-lead">
        Anda mengirim permintaan terlalu sering dalam waktu singkat. Sistem membatasi agar layanan tetap aman dan stabil.
    </p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-clock-history me-1"></i>Tunggu sebentar</div>
        Coba lagi setelah satu menit. Jika Anda lupa password, gunakan tautan pemulihan satu kali saja
        dan periksa kotak masuk email Anda.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ route('home') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Ke beranda</a>
        <a href="{{ route('login') }}" class="btn btn-soft"><i class="bi bi-box-arrow-in-right me-1"></i> Halaman masuk</a>
    </div>
</x-error-card>
@endsection
