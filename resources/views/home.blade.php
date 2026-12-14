@extends('layouts.public')

@section('title', 'Laporkan Kerusakan Fasilitas Kampus')

@section('content')
<section class="cc-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                <span class="cc-badge badge-soft-primary mb-3"><i class="bi bi-broadcast"></i> Helpdesk resmi fasilitas kampus</span>
                <h1>Fasilitas rusak?<br><span style="color:var(--cc-primary)">Laporkan lewat CampusCare.</span></h1>
                <p class="lead mt-3 mb-4">
                    AC mati, internet putus, proyektor bermasalah, atau kursi patah — kirim satu laporan,
                    lalu pantau status dan target penyelesaiannya sampai tuntas.
                </p>

                <div class="d-flex flex-wrap gap-2 mb-4">
                    @auth
                        <a href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('tickets.create') }}" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-plus-circle me-1"></i> {{ auth()->user()->isAdmin() ? 'Buka Dashboard Admin' : 'Buat Pengaduan' }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary px-4 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke CampusCare
                        </a>
                    @endauth
                </div>

                <div class="d-flex flex-wrap gap-4">
                    <div>
                        <div class="fw-bold fs-5">{{ number_format($resolvedCount, 0, ',', '.') }}</div>
                        <div class="cc-muted" style="font-size:.76rem">Tiket terselesaikan</div>
                    </div>
                    <div>
                        <div class="fw-bold fs-5">{{ $avgRating > 0 ? number_format($avgRating, 1, ',', '.') . ' / 5' : '—' }}</div>
                        <div class="cc-muted" style="font-size:.76rem">Rating layanan</div>
                    </div>
                    <div>
                        <div class="fw-bold fs-5">{{ $categoryCount }}</div>
                        <div class="cc-muted" style="font-size:.76rem">Kategori fasilitas</div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="cc-hero-art">
                    <div class="d-flex justify-content-between align-items-center px-2 pt-2 pb-3">
                        <div>
                            <div class="fw-bold" style="font-size:.9rem">Tiket terbaru</div>
                            <div class="cc-muted" style="font-size:.74rem">Antrean helpdesk kampus</div>
                        </div>
                        <span class="cc-badge badge-soft-success"><span class="cc-dot"></span>Live</span>
                    </div>

                    <div class="cc-mock-row">
                        <span class="cc-badge badge-soft-danger"><span class="cc-dot"></span>Open</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" style="font-size:.8rem">AC kelas A101 tidak dingin</div>
                            <div class="cc-muted" style="font-size:.7rem">CC-2026-0012 · Gedung A</div>
                        </div>
                        <i class="bi bi-flag-fill text-danger" style="font-size:.7rem"></i>
                    </div>
                    <div class="cc-mock-row">
                        <span class="cc-badge badge-soft-warning"><span class="cc-dot"></span>In Progress</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" style="font-size:.8rem">Jaringan lab komputer lambat</div>
                            <div class="cc-muted" style="font-size:.7rem">CC-2026-0007 · Lab A201</div>
                        </div>
                        <span class="cc-avatar sm">ST</span>
                    </div>
                    <div class="cc-mock-row">
                        <span class="cc-badge badge-soft-success"><span class="cc-dot"></span>Resolved</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" style="font-size:.8rem">Proyektor mati saat presentasi</div>
                            <div class="cc-muted" style="font-size:.7rem">CC-2026-0005 · Gedung B</div>
                        </div>
                        <span class="text-warning" style="font-size:.7rem">★★★★★</span>
                    </div>
                    <div class="cc-mock-row">
                        <span class="cc-badge badge-soft-info"><span class="cc-dot"></span>SLA</span>
                        <div class="flex-grow-1">
                            <div class="fw-semibold" style="font-size:.8rem">Kebocoran pipa toilet lantai 2</div>
                            <div class="cc-muted" style="font-size:.7rem">CC-2026-0003 · Gedung C</div>
                        </div>
                        <span class="cc-badge badge-soft-warning">Hampir</span>
                    </div>

                    <div class="cc-soft-bg mt-3 px-3 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-shield-lock" style="color:var(--cc-primary)"></i>
                        <div style="font-size:.74rem" class="cc-muted">Setiap perubahan dicatat di audit trail: siapa, apa, dan kapan.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cc-section bg-white">
    <div class="container">
        <div class="row align-items-end mb-4">
            <div class="col-md-8">
                <h2 class="cc-section-title mb-2">Kategori fasilitas</h2>
                <p class="cc-muted mb-0">Dua kelompok besar: fasilitas Gedung dan layanan IT kampus.</p>
            </div>
        </div>

        <div class="row g-3">
            @foreach ($categories as $category)
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="cc-cat-chip">
                        <i class="bi {{ $category->group->value === 'IT' ? 'bi-pc-display' : 'bi-building' }}"></i>
                        <span class="flex-grow-1">{{ $category->name }}</span>
                        <span class="cc-badge badge-soft-{{ $category->group->badge() }}">{{ $category->group->value }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="cc-section" style="background:var(--cc-bg)">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="cc-section-title mb-2">Tiga langkah, tiket tuntas</h2>
            <p class="cc-muted mb-0">Tanpa laporan lisan yang mudah hilang.</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="cc-card h-100">
                    <div class="cc-card-body">
                        <span class="cc-stat-icon tone-primary"><i class="bi bi-pencil-square"></i></span>
                        <h3 class="h6 fw-bold">1. Laporkan</h3>
                        <p class="cc-muted mb-0" style="font-size:.84rem">
                            Isi judul, kategori, lokasi, deskripsi, prioritas, dan lampirkan foto (maks. 3 file).
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cc-card h-100">
                    <div class="cc-card-body">
                        <span class="cc-stat-icon tone-warning"><i class="bi bi-person-check"></i></span>
                        <h3 class="h6 fw-bold">2. Ditangani admin</h3>
                        <p class="cc-muted mb-0" style="font-size:.84rem">
                            Tiket masuk antrean, diambil teknisi, dan dipantau terhadap target SLA.
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="cc-card h-100">
                    <div class="cc-card-body">
                        <span class="cc-stat-icon tone-success"><i class="bi bi-patch-check"></i></span>
                        <h3 class="h6 fw-bold">3. Pantau &amp; nilai</h3>
                        <p class="cc-muted mb-0" style="font-size:.84rem">
                            Lihat riwayat penanganan, beri rating, atau buka ulang tiket maksimal 3 hari.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="cc-section bg-white">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-5">
                <h2 class="cc-section-title mb-2">Target SLA per prioritas</h2>
                <p class="cc-muted">Target dihitung dalam jam kalender sejak tiket dibuat. Indikator berubah menjadi
                    <span class="cc-badge badge-soft-warning">Hampir Terlambat</span> saat 75% waktu terpakai.</p>
                <a href="{{ route('login') }}" class="cc-link">Masuk untuk mulai melapor <i class="bi bi-arrow-right"></i></a>
            </div>
            <div class="col-lg-7">
                <div class="cc-card overflow-hidden">
                    <table class="table cc-table">
                        <thead>
                            <tr><th>Prioritas</th><th>Contoh</th><th class="text-center">Diambil</th><th class="text-center">Selesai</th></tr>
                        </thead>
                        <tbody>
                            @foreach (\App\Enums\Priority::cases() as $priority)
                                @php($policy = $policies->get($priority->value))
                                <tr>
                                    <td><span class="cc-badge badge-soft-{{ $priority->badge() }}">{{ $priority->label() }}</span></td>
                                    <td>
                                        {{ match ($priority->value) {
                                            'darurat' => 'Korsleting, kebocoran besar',
                                            'tinggi' => 'Internet satu gedung mati',
                                            'sedang' => 'Proyektor atau AC kelas rusak',
                                            default => 'Kursi rusak, cat mengelupas',
                                        } }}
                                    </td>
                                    <td class="text-center">{{ $policy?->response_hours ?? $priority->defaultHours()['response'] }} jam</td>
                                    <td class="text-center">{{ $policy?->resolution_hours ?? $priority->defaultHours()['resolution'] }} jam</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-5" style="background:linear-gradient(135deg,#0b1f3a,#123c68); color:#fff">
    <div class="container d-flex flex-wrap align-items-center justify-content-between gap-4">
        <div>
            <h2 class="fw-bold mb-1" style="font-size:1.4rem">Siap melaporkan kerusakan?</h2>
            <p class="mb-0" style="color:#a9bed9; font-size:.9rem">Akun mahasiswa dibuatkan oleh admin kampus. Hubungi admin bila belum memiliki akses.</p>
        </div>
        <a href="{{ route('login') }}" class="btn btn-light px-4 py-2 fw-semibold">Masuk <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
</section>
@endsection
