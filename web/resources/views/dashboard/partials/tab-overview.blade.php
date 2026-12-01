@php
  $today = today();
  $me = $user->internProfile;
  $staff = ! $user->isIntern();
  $days = fn ($a, $b) => (int) $a->diffInDays($b, false);

  $current = $summaryInterns->where('is_current', true);
  $activeNow = $current->filter(fn ($i) => $i->stage === 'running');
  $upcomingCount = $current->count() - $activeNow->count();
  $inactiveCount = $summaryInterns->count() - $current->count();

  $quotaMax = $user->isMentor() ? (int) $user->mentorProfile?->max_quota : $totalMaxQuota;
  $quotaLeft = max(0, $quotaMax - $current->count());
  $quotaPct = $quotaMax > 0 ? min(100, round(($current->count() / $quotaMax) * 100)) : 0;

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

  if ($me) {
      $started = in_array($me->stage, ['running', 'alumni'], true);
      $state = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'current' : 'todo');
      $steps = array_values(array_filter([
          ['Akun dibuat', 'Oleh pengelola BPS', 'done'],
          ['Data & dokumen', 'Kampus, periode, CV, surat', $state((bool) $me->submitted_at, true)],
          ['Verifikasi', 'Periode & pembimbing', $state($me->status !== 'PENDING', (bool) $me->submitted_at)],
          ['Magang berjalan', $me->start_date ? $me->start_date->format('d M') . ' – ' . $me->end_date->format('d M Y') : 'Menunggu verifikasi', $state($me->stage === 'alumni', $me->stage === 'running')],
          $me->has_project ? ['Proyek akhir', $me->project_approved_at ? 'Disetujui' : ($me->project_title ? 'Menunggu persetujuan' : 'Belum diisi'), $state((bool) $me->project_approved_at, $started)] : null,
          ['Evaluasi', $me->reviews->count() . ' dari 2 terkirim', $state($me->reviews->count() >= 2, $started)],
          ['Alumni', 'Mode arsip', $state($me->stage === 'alumni', false)],
      ]));
  }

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

  $trackTotal = max(1, $summaryInterns->count());
  $kampusCount = $summaryInterns->where('admission_track', 'KAMPUS_MANDIRI')->count();
  $kemnakerCount = $summaryInterns->count() - $kampusCount;
  $kampusPct = round(($kampusCount / $trackTotal) * 100);
  $kemnakerPct = $summaryInterns->count() ? 100 - $kampusPct : 0;

  $distributions = [
      'Asal Institusi' => ['institusi', $summaryInterns->countBy(fn ($i) => $i->institution?->canonical_name ?? '-')->sortDesc()],
      'Program Studi' => ['program studi', $summaryInterns->countBy(fn ($i) => $i->major?->canonical_name ?? '-')->sortDesc()],
  ];

  $nowWita = now();
  $hour = $nowWita->hour;
  $greetText = match (true) {
      $hour >= 4 && $hour < 11 => 'Selamat pagi',
      $hour >= 11 && $hour < 15 => 'Selamat siang',
      $hour >= 15 && $hour < 18 => 'Selamat sore',
      default => 'Selamat malam',
  };
  $todayLabel = $nowWita->locale('id')->translatedFormat('l, d F Y');
@endphp

<div style="display:grid;gap:24px;">
  <!-- Direct-on-canvas Page Header (tanpa kotak gradien & tanpa teks redundan) -->
  <header class="db-head">
    <div>
      <h1>{{ $greetText }}, {{ $user->name }}</h1>
      <div class="db-head__meta">
        <span>{{ $todayLabel }}</span>
        <span aria-hidden="true">·</span>
        <span class="db-head__clock" id="welcomeClock">{{ $nowWita->format('H:i') }} WITA</span>
      </div>
    </div>

    <div class="db-head__actions">
      @if ($user->isSuperAdmin())
        <button type="button" class="db-btn db-btn--primary" onclick="openModal('modalAddIntern')">Daftarkan Peserta</button>
      @elseif ($user->isMentor())
        <button type="button" class="db-btn db-btn--primary" onclick="switchTab('reviews', 'Evaluasi')">Buka Evaluasi</button>
        @if ($showProjects)
          <button type="button" class="db-btn" onclick="switchTab('projects', 'Proyek Akhir')">Proyek Akhir</button>
        @endif
      @elseif ($me && $me->status !== 'PENDING' && ! $me->is_locked)
        @if ($showProjects)
          <button type="button" class="db-btn db-btn--primary" onclick="switchTab('projects', 'Proyek Akhir')">Proyek Akhir</button>
        @endif
        <button type="button" class="db-btn" onclick="switchTab('reviews', 'Evaluasi')">Evaluasi</button>
      @endif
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

  @if ($user->isSuperAdmin())
    @include('dashboard.partials.overview-admin')
  @elseif ($user->isMentor())
    @include('dashboard.partials.overview-mentor')
  @else
    @include('dashboard.partials.overview-intern')
  @endif
</div>
