{{-- Executive Oversight (Kepala BPS) & Operational Overview (Admin Administrasi / Super Admin) --}}
@php
  $maxMentorActive = max(1, (int) $mentors->max('active_interns_count'));
@endphp

<!-- 1. 4 Metric Cards (Separate Surface Cards + Info Popovers) -->
@if ($showOverviewKpis)
<section class="db-metrics" aria-label="Ringkasan angka utama">
  <div class="db-metric">
    <div class="db-metric__label">
      <span>Peserta Aktif</span>
      <button type="button" class="db-info-tip" aria-label="Info Peserta Aktif" data-tip="Jumlah peserta yang sedang aktif menjalani magang hari ini.">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $activeNow->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Total Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Total Peserta" data-tip="Gabungan {{ $activeNow->count() }} peserta aktif dan {{ $alumniCount }} alumni.">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Indeks Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Indeks Peserta" data-tip="Rata-rata evaluasi bulanan pembimbing ke peserta ({{ $scores['MENTOR_TO_INTERN']['n'] }} penilaian, skala SB=4 s.d. K=1).">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 4{{ $scores['MENTOR_TO_INTERN']['grade'] ? ' · ' . $scores['MENTOR_TO_INTERN']['grade'] : '' }}</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['MENTOR_TO_INTERN']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['MENTOR_TO_INTERN']['avg']) }}%;"></span></div>
  </div>

  @if ($user->isKepalaBps() || $user->canMentor())
    <div class="db-metric">
      <div class="db-metric__label">
        <span>{{ $user->isKepalaBps() ? 'Indeks Pembimbing' : 'Indeks Bimbingan Saya' }}</span>
        <button type="button" class="db-info-tip" aria-label="Info Indeks Pembimbing" data-tip="Rata-rata umpan balik akhir dari peserta ke pembimbing ({{ $scores['INTERN_TO_MENTOR']['n'] }} ulasan, skala SB=4 s.d. K=1).">
          <x-ui.icon name="info" size="14" />
        </button>
      </div>
      <div class="db-metric__val">{{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} <small>/ 4{{ $scores['INTERN_TO_MENTOR']['grade'] ? ' · ' . $scores['INTERN_TO_MENTOR']['grade'] : '' }}</small></div>
      <div class="db-bar db-metric__bar {{ $scoreTone($scores['INTERN_TO_MENTOR']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['INTERN_TO_MENTOR']['avg']) }}%;"></span></div>
    </div>
  @else
    <div class="db-metric">
      <div class="db-metric__label">
        <span>Kuota Terisi</span>
        <button type="button" class="db-info-tip" aria-label="Info Kuota Kantor" data-tip="Sisa {{ $quotaLeft }} dari {{ $officeQuota }} kursi magang aktif di BPS Kabupaten Banjar.">
          <x-ui.icon name="info" size="14" />
        </button>
      </div>
      <div class="db-metric__val">{{ $officeActiveCount }} <small>/ {{ $officeQuota }} kursi</small></div>
      <div class="db-bar db-metric__bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true"><span style="width:{{ $quotaPct }}%;"></span></div>
    </div>
  @endif
</section>
@endif

<!-- 2. Kalender Jadwal Magang -->
@if ($showOverviewCalendar)
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Magang',
])
@endif

<!-- 3. Diagram Sebaran Institusi & Program Studi (Terpisah, Filter Periode, Ekspor PNG/JPG) -->
@if ($showOverviewDistributionsCard)
@include('dashboard.partials.overview-distributions')
@endif

<!-- 3b. Demografi Gender (L/P) & Tren Peserta Aktif Bulanan -->
@if ($showOverviewDemographics)
@include('dashboard.partials.overview-demographics')
@endif

{{-- 4. Distribusi Peserta per Fungsi (Manual Plotting + Kuota Kantor) + Antrean Tindakan (disembunyikan sementara via toggle) --}}
@if ($showOverviewDistributions || $showOverviewTodos)
<div class="{{ ($showOverviewDistributions && $showOverviewTodos) ? 'db-bento-main' : '' }}" style="{{ ($showOverviewDistributions && $showOverviewTodos) ? '' : 'display:grid;gap:20px;' }}">
  @if ($showOverviewDistributions)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Distribusi Peserta per Fungsi</h2>
        <div class="db-card__sub">{{ $officeActiveCount }} peserta aktif tersebar pada pembimbing BPS (penempatan diatur manual)</div>
      </div>
      <button type="button" class="db-btn db-btn--sm" onclick="switchTab('mentors', 'Kelompok Bimbingan')">Atur Pembimbing</button>
    </div>

    <div class="db-occ-toolbar">
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
        <span>Sisa Kuota Kantor</span>
        <strong style="color:var(--p-heading);font-variant-numeric:tabular-nums;">{{ $quotaLeft }} / {{ $officeQuota }} kursi</strong>
        <span>· {{ $officeActiveCount }} terisi ({{ $quotaPct }}%)</span>
      </div>
      <div style="display:flex;align-items:center;gap:10px;">
        <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" style="width:96px;" aria-hidden="true"><span style="width:{{ $quotaPct }}%;"></span></div>
        @if ($user->isOperationalManager())
          <button type="button" class="db-btn db-btn--sm" style="height:26px;padding:0 10px;font-size:11.5px;" onclick="openModal('modalOfficeQuota')">Atur Kuota</button>
        @endif
      </div>
    </div>

    <div>
      @foreach ($mentors as $m)
        @php
          $barPct = $m->active_interns_count > 0 ? round(($m->active_interns_count / $maxMentorActive) * 100) : 0;
        @endphp
        <div class="db-occ-row">
          <div class="db-occ-row__who">
            <span class="db-occ-row__div">{{ $m->division_name }}</span>
            <span class="db-occ-row__mentor" title="{{ $m->user->name }}">{{ $m->user->name }}</span>
          </div>
          <span class="db-occ-row__num">{{ $m->active_interns_count }} aktif <span style="color:var(--u-faint);font-weight:400;">· {{ $m->total_interns_count }} total</span></span>
          <div class="db-occ-row__bar">
            <div class="db-bar"><span style="width:{{ $barPct }}%;"></span></div>
          </div>
        </div>
      @endforeach
    </div>
  </div>
  @endif

  @if ($showOverviewTodos)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
        <div class="db-card__sub">Antrean operasional kantor</div>
      </div>
      <div style="display:flex;align-items:center;gap:6px;">
        <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
        <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'todos']) }}" class="db-btn db-btn--ghost db-btn--sm"><span>Semua</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
      </div>
    </div>

    <nav class="db-stage-row" style="grid-template-columns:repeat(2,minmax(0,1fr));" aria-label="Ringkasan status peserta">
      <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'active']) }}" class="db-stage-pill" data-stage="running">
        <span>Peserta Aktif</span>
        <b>{{ $activeNow->count() }}</b>
      </a>
      <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'alumni']) }}" class="db-stage-pill" data-stage="alumni">
        <span>Alumni</span>
        <b>{{ $alumniCount }}</b>
      </a>
    </nav>

    <div>
      @forelse ($todos as $todo)
        <div class="db-todo-row">
          <span class="db-todo-row__text">
            <span class="db-todo-row__dot" aria-hidden="true"></span>
            <span>{{ $todo['text'] }}</span>
          </span>
          @if ($todo['tab'])
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka</button>
          @endif
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
  @endif
</div>
@endif

{{-- 5. Komposisi Jalur & Evaluasi + Aktivitas Terbaru (disembunyikan sementara via toggle) --}}
@if ($showOverviewTrackAndScores || $showOverviewActivities)
<div class="{{ ($showOverviewTrackAndScores && $showOverviewActivities) ? 'db-grid-2' : '' }}" style="{{ ($showOverviewTrackAndScores && $showOverviewActivities) ? '' : 'display:grid;gap:20px;' }}">
  @if ($showOverviewTrackAndScores)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Jalur Magang &amp; Skor Evaluasi</h2>
        <div class="db-card__sub">{{ $summaryInterns->count() }} peserta tercatat · rubrik evaluasi terbuka</div>
      </div>
    </div>

    <div class="db-card__body" style="display:grid;gap:16px;">
      <div style="display:grid;gap:7px;padding-bottom:14px;border-bottom:1px solid var(--u-line-soft);">
        <div style="display:flex;height:8px;border-radius:999px;overflow:hidden;background:var(--u-fill-2);" role="img" aria-label="Magang Mandiri {{ $kampusPct }}%, Program Pemagangan Nasional {{ $kemnakerPct }}%">
          <div style="width:{{ $kampusPct }}%;background:var(--bps-green);"></div>
          <div style="width:{{ $kemnakerPct }}%;background:var(--bps-orange);"></div>
        </div>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;font-size:12px;color:var(--u-muted);">
          <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-green);display:inline-block;"></i>Magang Mandiri: <strong style="font-variant-numeric:tabular-nums;color:var(--p-heading);">{{ $kampusCount }} ({{ $kampusPct }}%)</strong></span>
          <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-orange);display:inline-block;"></i>Program Pemagangan Nasional: <strong style="font-variant-numeric:tabular-nums;color:var(--p-heading);">{{ $kemnakerCount }} ({{ $kemnakerPct }}%)</strong></span>
        </div>
      </div>

      @foreach ($scores as $group)
        <div style="display:grid;gap:7px;">
          <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:600;">
            <span>{{ $group['label'] }}</span>
            <span style="font-variant-numeric:tabular-nums;">{{ $fmtScore($group['avg']) }} / 4.00{{ $group['grade'] ? ' · ' . $group['grade'] : '' }}</span>
          </div>
          @forelse ($group['aspects'] as $aspect => $avg)
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;color:var(--u-muted);">
                <span>{{ $aspect }}</span>
                <span style="font-variant-numeric:tabular-nums;">{{ \App\Support\EvaluationScale::gradeFromAverage($avg) }} ({{ number_format($avg, 2) }})</span>
              </div>
              <div class="db-bar {{ $scoreTone($avg) }}"><span style="width:{{ $scorePct($avg) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:12px;color:var(--u-faint);">Belum ada skor evaluasi yang tercatat.</div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>
  @endif

  @if ($showOverviewActivities)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Aktivitas Terbaru</h2>
        <div class="db-card__sub">Jejak logbook, milestone, evaluasi, dan arsip surat</div>
      </div>
      <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--ghost db-btn--sm"><span>Lihat Semua</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
    </div>

    <div>
      @forelse ($feed->take(7) as [$feedAt, $feedText])
        <div class="db-feed__row">
          <span>{{ $feedText }}</span>
          <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" class="db-feed__time">{{ $feedAt->diffForHumans() }}</time>
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
      @endforelse
    </div>
  </div>
  @endif
</div>
@endif
