@props([
    'name',
    'size' => 16,
])

@php
  $sizePx = max(8, (int) $size);
  $classes = trim('ic ic-svg ic-' . $sizePx . ' ' . $attributes->get('class', ''));
  $existingStyle = trim((string) $attributes->get('style', ''));
  $inlineStyle = '--ic-s:' . $sizePx . 'px;' . ($existingStyle !== '' ? ' ' . $existingStyle : '');
  $customIcons = ['file-pdf-box', 'brand-github', 'brand-youtube', 'brand-gdrive', 'brand-figma'];
@endphp

@if (in_array($name, $customIcons, true))
  @php
    $extraAttrs = $attributes->except(['class', 'style']);
    $hasAria = $extraAttrs->has('aria-label') || $extraAttrs->has('aria-hidden');
  @endphp
  @if ($name === 'file-pdf-box')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sizePx }}" height="{{ $sizePx }}" fill="currentColor" class="{{ $classes }}" style="{{ $inlineStyle }}" @if (! $hasAria) aria-hidden="true" @endif {{ $extraAttrs }}>
      <path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2m-9.5 8.5c0 .8-.7 1.5-1.5 1.5H7v2H5.5V9H8c.8 0 1.5.7 1.5 1.5zm5 2c0 .8-.7 1.5-1.5 1.5h-2.5V9H13c.8 0 1.5.7 1.5 1.5zm4-3H17v1h1.5V13H17v2h-1.5V9h3zm-6.5 0h1v3h-1zm-5 0h1v1H7z"/>
    </svg>
  @elseif ($name === 'brand-github')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sizePx }}" height="{{ $sizePx }}" fill="currentColor" class="{{ $classes }}" style="{{ $inlineStyle }}" @if (! $hasAria) aria-hidden="true" @endif {{ $extraAttrs }}>
      <path d="M12 .5C5.65.5.5 5.65.5 12c0 5.08 3.29 9.39 7.86 10.91.58.11.79-.25.79-.56 0-.28-.01-1.02-.02-2-3.2.7-3.88-1.54-3.88-1.54-.52-1.33-1.28-1.69-1.28-1.69-1.05-.71.08-.7.08-.7 1.16.08 1.77 1.19 1.77 1.19 1.03 1.77 2.7 1.26 3.36.96.1-.75.4-1.26.73-1.55-2.55-.29-5.24-1.28-5.24-5.68 0-1.25.45-2.28 1.19-3.08-.12-.29-.52-1.46.11-3.04 0 0 .97-.31 3.17 1.18a11.02 11.02 0 0 1 5.77 0c2.2-1.49 3.17-1.18 3.17-1.18.63 1.58.23 2.75.11 3.04.74.8 1.19 1.83 1.19 3.08 0 4.41-2.69 5.39-5.26 5.67.41.36.78 1.07.78 2.15 0 1.55-.01 2.8-.01 3.18 0 .31.21.67.8.56A11.51 11.51 0 0 0 23.5 12C23.5 5.65 18.35.5 12 .5Z"/>
    </svg>
  @elseif ($name === 'brand-youtube')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sizePx }}" height="{{ $sizePx }}" class="{{ $classes }}" style="{{ $inlineStyle }}" @if (! $hasAria) aria-hidden="true" @endif {{ $extraAttrs }}>
      <path fill="#FF0000" d="M23.5 6.19a3.02 3.02 0 0 0-2.12-2.14C19.5 3.5 12 3.5 12 3.5s-7.5 0-9.38.55A3.02 3.02 0 0 0 .5 6.19 31.6 31.6 0 0 0 0 12a31.6 31.6 0 0 0 .5 5.81 3.02 3.02 0 0 0 2.12 2.14c1.88.55 9.38.55 9.38.55s7.5 0 9.38-.55a3.02 3.02 0 0 0 2.12-2.14A31.6 31.6 0 0 0 24 12a31.6 31.6 0 0 0-.5-5.81Z"/>
      <path fill="#FFFFFF" d="M9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/>
    </svg>
  @elseif ($name === 'brand-gdrive')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sizePx }}" height="{{ $sizePx }}" class="{{ $classes }}" style="{{ $inlineStyle }}" @if (! $hasAria) aria-hidden="true" @endif {{ $extraAttrs }}>
      <path fill="#0066DA" d="M4.43 20.5 7.9 14.5H22l-3.47 6H4.43Z"/>
      <path fill="#00AC47" d="M8.53 3.5 2 14.8l3.47 5.7 6.53-11.3L8.53 3.5Z"/>
      <path fill="#FFBA00" d="M15.47 3.5H8.53l6.53 11.3H22L15.47 3.5Z"/>
    </svg>
  @elseif ($name === 'brand-figma')
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="{{ $sizePx }}" height="{{ $sizePx }}" class="{{ $classes }}" style="{{ $inlineStyle }}" @if (! $hasAria) aria-hidden="true" @endif {{ $extraAttrs }}>
      <path fill="#0ACF83" d="M8.5 23a3.5 3.5 0 0 0 3.5-3.5V16H8.5a3.5 3.5 0 0 0 0 7Z"/>
      <path fill="#A259FF" d="M5 12.5A3.5 3.5 0 0 1 8.5 9H12v7H8.5A3.5 3.5 0 0 1 5 12.5Z"/>
      <path fill="#F24E1E" d="M5 5.5A3.5 3.5 0 0 1 8.5 2H12v7H8.5A3.5 3.5 0 0 1 5 5.5Z"/>
      <path fill="#FF7262" d="M12 2h3.5a3.5 3.5 0 0 1 0 7H12V2Z"/>
      <path fill="#1ABCFE" d="M19 12.5a3.5 3.5 0 1 1-7 0 3.5 3.5 0 0 1 7 0Z"/>
    </svg>
  @endif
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
