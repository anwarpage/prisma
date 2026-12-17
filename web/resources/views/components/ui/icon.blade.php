@props([
    'name',
    'variant' => 'outline',
    'size' => 16,
])

@php
  $iconName = match ($variant) {
      'solid', 'filled' => 'tabler-' . $name . '-filled',
      default => 'tabler-' . $name,
  };

  $classes = trim('ic ic-svg ic-' . $size . ' ' . $attributes->get('class', ''));
  $svgAttrs = array_merge(['width' => $size, 'height' => $size], $attributes->except('class')->getAttributes());

  if (! array_key_exists('aria-label', $svgAttrs) && ! array_key_exists('aria-hidden', $svgAttrs)) {
      $svgAttrs['aria-hidden'] = 'true';
  }
@endphp

{!! svg($iconName, $classes, $svgAttrs)->toHtml() !!}
