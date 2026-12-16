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
      <x-ui.icon name="ellipsis-horizontal" size="16" />
    @else
      <span>{{ $label }}</span>
      <x-ui.icon name="chevron-down" size="14" class="db-action-trigger__chev" />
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
