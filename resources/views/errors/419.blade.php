@extends('layouts.error')

@section('title', '419 Sesi Berakhir')

@section('content')
<x-error-card code="419" title="Sesi Anda berakhir" tone="warning" icon="bi-hourglass-split">
    <p class="cc-error-lead">
        Halaman terlalu lama dibiarkan terbuka sehingga token keamanan kedaluwarsa. Tidak ada data yang berubah.
    </p>

    <div class="cc-soft-bg p-3 text-start mb-4" style="font-size:.82rem">
        <div class="fw-semibold mb-1"><i class="bi bi-shield-check me-1"></i>Kenapa token kedaluwarsa?</div>
        Token CSRF melindungi formulir dari permintaan palsu. Muat ulang halaman, lalu kirim ulang formulir
        selama sesi Anda masih aktif.
    </div>

    <div class="d-flex flex-wrap justify-content-center gap-2">
        <button class="btn btn-primary" onclick="window.location.reload()"><i class="bi bi-arrow-clockwise me-1"></i> Muat ulang</button>
        <a href="{{ route('login') }}" class="btn btn-soft"><i class="bi bi-box-arrow-in-right me-1"></i> Masuk kembali</a>
    </div>
</x-error-card>
@endsection
