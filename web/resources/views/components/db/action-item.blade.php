@props([
    'label',
    'description' => null,
    'icon' => null,
    'img' => null,
    'href' => null,
    'external' => false,
    'danger' => false,
    'type' => 'button',
    'name' => null,
    'value' => null,
])

@php
  $itemClass = 'db-action-item'
      . ($description ? ' db-action-item--rich' : '')
      . ($danger ? ' db-action-item--danger' : '');
@endphp

@if ($href)
  <a
    href="{{ $href }}"
    @if ($external) target="_blank" rel="noopener noreferrer" @endif
    role="menuitem"
    data-action-close
    {{ $attributes->merge(['class' => $itemClass]) }}
  >
    @if ($img)
      <img class="db-action-item__img" src="{{ $img }}" alt="" aria-hidden="true">
    @elseif ($icon)
      <span class="db-action-item__icon" aria-hidden="true">
        @svg('heroicon-o-' . $icon, 'ic ic-svg ic-16', ['aria-hidden' => 'true'])
      </span>
    @endif
    <span class="db-action-item__body">
      <span class="db-action-item__label">{{ $label }}</span>
      @if ($description)
        <span class="db-action-item__desc">{{ $description }}</span>
      @endif
    </span>
  </a>
@else
  <button
    type="{{ $type }}"
    @if ($name !== null) name="{{ $name }}" @endif
    @if ($value !== null) value="{{ $value }}" @endif
    role="menuitem"
    data-action-close
    {{ $attributes->merge(['class' => $itemClass]) }}
  >
    @if ($img)
      <img class="db-action-item__img" src="{{ $img }}" alt="" aria-hidden="true">
    @elseif ($icon)
      <span class="db-action-item__icon" aria-hidden="true">
        @svg('heroicon-o-' . $icon, 'ic ic-svg ic-16', ['aria-hidden' => 'true'])
      </span>
    @endif
    <span class="db-action-item__body">
      <span class="db-action-item__label">{{ $label }}</span>
      @if ($description)
        <span class="db-action-item__desc">{{ $description }}</span>
      @endif
    </span>
  </button>
@endif
