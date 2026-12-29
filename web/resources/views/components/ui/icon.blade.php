@props([
    'name',
    'size' => 16,
])

@php
  $sizePx = max(8, (int) $size);
  $classes = trim('ic ic-svg ic-' . $sizePx . ' ' . $attributes->get('class', ''));
  $existingStyle = trim((string) $attributes->get('style', ''));
  $inlineStyle = '--ic-s:' . $sizePx . 'px;' . ($existingStyle !== '' ? ' ' . $existingStyle : '');
@endphp

@if ($name === 'file-pdf-box')
  @php
    $extraAttrs = $attributes->except(['class', 'style']);
    $hasAria = $extraAttrs->has('aria-label') || $extraAttrs->has('aria-hidden');
  @endphp
  <svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    width="{{ $sizePx }}"
    height="{{ $sizePx }}"
    fill="currentColor"
    class="{{ $classes }}"
    style="{{ $inlineStyle }}"
    @if (! $hasAria) aria-hidden="true" @endif
    {{ $extraAttrs }}
  >
    <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2m-9.5 8.5c0 .8-.7 1.5-1.5 1.5H7v2H5.5V9H8c.8 0 1.5.7 1.5 1.5zm5 2c0 .8-.7 1.5-1.5 1.5h-2.5V9H13c.8 0 1.5.7 1.5 1.5zm4-3H17v1h1.5V13H17v2h-1.5V9h3zm-6.5 0h1v3h-1zm-5 0h1v1H7z"/>
  </svg>
@else
  @php
    $svgAttrs = array_merge(
        ['width' => $sizePx, 'height' => $sizePx, 'style' => $inlineStyle],
        $attributes->except(['class', 'style'])->getAttributes()
    );
    if (! array_key_exists('aria-label', $svgAttrs) && ! array_key_exists('aria-hidden', $svgAttrs)) {
        $svgAttrs['aria-hidden'] = 'true';
    }
  @endphp
  {!! svg('lucide-' . $name, $classes, $svgAttrs)->toHtml() !!}
@endif
