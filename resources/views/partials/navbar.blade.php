@php
    $user = auth()->user();
    $unread = $user->unreadNotifications()->count();
    $latest = $user->notifications()->latest()->take(5)->get();
@endphp

<nav class="cc-topnav navbar navbar-expand-lg" aria-label="Navigasi utama">
    <div class="container-fluid px-3 px-lg-4">
        <a class="cc-topnav-brand" href="{{ $user->isAdmin() ? route('admin.dashboard') : route('dashboard') }}">
            <span class="cc-brand-mark"><i class="bi bi-shield-check"></i></span>
            <span>
                <span class="cc-brand-name d-block">CampusCare</span>
                <span class="cc-brand-sub">Helpdesk Kampus</span>
            </span>
        </a>

        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#ccTopnav"
                aria-controls="ccTopnav" aria-expanded="false" aria-label="Buka menu">
            <i class="bi bi-list fs-4"></i>
        </button>

        <div class="collapse navbar-collapse" id="ccTopnav">
            <ul class="navbar-nav cc-topnav-menu me-auto">
                @if ($user->isAdmin())
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.tickets.*') ? 'active' : '' }}" href="{{ route('admin.tickets.index') }}" @if (request()->routeIs('admin.tickets.*')) aria-current="page" @endif>Pengaduan</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle {{ request()->routeIs('admin.categories.*', 'admin.locations.*', 'admin.users.*', 'admin.sla.*') ? 'active' : '' }}"
                           href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Master Data</a>
                        <ul class="dropdown-menu shadow-sm border-0">
                            <li><a class="dropdown-item" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags me-2"></i>Kategori</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.locations.index') }}"><i class="bi bi-geo-alt me-2"></i>Lokasi</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.users.index') }}"><i class="bi bi-people me-2"></i>Pengguna</a></li>
                            <li><a class="dropdown-item" href="{{ route('admin.sla.index') }}"><i class="bi bi-stopwatch me-2"></i>SLA</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}" href="{{ route('admin.audit.index') }}" @if (request()->routeIs('admin.audit.*')) aria-current="page" @endif>Audit Trail</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>Laporan</a>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tickets.create') ? 'active' : '' }}" href="{{ route('tickets.create') }}" @if (request()->routeIs('tickets.create')) aria-current="page" @endif>Buat Pengaduan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('tickets.index', 'tickets.show') ? 'active' : '' }}" href="{{ route('tickets.index') }}" @if (request()->routeIs('tickets.index', 'tickets.show')) aria-current="page" @endif>Tiket Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('notifications.*') ? 'active' : '' }}" href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.*')) aria-current="page" @endif>Notifikasi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.*')) aria-current="page" @endif>Profil</a>
                    </li>
                @endif
            </ul>

            <div class="cc-topnav-account">
                <div class="dropdown">
                    <button class="cc-icon-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-label="Notifikasi{{ $unread > 0 ? ', '.$unread.' belum dibaca' : '' }}">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        @if ($unread > 0)
                            <span class="cc-bell-count" aria-hidden="true">{{ $unread > 99 ? '99+' : $unread }}</span>
                            <span class="visually-hidden">{{ $unread }} notifikasi belum dibaca</span>
                        @endif
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-0" style="width:340px;border-radius:14px">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <span class="fw-semibold" style="font-size:.85rem">Notifikasi</span>
                            @if ($unread > 0)
                                <form method="POST" action="{{ route('notifications.readAll') }}">
                                    @csrf
                                    <button class="btn btn-link btn-sm p-0 cc-link" style="font-size:.75rem">Tandai semua</button>
                                </form>
                            @endif
                        </div>
                        <div style="max-height:320px;overflow-y:auto">
                            @forelse ($latest as $notification)
                                <a class="d-block px-3 py-2 border-bottom text-decoration-none {{ $notification->read_at ? 'opacity-75' : '' }}"
                                   href="{{ route('notifications.read', $notification->id) }}">
                                    <div class="text-dark" style="font-size:.8rem;line-height:1.35">{{ $notification->data['message'] }}</div>
                                    <div class="cc-muted" style="font-size:.7rem">{{ $notification->created_at->diffForHumans() }} · {{ $notification->data['code'] }}</div>
                                </a>
                            @empty
                                <div class="px-3 py-4 text-center cc-muted" style="font-size:.8rem">
                                    <i class="bi bi-bell-slash d-block mb-1"></i> Belum ada notifikasi.
                                </div>
                            @endforelse
                        </div>
                        <a href="{{ route('notifications.index') }}" class="d-block text-center py-2 cc-link border-top" style="font-size:.78rem">Lihat semua</a>
                    </div>
                </div>

                <div class="dropdown">
                    <button class="cc-topnav-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun {{ $user->name }}">
                        <x-avatar :user="$user" />
                        <span class="cc-topnav-user-text">
                            <span class="cc-topnav-user-name">{{ $user->name }} <span class="cc-topnav-role">[{{ strtoupper($user->role->label()) }}]</span></span>
                            <span class="cc-topnav-user-sub">{{ $user->email }}</span>
                        </span>
                        <i class="bi bi-chevron-down cc-muted" style="font-size:.65rem"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="border-radius:12px">
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person me-2"></i>Profil</a></li>
                        <li><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-2"></i>Notifikasi</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
