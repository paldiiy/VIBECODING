@extends('layouts.app')

@section('title', 'Profil')
@section('heading', 'Profil Saya')
@section('subheading', 'Perbarui data diri dan keamanan akun')

@section('content')
@if ($errors->any())
    <div class="alert alert-danger border-0" style="border-radius:12px">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-exclamation-triangle-fill mt-1"></i>
            <div>
                <div class="fw-semibold mb-1" style="font-size:.85rem">Periksa kembali isian Anda:</div>
                <ul class="mb-0 ps-3" style="font-size:.82rem">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif

<div class="row g-4">
    <div class="col-lg-4">
        <div class="cc-card mb-4">
            <div class="cc-card-body text-center">
                <x-avatar :user="$user" size="lg" />
                <h2 class="h6 fw-bold mt-3 mb-1">{{ $user->name }}</h2>
                <div class="cc-muted" style="font-size:.8rem">{{ $user->email }}</div>
                <div class="d-flex justify-content-center gap-2 mt-2">
                    <span class="cc-badge badge-soft-primary">{{ $user->role->label() }}</span>
                    @if ($user->nim)
                        <span class="cc-badge badge-soft-secondary">NIM {{ $user->nim }}</span>
                    @endif
                </div>
                <div class="cc-divider my-3"></div>
                <div class="d-flex justify-content-between" style="font-size:.78rem">
                    <span class="cc-muted">Bergabung</span>
                    <span class="fw-semibold">{{ $user->created_at->translatedFormat('d M Y') }}</span>
                </div>
                <div class="d-flex justify-content-between mt-1" style="font-size:.78rem">
                    <span class="cc-muted">Status akun</span>
                    <span class="cc-badge badge-soft-{{ $user->is_active ? 'success' : 'danger' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                </div>
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header"><h2 class="cc-card-title">Statistik saya</h2></div>
            <div class="cc-card-body">
                @if ($user->isMahasiswa())
                    <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem">
                        <span class="cc-muted">Tiket dibuat</span>
                        <span class="fw-bold">{{ $totalTickets }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem">
                        <span class="cc-muted">Tiket selesai</span>
                        <span class="fw-bold">{{ $resolvedTickets }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2" style="font-size:.82rem">
                        <span class="cc-muted">Rata-rata rating diberikan</span>
                        <span class="fw-bold">{{ $avgRating > 0 ? number_format($avgRating, 1, ',', '.') . '/5' : '—' }}</span>
                    </div>
                @endif
                @if ($user->isAdmin())
                    <div class="cc-divider my-2"></div>
                    <div class="d-flex justify-content-between py-2 border-bottom" style="font-size:.82rem">
                        <span class="cc-muted">Tiket ditangani</span>
                        <span class="fw-bold">{{ $handledTickets }}</span>
                    </div>
                    <div class="d-flex justify-content-between py-2" style="font-size:.82rem">
                        <span class="cc-muted">Ditangani sampai selesai</span>
                        <span class="fw-bold">{{ $handledResolved }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="cc-card mb-4">
            <div class="cc-card-header"><h2 class="cc-card-title">Data diri</h2></div>
            <div class="cc-card-body">
                <form method="POST" action="{{ route('profile.update') }}" class="row g-3">
                    @csrf @method('PUT')
                    <div class="col-md-6">
                        <label class="form-label" for="name">Nama lengkap</label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                               value="{{ old('name', $user->name) }}" minlength="3" maxlength="100" autocomplete="name" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="nim">NIM {{ $user->isAdmin() ? '(tidak wajib)' : '' }}</label>
                        <input type="text" class="form-control @error('nim') is-invalid @enderror" id="nim" name="nim"
                               value="{{ old('nim', $user->nim) }}" maxlength="30" @required($user->isMahasiswa())>
                        @error('nim')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                               value="{{ old('email', $user->email) }}" maxlength="150" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 text-end">
                        <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="cc-card">
            <div class="cc-card-header">
                <div>
                    <h2 class="cc-card-title">Ubah password</h2>
                    <div class="cc-muted" style="font-size:.76rem">Gunakan minimal 8 karakter dan jangan bagikan password Anda.</div>
                </div>
            </div>
            <div class="cc-card-body">
                <form method="POST" action="{{ route('profile.password') }}" class="row g-3">
                    @csrf @method('PUT')
                    <div class="col-12">
                        <label class="form-label" for="current_password">Password saat ini</label>
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                               id="current_password" name="current_password" autocomplete="current-password" required>
                        @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password">Password baru</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" minlength="8" autocomplete="new-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="password_confirmation">Ulangi password baru</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                               minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="col-12 text-end">
                        <button class="btn btn-primary"><i class="bi bi-shield-lock me-1"></i> Ubah password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
