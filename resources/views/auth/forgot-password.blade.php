@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
<div class="cc-auth-solo">
    <a href="{{ route('login') }}" class="cc-auth-back"><i class="bi bi-arrow-left"></i> Kembali ke halaman masuk</a>

    <div class="cc-auth-solo-head">
        <span class="cc-auth-logo"><i class="bi bi-key"></i></span>
        <h1>Lupa Password</h1>
        <p>Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat password baru.</p>
    </div>

    @if (session('success'))
        <div class="cc-auth-alert success">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="cc-auth-alert danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="cc-auth-form">
        @csrf
        <div class="cc-auth-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}"
                   class="cc-auth-input" placeholder="nama@kampus.ac.id" required autofocus autocomplete="username">
        </div>

        <button type="submit" class="cc-auth-submit">Kirim Tautan Reset</button>
    </form>

    <p class="cc-auth-hint">
        Pada lingkungan lokal, email reset ditulis ke <code>storage/logs/laravel.log</code>.
    </p>
</div>
@endsection
