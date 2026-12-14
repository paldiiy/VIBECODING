@extends('layouts.app')

@section('title', 'Notifikasi')
@section('heading', 'Notifikasi')
@section('subheading', 'Pemberitahuan perubahan status, komentar, dan rating tiket')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="cc-filter-tabs">
        <a href="{{ route('notifications.index') }}" class="{{ $filter === 'all' ? 'active' : '' }}">Semua</a>
        <a href="{{ route('notifications.index', ['filter' => 'unread']) }}" class="{{ $filter === 'unread' ? 'active' : '' }}">
            Belum dibaca @if ($unreadCount > 0)<span class="cc-badge badge-soft-primary ms-1">{{ $unreadCount }}</span>@endif
        </a>
    </div>
    <form method="POST" action="{{ route('notifications.readAll') }}">
        @csrf
        <button class="btn btn-soft btn-sm" @disabled($unreadCount === 0)><i class="bi bi-check2-all me-1"></i> Tandai semua dibaca</button>
    </form>
</div>

<div class="cc-card">
    @forelse ($notifications as $notification)
        @php
            $kind = $notification->data['kind'] ?? 'status';
            $icon = match ($kind) {
                'comment' => 'bi-chat-dots',
                'rating' => 'bi-star',
                'created' => 'bi-plus-circle',
                default => 'bi-activity',
            };
            $tone = match ($kind) {
                'comment' => 'info',
                'rating' => 'warning',
                'created' => 'primary',
                default => ($notification->data['status'] ?? '') === 'resolved' ? 'success' : 'danger',
            };
        @endphp
        <a href="{{ route('notifications.read', $notification->id) }}"
           class="d-flex gap-3 px-3 py-3 border-bottom text-decoration-none {{ $notification->read_at ? 'opacity-75' : '' }}">
            <span class="cc-notif-icon tone-{{ $tone }} flex-shrink-0">
                <i class="bi {{ $icon }}"></i>
            </span>
            <div class="flex-grow-1 min-w-0">
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-dark fw-semibold" style="font-size:.85rem">{{ $notification->data['code'] }}</span>
                    <span class="cc-muted" style="font-size:.72rem">{{ $notification->created_at->diffForHumans() }}</span>
                    @unless ($notification->read_at)
                        <span class="cc-badge badge-soft-primary" style="font-size:.62rem">Baru</span>
                    @endunless
                </div>
                <div class="text-dark mt-1" style="font-size:.83rem">{{ $notification->data['message'] }}</div>
                <div class="cc-muted text-truncate" style="font-size:.74rem">
                    {{ $notification->data['title'] }}
                    @if (! empty($notification->data['actor']))
                        · oleh {{ $notification->data['actor'] }}
                    @endif
                </div>
            </div>
            <i class="bi bi-chevron-right cc-muted align-self-center"></i>
        </a>
    @empty
        <div class="cc-empty">
            <i class="bi bi-bell-slash"></i>
            <div class="fw-semibold text-dark mb-1">{{ $filter === 'unread' ? 'Semua notifikasi sudah dibaca' : 'Belum ada notifikasi' }}</div>
            <p class="mb-0" style="font-size:.84rem">Anda akan diberi tahu saat status tiket berubah, ada komentar baru, atau rating diterima.</p>
        </div>
    @endforelse
    @if ($notifications->hasPages())
        <div class="px-3 py-2">{{ $notifications->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
