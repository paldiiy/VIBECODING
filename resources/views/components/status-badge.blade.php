@props(['status'])

@php
    $value = $status instanceof \App\Enums\TicketStatus ? $status : \App\Enums\TicketStatus::from($status);
@endphp

<span class="cc-badge badge-soft-{{ $value->badge() }}">
    <span class="cc-dot"></span>{{ $value->label() }}
</span>
