@php
  $today = today();
  $me = $user->internProfile;
  $staff = ! $user->isIntern();
  $days = fn ($a, $b) => (int) $a->diffInDays($b, false);

  // Kelompok peserta dalam cakupan akun ini
  $current = $summaryInterns->where('is_current', true);
  $activeNow = $current->filter(fn ($i) => $i->stage === 'running');
  $upcomingCount = $current->count() - $activeNow->count();
  $inactiveCount = $summaryInterns->count() - $current->count();

  $quotaMax = $user->isMentor() ? (int) $user->mentorProfile?->max_quota : $totalMaxQuota;
  $quotaLeft = max(0, $quotaMax - $current->count());

  // Skor per arah penilaian, hanya dari evaluasi yang sudah terbuka untuk akun ini
  $scores = collect([
      'MENTOR_TO_INTERN' => 'Skor peserta (dinilai pembimbing)',
      'INTERN_TO_MENTOR' => 'Skor pembimbing (dinilai peserta)',
  ])->map(function ($label, $dir) use ($unlockedReviews) {
      $rs = $unlockedReviews->where('direction', $dir);
      return [
          'label' => $label,
          'avg' => $rs->avg('score_overall'),
          'n' => $rs->count(),
          'aspects' => $rs->pluck('rubric_scores')->filter()->flatMap(fn ($r) => array_keys($r))->unique()
              ->mapWithKeys(fn ($k) => [$k => $rs->avg('rubric_scores.' . $k)]),
      ];
  });
  $fmtScore = fn ($v) => $v === null ? '–' : number_format($v, 1);

  // Kalender: data per peserta dalam cakupan akun ini; pengelompokan dan linimasa digambar di browser
  // shortcut: batch diturunkan dari tanggal mulai/selesai yang sama, tambah kolom batch jika satu batch punya tanggal berbeda-beda
  $calInterns = $summaryInterns->where('status', '!=', 'CANCELLED')->filter(fn ($i) => $i->start_date && $i->end_date)
      ->sortBy(fn ($i) => $i->start_date->toDateString() . $i->end_date->toDateString())->values();
  $periodKey = fn ($i) => $i->start_date->toDateString() . '|' . $i->end_date->toDateString();
  $batchSeq = [];
  $batchLabels = $calInterns->where('admission_track', 'MAGANGHUB_KEMNAKER')->groupBy($periodKey)->map(function ($group) use (&$batchSeq) {
      $year = $group->first()->start_date->year;
      return 'Batch ' . ($batchSeq[$year] = ($batchSeq[$year] ?? 0) + 1) . ' · ' . $year;
  });
  $calendar = [
      'today' => $today->toDateString(),
      'interns' => $calInterns->map(fn ($i) => [
          'name' => $i->user->name,
          'track' => $i->admission_track,
          'track_label' => $i->track_label,
          'batch' => $i->admission_track === 'MAGANGHUB_KEMNAKER' ? $batchLabels[$periodKey($i)] : null,
          'start' => $i->start_date->toDateString(),
          'end' => $i->end_date->toDateString(),
          'state' => ! $i->is_current ? 'done' : (($i->start_date->gt($today) || $i->status === 'PENDING') ? 'upcoming' : 'running'),
          'mentor' => $i->mentor?->user?->name,
          'division' => $i->mentor?->bps_division,
          'institution' => $i->institution?->canonical_name ?? '-',
          'major' => $i->major?->canonical_name ?? '-',
          'detail' => $staff ? $i->detailPayload('overview', $user->isSuperAdmin() || $i->mentor_id === $user->mentorProfile?->id) : null,
      ])->all(),
  ];

  // $todos dihitung di dashboard/index.blade.php (juga dipakai badge sidebar)

  // Alur magang peserta: tiap langkah selesai / sedang / belum
  if ($me) {
      $started = in_array($me->stage, ['running', 'alumni'], true);
      $state = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'current' : 'todo');
      $steps = array_values(array_filter([
          ['Akun dibuat', 'Oleh Kepala BPS / Bagian Umum', 'done'],
          ['Lengkapi data & dokumen', 'Kampus, periode, CV, surat pengajuan', $state((bool) $me->submitted_at, true)],
          ['Verifikasi & penempatan', 'Periode dan pembimbing ditetapkan', $state($me->status !== 'PENDING', (bool) $me->submitted_at)],
          ['Magang berjalan', $me->start_date ? $me->start_date->format('d M') . ' – ' . $me->end_date->format('d M Y') : 'Menunggu verifikasi', $state($me->stage === 'alumni', $me->stage === 'running')],
          $me->has_project ? ['Proyek akhir', $me->project_approved_at ? 'Disetujui pembimbing' : ($me->project_title ? 'Menunggu persetujuan' : 'Isi di menu Proyek Akhir'), $state((bool) $me->project_approved_at, $started)] : null,
          ['Evaluasi dua arah', $me->reviews->count() . ' dari 2 terkirim', $state($me->reviews->count() >= 2, $started)],
          ['Selesai · Alumni', 'Data tersimpan sebagai arsip', $state($me->stage === 'alumni', false)],
      ]));
  }

  // Alur peserta untuk staf: jumlah per tahap, klik untuk membuka daftarnya
  $feed = collect()
      ->merge($summaryInterns->filter(fn ($i) => $i->submitted_at)->map(fn ($i) => [$i->submitted_at, $i->user->name . ' melengkapi data pendaftaran']))
      ->merge($summaryInterns->filter(fn ($i) => $i->project_approved_at)->map(fn ($i) => [$i->project_approved_at, 'Proyek akhir ' . $i->user->name . ' disetujui']))
      ->merge($visibleReviews->map(fn ($r) => [$r->created_at, $r->direction === 'MENTOR_TO_INTERN'
          ? ($r->mentor?->user?->name ?? 'Pembimbing') . ' mengevaluasi ' . $r->intern?->user?->name
          : $r->intern?->user?->name . ' mengevaluasi pembimbingnya']))
      ->merge($letters->map(fn ($l) => [$l->uploaded_at ?? $l->created_at, (\App\Models\InternshipLetter::TYPES[$l->type] ?? 'Surat') . ' ' . $l->letter_number . ' diarsipkan']))
      ->filter(fn ($e) => $e[0])->sortByDesc(fn ($e) => $e[0]->timestamp)->take(8)->values();

  $pipeline = collect(\App\Models\InternProfile::STAGES)->except('cancelled')
      ->map(fn ($label, $key) => ['label' => $label, 'count' => $summaryInterns->where('stage', $key)->count()]);

  // Donut jalur masuk (r = 46, keliling = 289.03)
  $trackTotal = max(1, $summaryInterns->count());
  $kampusCount = $summaryInterns->where('admission_track', 'KAMPUS_MANDIRI')->count();
  $kemnakerCount = $summaryInterns->count() - $kampusCount;
  $kampusPct = round(($kampusCount / $trackTotal) * 100);
  $kemnakerPct = $summaryInterns->count() ? 100 - $kampusPct : 0;
  $circ = 289.03;
  $kampusDash = round(($kampusPct / 100) * $circ, 2);

  $distributions = [
      'Sebaran Asal Institusi' => ['institusi', $summaryInterns->countBy(fn ($i) => $i->institution?->canonical_name ?? '-')->sortDesc()],
      'Sebaran Program Studi' => ['program studi', $summaryInterns->countBy(fn ($i) => $i->major?->canonical_name ?? '-')->sortDesc()],
  ];

  // Sapaan berdasarkan waktu WITA (Asia/Makassar)
  $nowWita = now();
  $hour = $nowWita->hour;
  [$greetText, $greetPeriod] = match (true) {
      $hour >= 4 && $hour < 11 => ['Selamat pagi', 'morning'],
      $hour >= 11 && $hour < 15 => ['Selamat siang', 'day'],
      $hour >= 15 && $hour < 18 => ['Selamat sore', 'afternoon'],
      default => ['Selamat malam', 'night'],
  };
  $todayLabel = $nowWita->locale('id')->translatedFormat('l, d F Y');
@endphp

<style>
  /* Alur peserta (staf) dan langkah magang (peserta): menjawab "sekarang tahap apa, siapa yang bergerak" */
  .pipe { display:grid; grid-template-columns:repeat(auto-fit, minmax(130px, 1fr)); overflow:hidden; }
  .pipe__step { position:relative; display:grid; gap:2px; padding:14px 18px; color:var(--u-muted); font-size:12px; text-decoration:none; border-right:1px solid var(--u-line); transition:background 120ms var(--ease); }
  .pipe__step:last-child { border-right:0; }
  .pipe__step:hover { background:var(--u-fill); }
  .pipe__step b { font:600 22px/1.1 var(--font-text); color:var(--u-ink); font-variant-numeric:tabular-nums; }
  .pipe__step[data-hot] { background:color-mix(in oklab, #d97706 9%, var(--p-surface)); }
  .pipe__step[data-hot] b { color:#b45309; }
  .pipe__step[data-stage="running"] b { color:var(--p-accent); }
  .pipe__step:focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }

  .flow { display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:0; margin:0; padding:0; list-style:none; border:1px solid var(--u-line); border-radius:12px; background:var(--p-surface); overflow:hidden; }
  .flow__step { position:relative; display:flex; gap:10px; align-items:flex-start; padding:14px 16px; border-right:1px solid var(--u-line-soft); font-size:12.5px; color:var(--u-muted); }
  .flow__step:last-child { border-right:0; }
  .flow__step > span:last-child { display:grid; gap:2px; min-width:0; }
  .flow__step b { color:var(--u-ink); font-weight:500; }
  .flow__step small { font-size:11.5px; }
  .flow__dot { flex:none; display:grid; place-items:center; width:24px; height:24px; border-radius:50%; background:var(--u-fill-2); color:var(--u-muted); font:600 11px/1 var(--font-text); }
  .flow__step[data-state="done"] .flow__dot { background:var(--p-accent); color:var(--p-accent-ink); }
  .flow__step[data-state="current"] { background:color-mix(in oklab, var(--p-accent) 7%, var(--p-surface)); }
  .flow__step[data-state="current"] .flow__dot { box-shadow:inset 0 0 0 2px var(--p-accent); background:var(--p-surface); color:var(--p-accent); }
  .flow__step[data-state="current"]::after { content:""; position:absolute; left:0; right:0; bottom:0; height:3px; background:var(--p-accent); }
  .flow__step[data-state="todo"] { opacity:.7; }

  /* Welcome banner berbasis waktu (WITA): satu sistem dengan permukaan & palet BPS, tanpa gradien mencolok */
  .db-welcome {
    --w-tint: var(--p-accent);
    position: relative;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 16px 24px;
    padding: 20px 22px;
    border-radius: 12px;
    border: 1px solid var(--u-line);
    border-left: 3px solid var(--w-tint);
    background:
      radial-gradient(420px 180px at 100% 0%, color-mix(in oklab, var(--w-tint) 9%, transparent), transparent 72%),
      var(--p-surface);
    box-shadow: var(--db-card-shadow);
  }
  .db-welcome[data-period="morning"] { --w-tint: #d97706; }
  .db-welcome[data-period="day"] { --w-tint: var(--p-accent); }
  .db-welcome[data-period="afternoon"] { --w-tint: #ea580c; }
  .db-welcome[data-period="night"] { --w-tint: #475569; }
  :root[data-theme="dark"] .db-welcome[data-period="night"] { --w-tint: #93c5fd; }

  .db-welcome__lead { display: grid; gap: 6px; min-width: 0; }
  .db-welcome__kicker {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font: 500 12px/1 var(--font-mono);
    color: var(--u-muted);
    letter-spacing: -0.01em;
  }
  .db-welcome__kicker svg { width: 15px; height: 15px; color: var(--w-tint); flex-shrink: 0; }
  .db-welcome h1 {
    margin: 0;
    font: 600 22px/1.22 var(--font-display);
    letter-spacing: -0.025em;
    color: var(--u-ink);
  }
  .db-welcome p {
    margin: 0;
    font-size: 13.5px;
    line-height: 1.5;
    color: var(--u-muted);
    max-width: 64ch;
  }
  .db-welcome__meta {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
    gap: 6px;
    flex-shrink: 0;
  }
  .db-welcome__clock {
    font: 600 13px/1 var(--font-mono);
    font-variant-numeric: tabular-nums;
    color: var(--u-ink);
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid var(--u-line);
    background: color-mix(in oklab, var(--p-surface) 82%, var(--u-fill));
  }
  @media (max-width: 640px) {
    .db-welcome { padding: 16px; }
    .db-welcome h1 { font-size: 19px; }
    .db-welcome__meta { align-items: flex-start; flex-direction: row; flex-wrap: wrap; }
  }
</style>

<div style="display:grid;gap:20px;">
  <!-- Welcome Banner berbasis waktu WITA -->
  <header class="db-welcome" data-period="{{ $greetPeriod }}">
    <div class="db-welcome__lead">
      <div class="db-welcome__kicker">
        @if ($greetPeriod === 'morning')
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 2v8"/><path d="m4.93 10.93 1.41 1.41"/><path d="M2 18h2"/><path d="M20 18h2"/><path d="m19.07 10.93-1.41 1.41"/><path d="M22 22H2"/><path d="m8 6 4-4 4 4"/><path d="M16 18a4 4 0 0 0-8 0"/></svg>
        @elseif ($greetPeriod === 'day')
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
        @elseif ($greetPeriod === 'afternoon')
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 10V2"/><path d="m4.93 10.93 1.41 1.41"/><path d="M2 18h2"/><path d="M20 18h2"/><path d="m19.07 10.93-1.41 1.41"/><path d="M22 22H2"/><path d="m16 6-4 4-4-4"/><path d="M16 18a4 4 0 0 0-8 0"/></svg>
        @else
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
        @endif
        <span>{{ $todayLabel }}</span>
      </div>
      <h1>{{ $greetText }}, {{ $user->name }}</h1>
      <p>
        @if ($user->isSuperAdmin())
          Ringkasan operasional BPS Kabupaten Banjar: {{ $activeNow->count() }} peserta sedang magang, {{ $summaryInterns->where('stage', 'verifying')->count() }} menunggu verifikasi, dan sisa {{ $quotaLeft }} kursi kantor.
        @elseif ($user->isMentor())
          Fungsi {{ $user->mentorProfile?->bps_division ?? 'BPS' }} · {{ $activeNow->count() }} peserta bimbingan aktif saat ini. Pembimbing dan peserta lain tersedia di Kelompok Bimbingan.
        @elseif ($me?->is_locked)
          Masa magang Anda telah selesai. Seluruh dokumen, proyek, dan hasil evaluasi tersimpan dalam mode baca (arsip).
        @else
          Jadwal, progres harian, dokumen arsip, dan evaluasi magang Anda bersama pembimbing di BPS Kabupaten Banjar.
        @endif
      </p>
    </div>
    <div class="db-welcome__meta">
      <span class="db-welcome__clock" id="welcomeClock">{{ $nowWita->format('H:i') }} WITA</span>
      <span class="ui-chip">{{ $roleLabel }}</span>
    </div>
  </header>
  <script>
    (function () {
      const el = document.getElementById('welcomeClock');
      if (!el) return;
      const tick = () => {
        const t = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Makassar', hour: '2-digit', minute: '2-digit', hour12: false }).format(new Date());
        el.textContent = t.replace('.', ':') + ' WITA';
      };
      tick();
      setInterval(tick, 30000);
    })();
  </script>

  <!-- Kartu angka utama -->
  @if ($user->isMentor() && $user->needsOnboarding())
    @include('dashboard.partials.mentor-onboarding-form')
  @endif
  @if ($staff)
    @php $quotaPct = $quotaMax > 0 ? min(100, round(($current->count() / $quotaMax) * 100)) : 0; @endphp
    <div class="db-metrics">
      <div class="db-metric">
        <div class="db-metric__label">
          <span>{{ $user->isMentor() ? 'Bimbingan Aktif' : 'Peserta Aktif' }}</span>
          <span class="db-metric__icon" aria-hidden="true">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
        </div>
        <div class="db-metric__val">{{ $activeNow->count() }}</div>
        <div class="db-metric__meta">{{ $upcomingCount }} akan datang / menunggu</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label">
          <span>Total Pernah Magang</span>
          <span class="db-metric__icon" aria-hidden="true">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
          </span>
        </div>
        <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
        <div class="db-metric__meta">{{ $inactiveCount }} alumni & tidak aktif</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label">
          <span>{{ $user->isMentor() ? 'Sisa Kuota Saya' : 'Sisa Kuota Kantor' }}</span>
          <span class="ui-chip {{ $quotaLeft > 0 ? 'ui-chip--ok' : 'ui-chip--warn' }}"><span class="ui-dot"></span>{{ $quotaLeft > 0 ? 'Tersedia' : 'Penuh' }}</span>
        </div>
        <div class="db-metric__val">{{ $quotaLeft }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ {{ $quotaMax }} kursi</span></div>
        <div class="db-bar" aria-hidden="true"><span style="width:{{ $quotaPct }}%;@if($quotaLeft === 0)background:var(--db-warn);@endif"></span></div>
        <div class="db-metric__meta">{{ $current->count() }} kursi terisi ({{ $quotaPct }}%)</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label">
          <span>Skor Evaluasi Peserta</span>
          <span class="db-metric__icon db-metric__icon--ok" aria-hidden="true">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
          </span>
        </div>
        <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ 10</span></div>
        <div class="db-metric__meta">Skor pembimbing {{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} · {{ $unlockedReviews->count() }} evaluasi</div>
      </div>
    </div>

    <nav class="db-card pipe" aria-label="Alur peserta magang">
      @foreach ($pipeline as $stageKey => $stage)
        <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_stage' => $stageKey]) }}" class="pipe__step" data-stage="{{ $stageKey }}" @if ($stage['count'] && in_array($stageKey, ['verifying', 'invited'], true)) data-hot @endif>
          <b>{{ $stage['count'] }}</b>
          <span>{{ $stage['label'] }}</span>
        </a>
      @endforeach
    </nav>
  @elseif ($me)
    <ol class="flow" aria-label="Alur magang Anda">
      @foreach ($steps as $n => [$stepTitle, $stepNote, $stepState])
        <li class="flow__step" data-state="{{ $stepState }}" @if ($stepState === 'current') aria-current="step" @endif>
          <span class="flow__dot" aria-hidden="true">{{ $stepState === 'done' ? '✓' : $n + 1 }}</span>
          <span><b>{{ $stepTitle }}</b><small>{{ $stepNote }}</small></span>
        </li>
      @endforeach
    </ol>

    @if ($me->status === 'PENDING')
      @include('dashboard.partials.onboarding-form')
    @else
    @php
      $totalDays = max(1, $days($me->start_date, $me->end_date) + 1);
      $dayNo = max(0, min($totalDays, $days($me->start_date, $today) + 1));
      $daysLeft = max(0, min($totalDays, $days($today, $me->end_date)));
    @endphp
    <div class="db-metrics">
      <div class="db-metric">
        <div class="db-metric__label"><span>Progres Magang</span></div>
        <div class="db-metric__val">Hari {{ $dayNo }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ {{ $totalDays }}</span></div>
        <div class="db-bar" role="progressbar" aria-label="Progres magang" aria-valuemin="0" aria-valuemax="{{ $totalDays }}" aria-valuenow="{{ $dayNo }}"><span style="width:{{ round($dayNo / $totalDays * 100) }}%;"></span></div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label"><span>Sisa Hari</span></div>
        <div class="db-metric__val">{{ $daysLeft }}</div>
        <div class="db-metric__meta">Selesai {{ $me->end_date->format('d M Y') }}</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label">
          <span>Pembimbing</span>
          @if ($me->mentor)
            <button type="button" onclick="openMentorDetailModal({{ Js::from($me->mentor->detailPayload()) }})" class="db-btn db-btn--sm" style="height:24px;padding:0 8px;font-size:11.5px;">Profil</button>
          @endif
        </div>
        <div style="display:flex;align-items:center;gap:10px;margin-top:4px;min-width:0;">
          @if ($me->mentor?->user?->photo_url)
            <img src="{{ $me->mentor->user->photo_url }}" alt="{{ $me->mentor->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
          @elseif ($me->mentor)
            <span class="ui-avatar" style="width:44px;height:44px;font-size:13px;border-radius:10px;flex-shrink:0;">{{ collect(explode(' ', $me->mentor->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
          @endif
          <div style="min-width:0;">
            <div class="db-metric__val" style="font-size:15px;letter-spacing:-0.01em;line-height:1.25;">{{ $me->mentor?->user?->name ?? 'Belum ditetapkan' }}</div>
            <div class="db-metric__meta" style="margin-top:2px;">
              Fungsi {{ $me->mentor?->bps_division ?? '-' }}@if ($me->mentor?->position) · {{ $me->mentor->position }}@endif
            </div>
          </div>
        </div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label"><span>Skor Saya</span></div>
        <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ 10</span></div>
        <div class="db-metric__meta">{{ $scores['MENTOR_TO_INTERN']['n'] ? 'Dari pembimbing Anda' : 'Terbuka setelah Anda dan pembimbing sama-sama mengisi evaluasi' }}</div>
      </div>
    </div>

    <div class="db-card">
      <div class="db-card__head">
        <div style="display:flex;align-items:center;gap:12px;">
          @if ($me->photo_url)
            <img src="{{ $me->photo_url }}" alt="{{ $user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:56px;height:56px;border-radius:12px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
          @else
            <span class="ui-avatar" style="width:56px;height:56px;font-size:17px;border-radius:12px;flex-shrink:0;">{{ collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
          @endif
          <div>
            <h2 class="db-card__title">Penempatan & Dokumen Saya</h2>
            <div class="db-card__sub">{{ $me->institution?->canonical_name }} · {{ $me->major?->canonical_name }} {{ $me->semester ? '· Semester ' . $me->semester : '' }} · {{ $me->track_label }}</div>
          </div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
          @foreach ($me->letters as $l)
            <button
              type="button"
              onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) }}', '{{ \App\Models\InternshipLetter::TYPES[$l->type] }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) }}')"
              class="db-btn db-btn--sm"
            >{{ \App\Models\InternshipLetter::TYPES[$l->type] }}</button>
          @endforeach
          @if ($me->mentor)
            <button type="button" onclick="openMentorDetailModal({{ Js::from($me->mentor->detailPayload()) }})" class="db-btn db-btn--sm">Kontak Pembimbing</button>
          @endif
          <button type="button" onclick="openInternDetailModal({{ Js::from($me->detailPayload('overview', ! $me->is_locked)) }})" class="db-btn db-btn--sm">Biodata Saya</button>
          <span class="ui-chip {{ $me->stage === 'running' ? 'ui-chip--ok' : ($me->stage === 'alumni' ? 'ui-chip--accent' : 'ui-chip--warn') }}">
            <span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$me->stage] }}
          </span>
        </div>
      </div>
    </div>
    @endif
  @else
    <div class="db-card"><div class="db-card__body" style="color:var(--u-muted);">Data penempatan magang Anda belum dibuat oleh admin.</div></div>
  @endif

  <!-- Perlu tindakan -->
  <div class="db-card" @if ($todos->isNotEmpty()) style="border-color:color-mix(in oklab, var(--db-warn) 32%, var(--u-line));" @endif>
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
          <div class="db-card__sub">Prioritas operasional yang menunggu tindakan Anda</div>
        </div>
        <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}"><span class="ui-dot"></span>{{ $todos->isEmpty() ? 'Semua beres' : $todos->count() . ' hal' }}</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:8px;">
        @forelse ($todos as $todo)
          <div class="db-todo-row">
            <span class="db-todo-row__text">
              <span class="db-todo-row__dot" aria-hidden="true"></span>
              <span>{{ $todo['text'] }}</span>
            </span>
            @if ($todo['tab'])
              <button type="button" class="db-btn db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka &rarr;</button>
            @endif
          </div>
        @empty
          <div style="font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
        @endforelse
      </div>
    </div>

  <div class="db-section-kicker">Linimasa & Jadwal</div>

  <!-- Kalender jadwal magang: linimasa satu baris per peserta, bisa diseret, kelompok bisa dilipat -->
  <style>
    .cal-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px 16px; padding:10px 18px; border-bottom:1px solid var(--u-line); }
    .cal-toolbar > div { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
    .cal-range { margin-left:6px; font-size:14px; font-weight:500; color:var(--u-ink); font-variant-numeric:tabular-nums; }
    .cal-toolbar label { display:inline-flex; align-items:center; gap:6px; font-size:12px; color:var(--u-muted); }
    .cal-seg { display:inline-flex; border:1px solid var(--u-line); border-radius:7px; overflow:hidden; }
    .cal-seg button { height:28px; padding:0 10px; border:0; background:var(--p-surface); color:var(--u-muted); font:500 12px/1 var(--font-text); cursor:pointer; }
    .cal-seg button + button { border-left:1px solid var(--u-line); }
    .cal-seg button[aria-pressed="true"] { background:color-mix(in oklab, var(--p-accent) 10%, var(--p-surface)); color:var(--p-accent); }

    .cal-scroll { --dw:5px; --cal-label:272px; --cal-hover:color-mix(in oklab, var(--u-fill) 60%, var(--p-surface)); position:relative; overflow:auto; max-height:540px; cursor:grab; user-select:none; overscroll-behavior-x:contain; font-size:12px; }
    .cal-scroll.is-drag { cursor:grabbing; }
    .cal-scroll:focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
    .cal-canvas { position:relative; width:calc(var(--cal-label) + var(--dw) * var(--days)); }

    .cal-head { position:sticky; top:0; z-index:3; display:flex; height:36px; background:var(--p-surface); border-bottom:1px solid var(--u-line); color:var(--u-muted); }
    .cal-corner, .cal-label { position:sticky; left:0; z-index:2; flex:0 0 var(--cal-label); width:var(--cal-label); box-sizing:border-box; background:var(--p-surface); border-right:1px solid var(--u-line); }
    .cal-corner { z-index:4; display:flex; align-items:center; padding-left:18px; }
    .cal-months { position:relative; flex:1; }
    .cal-month { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); width:calc(var(--dw) * var(--n)); box-sizing:border-box; display:flex; align-items:center; padding-left:8px; border-left:1px solid var(--u-line); white-space:nowrap; overflow:hidden; }
    .cal-month b { font-weight:600; color:var(--u-ink); }
    .cal-now { position:absolute; bottom:-1px; left:calc(var(--dw) * var(--o)); width:9px; height:9px; margin-left:-3.5px; border-radius:50%; background:var(--db-danger); }

    .cal-grid { position:absolute; top:0; bottom:0; left:var(--cal-label); right:0; pointer-events:none; }
    .cal-grid i { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); border-left:1px solid var(--u-line-soft); }
    .cal-grid .is-now { border-left:2px solid var(--db-danger); }

    .cal-row { position:relative; display:flex; height:46px; border-bottom:1px solid var(--u-line-soft); }
    .cal-row:hover { background:color-mix(in oklab, var(--u-fill) 60%, transparent); }
    .cal-row:hover .cal-label { background:var(--cal-hover); }
    .cal-row--group { height:34px; background:var(--u-fill); }
    .cal-row--group:hover { background:var(--u-fill); }
    .cal-group { position:sticky; left:0; z-index:2; display:flex; align-items:center; gap:8px; padding:0 14px; border:0; background:transparent; color:var(--u-muted); font:inherit; white-space:nowrap; cursor:pointer; }
    .cal-group b { font-weight:600; color:var(--u-ink); }
    .cal-caret { flex:none; width:12px; height:12px; transition:transform 140ms var(--ease); }
    [aria-expanded="true"] > .cal-caret { transform:rotate(90deg); }

    .cal-name { width:100%; height:100%; display:flex; align-items:center; gap:10px; padding:0 10px 0 18px; border:0; background:transparent; color:var(--u-muted); font:inherit; text-align:left; cursor:pointer; }
    .cal-name > span { display:grid; min-width:0; line-height:1.35; }
    .cal-name b { font-size:12.5px; font-weight:500; color:var(--u-ink); }
    .cal-name small { font-size:11px; font-variant-numeric:tabular-nums; }
    .cal-name :is(b, small) { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .cal-dot { flex:none; width:8px; height:8px; border-radius:50%; box-sizing:border-box; }
    .cal-track { position:relative; flex:1; }

    .cal-bar, .cal-dot { background:color-mix(in oklab, var(--u-muted) 32%, var(--u-fill)); }
    :is(.cal-bar, .cal-dot)[data-state="running"] { background:var(--p-accent); }
    :is(.cal-bar, .cal-dot)[data-state="upcoming"] { background:color-mix(in oklab, var(--p-accent) 12%, var(--p-surface)); box-shadow:inset 0 0 0 1.5px var(--p-accent); }
    .cal-bar { container-type:inline-size; position:absolute; top:12px; bottom:12px; left:calc(var(--dw) * var(--o)); width:calc(var(--dw) * var(--n)); min-width:6px; display:flex; align-items:center; padding:0; border:0; border-radius:6px; overflow:clip; color:var(--u-ink); cursor:pointer; font:500 11px/1 var(--font-text); white-space:nowrap; transition:filter 120ms var(--ease); }
    .cal-bar[data-state="running"] { color:var(--p-accent-ink); }
    .cal-bar:hover { filter:brightness(1.1); }
    .cal-bar > span { position:sticky; left:calc(var(--cal-label) + 6px); padding:0 9px; }
    @container (max-width: 76px) { .cal-bar > span { display:none; } }

    /* Penunjuk arah saat batang peserta berada di luar layar */
    .cal-edge { position:sticky; right:0; flex:none; width:0; }
    .cal-jump { position:absolute; top:11px; z-index:1; display:none; place-items:center; width:24px; height:24px; padding:0; border:1px solid var(--u-line); border-radius:50%; background:var(--p-surface); color:var(--u-muted); font:500 14px/1 var(--font-text); cursor:pointer; box-shadow:0 1px 3px rgb(15 23 42 / .08); }
    .cal-jump:hover { color:var(--p-accent); border-color:var(--p-accent); }
    .cal-label .cal-jump { left:calc(100% + 8px); }
    .cal-edge .cal-jump { right:8px; }
    .cal-row[data-off="l"] .cal-label .cal-jump, .cal-row[data-off="r"] .cal-edge .cal-jump { display:grid; }
    :is(.cal-name, .cal-group, .cal-jump, .cal-bar):focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
    .cal-empty { padding:18px; color:var(--u-muted); font-size:13px; }

    .cal-legend { display:flex; flex-wrap:wrap; align-items:center; gap:8px 16px; padding:11px 18px; border-top:1px solid var(--u-line); font-size:12px; color:var(--u-muted); }
    .cal-legend span { display:inline-flex; align-items:center; gap:6px; }
    .cal-legend .cal-bar { position:static; width:18px; height:10px; min-width:0; border-radius:3px; cursor:default; }

    .cal-pop { position:fixed; inset:auto; margin:0; width:300px; max-width:calc(100vw - 24px); box-sizing:border-box; padding:14px; border:1px solid var(--u-line); border-radius:12px; background:var(--p-surface); color:var(--u-ink); box-shadow:0 12px 32px -8px rgb(15 23 42 / .22); font:400 12.5px/1.45 var(--font-text); }
    .cal-pop:popover-open { display:grid; gap:8px; }
    .cal-pop__head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
    .cal-pop__head strong { font-size:13.5px; font-weight:600; }
    .cal-pop__muted { color:var(--u-muted); }
    .cal-pop dl { display:grid; grid-template-columns:auto 1fr; gap:4px 12px; margin:0; padding-top:8px; border-top:1px solid var(--u-line); }
    .cal-pop dt { color:var(--u-muted); }
    .cal-pop dd { margin:0; }

    @media (max-width: 640px) { .cal-scroll { --cal-label:168px; } .cal-name { padding-left:12px; } .cal-corner { padding-left:12px; } }
  </style>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Kalender Jadwal Magang</h2>
        <div class="db-card__sub">Satu baris untuk satu peserta. Seret linimasa untuk menggeser waktu, klik nama untuk rinciannya.</div>
      </div>
    </div>

    <div class="cal-toolbar">
      <div>
        <button type="button" class="db-btn db-btn--sm" data-cal-nav="0">Hari ini</button>
        <button type="button" class="db-btn db-btn--sm" data-cal-nav="-1" aria-label="Waktu sebelumnya">‹</button>
        <button type="button" class="db-btn db-btn--sm" data-cal-nav="1" aria-label="Waktu berikutnya">›</button>
        <span class="cal-range" id="calRange"></span>
      </div>
      <div>
        @if ($staff)
          <label>Kelompokkan
            <select id="calGroup" class="db-select" style="width:auto;height:28px;font-size:12px;">
              <option value="program">Program & batch</option>
              <option value="mentor">Pembimbing</option>
              <option value="institution">Institusi</option>
            </select>
          </label>
        @endif
        <label>Tampilkan
          <span class="cal-seg" role="group" aria-label="Rentang waktu yang ditampilkan">
            <button type="button" data-range="3">3 bulan</button>
            <button type="button" data-range="6">6 bulan</button>
            <button type="button" data-range="12">1 tahun</button>
          </span>
        </label>
      </div>
    </div>

    <div class="cal-scroll" id="calScroll" tabindex="0" role="group" aria-label="Linimasa jadwal magang. Seret atau gulir untuk berpindah waktu."></div>

    <div class="cal-legend">
      <span><i class="cal-bar" data-state="running"></i>Berjalan</span>
      <span><i class="cal-bar" data-state="upcoming"></i>Akan datang</span>
      <span><i class="cal-bar"></i>Selesai</span>
      <span><i style="width:2px;height:12px;background:var(--db-danger);"></i>Hari ini</span>
    </div>

    <div id="calPop" class="cal-pop" popover></div>
  </div>

  <script>
  (() => {
    const data = {{ Js::from($calendar, JSON_UNESCAPED_UNICODE) }};
    const sc = document.getElementById('calScroll'), pop = document.getElementById('calPop');
    const sel = document.getElementById('calGroup'), rangeEl = document.getElementById('calRange');
    const DAY = 864e5, RANGE = { 3: 92, 6: 183, 12: 365 };
    const STATE = { running: ['Berjalan', 'ui-chip--ok'], upcoming: ['Akan datang', 'ui-chip--accent'], done: ['Selesai', ''] };

    // Tanggal dihitung sebagai nomor hari UTC agar tidak bergeser oleh zona waktu
    const day = s => Date.parse(s) / DAY;
    const fmt = (n, o) => new Date(n * DAY).toLocaleDateString('id-ID', { timeZone: 'UTC', ...o });
    const dmy = n => fmt(n, { day: 'numeric', month: 'short', year: 'numeric' });
    const dm = n => fmt(n, { day: 'numeric', month: 'short' });
    const my = n => fmt(n, { month: 'short', year: 'numeric' });
    const monthStart = (n, add = 0) => { const d = new Date(n * DAY); return Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + add, 1) / DAY; };
    const span = (a, b) => b - a + 1 >= 28 ? Math.round((b - a + 1) / 30) + ' bulan' : (b - a + 1) + ' hari';
    const h = (tag, props, ...kids) => { const el = Object.assign(document.createElement(tag), props); el.append(...kids.filter(Boolean)); return el; };
    const at = (el, o, n) => { el.style.setProperty('--o', o); if (n) el.style.setProperty('--n', n); return el; };

    const T = day(data.today);
    const items = data.interns.map(i => ({ ...i, s: day(i.start), e: day(i.end) }));
    const min = monthStart(Math.min(T, ...items.map(i => i.s)), -6);
    const max = monthStart(Math.max(T, ...items.map(i => i.e)), 13);
    const progress = i => i.state === 'running' ? `sisa ${i.e - T} hari` : i.state === 'done' ? 'selesai'
      : (i.s > T ? `mulai ${i.s - T} hari lagi` : 'menunggu diaktifkan');

    const GROUP = {
      program: i => i.batch ? 'Pemagangan Nasional · ' + i.batch : 'Magang Mandiri',
      mentor: i => i.mentor ? `Fungsi ${i.division} · ${i.mentor}` : 'Belum ada pembimbing',
      institution: i => i.institution,
    };

    // Kerangka: header bulan, garis kisi, garis hari ini (di bawah baris, jadi tidak memotong batang)
    const corner = h('div', { className: 'cal-corner' }, 'Peserta');
    const months = h('div', { className: 'cal-months' }), grid = h('div', { className: 'cal-grid' }), rows = h('div');
    for (let m = min; m < max; m = monthStart(m, 1)) {
      const jan = new Date(m * DAY).getUTCMonth() === 0;
      months.append(at(h('div', { className: 'cal-month' }, jan ? h('b', {}, my(m)) : fmt(m, { month: 'short' })), m - min, monthStart(m, 1) - m));
      grid.append(at(h('i'), m - min));
    }
    months.append(at(h('i', { className: 'cal-now', title: 'Hari ini, ' + dmy(T) }), T - min + 0.5));
    grid.append(at(h('i', { className: 'is-now' }), T - min + 0.5));
    const canvas = h('div', { className: 'cal-canvas' }, h('div', { className: 'cal-head' }, corner, months), grid, rows);
    canvas.style.setProperty('--days', max - min);
    sc.append(canvas);

    // Popover rincian peserta
    function showMember(i, ev) {
      const anchor = ev.currentTarget.getBoundingClientRect();
      pop.replaceChildren(...[
        h('div', { className: 'cal-pop__head' }, h('strong', {}, i.name), h('span', { className: 'ui-chip ' + STATE[i.state][1] }, STATE[i.state][0])),
        h('div', {}, `${dmy(i.s)} – ${dmy(i.e)} · ${span(i.s, i.e)}`),
        i.state === 'running' && h('div', { className: 'db-bar' }, h('span', { style: `width:${Math.round((T - i.s + 1) / (i.e - i.s + 1) * 100)}%` })),
        h('div', { className: 'cal-pop__muted' }, i.state === 'running' ? `Hari ke-${T - i.s + 1} dari ${i.e - i.s + 1}, ${progress(i)}` : progress(i).replace(/^./, c => c.toUpperCase())),
        h('dl', {}, ...[
          ['Program', i.track_label + (i.batch ? ' · ' + i.batch : '')],
          ['Pembimbing', i.mentor ? `${i.mentor} (Fungsi ${i.division})` : 'Belum ditetapkan'],
          ['Institusi', i.institution],
          ['Program studi', i.major],
        ].flatMap(([k, v]) => [h('dt', {}, k), h('dd', {}, v)])),
        i.detail && h('button', { type: 'button', className: 'db-btn db-btn--sm', onclick: () => { pop.hidePopover(); openInternDetailModal(i.detail); } }, 'Detail & biodata'),
      ].filter(Boolean));
      pop.showPopover();
      const z = parseFloat(getComputedStyle(pop).getPropertyValue('--db-zoom')) || 1, p = pop.getBoundingClientRect();
      const x = Math.max(8, Math.min((ev.clientX || anchor.left) - 24, innerWidth - p.width - 8));
      const y = anchor.bottom + 6 + p.height > innerHeight ? anchor.top - p.height - 6 : anchor.bottom + 6;
      pop.style.left = x / z + 'px';
      pop.style.top = Math.max(8, y) / z + 'px';
    }

    // Baris peserta: nama + tanggal di kiri (selalu terbaca), batang di linimasa, panah jika batang di luar layar
    let dw = 5, range = 6;
    const view = () => sc.clientWidth - corner.offsetWidth;
    const smooth = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
    function memberRow(i) {
      const open = e => showMember(i, e), when = `${dm(i.s)} – ${dmy(i.e)}`;
      const dot = h('i', { className: 'cal-dot' }), jump = (d, text, title) => h('button', { type: 'button', className: 'cal-jump', title, tabIndex: -1,
        onclick: () => sc.scrollTo({ left: (d - min) * dw - view() / 2, behavior: smooth() }) }, text);
      const bar = at(h('button', { type: 'button', className: 'cal-bar', tabIndex: -1, title: `${i.name}: ${when}, ${progress(i)}`, onclick: open },
        h('span', {}, span(i.s, i.e))), i.s - min, i.e - i.s + 1);
      dot.dataset.state = bar.dataset.state = i.state;
      const row = h('div', { className: 'cal-row' },
        h('div', { className: 'cal-label' },
          h('button', { type: 'button', className: 'cal-name', onclick: open }, dot, h('span', {}, h('b', {}, i.name), h('small', {}, `${when} · ${progress(i)}`))),
          jump(i.e, '‹', 'Jadwalnya sudah lewat di kiri, klik untuk ke sana')),
        h('div', { className: 'cal-track' }, bar),
        h('div', { className: 'cal-edge' }, jump(i.s, '›', 'Jadwalnya ada di kanan, klik untuk ke sana')));
      row.intern = i;
      return row;
    }

    const closed = new Set();
    function render() {
      const mode = sel?.value || 'program', groups = new Map();
      for (const i of items) {
        const label = GROUP[mode](i);
        if (!groups.has(label)) groups.set(label, { label, national: !!i.batch, members: [] });
        groups.get(label).members.push(i);
      }
      const list = [...groups.values()].sort((a, b) => mode === 'program' ? b.national - a.national : a.label.localeCompare(b.label));
      rows.replaceChildren();
      if (!list.length) rows.append(h('div', { className: 'cal-empty' }, 'Belum ada jadwal magang.'));
      for (const g of list) {
        const caret = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        caret.setAttribute('viewBox', '0 0 24 24'); caret.setAttribute('class', 'cal-caret'); caret.setAttribute('aria-hidden', 'true');
        caret.innerHTML = '<path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>';
        const head = h('button', { type: 'button', className: 'cal-group', onclick: () => {
          closed.has(g.label) ? closed.delete(g.label) : closed.add(g.label);
          render();
          [...rows.querySelectorAll('.cal-group')].find(b => b.dataset.key === g.label)?.focus();
        } }, caret, h('b', {}, g.label), g.members.length + ' peserta');
        head.dataset.key = g.label;
        head.setAttribute('aria-expanded', !closed.has(g.label));
        rows.append(h('div', { className: 'cal-row cal-row--group' }, head));
        if (!closed.has(g.label)) rows.append(...g.members.map(memberRow));
      }
      update();
    }

    // Rentang yang terlihat + penanda batang di luar layar
    function update() {
      if (!(view() > 0)) return;
      const a = min + sc.scrollLeft / dw, b = a + view() / dw;
      rangeEl.textContent = my(a) + ' – ' + my(Math.min(b, max) - 1);
      for (const r of rows.children) if (r.intern) r.dataset.off = r.intern.e < a ? 'l' : r.intern.s > b ? 'r' : '';
    }
    // Lebar hari dihitung agar rentang yang dipilih pas mengisi layar
    // Saat rentang diganti, hari ini tetap di tempatnya jika sedang terlihat; kalau tidak, titik tengah yang dipertahankan
    function fit(anchor, frac) {
      if (anchor == null) {
        const a = sc.scrollLeft / dw, v = view() / dw;
        anchor = T - min >= a && T - min <= a + v ? T - min : a + v / 2;
        frac = (anchor - a) / v;
      }
      dw = view() / RANGE[range];
      sc.style.setProperty('--dw', dw + 'px');
      document.querySelectorAll('.cal-seg [data-range]').forEach(b => b.setAttribute('aria-pressed', b.dataset.range == range));
      sc.scrollLeft = anchor * dw - view() * frac;
      update();
    }

    document.querySelectorAll('.cal-seg [data-range]').forEach(b => b.onclick = () => { range = b.dataset.range; fit(); });
    document.querySelectorAll('[data-cal-nav]').forEach(b => b.onclick = () => +b.dataset.calNav
      ? sc.scrollBy({ left: b.dataset.calNav * view() * 0.75, behavior: smooth() })
      : sc.scrollTo({ left: (T - min) * dw - view() / 3, behavior: smooth() }));
    if (sel) sel.onchange = render;
    sc.addEventListener('scroll', () => { if (pop.matches(':popover-open')) pop.hidePopover(); update(); });

    // Seret untuk menggeser (mouse; layar sentuh sudah menggulir sendiri). Seretan tidak dihitung sebagai klik.
    let drag = null, moved = false;
    sc.addEventListener('pointerdown', e => {
      moved = false;
      if (e.pointerType === 'mouse' && e.button === 0) drag = { x: e.clientX, y: e.clientY, l: sc.scrollLeft, t: sc.scrollTop };
    });
    sc.addEventListener('pointermove', e => {
      if (!drag) return;
      const z = parseFloat(getComputedStyle(sc).getPropertyValue('--db-zoom')) || 1;
      const dx = (e.clientX - drag.x) / z, dy = (e.clientY - drag.y) / z;
      if (!moved && Math.hypot(dx, dy) < 5) return;
      if (!moved) { moved = true; sc.setPointerCapture(e.pointerId); sc.classList.add('is-drag'); }
      sc.scrollLeft = drag.l - dx;
      sc.scrollTop = drag.t - dy;
    });
    const endDrag = () => { drag = null; sc.classList.remove('is-drag'); };
    sc.addEventListener('pointerup', endDrag);
    sc.addEventListener('pointercancel', endDrag);
    sc.addEventListener('click', e => { if (moved) { moved = false; e.stopPropagation(); e.preventDefault(); } }, true);

    render();
    // Tab Ringkasan bisa tersembunyi saat halaman dimuat; skala dipasang begitu kalender punya lebar, lalu mengikuti perubahan lebar
    let ready = false;
    new ResizeObserver(() => { if (view() > 0) { ready ? fit() : fit(T - min, 1 / 3); ready = true; } }).observe(sc);
  })();
  </script>

  @if ($staff)
  <div class="db-section-kicker">Analitik & Distribusi</div>
  <!-- Sebaran asal institusi & program studi -->
  <div class="db-grid-2">
    @foreach ($distributions as $distTitle => [$distUnit, $distCounts])
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">{{ $distTitle }}</h2>
            <div class="db-card__sub">{{ $user->isMentor() ? 'Peserta bimbingan Anda' : 'Seluruh peserta' }}, sepanjang masa</div>
          </div>
          <span class="ui-chip">{{ $distCounts->count() }} {{ $distUnit }}</span>
        </div>
        <div class="db-card__body" style="display:grid;gap:12px;">
          @forelse ($distCounts->take(8) as $distName => $distCount)
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:12px;">
                <span style="font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $distName }}</span>
                <span style="font-family:var(--font-mono);color:var(--u-muted);flex-shrink:0;">{{ $distCount }} peserta · {{ round($distCount / $summaryInterns->count() * 100) }}%</span>
              </div>
              <div class="db-bar"><span style="width:{{ round($distCount / $distCounts->max() * 100) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:13px;color:var(--u-muted);">Belum ada peserta.</div>
          @endforelse
          @if ($distCounts->count() > 8)
            <div style="font-size:12px;color:var(--u-muted);">+ {{ $distCounts->count() - 8 }} {{ $distUnit }} lainnya</div>
          @endif
        </div>
      </div>
    @endforeach
  </div>
  @endif

  @if ($staff)
  <div class="db-grid-split">
    <!-- Diagram 1: Grafik Kapasitas & Okupansi 6 Fungsi BPS -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Okupansi Kuota per Fungsi BPS</h2>
          <div class="db-card__sub">Perbandingan kursi terisi vs kuota maksimal ({{ $quotaStart }} s.d. {{ $quotaEnd }})</div>
        </div>
        <form action="{{ route('dashboard') }}" method="GET" style="display:flex;align-items:center;gap:6px;">
          <input type="hidden" name="tab" value="overview">
          <input type="date" name="quota_start" value="{{ $quotaStart }}" class="db-input" style="width:128px;height:30px;font-size:12px;">
          <span style="font-size:12px;color:var(--u-muted);">–</span>
          <input type="date" name="quota_end" value="{{ $quotaEnd }}" class="db-input" style="width:128px;height:30px;font-size:12px;">
          <button type="submit" class="db-btn db-btn--sm">Hitung</button>
        </form>
      </div>

      <div class="db-card__body" style="display:grid;gap:18px;">
        <!-- Visual Vertical Bar Diagram -->
        <div style="display:grid;grid-template-columns:repeat({{ max(1, $mentors->count()) }}, minmax(0, 1fr));gap:12px;align-items:end;height:168px;padding:16px 12px 8px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
          @foreach ($mentors as $m)
            @php
              $pct = $m->max_quota > 0 ? min(100, round(($m->active_interns_count / $m->max_quota) * 100)) : 0;
              $barColor = $pct >= 100 ? '#d97706' : 'var(--p-accent)';
            @endphp
            <div style="display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;">
              <div style="font-family:var(--font-mono);font-size:11px;font-weight:600;color:var(--u-ink);font-variant-numeric:tabular-nums;">
                {{ $m->active_interns_count }}/{{ $m->max_quota }}
              </div>
              <div style="width:100%;max-width:44px;height:104px;border-radius:6px;background:var(--u-fill-2);display:flex;align-items:flex-end;overflow:hidden;border:1px solid var(--u-line);">
                <div style="width:100%;height:{{ max(8, $pct) }}%;background:{{ $barColor }};border-radius:4px 4px 0 0;transition:height 240ms var(--ease);"></div>
              </div>
              <div style="font-size:11px;font-weight:600;color:var(--u-ink);text-align:center;letter-spacing:0.02em;">
                {{ $m->bps_division }}
              </div>
            </div>
          @endforeach
        </div>

        <!-- Legend & Summary Row -->
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;font-size:12px;color:var(--u-muted);">
          <div style="display:flex;align-items:center;gap:16px;">
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:var(--p-accent);display:inline-block;"></i>Kursi Terisi (Tersedia)</span>
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:#d97706;display:inline-block;"></i>Kapasitas Penuh</span>
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:var(--u-fill-2);border:1px solid var(--u-line);display:inline-block;"></i>Sisa Kuota</span>
          </div>
          <span style="font-family:var(--font-mono);font-variant-numeric:tabular-nums;">Total: {{ $overlappingActiveCount }} terisi dari {{ $totalMaxQuota }} kursi</span>
        </div>
      </div>
    </div>

    <!-- Donut program magang + status -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Program Magang & Status</h2>
          <div class="db-card__sub">{{ $user->isMentor() ? 'Peserta bimbingan Anda' : 'Seluruh peserta' }}, sepanjang masa</div>
        </div>
        <span class="ui-chip">{{ $summaryInterns->count() }} peserta</span>
      </div>

      <div class="db-card__body" style="display:grid;gap:18px;">
        <div style="display:flex;align-items:center;gap:20px;">
          <div style="position:relative;width:120px;height:120px;flex-shrink:0;" role="img" aria-label="Magang Mandiri {{ $kampusPct }}%, Program Pemagangan Nasional {{ $kemnakerPct }}%">
            <svg viewBox="0 0 120 120" width="120" height="120" style="transform:rotate(-90deg);" aria-hidden="true">
              <circle cx="60" cy="60" r="46" fill="none" stroke="{{ $summaryInterns->count() ? '#6cbe45' : 'var(--u-fill-2)' }}" stroke-width="14"/>
              <circle cx="60" cy="60" r="46" fill="none" style="stroke:var(--p-accent)" stroke-width="14" stroke-dasharray="{{ $kampusDash }} {{ $circ }}"/>
            </svg>
            <div style="position:absolute;inset:0;display:grid;place-items:center;text-align:center;">
              <div>
                <div style="font-size:18px;font-weight:600;line-height:1;font-variant-numeric:tabular-nums;">{{ $kampusPct }}%</div>
                <div style="font-size:10px;color:var(--u-muted);margin-top:2px;">Mandiri</div>
              </div>
            </div>
          </div>

          <div style="flex:1;display:grid;gap:10px;font-size:12.5px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <span style="display:inline-flex;align-items:center;gap:8px;"><i style="width:10px;height:10px;border-radius:50%;background:var(--p-accent);display:inline-block;"></i>Magang Mandiri</span>
              <strong style="font-family:var(--font-mono);">{{ $kampusCount }} ({{ $kampusPct }}%)</strong>
            </div>
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <span style="display:inline-flex;align-items:center;gap:8px;"><i style="width:10px;height:10px;border-radius:50%;background:#6cbe45;display:inline-block;"></i>Pemagangan Nasional</span>
              <strong style="font-family:var(--font-mono);">{{ $kemnakerCount }} ({{ $kemnakerPct }}%)</strong>
            </div>

            <div style="border-top:1px solid var(--u-line);padding-top:8px;display:grid;grid-template-columns:repeat(3,1fr);gap:6px;text-align:center;">
              @foreach (['Aktif' => $activeNow->count(), 'Akan datang' => $upcomingCount, 'Alumni' => $inactiveCount] as $stLabel => $stCount)
                <div style="padding:6px;border-radius:7px;background:var(--u-fill);">
                  <div style="font-size:14px;font-weight:600;font-family:var(--font-mono);">{{ $stCount }}</div>
                  <div style="font-size:10.5px;color:var(--u-muted);">{{ $stLabel }}</div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  @endif

  <div class="db-grid-2">
    <!-- Skor evaluasi per aspek -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Skor Evaluasi per Aspek</h2>
          <div class="db-card__sub">Rata-rata skala 1–10 dari evaluasi yang sudah terbuka</div>
        </div>
        <span class="ui-chip">{{ $unlockedReviews->count() }} evaluasi</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:16px;">
        @foreach ($scores as $group)
          <div style="display:grid;gap:8px;">
            <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:500;">
              <span>{{ $group['label'] }}</span>
              <span style="font-family:var(--font-mono);">{{ $fmtScore($group['avg']) }} / 10</span>
            </div>
            @forelse ($group['aspects'] as $aspect => $avg)
              <div>
                <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:4px;color:var(--u-muted);">
                  <span style="text-transform:capitalize;">{{ str_replace('_', ' ', $aspect) }}</span>
                  <span style="font-family:var(--font-mono);">{{ number_format($avg, 1) }}</span>
                </div>
                <div class="db-bar"><span style="width:{{ round($avg * 10) }}%;"></span></div>
              </div>
            @empty
              <div style="font-size:12px;color:var(--u-muted);">Belum ada skor yang terbuka.</div>
            @endforelse
          </div>
        @endforeach
      </div>
    </div>

    <!-- Aktivitas terbaru: bukti sistem dipakai, dari jejak waktu yang memang tersimpan -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Aktivitas Terbaru</h2>
          <div class="db-card__sub">{{ $staff ? 'Pendaftaran, dokumen, proyek, dan evaluasi' : 'Jejak magang Anda' }}</div>
        </div>
      </div>
      <div class="db-card__body" style="display:grid;gap:2px;">
        @forelse ($feed as [$feedAt, $feedText])
          <div style="display:flex;justify-content:space-between;gap:12px;padding:7px 0;border-bottom:1px solid var(--u-line-soft);font-size:12.5px;">
            <span>{{ $feedText }}</span>
            <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" style="flex-shrink:0;color:var(--u-muted);font-size:11.5px;">{{ $feedAt->diffForHumans() }}</time>
          </div>
        @empty
          <div style="font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
        @endforelse
      </div>
    </div>
  </div>
</div>
