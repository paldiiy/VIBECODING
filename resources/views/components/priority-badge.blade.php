@props(['priority'])

@php
    $value = $priority instanceof \App\Enums\Priority ? $priority : \App\Enums\Priority::from($priority);
@endphp

<span class="cc-badge badge-soft-{{ $value->badge() }}">
    <i class="bi bi-flag-fill" style="font-size:.62rem"></i>{{ $value->label() }}
</span>
