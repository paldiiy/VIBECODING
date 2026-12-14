@extends('layouts.error')

@section('title', '403 Akses Ditolak')

@section('content')
<x-error-card code="403" title="Akses ditolak" tone="danger" icon="bi-shield-lock">
    <p class="cc-error-lead">
        {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak berhak membuka halaman ini.' }}
    </p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-info-circle me-1"></i>Kenapa ini terjadi?</div>
        Halaman yang Anda buka membutuhkan role atau hak kepemilikan tertentu. Pastikan Anda masuk
        dengan akun yang sesuai, lalu kembali ke area yang menjadi hak Anda.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="btn btn-primary">
                <i class="bi bi-grid-1x2 me-1"></i> Ke dashboard
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk</a>
        @endauth
        <a href="{{ url()->previous() }}" class="btn btn-soft"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
    </div>
</x-error-card>
@endsection
