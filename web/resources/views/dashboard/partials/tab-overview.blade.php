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
          'division' => $i->mentor?->division_name,
          'institution' => $i->institution?->canonical_name ?? 'Institusi belum diisi',
          'major' => $i->major?->canonical_name ?? '-',
          'detail_url' => $staff ? route('dashboard.interns.show', $i) : null,
      ])->all(),
  ];

  if ($me) {
      $meEvalSum = $evaluationSummaries->get($me->id) ?? \App\Services\EvaluationScheduleService::summaryFor($me);
      $state = fn (bool $done, bool $now) => $done ? 'done' : ($now ? 'current' : 'todo');

      $hasDatesForStep = (bool) ($me->start_date && $me->end_date);
      $stepTotalDays = $hasDatesForStep ? max(1, $days($me->start_date, $me->end_date) + 1) : 0;
      $stepDayNo = $hasDatesForStep ? max(0, min($stepTotalDays, $days($me->start_date, $today) + 1)) : 0;

      $profileCompleteStep = $me->submitted_at !== null
          && (bool) $me->phone
          && (bool) $me->gender
          && (bool) $me->address
          && (bool) $me->emergency_contact_phone;

      $hasCvStep = (bool) $me->cv_file_path;
      $letterCountStep = $me->letters->count();
      $docsCompleteStep = $hasCvStep && $letterCountStep > 0;
      $missingDocs = [];
      if (! $hasCvStep) {
          $missingDocs[] = 'CV PDF';
      }
      if ($letterCountStep === 0) {
          $missingDocs[] = 'surat pengajuan/penerimaan';
      }

      $projectApproved = $me->projects->contains('status', 'APPROVED');
      $projectRevision = $me->projects->contains('status', 'REVISION');
      $projectSubmitted = $me->projects->isNotEmpty();

      $evalAllDone = $meEvalSum['total'] > 0
          && $meEvalSum['completed'] >= $meEvalSum['total']
          && $me->mentorFeedback !== null;

      $steps = array_values(array_filter([
          [
              'title' => 'Profil & Biodata Lengkap',
              'desc' => $profileCompleteStep
                  ? 'Data diri, alamat domisili, dan kontak darurat sudah tersimpan.'
                  : 'Lengkapi biodata, nomor WhatsApp, alamat, dan kontak darurat di Akun Saya.',
              'state' => $state($profileCompleteStep, true),
              'badge' => $profileCompleteStep ? 'Lengkap' : 'Perlu Dilengkapi',
              'action' => (! $profileCompleteStep && ! $isLockedIntern && ! $user->needsOnboarding())
                  ? ['profile', 'Akun Saya', 'Lengkapi Profil']
                  : null,
          ],
          [
              'title' => 'Dokumen Administrasi Lengkap',
              'desc' => $docsCompleteStep
                  ? 'CV PDF dan ' . $letterCountStep . ' arsip surat magang telah terunggah.'
                  : 'Belum lengkap: unggah ' . implode(' dan ', $missingDocs) . ' untuk kelengkapan administrasi.',
              'state' => $state($docsCompleteStep, (bool) $me->submitted_at || ! $profileCompleteStep),
              'badge' => $docsCompleteStep ? 'Lengkap' : 'Belum Lengkap',
              'action' => (! $docsCompleteStep && ! $isLockedIntern && ! $user->needsOnboarding())
                  ? (! $hasCvStep ? ['profile', 'Akun Saya', 'Unggah CV'] : ['archives', 'Arsip Surat', 'Buka Arsip'])
                  : null,
          ],
          [
              'title' => 'Pelaksanaan Magang Aktif',
              'desc' => $me->stage === 'alumni'
                  ? 'Masa magang (' . ($me->start_date?->format('d M Y') ?? '-') . ' – ' . ($me->end_date?->format('d M Y') ?? '-') . ') telah selesai dijalani.'
                  : ($me->submitted_at
                      ? ($hasDatesForStep ? 'Berjalan hari ke-' . $stepDayNo . ' dari ' . $stepTotalDays . ' hari' : 'Periode berjalan')
                          . ($me->mentor ? ' bersama pembimbing ' . $me->mentor->user->name . '.' : ' · Menunggu penetapan pembimbing BPS.')
                      : 'Dimulai setelah formulir pendaftaran dan dokumen awal dilengkapi.'),
              'state' => $state($me->stage === 'alumni', (bool) $me->submitted_at),
              'badge' => $me->stage === 'alumni' ? 'Selesai' : ($me->submitted_at ? 'Berjalan' : 'Menunggu'),
              'action' => ($me->stage === 'active' && $me->submitted_at && ! $isLockedIntern)
                  ? ['logbooks', 'Logbook', 'Isi Logbook']
                  : null,
          ],
          $me->has_project ? [
              'title' => 'Proyek Akhir Magang',
              'desc' => $projectApproved
                  ? 'Proyek akhir Anda telah ditinjau dan disetujui oleh pembimbing.'
                  : ($projectRevision
                      ? 'Pembimbing meminta revisi pada proyek akhir. Segera perbarui sesuai catatan.'
                      : ($projectSubmitted
                          ? 'Proyek sudah diajukan dan sedang menunggu peninjauan pembimbing.'
                          : 'Ajukan judul, milestone, dan laporan proyek akhir selama masa magang.')),
              'state' => $state($projectApproved, (bool) $me->submitted_at),
              'badge' => $projectApproved ? 'Disetujui' : ($projectRevision ? 'Perlu Revisi' : ($projectSubmitted ? 'Menunggu Review' : 'Belum Diajukan')),
              'action' => (! $projectApproved && $me->submitted_at && ! $isLockedIntern)
                  ? ['projects', 'Proyek Akhir', $projectRevision ? 'Revisi Proyek' : ($projectSubmitted ? 'Lihat Proyek' : 'Tambah Proyek')]
                  : null,
          ] : null,
          [
              'title' => 'Evaluasi & Umpan Balik',
              'desc' => $meEvalSum['completed'] . ' dari ' . $meEvalSum['total'] . ' evaluasi bulanan tercatat · '
                  . ($me->mentorFeedback
                      ? 'Umpan balik pembimbing sudah dikirim.'
                      : 'Umpan balik akhir dibuka menjelang magang berakhir.'),
              'state' => $state($evalAllDone, (bool) $me->submitted_at),
              'badge' => $evalAllDone ? 'Selesai' : ($meEvalSum['completed'] > 0 ? 'Berjalan' : 'Menunggu'),
              'action' => ($me->submitted_at && ! $evalAllDone)
                  ? ['reviews', 'Evaluasi', 'Buka Evaluasi']
                  : null,
          ],
          [
              'title' => 'Magang Selesai (Alumni)',
              'desc' => $me->stage === 'alumni'
                  ? 'Periode magang berakhir. Akun berada di mode arsip (baca-saja) untuk mengunduh logbook dan dokumen.'
                  : 'Otomatis aktif setelah ' . ($me->end_date?->format('d M Y') ?? 'periode selesai') . '. Seluruh riwayat tetap dapat diakses dan diunduh.',
              'state' => $state($me->stage === 'alumni', false),
              'badge' => $me->stage === 'alumni' ? 'Mode Arsip' : 'Mendatang',
              'action' => null,
          ],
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

  $distributionChartData = $user->canViewAllOfficeData()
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

  @if ($user->canViewAllOfficeData())
    @include('dashboard.partials.overview-admin')
  @elseif ($user->isMentor())
    @include('dashboard.partials.overview-mentor')
  @else
    @include('dashboard.partials.overview-intern')
  @endif
</div>
