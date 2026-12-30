{{-- Panel Analitik Collapsible: Data Mentor (Pemerataan per Divisi & Utilisasi Pembimbing) --}}
@php
  $ma = $mentorAnalytics ?? null;
  $wp = $widgetPrefs ?? $user->widgetPreferences();
  $showDivLoad = (bool) ($wp['mentors.division_load'] ?? true);
  $showUtil = (bool) ($wp['mentors.utilization'] ?? true);
  $visibleCount = ($showDivLoad ? 1 : 0) + ($showUtil ? 1 : 0);
@endphp

@if ($ma && $visibleCount > 0)
  @php
    $stripClass = $visibleCount === 1 ? 'db-analytics-strip db-analytics-strip--1' : 'db-analytics-strip db-analytics-strip--2';
    $totalM = (int) ($ma['total_mentors'] ?? 0);
    $activeM = (int) ($ma['active_mentors'] ?? 0);
    $availM = (int) ($ma['available_mentors'] ?? 0);
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;
    $activePct = $pctOf($activeM, $totalM);
    $availPct = $totalM > 0 ? round(100 - $activePct, 1) : 0;
    $donutC = 238.761;
    $lenActive = $totalM > 0 ? ($activeM / $totalM) * $donutC : 0;
    $lenAvail = $totalM > 0 ? ($availM / $totalM) * $donutC : 0;
    $byDiv = $ma['by_division'] ?? [];
    $maxDivInterns = max(1, (int) collect($byDiv)->max('interns'));
    $currentLoadFilter = $mentorFilters['load'] ?? 'all';
  @endphp

  <section id="mentorsAnalyticsStrip" class="{{ $stripClass }}" aria-label="Ringkasan grafik pembimbing BPS">
    @if ($showDivLoad)
      <x-db.chart-card
        id="mentorDivisionLoadCard"
        title="Pemerataan Bimbingan per Divisi"
        :subtitle="($ma['total_active_interns'] ?? 0) . ' peserta aktif · Rata-rata ' . ($ma['avg_load'] ?? 0) . ' peserta per pembimbing aktif'"
        dot="blue"
        export-prefix="mentor-beban-divisi"
      >
        @if (empty($byDiv))
          <div class="db-acard__empty">Belum ada pembimbing pada filter divisi ini.</div>
        @else
          <div class="db-hbar-list">
            @foreach (array_slice($byDiv, 0, 6) as $dRow)
              @php $barW = $dRow['interns'] > 0 ? round(($dRow['interns'] / $maxDivInterns) * 100, 1) : 0; @endphp
              <div
                class="db-hbar-item"
                data-export-label="{{ $dRow['label'] }}"
                data-export-value="{{ $dRow['interns'] }} aktif ({{ $dRow['mentors'] }} mentor)"
                data-export-color="#005596"
                data-export-pct="{{ $barW }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label" title="{{ $dRow['label'] }}">{{ $dRow['label'] }}</span>
                  <span class="db-hbar-item__val">{{ $dRow['interns'] }} <span style="color:var(--u-faint);font-weight:400;">({{ $dRow['mentors'] }} pembimbing)</span></span>
                </div>
                <div class="db-hbar-item__track">
                  <div class="db-hbar-item__fill" style="width:{{ $barW }}%;"></div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showUtil)
      <x-db.chart-card
        id="mentorUtilizationCard"
        title="Utilisasi Pembimbing BPS"
        :subtitle="$totalM . ' pembimbing · ' . ($ma['scope_label'] ?? 'Semua divisi')"
        dot="green"
        export-prefix="mentor-utilisasi"
      >
        @if ($totalM === 0)
          <div class="db-acard__empty">Belum ada data pembimbing pada filter saat ini.</div>
        @else
          <div class="db-donut-layout">
            <div class="db-donut-ring" role="img" aria-label="Membimbing {{ $activeM }} ({{ $activePct }}%), Tersedia {{ $availM }} ({{ $availPct }}%)">
              <svg viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                @if ($lenActive > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#55a630" stroke-width="13" stroke-dasharray="{{ round($lenActive, 2) }} {{ round($donutC, 2) }}" transform="rotate(-90 50 50)" />
                @endif
                @if ($lenAvail > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#94a3b8" stroke-width="13" stroke-dasharray="{{ round($lenAvail, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-$lenActive, 2) }}" transform="rotate(-90 50 50)" />
                @endif
              </svg>
              <div class="db-donut-center">
                <strong>{{ $activePct }}%</strong>
                <span>terisi</span>
              </div>
            </div>

            <div class="db-donut-legend">
              <a
                href="{{ route('dashboard', array_filter(['tab' => 'mentors', 'view' => 'directory', 'filter_load' => $currentLoadFilter === 'active' ? null : 'active', 'filter_division' => $mentorFilters['division'] ?: null])) }}"
                class="db-legend-row {{ $currentLoadFilter === 'active' ? 'is-active' : '' }}"
                data-export-label="Sedang Membimbing"
                data-export-value="{{ $activeM }} ({{ $activePct }}%)"
                data-export-color="#55a630"
                data-export-pct="{{ $activePct }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#55a630;"></span>
                  <span>Sedang Membimbing</span>
                </span>
                <span class="db-legend-row__val">{{ $activeM }} <small>({{ $activePct }}%)</small></span>
              </a>

              <a
                href="{{ route('dashboard', array_filter(['tab' => 'mentors', 'view' => 'directory', 'filter_load' => $currentLoadFilter === 'empty' ? null : 'empty', 'filter_division' => $mentorFilters['division'] ?: null])) }}"
                class="db-legend-row {{ $currentLoadFilter === 'empty' ? 'is-active' : '' }}"
                data-export-label="Tersedia (0 Aktif)"
                data-export-value="{{ $availM }} ({{ $availPct }}%)"
                data-export-color="#94a3b8"
                data-export-pct="{{ $availPct }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#94a3b8;"></span>
                  <span>Tersedia (0 Aktif)</span>
                </span>
                <span class="db-legend-row__val">{{ $availM }} <small>({{ $availPct }}%)</small></span>
              </a>
            </div>
          </div>
        @endif
      </x-db.chart-card>
    @endif
  </section>
@endif
