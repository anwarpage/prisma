{{-- Panel Analitik Collapsible: Data Peserta Magang (Rasio Gender, Jalur & Status, Tipe Institusi) --}}
@php
  $ia = $internAnalytics ?? null;
  $wp = $widgetPrefs ?? $user->widgetPreferences();
  $showGender = (bool) ($wp['interns.gender_ratio'] ?? true);
  $showTrack = (bool) ($wp['interns.track_status'] ?? true);
  $showInstTypes = (bool) ($wp['interns.institution_types'] ?? true);
  $visibleCount = ($showGender ? 1 : 0) + ($showTrack ? 1 : 0) + ($showInstTypes ? 1 : 0);

  $internFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'interns',
      'filter_group' => $internGroup,
      'filter_institution' => request('filter_institution'),
      'filter_track' => request('filter_track'),
      'filter_gender' => $internGenderFilter ?? '',
      'scope' => ($dualHatScope ?? 'all') === 'mine' ? 'mine' : '',
      'per_page' => request('per_page'),
  ], $overrides), fn ($v) => $v !== null && $v !== '');
@endphp

@if ($ia && $visibleCount > 0)
  @php
    $stripClass = $visibleCount === 1 ? 'db-analytics-strip db-analytics-strip--1' : ($visibleCount === 2 ? 'db-analytics-strip db-analytics-strip--2' : 'db-analytics-strip');
    $baseTot = (int) ($ia['base_total'] ?? 0);
    $tot = (int) ($ia['total'] ?? 0);
    $gL = (int) ($ia['gender']['L'] ?? 0);
    $gP = (int) ($ia['gender']['P'] ?? 0);
    $gU = (int) ($ia['gender']['unknown'] ?? 0);
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;
    $pL = $pctOf($gL, $baseTot);
    $pP = $pctOf($gP, $baseTot);
    $pU = $pctOf($gU, $baseTot);
    $donutC = 238.761;
    $lenL = $baseTot > 0 ? ($gL / $baseTot) * $donutC : 0;
    $lenP = $baseTot > 0 ? ($gP / $baseTot) * $donutC : 0;
    $lenU = $baseTot > 0 ? ($gU / $baseTot) * $donutC : 0;
    $activeGender = (string) ($ia['active_gender'] ?? '');

    $mandiriCnt = (int) ($ia['tracks']['KAMPUS_MANDIRI'] ?? 0);
    $kemnakerCnt = (int) ($ia['tracks']['MAGANGHUB_KEMNAKER'] ?? 0);
    $mandiriPct = $pctOf($mandiriCnt, $tot);
    $kemnakerPct = $tot > 0 ? round(100 - $mandiriPct, 1) : 0;

    $activeCnt = (int) ($ia['stages']['active'] ?? 0);
    $alumniCnt = (int) ($ia['stages']['alumni'] ?? 0);
    $activePct = $pctOf($activeCnt, $tot);
    $alumniPct = $tot > 0 ? round(100 - $activePct, 1) : 0;

    $instTypes = $ia['institution_types'] ?? [];
    $maxInstType = max(1, (int) collect($instTypes)->max('count'));
  @endphp

  <section id="internsAnalyticsStrip" class="{{ $stripClass }}" aria-label="Ringkasan grafik peserta magang">
    @if ($showGender)
      <x-db.chart-card
        id="internGenderChartCard"
        title="Rasio Gender Peserta"
        :subtitle="$baseTot . ' peserta · ' . ($ia['scope_label'] ?? '') . ' (klik untuk saring)'"
        dot="blue"
        export-prefix="peserta-rasio-gender"
      >
        @if ($baseTot === 0)
          <div class="db-acard__empty">Tidak ada peserta pada cakupan filter saat ini.</div>
        @else
          <div class="db-donut-layout">
            <div class="db-donut-ring" role="img" aria-label="Laki-laki {{ $gL }} ({{ $pL }}%), Perempuan {{ $gP }} ({{ $pP }}%)">
              <svg viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                @if ($lenL > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#005596" stroke-width="13" stroke-dasharray="{{ round($lenL, 2) }} {{ round($donutC, 2) }}" transform="rotate(-90 50 50)" />
                @endif
                @if ($lenP > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#e11d74" stroke-width="13" stroke-dasharray="{{ round($lenP, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-$lenL, 2) }}" transform="rotate(-90 50 50)" />
                @endif
                @if ($lenU > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#94a3b8" stroke-width="13" stroke-dasharray="{{ round($lenU, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-($lenL + $lenP), 2) }}" transform="rotate(-90 50 50)" />
                @endif
              </svg>
              <div class="db-donut-center">
                <strong>{{ $baseTot }}</strong>
                <span>peserta</span>
              </div>
            </div>

            <div class="db-donut-legend">
              <a
                href="{{ route('dashboard', $internFilterParams(['filter_gender' => $activeGender === 'L' ? '' : 'L'])) }}"
                class="db-legend-row {{ $activeGender === 'L' ? 'is-active' : '' }}"
                data-export-label="Laki-laki"
                data-export-value="{{ $gL }} ({{ $pL }}%)"
                data-export-color="#005596"
                data-export-pct="{{ $pL }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#005596;"></span>
                  <span>Laki-laki</span>
                </span>
                <span class="db-legend-row__val">{{ $gL }} <small>({{ $pL }}%)</small></span>
              </a>

              <a
                href="{{ route('dashboard', $internFilterParams(['filter_gender' => $activeGender === 'P' ? '' : 'P'])) }}"
                class="db-legend-row {{ $activeGender === 'P' ? 'is-active' : '' }}"
                data-export-label="Perempuan"
                data-export-value="{{ $gP }} ({{ $pP }}%)"
                data-export-color="#e11d74"
                data-export-pct="{{ $pP }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#e11d74;"></span>
                  <span>Perempuan</span>
                </span>
                <span class="db-legend-row__val">{{ $gP }} <small>({{ $pP }}%)</small></span>
              </a>

              @if ($gU > 0)
                <a
                  href="{{ route('dashboard', $internFilterParams(['filter_gender' => $activeGender === 'unknown' ? '' : 'unknown'])) }}"
                  class="db-legend-row {{ $activeGender === 'unknown' ? 'is-active' : '' }}"
                  data-export-label="Belum diisi"
                  data-export-value="{{ $gU }} ({{ $pU }}%)"
                  data-export-color="#94a3b8"
                  data-export-pct="{{ $pU }}"
                >
                  <span class="db-legend-row__left">
                    <span class="db-legend-row__swatch" style="background:#94a3b8;"></span>
                    <span>Belum diisi</span>
                  </span>
                  <span class="db-legend-row__val">{{ $gU }} <small>({{ $pU }}%)</small></span>
                </a>
              @endif
            </div>
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showTrack)
      <x-db.chart-card
        id="internTrackStatusChartCard"
        title="Jalur Magang & Status"
        :subtitle="$tot . ' peserta sesuai filter aktif'"
        dot="green"
        export-prefix="peserta-jalur-status"
      >
        @if ($tot === 0)
          <div class="db-acard__empty">Tidak ada peserta pada cakupan filter saat ini.</div>
        @else
          <div class="db-ratio-group">
            <div class="db-ratio-group__head">
              <span>Jalur Masuk</span>
              <span>{{ $tot }} peserta</span>
            </div>
            <div class="db-ratio-track" role="img" aria-label="Magang Mandiri {{ $mandiriPct }}%, Pemagangan Nasional {{ $kemnakerPct }}%">
              @if ($mandiriCnt > 0)
                <div class="db-ratio-seg" style="width:{{ $mandiriPct }}%;background:var(--bps-green);"></div>
              @endif
              @if ($kemnakerCnt > 0)
                <div class="db-ratio-seg" style="width:{{ $kemnakerPct }}%;background:var(--bps-orange);"></div>
              @endif
            </div>
            <div class="db-ratio-meta">
              <a
                href="{{ route('dashboard', $internFilterParams(['filter_track' => request('filter_track') === 'KAMPUS_MANDIRI' ? '' : 'KAMPUS_MANDIRI'])) }}"
                class="{{ request('filter_track') === 'KAMPUS_MANDIRI' ? 'is-active' : '' }}"
                data-export-label="Magang Mandiri"
                data-export-value="{{ $mandiriCnt }} ({{ $mandiriPct }}%)"
                data-export-color="#55a630"
                data-export-pct="{{ $mandiriPct }}"
              >
                <span class="db-legend-row__swatch" style="background:var(--bps-green);"></span>
                <span>Mandiri: <strong>{{ $mandiriCnt }}</strong> ({{ $mandiriPct }}%)</span>
              </a>
              <a
                href="{{ route('dashboard', $internFilterParams(['filter_track' => request('filter_track') === 'MAGANGHUB_KEMNAKER' ? '' : 'MAGANGHUB_KEMNAKER'])) }}"
                class="{{ request('filter_track') === 'MAGANGHUB_KEMNAKER' ? 'is-active' : '' }}"
                data-export-label="Pemagangan Nasional"
                data-export-value="{{ $kemnakerCnt }} ({{ $kemnakerPct }}%)"
                data-export-color="#f37021"
                data-export-pct="{{ $kemnakerPct }}"
              >
                <span class="db-legend-row__swatch" style="background:var(--bps-orange);"></span>
                <span>Kemnaker: <strong>{{ $kemnakerCnt }}</strong> ({{ $kemnakerPct }}%)</span>
              </a>
            </div>
          </div>

          <div class="db-ratio-group" style="padding-top:8px;border-top:1px solid var(--u-line-soft);">
            <div class="db-ratio-group__head">
              <span>Status Masa Magang</span>
              <span>{{ $activePct }}% aktif</span>
            </div>
            <div class="db-ratio-track" role="img" aria-label="Aktif {{ $activePct }}%, Alumni {{ $alumniPct }}%">
              @if ($activeCnt > 0)
                <div class="db-ratio-seg" style="width:{{ $activePct }}%;background:var(--bps-blue);"></div>
              @endif
              @if ($alumniCnt > 0)
                <div class="db-ratio-seg" style="width:{{ $alumniPct }}%;background:#94a3b8;"></div>
              @endif
            </div>
            <div class="db-ratio-meta">
              <span class="db-ratio-item" data-export-label="Status Aktif" data-export-value="{{ $activeCnt }} ({{ $activePct }}%)" data-export-color="#005596" data-export-pct="{{ $activePct }}">
                <span class="db-legend-row__swatch" style="background:var(--bps-blue);"></span>
                <span>Aktif: <strong>{{ $activeCnt }}</strong></span>
              </span>
              <span class="db-ratio-item" data-export-label="Status Alumni" data-export-value="{{ $alumniCnt }} ({{ $alumniPct }}%)" data-export-color="#94a3b8" data-export-pct="{{ $alumniPct }}">
                <span class="db-legend-row__swatch" style="background:#94a3b8;"></span>
                <span>Alumni: <strong>{{ $alumniCnt }}</strong></span>
              </span>
            </div>
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showInstTypes)
      <x-db.chart-card
        id="internInstTypeChartCard"
        title="Sebaran Tipe Institusi"
        :subtitle="count($instTypes) . ' kategori lembaga · ' . $tot . ' peserta'"
        dot="orange"
        export-prefix="peserta-tipe-institusi"
      >
        @if ($tot === 0 || empty($instTypes))
          <div class="db-acard__empty">Belum ada data kategori institusi.</div>
        @else
          <div class="db-hbar-list">
            @foreach (array_slice($instTypes, 0, 5) as $row)
              @php
                $barW = round(($row['count'] / $maxInstType) * 100, 1);
                $rowPct = $pctOf($row['count'], $tot);
              @endphp
              <div
                class="db-hbar-item"
                data-export-label="{{ $row['label'] }}"
                data-export-value="{{ $row['count'] }} ({{ $rowPct }}%)"
                data-export-color="#f37021"
                data-export-pct="{{ $barW }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label" title="{{ $row['label'] }}">{{ $row['label'] }}</span>
                  <span class="db-hbar-item__val">{{ $row['count'] }} <span style="color:var(--u-faint);font-weight:400;">({{ $rowPct }}%)</span></span>
                </div>
                <div class="db-hbar-item__track">
                  <div class="db-hbar-item__fill" style="width:{{ $barW }}%;background:var(--bps-orange);"></div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </x-db.chart-card>
    @endif
  </section>
@endif
