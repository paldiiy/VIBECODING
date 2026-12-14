<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Terjadi kesalahan') &middot; CampusCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="cc-body cc-error-body">
<a class="cc-skip-link" href="#main-content">Lewati ke konten utama</a>

<nav class="cc-public-nav">
    <a href="{{ route('home') }}" class="cc-brand p-0">
        <span class="cc-brand-mark"><i class="bi bi-shield-check" aria-hidden="true"></i></span>
        <span>
            <span class="cc-brand-name d-block" style="color:var(--cc-ink)">CampusCare</span>
            <span class="cc-brand-sub">Helpdesk Kampus</span>
        </span>
    </a>
    <div class="d-flex align-items-center gap-2">
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-grid-1x2 me-1" aria-hidden="true"></i> Dashboard
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-3">Masuk</a>
        @endauth
    </div>
</nav>

<main id="main-content" class="cc-error-main">
    @yield('content')
</main>

<footer class="cc-error-footer">
    <span>&copy; {{ date('Y') }} CampusCare &middot; Helpdesk Fasilitas Kampus</span>
    <span>Zona waktu: {{ config('app.timezone') }}</span>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
