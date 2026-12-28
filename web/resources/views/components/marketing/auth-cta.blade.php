@props([
    'guestLabel' => 'Masuk',
    'authLabel' => 'Buka Dashboard',
])

@php
  $authUser = auth()->user();
  $isActiveAuth = $authUser && (bool) $authUser->is_active;
@endphp

@if ($isActiveAuth)
  <a {{ $attributes->merge(['class' => 'btn btn--primary']) }} href="{{ route('dashboard') }}">{{ $authLabel }}</a>
@else
  <a {{ $attributes->merge(['class' => 'btn btn--primary']) }} href="{{ route('login') }}">{{ $guestLabel }}</a>
@endif
