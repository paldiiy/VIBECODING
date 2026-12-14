<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CampusCare') · Helpdesk Fasilitas Kampus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="cc-body">
<a class="cc-skip-link" href="#main-content">Lewati ke konten utama</a>
<nav class="cc-public-nav sticky-top" aria-label="Navigasi utama">
    <a href="{{ route('home') }}" class="cc-brand p-0">
        <span class="cc-brand-mark"><i class="bi bi-shield-check"></i></span>
        <span>
            <span class="cc-brand-name d-block" style="color:var(--cc-ink)">CampusCare</span>
            <span class="cc-brand-sub">Helpdesk Kampus</span>
        </span>
    </a>
    <div class="d-flex align-items-center gap-2">
        @auth
            <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('dashboard') }}" class="btn btn-primary btn-sm px-3">
                <i class="bi bi-grid-1x2 me-1"></i> Dashboard
            </a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-3">Masuk</a>
        @endauth
    </div>
</nav>

<main id="main-content">
@yield('content')
</main>

<footer style="background:#0b1f3a; color:#93a9c7" class="py-4 mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-2">
            <span class="cc-brand-mark" style="width:32px;height:32px;font-size:.9rem"><i class="bi bi-shield-check"></i></span>
            <span style="font-size:.82rem">CampusCare · Helpdesk Fasilitas Kampus</span>
        </div>
        <div style="font-size:.75rem">&copy; {{ date('Y') }} · Laporan Anda, prioritas kami.</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
