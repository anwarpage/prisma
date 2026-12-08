{{-- Super Admin (Kepala BPS) — Executive Oversight, Kuota Kantor Global, 2 Status (Aktif & Alumni) --}}
@php
  $maxMentorActive = max(1, (int) $mentors->max('active_interns_count'));
@endphp

<!-- 1. 4 Metric Cards (Separate Surface Cards + Info Popovers) -->
<section class="db-metrics" aria-label="Ringkasan angka utama">
  <div class="db-metric">
    <div class="db-metric__label">
      <span>Peserta Aktif</span>
      <button type="button" class="db-info-tip" aria-label="Info Peserta Aktif" data-tip="Jumlah peserta yang sedang aktif menjalani magang hari ini.">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $activeNow->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Total Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Total Peserta" data-tip="Gabungan {{ $activeNow->count() }} peserta aktif dan {{ $alumniCount }} alumni.">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Skor Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Skor Peserta" data-tip="Rata-rata penilaian dari pembimbing ke peserta ({{ $scores['MENTOR_TO_INTERN']['n'] }} ulasan terbuka, skala 1–10).">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 10</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['MENTOR_TO_INTERN']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['MENTOR_TO_INTERN']['avg']) }}%;"></span></div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Skor Pembimbing</span>
      <button type="button" class="db-info-tip" aria-label="Info Skor Pembimbing" data-tip="Rata-rata penilaian dari peserta ke pembimbing ({{ $scores['INTERN_TO_MENTOR']['n'] }} ulasan terbuka, skala 1–10).">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} <small>/ 10</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['INTERN_TO_MENTOR']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['INTERN_TO_MENTOR']['avg']) }}%;"></span></div>
  </div>
</section>

<!-- 2. Kalender Jadwal Magang -->
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Magang',
])

<!-- 3. Distribusi Peserta per Fungsi (Manual Plotting + Kuota Kantor) + Antrean Tindakan -->
<div class="db-bento-main">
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
        <button type="button" class="db-btn db-btn--sm" style="height:26px;padding:0 10px;font-size:11.5px;" onclick="openModal('modalOfficeQuota')">Atur Kuota</button>
      </div>
    </div>

    <div>
      @foreach ($mentors as $m)
        @php
          $barPct = $m->active_interns_count > 0 ? round(($m->active_interns_count / $maxMentorActive) * 100) : 0;
        @endphp
        <div class="db-occ-row">
          <div class="db-occ-row__who">
            <span class="db-occ-row__div">{{ $m->bps_division }}</span>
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

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
        <div class="db-card__sub">Antrean operasional kantor</div>
      </div>
      <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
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
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka &rarr;</button>
          @endif
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
</div>

<!-- 4. Analitik Ringkas & Aktivitas (2 Kartu Seimbang dengan Switcher) -->
<div class="db-grid-2">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Sebaran &amp; Jalur Magang</h2>
        <div class="db-card__sub">{{ $summaryInterns->count() }} peserta tercatat</div>
      </div>
      <div class="db-card-tabs" role="tablist" aria-label="Pilih sebaran">
        <button type="button" role="tab" aria-selected="true" class="is-active" data-admin-dist="institusi">Institusi</button>
        <button type="button" role="tab" aria-selected="false" data-admin-dist="prodi">Program Studi</button>
      </div>
    </div>

    <div class="db-card__body" style="display:grid;gap:16px;">
      <div style="display:grid;gap:7px;padding-bottom:14px;border-bottom:1px solid var(--u-line-soft);">
        <div style="display:flex;height:8px;border-radius:999px;overflow:hidden;background:var(--u-fill-2);" role="img" aria-label="Magang Mandiri {{ $kampusPct }}%, Program Pemagangan Nasional {{ $kemnakerPct }}%">
          <div style="width:{{ $kampusPct }}%;background:var(--bps-green);"></div>
          <div style="width:{{ $kemnakerPct }}%;background:var(--bps-orange);"></div>
        </div>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;font-size:12px;color:var(--u-muted);">
          <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-green);display:inline-block;"></i>Magang Mandiri: <strong style="font-family:var(--font-mono);color:var(--p-heading);">{{ $kampusCount }} ({{ $kampusPct }}%)</strong></span>
          <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-orange);display:inline-block;"></i>Program Pemagangan Nasional: <strong style="font-family:var(--font-mono);color:var(--p-heading);">{{ $kemnakerCount }} ({{ $kemnakerPct }}%)</strong></span>
        </div>
      </div>

      @foreach (['institusi' => ['Asal Institusi', ''], 'prodi' => ['Program Studi', 'db-bar--sky']] as $distKey => [$distTitle, $barTone])
        @php $distCounts = $distributions[$distTitle][1]; @endphp
        <div data-admin-dist-panel="{{ $distKey }}" style="display:{{ $distKey === 'institusi' ? 'grid' : 'none' }};gap:11px;">
          @forelse ($distCounts->take(6) as $distName => $distCount)
            <div style="min-width:0;">
              <div style="display:flex;align-items:baseline;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:10px;min-width:0;">
                <span style="min-width:0;flex:1;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $distName }}">{{ $distName }}</span>
                <span style="font-family:var(--font-mono);color:var(--u-muted);flex-shrink:0;">{{ $distCount }} · {{ round($distCount / max(1, $summaryInterns->count()) * 100) }}%</span>
              </div>
              <div class="db-bar {{ $barTone }}"><span style="width:{{ round($distCount / max(1, $distCounts->max()) * 100) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:13px;color:var(--u-muted);">Belum ada peserta.</div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Aktivitas &amp; Evaluasi</h2>
        <div class="db-card__sub">Jejak terbaru &amp; skor rubrik terbuka</div>
      </div>
      <div class="db-card-tabs" role="tablist" aria-label="Pilih aktivitas atau evaluasi">
        <button type="button" role="tab" aria-selected="true" class="is-active" data-admin-feed="aktivitas">Aktivitas</button>
        <button type="button" role="tab" aria-selected="false" data-admin-feed="evaluasi">Skor Evaluasi</button>
      </div>
    </div>

    <div data-admin-feed-panel="aktivitas">
      @forelse ($feed->take(7) as [$feedAt, $feedText])
        <div class="db-feed__row">
          <span>{{ $feedText }}</span>
          <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" class="db-feed__time">{{ $feedAt->diffForHumans() }}</time>
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
      @endforelse
    </div>

    <div data-admin-feed-panel="evaluasi" class="db-card__body" style="display:none;gap:14px;">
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

<script>
  (function () {
    function bindCardTabs(btnAttr, panelAttr, displayVal) {
      document.querySelectorAll('[' + btnAttr + ']').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const key = btn.getAttribute(btnAttr);
          document.querySelectorAll('[' + btnAttr + ']').forEach(function (b) {
            const active = b.getAttribute(btnAttr) === key;
            b.classList.toggle('is-active', active);
            b.setAttribute('aria-selected', active ? 'true' : 'false');
          });
          document.querySelectorAll('[' + panelAttr + ']').forEach(function (p) {
            p.style.display = p.getAttribute(panelAttr) === key ? displayVal : 'none';
          });
        });
      });
    }
    bindCardTabs('data-admin-dist', 'data-admin-dist-panel', 'grid');
    bindCardTabs('data-admin-feed', 'data-admin-feed-panel', 'grid');
  })();
</script>
