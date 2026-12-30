@props([
    'entries',
    'user',
    'showIntern' => false,
    'selectable' => false,
    'month' => null,
    'monthLabel' => '',
    'filterIntern' => '',
    'activeView' => 'entries',
    'redirectTo' => '',
    'canWrite' => false,
    'emptyTitle' => null,
    'emptyActionUrl' => null,
    'emptyActionLabel' => null,
])

@php
  $colCount = 5 + ($showIntern ? 1 : 0) + ($selectable ? 1 : 0);
  $payloadList = [];
  foreach ($entries as $item) {
      $payloadList[] = $item->payload($user);
  }
  $shortDayMap = [
      1 => 'Sen',
      2 => 'Sel',
      3 => 'Rab',
      4 => 'Kam',
      5 => 'Jum',
      6 => 'Sab',
      7 => 'Min',
  ];
@endphp

<div class="db-table-wrap">
  <table class="db-table db-log-table" data-logbook-list-table>
    <thead>
      <tr>
        @if ($selectable)
          <th style="width:36px;padding-right:0;">
            <input
              type="checkbox"
              id="logbookSelectAll"
              aria-label="Pilih semua logbook reguler menunggu verifikasi di halaman ini"
              onchange="toggleAllLogbookChecks(this)"
              style="cursor:pointer;"
            >
          </th>
        @endif
        <th style="width:112px;">Tanggal</th>
        @if ($showIntern)
          <th style="width:170px;">Peserta</th>
        @endif
        <th style="width:132px;">Kehadiran</th>
        <th>Kegiatan</th>
        <th style="width:118px;">Verifikasi</th>
        <th style="text-align:right;width:116px;">Aksi</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($entries as $idx => $entry)
        @php
          $payload = $payloadList[$idx];
          $isFormerEntry = $user->isMentor() && $entry->intern?->mentor_id !== $user->mentorProfile?->id;
          // Opsi 3A: entri susulan melewati batas toleransi dikecualikan dari bulk approve
          $requiresManual = (bool) $entry->requires_manual_review;
          $canBulkCheck = $selectable && $payload['can_review'] && $entry->approval_status === 'PENDING' && ! $requiresManual;
          $dayShort = $shortDayMap[$entry->log_date->dayOfWeekIso] ?? '';
          $reviewTooltip = $entry->reviewed_at
              ? 'Ditinjau ' . ($entry->reviewer?->name ? $entry->reviewer->name . ' · ' : '') . $entry->reviewed_at->format('d M Y, H:i')
              : ($requiresManual ? 'Pengajuan susulan lewat batas · wajib ditinjau manual' : 'Belum diverifikasi pembimbing');
          $attShortLabel = $entry->attendance_status === 'DINAS_LUAR' ? 'DL / WFH' : $entry->attendance_label;
          $attTooltip = $entry->check_in_time
              ? $entry->attendance_label . ' · ' . $entry->check_in_time . ($entry->check_out_time ? '–' . $entry->check_out_time : '')
              : $entry->attendance_label;
        @endphp
        <tr
          class="db-log-row {{ $entry->approval_status === 'REVISION' ? 'is-revision' : ($requiresManual && $entry->approval_status === 'PENDING' ? 'is-manual-review' : '') }}"
          data-log-index="{{ $idx }}"
          onclick="if(!event.target.closest('a,button,input,form,[data-action-menu]'))openLogbookModalByIndex({{ $idx }})"
        >
          @if ($selectable)
            <td style="padding-right:0;vertical-align:middle;">
              @if ($canBulkCheck)
                <input
                  type="checkbox"
                  class="js-logbook-check"
                  value="{{ $entry->id }}"
                  aria-label="Pilih logbook {{ $entry->intern?->user?->name }} tanggal {{ $entry->log_date->format('d M Y') }}"
                  onchange="syncLogbookBulkBar()"
                  style="cursor:pointer;"
                >
              @elseif ($selectable && $payload['can_review'] && $entry->approval_status === 'PENDING' && $requiresManual)
                <span class="db-log-micro-icon is-late" title="Susulan lewat batas — wajib ditinjau manual satu per satu" aria-label="Wajib tinjau manual">
                  <x-ui.icon name="clock" size="12" />
                </span>
              @endif
            </td>
          @endif

          <td
            style="font-variant-numeric:tabular-nums;white-space:nowrap;font-weight:500;color:var(--p-heading);font-size:13px;"
            title="{{ $entry->log_date->locale('id')->translatedFormat('l, d F Y') }}"
          >
            {{ $dayShort }}, {{ $entry->log_date->format('d M') }}
          </td>

          @if ($showIntern)
            <td style="max-width:170px;">
              <a
                href="{{ route('dashboard.interns.show', ['intern' => $entry->intern_id, 'section' => 'logbooks', 'month' => $month ?: $entry->log_date->format('Y-m')]) }}"
                class="db-log-truncate"
                style="font-weight:600;color:var(--p-accent);text-decoration:none;display:block;font-size:13px;"
                title="{{ $entry->intern?->user?->name ?? '-' }}{{ $entry->intern?->institution?->canonical_name ? ' · ' . $entry->intern->institution->canonical_name : '' }}{{ $isFormerEntry ? ' (Riwayat)' : '' }}"
              >
                {{ $entry->intern?->user?->name ?? '-' }}
              </a>
            </td>
          @endif

          <td style="white-space:nowrap;">
            <span class="ui-chip {{ $entry->attendance_tone }}" title="{{ $attTooltip }}">
              <span class="ui-dot"></span>{{ $attShortLabel }}
            </span>
          </td>

          <td style="min-width:220px;max-width:460px;">
            <div class="db-log-title-line">
              <button
                type="button"
                class="db-log-title-btn db-log-truncate"
                onclick="openLogbookModalByIndex({{ $idx }})"
                title="{{ $entry->activity_title }}"
              >
                {{ $entry->activity_title }}
              </button>
              @if ($entry->is_late_submission)
                <span
                  class="db-log-micro-pill {{ $requiresManual ? 'is-danger' : '' }}"
                  title="{{ $entry->late_label }}{{ $entry->late_reason ? ' — ' . $entry->late_reason : '' }}"
                >Susulan</span>
              @endif
              @if ($entry->photo_path)
                <span class="db-log-micro-icon" title="Memiliki foto dokumentasi" aria-label="Memiliki foto dokumentasi">
                  <x-ui.icon name="image" size="13" />
                </span>
              @endif
              @if ($entry->mentor_note)
                <span
                  class="db-log-micro-icon {{ $entry->approval_status === 'REVISION' ? 'is-rev' : '' }}"
                  title="{{ $entry->approval_status === 'REVISION' ? 'Ada catatan revisi pembimbing' : 'Ada catatan pembimbing' }}"
                  aria-label="Catatan pembimbing"
                >
                  <x-ui.icon name="message-square" size="13" />
                </span>
              @endif
            </div>
          </td>

          <td style="white-space:nowrap;">
            <span class="ui-chip {{ $entry->approval_tone }}" title="{{ $reviewTooltip }}">
              <span class="ui-dot"></span>{{ $entry->approval_status === 'PENDING' ? 'Menunggu' : $entry->approval_label }}
            </span>
          </td>

          <td style="text-align:right;white-space:nowrap;">
            <div style="display:inline-flex;align-items:center;justify-content:flex-end;gap:4px;">
              @if ($payload['can_review'] && $entry->approval_status === 'PENDING')
                @if ($requiresManual)
                  <button type="button" onclick="openLogbookModalByIndex({{ $idx }}, true)" class="db-btn db-btn--sm" title="Entri susulan lewat batas — tinjau alasan terlebih dahulu">Tinjau</button>
                @else
                  <form action="{{ route('dashboard.logbooks.review', $entry) }}" method="POST" style="display:inline;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="approval_status" value="APPROVED">
                    @if ($filterIntern !== '')
                      <input type="hidden" name="filter_intern" value="{{ $filterIntern }}">
                    @endif
                    @if ($activeView !== '')
                      <input type="hidden" name="view" value="{{ $activeView }}">
                    @endif
                    @if ($redirectTo !== '')
                      <input type="hidden" name="redirect_to" value="{{ $redirectTo }}">
                    @endif
                    <button type="submit" class="db-btn db-btn--primary db-btn--sm">Setujui</button>
                  </form>
                @endif
              @elseif ($payload['can_edit'] && $entry->approval_status === 'REVISION')
                <button type="button" onclick="openLogbookFormModal({{ Js::from($payload) }})" class="db-btn db-btn--danger db-btn--sm">Revisi</button>
              @endif

              <x-db.action-menu compact ariaLabel="Aksi untuk logbook {{ $entry->log_date->format('d M Y') }}">
                <button type="button" class="db-action-item" role="menuitem" onclick="openLogbookModalByIndex({{ $idx }})">
                  <x-ui.icon name="eye" size="14" />
                  <span>Lihat Detail</span>
                </button>

                @if ($payload['can_review'])
                  <button type="button" class="db-action-item" role="menuitem" onclick="openLogbookModalByIndex({{ $idx }}, true)">
                    <x-ui.icon name="clipboard-check" size="14" />
                    <span>{{ $entry->approval_status === 'APPROVED' ? 'Ubah Verifikasi' : 'Tinjau & Revisi' }}</span>
                  </button>
                @endif

                @if ($payload['can_edit'])
                  <button type="button" class="db-action-item" role="menuitem" onclick="openLogbookFormModal({{ Js::from($payload) }})">
                    <x-ui.icon name="pencil" size="14" />
                    <span>{{ $entry->approval_status === 'REVISION' ? 'Kerjakan Revisi' : 'Edit Catatan' }}</span>
                  </button>
                  <div class="db-action-sep" role="separator"></div>
                  <form action="{{ route('dashboard.logbooks.destroy', $entry) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus entri logbook tanggal ' . $entry->log_date->format('d M Y') . '?') }}, true)">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="db-action-item is-danger" role="menuitem">
                      <x-ui.icon name="trash-2" size="14" />
                      <span>Hapus Entri</span>
                    </button>
                  </form>
                @endif
              </x-db.action-menu>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="{{ $colCount }}" style="text-align:center;padding:36px 20px;color:var(--u-muted);">
            <div>{{ $emptyTitle ?: 'Belum ada catatan logbook harian pada bulan ' . $monthLabel . '.' }}</div>
            @if ($emptyActionUrl && $emptyActionLabel)
              <div style="margin-top:10px;">
                <a href="{{ $emptyActionUrl }}" class="db-btn db-btn--sm">{{ $emptyActionLabel }}</a>
              </div>
            @elseif ($canWrite)
              <div style="margin-top:10px;">
                <button type="button" onclick="openLogbookFormModal(null)" class="db-btn db-btn--primary db-btn--sm">Isi Logbook Harian</button>
              </div>
            @endif
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>

<script>
  window.__prismaLogbookPayloads = @json($payloadList);
  window.__prismaLogbookRedirectTo = @json($redirectTo);
  window.__prismaLogbookActiveView = @json($activeView);
  window.__prismaLogbookFilterIntern = @json((string) $filterIntern);
</script>
