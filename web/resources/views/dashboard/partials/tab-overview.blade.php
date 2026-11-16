@php
  $today = today();
  $me = $user->internProfile;
  $staff = ! $user->isIntern();
  $days = fn ($a, $b) => (int) $a->diffInDays($b, false);

  // Kelompok peserta dalam cakupan akun ini
  $current = $summaryInterns->where('is_current', true);
  $activeNow = $current->filter(fn ($i) => $i->status === 'ACTIVE' && $i->start_date->lte($today));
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

  // Kalender 12 bulan. Peserta dengan program dan periode yang sama digabung jadi satu batang (batch)
  // shortcut: batch diturunkan dari tanggal mulai/selesai yang sama, tambah kolom batch jika satu batch punya tanggal berbeda-beda
  $winStart = $calStart->copy();
  $winEnd = $calStart->copy()->addMonths(11)->endOfMonth()->startOfDay();
  $winDays = $days($winStart, $winEnd) + 1;
  $pos = fn ($d) => round(max(0, min($winDays, $days($winStart, $d))) / $winDays * 100, 2);
  $duration = fn ($a, $b) => ($d = $days($a, $b) + 1) >= 28 ? round($d / 30) . ' bulan' : $d . ' hari';

  $batchSeq = [];
  $periods = $summaryInterns->where('status', '!=', 'CANCELLED')
      ->sortBy(fn ($i) => $i->start_date->toDateString() . $i->end_date->toDateString())
      ->groupBy(fn ($i) => $i->admission_track . '|' . $i->start_date->toDateString() . '|' . $i->end_date->toDateString())
      ->map(function ($group) use (&$batchSeq, $today, $duration) {
          $first = $group->first();
          $national = $first->admission_track === 'MAGANGHUB_KEMNAKER';
          $year = $first->start_date->year;
          $n = $group->count();
          $institutions = $group->pluck('institution.canonical_name')->unique();
          return [
              'track' => $first->admission_track,
              'start' => $first->start_date,
              'end' => $first->end_date,
              'count' => $n,
              'names' => $group->pluck('user.name')->implode(', '),
              'label' => $national
                  ? 'Batch ' . ($batchSeq[$year] = ($batchSeq[$year] ?? 0) + 1) . ' · ' . $year
                  : ($n === 1 ? $first->user->name : $n . ' peserta'),
              'sub' => ($national ? $n . ' peserta' : ($institutions->count() === 1 ? $institutions->first() : $institutions->count() . ' institusi'))
                  . ' · ' . $duration($first->start_date, $first->end_date),
              'state' => $group->where('is_current', true)->isEmpty() ? 'Selesai'
                  : (($first->start_date->gt($today) || $group->every(fn ($i) => $i->status === 'PENDING')) ? 'Akan datang' : 'Berjalan'),
          ];
      })
      ->filter(fn ($p) => $p['start']->lte($winEnd) && $p['end']->gte($winStart))
      ->values();
  $months = collect(\Carbon\CarbonPeriod::create($winStart, '1 month', $winEnd))->map(fn ($m) => [
      'label' => $m->format('M'),
      'year' => $m->month === 1 || $m->equalTo($winStart) ? $m->format('Y') : '',
      'left' => $pos($m),
      'count' => $periods->filter(fn ($p) => $p['start']->lte($m->copy()->endOfMonth()) && $p['end']->gte($m))->sum('count'),
  ]);
  $todayInWindow = $today->betweenIncluded($winStart, $winEnd);
  $calLink = fn (int $shift) => route('dashboard', ['tab' => 'overview', 'cal' => $winStart->copy()->addMonths($shift)->format('Y-m')]);

  // Hal yang perlu ditindaklanjuti oleh akun ini
  $todos = collect();
  $lacksReview = fn ($i, $dir) => ! $i->reviews->contains('direction', $dir);
  if ($user->isSuperAdmin()) {
      $noMentor = $current->whereNull('mentor_id')->count();
      if ($noMentor) $todos->push(['text' => $noMentor . ' peserta aktif belum punya pembimbing', 'tab' => 'mentors', 'label' => 'Kelompok Bimbingan']);
      foreach ($mentors->filter(fn ($m) => $m->active_interns_count >= $m->max_quota) as $m) {
          $todos->push(['text' => 'Kuota Fungsi ' . $m->bps_division . ' (' . $m->user->name . ') sudah penuh', 'tab' => 'mentors', 'label' => 'Kelompok Bimbingan']);
      }
      $unreviewed = $summaryInterns->where('is_current', false)->where('status', '!=', 'CANCELLED')->filter(fn ($i) => $i->reviews->count() < 2)->count();
      if ($unreviewed) $todos->push(['text' => $unreviewed . ' alumni belum lengkap evaluasi dua arahnya', 'tab' => 'reviews', 'label' => 'Evaluasi Review']);
  } elseif ($user->isMentor()) {
      foreach ($summaryInterns->filter(fn ($i) => $lacksReview($i, 'MENTOR_TO_INTERN')) as $i) {
          $todos->push(['text' => 'Anda belum mengevaluasi ' . $i->user->name, 'tab' => 'reviews', 'label' => 'Evaluasi Review']);
      }
      foreach ($current->filter(fn ($i) => $i->has_project && ! $i->project_title) as $i) {
          $todos->push(['text' => $i->user->name . ' belum mengisi proyek akhir', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      }
  } elseif ($me) {
      if (! $me->mentor_id) $todos->push(['text' => 'Pembimbing Anda belum ditetapkan oleh admin', 'tab' => null, 'label' => null]);
      elseif ($lacksReview($me, 'INTERN_TO_MENTOR')) $todos->push(['text' => 'Anda belum mengevaluasi pembimbing Anda', 'tab' => 'reviews', 'label' => 'Evaluasi Review']);
      if ($me->has_project && ! $me->project_title) $todos->push(['text' => 'Proyek akhir belum diisi', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      if ($me->letters->isEmpty()) $todos->push(['text' => 'Belum ada surat pengajuan/penerimaan yang diarsipkan untuk Anda', 'tab' => null, 'label' => null]);
  }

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
@endphp

<div style="display:grid;gap:20px;">
  <!-- Page Header -->
  <div class="db-page-head">
    <div>
      <h1>{{ $user->isSuperAdmin() ? 'Ringkasan Operasional' : ($user->isMentor() ? 'Ringkasan Bimbingan Saya' : 'Ringkasan Magang Saya') }}</h1>
      <p>
        @if ($user->isSuperAdmin())
          Seluruh peserta magang BPS Kabupaten Banjar: jadwal per program, kuota, asal institusi dan program studi, serta skor evaluasi.
        @elseif ($user->isMentor())
          Hanya peserta bimbingan Anda di Fungsi {{ $user->mentorProfile?->bps_division ?? 'BPS' }}. Pembimbing dan peserta lain ada di menu Kelompok Bimbingan.
        @else
          Jadwal, progres, dokumen, dan evaluasi magang Anda bersama pembimbing.
        @endif
      </p>
    </div>
  </div>

  <!-- Kartu angka utama -->
  @if ($staff)
    <div class="db-metrics">
      <div class="db-metric">
        <div class="db-metric__label"><span>{{ $user->isMentor() ? 'Bimbingan Aktif' : 'Peserta Aktif' }}</span></div>
        <div class="db-metric__val">{{ $activeNow->count() }}</div>
        <div class="db-metric__meta">{{ $upcomingCount }} akan datang / menunggu</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label"><span>Total Pernah Magang</span></div>
        <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
        <div class="db-metric__meta">{{ $inactiveCount }} alumni & tidak aktif</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label">
          <span>{{ $user->isMentor() ? 'Sisa Kuota Saya' : 'Sisa Kuota Kantor' }}</span>
          <span class="ui-chip {{ $quotaLeft > 0 ? 'ui-chip--ok' : 'ui-chip--warn' }}"><span class="ui-dot"></span>{{ $quotaLeft > 0 ? 'Tersedia' : 'Penuh' }}</span>
        </div>
        <div class="db-metric__val">{{ $quotaLeft }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ {{ $quotaMax }} kursi</span></div>
        <div class="db-metric__meta">{{ $current->count() }} kursi terisi saat ini</div>
      </div>

      <div class="db-metric">
        <div class="db-metric__label"><span>Skor Evaluasi Peserta</span></div>
        <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ 10</span></div>
        <div class="db-metric__meta">Skor pembimbing {{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} · {{ $unlockedReviews->count() }} evaluasi</div>
      </div>
    </div>
  @elseif ($me)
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
        <div class="db-metric__label"><span>Pembimbing</span></div>
        <div class="db-metric__val" style="font-size:16px;letter-spacing:-0.01em;">{{ $me->mentor?->user?->name ?? 'Belum ditetapkan' }}</div>
        <div class="db-metric__meta">Fungsi {{ $me->mentor?->bps_division ?? '-' }}</div>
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
            <img src="{{ $me->photo_url }}" alt="{{ $user->name }}" style="width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);">
          @else
            <span class="ui-avatar" style="width:44px;height:44px;font-size:15px;border-radius:10px;">{{ collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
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
          <button type="button" onclick="openInternDetailModal({{ Js::from($me->detailPayload('overview')) }})" class="db-btn db-btn--sm">Detail & Edit Biodata</button>
          <span class="ui-chip {{ $me->status === 'ACTIVE' ? 'ui-chip--ok' : ($me->status === 'COMPLETED' ? 'ui-chip--accent' : 'ui-chip--warn') }}">
            <span class="ui-dot"></span>{{ $me->status }}
          </span>
        </div>
      </div>
    </div>
  @else
    <div class="db-card"><div class="db-card__body" style="color:var(--u-muted);">Data penempatan magang Anda belum dibuat oleh admin.</div></div>
  @endif

  <!-- Perlu tindakan -->
  <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
          <div class="db-card__sub">Hal yang menunggu Anda</div>
        </div>
        <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}"><span class="ui-dot"></span>{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:8px;">
        @forelse ($todos as $todo)
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;background:var(--u-fill);font-size:13px;">
            <span>{{ $todo['text'] }}</span>
            @if ($todo['tab'])
              <button type="button" class="db-btn db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka</button>
            @endif
          </div>
        @empty
          <div style="font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
        @endforelse
      </div>
    </div>

  <!-- Kalender jadwal magang (timeline 12 bulan, per program) -->
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Kalender Jadwal Magang</h2>
        <div class="db-card__sub">{{ $winStart->format('M Y') }} – {{ $winEnd->format('M Y') }} · angka di bawah tiap bulan adalah jumlah peserta yang berjalan</div>
      </div>
      <nav aria-label="Geser rentang kalender" style="display:flex;gap:6px;">
        <a href="{{ $calLink(-6) }}" class="db-btn db-btn--sm">‹ 6 bulan</a>
        <a href="{{ route('dashboard', ['tab' => 'overview']) }}" class="db-btn db-btn--sm">Hari ini</a>
        <a href="{{ $calLink(6) }}" class="db-btn db-btn--sm">6 bulan ›</a>
      </nav>
    </div>
    <div class="db-card__body" style="display:grid;gap:12px;">
      <div style="overflow-x:auto;">
        <div style="min-width:760px;display:grid;grid-template-columns:200px 1fr;column-gap:12px;row-gap:6px;align-items:center;font-size:12px;">
          <div></div>
          <div style="position:relative;height:36px;" aria-hidden="true">
            @foreach ($months as $m)
              <div style="position:absolute;left:{{ $m['left'] }}%;top:0;bottom:0;padding-left:5px;border-left:1px solid var(--u-line);white-space:nowrap;">
                <div style="font-weight:500;color:var(--u-ink);">{{ $m['label'] }} <span style="font-weight:400;color:var(--u-muted);">{{ $m['year'] }}</span></div>
                <div style="color:var(--u-muted);font-variant-numeric:tabular-nums;">{{ $m['count'] }}</div>
              </div>
            @endforeach
          </div>

          @foreach (array_reverse(\App\Models\InternProfile::TRACKS, true) as $trackKey => $trackLabel)
            @php
              $trackPeriods = $periods->where('track', $trackKey);
              // shortcut: maksimal 12 baris per program, tambah paginasi jika periode berbeda per 12 bulan melebihi itu
              $shown = $trackPeriods->take(12);
            @endphp
            @continue($user->isIntern() && $trackPeriods->isEmpty())
            <div style="grid-column:1 / -1;display:flex;align-items:baseline;gap:8px;margin-top:8px;padding-bottom:4px;border-bottom:1px solid var(--u-line);">
              <strong style="font-size:12.5px;font-weight:600;color:var(--u-ink);">{{ $trackLabel }}</strong>
              <span style="color:var(--u-muted);">
                {{ $trackPeriods->sum('count') }} peserta{{ $trackKey === 'MAGANGHUB_KEMNAKER' ? ' · ' . $trackPeriods->count() . ' batch' : '' }}
                {{ $trackPeriods->count() > $shown->count() ? '· menampilkan ' . $shown->count() . ' dari ' . $trackPeriods->count() . ' baris' : '' }}
              </span>
            </div>

            @forelse ($shown as $row)
              @php
                $left = $pos($row['start']);
                $width = max(0.8, $pos($row['end']->copy()->addDay()) - $left);
                $barStyle = match ($row['state']) {
                    'Berjalan' => 'background:var(--p-accent);color:var(--p-accent-ink);',
                    'Akan datang' => 'border:2px solid var(--p-accent);box-sizing:border-box;color:var(--u-ink);',
                    default => 'background:color-mix(in oklab, var(--u-muted) 45%, var(--u-fill));color:var(--u-ink);',
                };
                $rangeText = $row['start']->format('d M Y') . ' – ' . $row['end']->format('d M Y');
              @endphp
              <div style="min-width:0;">
                <div style="font-weight:500;color:var(--u-ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $row['label'] }}</div>
                <div style="color:var(--u-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $row['sub'] }}</div>
              </div>
              <div style="position:relative;height:28px;border-radius:6px;background:var(--u-fill);" role="img" aria-label="{{ $row['label'] }}, {{ $row['sub'] }}: {{ $rangeText }}, {{ $row['state'] }}. {{ $row['names'] }}">
                <span title="{{ $row['names'] }} · {{ $rangeText }} · {{ $row['state'] }}" style="position:absolute;left:{{ $left }}%;width:{{ $width }}%;top:4px;bottom:4px;border-radius:4px;padding:0 6px;display:flex;align-items:center;overflow:hidden;white-space:nowrap;font-size:11px;font-variant-numeric:tabular-nums;{{ $barStyle }}">{{ $width >= 16 ? $row['start']->format('d M') . ' – ' . $row['end']->format('d M') : '' }}</span>
                @if ($todayInWindow)
                  <i style="position:absolute;left:{{ $pos($today) }}%;top:0;bottom:0;width:2px;background:var(--db-danger);"></i>
                @endif
              </div>
            @empty
              <div style="grid-column:1 / -1;color:var(--u-muted);padding:4px 0;">Tidak ada jadwal pada rentang ini.</div>
            @endforelse
          @endforeach
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;font-size:12px;color:var(--u-muted);">
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:18px;height:10px;border-radius:3px;background:var(--p-accent);display:inline-block;"></i>Berjalan</span>
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:18px;height:10px;border-radius:3px;border:2px solid var(--p-accent);box-sizing:border-box;display:inline-block;"></i>Akan datang</span>
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:18px;height:10px;border-radius:3px;background:color-mix(in oklab, var(--u-muted) 45%, var(--u-fill));display:inline-block;"></i>Selesai</span>
        <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:2px;height:12px;background:var(--db-danger);display:inline-block;"></i>Hari ini</span>
        <span>Peserta dengan program dan periode yang sama digabung dalam satu batang; arahkan kursor untuk melihat namanya.</span>
      </div>
    </div>
  </div>

  @if ($staff)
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

  <div class="{{ $staff ? 'db-grid-2' : '' }}">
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

    @if ($staff)
    <!-- Diagram 4: Sentimen Evaluasi & Topik Dominan -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Sentimen Evaluasi</h2>
          <div class="db-card__sub">Dari ulasan yang sudah terbuka untuk akun Anda</div>
        </div>
        <span class="ui-chip">{{ $sentimentStats['total'] }} ulasan</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:14px;">
        @php
          $tot = max(1, $sentimentStats['total']);
          $posPct = round(($sentimentStats['positive'] / $tot) * 100);
          $neuPct = round(($sentimentStats['neutral'] / $tot) * 100);
          $negPct = round(($sentimentStats['negative'] / $tot) * 100);
        @endphp

        <div style="display:grid;gap:10px;">
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Positif</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['positive'] }} ({{ $posPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $posPct }}%;background:#16a34a;"></span></div>
          </div>

          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Netral</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['neutral'] }} ({{ $neuPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $neuPct }}%;background:#d97706;"></span></div>
          </div>

          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Perlu Perhatian</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['negative'] }} ({{ $negPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $negPct }}%;background:#dc2626;"></span></div>
          </div>
        </div>

        <div style="border-top:1px solid var(--u-line);padding-top:12px;">
          <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);margin-bottom:8px;">Topik Evaluasi Dominan</div>
          <div style="display:flex;flex-wrap:wrap;gap:6px;">
            @forelse ($sentimentStats['keywords'] as $kw => $cnt)
              <span class="ui-chip">{{ $kw }} · {{ $cnt }}</span>
            @empty
              <span style="font-size:12px;color:var(--u-muted);">Belum ada kata kunci terekam.</span>
            @endforelse
          </div>
        </div>
      </div>
    </div>
    @endif
  </div>
</div>
