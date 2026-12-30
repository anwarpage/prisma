{{-- Demografi Gender (L/P) & Tren Peserta Aktif 12 Bulan Terakhir --}}
@php
  $genderAllL = $summaryInterns->where('gender', 'L')->count();
  $genderAllP = $summaryInterns->where('gender', 'P')->count();
  $genderAllU = $summaryInterns->filter(fn ($i) => ! in_array($i->gender, ['L', 'P'], true))->count();
  $genderTotal = $summaryInterns->count();

  $activeL = $activeNow->where('gender', 'L')->count();
  $activeP = $activeNow->where('gender', 'P')->count();

  $pctOf = fn (int $n, int $tot) => $tot > 0 ? round(($n / $tot) * 100, 1) : 0;
  $pctL = $pctOf($genderAllL, $genderTotal);
  $pctP = $pctOf($genderAllP, $genderTotal);
  $pctU = $pctOf($genderAllU, $genderTotal);

  // SVG donut circumference (r = 38 => C = 2 * pi * 38 = 238.76)
  $donutC = 238.761;
  $lenL = $genderTotal > 0 ? ($genderAllL / $genderTotal) * $donutC : 0;
  $lenP = $genderTotal > 0 ? ($genderAllP / $genderTotal) * $donutC : 0;
  $lenU = $genderTotal > 0 ? ($genderAllU / $genderTotal) * $donutC : 0;

  // Tren 12 bulan terakhir (overlapping active count per bulan)
  $trendMonths = [];
  $cursorMonth = today()->startOfMonth()->subMonths(11);
  for ($mIdx = 0; $mIdx < 12; $mIdx++) {
      $mStart = $cursorMonth->copy()->startOfMonth();
      $mEnd = $cursorMonth->copy()->endOfMonth();
      $cnt = $summaryInterns->filter(function ($i) use ($mStart, $mEnd) {
          if (! $i->start_date) {
              return false;
          }
          $end = $i->end_date ?? today()->addYear();

          return $i->start_date->lte($mEnd) && $end->gte($mStart);
      })->count();

      $trendMonths[] = [
          'label' => $mStart->locale('id')->translatedFormat('M'),
          'full' => $mStart->locale('id')->translatedFormat('M Y'),
          'count' => $cnt,
      ];
      $cursorMonth->addMonth();
  }

  $maxTrend = max(1, collect($trendMonths)->max('count'));
  $peakMonth = collect($trendMonths)->sortByDesc('count')->first();
  $currentMonthEntry = end($trendMonths);

  // Koordinat SVG 520 x 154
  $svgW = 520;
  $svgH = 154;
  $padL = 28;
  $padR = 16;
  $padT = 22;
  $padB = 28;
  $plotW = $svgW - $padL - $padR;
  $plotH = $svgH - $padT - $padB;
  $stepX = $plotW / max(1, count($trendMonths) - 1);

  $pts = [];
  foreach ($trendMonths as $idx => $tm) {
      $x = round($padL + ($idx * $stepX), 1);
      $y = round($padT + $plotH - (($tm['count'] / $maxTrend) * $plotH), 1);
      $pts[] = ['x' => $x, 'y' => $y, 'count' => $tm['count'], 'label' => $tm['label'], 'full' => $tm['full']];
  }
  $polylineStr = collect($pts)->map(fn ($p) => $p['x'] . ',' . $p['y'])->implode(' ');
  $areaStr = $padL . ',' . ($padT + $plotH) . ' ' . $polylineStr . ' ' . ($padL + $plotW) . ',' . ($padT + $plotH);
@endphp

<section id="overviewDemographicsSection" class="db-analytics-strip db-analytics-strip--2" aria-label="Demografi gender dan tren bulanan peserta">
  <x-db.chart-card
    id="overviewGenderCard"
    title="Rasio Gender Peserta Magang"
    :subtitle="$genderTotal . ' total peserta tercatat · Aktif saat ini: ' . $activeL . ' Laki-laki, ' . $activeP . ' Perempuan'"
    dot="blue"
    export-prefix="rasio-gender-peserta"
  >
    @if ($genderTotal === 0)
      <div class="db-acard__empty">Belum ada data peserta untuk menampilkan rasio gender.</div>
    @else
      <div class="db-donut-layout">
        <div class="db-donut-ring" role="img" aria-label="Laki-laki {{ $genderAllL }} ({{ $pctL }}%), Perempuan {{ $genderAllP }} ({{ $pctP }}%)">
          <svg viewBox="0 0 100 100">
            <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
            @if ($lenL > 0)
              <circle
                cx="50" cy="50" r="38" fill="none"
                stroke="#005596" stroke-width="13"
                stroke-dasharray="{{ round($lenL, 2) }} {{ round($donutC, 2) }}"
                transform="rotate(-90 50 50)"
              />
            @endif
            @if ($lenP > 0)
              <circle
                cx="50" cy="50" r="38" fill="none"
                stroke="#e11d74" stroke-width="13"
                stroke-dasharray="{{ round($lenP, 2) }} {{ round($donutC, 2) }}"
                stroke-dashoffset="{{ round(-$lenL, 2) }}"
                transform="rotate(-90 50 50)"
              />
            @endif
            @if ($lenU > 0)
              <circle
                cx="50" cy="50" r="38" fill="none"
                stroke="#94a3b8" stroke-width="13"
                stroke-dasharray="{{ round($lenU, 2) }} {{ round($donutC, 2) }}"
                stroke-dashoffset="{{ round(-($lenL + $lenP), 2) }}"
                transform="rotate(-90 50 50)"
              />
            @endif
          </svg>
          <div class="db-donut-center">
            <strong>{{ $genderTotal }}</strong>
            <span>peserta</span>
          </div>
        </div>

        <div class="db-donut-legend">
          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_gender' => 'L']) }}"
            class="db-legend-row"
            data-export-label="Laki-laki"
            data-export-value="{{ $genderAllL }} ({{ $pctL }}%)"
            data-export-color="#005596"
            data-export-pct="{{ $pctL }}"
            title="Klik untuk melihat daftar peserta Laki-laki"
          >
            <span class="db-legend-row__left">
              <span class="db-legend-row__swatch" style="background:#005596;"></span>
              <span>Laki-laki</span>
            </span>
            <span class="db-legend-row__val">{{ $genderAllL }} <small>({{ $pctL }}%)</small></span>
          </a>

          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_gender' => 'P']) }}"
            class="db-legend-row"
            data-export-label="Perempuan"
            data-export-value="{{ $genderAllP }} ({{ $pctP }}%)"
            data-export-color="#e11d74"
            data-export-pct="{{ $pctP }}"
            title="Klik untuk melihat daftar peserta Perempuan"
          >
            <span class="db-legend-row__left">
              <span class="db-legend-row__swatch" style="background:#e11d74;"></span>
              <span>Perempuan</span>
            </span>
            <span class="db-legend-row__val">{{ $genderAllP }} <small>({{ $pctP }}%)</small></span>
          </a>

          @if ($genderAllU > 0)
            <a
              href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_gender' => 'unknown']) }}"
              class="db-legend-row"
              data-export-label="Belum diisi"
              data-export-value="{{ $genderAllU }} ({{ $pctU }}%)"
              data-export-color="#94a3b8"
              data-export-pct="{{ $pctU }}"
              title="Peserta yang belum melengkapi jenis kelamin"
            >
              <span class="db-legend-row__left">
                <span class="db-legend-row__swatch" style="background:#94a3b8;"></span>
                <span>Belum diisi</span>
              </span>
              <span class="db-legend-row__val">{{ $genderAllU }} <small>({{ $pctU }}%)</small></span>
            </a>
          @endif
        </div>
      </div>
    @endif
  </x-db.chart-card>

  <x-db.chart-card
    id="overviewTrendCard"
    title="Tren Peserta Aktif Bulanan"
    :subtitle="'12 bulan terakhir · Puncak ' . ($peakMonth['full'] ?? '-') . ' (' . ($peakMonth['count'] ?? 0) . ' peserta) · Bulan ini: ' . ($currentMonthEntry['count'] ?? 0)"
    dot="green"
    export-prefix="tren-peserta-bulanan"
  >
    <div class="db-trend-wrap">
      <svg
        class="db-trend-svg"
        viewBox="0 0 {{ $svgW }} {{ $svgH }}"
        data-export-svg="1"
        role="img"
        aria-label="Grafik tren peserta aktif 12 bulan terakhir"
      >
        <defs>
          <linearGradient id="prismaTrendGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#55a630" stop-opacity="0.26" />
            <stop offset="100%" stop-color="#55a630" stop-opacity="0.02" />
          </linearGradient>
        </defs>

        @for ($g = 0; $g <= 3; $g++)
          @php
            $gy = round($padT + ($plotH * $g / 3), 1);
            $gVal = (int) round($maxTrend * (1 - $g / 3));
          @endphp
          <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" class="db-trend-gridline" />
          <text x="{{ $padL - 6 }}" y="{{ $gy + 3.5 }}" text-anchor="end" class="db-trend-axis-label">{{ $gVal }}</text>
        @endfor

        <polygon points="{{ $areaStr }}" fill="url(#prismaTrendGrad)" />
        <polyline points="{{ $polylineStr }}" fill="none" stroke="#55a630" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round" />

        @foreach ($pts as $idx => $p)
          @php
            $isLast = $idx === count($pts) - 1;
            $isPeak = $p['count'] > 0 && $p['count'] === ($peakMonth['count'] ?? -1);
          @endphp
          <circle
            cx="{{ $p['x'] }}"
            cy="{{ $p['y'] }}"
            r="{{ ($isLast || $isPeak) ? 4 : 2.8 }}"
            fill="{{ $isLast ? '#005596' : '#55a630' }}"
            stroke="#ffffff"
            stroke-width="1.5"
          >
            <title>{{ $p['full'] }}: {{ $p['count'] }} peserta aktif</title>
          </circle>
          @if ($isLast || $isPeak || ($idx % 2 === 0 && $p['count'] > 0))
            <text x="{{ $p['x'] }}" y="{{ max(12, $p['y'] - 8) }}" text-anchor="middle" class="db-trend-val-label">{{ $p['count'] }}</text>
          @endif
          <text x="{{ $p['x'] }}" y="{{ $svgH - 8 }}" text-anchor="middle" class="db-trend-axis-label">{{ $p['label'] }}</text>
        @endforeach
      </svg>
    </div>
  </x-db.chart-card>
</section>
