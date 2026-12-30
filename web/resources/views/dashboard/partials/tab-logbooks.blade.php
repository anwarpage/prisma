@php
  $me = $user->isIntern() ? $user->internProfile : null;
  $window = $logbookWindow ?? \App\Models\AppSetting::logbookSubmissionWindow();
  $canWriteLogbook = $user->isIntern() && $me && $me->is_current && ! $isLockedIntern && ! $user->needsOnboarding();
  $canExportPdf = $user->isIntern() ? ($me !== null) : $logbookInterns->isNotEmpty();
  $isDualHat = $user->isDualHatMentor();
  $activeScope = $isDualHat ? ($dualHatScope ?? 'all') : 'all';
  $isMineScope = $user->isMentor() || ($isDualHat && $activeScope === 'mine');
  $scopeParam = $isDualHat && $activeScope === 'mine' ? ['scope' => 'mine'] : [];

  $curView = $logbookView ?? ($user->isIntern() ? 'entries' : ($isMineScope ? 'queue' : 'entries'));
  $curStatus = (string) ($logbookFilters['status'] ?? '');
  $curAttendance = (string) ($logbookFilters['attendance'] ?? '');
  $curIntern = (string) ($logbookFilters['intern_id'] ?? '');
  $curQuery = (string) ($logbookFilters['q'] ?? '');

  $logbookFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'logbooks',
      'view' => $curView,
      'month' => $logbookMonth,
      'scope' => $isDualHat && $activeScope === 'mine' ? 'mine' : null,
      'filter_intern' => $curIntern,
      'filter_status' => $curStatus,
      'filter_attendance' => $curAttendance,
      'q' => $curQuery,
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $pendingCount = (int) ($logbookSummary['pending'] ?? 0);
  $ownPendingCount = (int) ($ownPendingLogbookCount ?? 0);
  $approvedCount = (int) ($logbookSummary['approved'] ?? 0);
  $revisionCount = (int) ($logbookSummary['revision'] ?? 0);
  $missingCount = (int) ($missingTodayCount ?? 0);
  $todayPayload = $todayLogbook ? $todayLogbook->payload($user) : null;
  $hasActiveFilters = $curStatus !== '' || $curAttendance !== '' || $curIntern !== '' || $curQuery !== '';

  // Bulan prev / today / next untuk stepper Kalender
  [$calYear, $calMonth] = array_map('intval', explode('-', $logbookMonth));
  $calBaseDate = \Carbon\Carbon::create($calYear, $calMonth, 1);
  $prevMonthVal = $calBaseDate->copy()->subMonth()->format('Y-m');
  $nextMonthVal = $calBaseDate->copy()->addMonth()->format('Y-m');
  $todayMonthVal = now()->format('Y-m');

  // Side-Nav Khusus Staff (ringkas, bebas duplikasi — Dual-Hat memakai switcher di header)
  $logbookNavGroups = [];
  if (! $user->isIntern()) {
      $navItems = [];

      if ($user->canMentor() && ($user->isMentor() || $activeScope === 'mine')) {
          $navItems[] = [
              'label' => 'Perlu Verifikasi',
              'icon' => 'clipboard-check',
              'href' => route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'queue', 'month' => $logbookMonth], $scopeParam)),
              'active' => $curView === 'queue',
              'count' => $ownPendingCount > 0 ? $ownPendingCount : null,
          ];
      }

      $navItems[] = [
          'label' => 'Daftar Harian',
          'icon' => 'list',
          'href' => route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'entries', 'month' => $logbookMonth], $scopeParam)),
          'active' => in_array($curView, ['entries', 'my_entries'], true),
          'count' => null,
      ];
      $navItems[] = [
          'label' => 'Kalender',
          'icon' => 'calendar',
          'href' => route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'calendar', 'month' => $logbookMonth], $scopeParam, $curIntern !== '' ? ['filter_intern' => $curIntern] : [])),
          'active' => $curView === 'calendar',
          'count' => null,
      ];
      $navItems[] = [
          'label' => 'Rekap Peserta',
          'icon' => 'users',
          'href' => route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'summary', 'month' => $logbookMonth], $scopeParam)),
          'active' => $curView === 'summary',
          'count' => null,
      ];
      $navItems[] = [
          'label' => 'Belum Mengisi',
          'icon' => 'clock',
          'href' => route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'missing', 'month' => $logbookMonth], $scopeParam)),
          'active' => $curView === 'missing',
          'count' => $missingCount > 0 ? $missingCount : null,
      ];

      $logbookNavGroups[] = [
          'label' => $isMineScope ? 'Bimbingan Saya' : 'Pemantauan Kantor',
          'items' => $navItems,
      ];
  }

  $calendarIntern = $user->isIntern()
      ? $me
      : ($curIntern !== '' ? $logbookInterns->firstWhere('id', (int) $curIntern) : null);
@endphp

<div class="{{ $user->isIntern() ? '' : 'db-settings-wrap' }}" style="{{ $user->isIntern() ? 'display:grid;gap:18px;' : '' }}">
  <div class="db-page-head" style="{{ $user->isIntern() ? '' : 'margin:0;' }}">
    <div>
      <h1>Logbook Harian</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Periode <strong>{{ $logbookMonthLabel }}</strong>
        @if ($user->isIntern())
          · Catatan kehadiran dan aktivitas kerja harian Anda
        @elseif ($isMineScope)
          · Verifikasi logbook harian peserta bimbingan Anda
        @else
          · Pemantauan kehadiran, verifikasi, dan rekap bulanan peserta magang
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($isDualHat)
        <nav class="db-seg-nav" aria-label="Cakupan Dual-Hat">
          <a
            href="{{ route('dashboard', ['tab' => 'logbooks', 'view' => $curView === 'queue' ? 'entries' : $curView, 'month' => $logbookMonth, 'scope' => 'all']) }}"
            class="{{ $activeScope === 'all' ? 'is-active' : '' }}"
          >Semua Kantor</a>
          <a
            href="{{ route('dashboard', ['tab' => 'logbooks', 'view' => $curView === 'entries' ? 'queue' : $curView, 'month' => $logbookMonth, 'scope' => 'mine']) }}"
            class="{{ $activeScope === 'mine' ? 'is-active' : '' }}"
          >
            Bimbingan Saya
            @if ($ownPendingCount > 0)
              <span class="db-seg-badge">{{ $ownPendingCount }}</span>
            @endif
          </a>
        </nav>
      @endif

      @unless ($isLockedIntern)
        @php $logbooksAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['logbooks.analytics'] ?? false); @endphp
        <button
          type="button"
          class="db-analytics-btn {{ $logbooksAnalyticsOn ? 'is-active' : '' }}"
          data-analytics-toggle-btn="logbooks"
          aria-pressed="{{ $logbooksAnalyticsOn ? 'true' : 'false' }}"
          title="Tampilkan atau sembunyikan kartu ringkasan angka dan grafik logbook"
          onclick="togglePageAnalytics('logbooks', this)"
        >
          <x-ui.icon name="bar-chart-2" size="15" />
          <span>Analitik</span>
        </button>
      @endunless

      @if ($canExportPdf)
        <button type="button" onclick="openLogbookExportModal()" class="db-btn">
          <x-ui.icon name="download" size="16" />
          <span>Unduh PDF</span>
        </button>
      @endif

      @if ($canWriteLogbook)
        <button
          type="button"
          onclick="openLogbookFormModal(null)"
          class="db-btn db-btn--primary"
          @if (! $window['is_open']) disabled title="Pengisian dibuka pukul {{ $window['open'] }}–{{ $window['close'] }} WITA" @endif
        >
          <x-ui.icon name="plus" size="16" />
          <span>{{ $todayLogbook ? 'Catat Tanggal Lain' : 'Isi Logbook Hari Ini' }}</span>
        </button>
      @endif
    </div>
  </div>

  @if (! $user->isIntern())
    <div class="db-settings-shell">
      <aside class="db-settings-nav" aria-label="Tampilan logbook harian">
        @foreach ($logbookNavGroups as $group)
          <div class="db-settings-nav__group">
            <div class="db-settings-nav__label">{{ $group['label'] }}</div>
            @foreach ($group['items'] as $navItem)
              <a
                href="{{ $navItem['href'] }}"
                class="db-settings-nav__item {{ $navItem['active'] ? 'is-active' : '' }}"
                @if ($navItem['active']) aria-current="page" @endif
              >
                <x-ui.icon :name="$navItem['icon']" size="16" />
                <span>{{ $navItem['label'] }}</span>
                @if ($navItem['count'] !== null)
                  <span class="db-settings-nav__count">{{ $navItem['count'] }}</span>
                @endif
              </a>
            @endforeach
          </div>
        @endforeach
      </aside>

      <div class="db-settings-panel" style="display:grid;gap:16px;min-width:0;">
  @endif

  {{-- Banner Jendela Pengisian Tutup (Khusus Peserta bila Admin membatasi jam buka-tutup) --}}
  @if ($canWriteLogbook && ! $window['is_open'])
    <div class="db-banner db-banner--info" role="status">
      <span>
        <strong>Pengisian sementara ditutup:</strong> Pengisian logbook harian baru dibuka pukul <strong>{{ $window['open'] }}–{{ $window['close'] }} WITA</strong> (saat ini pukul {{ $window['current_time'] }} WITA). Entri berstatus revisi tetap dapat diperbarui kapan saja.
      </span>
    </div>
  @endif

  {{-- Banner Peringatan Revisi (Khusus Peserta) --}}
  @if ($user->isIntern() && $revisionCount > 0)
    <div class="db-banner db-banner--warn" role="alert" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
      <span>
        <strong>{{ $revisionCount }} logbook perlu direvisi:</strong> Pembimbing memberikan catatan perbaikan pada {{ $revisionCount }} entri bulan {{ $logbookMonthLabel }}.
      </span>
      @if ($curStatus !== 'REVISION')
        <a href="{{ route('dashboard', $logbookFilterParams(['view' => 'entries', 'filter_status' => 'REVISION'])) }}" class="db-btn db-btn--sm">Lihat Revisi</a>
      @endif
    </div>
  @endif

  {{-- Status Hari Ini (Ringkas, tanpa menduplikasi CTA primer header) --}}
  @if ($user->isIntern() && $me)
    @php
      $todayBorderColor = match (true) {
          $todayLogbook && $todayLogbook->approval_status === 'REVISION' => 'color-mix(in oklab, var(--db-danger) 45%, var(--u-line))',
          $todayLogbook !== null => 'color-mix(in oklab, var(--bps-green) 40%, var(--u-line))',
          default => 'color-mix(in oklab, #d97706 45%, var(--u-line))',
      };
    @endphp
    <div class="db-card" id="todayLogbookStatusCard" data-inbox-target="today_logbook" style="border-color: {{ $todayBorderColor }};">
      <div class="db-card__body" style="display:grid;gap:10px;padding:14px 18px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
          <div style="display:grid;gap:4px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              <strong style="font-size:13.5px;color:var(--p-heading);">Hari Ini · {{ now()->locale('id')->translatedFormat('l, d F Y') }}</strong>
              @if ($todayLogbook)
                <span class="ui-chip {{ $todayLogbook->attendance_tone }}"><span class="ui-dot"></span>{{ $todayLogbook->attendance_label }}</span>
                <span class="ui-chip {{ $todayLogbook->approval_tone }}">{{ $todayLogbook->approval_label }}</span>
              @elseif ($canWriteLogbook)
                <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Belum Mengisi</span>
              @else
                <span class="ui-chip">Mode Arsip</span>
              @endif
            </div>
            <div style="font-size:12.5px;color:var(--u-muted);">
              @if ($todayLogbook)
                <strong style="color:var(--p-body);">{{ $todayLogbook->activity_title }}</strong>
                @if ($todayLogbook->check_in_time)
                  · {{ $todayLogbook->check_in_time }}{{ $todayLogbook->check_out_time ? '–' . $todayLogbook->check_out_time : '' }} WITA
                @endif
              @elseif ($canWriteLogbook)
                Jam pengisian hari ini {{ $window['is_all_day'] ? 'terbuka sepanjang hari' : 'pukul ' . $window['open'] . '–' . $window['close'] . ' WITA' }} · Toleransi isi susulan H+{{ $window['grace_days'] }} hari.
              @else
                Masa magang selesai. Anda tetap dapat melihat riwayat catatan dan mengunduh rekap PDF bulanan.
              @endif
            </div>
          </div>

          @if ($todayPayload)
            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              <button type="button" onclick="openLogbookDetailModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--sm">Lihat Detail</button>
              @if ($canWriteLogbook && $todayLogbook->approval_status === 'REVISION')
                <button type="button" onclick="openLogbookFormModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--danger db-btn--sm">Revisi</button>
              @elseif ($canWriteLogbook && $todayLogbook->approval_status !== 'APPROVED')
                <button type="button" onclick="openLogbookFormModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--sm">Edit</button>
              @endif
            </div>
          @endif
        </div>

        @if ($todayLogbook && $todayLogbook->approval_status === 'REVISION' && $todayLogbook->mentor_note)
          <div class="db-log-rev-box">
            <div class="db-log-rev-box__title">Catatan Revisi Pembimbing</div>
            <div>{{ $todayLogbook->mentor_note }}</div>
          </div>
        @endif
      </div>
    </div>
  @endif

  {{-- Panel Analitik Collapsible (Kartu Metrik Reusable + Grafik, dikontrol 1 tombol Analitik) --}}
  <div data-prisma-swap="body" style="display:grid;gap:16px;">
    @include('dashboard.partials.analytics-logbooks')

    {{-- Filter Toolbar (Kontekstual, Single Source of Truth) --}}
    @if ($curView !== 'missing')
      <div class="db-toolbar">
        <div class="db-toolbar__group">
          @if ($user->isIntern())
            <nav class="db-seg-nav" aria-label="Mode tampilan logbook">
              <a href="{{ route('dashboard', $logbookFilterParams(['view' => 'entries'])) }}" class="{{ $curView === 'entries' ? 'is-active' : '' }}">Daftar</a>
              <a href="{{ route('dashboard', $logbookFilterParams(['view' => 'calendar', 'filter_status' => '', 'filter_attendance' => '', 'q' => ''])) }}" class="{{ $curView === 'calendar' ? 'is-active' : '' }}">Kalender</a>
            </nav>
          @endif

          @if ($curView !== 'calendar')
            <input
              type="month"
              id="logbookMonthPicker"
              value="{{ $logbookMonth }}"
              onchange="applyLogbookFilters()"
              class="db-input"
              style="width:auto;height:34px;font-size:12.5px;"
              aria-label="Pilih bulan logbook"
            >
          @else
            <input type="hidden" id="logbookMonthPicker" value="{{ $logbookMonth }}">
          @endif

          @if (! $user->isIntern() && in_array($curView, ['entries', 'my_entries', 'queue', 'summary', 'calendar'], true))
            <span data-prisma-swap="intern-filter" style="display:contents;">
            <select id="logbookInternFilter" class="db-select" style="width:auto;max-width:210px;height:34px;" onchange="applyLogbookFilters()" aria-label="Filter peserta logbook">
              @if ($curView !== 'calendar')
                <option value="">Semua Peserta ({{ $logbookInterns->count() }})</option>
              @endif
              @foreach ($logbookInterns as $li)
                <option value="{{ $li->id }}" @selected($curIntern === (string) $li->id)>
                  {{ $li->user?->name }}{{ $user->isMentor() && $li->mentor_id !== $user->mentorProfile?->id ? ' (Riwayat)' : '' }}
                </option>
              @endforeach
            </select>
            </span>
          @endif

          @if (in_array($curView, ['entries', 'my_entries'], true))
            <select id="logbookStatusFilter" class="db-select" style="width:auto;height:34px;" onchange="applyLogbookFilters()" aria-label="Filter status verifikasi">
              <option value="">Semua Verifikasi</option>
              <option value="PENDING" @selected($curStatus === 'PENDING')>Menunggu ({{ $pendingCount }})</option>
              <option value="APPROVED" @selected($curStatus === 'APPROVED')>Disetujui ({{ $approvedCount }})</option>
              <option value="REVISION" @selected($curStatus === 'REVISION')>Revisi ({{ $revisionCount }})</option>
            </select>
          @endif

          @if (in_array($curView, ['entries', 'my_entries', 'queue'], true))
            <select id="logbookAttendanceFilter" class="db-select" style="width:auto;height:34px;" onchange="applyLogbookFilters()" aria-label="Filter status kehadiran">
              <option value="">Semua Kehadiran</option>
              @foreach (\App\Models\DailyLogbook::ATTENDANCE_STATUSES as $attKey => $attLabel)
                <option value="{{ $attKey }}" @selected($curAttendance === $attKey)>{{ $attLabel }}</option>
              @endforeach
            </select>
          @endif

          @if ($hasActiveFilters && $curView !== 'calendar')
            <a href="{{ route('dashboard', array_merge(['tab' => 'logbooks', 'view' => $curView, 'month' => $logbookMonth], $scopeParam)) }}" class="db-btn db-btn--ghost db-btn--sm" title="Hapus semua filter">
              <x-ui.icon name="rotate-ccw" size="13" />
              <span>Reset</span>
            </a>
          @endif
        </div>

        @if ($curView !== 'calendar')
          <div class="db-toolbar__group">
            <form onsubmit="event.preventDefault(); applyLogbookFilters();" class="db-local-search" aria-label="Cari aktivitas atau peserta">
              <x-ui.icon name="search" size="16" />
              <input
                type="search"
                id="logbookServerSearch"
                value="{{ $curQuery }}"
                placeholder="{{ $curView === 'summary' ? 'Cari peserta atau institusi...' : 'Cari kegiatan atau peserta...' }}"
                autocomplete="off"
                oninput="scheduleLogbookSearch()"
              >
            </form>
          </div>
        @endif
      </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- VIEW A: BELUM MENGISI HARI INI (STAFF — ATOMIC COLUMNS)               --}}
    {{-- ===================================================================== --}}
    @if ($curView === 'missing' && ! $user->isIntern())
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Belum Mengisi Hari Ini · {{ now()->locale('id')->translatedFormat('l, d F Y') }}</h2>
            <div class="db-card__sub">
              @if ($missingCount > 0)
                {{ $missingCount }} peserta magang aktif belum mengirimkan logbook harian hari ini.
              @else
                Seluruh peserta magang aktif sudah mengisi logbook harian hari ini.
              @endif
            </div>
          </div>
          <span class="ui-chip {{ $missingCount > 0 ? 'ui-chip--warn' : 'ui-chip--ok' }}">
            <span class="ui-dot"></span>{{ $missingCount > 0 ? $missingCount . ' Belum Mengisi' : 'Lengkap' }}
          </span>
        </div>

        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Peserta</th>
                <th style="width:170px;">Divisi</th>
                <th style="width:180px;">Pembimbing</th>
                <th style="width:155px;">Masa Magang</th>
                <th style="text-align:right;width:110px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($missingTodayInterns as $mi)
                <tr>
                  <td>
                    <a
                      href="{{ route('dashboard.interns.show', ['intern' => $mi->id, 'section' => 'logbooks']) }}"
                      style="font-weight:600;color:var(--p-accent);text-decoration:none;"
                      title="{{ $mi->institution?->canonical_name ?? '' }}"
                    >{{ $mi->user?->name ?? '-' }}</a>
                  </td>
                  <td style="font-size:13px;color:var(--p-body);">{{ $mi->mentor?->division_name ?? 'Belum ditempatkan' }}</td>
                  <td style="font-size:13px;color:var(--u-muted);">{{ $mi->mentor?->user?->name ?? '—' }}</td>
                  <td style="font-size:12.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;white-space:nowrap;">
                    {{ $mi->start_date?->format('d M') }} – {{ $mi->end_date?->format('d M Y') }}
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <a href="{{ route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'calendar', 'month' => $logbookMonth, 'filter_intern' => $mi->id], $scopeParam)) }}" class="db-btn db-btn--ghost db-btn--sm">Kalender</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" style="text-align:center;padding:36px 20px;color:var(--u-muted);">
                    Semua peserta magang aktif sudah mengisi logbook harian hari ini.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    {{-- ===================================================================== --}}
    {{-- VIEW B: REKAP PER PESERTA (STAFF — ATOMIC NUMERIC COLUMNS)            --}}
    {{-- ===================================================================== --}}
    @elseif ($curView === 'summary' && ! $user->isIntern())
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Rekap Logbook per Peserta · {{ $logbookMonthLabel }}</h2>
            <div class="db-card__sub">Ringkasan kehadiran, hari kerja terlewat, dan tingkat verifikasi bulanan.</div>
          </div>
        </div>

        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Peserta</th>
                <th style="width:78px;text-align:right;">Hadir</th>
                <th style="width:82px;text-align:right;">DL/WFH</th>
                <th style="width:88px;text-align:right;">Izin/Sakit</th>
                <th style="width:88px;text-align:right;">Terlewat</th>
                <th style="width:128px;text-align:right;">Terverifikasi</th>
                <th style="text-align:right;width:136px;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($logbookInternSummaries as $row)
                @php
                  $ip = $row->intern;
                  $izinSakit = $row->izin + $row->sakit;
                @endphp
                <tr>
                  <td>
                    <a
                      href="{{ route('dashboard.interns.show', ['intern' => $ip->id, 'section' => 'logbooks', 'month' => $logbookMonth]) }}"
                      style="font-weight:600;color:var(--p-accent);text-decoration:none;"
                      title="{{ $ip->institution?->canonical_name ?? '' }}{{ $ip->mentor?->user?->name ? ' · ' . $ip->mentor->user->name : '' }}"
                    >{{ $ip->user?->name ?? '-' }}</a>
                  </td>
                  <td style="text-align:right;font-variant-numeric:tabular-nums;font-weight:600;color:var(--p-heading);">{{ $row->hadir }}</td>
                  <td style="text-align:right;font-variant-numeric:tabular-nums;color:{{ $row->dinas_luar > 0 ? 'var(--p-heading)' : 'var(--u-faint)' }};">{{ $row->dinas_luar }}</td>
                  <td style="text-align:right;font-variant-numeric:tabular-nums;color:{{ $izinSakit > 0 ? 'var(--p-heading)' : 'var(--u-faint)' }};">{{ $izinSakit }}</td>
                  <td style="text-align:right;font-variant-numeric:tabular-nums;">
                    @if ($row->missed_workdays > 0)
                      <span class="ui-chip ui-chip--warn" style="font-size:11px;">{{ $row->missed_workdays }} hr</span>
                    @else
                      <span style="color:var(--u-faint);">0</span>
                    @endif
                  </td>
                  <td style="text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap;" title="{{ $row->pending }} menunggu · {{ $row->revision }} revisi">
                    <strong style="color:var(--p-heading);">{{ $row->approved }}/{{ $row->total }}</strong>
                    <span style="color:var(--u-muted);font-size:12px;">({{ $row->approval_rate }}%)</span>
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <div style="display:inline-flex;align-items:center;gap:4px;">
                      <a href="{{ route('dashboard', array_merge(['tab' => 'logbooks', 'view' => 'calendar', 'month' => $logbookMonth, 'filter_intern' => $ip->id], $scopeParam)) }}" class="db-btn db-btn--ghost db-btn--sm">Kalender</a>
                      <a href="{{ route('dashboard.logbooks.pdf', ['intern_id' => $ip->id, 'month' => $logbookMonth]) }}" data-no-pjax class="db-btn db-btn--sm" title="Unduh PDF Bulanan">PDF</a>
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="7" style="text-align:center;padding:36px 20px;color:var(--u-muted);">
                    Tidak ada data peserta yang sesuai dengan filter pada bulan {{ $logbookMonthLabel }}.
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

    {{-- ===================================================================== --}}
    {{-- VIEW C: KALENDER BULANAN (REUSABLE WELL-MADE CALENDAR)                --}}
    {{-- ===================================================================== --}}
    @elseif ($curView === 'calendar')
      @if (! $user->isIntern() && ! $calendarIntern)
        <div class="db-card">
          <div class="db-empty">Belum ada peserta yang dapat ditampilkan kalendernya.</div>
        </div>
      @else
        <x-db.logbook-calendar
          :month="$logbookMonth"
          :month-label="$logbookMonthLabel"
          :dates-map="$internMonthDatesMap ?? []"
          :intern="$calendarIntern"
          :can-write="$canWriteLogbook"
          :window="$window"
          :prev-url="route('dashboard', $logbookFilterParams(['view' => 'calendar', 'month' => $prevMonthVal]))"
          :today-url="route('dashboard', $logbookFilterParams(['view' => 'calendar', 'month' => $todayMonthVal]))"
          :next-url="route('dashboard', $logbookFilterParams(['view' => 'calendar', 'month' => $nextMonthVal]))"
        />
      @endif

    {{-- ===================================================================== --}}
    {{-- VIEW D: DAFTAR HARIAN / PERLU VERIFIKASI                              --}}
    {{-- ===================================================================== --}}
    @else
      @php
        $canSelectiveApprove = $user->canMentor()
            && in_array($curView, ['queue', 'my_entries', 'entries'], true)
            && (! $isDualHat || $activeScope === 'mine' || in_array($curView, ['queue', 'my_entries'], true));
      @endphp

      {{-- Selective Bulk Approve Action Bar (hanya untuk entri reguler yang dicentang mentor) --}}
      @if ($canSelectiveApprove)
        <form id="logbookSelectiveBulkForm" action="{{ route('dashboard.logbooks.bulk-approve') }}" method="POST" class="db-log-bulk-bar" style="display:none;">
          @csrf
          <input type="hidden" name="month" value="{{ $logbookMonth }}">
          <input type="hidden" name="view" value="{{ $curView }}">
          @if ($curIntern !== '')
            <input type="hidden" name="intern_id" value="{{ $curIntern }}">
          @endif
          <div id="logbookSelectiveHiddenInputs"></div>
          <div style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--p-heading);">
            <span id="logbookSelectedCount">0</span> logbook reguler dipilih
          </div>
          <div style="display:flex;align-items:center;gap:8px;">
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="clearLogbookChecks()">Batal Pilih</button>
            <button type="submit" class="db-btn db-btn--primary db-btn--sm">
              <x-ui.icon name="check" size="14" />
              <span>Setujui Terpilih</span>
            </button>
          </div>
        </form>
      @endif

      <div class="db-card">
        <x-db.logbook-table
          :entries="$logbooks"
          :user="$user"
          :show-intern="! $user->isIntern()"
          :selectable="$canSelectiveApprove"
          :month="$logbookMonth"
          :month-label="$logbookMonthLabel"
          :filter-intern="$curIntern"
          :active-view="$curView"
          :can-write="$canWriteLogbook"
          :empty-title="$curView === 'queue'
              ? 'Tidak ada logbook bimbingan yang menunggu verifikasi pada bulan ' . $logbookMonthLabel . '.'
              : ($hasActiveFilters ? 'Tidak ada catatan logbook yang cocok dengan filter aktif pada bulan ' . $logbookMonthLabel . '.' : null)"
          :empty-action-url="$hasActiveFilters ? route('dashboard', array_merge(['tab' => 'logbooks', 'view' => $curView, 'month' => $logbookMonth], $scopeParam)) : null"
          :empty-action-label="$hasActiveFilters ? 'Reset Semua Filter' : null"
        />

        @if ($logbooks instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $logbooks->total() > 0)
          @include('dashboard.partials.pager', ['paginator' => $logbooks])
        @endif
      </div>
    @endif
  </div>

  @if (! $user->isIntern())
      </div>
    </div>
  @endif
</div>

<script>
  (function () {
    window.__prismaInternDatesMap = @json($internMonthDatesMap ?? []);
    window.__prismaLogbookInternMonthsMap = @json($logbookInternMonthsMap ?? []);

    let searchTimer = null;
    window.scheduleLogbookSearch = function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () {
        window.applyLogbookFilters();
      }, 360);
    };

    window.applyLogbookFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'logbooks');
      const curView = @json($curView);
      if (curView) url.searchParams.set('view', curView);
      const activeScope = @json($isDualHat && $activeScope === 'mine' ? 'mine' : '');
      if (activeScope) url.searchParams.set('scope', activeScope);

      const monthVal = document.getElementById('logbookMonthPicker')?.value || @json($logbookMonth);
      const internVal = document.getElementById('logbookInternFilter')?.value || '';
      const statusVal = document.getElementById('logbookStatusFilter')?.value || '';
      const attVal = document.getElementById('logbookAttendanceFilter')?.value || '';
      const qVal = (document.getElementById('logbookServerSearch')?.value || '').trim();

      if (monthVal) url.searchParams.set('month', monthVal);
      if (internVal) url.searchParams.set('filter_intern', internVal);
      if (statusVal) url.searchParams.set('filter_status', statusVal);
      if (attVal) url.searchParams.set('filter_attendance', attVal);
      if (qVal) url.searchParams.set('q', qVal);

      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'logbooks' });
      } else {
        window.location.href = url.toString();
      }
    };

    window.toggleAllLogbookChecks = function (master) {
      document.querySelectorAll('.js-logbook-check').forEach(function (cb) {
        cb.checked = master.checked;
      });
      window.syncLogbookBulkBar();
    };

    window.clearLogbookChecks = function () {
      const master = document.getElementById('logbookSelectAll');
      if (master) master.checked = false;
      document.querySelectorAll('.js-logbook-check').forEach(function (cb) {
        cb.checked = false;
      });
      window.syncLogbookBulkBar();
    };

    window.syncLogbookBulkBar = function () {
      const bar = document.getElementById('logbookSelectiveBulkForm');
      if (!bar) return;
      const checked = Array.from(document.querySelectorAll('.js-logbook-check:checked'));
      const countEl = document.getElementById('logbookSelectedCount');
      const hiddenWrap = document.getElementById('logbookSelectiveHiddenInputs');
      if (countEl) countEl.textContent = String(checked.length);
      if (hiddenWrap) {
        hiddenWrap.innerHTML = checked
          .map(function (cb) {
            return '<input type="hidden" name="logbook_ids[]" value="' + cb.value.replace(/[^0-9]/g, '') + '">';
          })
          .join('');
      }
      bar.style.display = checked.length > 0 ? 'flex' : 'none';
    };

    window.openLogbookFormModalForDate = function (dateStr) {
      if (typeof openLogbookFormModal !== 'function') return;
      openLogbookFormModal(null);
      const dateEl = document.getElementById('logDateInput');
      if (dateEl && dateStr) {
        dateEl.value = dateStr;
        if (typeof checkLogbookDateDuplicate === 'function') {
          checkLogbookDateDuplicate();
        }
        if (typeof syncLogbookLateFields === 'function') {
          syncLogbookLateFields();
        }
      }
    };
  })();
</script>
