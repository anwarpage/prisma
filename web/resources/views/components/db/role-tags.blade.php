@props([
    'user',
    'size' => 'sm',
])

@php
  $sizeClass = $size === 'md' ? ' db-role-tags--md' : '';
@endphp

<div {{ $attributes->merge(['class' => 'db-role-tags' . $sizeClass]) }} aria-label="Peran akun">
  <span class="db-role-tag db-role-tag--primary">{{ $user->displayRoleName() }}</span>
  @if ($user->isDualHatMentor())
    <span class="db-role-tag db-role-tag--mentor">+ Pembimbing</span>
  @endif
</div>
