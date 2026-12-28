@props([
    'name',
    'photoUrl' => null,
    'initials' => '?',
    'kpis' => [],
    'kpisLabel' => 'Ringkasan metrik',
    'tabs' => [],
    'tabsLabel' => 'Bagian detail',
])

<div {{ $attributes->merge(['class' => 'db-card db-detail-card']) }}>
  <div class="db-detail-hero">
    <div class="db-detail-hero__who">
      @if ($photoUrl)
        <button
          type="button"
          class="db-detail-photo"
          onclick="const img=this.querySelector('img');if(img)openPhotoLightbox(img.src,img.alt)"
          title="Klik untuk memperbesar foto"
          aria-label="Perbesar foto {{ $name }}"
        >
          <img src="{{ $photoUrl }}" alt="{{ $name }}">
          <span class="db-detail-photo__zoom" aria-hidden="true">
            <x-ui.icon name="search" size="13" />
          </span>
        </button>
      @else
        <div class="db-detail-photo db-detail-photo--empty" aria-hidden="true">
          <span class="db-detail-photo__fallback">{{ $initials }}</span>
        </div>
      @endif

      <div class="db-detail-identity">
        <div class="db-detail-identity__top">
          <h1 class="db-detail-identity__name">{{ $name }}</h1>
          @isset($badges)
            {{ $badges }}
          @endisset
        </div>

        @isset($subtitle)
          <div class="db-detail-identity__org">
            {{ $subtitle }}
          </div>
        @endisset

        @isset($meta)
          <dl class="db-detail-meta-grid">
            {{ $meta }}
          </dl>
        @endisset
      </div>
    </div>

    @if (! empty($kpis))
      <div class="db-detail-hero__kpis" aria-label="{{ $kpisLabel }}">
        @foreach ($kpis as $kpi)
          <div class="db-detail-kpi">
            <span>{{ $kpi['label'] }}</span>
            <strong>
              {{ $kpi['value'] }}@if (! empty($kpi['suffix'])) <small>{{ $kpi['suffix'] }}</small>@endif
            </strong>
          </div>
        @endforeach
      </div>
    @endif
  </div>

  @if (! empty($tabs))
    <div class="db-detail-tabs-wrap">
      <nav aria-label="{{ $tabsLabel }}" class="db-detail-tabs">
        @foreach ($tabs as $tab)
          <a
            href="{{ $tab['href'] }}"
            class="{{ ! empty($tab['active']) ? 'is-active' : '' }}"
            @if (! empty($tab['active'])) aria-current="page" @endif
          >
            <span>{{ $tab['label'] }}</span>
            @if (array_key_exists('count', $tab) && $tab['count'] !== null)
              <span class="db-detail-tabs__count">{{ $tab['count'] }}</span>
            @endif
          </a>
        @endforeach
      </nav>

      @isset($tabNote)
        {{ $tabNote }}
      @endisset
    </div>
  @endif
</div>
