@php
  $today = today();
  $me = $user->internProfile;
  $staff = ! $user->isIntern();
  $days = fn ($a, $b) => (int) $a->diffInDays($b, false);

  $activeNow = $summaryInterns->where('is_current', true)->values();
  $alumniCount = $summaryInterns->where('is_current', false)->count();

  $quotaLeft = max(0, $officeQuota - $officeActiveCount);
  $quotaPct = $officeQuota > 0 ? min(100, round(($officeActiveCount / $officeQuota) * 100)) : 0;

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
  $scorePct = fn ($v) => $v === null ? 0 : min(100, max(0, (int) round(($v / 10) * 100)));
  $scoreTone = fn ($v) => $v === null ? '' : ($v >= 8 ? 'db-bar--green' : ($v < 6 ? 'db-bar--orange' : ''));

  $calOfficeDated = $allInterns->filter(fn ($i) => $i->start_date && $i->end_date)
      ->sortBy(fn ($i) => $i->start_date->toDateString() . $i->end_date->toDateString())->values();
  $periodKey = fn ($i) => $i->start_date->toDateString() . '|' . $i->end_date->toDateString();
  $batchSeq = [];
  // Hitung nomor batch dari seluruh data kantor agar nomor batch sama persis untuk Super Admin & Pembimbing
  $batchLabels = $calOfficeDated->where('admission_track', 'MAGANGHUB_KEMNAKER')->groupBy($periodKey)->map(function ($group) use (&$batchSeq) {
      $year = $group->first()->start_date->year;
      return 'Batch ' . ($batchSeq[$year] = ($batchSeq[$year] ?? 0) + 1) . ' · ' . $year;
  });
  // Kalender hanya menampilkan jadwal yang sedang aktif dan yang akan datang (tanpa alumni)
  $calInterns = $summaryInterns->filter(fn ($i) => $i->start_date && $i->end_date && $i->is_current)
      ->sortBy(fn ($i) => $i->start_date->toDateString() . $i->end_date->toDateString())->values();
  $calendar = [
      'today' => $today->toDateString(),
      'interns' => $calInterns->map(fn ($i) => [
          'name' => $i->user->name,
          'photo_url' => $i->photo_url,
          'track' => $i->admission_track,
          'track_label' => $i->track_label,
          'batch' => $i->admission_track === 'MAGANGHUB_KEMNAKER' ? ($batchLabels[$periodKey($i)] ?? null) : null,
          'start' => $i->start_date->toDateString(),
          'end' => $i->end_date->toDateString(),
          'state' => $i->start_date->gt($today) ? 'upcoming' : 'active',
          'mentor' => $i->mentor?->user?->name,
          'division' => $i->mentor?->bps_division,
          'institution' => $i->institution?->canonical_name ?? 'Institusi belum diisi',
          'major' => $i->major?->canonical_name ?? '-',
          'detail' => $staff ? $i->detailPayload('overview', $user->isSuperAdmin() || $i->mentor_id === $user->mentorProfile?->id) : null,
      ])->all(),
  ];

  if ($me) {
      $state = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'current' : 'todo');
      $steps = array_values(array_filter([
          ['Akun dibuat', 'Oleh pengelola BPS', 'done'],
          ['Data & dokumen', 'Biodata, CV, surat', $state((bool) $me->submitted_at, true)],
          ['Magang aktif', $me->start_date ? $me->start_date->format('d M') . ' – ' . $me->end_date->format('d M Y') : 'Periode berjalan', $state($me->stage === 'alumni', (bool) $me->submitted_at)],
          $me->has_project ? ['Proyek akhir', $me->projects->contains('status', 'APPROVED') ? 'Disetujui' : ($me->projects->isNotEmpty() ? 'Menunggu review' : 'Belum diisi'), $state($me->projects->contains('status', 'APPROVED'), (bool) $me->submitted_at)] : null,
          ['Evaluasi', $me->reviews->count() . ' dari 2 terkirim', $state($me->reviews->count() >= 2, (bool) $me->submitted_at)],
          ['Alumni', 'Mode arsip', $state($me->stage === 'alumni', false)],
      ]));
  }

  $feed = collect()
      ->merge($summaryInterns->filter(fn ($i) => $i->submitted_at)->map(fn ($i) => [$i->submitted_at, $i->user->name . ' melengkapi data pendaftaran']))
      ->merge($summaryInterns->flatMap(fn ($i) => $i->projects->where('status', 'APPROVED')->filter(fn ($p) => $p->reviewed_at)->map(fn ($p) => [$p->reviewed_at, 'Proyek akhir ' . $i->user->name . ' disetujui'])))
      ->merge($visibleReviews->map(fn ($r) => [$r->created_at, $r->direction === 'MENTOR_TO_INTERN'
          ? ($r->mentor?->user?->name ?? 'Pembimbing') . ' mengevaluasi ' . $r->intern?->user?->name
          : $r->intern?->user?->name . ' mengevaluasi pembimbingnya']))
      ->merge($letters->map(fn ($l) => [$l->uploaded_at ?? $l->created_at, (\App\Models\InternshipLetter::TYPES[$l->type] ?? 'Surat') . ' ' . $l->letter_number . ' diarsipkan']))
      ->filter(fn ($e) => $e[0])->sortByDesc(fn ($e) => $e[0]->timestamp)->take(8)->values();

  $trackTotal = max(1, $summaryInterns->count());
  $kampusCount = $summaryInterns->where('admission_track', 'KAMPUS_MANDIRI')->count();
  $kemnakerCount = $summaryInterns->count() - $kampusCount;
  $kampusPct = round(($kampusCount / $trackTotal) * 100);
  $kemnakerPct = $summaryInterns->count() ? 100 - $kampusPct : 0;

  $distributionChartData = $user->isSuperAdmin()
      ? [
          'today' => $today->toDateString(),
          'interns' => $summaryInterns->map(fn ($i) => [
              'institution' => $i->institution?->canonical_name ?: 'Belum diisi',
              'major' => $i->major?->canonical_name ?: 'Belum diisi',
              'start' => $i->start_date?->toDateString(),
              'end' => $i->end_date?->toDateString(),
              'active' => (bool) $i->is_current,
          ])->values()->all(),
      ]
      : null;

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
    <h1>{{ $greetText }}, {{ $user->name }}</h1>
    <div class="db-head__meta">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
      <span>{{ $todayLabel }}</span>
    </div>
  </header>

  @if ($user->isSuperAdmin())
    @include('dashboard.partials.overview-admin')
  @elseif ($user->isMentor())
    @include('dashboard.partials.overview-mentor')
  @else
    @include('dashboard.partials.overview-intern')
  @endif
</div>
