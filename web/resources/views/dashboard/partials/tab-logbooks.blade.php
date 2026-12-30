@php
  $me = $user->isIntern() ? $user->internProfile : null;
  $canWriteLogbook = $user->isIntern() && $me && $me->is_current && ! $isLockedIntern && ! $user->needsOnboarding();
  $selectedInternId = $user->isIntern() ? ($me?->id ?? '') : ($logbookFilters['intern_id'] ?? '');
  $canExportPdf = $user->isIntern() ? ($me !== null) : $logbookInterns->isNotEmpty();

  $logbookFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'logbooks',
      'month' => $logbookMonth,
      'filter_intern' => $logbookFilters['intern_id'] ?? '',
      'filter_status' => $logbookFilters['status'] ?? '',
      'scope' => ($dualHatScope ?? 'all') === 'mine' ? 'mine' : '',
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $pendingCount = (int) ($logbookSummary['pending'] ?? 0);
  $ownPendingCount = (int) ($ownPendingLogbookCount ?? 0);
  $approvedCount = (int) ($logbookSummary['approved'] ?? 0);
  $revisionCount = (int) ($logbookSummary['revision'] ?? 0);
  $hadirCount = (int) ($logbookSummary['hadir'] ?? 0);
  $totalCount = (int) ($logbookSummary['total'] ?? 0);
  $todayPayload = $todayLogbook ? $todayLogbook->payload($user) : null;
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Absen &amp; Logbook Harian</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Periode <strong>{{ $logbookMonthLabel }}</strong>
        @if ($user->isMentor())
          · Hanya menampilkan peserta yang sedang atau pernah Anda bimbing
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($user->isDualHatMentor())
        <nav class="db-seg-nav" aria-label="Cakupan logbook">
          <a href="{{ route('dashboard', ['tab' => 'logbooks', 'month' => $logbookMonth, 'scope' => 'all']) }}" class="{{ ($dualHatScope ?? 'all') === 'all' ? 'is-active' : '' }}">Semua Kantor</a>
          <a href="{{ route('dashboard', ['tab' => 'logbooks', 'month' => $logbookMonth, 'scope' => 'mine']) }}" class="{{ ($dualHatScope ?? 'all') === 'mine' ? 'is-active' : '' }}">Bimbingan Saya</a>
        </nav>
      @endif
      @if ($canExportPdf)
        <button type="button" onclick="openLogbookExportModal()" class="db-btn">
          <x-ui.icon name="download" size="16" />
          <span>Unduh PDF</span>
        </button>
      @endif

      <span data-prisma-swap="bulk-approve" style="display:contents;">
      @if ($user->canMentor() && $ownPendingCount > 0)
        <form action="{{ route('dashboard.logbooks.bulk-approve') }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Setujui semua ' . $ownPendingCount . ' logbook peserta bimbingan Anda yang menunggu verifikasi pada bulan ' . $logbookMonthLabel . '?') }}, false)">
          @csrf
          <input type="hidden" name="month" value="{{ $logbookMonth }}">
          @if ($logbookFilters['intern_id'])
            <input type="hidden" name="intern_id" value="{{ $logbookFilters['intern_id'] }}">
          @endif
          <button type="submit" class="db-btn db-btn--primary">
            <x-ui.icon name="check" size="16" />
            <span>Setujui Semua ({{ $ownPendingCount }})</span>
          </button>
        </form>
      @endif
      </span>

      @if ($canWriteLogbook)
        <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary">
          <x-ui.icon name="plus" size="16" />
          <span>{{ $todayLogbook ? 'Catat Tanggal Lain' : 'Absen & Isi Logbook Hari Ini' }}</span>
        </button>
      @endif
    </div>
  </div>

  <!-- Banner Peringatan Revisi (Khusus Peserta jika ada logbook berstatus Perlu Revisi pada bulan ini) -->
  @if ($user->isIntern() && $revisionCount > 0)
    <div class="db-banner db-banner--warn" role="alert" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
      <span>
        <strong>{{ $revisionCount }} logbook perlu direvisi:</strong> Pembimbing memberikan catatan perbaikan pada {{ $revisionCount }} entri bulan {{ $logbookMonthLabel }}. Periksa detail dan kirim ulang revisinya.
      </span>
      @if (($logbookFilters['status'] ?? '') !== 'REVISION')
        <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => 'REVISION'])) }}" class="db-btn db-btn--sm">Lihat yang Perlu Revisi</a>
      @endif
    </div>
  @endif

  <!-- Status Absen Hari Ini (Khusus Peserta Magang) -->
  @if ($user->isIntern() && $me)
    @php
      $todayBorderColor = match (true) {
          $todayLogbook && $todayLogbook->approval_status === 'REVISION' => 'color-mix(in oklab, var(--db-danger) 45%, var(--u-line))',
          $todayLogbook !== null => 'color-mix(in oklab, var(--bps-green) 40%, var(--u-line))',
          default => 'color-mix(in oklab, #d97706 45%, var(--u-line))',
      };
    @endphp
    <div class="db-card" id="todayLogbookStatusCard" data-inbox-target="today_logbook" style="border-color: {{ $todayBorderColor }};">
      <div class="db-card__body" style="display:grid;gap:12px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
          <div style="display:grid;gap:4px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              <strong style="font-size:14px;color:var(--p-heading);">Status Hari Ini · {{ now()->locale('id')->translatedFormat('l, d F Y') }}</strong>
              @if ($todayLogbook)
                <span class="ui-chip {{ $todayLogbook->attendance_tone }}"><span class="ui-dot"></span>{{ $todayLogbook->attendance_label }}</span>
                <span class="ui-chip {{ $todayLogbook->approval_tone }}">{{ $todayLogbook->approval_label }}</span>
              @elseif ($canWriteLogbook)
                <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Belum Absen Hari Ini</span>
              @else
                <span class="ui-chip">Mode Arsip</span>
              @endif
            </div>
            <div style="font-size:13px;color:var(--u-muted);">
              @if ($todayLogbook)
                <strong>{{ $todayLogbook->activity_title }}</strong>
                @if ($todayLogbook->check_in_time)
                  · Pukul {{ $todayLogbook->check_in_time }}{{ $todayLogbook->check_out_time ? '–' . $todayLogbook->check_out_time : '' }}
                @endif
              @elseif ($canWriteLogbook)
                Catat kehadiran dan uraian pekerjaan Anda hari ini agar pembimbing dapat memverifikasi dan rekap PDF bulanan lengkap.
              @else
                Masa magang selesai. Anda tetap dapat membuka detail catatan dan mengunduh rekap PDF logbook per bulan.
              @endif
            </div>
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:8px;">
            @if ($todayPayload)
              <button type="button" onclick="openLogbookDetailModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--sm">Lihat Detail</button>
            @endif
            @if ($canWriteLogbook)
              @if ($todayPayload && $todayLogbook->approval_status === 'REVISION')
                <button type="button" onclick="openLogbookFormModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--danger db-btn--sm">Revisi Hari Ini</button>
              @elseif ($todayPayload && $todayLogbook->approval_status !== 'APPROVED')
                <button type="button" onclick="openLogbookFormModal({{ Js::from($todayPayload) }})" class="db-btn db-btn--sm">Edit Hari Ini</button>
              @elseif (! $todayLogbook)
                <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary db-btn--sm">Isi Absen &amp; Logbook Sekarang</button>
              @endif
            @endif
          </div>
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

  <!-- KPI Strip Bulanan (Metrik Tunggal, Jelas, Tidak Ambigu) -->
  <section class="db-stat-strip" data-prisma-swap="kpi" aria-label="Ringkasan absen dan logbook bulanan">
    <div class="db-stat">
      <div class="db-stat__label">Total Catatan</div>
      <div class="db-stat__val">{{ $totalCount }}</div>
      <div class="db-stat__meta">Entri pada {{ $logbookMonthLabel }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Hadir</div>
      <div class="db-stat__val">{{ $hadirCount }}</div>
      <div class="db-stat__meta">Kehadiran pada {{ $logbookMonthLabel }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Menunggu Verifikasi</div>
      <div class="db-stat__val">{{ $pendingCount }}</div>
      <div class="db-stat__meta">Menunggu tinjauan pembimbing</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Disetujui</div>
      <div class="db-stat__val">{{ $approvedCount }}</div>
      <div class="db-stat__meta">Siap untuk rekap PDF bulanan</div>
    </div>
  </section>

  <!-- Filter Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav class="db-seg-nav" aria-label="Filter status verifikasi logbook">
        <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => ''])) }}" class="{{ ($logbookFilters['status'] ?? '') === '' ? 'is-active' : '' }}">Semua ({{ $totalCount }})</a>
        <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => 'PENDING'])) }}" class="{{ ($logbookFilters['status'] ?? '') === 'PENDING' ? 'is-active' : '' }}">Menunggu ({{ $pendingCount }})</a>
        <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => 'APPROVED'])) }}" class="{{ ($logbookFilters['status'] ?? '') === 'APPROVED' ? 'is-active' : '' }}">Disetujui ({{ $approvedCount }})</a>
        <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => 'REVISION'])) }}" class="{{ ($logbookFilters['status'] ?? '') === 'REVISION' ? 'is-active' : '' }}">Revisi ({{ $revisionCount }})</a>
      </nav>

      <input
        type="month"
        id="logbookMonthPicker"
        value="{{ $logbookMonth }}"
        onchange="applyLogbookFilters()"
        class="db-input"
        style="width:auto;height:34px;font-size:12.5px;"
        aria-label="Pilih bulan logbook"
      >

      @unless ($user->isIntern())
        <span data-prisma-swap="intern-filter" style="display:contents;">
        <select id="logbookInternFilter" class="db-select" style="width:auto;min-width:190px;height:34px;" onchange="applyLogbookFilters()" aria-label="Filter peserta logbook">
          <option value="">Semua Peserta ({{ $logbookInterns->count() }})</option>
          @foreach ($logbookInterns as $li)
            <option value="{{ $li->id }}" @selected(($logbookFilters['intern_id'] ?? '') === (string) $li->id)>
              {{ $li->user?->name }}{{ $user->isMentor() && $li->mentor_id !== $user->mentorProfile?->id ? ' (Riwayat)' : '' }}
            </option>
          @endforeach
        </select>
        </span>
      @endunless
    </div>

    <div class="db-toolbar__group">
      <label class="db-local-search" aria-label="Cari aktivitas logbook">
        <x-ui.icon name="search" size="16" />
        <input type="search" data-tab-search="logbooks" placeholder="Saring kegiatan atau peserta..." autocomplete="off">
      </label>

      @unless ($isLockedIntern)
        @php $logbooksAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['logbooks.analytics'] ?? false); @endphp
        <button
          type="button"
          class="db-analytics-btn {{ $logbooksAnalyticsOn ? 'is-active' : '' }}"
          data-analytics-toggle-btn="logbooks"
          aria-pressed="{{ $logbooksAnalyticsOn ? 'true' : 'false' }}"
          title="Tampilkan atau sembunyikan ringkasan grafik presensi dan verifikasi"
          onclick="togglePageAnalytics('logbooks', this)"
        >
          <x-ui.icon name="bar-chart-2" size="15" />
          <span>Analitik</span>
        </button>
      @endunless
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:16px;">
    @include('dashboard.partials.analytics-logbooks')

    <!-- Daftar Absen & Logbook -->
    <div class="db-card">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th style="width:128px;">Tanggal</th>
            @unless ($user->isIntern())
              <th style="width:175px;">Peserta</th>
            @endunless
            <th style="width:142px;">Kehadiran</th>
            <th>Kegiatan Harian &amp; Luaran</th>
            <th style="width:148px;">Verifikasi</th>
            <th style="text-align:right;width:195px;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($logbooks as $entry)
            @php
              $payload = $entry->payload($user);
              $isFormerEntry = $user->isMentor() && $entry->intern?->mentor_id !== $user->mentorProfile?->id;
              $searchStr = mb_strtolower(implode(' ', [
                  $entry->log_date?->format('d M Y') ?? '',
                  $entry->intern?->user?->name ?? '',
                  $entry->attendance_label,
                  $entry->activity_title,
                  $entry->activity_description,
                  $entry->output_result ?? '',
              ]));
            @endphp
            <tr data-searchable-row="{{ $searchStr }}">
              <td style="font-variant-numeric:tabular-nums;white-space:nowrap;">
                <div style="font-weight:600;color:var(--p-heading);">{{ $entry->log_date->format('d M Y') }}</div>
                <div style="font-size:11.5px;color:var(--u-muted);">{{ $entry->log_date->locale('id')->translatedFormat('l') }}</div>
              </td>

              @unless ($user->isIntern())
                <td>
                  <a href="{{ route('dashboard.interns.show', ['intern' => $entry->intern_id, 'section' => 'logbooks', 'month' => $logbookMonth]) }}" style="font-weight:500;color:var(--p-accent);text-decoration:none;display:block;">
                    {{ $entry->intern?->user?->name ?? '-' }}
                  </a>
                  <div style="font-size:11.5px;color:var(--u-muted);">
                    {{ $entry->intern?->institution?->canonical_name ?? '-' }}
                    @if ($isFormerEntry)
                      · <span style="color:var(--db-warn);">Riwayat</span>
                    @endif
                  </div>
                </td>
              @endunless

              <td>
                <span class="ui-chip {{ $entry->attendance_tone }}"><span class="ui-dot"></span>{{ $entry->attendance_label }}</span>
                @if ($entry->check_in_time)
                  <div style="font-size:11.5px;color:var(--u-muted);margin-top:4px;font-family:var(--font-mono);">
                    {{ $entry->check_in_time }}{{ $entry->check_out_time ? ' – ' . $entry->check_out_time : '' }}
                  </div>
                @endif
              </td>

              <td>
                <button type="button" class="db-log-title-btn" onclick="openLogbookDetailModal({{ Js::from($payload) }})">
                  {{ $entry->activity_title }}
                </button>
                <div class="db-log-clamp">{{ $entry->activity_description }}</div>

                <div class="db-log-meta-row">
                  @if ($entry->output_result)
                    <span><strong>Luaran:</strong> {{ \Illuminate\Support\Str::limit($entry->output_result, 70) }}</span>
                  @endif
                  @if ($entry->photo_path)
                    <span class="db-log-pill">
                      <x-ui.icon name="image" size="12" />
                      <span>Foto</span>
                    </span>
                  @endif
                  @if ($entry->approval_status === 'REVISION' && $entry->mentor_note)
                    <span class="db-log-pill db-log-pill--rev">Catatan revisi pembimbing</span>
                  @elseif ($entry->mentor_note)
                    <span class="db-log-pill">Ada catatan pembimbing</span>
                  @endif
                </div>
              </td>

              <td>
                <span class="ui-chip {{ $entry->approval_tone }}"><span class="ui-dot"></span>{{ $entry->approval_label }}</span>
                @if ($entry->reviewed_at)
                  <div style="font-size:11px;color:var(--u-muted);margin-top:4px;">{{ $entry->reviewed_at->format('d M Y') }}</div>
                @endif
              </td>

              <td style="text-align:right;white-space:nowrap;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
                  <button type="button" onclick="openLogbookDetailModal({{ Js::from($payload) }})" class="db-btn db-btn--ghost db-btn--sm">Detail</button>

                  @if ($payload['can_review'])
                    @if ($entry->approval_status !== 'APPROVED')
                      <form action="{{ route('dashboard.logbooks.review', $entry) }}" method="POST" style="display:inline;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="approval_status" value="APPROVED">
                        @if ($logbookFilters['intern_id'])
                          <input type="hidden" name="filter_intern" value="{{ $logbookFilters['intern_id'] }}">
                        @endif
                        <button type="submit" class="db-btn db-btn--primary db-btn--sm">Setujui</button>
                      </form>
                    @endif
                    <button type="button" onclick="openLogbookReviewModal({{ Js::from($payload) }})" class="db-btn db-btn--sm">
                      {{ $entry->approval_status === 'APPROVED' ? 'Ubah' : 'Revisi' }}
                    </button>
                  @elseif ($payload['can_edit'])
                    @if ($entry->approval_status === 'REVISION')
                      <button type="button" onclick="openLogbookFormModal({{ Js::from($payload) }})" class="db-btn db-btn--danger db-btn--sm">Revisi</button>
                    @else
                      <button type="button" onclick="openLogbookFormModal({{ Js::from($payload) }})" class="db-btn db-btn--sm">Edit</button>
                      <form action="{{ route('dashboard.logbooks.destroy', $entry) }}" method="POST" style="display:inline;" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus entri logbook tanggal ' . $entry->log_date->format('d M Y') . '?') }}, true)">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);">Hapus</button>
                      </form>
                    @endif
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $user->isIntern() ? 5 : 6 }}" style="text-align:center;padding:34px;color:var(--u-muted);">
                @if (($logbookFilters['status'] ?? '') !== '')
                  Tidak ada catatan logbook dengan status tersebut pada bulan <strong>{{ $logbookMonthLabel }}</strong>.
                  <div style="margin-top:10px;">
                    <a href="{{ route('dashboard', $logbookFilterParams(['filter_status' => ''])) }}" class="db-btn db-btn--sm">Tampilkan Semua Status</a>
                  </div>
                @else
                  Belum ada catatan absen &amp; logbook pada bulan <strong>{{ $logbookMonthLabel }}</strong>.
                  @if ($canWriteLogbook)
                    <div style="margin-top:10px;">
                      <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary db-btn--sm">Catat Absen &amp; Logbook Sekarang</button>
                    </div>
                  @endif
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @if ($logbooks instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $logbooks->total() > 0)
      @include('dashboard.partials.pager', ['paginator' => $logbooks])
    @endif
    </div>
  </div>
</div>

<script>
  (function () {
    window.applyLogbookFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'logbooks');
      const currentParams = new URLSearchParams(window.location.search);
      const activeStatus = currentParams.get('filter_status') || '';
      const activeScope = currentParams.get('scope') || '';
      const monthVal = document.getElementById('logbookMonthPicker')?.value || '';
      const internVal = document.getElementById('logbookInternFilter')?.value || '';
      if (monthVal) url.searchParams.set('month', monthVal);
      if (internVal) url.searchParams.set('filter_intern', internVal);
      if (activeStatus) url.searchParams.set('filter_status', activeStatus);
      if (activeScope === 'mine') url.searchParams.set('scope', 'mine');
      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'logbooks' });
      } else {
        window.location.href = url.toString();
      }
    };
  })();
</script>
