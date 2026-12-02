{{-- Super Admin (Kepala BPS) — Flat, High-Interpretability Overview --}}

<!-- 1. Unified 4-Column Metric Strip -->
<section class="db-stat-strip" aria-label="Ringkasan angka utama">
  <div class="db-stat">
    <div class="db-stat__label">Peserta Aktif</div>
    <div class="db-stat__val">{{ $activeNow->count() }}</div>
    <div class="db-stat__meta">{{ $upcomingCount }} akan datang / verifikasi</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">Total Pernah Magang</div>
    <div class="db-stat__val">{{ $summaryInterns->count() }}</div>
    <div class="db-stat__meta">{{ $inactiveCount }} alumni &amp; tidak aktif</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">
      <span>Sisa Kuota Kantor</span>
      <span class="ui-chip {{ $quotaLeft > 0 ? 'ui-chip--green' : 'ui-chip--orange' }}">{{ $quotaLeft > 0 ? 'Tersedia' : 'Penuh' }}</span>
    </div>
    <div class="db-stat__val">{{ $quotaLeft }} <small>/ {{ $quotaMax }} kursi</small></div>
    <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true"><span style="width:{{ $quotaPct }}%;"></span></div>
    <div class="db-stat__meta">{{ $current->count() }} terisi ({{ $quotaPct }}%)</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">Rata-rata Evaluasi</div>
    <div class="db-stat__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 10</small></div>
    <div class="db-stat__meta">Pembimbing {{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} · {{ $unlockedReviews->count() }} ulasan</div>
  </div>
</section>

<!-- 2. Pipeline Tahap Peserta -->
<nav class="db-pipe" aria-label="Tahap peserta magang">
  @foreach ($pipeline as $stageKey => $stage)
    <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_stage' => $stageKey]) }}" class="db-pipe__step" data-stage="{{ $stageKey }}" @if ($stage['count'] && in_array($stageKey, ['verifying', 'invited'], true)) data-hot @endif>
      <span>{{ $stage['label'] }}</span>
      <b>{{ $stage['count'] }}</b>
    </a>
  @endforeach
</nav>

<!-- 3. Okupansi per Fungsi (Horizontal Bars + Nama Pembimbing) + Prioritas Tindakan -->
<div class="db-bento-main">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Okupansi Kuota per Fungsi</h2>
        <div class="db-card__sub">{{ $overlappingActiveCount }} dari {{ $totalMaxQuota }} kursi terisi ({{ $quotaStart }} s.d. {{ $quotaEnd }})</div>
      </div>
      <form action="{{ route('dashboard') }}" method="GET" style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
        <input type="hidden" name="tab" value="overview">
        <input type="date" name="quota_start" value="{{ $quotaStart }}" class="db-input" style="width:124px;height:28px;font-size:12px;">
        <span style="font-size:12px;color:var(--u-faint);">–</span>
        <input type="date" name="quota_end" value="{{ $quotaEnd }}" class="db-input" style="width:124px;height:28px;font-size:12px;">
        <button type="submit" class="db-btn db-btn--sm">Hitung</button>
      </form>
    </div>

    <div>
      @foreach ($mentors as $m)
        @php
          $pct = $m->max_quota > 0 ? min(100, round(($m->active_interns_count / $m->max_quota) * 100)) : 0;
          $isFull = $m->active_interns_count >= $m->max_quota;
        @endphp
        <div class="db-occ-row">
          <div class="db-occ-row__who">
            <span class="db-occ-row__div">{{ $m->bps_division }}</span>
            <span class="db-occ-row__mentor" title="{{ $m->user->name }}">{{ $m->user->name }}</span>
          </div>
          <span class="db-occ-row__num" @if ($isFull) style="color:var(--db-orange-ink);" @endif>{{ $m->active_interns_count }}/{{ $m->max_quota }} · {{ $pct }}%</span>
          <div class="db-occ-row__bar">
            <div class="db-bar {{ $isFull ? 'db-bar--orange' : '' }}"><span style="width:{{ $pct }}%;"></span></div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
        <div class="db-card__sub">Antrean operasional kantor</div>
      </div>
      <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
    </div>
    <div>
      @forelse ($todos as $todo)
        <div class="db-todo-row">
          <span class="db-todo-row__text">
            <span class="db-todo-row__dot" aria-hidden="true"></span>
            <span>{{ $todo['text'] }}</span>
          </span>
          @if ($todo['tab'])
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka &rarr;</button>
          @endif
        </div>
      @empty
        <div style="padding:18px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
</div>

<!-- 4. Kalender Jadwal Magang -->
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Magang',
    'calSub' => 'Seret linimasa untuk menggeser waktu, klik nama peserta untuk rincian.',
])

<!-- 5. Program, Evaluasi & Sebaran -->
<div class="db-grid-2">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Komposisi Jalur &amp; Status</h2>
        <div class="db-card__sub">Seluruh peserta sepanjang masa ({{ $summaryInterns->count() }} orang)</div>
      </div>
    </div>
    <div class="db-card__body" style="display:grid;gap:16px;">
      <!-- Stacked ratio bar: Hijau BPS (Jalur Kampus) & Oranye BPS (Maganghub Kemnaker) -->
      <div style="display:grid;gap:8px;">
        <div style="display:flex;height:10px;border-radius:999px;overflow:hidden;background:var(--u-fill-2);" role="img" aria-label="Magang Mandiri {{ $kampusPct }}%, Program Pemagangan Nasional {{ $kemnakerPct }}%">
          <div style="width:{{ $kampusPct }}%;background:var(--bps-green);"></div>
          <div style="width:{{ $kemnakerPct }}%;background:var(--bps-orange);"></div>
        </div>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;font-size:12.5px;">
          <span style="display:inline-flex;align-items:center;gap:7px;"><i style="width:8px;height:8px;border-radius:2px;background:var(--bps-green);display:inline-block;"></i>Magang Mandiri: <strong style="font-family:var(--font-mono);color:var(--p-heading);">{{ $kampusCount }} ({{ $kampusPct }}%)</strong></span>
          <span style="display:inline-flex;align-items:center;gap:7px;"><i style="width:8px;height:8px;border-radius:2px;background:var(--bps-orange);display:inline-block;"></i>Program Pemagangan Nasional: <strong style="font-family:var(--font-mono);color:var(--p-heading);">{{ $kemnakerCount }} ({{ $kemnakerPct }}%)</strong></span>
        </div>
      </div>

      <div style="border-top:1px solid var(--u-line-soft);padding-top:14px;display:grid;grid-template-columns:repeat(3,1fr);gap:12px;">
        @foreach (['Sedang berjalan' => $activeNow->count(), 'Akan datang' => $upcomingCount, 'Alumni / selesai' => $inactiveCount] as $stLabel => $stCount)
          <div>
            <div style="font-size:11.5px;color:var(--u-faint);">{{ $stLabel }}</div>
            <div style="font-size:20px;font-weight:700;font-family:var(--font-mono);color:var(--p-heading);margin-top:2px;">{{ $stCount }}</div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Skor Evaluasi per Aspek</h2>
        <div class="db-card__sub">Skala 1–10 dari {{ $unlockedReviews->count() }} evaluasi terbuka</div>
      </div>
    </div>
    <div class="db-card__body" style="display:grid;gap:14px;">
      @foreach ($scores as $group)
        <div style="display:grid;gap:7px;">
          <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:600;">
            <span>{{ $group['label'] }}</span>
            <span style="font-family:var(--font-mono);">{{ $fmtScore($group['avg']) }} / 10</span>
          </div>
          @forelse ($group['aspects'] as $aspect => $avg)
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;color:var(--u-muted);">
                <span style="text-transform:capitalize;">{{ str_replace('_', ' ', $aspect) }}</span>
                <span style="font-family:var(--font-mono);">{{ number_format($avg, 1) }}</span>
              </div>
              <div class="db-bar"><span style="width:{{ round($avg * 10) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:12px;color:var(--u-faint);">Belum ada skor yang terbuka.</div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>
</div>

<!-- 6. Sebaran Institusi, Program Studi, & Aktivitas Terbaru -->
<div class="db-grid-3">
  @foreach ($distributions as $distTitle => [$distUnit, $distCounts])
    <div class="db-card">
      <div class="db-card__head">
        <h2 class="db-card__title">{{ $distTitle }}</h2>
        <span style="font-size:12px;color:var(--u-faint);font-family:var(--font-mono);">{{ $distCounts->count() }} {{ $distUnit }}</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:11px;">
        @forelse ($distCounts->take(6) as $distName => $distCount)
          <div style="min-width:0;">
            <div style="display:flex;align-items:baseline;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:10px;min-width:0;">
              <span style="min-width:0;flex:1;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $distName }}">{{ $distName }}</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);flex-shrink:0;">{{ $distCount }} · {{ round($distCount / max(1, $summaryInterns->count()) * 100) }}%</span>
            </div>
            <div class="db-bar {{ $distTitle === 'Program Studi' ? 'db-bar--sky' : '' }}"><span style="width:{{ round($distCount / max(1, $distCounts->max()) * 100) }}%;"></span></div>
          </div>
        @empty
          <div style="font-size:13px;color:var(--u-muted);">Belum ada peserta.</div>
        @endforelse
      </div>
    </div>
  @endforeach

  <div class="db-card">
    <div class="db-card__head">
      <h2 class="db-card__title">Aktivitas Terbaru</h2>
    </div>
    <div>
      @forelse ($feed->take(6) as [$feedAt, $feedText])
        <div class="db-feed__row">
          <span>{{ $feedText }}</span>
          <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" class="db-feed__time">{{ $feedAt->diffForHumans() }}</time>
        </div>
      @empty
        <div style="padding:18px;font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
      @endforelse
    </div>
  </div>
</div>
