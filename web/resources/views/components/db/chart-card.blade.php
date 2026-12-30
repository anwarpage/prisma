@props([
    'id' => null,
    'title',
    'subtitle' => null,
    'dot' => 'blue', // blue | green | orange | purple
    'exportPrefix' => null,
])

@php
  $cardId = $id ?: ('acard-' . \Illuminate\Support\Str::slug($title) . '-' . substr(md5($title . ($subtitle ?? '')), 0, 5));
  $dotClass = match ($dot) {
      'green' => 'db-acard__dot db-acard__dot--green',
      'orange' => 'db-acard__dot db-acard__dot--orange',
      'purple' => 'db-acard__dot db-acard__dot--purple',
      default => 'db-acard__dot',
  };
@endphp

<article {{ $attributes->merge(['class' => 'db-acard', 'id' => $cardId]) }}>
  <div class="db-acard__head">
    <div class="db-acard__lead">
      <div class="db-acard__title-row">
        <span class="{{ $dotClass }}" aria-hidden="true"></span>
        <h3 class="db-acard__title" title="{{ $title }}">{{ $title }}</h3>
      </div>
      @if ($subtitle)
        <div class="db-acard__sub" title="{{ $subtitle }}">{{ $subtitle }}</div>
      @endif
    </div>
    <div class="db-acard__actions">
      @isset($actions)
        {{ $actions }}
      @endisset
      @if ($exportPrefix)
        <button
          type="button"
          class="db-acard__icon-btn"
          title="Unduh grafik sebagai PNG"
          aria-label="Unduh grafik {{ $title }} sebagai PNG"
          onclick="exportPrismaChartPng('{{ $cardId }}', '{{ $exportPrefix }}')"
        >
          <x-ui.icon name="download" size="14" />
        </button>
      @endif
    </div>
  </div>
  <div class="db-acard__body">
    {{ $slot }}
  </div>
</article>
