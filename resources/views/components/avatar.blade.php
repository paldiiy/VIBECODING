@props(['user' => null, 'size' => ''])

@if ($user)
    <span class="cc-avatar {{ $size }}" title="{{ $user->name }}">{{ $user->initials() }}</span>
@else
    <span class="cc-avatar {{ $size }}"><i class="bi bi-person"></i></span>
@endif
