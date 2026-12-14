@extends('layouts.error')

@section('title', '404 Halaman Tidak Ditemukan')

@section('content')
<x-error-card code="404" title="Halaman tidak ditemukan" tone="info" icon="bi-compass">
    <p class="cc-error-lead">
        Alamat yang Anda tuju tidak tersedia, sudah dipindahkan, atau tidak pernah ada.
    </p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-lightbulb me-1"></i>Yang bisa Anda lakukan</div>
        Periksa kembali tautan, gunakan menu navigasi, atau kembali ke beranda untuk mencari halaman yang benar.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <a href="{{ route('home') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i> Ke beranda</a>
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="btn btn-soft">
                <i class="bi bi-grid-1x2 me-1"></i> Dashboard
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-soft"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
        @endauth
    </div>
</x-error-card>
@endsection
