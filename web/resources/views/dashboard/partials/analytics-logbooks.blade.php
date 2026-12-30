{{-- Panel Analitik Collapsible: Logbook Harian (Kartu Metrik Reusable + Komposisi Kehadiran & Status Verifikasi) --}}
@php
  $la = $logbookAnalytics ?? null;
  $wp = $widgetPrefs ?? $user->widgetPreferences();
  $showKpis = (bool) ($wp['logbooks.kpis'] ?? true);
  $showAtt = (bool) ($wp['logbooks.attendance_chart'] ?? true);
  $showApp = (bool) ($wp['logbooks.approval_chart'] ?? true);
  $visibleCharts = ($showAtt ? 1 : 0) + ($showApp ? 1 : 0);
  $hasAnyVisible = $showKpis || $visibleCharts > 0;
@endphp

@if ($la && $hasAnyVisible)
  @php
    $stripClass = $visibleCharts === 1 ? 'db-analytics-strip db-analytics-strip--1' : 'db-analytics-strip db-analytics-strip--2';
    $tot = (int) ($la['total'] ?? 0);
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;

    $hadirCount = (int) ($la['attendance']['HADIR'] ?? 0);
    $appApproved = (int) ($la['approval']['APPROVED'] ?? 0);
    $appPending = (int) ($la['approval']['PENDING'] ?? 0);
    $appRevision = (int) ($la['approval']['REVISION'] ?? 0);
    $pApproved = $pctOf($appApproved, $tot);
    $pPending = $pctOf($appPending, $tot);
    $pRevision = $pctOf($appRevision, $tot);

    $attItems = [
        ['key' => 'HADIR', 'label' => 'Hadir', 'count' => $hadirCount, 'color' => '#55a630'],
        ['key' => 'DINAS_LUAR', 'label' => 'Dinas Luar / WFH', 'count' => (int) ($la['attendance']['DINAS_LUAR'] ?? 0), 'color' => '#005596'],
        ['key' => 'IZIN', 'label' => 'Izin', 'count' => (int) ($la['attendance']['IZIN'] ?? 0), 'color' => '#f37021'],
        ['key' => 'SAKIT', 'label' => 'Sakit', 'count' => (int) ($la['attendance']['SAKIT'] ?? 0), 'color' => '#dc2626'],
    ];

    $donutC = 238.761;
    $lenApproved = $tot > 0 ? ($appApproved / $tot) * $donutC : 0;
    $lenPending = $tot > 0 ? ($appPending / $tot) * $donutC : 0;
    $lenRevision = $tot > 0 ? ($appRevision / $tot) * $donutC : 0;
    $curStatus = (string) ($logbookFilters['status'] ?? '');
    $curAttendance = (string) ($logbookFilters['attendance'] ?? '');
    $activeView = $curView ?? ($logbookView ?? 'entries');
  @endphp

  <div id="logbooksAnalyticsStrip" style="display:grid;gap:16px;" aria-label="Panel analitik logbook harian">
    @if ($showKpis && $activeView !== 'missing')
      <x-db.metric-grid id="logbooksKpiGrid" data-prisma-swap="kpi" label="Ringkasan angka logbook bulanan">
        <x-db.metric-card
          label="Total Catatan"
          :value="$tot"
          :meta="'Entri pada ' . $logbookMonthLabel"
          :href="route('dashboard', $logbookFilterParams(['filter_status' => '', 'filter_attendance' => '']))"
          :selected="$curStatus === '' && $curAttendance === '' && $activeView !== 'queue'"
        />
        <x-db.metric-card
          label="Hadir"
          :value="$hadirCount"
          :meta="$pctOf($hadirCount, $tot) . '% dari total catatan'"
          :href="route('dashboard', $logbookFilterParams(['filter_attendance' => $curAttendance === 'HADIR' ? '' : 'HADIR']))"
          :selected="$curAttendance === 'HADIR'"
        />
        <x-db.metric-card
          label="Menunggu Verifikasi"
          :value="$appPending"
          meta="Menunggu tinjauan pembimbing"
          :href="route('dashboard', $logbookFilterParams(['filter_status' => $curStatus === 'PENDING' ? '' : 'PENDING']))"
          :selected="$curStatus === 'PENDING' || $activeView === 'queue'"
        />
        <x-db.metric-card
          label="Disetujui"
          :value="$appApproved"
          :meta="$pApproved . '% siap untuk rekap PDF'"
          :bar-pct="$pApproved"
          bar-tone="db-bar--green"
          :href="route('dashboard', $logbookFilterParams(['filter_status' => $curStatus === 'APPROVED' ? '' : 'APPROVED']))"
          :selected="$curStatus === 'APPROVED'"
        />
      </x-db.metric-grid>
    @endif

    @if ($visibleCharts > 0)
      <section class="{{ $stripClass }}" aria-label="Ringkasan grafik logbook harian">
        @if ($showAtt)
          <x-db.chart-card
            id="logbookAttendanceChartCard"
            title="Komposisi Kehadiran Bulanan"
            :subtitle="$tot . ' entri · ' . ($la['scope_label'] ?? $logbookMonthLabel)"
            dot="green"
            export-prefix="logbook-komposisi-kehadiran"
          >
            @if ($tot === 0)
              <div class="db-acard__empty">Belum ada catatan logbook pada bulan {{ $logbookMonthLabel }}.</div>
            @else
              <div class="db-ratio-group">
                <div class="db-ratio-track" role="img" aria-label="Komposisi kehadiran bulan {{ $logbookMonthLabel }}">
                  @foreach ($attItems as $ai)
                    @if ($ai['count'] > 0)
                      <div class="db-ratio-seg" style="width:{{ $pctOf($ai['count'], $tot) }}%;background:{{ $ai['color'] }};" title="{{ $ai['label'] }}: {{ $ai['count'] }} ({{ $pctOf($ai['count'], $tot) }}%)"></div>
                    @endif
                  @endforeach
                </div>
                <div class="db-hbar-list" style="margin-top:4px;">
                  @foreach ($attItems as $ai)
                    @php $aiPct = $pctOf($ai['count'], $tot); @endphp
                    <div
                      class="db-hbar-item"
                      data-export-label="{{ $ai['label'] }}"
                      data-export-value="{{ $ai['count'] }} ({{ $aiPct }}%)"
                      data-export-color="{{ $ai['color'] }}"
                      data-export-pct="{{ $aiPct }}"
                    >
                      <div class="db-hbar-item__top">
                        <span class="db-hbar-item__label" style="display:inline-flex;align-items:center;gap:6px;">
                          <span class="db-legend-row__swatch" style="background:{{ $ai['color'] }};"></span>
                          <span>{{ $ai['label'] }}</span>
                        </span>
                        <span class="db-hbar-item__val">{{ $ai['count'] }} <span style="color:var(--u-faint);font-weight:400;">({{ $aiPct }}%)</span></span>
                      </div>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
          </x-db.chart-card>
        @endif

        @if ($showApp)
          <x-db.chart-card
            id="logbookApprovalChartCard"
            title="Status Verifikasi Logbook"
            :subtitle="$pApproved . '% disetujui · klik status untuk menyaring daftar'"
            dot="blue"
            export-prefix="logbook-status-verifikasi"
          >
            @if ($tot === 0)
              <div class="db-acard__empty">Belum ada logbook untuk diverifikasi pada bulan ini.</div>
            @else
              <div class="db-donut-layout">
                <div class="db-donut-ring" role="img" aria-label="Disetujui {{ $pApproved }}%, Menunggu {{ $pPending }}%, Perlu Revisi {{ $pRevision }}%">
                  <svg viewBox="0 0 100 100">
                    <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                    @if ($lenApproved > 0)
                      <circle cx="50" cy="50" r="38" fill="none" stroke="#55a630" stroke-width="13" stroke-dasharray="{{ round($lenApproved, 2) }} {{ round($donutC, 2) }}" transform="rotate(-90 50 50)" />
                    @endif
                    @if ($lenPending > 0)
                      <circle cx="50" cy="50" r="38" fill="none" stroke="#f37021" stroke-width="13" stroke-dasharray="{{ round($lenPending, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-$lenApproved, 2) }}" transform="rotate(-90 50 50)" />
                    @endif
                    @if ($lenRevision > 0)
                      <circle cx="50" cy="50" r="38" fill="none" stroke="#dc2626" stroke-width="13" stroke-dasharray="{{ round($lenRevision, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-($lenApproved + $lenPending), 2) }}" transform="rotate(-90 50 50)" />
                    @endif
                  </svg>
                  <div class="db-donut-center">
                    <strong>{{ $pApproved }}%</strong>
                    <span>disetujui</span>
                  </div>
                </div>

                <div class="db-donut-legend">
                  <a
                    href="{{ route('dashboard', $logbookFilterParams(['filter_status' => $curStatus === 'APPROVED' ? '' : 'APPROVED'])) }}"
                    class="db-legend-row {{ $curStatus === 'APPROVED' ? 'is-active' : '' }}"
                    data-export-label="Disetujui"
                    data-export-value="{{ $appApproved }} ({{ $pApproved }}%)"
                    data-export-color="#55a630"
                    data-export-pct="{{ $pApproved }}"
                  >
                    <span class="db-legend-row__left">
                      <span class="db-legend-row__swatch" style="background:#55a630;"></span>
                      <span>Disetujui</span>
                    </span>
                    <span class="db-legend-row__val">{{ $appApproved }} <small>({{ $pApproved }}%)</small></span>
                  </a>

                  <a
                    href="{{ route('dashboard', $logbookFilterParams(['filter_status' => $curStatus === 'PENDING' ? '' : 'PENDING'])) }}"
                    class="db-legend-row {{ $curStatus === 'PENDING' ? 'is-active' : '' }}"
                    data-export-label="Menunggu Verifikasi"
                    data-export-value="{{ $appPending }} ({{ $pPending }}%)"
                    data-export-color="#f37021"
                    data-export-pct="{{ $pPending }}"
                  >
                    <span class="db-legend-row__left">
                      <span class="db-legend-row__swatch" style="background:#f37021;"></span>
                      <span>Menunggu</span>
                    </span>
                    <span class="db-legend-row__val">{{ $appPending }} <small>({{ $pPending }}%)</small></span>
                  </a>

                  <a
                    href="{{ route('dashboard', $logbookFilterParams(['filter_status' => $curStatus === 'REVISION' ? '' : 'REVISION'])) }}"
                    class="db-legend-row {{ $curStatus === 'REVISION' ? 'is-active' : '' }}"
                    data-export-label="Perlu Revisi"
                    data-export-value="{{ $appRevision }} ({{ $pRevision }}%)"
                    data-export-color="#dc2626"
                    data-export-pct="{{ $pRevision }}"
                  >
                    <span class="db-legend-row__left">
                      <span class="db-legend-row__swatch" style="background:#dc2626;"></span>
                      <span>Perlu Revisi</span>
                    </span>
                    <span class="db-legend-row__val">{{ $appRevision }} <small>({{ $pRevision }}%)</small></span>
                  </a>
                </div>
              </div>
            @endif
          </x-db.chart-card>
        @endif
      </section>
    @endif
  </div>
@endif
