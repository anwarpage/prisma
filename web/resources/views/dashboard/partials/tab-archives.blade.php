@php
  $typeTones = [
      'PENGAJUAN' => 'ui-chip--warn',
      'PENERIMAAN' => 'ui-chip--ok',
      'SELESAI' => 'ui-chip--accent',
      'LAINNYA' => '',
  ];
  $canUploadLetter = $user->isSuperAdmin() || (! $isLockedIntern && $user->internProfile?->institution_id);
  $ownInternId = $user->isIntern() ? $user->internProfile?->id : null;
  $archiveFilters = $archiveFilters ?? ['type' => '', 'institution' => '', 'year' => ''];
  $hasArchiveFilter = (bool) ($archiveFilters['type'] || $archiveFilters['institution'] || $archiveFilters['year']);
  $archiveFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'archives',
      'filter_type' => $archiveFilters['type'],
      'filter_institution' => $archiveFilters['institution'],
      'filter_year' => $archiveFilters['year'],
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $letterRows = $letters->map(function ($letter) use ($typeTones, $user, $ownInternId, $isLockedIntern) {
      $typeLabel = \App\Models\InternshipLetter::TYPES[$letter->type] ?? $letter->type;
      $canManage = $user->isSuperAdmin()
          || ($ownInternId && ! $isLockedIntern && (int) $letter->interns_count === 1 && $letter->interns->contains('id', $ownInternId));

      return [
          'letter' => $letter,
          'previewUrl' => route('dashboard.archives.preview', ['type' => 'letter', 'id' => $letter->id]),
          'downloadUrl' => route('dashboard.archives.download', ['type' => 'letter', 'id' => $letter->id]),
          'typeLabel' => $typeLabel,
          'typeTone' => $typeTones[$letter->type] ?? '',
          'canManage' => $canManage,
          'payload' => [
              'id' => $letter->id,
              'letter_number' => $letter->letter_number,
              'type' => $letter->type,
              'institution_id' => $letter->institution_id,
              'letter_date' => $letter->letter_date?->toDateString(),
              'notes' => $letter->notes,
              'intern_ids' => $letter->interns->pluck('id')->values()->all(),
              'update_url' => route('dashboard.letters.update', $letter),
          ],
          'search' => mb_strtolower(implode(' ', [
              $letter->letter_number,
              $typeLabel,
              $letter->interns->pluck('user.name')->implode(' '),
              $letter->institution?->canonical_name ?? '',
              $letter->notes ?? '',
          ])),
      ];
  });
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Arsip Surat</h1>
    @if ($canUploadLetter)
      <button type="button" onclick="openLetterFormModal(null)" class="db-btn db-btn--primary">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        <span>{{ $user->isIntern() ? 'Unggah Surat Saya' : 'Unggah Surat PDF' }}</span>
      </button>
    @endif
  </div>

  <!-- Filter & View Mode Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav class="db-seg-nav" aria-label="Filter jenis surat" id="archiveTypeFilter">
        <a href="{{ route('dashboard', $archiveFilterParams(['filter_type' => ''])) }}" class="{{ $archiveFilters['type'] === '' ? 'is-active' : '' }}" @if ($archiveFilters['type'] === '') aria-current="page" @endif>Semua ({{ $letterTotalCount }})</a>
        @foreach (\App\Models\InternshipLetter::TYPES as $typeKey => $typeLabel)
          @php $cnt = (int) ($letterTypeCounts[$typeKey] ?? 0); @endphp
          <a href="{{ route('dashboard', $archiveFilterParams(['filter_type' => $typeKey])) }}" class="{{ $archiveFilters['type'] === $typeKey ? 'is-active' : '' }}" @if ($archiveFilters['type'] === $typeKey) aria-current="page" @endif>{{ str_replace('Surat ', '', $typeLabel) }} ({{ $cnt }})</a>
        @endforeach
      </nav>

      @unless ($user->isIntern())
        <select id="archiveInstFilter" class="db-select" style="width:auto;min-width:170px;height:34px;" onchange="applyArchiveServerFilters()" aria-label="Filter institusi">
          <option value="">Semua Institusi</option>
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}" @selected($archiveFilters['institution'] === (string) $inst->id)>{{ $inst->canonical_name }}</option>
          @endforeach
        </select>
      @endunless

      @if ($letterYears->isNotEmpty())
        <select id="archiveYearFilter" class="db-select" style="width:auto;min-width:110px;height:34px;" onchange="applyArchiveServerFilters()" aria-label="Filter tahun surat">
          <option value="">Semua Tahun</option>
          @foreach ($letterYears as $yr)
            <option value="{{ $yr }}" @selected($archiveFilters['year'] === (string) $yr)>{{ $yr }}</option>
          @endforeach
        </select>
      @endif
    </div>

    <div class="db-toolbar__group">
      <label class="db-local-search" aria-label="Saring arsip surat">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="archiveLocalSearch" type="search" data-tab-search="archives" placeholder="Saring nomor atau jenis surat..." autocomplete="off">
      </label>

      <div class="db-view-toggle" role="group" aria-label="Mode tampilan arsip surat" id="archiveViewToggle">
        <button type="button" data-view="list" onclick="setArchiveView('list')" title="Tampilan Daftar">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
          <span>List</span>
        </button>
        <button type="button" data-view="grid" onclick="setArchiveView('grid')" title="Tampilan Grid Card">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
          <span>Grid</span>
        </button>
      </div>
    </div>
  </div>

  <!-- LIST TABLE VIEW -->
  <div id="archivesListView" class="db-card">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Dokumen Surat</th>
            <th>Jenis</th>
            <th>Institusi</th>
            <th>Tanggal Surat</th>
            <th>Peserta Terkait</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($letterRows as $row)
            @php $letter = $row['letter']; @endphp
            <tr data-archive-item data-search="{{ $row['search'] }}">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  <img class="ic ic-24" src="{{ asset('assets/icons/pdf.svg') }}" alt="PDF">
                  <div>
                    <div style="font-weight:500;font-family:var(--font-mono);font-size:12px;">{{ $letter->letter_number }}</div>
                    @if ($letter->notes)
                      <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">{{ $letter->notes }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td><span class="ui-chip {{ $row['typeTone'] }}"><span class="ui-dot"></span>{{ $row['typeLabel'] }}</span></td>
              <td style="font-weight:500;">{{ $letter->institution?->canonical_name }}</td>
              <td style="font-variant-numeric:tabular-nums;color:var(--u-muted);">{{ $letter->letter_date?->format('d M Y') }}</td>
              <td>
                <div style="display:flex;flex-wrap:wrap;gap:4px;">
                  @forelse ($letter->interns as $int)
                    <span class="ui-chip">{{ $int->user->name }}</span>
                  @empty
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endforelse
                </div>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
                  <button
                    type="button"
                    onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from('Surat ' . $letter->letter_number) }}, {{ Js::from($row['downloadUrl']) }})"
                    class="db-btn db-btn--sm"
                  >Preview</button>
                  <x-db.action-menu :compact="true" :aria-label="'Aksi surat ' . $letter->letter_number" width="248px">
                    <x-db.action-item
                      :href="$row['downloadUrl']"
                      icon="arrow-down-tray"
                      label="Unduh PDF"
                      description="Simpan berkas surat ke perangkat"
                    />
                    @if ($row['canManage'])
                      <x-db.action-item
                        icon="pencil-square"
                        label="Edit Surat"
                        description="Ubah nomor, jenis, atau peserta terkait"
                        onclick="openLetterFormModal({{ Js::from($row['payload']) }})"
                      />
                      <x-db.action-divider />
                      <form action="{{ route('dashboard.letters.destroy', $letter) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus arsip surat ' . $letter->letter_number . '? Berkas PDF terkait juga akan dihapus.') }}, true)">
                        @csrf
                        @method('DELETE')
                        <x-db.action-item
                          type="submit"
                          icon="trash"
                          label="Hapus Surat"
                          description="Berkas PDF arsip juga akan dihapus"
                          :danger="true"
                        />
                      </form>
                    @endif
                  </x-db.action-menu>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" style="text-align:center;padding:32px;color:var(--u-muted);">{{ $hasArchiveFilter ? 'Tidak ada surat yang cocok dengan filter.' : 'Belum ada berkas surat yang dapat diakses.' }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <!-- GRID CARD VIEW -->
  <div id="archivesGridView" class="db-card-grid" style="display:none;">
    @forelse ($letterRows as $row)
      @php $letter = $row['letter']; @endphp
      <article class="db-item-card" data-archive-item data-search="{{ $row['search'] }}">
        <div class="db-item-card__body">
          <div class="db-item-card__top">
            <div style="display:flex;align-items:center;gap:8px;">
              <img class="ic ic-24" src="{{ asset('assets/icons/pdf.svg') }}" alt="PDF">
              <span class="ui-chip {{ $row['typeTone'] }}"><span class="ui-dot"></span>{{ $row['typeLabel'] }}</span>
            </div>
            <span style="font-size:11.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;">{{ $letter->letter_date?->format('d M Y') }}</span>
          </div>

          <h3 class="db-item-card__title" style="font-family:var(--font-mono);font-size:13px;word-break:break-word;">{{ $letter->letter_number }}</h3>

          <div class="db-item-card__meta">
            <strong style="color:var(--u-ink);font-weight:500;">{{ $letter->institution?->canonical_name ?? '-' }}</strong>
          </div>

          @if ($letter->notes)
            <p class="db-item-card__desc">{{ $letter->notes }}</p>
          @endif

          <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:auto;padding-top:4px;">
            @forelse ($letter->interns as $int)
              <span class="ui-chip" style="font-size:11px;">{{ $int->user->name }}</span>
            @empty
              <span style="font-size:12px;color:var(--u-muted);">Belum ditautkan ke peserta</span>
            @endforelse
          </div>
        </div>

        <div class="db-item-card__foot">
          <div class="db-item-card__actions">
            <button
              type="button"
              onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from('Surat ' . $letter->letter_number) }}, {{ Js::from($row['downloadUrl']) }})"
              class="db-btn db-btn--primary db-btn--sm"
            >Preview PDF</button>
          </div>
          <div class="db-item-card__actions">
            <x-db.action-menu label="Aksi" :aria-label="'Aksi surat ' . $letter->letter_number" width="248px">
              <x-db.action-item
                :href="$row['downloadUrl']"
                icon="arrow-down-tray"
                label="Unduh PDF"
                description="Simpan berkas surat ke perangkat"
              />
              @if ($row['canManage'])
                <x-db.action-item
                  icon="pencil-square"
                  label="Edit Surat"
                  description="Ubah nomor, jenis, atau peserta terkait"
                  onclick="openLetterFormModal({{ Js::from($row['payload']) }})"
                />
                <x-db.action-divider />
                <form action="{{ route('dashboard.letters.destroy', $letter) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus arsip surat ' . $letter->letter_number . '? Berkas PDF terkait juga akan dihapus.') }}, true)">
                  @csrf
                  @method('DELETE')
                  <x-db.action-item
                    type="submit"
                    icon="trash"
                    label="Hapus Surat"
                    description="Berkas PDF arsip juga akan dihapus"
                    :danger="true"
                  />
                </form>
              @endif
            </x-db.action-menu>
          </div>
        </div>
      </article>
    @empty
      <div class="db-card" style="grid-column:1/-1;">
        <div class="db-empty">
          <strong>{{ $hasArchiveFilter ? 'Tidak ada surat yang cocok dengan filter' : 'Belum ada arsip surat' }}</strong>
          <span>{{ $hasArchiveFilter ? 'Coba ubah filter jenis surat, institusi, atau tahun.' : ($canUploadLetter ? 'Klik tombol unggah di kanan atas untuk menambahkan arsip PDF pertama.' : 'Belum ada berkas surat yang dapat diakses.') }}</span>
        </div>
      </div>
    @endforelse
  </div>

  <div id="archivesFilterEmpty" class="db-card" style="display:none;">
    <div class="db-empty">
      <strong>Tidak ada surat yang cocok dengan filter</strong>
      <span>Coba ubah filter jenis surat, institusi, tahun, atau kata kunci pencarian.</span>
    </div>
  </div>

  @if ($letters instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $letters->total() > 0)
    <div class="db-card" style="overflow:hidden;">
      @include('dashboard.partials.pager', ['paginator' => $letters])
    </div>
  @endif
</div>

<script>
  (function () {
    const VIEW_KEY = 'prisma_archives_view';
    const activeType = @json($archiveFilters['type']);
    let activeView = localStorage.getItem(VIEW_KEY) || 'list';

    window.setArchiveView = function (mode) {
      activeView = mode === 'grid' ? 'grid' : 'list';
      localStorage.setItem(VIEW_KEY, activeView);
      const list = document.getElementById('archivesListView');
      const grid = document.getElementById('archivesGridView');
      if (list) list.style.display = activeView === 'list' ? '' : 'none';
      if (grid) grid.style.display = activeView === 'grid' ? '' : 'none';
      document.querySelectorAll('#archiveViewToggle button').forEach(btn => {
        btn.classList.toggle('is-active', btn.getAttribute('data-view') === activeView);
      });
      applyArchiveFilters();
    };

    window.applyArchiveServerFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'archives');
      if (activeType) url.searchParams.set('filter_type', activeType);
      const inst = document.getElementById('archiveInstFilter')?.value || '';
      const yr = document.getElementById('archiveYearFilter')?.value || '';
      if (inst) url.searchParams.set('filter_institution', inst);
      if (yr) url.searchParams.set('filter_year', yr);
      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'archives' });
      } else {
        window.location.href = url.toString();
      }
    };

    window.applyArchiveFilters = function () {
      const q = (document.getElementById('archiveLocalSearch')?.value || '').trim().toLowerCase();
      const containerId = activeView === 'grid' ? 'archivesGridView' : 'archivesListView';
      const container = document.getElementById(containerId);
      if (!container) return;

      const items = container.querySelectorAll('[data-archive-item]');
      let shown = 0;
      items.forEach(el => {
        const show = !q || (el.getAttribute('data-search') || '').includes(q);
        el.style.display = show ? '' : 'none';
        if (show) shown++;
      });

      const empty = document.getElementById('archivesFilterEmpty');
      if (empty) empty.style.display = (items.length > 0 && shown === 0) ? '' : 'none';
    };

    // Panggil langsung karena navigasi parsial App-Shell menyisipkan tab setelah DOMContentLoaded
    setArchiveView(activeView);
  })();
</script>
