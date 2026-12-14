@props(['code', 'title', 'tone' => 'danger', 'icon' => 'bi-exclamation-triangle'])

<div class="cc-error-card">
    <span class="cc-error-icon tone-{{ $tone }}">
        <i class="bi {{ $icon }}" aria-hidden="true"></i>
    </span>
    <div class="cc-error-code">{{ $code }}</div>
    <h1 class="cc-error-title">{{ $title }}</h1>
    <div class="cc-error-body">
        {{ $slot }}
    </div>
</div>
