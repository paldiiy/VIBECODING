@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<div class="cc-auth-card">
    <section class="cc-auth-brand">
        <div class="cc-auth-brand-inner">
            <span class="cc-auth-logo"><i class="bi bi-shield-check"></i></span>
            <h1>Selamat Datang</h1>
            <h2>di CampusCare</h2>
            <p>Laporkan kerusakan fasilitas kampus dan pantau penanganannya.</p>
            <div class="cc-auth-note">
                Belum punya akun?<br>Hubungi admin kampus.
            </div>
        </div>
    </section>

    <section class="cc-auth-panel">
        <h2 class="cc-auth-title">Masuk</h2>

        @if (session('success'))
            <div class="cc-auth-alert success" role="status">
                <i class="bi bi-check-circle-fill"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="cc-auth-alert danger" role="alert">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="cc-auth-form">
            @csrf

            <div class="cc-auth-field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       class="cc-auth-input @error('email') is-invalid @enderror"
                       placeholder="nama@kampus.ac.id" required autofocus autocomplete="username">
            </div>

            <div class="cc-auth-field">
                <label for="password">Password</label>
                <div class="cc-auth-input-wrap">
                    <input type="password" id="password" name="password"
                           class="cc-auth-input @error('password') is-invalid @enderror"
                           placeholder="Masukkan password" required autocomplete="current-password">
                    <button type="button" class="cc-auth-eye" data-toggle-password="#password" aria-label="Tampilkan password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <div class="cc-auth-row">
                <a href="{{ route('password.request') }}" class="cc-auth-link">Lupa Password?</a>
            </div>

            <button type="submit" class="cc-auth-submit">Masuk</button>
        </form>

        <div class="cc-auth-foot">
            &copy; {{ date('Y') }} CampusCare · Helpdesk Fasilitas Kampus
        </div>
    </section>
</div>
@endsection
