@props([
    'label' => 'Aksi',
    'compact' => false,
    'align' => 'right',
    'width' => null,
    'ariaLabel' => null,
])

<div {{ $attributes->merge(['class' => 'db-action-menu']) }} data-action-menu>
  <button
    type="button"
    class="db-action-trigger {{ $compact ? 'db-action-trigger--icon' : '' }}"
    data-action-trigger
    aria-haspopup="menu"
    aria-expanded="false"
    aria-label="{{ $ariaLabel ?: $label }}"
    @if ($compact) title="{{ $ariaLabel ?: $label }}" @endif
  >
    @if ($compact)
      <x-heroicon-o-ellipsis-horizontal class="ic ic-svg ic-16" aria-hidden="true" />
    @else
      <span>{{ $label }}</span>
      <x-heroicon-o-chevron-down class="db-action-trigger__chev ic ic-svg" aria-hidden="true" />
    @endif
  </button>

  <div
    class="db-action-popover"
    data-action-popover
    data-align="{{ $align }}"
    role="menu"
    @if ($width) style="width:{{ $width }};" @endif
  >
    {{ $slot }}
  </div>
</div>
