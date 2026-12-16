@props([
    'name',
    'variant' => 'outline',
    'size' => 16,
])

@php
  $prefix = match ($variant) {
      'solid' => 'heroicon-s-',
      'mini' => 'heroicon-m-',
      'micro' => 'heroicon-c-',
      default => 'heroicon-o-',
  };

  $classes = trim('ic ic-svg ic-' . $size . ' ' . $attributes->get('class', ''));
  $svgAttrs = array_merge(['width' => $size, 'height' => $size], $attributes->except('class')->getAttributes());

  if (! array_key_exists('aria-label', $svgAttrs) && ! array_key_exists('aria-hidden', $svgAttrs)) {
      $svgAttrs['aria-hidden'] = 'true';
  }
@endphp

{!! svg($prefix . $name, $classes, $svgAttrs)->toHtml() !!}
