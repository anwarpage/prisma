{{-- Panel Analitik Collapsible: Proyek Akhir (Kategori + Cross-Filter, Tim vs Individu, Top Tech Stack) --}}
@php
  $pa = $projectAnalytics ?? null;
  $wp = $widgetPrefs ?? $user->widgetPreferences();
  $showCat = (bool) ($wp['projects.category_chart'] ?? true);
  $showCollab = (bool) ($wp['projects.collaboration_chart'] ?? true);
  $showStack = (bool) ($wp['projects.tech_stack_chart'] ?? true);
  $visibleCount = ($showCat ? 1 : 0) + ($showCollab ? 1 : 0) + ($showStack ? 1 : 0);
@endphp

@if ($pa && $visibleCount > 0)
  @php
    $stripClass = $visibleCount === 1 ? 'db-analytics-strip db-analytics-strip--1' : ($visibleCount === 2 ? 'db-analytics-strip db-analytics-strip--2' : 'db-analytics-strip');
    $catTotal = (int) ($pa['cat_total'] ?? 0);
    $cats = $pa['categories'] ?? [];
    $maxCat = max(1, (int) collect($cats)->max('count'));

    $teamTotal = (int) ($pa['team_total'] ?? 0);
    $teamCnt = (int) ($pa['collaboration']['team'] ?? 0);
    $soloCnt = (int) ($pa['collaboration']['solo'] ?? 0);
    $pctOf = fn (int $n, int $d) => $d > 0 ? round(($n / $d) * 100, 1) : 0;
    $teamPct = $pctOf($teamCnt, $teamTotal);
    $soloPct = $teamTotal > 0 ? round(100 - $teamPct, 1) : 0;
    $donutC = 238.761;
    $lenTeam = $teamTotal > 0 ? ($teamCnt / $teamTotal) * $donutC : 0;
    $lenSolo = $teamTotal > 0 ? ($soloCnt / $teamTotal) * $donutC : 0;

    $stacks = $pa['tech_stacks'] ?? [];
    $maxStack = max(1, (int) collect($stacks)->max('count'));
    $activeCat = (string) ($projectFilters['category'] ?? '');
    $activeTeam = (string) ($projectFilters['team'] ?? '');
  @endphp

  <section id="projectsAnalyticsStrip" class="{{ $stripClass }}" aria-label="Ringkasan grafik proyek akhir">
    @if ($showCat)
      <x-db.chart-card
        id="projectCategoryChartCard"
        title="Distribusi Kategori Proyek"
        :subtitle="$catTotal . ' proyek · ' . ($pa['scope_label'] ?? '') . ' (klik kategori untuk saring)'"
        dot="blue"
        export-prefix="proyek-kategori"
      >
        @if ($catTotal === 0)
          <div class="db-acard__empty">Belum ada proyek pada cakupan filter saat ini.</div>
        @else
          <div class="db-hbar-list">
            @foreach ($cats as $catRow)
              @continue($catRow['count'] === 0 && $activeCat !== $catRow['key'])
              @php
                $isActiveCat = $activeCat === $catRow['key'];
                $barW = round(($catRow['count'] / $maxCat) * 100, 1);
                $catPct = $pctOf($catRow['count'], $catTotal);
              @endphp
              <a
                href="{{ route('dashboard', $projectFilterParams(['filter_category' => $isActiveCat ? '' : $catRow['key']])) }}"
                class="db-hbar-item {{ $isActiveCat ? 'is-active' : '' }}"
                data-export-label="{{ $catRow['label'] }}"
                data-export-value="{{ $catRow['count'] }} ({{ $catPct }}%)"
                data-export-color="#005596"
                data-export-pct="{{ $barW }}"
                title="Klik untuk {{ $isActiveCat ? 'menampilkan semua kategori' : 'menyaring kategori ' . $catRow['label'] }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label">{{ $catRow['label'] }}</span>
                  <span class="db-hbar-item__val">{{ $catRow['count'] }} <span style="color:var(--u-faint);font-weight:400;">({{ $catPct }}%)</span></span>
                </div>
                <div class="db-hbar-item__track">
                  <div class="db-hbar-item__fill" style="width:{{ $barW }}%;"></div>
                </div>
              </a>
            @endforeach
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showCollab)
      <x-db.chart-card
        id="projectCollabChartCard"
        title="Kolaborasi Tim vs Individu"
        :subtitle="$teamTotal . ' proyek · klik untuk menyaring format pengerjaan'"
        dot="green"
        export-prefix="proyek-kolaborasi"
      >
        @if ($teamTotal === 0)
          <div class="db-acard__empty">Belum ada data proyek untuk dibandingkan.</div>
        @else
          <div class="db-donut-layout">
            <div class="db-donut-ring" role="img" aria-label="Proyek Tim {{ $teamCnt }} ({{ $teamPct }}%), Proyek Individu {{ $soloCnt }} ({{ $soloPct }}%)">
              <svg viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="38" fill="none" stroke="var(--u-fill-2)" stroke-width="13" />
                @if ($lenTeam > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#55a630" stroke-width="13" stroke-dasharray="{{ round($lenTeam, 2) }} {{ round($donutC, 2) }}" transform="rotate(-90 50 50)" />
                @endif
                @if ($lenSolo > 0)
                  <circle cx="50" cy="50" r="38" fill="none" stroke="#005596" stroke-width="13" stroke-dasharray="{{ round($lenSolo, 2) }} {{ round($donutC, 2) }}" stroke-dashoffset="{{ round(-$lenTeam, 2) }}" transform="rotate(-90 50 50)" />
                @endif
              </svg>
              <div class="db-donut-center">
                <strong>{{ $teamTotal }}</strong>
                <span>proyek</span>
              </div>
            </div>

            <div class="db-donut-legend">
              <a
                href="{{ route('dashboard', $projectFilterParams(['filter_team' => $activeTeam === 'team' ? '' : 'team'])) }}"
                class="db-legend-row {{ $activeTeam === 'team' ? 'is-active' : '' }}"
                data-export-label="Kolaborasi Tim"
                data-export-value="{{ $teamCnt }} ({{ $teamPct }}%)"
                data-export-color="#55a630"
                data-export-pct="{{ $teamPct }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#55a630;"></span>
                  <span>Kolaborasi Tim</span>
                </span>
                <span class="db-legend-row__val">{{ $teamCnt }} <small>({{ $teamPct }}%)</small></span>
              </a>

              <a
                href="{{ route('dashboard', $projectFilterParams(['filter_team' => $activeTeam === 'solo' ? '' : 'solo'])) }}"
                class="db-legend-row {{ $activeTeam === 'solo' ? 'is-active' : '' }}"
                data-export-label="Proyek Individu"
                data-export-value="{{ $soloCnt }} ({{ $soloPct }}%)"
                data-export-color="#005596"
                data-export-pct="{{ $soloPct }}"
              >
                <span class="db-legend-row__left">
                  <span class="db-legend-row__swatch" style="background:#005596;"></span>
                  <span>Proyek Individu</span>
                </span>
                <span class="db-legend-row__val">{{ $soloCnt }} <small>({{ $soloPct }}%)</small></span>
              </a>
            </div>
          </div>
        @endif
      </x-db.chart-card>
    @endif

    @if ($showStack)
      <x-db.chart-card
        id="projectStackChartCard"
        title="Teknologi Terpopuler"
        :subtitle="count($stacks) . ' stack teratas dari ' . ($pa['total'] ?? 0) . ' proyek'"
        dot="purple"
        export-prefix="proyek-tech-stack"
      >
        @if (empty($stacks))
          <div class="db-acard__empty">Belum ada tag teknologi yang dicatat pada proyek.</div>
        @else
          <div class="db-hbar-list">
            @foreach (array_slice($stacks, 0, 5) as $stRow)
              @php $barW = round(($stRow['count'] / $maxStack) * 100, 1); @endphp
              <div
                class="db-hbar-item"
                data-export-label="{{ $stRow['label'] }}"
                data-export-value="{{ $stRow['count'] }} proyek"
                data-export-color="#7c3aed"
                data-export-pct="{{ $barW }}"
              >
                <div class="db-hbar-item__top">
                  <span class="db-hbar-item__label">{{ $stRow['label'] }}</span>
                  <span class="db-hbar-item__val">{{ $stRow['count'] }}</span>
                </div>
                <div class="db-hbar-item__track">
                  <div class="db-hbar-item__fill" style="width:{{ $barW }}%;background:#7c3aed;"></div>
                </div>
              </div>
            @endforeach
          </div>
        @endif
      </x-db.chart-card>
    @endif
  </section>
@endif
