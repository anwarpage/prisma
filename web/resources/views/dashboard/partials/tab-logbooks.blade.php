@php
  $me = $user->isIntern() ? $user->internProfile : null;
  $canWriteLogbook = $user->isIntern() && $me && $me->is_current && ! $isLockedIntern && ! $user->needsOnboarding();
  $selectedInternId = $user->isIntern() ? ($me?->id ?? '') : ($logbookFilters['intern_id'] ?? '');
  $pdfDownloadUrl = $selectedInternId
      ? route('dashboard.logbooks.pdf', ['intern_id' => $selectedInternId, 'month' => $logbookMonth])
      : null;

  $logbookFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'logbooks',
      'month' => $logbookMonth,
      'filter_intern' => $logbookFilters['intern_id'] ?? '',
      'filter_status' => $logbookFilters['status'] ?? '',
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $pendingCount = (int) ($logbookSummary['pending'] ?? 0);
  $approvedCount = (int) ($logbookSummary['approved'] ?? 0);
  $revisionCount = (int) ($logbookSummary['revision'] ?? 0);
  $totalCount = (int) ($logbookSummary['total'] ?? 0);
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
      @if ($pdfDownloadUrl)
        <a href="{{ $pdfDownloadUrl }}" data-no-pjax class="db-btn">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/></svg>
          <span>Unduh PDF {{ $logbookMonthLabel }}</span>
        </a>
      @elseif (! $user->isIntern())
        <span class="ui-chip" title="Pilih salah satu peserta di filter untuk mengunduh rekap PDF bulanan">Pilih peserta untuk unduh PDF</span>
      @endif

      @if ($user->isMentor() && $pendingCount > 0)
        <form action="{{ route('dashboard.logbooks.bulk-approve') }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Setujui semua ' . $pendingCount . ' logbook menunggu verifikasi pada bulan ' . $logbookMonthLabel . '?') }}, false)">
          @csrf
          <input type="hidden" name="month" value="{{ $logbookMonth }}">
          @if ($logbookFilters['intern_id'])
            <input type="hidden" name="intern_id" value="{{ $logbookFilters['intern_id'] }}">
          @endif
          <button type="submit" class="db-btn db-btn--primary">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
            <span>Setujui Semua ({{ $pendingCount }})</span>
          </button>
        </form>
      @endif

      @if ($canWriteLogbook)
        <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
          <span>{{ $todayLogbook ? 'Catat Tanggal Lain' : 'Absen & Isi Logbook Hari Ini' }}</span>
        </button>
      @endif
    </div>
  </div>

  <!-- Status Absen Hari Ini (Khusus Peserta Magang Aktif) -->
  @if ($user->isIntern() && $me)
    <div class="db-card" style="border-color: {{ $todayLogbook ? 'color-mix(in oklab, var(--bps-green) 40%, var(--u-line))' : 'color-mix(in oklab, #d97706 45%, var(--u-line))' }};">
      <div class="db-card__body" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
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
              Masa magang selesai. Anda tetap dapat mengunduh rekap PDF logbook per bulan di tombol atas.
            @endif
          </div>
        </div>

        @if ($canWriteLogbook)
          <div style="display:flex;gap:8px;">
            @if ($todayLogbook && $todayLogbook->approval_status !== 'APPROVED')
              <button type="button" onclick="openLogbookFormModal({{ Js::from($todayLogbook->payload($user)) }})" class="db-btn db-btn--sm">Edit Hari Ini</button>
            @elseif (! $todayLogbook)
              <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary db-btn--sm">Isi Absen &amp; Logbook Sekarang</button>
            @endif
          </div>
        @endif
      </div>
    </div>
  @endif

  <!-- KPI Strip Bulanan -->
  <section class="db-stat-strip" data-prisma-swap="kpi" aria-label="Ringkasan absen dan logbook bulanan">
    <div class="db-stat">
      <div class="db-stat__label">Total Catatan</div>
      <div class="db-stat__val">{{ $totalCount }}</div>
      <div class="db-stat__meta">Entri pada {{ $logbookMonthLabel }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Hadir &amp; Dinas Luar</div>
      <div class="db-stat__val">{{ ($logbookSummary['hadir'] ?? 0) + ($logbookSummary['dinas_luar'] ?? 0) }}</div>
      <div class="db-stat__meta">{{ $logbookSummary['hadir'] ?? 0 }} hadir · {{ $logbookSummary['dinas_luar'] ?? 0 }} dinas luar · {{ ($logbookSummary['izin'] ?? 0) + ($logbookSummary['sakit'] ?? 0) }} izin/sakit</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Menunggu Verifikasi</div>
      <div class="db-stat__val">{{ $pendingCount }}</div>
      <div class="db-stat__meta">Perlu diperiksa pembimbing</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Disetujui / Revisi</div>
      <div class="db-stat__val">{{ $approvedCount }} <small style="font-size:13px;font-weight:500;color:var(--u-muted);">/ {{ $revisionCount }} revisi</small></div>
      <div class="db-stat__meta">Siap untuk laporan PDF bulanan</div>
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
        <select id="logbookInternFilter" class="db-select" style="width:auto;min-width:190px;height:34px;" onchange="applyLogbookFilters()" aria-label="Filter peserta logbook">
          <option value="">Semua Peserta ({{ $logbookInterns->count() }})</option>
          @foreach ($logbookInterns as $li)
            <option value="{{ $li->id }}" @selected(($logbookFilters['intern_id'] ?? '') === (string) $li->id)>
              {{ $li->user?->name }}{{ $user->isMentor() && $li->mentor_id !== $user->mentorProfile?->id ? ' (Riwayat)' : '' }}
            </option>
          @endforeach
        </select>
      @endunless
    </div>

    <label class="db-local-search" aria-label="Cari aktivitas logbook">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" data-tab-search="logbooks" placeholder="Saring kegiatan atau peserta..." autocomplete="off">
    </label>
  </div>

  <!-- Daftar Absen & Logbook -->
  <div class="db-card" data-prisma-swap="body">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th style="width:130px;">Tanggal</th>
            @unless ($user->isIntern())
              <th style="width:180px;">Peserta</th>
            @endunless
            <th style="width:140px;">Kehadiran</th>
            <th>Kegiatan Harian &amp; Luaran</th>
            <th style="width:155px;">Verifikasi</th>
            <th style="text-align:right;width:155px;">Aksi</th>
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
                <div style="font-weight:600;color:var(--u-ink);margin-bottom:2px;">{{ $entry->activity_title }}</div>
                <div style="font-size:12.5px;color:var(--p-body);line-height:1.5;white-space:pre-line;">{{ $entry->activity_description }}</div>
                @if ($entry->output_result)
                  <div style="font-size:12px;color:var(--u-muted);margin-top:4px;"><strong>Luaran:</strong> {{ $entry->output_result }}</div>
                @endif
                @if ($entry->mentor_note)
                  <div style="margin-top:6px;padding:6px 9px;border-radius:6px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12px;">
                    <strong>Catatan pembimbing:</strong> {{ $entry->mentor_note }}
                  </div>
                @endif
              </td>

              <td>
                <span class="ui-chip {{ $entry->approval_tone }}"><span class="ui-dot"></span>{{ $entry->approval_label }}</span>
                @if ($entry->reviewed_at)
                  <div style="font-size:11px;color:var(--u-muted);margin-top:4px;">{{ $entry->reviewed_at->format('d M Y') }}</div>
                @endif
              </td>

              <td style="text-align:right;white-space:nowrap;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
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
                    <button type="button" onclick="openLogbookFormModal({{ Js::from($payload) }})" class="db-btn db-btn--sm">Edit</button>
                    <form action="{{ route('dashboard.logbooks.destroy', $entry) }}" method="POST" style="display:inline;" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus entri logbook tanggal ' . $entry->log_date->format('d M Y') . '?') }}, true)">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);">Hapus</button>
                    </form>
                  @else
                    <a href="{{ route('dashboard.logbooks.pdf', ['intern_id' => $entry->intern_id, 'month' => $logbookMonth]) }}" data-no-pjax class="db-btn db-btn--ghost db-btn--sm">PDF</a>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $user->isIntern() ? 5 : 6 }}" style="text-align:center;padding:34px;color:var(--u-muted);">
                Belum ada catatan absen &amp; logbook pada bulan <strong>{{ $logbookMonthLabel }}</strong>.
                @if ($canWriteLogbook)
                  <div style="margin-top:10px;">
                    <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary db-btn--sm">Catat Absen &amp; Logbook Sekarang</button>
                  </div>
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

<script>
  (function () {
    window.applyLogbookFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'logbooks');
      const activeStatus = new URLSearchParams(window.location.search).get('filter_status') || '';
      const monthVal = document.getElementById('logbookMonthPicker')?.value || '';
      const internVal = document.getElementById('logbookInternFilter')?.value || '';
      if (monthVal) url.searchParams.set('month', monthVal);
      if (internVal) url.searchParams.set('filter_intern', internVal);
      if (activeStatus) url.searchParams.set('filter_status', activeStatus);
      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'logbooks' });
      } else {
        window.location.href = url.toString();
      }
    };
  })();
</script>
