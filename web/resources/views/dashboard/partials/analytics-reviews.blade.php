{{-- Panel Analitik Collapsible: Evaluasi Magang (Distribusi Predikat 5 Tingkat & Capaian per Aspek) --}}
@php
  use App\Support\EvaluationScale;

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
    $avgLabel = EvaluationScale::labelFromAverage($avgScore);
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;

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
            <div class="db-donut-ring" role="img" aria-label="Predikat rata-rata {{ $avgLabel }}">
              <svg viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                @foreach (EvaluationScale::GRADES as $gCode => $gInfo)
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
                <strong style="font-size:12px;line-height:1.15;padding:0 6px;text-align:center;">{{ $avgLabel }}</strong>
                <span>{{ $tot }} data</span>
              </div>
            </div>

            <div class="db-donut-legend">
              @foreach (EvaluationScale::GRADES as $gCode => $gInfo)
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
        title="Capaian Rata-rata per Aspek"
        subtitle="Urutan predikat tertinggi hingga terendah"
        dot="blue"
        export-prefix="evaluasi-skor-aspek"
      >
        @if (empty($aspects))
          <div class="db-acard__empty">Belum ada rincian capaian per aspek yang tercatat.</div>
        @else
          <div class="db-hbar-list">
            @foreach (array_slice($aspects, 0, 6) as $asp)
              @php
                $aspPct = EvaluationScale::percentOf($asp['avg']);
                $aspLabel = EvaluationScale::labelOf($asp['grade']);
                $aspColor = EvaluationScale::colorOf($asp['grade']);
              @endphp
              <div
                class="db-hbar-item"
                data-export-label="{{ $asp['label'] }}"
                data-export-value="{{ $aspLabel }}"
                data-export-color="{{ $aspColor }}"
                data-export-pct="{{ $aspPct }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label" title="{{ $asp['label'] }}">{{ $asp['label'] }}</span>
                  <span class="db-hbar-item__val">{{ $aspLabel }}</span>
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
