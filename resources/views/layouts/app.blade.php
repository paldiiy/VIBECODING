<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · CampusCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="cc-body">
<a class="cc-skip-link" href="#main-content">Lewati ke konten utama</a>
@include('partials.navbar')

<div class="cc-page">
    @hasSection('banner')
        @yield('banner')
    @endif

    @hasSection('heading')
        <div class="cc-page-head">
            <div>
                <h1 class="cc-page-title">@yield('heading')</h1>
                @hasSection('subheading')
                    <p class="cc-page-sub">@yield('subheading')</p>
                @endif
            </div>
            @hasSection('page-actions')
                <div class="cc-page-actions">@yield('page-actions')</div>
            @endif
        </div>
    @endif

    <main id="main-content" class="cc-content">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="cc-footer d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} CampusCare · Helpdesk Fasilitas Kampus</span>
        <span class="d-none d-sm-inline">Zona waktu: {{ config('app.timezone') }}</span>
    </footer>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body>
</html>
