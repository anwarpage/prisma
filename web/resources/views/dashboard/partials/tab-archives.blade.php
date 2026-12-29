@php
  $uploadableTypes = \App\Models\InternshipLetter::uploadableTypesFor($user);
  $canUploadDocument = $uploadableTypes !== []
      && (! $user->isIntern() || ($user->internProfile?->institution_id && ! $isLockedIntern))
      && (! ($user->isMentor() && ! $user->isOperationalManager()) || $allInterns->isNotEmpty());

  $archiveFilters = $archiveFilters ?? ['type' => '', 'institution' => '', 'year' => '', 'mode' => ''];
  $hasArchiveFilter = (bool) ($archiveFilters['type'] || $archiveFilters['institution'] || $archiveFilters['year'] || ($archiveFilters['mode'] ?? ''));

  $letterRows = $letters->map(function ($letter) use ($user) {
      $typeLabel = $letter->type_label;
      $typeTone = \App\Models\InternshipLetter::typeTone($letter->type);
      $canManage = $letter->canBeManagedBy($user);
      $hasFile = $letter->hasLocalFile();
      $hasDrive = $letter->hasExternalUrl();
      $storageMode = $letter->storage_mode ?: \App\Models\InternshipLetter::resolveStorageMode($letter->file_path, $letter->external_url);
      $displayDate = $letter->letter_date?->format('d M Y')
          ?? $letter->uploaded_at?->format('d M Y')
          ?? $letter->created_at?->format('d M Y')
          ?? '—';

      $linkedInterns = $letter->interns;
      $totalInternCount = max((int) ($letter->interns_count ?? 0), $linkedInterns->count());
      $firstIntern = $linkedInterns->first();
      $extraInternCount = max(0, $totalInternCount - ($firstIntern ? 1 : 0));
      $allInternNamesTooltip = $linkedInterns->pluck('user.name')->filter()->implode(', ');

      $previewUrl = $hasFile ? route('dashboard.archives.preview', ['type' => 'letter', 'id' => $letter->id]) : null;
      $downloadUrl = $hasFile ? route('dashboard.archives.download', ['type' => 'letter', 'id' => $letter->id]) : null;
      $driveUrl = $hasDrive ? $letter->external_url : null;
      $driveThumbUrl = $hasDrive ? $letter->drive_thumbnail_url : null;

      $detailInterns = $linkedInterns->map(fn ($int) => [
          'id' => (int) $int->id,
          'name' => (string) ($int->user?->name ?? 'Peserta'),
          'url' => ! $user->isIntern() ? route('dashboard.interns.show', $int) : null,
      ])->values()->all();

      return [
          'letter' => $letter,
          'title' => $letter->display_title,
          'hasFile' => $hasFile,
          'hasDrive' => $hasDrive,
          'isHybrid' => $hasFile && $hasDrive,
          'storageMode' => $storageMode,
          'storageLabel' => $letter->storage_label,
          'storageTone' => $letter->storage_tone,
          'previewUrl' => $previewUrl,
          'downloadUrl' => $downloadUrl,
          'driveUrl' => $driveUrl,
          'driveThumbUrl' => $driveThumbUrl,
          'typeLabel' => $typeLabel,
          'typeTone' => $typeTone,
          'displayDate' => $displayDate,
          'firstInternName' => $firstIntern?->user?->name,
          'extraInternCount' => $extraInternCount,
          'totalInternCount' => $totalInternCount,
          'allInternNamesTooltip' => $allInternNamesTooltip,
          'canManage' => $canManage,
          'deleteConfirm' => $totalInternCount > 1
              ? 'Hapus dokumen "' . $letter->display_title . '"? Dokumen ini terhubung ke ' . $totalInternCount . ' peserta.'
              : 'Hapus dokumen "' . $letter->display_title . '"?',
          'detailPayload' => [
              'title' => $letter->display_title,
              'type_label' => $typeLabel,
              'type_tone' => $typeTone,
              'storage_label' => $letter->storage_label,
              'storage_tone' => $letter->storage_tone,
              'letter_number' => $letter->letter_number,
              'date_label' => $displayDate,
              'institution_name' => $letter->institution?->canonical_name,
              'uploader_name' => $letter->uploader?->name,
              'notes' => $letter->notes,
              'interns' => $detailInterns,
              'preview_url' => $previewUrl,
              'download_url' => $downloadUrl,
              'drive_url' => $driveUrl,
          ],
          'editPayload' => [
              'id' => $letter->id,
              'title' => $letter->display_title,
              'letter_number' => $letter->letter_number,
              'type' => $letter->type,
              'institution_id' => $letter->institution_id,
              'letter_date' => $letter->letter_date?->toDateString(),
              'notes' => $letter->notes,
              'has_file' => $hasFile,
              'external_url' => $letter->external_url,
              'storage_mode' => $storageMode,
              'intern_ids' => $linkedInterns->pluck('id')->values()->all(),
              'intern_items' => $linkedInterns->map(fn ($int) => [
                  'id' => (int) $int->id,
                  'name' => (string) ($int->user?->name ?? 'Peserta'),
                  'institution_id' => $int->institution_id ? (int) $int->institution_id : null,
              ])->values()->all(),
              'update_url' => route('dashboard.letters.update', $letter),
          ],
          'search' => mb_strtolower(implode(' ', [
              $letter->display_title,
              $letter->letter_number ?? '',
              $typeLabel,
              $letter->type === 'CV_RESUME' ? 'cv resume curriculum vitae riwayat hidup' : '',
              $letter->storage_label,
              $allInternNamesTooltip,
              $letter->institution?->canonical_name ?? '',
              $letter->notes ?? '',
          ])),
      ];
  });
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Dokumen</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Pusat berkas administrasi, surat resmi, dan CV magang dalam format PDF maupun Google Drive.
      </div>
    </div>
    @if ($canUploadDocument)
      <button type="button" data-inbox-target="missing_penerimaan" onclick="openLetterFormModal(null)" class="db-btn db-btn--primary">
        <x-ui.icon name="plus" size="16" />
        <span>Tambahkan Dokumen</span>
      </button>
    @endif
  </div>

  <!-- Filter & View Mode Toolbar (Dropdown Kategori + Clean Controls) -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <label class="db-local-search" aria-label="Cari dokumen">
        <x-ui.icon name="search" size="16" />
        <input id="archiveLocalSearch" type="search" data-tab-search="archives" placeholder="Cari judul, nomor, atau peserta..." autocomplete="off">
      </label>

      <select id="archiveTypeFilter" class="db-select" style="width:auto;min-width:195px;height:34px;" onchange="applyArchiveServerFilters()" aria-label="Filter kategori dokumen">
        <option value="">Semua Kategori ({{ $letterTotalCount }})</option>
        @foreach (\App\Models\InternshipLetter::TYPES as $typeKey => $typeLabel)
          @php $cnt = (int) ($letterTypeCounts[$typeKey] ?? 0); @endphp
          <option value="{{ $typeKey }}" @selected($archiveFilters['type'] === $typeKey)>{{ $typeLabel }} ({{ $cnt }})</option>
        @endforeach
      </select>

      @unless ($user->isIntern())
        <select id="archiveInstFilter" class="db-select" style="width:auto;min-width:170px;height:34px;" onchange="applyArchiveServerFilters()" aria-label="Filter institusi">
          <option value="">Semua Institusi</option>
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}" @selected($archiveFilters['institution'] === (string) $inst->id)>{{ $inst->canonical_name }}</option>
          @endforeach
        </select>
      @endunless

      @if ($letterYears->isNotEmpty())
        <select id="archiveYearFilter" class="db-select" style="width:auto;min-width:116px;height:34px;" onchange="applyArchiveServerFilters()" aria-label="Filter tahun dokumen">
          <option value="">Semua Tahun</option>
          @foreach ($letterYears as $yr)
            <option value="{{ $yr }}" @selected($archiveFilters['year'] === (string) $yr)>{{ $yr }}</option>
          @endforeach
        </select>
      @endif

      <span data-prisma-swap="toolbar-reset" style="display:contents;">
        @if ($hasArchiveFilter)
          <a href="{{ route('dashboard', ['tab' => 'archives']) }}" class="db-btn db-btn--ghost db-btn--sm" title="Hapus semua filter aktif">
            <x-ui.icon name="rotate-ccw" size="13" />
            <span>Reset</span>
          </a>
        @endif
      </span>
    </div>

    <div class="db-toolbar__group">
      <div class="db-view-toggle" role="group" aria-label="Mode tampilan dokumen" id="archiveViewToggle">
        <button type="button" data-view="list" onclick="setArchiveView('list')" title="Tampilan Daftar">
          <x-ui.icon name="list" size="16" />
          <span>List</span>
        </button>
        <button type="button" data-view="grid" onclick="setArchiveView('grid')" title="Tampilan Grid">
          <x-ui.icon name="layout-grid" size="16" />
          <span>Grid</span>
        </button>
      </div>
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
    <!-- MINIMALIST LIST VIEW (Google Drive Style) -->
    <div id="archivesListView" class="db-card">
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Dokumen</th>
              <th style="width:200px;">Kategori</th>
              <th style="width:210px;">Peserta</th>
              <th style="width:120px;">Tanggal</th>
              <th style="width:120px;text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($letterRows as $row)
              @php
                $letter = $row['letter'];
                $subParts = array_filter([
                    $letter->letter_number && $letter->letter_number !== $row['title'] ? $letter->letter_number : null,
                    $letter->institution?->canonical_name,
                ]);
              @endphp
              <tr data-archive-item data-search="{{ $row['search'] }}">
                <td style="max-width:380px;">
                  <div class="db-doc-cell">
                    <span
                      class="db-doc-icon {{ $row['hasFile'] ? 'db-doc-icon--pdf' : 'db-doc-icon--drive' }}"
                      title="{{ $row['storageLabel'] }}"
                    >
                      @if ($row['hasFile'])
                        <x-ui.icon name="file-pdf-box" size="20" />
                      @else
                        <x-ui.icon name="link-2" size="17" />
                      @endif
                      @if ($row['isHybrid'])
                        <span class="db-doc-icon__badge" aria-hidden="true">
                          <x-ui.icon name="link-2" size="9" />
                        </span>
                      @endif
                    </span>

                    <div class="db-doc-cell__text">
                      @if ($row['previewUrl'])
                        <button
                          type="button"
                          class="db-doc-title-btn"
                          title="{{ $row['title'] }}"
                          onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from($row['title']) }}, {{ Js::from($row['downloadUrl']) }})"
                        >{{ $row['title'] }}</button>
                      @elseif ($row['driveUrl'])
                        <a
                          href="{{ $row['driveUrl'] }}"
                          target="_blank"
                          rel="noopener noreferrer"
                          class="db-doc-title-btn"
                          title="{{ $row['title'] }}"
                        >{{ $row['title'] }}</a>
                      @else
                        <div class="db-doc-title-btn" style="cursor:default;">{{ $row['title'] }}</div>
                      @endif

                      @if ($subParts !== [])
                        <div class="db-doc-sub" title="{{ implode(' · ', $subParts) }}">{{ implode(' · ', $subParts) }}</div>
                      @endif
                    </div>
                  </div>
                </td>

                <td>
                  <span class="ui-chip {{ $row['typeTone'] }}"><span class="ui-dot"></span>{{ $row['typeLabel'] }}</span>
                </td>

                <td>
                  @if ($row['firstInternName'])
                    <div class="db-doc-intern-inline" title="{{ $row['allInternNamesTooltip'] }}">
                      <span class="db-doc-intern-inline__name">{{ $row['firstInternName'] }}</span>
                      @if ($row['extraInternCount'] > 0)
                        <span class="db-doc-overflow-pill">+{{ $row['extraInternCount'] }}</span>
                      @endif
                    </div>
                  @else
                    <span style="font-size:12.5px;color:var(--u-muted);">—</span>
                  @endif
                </td>

                <td style="font-variant-numeric:tabular-nums;color:var(--u-muted);white-space:nowrap;">
                  {{ $row['displayDate'] }}
                </td>

                <td style="text-align:right;white-space:nowrap;">
                  <div style="display:inline-flex;align-items:center;gap:6px;">
                    @if ($row['previewUrl'])
                      <button
                        type="button"
                        onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from($row['title']) }}, {{ Js::from($row['downloadUrl']) }})"
                        class="db-btn db-btn--ghost db-btn--sm"
                        title="Preview PDF"
                      >Preview</button>
                    @elseif ($row['driveUrl'])
                      <a
                        href="{{ $row['driveUrl'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="db-btn db-btn--ghost db-btn--sm"
                        title="Buka di Google Drive"
                      >
                        <span>Buka</span>
                        <x-ui.icon name="external-link" size="13" />
                      </a>
                    @endif

                    <x-db.action-menu :compact="true" :aria-label="'Aksi dokumen ' . $row['title']" width="248px">
                      <x-db.action-item
                        icon="info"
                        label="Detail Dokumen"
                        description="Lihat catatan, pengunggah, dan daftar peserta"
                        onclick="openDocumentDetailModal({{ Js::from($row['detailPayload']) }})"
                      />
                      @if ($row['downloadUrl'])
                        <x-db.action-item
                          :href="$row['downloadUrl']"
                          icon="download"
                          label="Unduh PDF"
                          description="Simpan berkas PDF ke perangkat"
                        />
                      @endif
                      @if ($row['driveUrl'])
                        <x-db.action-item
                          :href="$row['driveUrl']"
                          :external="true"
                          icon="external-link"
                          label="Buka di Google Drive"
                          description="Buka tautan Google Drive di tab baru"
                        />
                      @endif
                      @if ($row['canManage'])
                        <x-db.action-divider />
                        <x-db.action-item
                          icon="square-pen"
                          label="Edit Dokumen"
                          description="Ubah detail, berkas PDF, atau tautan Drive"
                          onclick="openLetterFormModal({{ Js::from($row['editPayload']) }})"
                        />
                        <form action="{{ route('dashboard.letters.destroy', $letter) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from($row['deleteConfirm']) }}, true)">
                          @csrf
                          @method('DELETE')
                          <x-db.action-item
                            type="submit"
                            icon="trash-2"
                            label="Hapus Dokumen"
                            description="Hapus permanen dari daftar dokumen"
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
                <td colspan="5" style="text-align:center;padding:36px;color:var(--u-muted);">
                  {{ $hasArchiveFilter ? 'Tidak ada dokumen yang cocok dengan filter.' : 'Belum ada dokumen yang tersedia.' }}
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- MINIMALIST GRID VIEW (Google Drive Card Style) -->
    <div id="archivesGridView" class="db-doc-grid" style="display:none;">
      @forelse ($letterRows as $row)
        @php $letter = $row['letter']; @endphp
        <article class="db-doc-card" data-archive-item data-search="{{ $row['search'] }}">
          <div class="db-doc-card__head">
            <span
              class="db-doc-icon {{ $row['hasFile'] ? 'db-doc-icon--pdf' : 'db-doc-icon--drive' }}"
              style="width:28px;height:28px;border-radius:7px;"
              title="{{ $row['storageLabel'] }}"
            >
              @if ($row['hasFile'])
                <x-ui.icon name="file-pdf-box" size="17" />
              @else
                <x-ui.icon name="link-2" size="14" />
              @endif
            </span>

            <h3 class="db-doc-card__title" title="{{ $row['title'] }}">{{ $row['title'] }}</h3>

            <x-db.action-menu :compact="true" :aria-label="'Aksi dokumen ' . $row['title']" width="248px">
              <x-db.action-item
                icon="info"
                label="Detail Dokumen"
                description="Lihat catatan, pengunggah, dan daftar peserta"
                onclick="openDocumentDetailModal({{ Js::from($row['detailPayload']) }})"
              />
              @if ($row['previewUrl'])
                <x-db.action-item
                  icon="eye"
                  label="Preview PDF"
                  description="Tampilkan pratinjau berkas di layar"
                  onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from($row['title']) }}, {{ Js::from($row['downloadUrl']) }})"
                />
              @endif
              @if ($row['downloadUrl'])
                <x-db.action-item
                  :href="$row['downloadUrl']"
                  icon="download"
                  label="Unduh PDF"
                  description="Simpan berkas PDF ke perangkat"
                />
              @endif
              @if ($row['driveUrl'])
                <x-db.action-item
                  :href="$row['driveUrl']"
                  :external="true"
                  icon="external-link"
                  label="Buka di Google Drive"
                  description="Buka tautan Google Drive di tab baru"
                />
              @endif
              @if ($row['canManage'])
                <x-db.action-divider />
                <x-db.action-item
                  icon="square-pen"
                  label="Edit Dokumen"
                  description="Ubah detail, berkas PDF, atau tautan Drive"
                  onclick="openLetterFormModal({{ Js::from($row['editPayload']) }})"
                />
                <form action="{{ route('dashboard.letters.destroy', $letter) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from($row['deleteConfirm']) }}, true)">
                  @csrf
                  @method('DELETE')
                  <x-db.action-item
                    type="submit"
                    icon="trash-2"
                    label="Hapus Dokumen"
                    description="Hapus permanen dari daftar dokumen"
                    :danger="true"
                  />
                </form>
              @endif
            </x-db.action-menu>
          </div>

          @if ($row['previewUrl'])
            <button
              type="button"
              class="db-doc-card__preview"
              onclick="openPdfPreview({{ Js::from($row['previewUrl']) }}, {{ Js::from($row['title']) }}, {{ Js::from($row['downloadUrl']) }})"
              title="Klik untuk preview {{ $row['title'] }}"
            >
              <div class="db-doc-thumb-sheet" data-pdf-thumb-url="{{ $row['previewUrl'] }}">
                <div class="db-doc-thumb-skeleton" aria-hidden="true">
                  <span></span><span></span><span></span><span></span>
                </div>
                <img class="db-doc-thumb-img" alt="Pratinjau halaman pertama {{ $row['title'] }}" style="display:none;">
                <div class="db-doc-thumb-fallback" style="display:none;">
                  <span class="db-doc-card__preview-glyph" style="color:#dc2626;">
                    <x-ui.icon name="file-pdf-box" size="22" />
                  </span>
                  <span>Dokumen PDF</span>
                </div>
              </div>
            </button>
          @elseif ($row['driveUrl'])
            <a
              href="{{ $row['driveUrl'] }}"
              target="_blank"
              rel="noopener noreferrer"
              class="db-doc-card__preview"
              title="Klik untuk membuka di Google Drive"
            >
              <div class="db-doc-thumb-sheet">
                @if ($row['driveThumbUrl'])
                  <div class="db-doc-thumb-skeleton" aria-hidden="true">
                    <span></span><span></span><span></span><span></span>
                  </div>
                  <img
                    src="{{ $row['driveThumbUrl'] }}"
                    alt="Pratinjau {{ $row['title'] }}"
                    loading="lazy"
                    referrerpolicy="no-referrer"
                    class="db-doc-thumb-img"
                    onload="this.classList.add('is-loaded'); this.previousElementSibling.style.display='none';"
                    onerror="this.style.display='none'; this.previousElementSibling.style.display='none'; this.nextElementSibling.style.display='flex';"
                  >
                  <div class="db-doc-thumb-fallback" style="display:none;">
                    <span class="db-doc-card__preview-glyph" style="color:var(--p-accent);">
                      <x-ui.icon name="external-link" size="18" />
                    </span>
                    <span>Google Drive</span>
                  </div>
                @else
                  <div class="db-doc-thumb-fallback">
                    <span class="db-doc-card__preview-glyph" style="color:var(--p-accent);">
                      <x-ui.icon name="external-link" size="18" />
                    </span>
                    <span>Google Drive</span>
                  </div>
                @endif
              </div>
            </a>
          @else
            <div class="db-doc-card__preview" style="cursor:default;">
              <div class="db-doc-thumb-sheet">
                <div class="db-doc-thumb-fallback">
                  <span class="db-doc-card__preview-glyph" style="color:var(--u-muted);">
                    <x-ui.icon name="file-text" size="20" />
                  </span>
                  <span>Tanpa Pratinjau</span>
                </div>
              </div>
            </div>
          @endif

          <div class="db-doc-card__foot">
            <div class="db-doc-card__foot-top">
              <span class="ui-chip {{ $row['typeTone'] }}" style="font-size:10.5px;flex-shrink:0;"><span class="ui-dot"></span>{{ $row['typeLabel'] }}</span>
              @if ($letter->letter_number)
                <span class="db-doc-card__foot-num" title="{{ $letter->letter_number }}">{{ $letter->letter_number }}</span>
              @endif
            </div>
            <div class="db-doc-card__foot-meta">
              <div class="db-doc-card__owner" title="{{ $row['allInternNamesTooltip'] ?: ($letter->institution?->canonical_name ?? '') }}">
                @if ($row['firstInternName'])
                  <span class="db-doc-card__owner-name">{{ $row['firstInternName'] }}</span>
                  @if ($row['extraInternCount'] > 0)
                    <span class="db-doc-overflow-pill">+{{ $row['extraInternCount'] }}</span>
                  @endif
                @else
                  <span class="db-doc-card__owner-name">{{ $letter->institution?->canonical_name ?? 'Umum' }}</span>
                @endif
              </div>
              <span style="flex-shrink:0;font-variant-numeric:tabular-nums;">{{ $row['displayDate'] }}</span>
            </div>
          </div>
        </article>
      @empty
        <div class="db-card" style="grid-column:1/-1;">
          <div class="db-empty">
            <strong>{{ $hasArchiveFilter ? 'Tidak ada dokumen yang cocok dengan filter' : 'Belum ada dokumen' }}</strong>
            <span>{{ $hasArchiveFilter ? 'Coba ubah filter kategori, institusi, atau tahun.' : ($canUploadDocument ? 'Klik tombol Tambahkan Dokumen di kanan atas untuk mengunggah berkas.' : 'Belum ada dokumen yang dapat diakses.') }}</span>
          </div>
        </div>
      @endforelse
    </div>

    <div id="archivesFilterEmpty" class="db-card" style="display:none;">
      <div class="db-empty">
        <strong>Tidak ada dokumen yang cocok dengan pencarian</strong>
        <span>Coba ubah kata kunci atau filter kategori, institusi, dan tahun.</span>
      </div>
    </div>

    @if ($letters instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $letters->total() > 0)
      <div class="db-card" style="overflow:hidden;">
        @include('dashboard.partials.pager', ['paginator' => $letters])
      </div>
    @endif

    <script>
      if (typeof window.setArchiveView === 'function') {
        window.setArchiveView(localStorage.getItem('prisma_archives_view') || (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list');
      }
    </script>
  </div>
</div>

<script>
  (function () {
    const VIEW_KEY = 'prisma_archives_view';
    let activeView = localStorage.getItem(VIEW_KEY) || (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list';

    const PDFJS_MODULE_URL = @json(asset('js/pdfjs/pdf.min.js'));
    const PDFJS_WORKER_URL = @json(asset('js/pdfjs/pdf.worker.min.js'));

    if (!window.__prismaPdfThumb) {
      window.__prismaPdfThumb = {
        cache: new Map(),
        inFlight: new Map(),
        queue: [],
        activeCount: 0,
        maxConcurrent: 3,
        libPromise: null,
        observer: null,

        loadLib: function () {
          if (!this.libPromise) {
            this.libPromise = import(PDFJS_MODULE_URL).then(function (lib) {
              if (lib && lib.GlobalWorkerOptions) {
                lib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_URL;
              }
              return lib;
            });
          }
          return this.libPromise;
        },

        paintSheet: function (sheet, dataUrl) {
          if (!sheet) return;
          const img = sheet.querySelector('.db-doc-thumb-img');
          const skel = sheet.querySelector('.db-doc-thumb-skeleton');
          const fb = sheet.querySelector('.db-doc-thumb-fallback');
          if (img) {
            img.src = dataUrl;
            img.style.display = 'block';
            requestAnimationFrame(function () { img.classList.add('is-loaded'); });
          }
          if (skel) skel.style.display = 'none';
          if (fb) fb.style.display = 'none';
          sheet.dataset.thumbState = 'done';
        },

        showFallback: function (sheet) {
          if (!sheet) return;
          const skel = sheet.querySelector('.db-doc-thumb-skeleton');
          const fb = sheet.querySelector('.db-doc-thumb-fallback');
          const img = sheet.querySelector('.db-doc-thumb-img');
          if (skel) skel.style.display = 'none';
          if (img) img.style.display = 'none';
          if (fb) fb.style.display = 'flex';
          sheet.dataset.thumbState = 'error';
        },

        renderPdfToDataUrl: async function (url) {
          if (this.cache.has(url)) return this.cache.get(url);
          if (this.inFlight.has(url)) return this.inFlight.get(url);

          const self = this;
          const promise = (async function () {
            const res = await fetch(url, { credentials: 'same-origin' });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const buf = await res.arrayBuffer();
            const pdfjs = await self.loadLib();
            const loadingTask = pdfjs.getDocument({
              data: new Uint8Array(buf),
              verbosity: (pdfjs.VerbosityLevel && pdfjs.VerbosityLevel.ERRORS) || 0,
            });
            try {
              const pdf = await loadingTask.promise;
              const page = await pdf.getPage(1);
              const baseViewport = page.getViewport({ scale: 1 });
              const targetWidth = 480;
              const scale = Math.min(2.2, Math.max(0.6, targetWidth / (baseViewport.width || 595)));
              const viewport = page.getViewport({ scale: scale });

              const canvas = document.createElement('canvas');
              canvas.width = Math.ceil(viewport.width);
              canvas.height = Math.ceil(viewport.height);
              const ctx = canvas.getContext('2d', { alpha: false });
              ctx.fillStyle = '#ffffff';
              ctx.fillRect(0, 0, canvas.width, canvas.height);

              await page.render({ canvasContext: ctx, viewport: viewport }).promise;
              const dataUrl = canvas.toDataURL('image/png');
              self.cache.set(url, dataUrl);
              return dataUrl;
            } finally {
              if (loadingTask && typeof loadingTask.destroy === 'function') {
                loadingTask.destroy().catch(function () {});
              }
            }
          })();

          this.inFlight.set(url, promise);
          try {
            return await promise;
          } finally {
            this.inFlight.delete(url);
          }
        },

        enqueue: function (sheet) {
          if (!sheet || sheet.dataset.thumbState) return;
          const url = sheet.getAttribute('data-pdf-thumb-url');
          if (!url) return;

          if (this.cache.has(url)) {
            this.paintSheet(sheet, this.cache.get(url));
            return;
          }

          sheet.dataset.thumbState = 'queued';
          this.queue.push(sheet);
          this.drain();
        },

        drain: function () {
          const self = this;
          while (this.activeCount < this.maxConcurrent && this.queue.length > 0) {
            const sheet = this.queue.shift();
            if (!sheet || !document.body.contains(sheet)) continue;
            const url = sheet.getAttribute('data-pdf-thumb-url');
            if (!url) continue;

            this.activeCount++;
            this.renderPdfToDataUrl(url)
              .then(function (dataUrl) { self.paintSheet(sheet, dataUrl); })
              .catch(function () { self.showFallback(sheet); })
              .finally(function () {
                self.activeCount--;
                self.drain();
              });
          }
        },

        observeGrid: function () {
          const grid = document.getElementById('archivesGridView');
          if (!grid || grid.style.display === 'none') return;

          const sheets = grid.querySelectorAll('[data-pdf-thumb-url]');
          if (!sheets.length) return;

          if (this.observer) {
            this.observer.disconnect();
            this.observer = null;
          }

          const self = this;
          if (typeof IntersectionObserver === 'function') {
            this.observer = new IntersectionObserver(function (entries) {
              entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                  self.observer?.unobserve(entry.target);
                  self.enqueue(entry.target);
                }
              });
            }, { rootMargin: '220px 0px' });

            sheets.forEach(function (sheet) {
              if (sheet.dataset.thumbState === 'done') return;
              const url = sheet.getAttribute('data-pdf-thumb-url');
              if (url && self.cache.has(url)) {
                self.paintSheet(sheet, self.cache.get(url));
              } else {
                self.observer.observe(sheet);
              }
            });
          } else {
            sheets.forEach(function (sheet) { self.enqueue(sheet); });
          }
        },
      };
    }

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
      if (activeView === 'grid' && window.__prismaPdfThumb) {
        window.__prismaPdfThumb.observeGrid();
      }
    };

    window.applyArchiveServerFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'archives');
      const activePerPage = new URLSearchParams(window.location.search).get('per_page') || '';
      if (activePerPage) url.searchParams.set('per_page', activePerPage);
      const typeVal = document.getElementById('archiveTypeFilter')?.value || '';
      const inst = document.getElementById('archiveInstFilter')?.value || '';
      const yr = document.getElementById('archiveYearFilter')?.value || '';
      if (typeVal) url.searchParams.set('filter_type', typeVal);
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

    setArchiveView(activeView);
  })();
</script>
