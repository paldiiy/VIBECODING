@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
<div class="cc-auth-solo">
    <div class="cc-auth-solo-head">
        <span class="cc-auth-logo"><i class="bi bi-shield-lock"></i></span>
        <h1>Buat Password Baru</h1>
        <p>Tentukan password baru untuk akun <strong>{{ $request->email }}</strong>.</p>
    </div>

    @if ($errors->any())
        <div class="cc-auth-alert danger">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" class="cc-auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="cc-auth-field">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" value="{{ old('email', $request->email) }}"
                   class="cc-auth-input" required autocomplete="username">
        </div>

        <div class="cc-auth-field">
            <label for="password">Password baru</label>
            <input type="password" id="password" name="password"
                   class="cc-auth-input" placeholder="Minimal 8 karakter" required autocomplete="new-password">
        </div>

        <div class="cc-auth-field">
            <label for="password_confirmation">Ulangi password baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="cc-auth-input" placeholder="Ulangi password" required autocomplete="new-password">
        </div>

        <button type="submit" class="cc-auth-submit">Simpan Password</button>
    </form>
</div>
@endsection
