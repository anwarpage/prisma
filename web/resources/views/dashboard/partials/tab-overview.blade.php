@php
  // Toggle visibilitas blok Ringkasan (single source of truth dari DashboardController::OVERVIEW_WIDGETS)
  $overviewWidgets = $overviewWidgets ?? \App\Http\Controllers\DashboardController::OVERVIEW_WIDGETS;
  $showOverviewTodos = (bool) ($overviewWidgets['todos'] ?? false);
  $showOverviewActivities = (bool) ($overviewWidgets['activities'] ?? false);
  $showOverviewDistributions = (bool) ($overviewWidgets['distributions'] ?? false);
  $showOverviewTrackAndScores = (bool) ($overviewWidgets['track_and_scores'] ?? false);

  $today = today();
  $me = $user->internProfile;
  $staff = ! $user->isIntern();
  $days = fn ($a, $b) => (int) $a->diffInDays($b, false);

  $activeNow = $summaryInterns->where('is_current', true)->values();
  $alumniCount = $summaryInterns->where('is_current', false)->count();

  $quotaLeft = max(0, $officeQuota - $officeActiveCount);
  $quotaPct = $officeQuota > 0 ? min(100, round(($officeActiveCount / $officeQuota) * 100)) : 0;

  if (isset($overviewMonthlyStats) && is_array($overviewMonthlyStats)) {
      $monthlyCount = (int) ($overviewMonthlyStats['count'] ?? 0);
      $monthlyAvg = $overviewMonthlyStats['avg'] ?? null;
      $monthlyAspects = $overviewMonthlyStats['aspects'] ?? collect();
  } else {
      $monthlyCount = $visibleMonthlyEvaluations->count();
      $monthlyAvg = $visibleMonthlyEvaluations->isNotEmpty()
          ? round((float) $visibleMonthlyEvaluations->avg('score_avg'), 2)
          : null;
      $monthlyAspects = $visibleMonthlyEvaluations
          ->flatMap(fn ($e) => $e->scores)
          ->where('aspect_scope_snapshot', \App\Models\EvaluationAspect::SCOPE_GLOBAL)
          ->groupBy('aspect_name_snapshot')
          ->map(fn ($g) => round((float) $g->avg('numeric_score'), 2))
          ->take(8);
  }

  $feedbackAvg = $unlockedMentorFeedbacks->isNotEmpty()
      ? round((float) $unlockedMentorFeedbacks->avg('score_avg'), 2)
      : null;
  $feedbackAspects = $unlockedMentorFeedbacks
      ->flatMap(fn ($f) => $f->scores ?? [])
      ->groupBy('label')
      ->map(fn ($g) => round((float) $g->avg('numeric_score'), 2));

  $scores = collect([
      'MENTOR_TO_INTERN' => [
          'label' => 'Evaluasi bulanan peserta (dinilai pembimbing)',
          'avg' => $monthlyAvg,
          'grade' => $monthlyAvg !== null ? \App\Support\EvaluationScale::gradeFromAverage($monthlyAvg) : null,
          'n' => $monthlyCount,
          'aspects' => $monthlyAspects,
      ],
      'INTERN_TO_MENTOR' => [
          'label' => 'Umpan balik pembimbing (dinilai peserta)',
          'avg' => $feedbackAvg,
          'grade' => $feedbackAvg !== null ? \App\Support\EvaluationScale::gradeFromAverage($feedbackAvg) : null,
          'n' => $unlockedMentorFeedbacks->count(),
          'aspects' => $feedbackAspects,
      ],
  ]);
  $totalUnlockedEvaluations = $monthlyCount + $unlockedMentorFeedbacks->count();
  $fmtScore = fn ($v) => $v === null ? '–' : number_format($v, 2);
  $scorePct = fn ($v) => \App\Support\EvaluationScale::percentOf($v);
  $scoreTone = fn ($v) => \App\Support\EvaluationScale::barToneOf($v);

  $periodKey = fn ($i) => $i->start_date->toDateString() . '|' . $i->end_date->toDateString();
  $batchLabels = $kemnakerBatchLabels ?? collect();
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
          'detail_url' => $staff ? route('dashboard.interns.show', $i) : null,
      ])->all(),
  ];

  if ($me) {
      $meEvalSum = $evaluationSummaries->get($me->id) ?? \App\Services\EvaluationScheduleService::summaryFor($me);
      $state = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'current' : 'todo');
      $steps = array_values(array_filter([
          ['Akun dibuat', 'Oleh pengelola BPS', 'done'],
          ['Data & dokumen', 'Biodata, CV, surat', $state((bool) $me->submitted_at, true)],
          ['Magang aktif', $me->start_date ? $me->start_date->format('d M') . ' – ' . $me->end_date->format('d M Y') : 'Periode berjalan', $state($me->stage === 'alumni', (bool) $me->submitted_at)],
          $me->has_project ? ['Proyek akhir', $me->projects->contains('status', 'APPROVED') ? 'Disetujui' : ($me->projects->isNotEmpty() ? 'Menunggu review' : 'Belum diisi'), $state($me->projects->contains('status', 'APPROVED'), (bool) $me->submitted_at)] : null,
          ['Evaluasi', $meEvalSum['completed'] . ' dari ' . $meEvalSum['total'] . ' bln · ' . ($me->mentorFeedback ? 'umpan balik terkirim' : 'menunggu akhir'), $state($meEvalSum['total'] > 0 && $meEvalSum['completed'] >= $meEvalSum['total'] && $me->mentorFeedback !== null, (bool) $me->submitted_at)],
          ['Alumni', 'Mode arsip', $state($me->stage === 'alumni', false)],
      ]));
  }

  $feed = collect();
  if ($showOverviewActivities) {
      $activityFeed = ($overviewActivities ?? collect())->map(fn ($a) => [$a->created_at, $a->title]);
      $legacyFeed = collect()
          ->merge($summaryInterns->filter(fn ($i) => $i->submitted_at)->map(fn ($i) => [$i->submitted_at, $i->user->name . ' melengkapi data pendaftaran']))
          ->merge($summaryInterns->flatMap(fn ($i) => $i->projects->where('status', 'APPROVED')->filter(fn ($p) => $p->reviewed_at)->map(fn ($p) => [$p->reviewed_at, 'Proyek akhir ' . $i->user->name . ' disetujui'])))
          ->merge($visibleMonthlyEvaluations->map(fn ($e) => [$e->submitted_at ?? $e->created_at, ($e->mentor?->user?->name ?? 'Pembimbing') . ' menilai Bulan ' . $e->period_number . ' untuk ' . $e->intern?->user?->name . ' (' . $e->grade_summary . ')']))
          ->merge($visibleMentorFeedbacks->map(fn ($f) => [$f->submitted_at ?? $f->created_at, $f->intern?->user?->name . ' mengirim evaluasi akhir pembimbing']))
          ->merge($letters->map(fn ($l) => [$l->uploaded_at ?? $l->created_at, (\App\Models\InternshipLetter::TYPES[$l->type] ?? 'Surat') . ' ' . $l->letter_number . ' diarsipkan']));

      $feed = $activityFeed->isNotEmpty()
          ? $activityFeed->merge($legacyFeed)->unique(fn ($e) => $e[1])->filter(fn ($e) => $e[0])->sortByDesc(fn ($e) => $e[0]->timestamp)->take(8)->values()
          : $legacyFeed->filter(fn ($e) => $e[0])->sortByDesc(fn ($e) => $e[0]->timestamp)->take(8)->values();
  }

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
      <x-ui.icon name="calendar" size="15" />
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
