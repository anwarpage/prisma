{{-- Panel Analitik Collapsible: Evaluasi Magang (Distribusi Predikat SB/B/C/K & Rata-rata per Aspek) --}}
@php
  $ra = $reviewAnalytics ?? null;
  $wp = $widgetPrefs ?? $user->widgetPreferences();
  $showGrades = (bool) ($wp['reviews.grade_distribution'] ?? true);
  $showAspects = (bool) ($wp['reviews.aspect_scores'] ?? true);
  $visibleCount = ($showGrades ? 1 : 0) + ($showAspects ? 1 : 0);
@endphp

@if ($ra && $visibleCount > 0)
  @php
    $stripClass = $visibleCount === 1 ? 'db-analytics-strip db-analytics-strip--1' : 'db-analytics-strip db-analytics-strip--2';
    $tot = (int) ($ra['total'] ?? 0);
    $avgScore = $ra['avg'] ?? null;
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;

    $gradeMeta = [
        'SB' => ['label' => 'SB · Sangat Baik', 'color' => '#55a630'],
        'B' => ['label' => 'B · Baik', 'color' => '#005596'],
        'C' => ['label' => 'C · Cukup', 'color' => '#f37021'],
        'K' => ['label' => 'K · Kurang', 'color' => '#dc2626'],
    ];
    $donutC = 238.761;
    $runningOffset = 0.0;
    $aspects = $ra['aspects'] ?? [];
  @endphp

  <section id="reviewsAnalyticsStrip" class="{{ $stripClass }}" aria-label="Ringkasan grafik evaluasi magang">
    @if ($showGrades)
      <x-db.chart-card
        id="reviewGradeDistChartCard"
        title="Distribusi Predikat Evaluasi"
        :subtitle="$tot . ' evaluasi tercatat · ' . ($ra['scope_label'] ?? '')"
        dot="green"
        export-prefix="evaluasi-distribusi-predikat"
      >
        @if ($tot === 0)
          <div class="db-acard__empty">Belum ada evaluasi bulanan yang tercatat.</div>
        @else
          <div class="db-donut-layout">
            <div class="db-donut-ring" role="img" aria-label="Rata-rata skor {{ $avgScore !== null ? number_format($avgScore, 2) : '-' }} dari 4">
              <svg viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                @foreach ($gradeMeta as $gCode => $gInfo)
                  @php
                    $gCnt = (int) ($ra['grades'][$gCode] ?? 0);
                    $segLen = $tot > 0 ? ($gCnt / $tot) * $donutC : 0;
                    $curOffset = $runningOffset;
                    $runningOffset += $segLen;
                  @endphp
                  @if ($segLen > 0)
                    <circle
                      cx="50" cy="50" r="38" fill="none"
                      stroke="{{ $gInfo['color'] }}" stroke-width="13"
                      stroke-dasharray="{{ round($segLen, 2) }} {{ round($donutC, 2) }}"
                      stroke-dashoffset="{{ round(-$curOffset, 2) }}"
                      transform="rotate(-90 50 50)"
                    />
                  @endif
                @endforeach
              </svg>
              <div class="db-donut-center">
                <strong>{{ $avgScore !== null ? number_format($avgScore, 2) : '–' }}</strong>
                <span>/ 4.00</span>
              </div>
            </div>

            <div class="db-donut-legend">
              @foreach ($gradeMeta as $gCode => $gInfo)
                @php
                  $gCnt = (int) ($ra['grades'][$gCode] ?? 0);
                  $gPct = $pctOf($gCnt, $tot);
                @endphp
                <div
                  class="db-legend-row"
                  data-export-label="{{ $gInfo['label'] }}"
                  data-export-value="{{ $gCnt }} ({{ $gPct }}%)"
                  data-export-color="{{ $gInfo['color'] }}"
                  data-export-pct="{{ $gPct }}"
                >
                  <span class="db-legend-row__left">
                    <span class="db-legend-row__swatch" style="background:{{ $gInfo['color'] }};"></span>
                    <span>{{ $gInfo['label'] }}</span>
                  </span>
                  <span class="db-legend-row__val">{{ $gCnt }} <small>({{ $gPct }}%)</small></span>
                </div>
              @endforeach
            </div>
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showAspects)
      <x-db.chart-card
        id="reviewAspectScoresChartCard"
        title="Rata-rata Skor per Aspek"
        :subtitle="'Skala SB (4) s.d. K (1) · diurutkan tertinggi ke terendah'"
        dot="blue"
        export-prefix="evaluasi-skor-aspek"
      >
        @if (empty($aspects))
          <div class="db-acard__empty">Belum ada rincian skor per aspek yang tercatat.</div>
        @else
          <div class="db-hbar-list">
            @foreach (array_slice($aspects, 0, 6) as $asp)
              @php
                $aspPct = \App\Support\EvaluationScale::percentOf($asp['avg']);
                $aspColor = $asp['avg'] >= 3.5 ? '#55a630' : ($asp['avg'] >= 2.5 ? '#005596' : '#f37021');
              @endphp
              <div
                class="db-hbar-item"
                data-export-label="{{ $asp['label'] }}"
                data-export-value="{{ number_format($asp['avg'], 2) }} ({{ $asp['grade'] }})"
                data-export-color="{{ $aspColor }}"
                data-export-pct="{{ $aspPct }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label" title="{{ $asp['label'] }}">{{ $asp['label'] }}</span>
                  <span class="db-hbar-item__val">{{ number_format($asp['avg'], 2) }} <span style="color:var(--u-faint);font-weight:400;">· {{ $asp['grade'] }}</span></span>
                </div>
                <div class="db-hbar-item__track">
                  <div class="db-hbar-item__fill" style="width:{{ $aspPct }}%;background:{{ $aspColor }};"></div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </x-db.chart-card>
    @endif
  </section>
@endif
