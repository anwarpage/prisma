@props([
    'label',
    'value',
    'suffix' => null,
    'meta' => null,
    'tip' => null,
    'href' => null,
    'selected' => false,
    'barPct' => null,
    'barTone' => '',
    'valueSize' => null,
])

@php
  $isLink = is_string($href) && $href !== '';
  $classes = 'db-metric' . ($isLink ? ' db-metric--link' : '') . ($selected ? ' is-selected' : '');
@endphp

@if ($isLink)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }} @if ($selected) aria-current="true" @endif>
    <div class="db-metric__label">
      <span>{{ $label }}</span>
      @if ($tip)
        <span class="db-info-tip" role="note" aria-label="Info {{ $label }}" data-tip="{{ $tip }}">
          <x-ui.icon name="info" size="14" />
        </span>
      @endif
    </div>
    <div class="db-metric__val" @if ($valueSize) style="font-size:{{ $valueSize }};" @endif>
      {{ $value }}@if ($suffix) <small>{{ $suffix }}</small>@endif
    </div>
    @if ($barPct !== null)
      <div class="db-bar db-metric__bar {{ $barTone }}" aria-hidden="true"><span style="width:{{ $barPct }}%;"></span></div>
    @endif
    @if ($meta)
      <div class="db-metric__meta">{{ $meta }}</div>
    @endif
  </a>
@else
  <div {{ $attributes->merge(['class' => $classes]) }}>
    <div class="db-metric__label">
      <span>{{ $label }}</span>
      @if ($tip)
        <button type="button" class="db-info-tip" aria-label="Info {{ $label }}" data-tip="{{ $tip }}">
          <x-ui.icon name="info" size="14" />
        </button>
      @endif
    </div>
    <div class="db-metric__val" @if ($valueSize) style="font-size:{{ $valueSize }};" @endif>
      {{ $value }}@if ($suffix) <small>{{ $suffix }}</small>@endif
    </div>
    @if ($barPct !== null)
      <div class="db-bar db-metric__bar {{ $barTone }}" aria-hidden="true"><span style="width:{{ $barPct }}%;"></span></div>
    @endif
    @if ($meta)
      <div class="db-metric__meta">{{ $meta }}</div>
    @endif
  </div>
@endif
