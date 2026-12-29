@php
  /** @var ?\App\Models\InternProject $proj */
  $proj = $editingProject ?? null;
  $isEdit = $proj !== null;
  $returnScope = ($user->isDualHatMentor() && request()->query('scope') === 'mine') ? 'mine' : null;
  $backUrl = $isEdit
      ? route('dashboard.projects.show', array_filter(['project' => $proj, 'scope' => $returnScope]))
      : route('dashboard', array_filter(['tab' => 'projects', 'scope' => $returnScope]));

  $selectedCategory = old('category', $proj?->category ?: 'APLIKASI_WEB');

  $initialLinks = old('links');
  if (! is_array($initialLinks)) {
      $initialLinks = $isEdit ? $proj->resolvedLinks() : [['label' => '', 'url' => '']];
  }
  if ($initialLinks === []) {
      $initialLinks = [['label' => '', 'url' => '']];
  }

  $initialTech = old('tech_stack_raw', $isEdit ? implode(', ', $proj->tech_stack ?? []) : '');

  // Daftar kandidat anggota tim
  $teammates = ($eligibleTeammates ?? $allInterns ?? collect())->values();
  $ownInternId = $user->isIntern() ? (int) ($user->internProfile?->id ?? 0) : 0;
  $leadInternId = $isEdit ? (int) $proj->intern_id : ($ownInternId ?: (int) ($preselectedInternId ?? 0));
  $isManager = $user->isOperationalManager();

  $initialMembers = old('members');
  if (! is_array($initialMembers) || $initialMembers === []) {
      if ($isEdit) {
          $initialMembers = $proj->resolvedMembers()->map(fn ($entry) => [
              'intern_id' => (int) $entry['intern']->id,
              'role_name' => (string) ($entry['role_name'] ?? ''),
              'is_lead' => (bool) $entry['is_lead'],
          ])->all();
      } elseif ($ownInternId > 0) {
          $initialMembers = [['intern_id' => $ownInternId, 'role_name' => '', 'is_lead' => true]];
      } elseif (! empty($preselectedInternId)) {
          $initialMembers = [['intern_id' => (int) $preselectedInternId, 'role_name' => '', 'is_lead' => true]];
      } else {
          $initialMembers = [['intern_id' => '', 'role_name' => '', 'is_lead' => true]];
      }
  }

  $teammateOptions = $teammates->map(function ($int) {
      $name = (string) ($int->user?->name ?? 'Peserta');
      $inst = (string) ($int->institution?->canonical_name ?? '');

      return [
          'id' => (int) $int->id,
          'name' => $name,
          'institution' => $inst,
          'initials' => \App\Models\InternProject::initialsOf($name),
      ];
  })->values()->all();

  $teammateById = collect($teammateOptions)->keyBy('id')->all();
  $existingDocPreviewUrl = ($isEdit && $proj->document_path)
      ? route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj->id])
      : null;
  $existingDocDownloadUrl = ($isEdit && $proj->document_path)
      ? route('dashboard.archives.download', ['type' => 'project', 'id' => $proj->id])
      : null;
  $initialRemoveDoc = old('remove_document') ? '1' : '0';

  $categoryTechPresets = [
      'APLIKASI_WEB' => ['Laravel', 'React', 'PostgreSQL', 'Tailwind CSS', 'TypeScript'],
      'DASHBOARD_BI' => ['Looker Studio', 'Tableau', 'Power BI', 'Python', 'Excel'],
      'ANALISIS_DATA' => ['Python', 'R', 'SPSS', 'Pandas', 'Excel'],
      'OTOMASI_SCRIPT' => ['Python', 'Pandas', 'Google Apps Script', 'Selenium', 'Excel'],
      'DESAIN_INFOGRAFIS' => ['Figma', 'Canva', 'Adobe Illustrator', 'Photoshop'],
      'KAJIAN_LAPORAN' => ['LaTeX', 'R Markdown', 'SPSS', 'Excel', 'QGIS'],
      'LAINNYA' => ['Python', 'Excel', 'Figma', 'Canva', 'Google Sheets'],
  ];

  $initialDesc = (string) old('description', $proj?->description ?? '');
  $initialMemberCount = count($initialMembers);
  $hasLinkErrors = $errors->has('links') || collect($errors->keys())->contains(fn ($k) => str_starts_with((string) $k, 'links.'));
  $hasMemberErrors = $errors->has('members') || $errors->has('intern_id') || collect($errors->keys())->contains(fn ($k) => str_starts_with((string) $k, 'members.'));

  $spriteIcons = [
      'brand-github' => 15,
      'brand-youtube' => 16,
      'brand-gdrive' => 15,
      'brand-figma' => 15,
      'code' => 15,
      'file-text' => 15,
      'globe' => 15,
      'trash-2' => 14,
      'x' => 14,
      'chevron-down' => 14,
      'search' => 13,
      'grip-vertical' => 14,
      'arrow-up' => 12,
      'arrow-down' => 12,
      'check' => 13,
  ];
@endphp

<div class="db-proj-editor-shell">
  <!-- Single Source of Truth Icon Sprites untuk DOM Dinamis (tanpa duplikasi SVG di JS) -->
  <div id="projIconSprites" hidden aria-hidden="true">
    @foreach (\App\Models\InternProject::CATEGORY_ICONS as $catKey => $iconName)
      <span data-cat-ic="{{ $catKey }}"><x-ui.icon :name="$iconName" size="16" /></span>
    @endforeach
    @foreach ($spriteIcons as $icName => $icSize)
      <span data-ic="{{ $icName }}"><x-ui.icon :name="$icName" :size="$icSize" /></span>
    @endforeach
  </div>

  <!-- Back Navigation Strip (Selaras dengan Detail Proyek) -->
  <div>
    <a href="{{ $backUrl }}" class="db-proj-back-link">
      <x-ui.icon name="chevron-left" size="14" />
      <span>{{ $isEdit ? 'Kembali ke Detail Proyek' : 'Kembali ke Proyek Akhir' }}</span>
    </a>
  </div>

  <!-- Page Header Direct on Soft Slate Canvas -->
  <div class="db-page-head" id="projectEditorPageHead">
    <div style="min-width:0;">
      <h1>{{ $isEdit ? 'Edit Proyek' : 'Tambah Proyek Baru' }}</h1>
      <div class="db-proj-editor-subtitle">
        @if ($isEdit)
          <span class="db-proj-editor-subtitle__title">{{ $proj->title }}</span>
          <span aria-hidden="true">·</span>
          <span style="font-variant-numeric:tabular-nums;">Diperbarui {{ $proj->updated_at?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }} WITA</span>
        @else
          Dokumentasikan proyek akhir atau proyek sukarela Anda — lengkap dengan tim, tautan lampiran, dan panduan.
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex-shrink:0;">
      <a href="{{ $backUrl }}" class="db-btn">Batal</a>
      <button type="submit" form="projectEditorForm" class="db-btn db-btn--primary" data-proj-submit-btn>
        <x-ui.icon name="check" size="15" />
        <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</span>
      </button>
    </div>
  </div>

  @if ($errors->any())
    <div class="db-banner db-banner--danger" role="alert">
      <div style="display:grid;gap:4px;">
        <strong>Periksa kembali beberapa isian berikut sebelum menyimpan:</strong>
        <ul class="db-proj-error-list">
          @foreach ($errors->all() as $errMsg)
            <li>{{ $errMsg }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  @endif

  <form
    id="projectEditorForm"
    action="{{ $isEdit ? route('dashboard.projects.update', $proj) : route('dashboard.projects.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="db-proj-editor-form"
    data-is-edit="{{ $isEdit ? '1' : '0' }}"
  >
    @csrf
    @if ($isEdit)
      @method('PATCH')
    @endif

    <!-- BARIS 1: INFORMASI UTAMA + KLASIFIKASI & TEKNOLOGI (Sejajar & Seimbang Tanpa Ruang Kosong) -->
    <div class="db-proj-editor-grid">
      <section class="db-card" aria-label="Informasi utama proyek">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Informasi Utama</h2>
            <div class="db-card__sub">Judul dan deskripsi karya yang ditampilkan di portofolio PRISMA.</div>
          </div>
        </div>

        <div class="db-card__body" style="display:grid;gap:16px;">
          <div class="db-field">
            <label class="db-label" for="projFormTitle">
              Judul Proyek <span style="color:var(--db-danger);">*</span>
            </label>
            <input
              id="projFormTitle"
              type="text"
              name="title"
              required
              maxlength="255"
              value="{{ old('title', $proj?->title ?? '') }}"
              placeholder="Contoh: Dashboard Monitoring Survei Harga Konsumen BPS Banjar"
              class="db-input @error('title') is-invalid @enderror"
            >
            @error('title')
              <div class="db-field-error">{{ $message }}</div>
            @enderror
          </div>

          <div class="db-field">
            <div class="db-proj-label-row">
              <label class="db-label" for="projFormDesc">
                Deskripsi <span style="color:var(--db-danger);">*</span>
              </label>
              <span id="projDescCounter" class="db-proj-char-count">{{ mb_strlen($initialDesc) }} / 4.000</span>
            </div>
            <p class="db-proj-field-hint">
              Jelaskan masalah yang diselesaikan, fitur atau luaran utama, serta manfaatnya bagi kegiatan BPS Kabupaten Banjar.
            </p>
            <textarea
              id="projFormDesc"
              name="description"
              rows="6"
              required
              maxlength="4000"
              placeholder="Tulis ringkasan latar belakang, fitur utama, metode pengolahan, atau dampak proyek..."
              class="db-textarea @error('description') is-invalid @enderror"
            >{{ $initialDesc }}</textarea>
            @error('description')
              <div class="db-field-error">{{ $message }}</div>
            @enderror
          </div>
        </div>
      </section>

      <section class="db-card" aria-label="Klasifikasi dan teknologi proyek">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Klasifikasi &amp; Teknologi</h2>
            <div class="db-card__sub">Kategori karya dan perangkat yang digunakan.</div>
          </div>
        </div>

        <div class="db-card__body" style="display:grid;gap:16px;align-content:start;">
          <div class="db-field">
            <label class="db-label" for="projFormCategory">
              Kategori Proyek <span style="color:var(--db-danger);">*</span>
            </label>
            <div class="db-proj-cat-select-wrap">
              <span id="projCategoryIconPreview" class="db-proj-cat-icon-box" aria-hidden="true"></span>
              <select
                id="projFormCategory"
                name="category"
                required
                class="db-select @error('category') is-invalid @enderror"
              >
                @foreach (\App\Models\InternProject::CATEGORIES as $catKey => $catLabel)
                  <option value="{{ $catKey }}" @selected($selectedCategory === $catKey)>{{ $catLabel }}</option>
                @endforeach
              </select>
            </div>
            @error('category')
              <div class="db-field-error">{{ $message }}</div>
            @enderror
          </div>

          <div class="db-field">
            <div class="db-proj-label-row">
              <label class="db-label" for="projTechDraft">
                Teknologi &amp; Tools <span style="font-weight:400;color:var(--u-muted);">(opsional)</span>
              </label>
              <span id="projTechCounter" class="db-proj-char-count">0 / 12</span>
            </div>

            <input
              id="projFormTech"
              type="hidden"
              name="tech_stack_raw"
              value="{{ $initialTech }}"
            >

            <div
              id="projTechBox"
              class="db-proj-tag-box @error('tech_stack_raw') is-invalid @enderror"
              onclick="document.getElementById('projTechDraft')?.focus()"
            >
              <div id="projTechChips" class="db-proj-tag-chips"></div>
              <input
                id="projTechDraft"
                type="text"
                class="db-proj-tag-input"
                placeholder="Ketik lalu tekan Enter..."
                autocomplete="off"
                maxlength="40"
              >
            </div>

            <div id="projTechSuggestions" class="db-proj-tech-suggest"></div>

            @error('tech_stack_raw')
              <div class="db-field-error">{{ $message }}</div>
            @enderror
          </div>
        </div>
      </section>
    </div>

    <!-- BARIS 2: TIM & PERAN (Full-Width Card dengan Grid 2 Kolom Adaptif) -->
    <section class="db-card db-proj-team-card" aria-label="Tim dan peran proyek">
      <div class="db-card__head">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;min-width:0;">
          <div>
            <div style="display:flex;align-items:center;gap:8px;">
              <h2 class="db-card__title">Tim &amp; Peran</h2>
              <span
                id="projectTeamModeBadge"
                class="ui-chip {{ $initialMemberCount > 1 ? 'ui-chip--sky' : '' }}"
              >{{ $initialMemberCount > 1 ? 'Tim · ' . $initialMemberCount . ' orang' : 'Individu' }}</span>
            </div>
            <div class="db-card__sub">Seret ikon titik atau gunakan panah untuk mengatur urutan. Pembimbing terkait otomatis mengikuti anggota.</div>
          </div>
        </div>

        <button type="button" class="db-btn db-btn--sm" style="flex-shrink:0;" onclick="addProjectMemberRow()">
          <x-ui.icon name="plus" size="14" />
          <span>Tambah Anggota Tim</span>
        </button>
      </div>

      <div class="db-card__body" style="display:grid;gap:12px;">
        <div id="projectMembersContainer" class="db-proj-members-grid {{ $initialMemberCount <= 1 ? 'is-single' : '' }}">
          @foreach ($initialMembers as $mIdx => $mem)
            @php
              $mId = (int) ($mem['intern_id'] ?? 0);
              $isLockedSelf = $user->isIntern() && ($mId === $ownInternId || ($isEdit && $mId === $leadInternId));
              $isPinnedLead = ! $isManager && $mId === $leadInternId;
              $matchedOpt = $teammateById[$mId] ?? null;
              $displayName = $matchedOpt['name'] ?? ($mId === $ownInternId ? $user->name : ($proj?->intern?->user?->name ?? ''));
              $displayInst = $matchedOpt['institution'] ?? '';
              $displayInitials = $matchedOpt['initials'] ?? ($displayName !== '' ? \App\Models\InternProject::initialsOf($displayName) : '?');
            @endphp
            <div
              class="db-proj-member-item"
              data-member-row
              data-locked="{{ $isLockedSelf ? '1' : '0' }}"
              data-pinned-lead="{{ $isPinnedLead ? '1' : '0' }}"
            >
              <div class="db-proj-member-item__top">
                <button
                  type="button"
                  class="db-proj-drag-handle"
                  data-member-drag-handle
                  title="{{ $isPinnedLead ? 'Koordinator tetap di urutan pertama' : 'Seret untuk mengubah urutan anggota' }}"
                  aria-label="Seret untuk mengubah urutan anggota"
                  @disabled($isPinnedLead)
                  style="{{ $initialMemberCount > 1 ? '' : 'display:none;' }}"
                >
                  <x-ui.icon name="grip-vertical" size="14" />
                </button>

                <span class="db-proj-member-item__avatar" data-member-avatar aria-hidden="true">{{ $displayInitials }}</span>

                <div class="db-proj-member-item__who">
                  @if ($isLockedSelf)
                    <input type="hidden" name="members[{{ $mIdx }}][intern_id]" value="{{ $mId }}" data-member-id>
                    <div class="db-proj-member-locked">
                      <span class="db-proj-member-locked__name">{{ $displayName ?: 'Peserta' }}</span>
                      @if ($displayInst !== '')
                        <span class="db-proj-member-locked__inst">{{ $displayInst }}</span>
                      @endif
                    </div>
                  @else
                    <div class="db-proj-picker" data-member-picker>
                      <input type="hidden" name="members[{{ $mIdx }}][intern_id]" value="{{ $mId ?: '' }}" data-member-id>
                      <button
                        type="button"
                        class="db-proj-picker__trigger {{ $mId > 0 ? '' : 'is-placeholder' }}"
                        data-picker-trigger
                        aria-haspopup="listbox"
                        aria-expanded="false"
                      >
                        <span class="db-proj-picker__value" data-picker-label>
                          @if ($displayName !== '')
                            <span class="db-proj-picker__name">{{ $displayName }}</span>
                            @if ($displayInst !== '')
                              <span class="db-proj-picker__inst">{{ $displayInst }}</span>
                            @endif
                          @else
                            <span class="db-proj-picker__placeholder">Pilih peserta...</span>
                          @endif
                        </span>
                        <x-ui.icon name="chevron-down" size="14" class="db-proj-picker__chev" />
                      </button>
                      <div class="db-proj-picker__menu" data-picker-menu hidden>
                        <div class="db-proj-picker__search-wrap">
                          <x-ui.icon name="search" size="13" />
                          <input type="search" class="db-proj-picker__search" data-picker-search placeholder="Cari nama atau kampus..." autocomplete="off">
                        </div>
                        <div class="db-proj-picker__list" role="listbox" data-picker-list></div>
                      </div>
                    </div>
                  @endif
                </div>

                @unless ($isLockedSelf)
                  <button
                    type="button"
                    class="db-btn db-btn--ghost db-btn--sm db-proj-member-item__rm"
                    onclick="removeProjectMemberRow(this)"
                    title="Hapus anggota"
                    aria-label="Hapus anggota"
                    data-member-remove
                  >
                    <x-ui.icon name="x" size="14" />
                  </button>
                @endunless
              </div>

              <div class="db-proj-member-item__role-block">
                <span class="db-proj-member-item__role-label" aria-hidden="true">Berperan sebagai</span>
                <div class="db-proj-role-combo" data-role-combo>
                  <input
                    type="text"
                    name="members[{{ $mIdx }}][role_name]"
                    value="{{ $mem['role_name'] ?? '' }}"
                    maxlength="80"
                    autocomplete="off"
                    placeholder="Pilih atau ketik peran..."
                    aria-label="Peran anggota"
                    class="db-input db-proj-role-input"
                    data-member-role
                  >
                  <button
                    type="button"
                    class="db-proj-role-combo__toggle"
                    data-role-toggle
                    title="Pilih peran dari saran"
                    aria-label="Pilih peran dari saran"
                    aria-expanded="false"
                  >
                    <x-ui.icon name="chevron-down" size="14" />
                  </button>
                  <div class="db-proj-role-combo__menu" data-role-menu role="listbox" hidden></div>
                </div>
              </div>

              <div class="db-proj-member-item__foot" data-member-foot>
                <div style="display:flex;align-items:center;gap:6px;min-width:0;">
                  @if ($isLockedSelf)
                    <span class="db-proj-lead-tag {{ $mId === $leadInternId ? 'is-lead' : '' }}" data-lead-badge>
                      {{ $mId === $leadInternId ? 'Koordinator' : 'Anda' }}
                    </span>
                  @elseif ($isManager)
                    <span class="db-proj-lead-tag is-lead" data-manager-lead-badge style="{{ ($mIdx === 0 && $initialMemberCount > 1) ? '' : 'display:none;' }}">Koordinator</span>
                    <button
                      type="button"
                      class="db-proj-promote-btn"
                      onclick="promoteProjectLead(this)"
                      data-member-promote
                      style="{{ ($mIdx > 0 && $initialMemberCount > 1) ? '' : 'display:none;' }}"
                    >
                      Jadikan Koordinator
                    </button>
                  @endif
                </div>

                <div class="db-proj-order-btns" data-member-order-btns style="{{ $initialMemberCount > 1 ? '' : 'display:none;' }}">
                  <button
                    type="button"
                    class="db-proj-order-btn"
                    onclick="moveProjectMemberRow(this, -1)"
                    title="Pindah ke urutan sebelumnya"
                    aria-label="Pindah ke urutan sebelumnya"
                    data-member-up
                  >
                    <x-ui.icon name="arrow-up" size="12" />
                  </button>
                  <button
                    type="button"
                    class="db-proj-order-btn"
                    onclick="moveProjectMemberRow(this, 1)"
                    title="Pindah ke urutan berikutnya"
                    aria-label="Pindah ke urutan berikutnya"
                    data-member-down
                  >
                    <x-ui.icon name="arrow-down" size="12" />
                  </button>
                </div>
              </div>
            </div>
          @endforeach
        </div>

        @if ($hasMemberErrors)
          <div class="db-field-error">
            {{ $errors->first('members') ?: $errors->first('intern_id') ?: $errors->first('members.*.intern_id') ?: 'Pilih minimal 1 peserta magang yang valid.' }}
          </div>
        @endif
      </div>
    </section>

    <!-- BARIS 3: TAUTAN & DOKUMENTASI (Full-Width Card, Lebar Lega untuk URL & PDF) -->
    <section class="db-card" aria-label="Tautan dan dokumentasi proyek">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Tautan &amp; Dokumentasi</h2>
          <div class="db-card__sub">Lampirkan tautan repositori, live demo, desain, serta berkas PDF panduan pengguna.</div>
        </div>
      </div>

      <div class="db-card__body" style="display:grid;gap:22px;">
        <!-- Sub-blok A: Tautan Lampiran -->
        <div class="db-detail-bio-group">
          <div class="db-proj-subhead">
            <div class="db-detail-bio-group__label">
              Tautan Lampiran <span style="color:var(--db-danger);">*</span>
            </div>
            <span class="db-proj-subhead__note">Minimal 1 tautan wajib diisi (maks. 10)</span>
          </div>

          <div id="projectLinksContainer" style="display:grid;gap:10px;">
            @foreach ($initialLinks as $idx => $lnk)
              <div class="db-proj-link-row-edit" data-link-row>
                <span class="db-proj-link-row-edit__icon" data-link-icon aria-hidden="true"></span>
                <input
                  type="text"
                  name="links[{{ $idx }}][label]"
                  value="{{ $lnk['label'] ?? '' }}"
                  required
                  maxlength="80"
                  placeholder="Label (mis. GitHub)"
                  aria-label="Label tautan"
                  class="db-input @error('links.' . $idx . '.label') is-invalid @enderror"
                  data-link-label
                >
                <input
                  type="url"
                  name="links[{{ $idx }}][url]"
                  value="{{ $lnk['url'] ?? '' }}"
                  required
                  maxlength="500"
                  placeholder="https://..."
                  aria-label="URL tautan"
                  class="db-input db-proj-url-input @error('links.' . $idx . '.url') is-invalid @enderror"
                  data-link-url
                >
                <button
                  type="button"
                  class="db-btn db-btn--ghost db-btn--sm"
                  onclick="removeProjectLinkRow(this)"
                  title="Hapus tautan"
                  aria-label="Hapus tautan"
                  data-link-remove
                >
                  <x-ui.icon name="trash-2" size="14" />
                </button>
              </div>
            @endforeach
          </div>

          @if ($hasLinkErrors)
            <div class="db-field-error">
              {{ $errors->first('links') ?: $errors->first('links.*.label') ?: $errors->first('links.*.url') ?: 'Periksa kembali label dan URL pada tautan lampiran.' }}
            </div>
          @endif

          <div class="db-proj-link-tools">
            <button type="button" class="db-btn db-btn--sm" onclick="addProjectLinkRow()">
              <x-ui.icon name="plus" size="14" />
              <span>Tambah Tautan</span>
            </button>

            <div class="db-proj-preset-row">
              <span class="db-proj-preset-row__label">Tambah cepat:</span>
              @foreach (\App\Models\InternProject::LINK_PRESETS as $preset)
                @php
                  $presetIcon = \App\Models\InternProject::detectLinkIcon('', $preset);
                  $presetIconStyle = $presetIcon === 'globe'
                      ? 'color:var(--p-accent);'
                      : ($presetIcon === 'file-text' ? 'color:var(--u-muted);' : '');
                @endphp
                <button type="button" class="db-proj-preset-chip" onclick="addProjectLinkRow({{ Js::from($preset) }})">
                  <span class="db-proj-preset-chip__icon" aria-hidden="true">
                    <x-ui.icon :name="$presetIcon" size="13" :style="$presetIconStyle" />
                  </span>
                  <span>{{ $preset }}</span>
                </button>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Sub-blok B: Berkas PDF User Guide (3-State Machine + Real Drag & Drop) -->
        <div class="db-detail-bio-group">
          <div class="db-proj-subhead">
            <div class="db-detail-bio-group__label">Dokumentasi PDF</div>
            <span class="db-proj-subhead__note">Opsional · format .pdf maks. 10MB</span>
          </div>

          <input
            id="projFormDoc"
            type="file"
            name="document_file"
            accept=".pdf,application/pdf"
            style="display:none;"
          >
          <input
            id="projRemoveDocInput"
            type="hidden"
            name="remove_document"
            value="{{ $initialRemoveDoc }}"
          >

          @if ($isEdit && $proj->document_path)
            <div
              id="projDocExistingCard"
              class="db-proj-doc-row"
              style="{{ $initialRemoveDoc === '1' ? 'display:none;' : '' }}"
            >
              <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
                <span class="db-proj-link-row__icon db-proj-link-row__icon--pdf" aria-hidden="true">
                  <x-ui.icon name="file-pdf-box" size="18" />
                </span>
                <div style="min-width:0;">
                  <div class="db-proj-link-row__label">{{ $proj->document_display_name }}</div>
                  <div class="db-proj-link-row__url">Berkas PDF tersimpan</div>
                </div>
              </div>

              <div style="display:flex;flex-wrap:wrap;gap:6px;flex-shrink:0;">
                @if ($existingDocPreviewUrl)
                  <button
                    type="button"
                    class="db-btn db-btn--sm"
                    onclick="openPdfPreview({{ Js::from($existingDocPreviewUrl) }}, {{ Js::from($proj->document_display_name . ' — ' . $proj->title) }}, {{ Js::from($existingDocDownloadUrl) }})"
                  >Preview</button>
                @endif
                <button type="button" class="db-btn db-btn--sm" onclick="triggerProjectDocPicker()">Ganti</button>
                <button type="button" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);" onclick="markProjectDocRemoved(true)">Hapus</button>
              </div>
            </div>

            <div
              id="projDocRemovedNotice"
              class="db-proj-doc-undo"
              style="{{ $initialRemoveDoc === '1' ? '' : 'display:none;' }}"
            >
              <span>Berkas <strong>{{ $proj->document_display_name }}</strong> akan dihapus saat perubahan disimpan.</span>
              <button type="button" class="db-btn db-btn--sm" onclick="markProjectDocRemoved(false)">Urungkan</button>
            </div>
          @endif

          <div id="projDocSelectedCard" class="db-proj-doc-row db-proj-doc-row--selected" style="display:none;">
            <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1;">
              <span class="db-proj-link-row__icon db-proj-link-row__icon--pdf" aria-hidden="true">
                <x-ui.icon name="file-pdf-box" size="18" />
              </span>
              <div style="min-width:0;">
                <div id="projDocSelectedName" class="db-proj-link-row__label">—</div>
                <div id="projDocSelectedMeta" class="db-proj-link-row__url">Siap diunggah</div>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
              <span class="ui-chip ui-chip--green">Siap diunggah</span>
              <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="clearSelectedProjectDoc()">Batalkan</button>
            </div>
          </div>

          <label
            id="projDocDropzone"
            class="db-proj-dropzone @error('document_file') is-invalid @enderror"
            for="projFormDoc"
            style="{{ ($isEdit && $proj->document_path && $initialRemoveDoc !== '1') ? 'display:none;' : '' }}"
          >
            <span class="db-proj-dropzone__icon" aria-hidden="true">
              <x-ui.icon name="upload" size="18" />
            </span>
            <div style="min-width:0;flex:1;">
              <div class="db-proj-dropzone__title">
                Seret berkas PDF ke sini, atau <span style="color:var(--p-accent);text-decoration:underline;text-underline-offset:2px;">pilih dari perangkat</span>
              </div>
              <div class="db-proj-dropzone__sub">User Guide, manual pengguna, atau laporan akhir (.pdf, maks. 10MB)</div>
            </div>
          </label>

          <div id="projDocClientError" class="db-field-error" style="display:none;"></div>
          @error('document_file')
            <div class="db-field-error">{{ $message }}</div>
          @enderror
        </div>
      </div>
    </section>

    <!-- Bottom Action Bar (Statis di bawah formulir, sejajar penuh tanpa ruang kosong) -->
    <div id="projectBottomActionBar" class="db-proj-bottom-bar" role="region" aria-label="Simpan perubahan proyek">
      <div class="db-proj-bottom-bar__status">
        <span id="projectDirtyDot" class="db-proj-bottom-bar__dot" aria-hidden="true"></span>
        <span id="projectDirtyLabel">Kolom bertanda <span style="color:var(--db-danger);">*</span> wajib diisi.</span>
      </div>
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
        <a href="{{ $backUrl }}" class="db-btn">Batal</a>
        <button type="submit" class="db-btn db-btn--primary" data-proj-submit-btn>
          <x-ui.icon name="check" size="15" />
          <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</span>
        </button>
      </div>
    </div>
  </form>
</div>

<script>
  (function () {
    const form = document.getElementById('projectEditorForm');
    if (!form) return;

    const signal = window.__prismaTabSignal || undefined;
    const TEAMMATE_OPTIONS = @json($teammateOptions);
    const ROLE_PRESETS = @json(\App\Models\InternProject::ROLE_PRESETS);
    const IS_MANAGER = @json($isManager);
    const CATEGORY_TECH_PRESETS = @json($categoryTechPresets);
    const spriteRoot = document.getElementById('projIconSprites');

    function iconHtml(name, extraClass) {
      const html = spriteRoot?.querySelector('[data-ic="' + name + '"]')?.innerHTML || '';
      if (!extraClass) return html;
      return html.replace('class="', 'class="' + extraClass + ' ');
    }

    function categoryIconHtml(catKey) {
      return spriteRoot?.querySelector('[data-cat-ic="' + catKey + '"]')?.innerHTML
        || spriteRoot?.querySelector('[data-cat-ic="LAINNYA"]')?.innerHTML
        || '';
    }

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function formatBytes(bytes) {
      if (!bytes || bytes < 1024) return (bytes || 0) + ' B';
      if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(0) + ' KB';
      return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
    }

    /* ================================================================
       1. DIRTY STATE & STATIC BOTTOM STATUS + UNSAVED CHANGES GUARD
    ================================================================ */
    let isDirty = false;
    let isSubmitting = false;

    const dirtyDot = document.getElementById('projectDirtyDot');
    const dirtyLabel = document.getElementById('projectDirtyLabel');

    function markDirty() {
      if (isDirty) return;
      isDirty = true;
      if (dirtyDot) dirtyDot.classList.add('is-dirty');
      if (dirtyLabel) dirtyLabel.textContent = 'Ada perubahan belum disimpan';
    }

    form.addEventListener('input', markDirty, { signal });
    form.addEventListener('change', markDirty, { signal });

    window.__prismaBeforeNavigate = function () {
      if (!isDirty || isSubmitting) return true;
      return window.confirm('Anda memiliki perubahan proyek yang belum disimpan. Tetap tinggalkan halaman ini?');
    };

    window.addEventListener('beforeunload', function (e) {
      if (!isDirty || isSubmitting) return;
      e.preventDefault();
      e.returnValue = '';
    }, { signal });

    if (signal) {
      signal.addEventListener('abort', function () {
        window.__prismaBeforeNavigate = null;
      }, { once: true });
    }

    /* ================================================================
       2. DESCRIPTION CHARACTER COUNTER
    ================================================================ */
    const descEl = document.getElementById('projFormDesc');
    const descCounter = document.getElementById('projDescCounter');
    function updateDescCounter() {
      if (!descEl || !descCounter) return;
      const len = descEl.value.length;
      descCounter.textContent = len.toLocaleString('id-ID') + ' / 4.000';
      descCounter.classList.toggle('is-near-limit', len >= 3600);
    }
    if (descEl) {
      descEl.addEventListener('input', updateDescCounter, { signal });
      updateDescCounter();
    }

    /* ================================================================
       3. CATEGORY ICON PREVIEW & INTERACTIVE TECH TAG INPUT
    ================================================================ */
    const catSelect = document.getElementById('projFormCategory');
    const catIconBox = document.getElementById('projCategoryIconPreview');
    const techHidden = document.getElementById('projFormTech');
    const techChipsEl = document.getElementById('projTechChips');
    const techDraftEl = document.getElementById('projTechDraft');
    const techCounterEl = document.getElementById('projTechCounter');
    const techSuggestEl = document.getElementById('projTechSuggestions');

    let techTags = (techHidden?.value || '')
      .split(',')
      .map(function (t) { return t.trim(); })
      .filter(Boolean)
      .slice(0, 12);

    function syncTechHidden() {
      if (techHidden) techHidden.value = techTags.join(', ');
    }

    function renderTechSuggestions() {
      if (!techSuggestEl) return;
      const cat = catSelect?.value || 'LAINNYA';
      const presets = CATEGORY_TECH_PRESETS[cat] || CATEGORY_TECH_PRESETS.LAINNYA;
      const existingLower = new Set(techTags.map(function (t) { return t.toLowerCase(); }));
      const available = presets.filter(function (p) { return !existingLower.has(p.toLowerCase()); });

      if (available.length === 0 || techTags.length >= 12) {
        techSuggestEl.innerHTML = '';
        techSuggestEl.style.display = 'none';
        return;
      }

      techSuggestEl.style.display = 'flex';
      techSuggestEl.innerHTML = '<span class="db-proj-preset-row__label">Saran:</span>' +
        available.map(function (p) {
          return '<button type="button" class="db-proj-preset-chip" data-tech-suggest="' + escapeHtml(p) + '">+ ' + escapeHtml(p) + '</button>';
        }).join('');
    }

    function renderTechTags() {
      if (!techChipsEl) return;
      techChipsEl.innerHTML = '';
      techTags.forEach(function (tag, idx) {
        const chip = document.createElement('span');
        chip.className = 'db-proj-stack-item db-proj-stack-item--editable';
        chip.innerHTML = '<span>' + escapeHtml(tag) + '</span>' +
          '<button type="button" class="db-proj-stack-item__rm" aria-label="Hapus ' + escapeHtml(tag) + '" data-tech-rm="' + idx + '">&times;</button>';
        techChipsEl.appendChild(chip);
      });
      if (techCounterEl) techCounterEl.textContent = techTags.length + ' / 12';
      if (techDraftEl) {
        techDraftEl.placeholder = techTags.length === 0 ? 'Ketik lalu tekan Enter...' : (techTags.length >= 12 ? 'Maks. 12 tag' : 'Tambah...');
        techDraftEl.disabled = techTags.length >= 12;
      }
      syncTechHidden();
      renderTechSuggestions();
    }

    function addTechTagsFromString(raw) {
      const parts = String(raw || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
      if (!parts.length) return;
      let changed = false;
      parts.forEach(function (tag) {
        if (techTags.length >= 12) return;
        const exists = techTags.some(function (t) { return t.toLowerCase() === tag.toLowerCase(); });
        if (!exists) {
          techTags.push(tag.slice(0, 40));
          changed = true;
        }
      });
      if (changed) {
        renderTechTags();
        markDirty();
      }
    }

    if (techChipsEl) {
      techChipsEl.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-tech-rm]');
        if (!btn) return;
        e.stopPropagation();
        const idx = Number(btn.getAttribute('data-tech-rm'));
        if (!Number.isNaN(idx)) {
          techTags.splice(idx, 1);
          renderTechTags();
          markDirty();
        }
      }, { signal });
    }

    if (techSuggestEl) {
      techSuggestEl.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-tech-suggest]');
        if (!btn) return;
        addTechTagsFromString(btn.getAttribute('data-tech-suggest'));
        if (techDraftEl && !techDraftEl.disabled) techDraftEl.focus();
      }, { signal });
    }

    if (techDraftEl) {
      techDraftEl.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ',') {
          e.preventDefault();
          if (techDraftEl.value.trim()) {
            addTechTagsFromString(techDraftEl.value);
            techDraftEl.value = '';
          }
        } else if (e.key === 'Backspace' && techDraftEl.value === '' && techTags.length > 0) {
          techTags.pop();
          renderTechTags();
          markDirty();
        }
      }, { signal });

      techDraftEl.addEventListener('blur', function () {
        if (techDraftEl.value.trim()) {
          addTechTagsFromString(techDraftEl.value);
          techDraftEl.value = '';
        }
      }, { signal });

      techDraftEl.addEventListener('paste', function (e) {
        const text = e.clipboardData?.getData('text') || '';
        if (text.includes(',')) {
          e.preventDefault();
          addTechTagsFromString(text);
          techDraftEl.value = '';
        }
      }, { signal });
    }

    function updateCategoryPreview() {
      if (!catSelect || !catIconBox) return;
      catIconBox.innerHTML = categoryIconHtml(catSelect.value || 'LAINNYA');
      renderTechSuggestions();
    }

    if (catSelect) {
      catSelect.addEventListener('change', updateCategoryPreview, { signal });
      updateCategoryPreview();
    }
    renderTechTags();

    /* ================================================================
       4. DYNAMIC LINKS WITH LIVE BRAND ICON & SMART AUTO-LABEL
    ================================================================ */
    function detectLinkMeta(url, label) {
      const hay = (String(url || '') + ' ' + String(label || '')).toLowerCase();
      if (hay.includes('github')) {
        return { icon: 'brand-github', autoLabel: 'GitHub' };
      }
      if (hay.includes('gitlab') || hay.includes('bitbucket') || hay.includes('repo')) {
        return { icon: 'code', autoLabel: hay.includes('gitlab') ? 'GitLab' : 'Repositori' };
      }
      if (hay.includes('youtube') || hay.includes('youtu.be') || hay.includes('vimeo') || hay.includes('video')) {
        return { icon: 'brand-youtube', autoLabel: 'Demo YouTube' };
      }
      if (hay.includes('figma')) {
        return { icon: 'brand-figma', autoLabel: 'Desain Figma' };
      }
      if (hay.includes('drive.google') || hay.includes('drive')) {
        return { icon: 'brand-gdrive', autoLabel: 'User Guide Drive' };
      }
      if (hay.includes('docs.google') || hay.includes('notion') || hay.includes('guide') || hay.includes('manual') || hay.includes('dokumentasi')) {
        return {
          icon: 'file-text',
          autoLabel: hay.includes('notion') ? 'Dokumentasi Notion' : 'Dokumentasi',
        };
      }
      return { icon: 'globe', autoLabel: '' };
    }

    function syncLinkRowVisual(row, tryAutoLabel) {
      const iconEl = row.querySelector('[data-link-icon]');
      const labelEl = row.querySelector('[data-link-label]');
      const urlEl = row.querySelector('[data-link-url]');
      if (!iconEl || !urlEl) return;

      const meta = detectLinkMeta(urlEl.value, labelEl?.value);
      iconEl.innerHTML = iconHtml(meta.icon) || iconHtml('globe');
      iconEl.setAttribute('data-tone', meta.icon);

      if (tryAutoLabel && labelEl && !labelEl.value.trim() && meta.autoLabel) {
        labelEl.value = meta.autoLabel;
      }
    }

    function normalizeUrlInput(urlEl) {
      const v = urlEl.value.trim();
      if (v !== '' && !/^https?:\/\//i.test(v) && /^[a-z0-9-]+(\.[a-z0-9-]+)+/i.test(v)) {
        urlEl.value = 'https://' + v;
      }
    }

    function bindLinkRowEvents(row) {
      const labelEl = row.querySelector('[data-link-label]');
      const urlEl = row.querySelector('[data-link-url]');
      if (urlEl) {
        urlEl.addEventListener('input', function () { syncLinkRowVisual(row, true); }, { signal });
        urlEl.addEventListener('blur', function () {
          normalizeUrlInput(urlEl);
          syncLinkRowVisual(row, true);
        }, { signal });
      }
      if (labelEl) {
        labelEl.addEventListener('input', function () { syncLinkRowVisual(row, false); }, { signal });
      }
      syncLinkRowVisual(row, false);
    }

    function reindexProjectLinks() {
      const container = document.getElementById('projectLinksContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-link-row]');
      rows.forEach(function (row, idx) {
        const labelInp = row.querySelector('[data-link-label]');
        const urlInp = row.querySelector('[data-link-url]');
        const rmBtn = row.querySelector('[data-link-remove]');
        if (labelInp) labelInp.name = 'links[' + idx + '][label]';
        if (urlInp) urlInp.name = 'links[' + idx + '][url]';
        if (rmBtn) rmBtn.disabled = rows.length <= 1;
      });
    }

    window.addProjectLinkRow = function (presetLabel) {
      const container = document.getElementById('projectLinksContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-link-row]');

      if (presetLabel) {
        for (let i = 0; i < rows.length; i++) {
          const l = rows[i].querySelector('[data-link-label]');
          const u = rows[i].querySelector('[data-link-url]');
          if (l && u && !l.value.trim() && !u.value.trim()) {
            l.value = presetLabel;
            syncLinkRowVisual(rows[i], false);
            u.focus();
            markDirty();
            return;
          }
        }
      }

      if (rows.length >= 10) {
        if (typeof showToast === 'function') showToast('Maksimal 10 tautan lampiran per proyek.', 'err', 3000);
        return;
      }

      const idx = rows.length;
      const row = document.createElement('div');
      row.className = 'db-proj-link-row-edit';
      row.setAttribute('data-link-row', '');
      row.innerHTML =
        '<span class="db-proj-link-row-edit__icon" data-link-icon aria-hidden="true"></span>' +
        '<input type="text" name="links[' + idx + '][label]" required maxlength="80" placeholder="Label (mis. GitHub)" aria-label="Label tautan" class="db-input" data-link-label>' +
        '<input type="url" name="links[' + idx + '][url]" required maxlength="500" placeholder="https://..." aria-label="URL tautan" class="db-input db-proj-url-input" data-link-url>' +
        '<button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="removeProjectLinkRow(this)" title="Hapus tautan" aria-label="Hapus tautan" data-link-remove>' + iconHtml('trash-2') + '</button>';

      container.appendChild(row);
      bindLinkRowEvents(row);
      reindexProjectLinks();
      markDirty();

      const lInp = row.querySelector('[data-link-label]');
      const uInp = row.querySelector('[data-link-url]');
      if (presetLabel && lInp && uInp) {
        lInp.value = presetLabel;
        syncLinkRowVisual(row, false);
        uInp.focus();
      } else if (lInp) {
        lInp.focus();
      }
    };

    window.removeProjectLinkRow = function (btn) {
      const container = document.getElementById('projectLinksContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-link-row]');
      if (rows.length <= 1) return;
      const row = btn.closest('[data-link-row]');
      if (row) row.remove();
      reindexProjectLinks();
      markDirty();
    };

    document.querySelectorAll('#projectLinksContainer [data-link-row]').forEach(bindLinkRowEvents);
    reindexProjectLinks();

    /* ================================================================
       5. PDF 3-STATE MACHINE + REAL DRAG & DROP
    ================================================================ */
    const docInput = document.getElementById('projFormDoc');
    const removeDocInput = document.getElementById('projRemoveDocInput');
    const existingDocCard = document.getElementById('projDocExistingCard');
    const removedDocNotice = document.getElementById('projDocRemovedNotice');
    const selectedDocCard = document.getElementById('projDocSelectedCard');
    const selectedDocName = document.getElementById('projDocSelectedName');
    const selectedDocMeta = document.getElementById('projDocSelectedMeta');
    const docDropzone = document.getElementById('projDocDropzone');
    const docClientError = document.getElementById('projDocClientError');
    const MAX_PDF_BYTES = 10 * 1024 * 1024;

    function showDocError(msg) {
      if (!docClientError) return;
      docClientError.textContent = msg || '';
      docClientError.style.display = msg ? '' : 'none';
    }

    function syncPdfViewState() {
      const file = docInput?.files && docInput.files[0];
      const markedRemoved = removeDocInput?.value === '1';
      const hasExisting = Boolean(existingDocCard);

      if (file) {
        if (selectedDocCard) selectedDocCard.style.display = '';
        if (selectedDocName) selectedDocName.textContent = file.name;
        if (selectedDocMeta) selectedDocMeta.textContent = 'Berkas PDF baru · ' + formatBytes(file.size);
        if (existingDocCard) existingDocCard.style.display = 'none';
        if (removedDocNotice) removedDocNotice.style.display = 'none';
        if (docDropzone) docDropzone.style.display = 'none';
        return;
      }

      if (selectedDocCard) selectedDocCard.style.display = 'none';
      if (hasExisting) {
        existingDocCard.style.display = markedRemoved ? 'none' : '';
        if (removedDocNotice) removedDocNotice.style.display = markedRemoved ? '' : 'none';
        if (docDropzone) docDropzone.style.display = markedRemoved ? '' : 'none';
      } else if (docDropzone) {
        docDropzone.style.display = '';
      }
    }

    function validateAndAcceptPdf(file) {
      showDocError('');
      if (!file) {
        syncPdfViewState();
        return;
      }
      const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
      if (!isPdf) {
        if (docInput) docInput.value = '';
        showDocError('Hanya berkas berformat .pdf yang diperbolehkan.');
        syncPdfViewState();
        return;
      }
      if (file.size > MAX_PDF_BYTES) {
        if (docInput) docInput.value = '';
        showDocError('Ukuran berkas PDF melebihi batas maksimal 10MB (' + formatBytes(file.size) + ').');
        syncPdfViewState();
        return;
      }
      if (removeDocInput) removeDocInput.value = '0';
      syncPdfViewState();
      markDirty();
    }

    if (docInput) {
      docInput.addEventListener('change', function () {
        validateAndAcceptPdf(docInput.files && docInput.files[0]);
      }, { signal });
    }

    window.triggerProjectDocPicker = function () {
      if (docInput) docInput.click();
    };

    window.markProjectDocRemoved = function (removed) {
      showDocError('');
      if (removeDocInput) removeDocInput.value = removed ? '1' : '0';
      syncPdfViewState();
      markDirty();
    };

    window.clearSelectedProjectDoc = function () {
      showDocError('');
      if (docInput) docInput.value = '';
      syncPdfViewState();
    };

    if (docDropzone) {
      ['dragenter', 'dragover'].forEach(function (evName) {
        docDropzone.addEventListener(evName, function (e) {
          e.preventDefault();
          e.stopPropagation();
          docDropzone.classList.add('is-dragover');
        }, { signal });
      });
      ['dragleave', 'drop'].forEach(function (evName) {
        docDropzone.addEventListener(evName, function (e) {
          e.preventDefault();
          e.stopPropagation();
          docDropzone.classList.remove('is-dragover');
        }, { signal });
      });
      docDropzone.addEventListener('drop', function (e) {
        const files = e.dataTransfer?.files;
        if (!files || !files.length) return;
        const file = files[0];
        if (docInput && typeof DataTransfer !== 'undefined') {
          const dt = new DataTransfer();
          dt.items.add(file);
          docInput.files = dt.files;
        }
        validateAndAcceptPdf(file);
      }, { signal });
    }

    syncPdfViewState();

    /* ================================================================
       6. SEARCHABLE PARTICIPANT PICKER, CUSTOM ROLE COMBOBOX & DRAG REORDER
    ================================================================ */
    function closeAllRoleMenus(exceptCombo) {
      document.querySelectorAll('[data-role-combo]').forEach(function (combo) {
        if (combo === exceptCombo) return;
        const menu = combo.querySelector('[data-role-menu]');
        const toggle = combo.querySelector('[data-role-toggle]');
        if (menu) menu.hidden = true;
        if (toggle) toggle.setAttribute('aria-expanded', 'false');
        combo.classList.remove('is-open');
      });
    }

    function renderRoleMenu(combo, filterQuery) {
      const menu = combo.querySelector('[data-role-menu]');
      const input = combo.querySelector('[data-member-role]');
      if (!menu || !input) return;

      const currentVal = input.value.trim();
      const q = (filterQuery || '').trim().toLowerCase();
      const items = q
        ? ROLE_PRESETS.filter(function (r) { return r.toLowerCase().includes(q); })
        : ROLE_PRESETS;

      const checkSvg = iconHtml('check');
      let html = items.map(function (role) {
        const isCurrent = currentVal.toLowerCase() === role.toLowerCase();
        return '<button type="button" role="option" aria-selected="' + (isCurrent ? 'true' : 'false') + '" class="db-proj-role-combo__opt ' + (isCurrent ? 'is-selected' : '') + '" data-role-val="' + escapeHtml(role) + '">' +
          '<span>' + escapeHtml(role) + '</span>' +
          (isCurrent ? '<span class="db-proj-role-combo__check">' + checkSvg + '</span>' : '') +
        '</button>';
      }).join('');

      if (!items.length && currentVal !== '') {
        html = '<div class="db-proj-role-combo__hint">Gunakan peran kustom: <strong>' + escapeHtml(currentVal) + '</strong></div>';
      }

      menu.innerHTML = html;
    }

    function openRoleMenu(combo, showAll) {
      const menu = combo.querySelector('[data-role-menu]');
      const toggle = combo.querySelector('[data-role-toggle]');
      const input = combo.querySelector('[data-member-role]');
      if (!menu || !input) return;

      closeAllMemberPickers();
      closeAllRoleMenus(combo);
      renderRoleMenu(combo, showAll ? '' : input.value);
      menu.hidden = false;
      if (toggle) toggle.setAttribute('aria-expanded', 'true');
      combo.classList.add('is-open');
    }

    function bindRoleCombo(combo) {
      const input = combo.querySelector('[data-member-role]');
      const toggle = combo.querySelector('[data-role-toggle]');
      const menu = combo.querySelector('[data-role-menu]');
      if (!input || !toggle || !menu) return;

      toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        if (menu.hidden) {
          input.focus();
          if (menu.hidden) openRoleMenu(combo, true);
        } else {
          closeAllRoleMenus();
        }
      }, { signal });

      input.addEventListener('focus', function () {
        openRoleMenu(combo, true);
      }, { signal });

      input.addEventListener('input', function () {
        openRoleMenu(combo, false);
      }, { signal });

      input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          closeAllRoleMenus();
        } else if (e.key === 'ArrowDown' && menu.hidden) {
          e.preventDefault();
          openRoleMenu(combo, true);
        }
      }, { signal });

      menu.addEventListener('click', function (e) {
        const opt = e.target.closest('[data-role-val]');
        if (!opt) return;
        e.stopPropagation();
        input.value = opt.getAttribute('data-role-val') || '';
        closeAllRoleMenus();
        markDirty();
      }, { signal });
    }

    function closeAllMemberPickers(exceptPicker) {
      document.querySelectorAll('[data-member-picker]').forEach(function (picker) {
        if (picker === exceptPicker) return;
        const menu = picker.querySelector('[data-picker-menu]');
        const trigger = picker.querySelector('[data-picker-trigger]');
        if (menu) menu.hidden = true;
        if (trigger) trigger.setAttribute('aria-expanded', 'false');
        picker.classList.remove('is-open');
      });
    }

    function getUsedMemberIds(excludeRow) {
      const used = new Set();
      document.querySelectorAll('#projectMembersContainer [data-member-row]').forEach(function (row) {
        if (row === excludeRow) return;
        const idEl = row.querySelector('[data-member-id]');
        if (idEl && idEl.value) used.add(String(idEl.value));
      });
      return used;
    }

    function renderPickerOptions(picker, query) {
      const row = picker.closest('[data-member-row]');
      const listEl = picker.querySelector('[data-picker-list]');
      const idEl = picker.querySelector('[data-member-id]');
      if (!listEl || !idEl) return;

      const q = (query || '').trim().toLowerCase();
      const usedIds = getUsedMemberIds(row);
      const currentVal = String(idEl.value || '');

      const matches = TEAMMATE_OPTIONS.filter(function (opt) {
        const sid = String(opt.id);
        if (usedIds.has(sid) && sid !== currentVal) return false;
        if (!q) return true;
        return opt.name.toLowerCase().includes(q) || opt.institution.toLowerCase().includes(q);
      });

      if (!matches.length) {
        listEl.innerHTML = '<div class="db-proj-picker__empty">Peserta tidak ditemukan</div>';
        return;
      }

      listEl.innerHTML = matches.map(function (opt) {
        const isSelected = String(opt.id) === currentVal;
        return '<button type="button" role="option" aria-selected="' + (isSelected ? 'true' : 'false') + '" class="db-proj-picker__opt ' + (isSelected ? 'is-selected' : '') + '" data-opt-id="' + opt.id + '">' +
          '<span class="db-proj-picker__opt-avatar">' + escapeHtml(opt.initials) + '</span>' +
          '<span class="db-proj-picker__opt-text">' +
            '<span class="db-proj-picker__opt-name">' + escapeHtml(opt.name) + '</span>' +
            (opt.institution ? '<span class="db-proj-picker__opt-inst">' + escapeHtml(opt.institution) + '</span>' : '') +
          '</span>' +
        '</button>';
      }).join('');
    }

    function selectPickerMember(picker, optId) {
      const opt = TEAMMATE_OPTIONS.find(function (o) { return String(o.id) === String(optId); });
      const row = picker.closest('[data-member-row]');
      const idEl = picker.querySelector('[data-member-id]');
      const trigger = picker.querySelector('[data-picker-trigger]');
      const labelWrap = picker.querySelector('[data-picker-label]');
      const avatarEl = row?.querySelector('[data-member-avatar]');
      if (!opt || !idEl || !labelWrap) return;

      idEl.value = String(opt.id);
      if (trigger) trigger.classList.remove('is-placeholder', 'is-invalid');
      labelWrap.innerHTML =
        '<span class="db-proj-picker__name">' + escapeHtml(opt.name) + '</span>' +
        (opt.institution ? '<span class="db-proj-picker__inst">' + escapeHtml(opt.institution) + '</span>' : '');
      if (avatarEl) avatarEl.textContent = opt.initials;

      closeAllMemberPickers();
      markDirty();
    }

    function bindMemberPicker(picker) {
      const trigger = picker.querySelector('[data-picker-trigger]');
      const menu = picker.querySelector('[data-picker-menu]');
      const search = picker.querySelector('[data-picker-search]');
      const list = picker.querySelector('[data-picker-list]');
      if (!trigger || !menu || !search || !list) return;

      trigger.addEventListener('click', function (e) {
        e.stopPropagation();
        const willOpen = menu.hidden;
        closeAllRoleMenus();
        closeAllMemberPickers(willOpen ? picker : null);
        menu.hidden = !willOpen;
        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        picker.classList.toggle('is-open', willOpen);
        if (willOpen) {
          search.value = '';
          renderPickerOptions(picker, '');
          setTimeout(function () { search.focus(); }, 10);
        }
      }, { signal });

      search.addEventListener('input', function () {
        renderPickerOptions(picker, search.value);
      }, { signal });

      search.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
          e.preventDefault();
          closeAllMemberPickers();
          trigger.focus();
        } else if (e.key === 'Enter') {
          e.preventDefault();
          const firstOpt = list.querySelector('[data-opt-id]');
          if (firstOpt) selectPickerMember(picker, firstOpt.getAttribute('data-opt-id'));
        }
      }, { signal });

      list.addEventListener('click', function (e) {
        const optBtn = e.target.closest('[data-opt-id]');
        if (!optBtn) return;
        e.stopPropagation();
        selectPickerMember(picker, optBtn.getAttribute('data-opt-id'));
      }, { signal });
    }

    document.addEventListener('click', function (e) {
      if (!e.target.closest('[data-member-picker]')) closeAllMemberPickers();
      if (!e.target.closest('[data-role-combo]')) closeAllRoleMenus();
    }, { signal });

    /* Drag-and-Drop Reorder (mendukung grid 2 kolom maupun 1 kolom) */
    let draggedMemberRow = null;
    let dragAllowedForRow = null;

    function clearMemberDropMarkers() {
      document.querySelectorAll('#projectMembersContainer [data-member-row]').forEach(function (r) {
        r.classList.remove('is-drop-before', 'is-drop-after');
      });
    }

    function isDropAfterTarget(e, targetRow) {
      const rect = targetRow.getBoundingClientRect();
      const container = document.getElementById('projectMembersContainer');
      const isTwoCol = container && !container.classList.contains('is-single') && rect.width < container.clientWidth * 0.75;
      if (isTwoCol) {
        return (e.clientX - rect.left) > (rect.width / 2);
      }
      return (e.clientY - rect.top) > (rect.height / 2);
    }

    function bindMemberDragRow(row) {
      const handle = row.querySelector('[data-member-drag-handle]');
      if (handle) {
        handle.addEventListener('pointerdown', function () {
          if (row.getAttribute('data-pinned-lead') === '1') return;
          dragAllowedForRow = row;
          row.setAttribute('draggable', 'true');
        }, { signal });
      }

      row.addEventListener('pointerup', function () {
        if (dragAllowedForRow === row && !draggedMemberRow) {
          row.removeAttribute('draggable');
          dragAllowedForRow = null;
        }
      }, { signal });

      row.addEventListener('dragstart', function (e) {
        if (dragAllowedForRow !== row || row.getAttribute('data-pinned-lead') === '1') {
          e.preventDefault();
          return;
        }
        draggedMemberRow = row;
        closeAllMemberPickers();
        closeAllRoleMenus();
        row.classList.add('is-dragging');
        if (e.dataTransfer) {
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', 'member-row');
        }
      }, { signal });

      row.addEventListener('dragover', function (e) {
        if (!draggedMemberRow || draggedMemberRow === row) return;
        if (row.getAttribute('data-pinned-lead') === '1') return;
        e.preventDefault();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';

        clearMemberDropMarkers();
        row.classList.add(isDropAfterTarget(e, row) ? 'is-drop-after' : 'is-drop-before');
      }, { signal });

      row.addEventListener('drop', function (e) {
        if (!draggedMemberRow || draggedMemberRow === row) return;
        if (row.getAttribute('data-pinned-lead') === '1') return;
        e.preventDefault();

        const container = document.getElementById('projectMembersContainer');
        if (!container) return;

        if (isDropAfterTarget(e, row)) {
          container.insertBefore(draggedMemberRow, row.nextElementSibling);
        } else {
          container.insertBefore(draggedMemberRow, row);
        }

        clearMemberDropMarkers();
        reindexProjectMembers();
        markDirty();
      }, { signal });

      row.addEventListener('dragend', function () {
        row.classList.remove('is-dragging');
        row.removeAttribute('draggable');
        draggedMemberRow = null;
        dragAllowedForRow = null;
        clearMemberDropMarkers();
      }, { signal });
    }

    function reindexProjectMembers() {
      const container = document.getElementById('projectMembersContainer');
      if (!container) return;
      const rows = Array.from(container.querySelectorAll('[data-member-row]'));
      const isTeam = rows.length > 1;
      const hasPinnedLead = rows.length > 0 && rows[0].getAttribute('data-pinned-lead') === '1';

      container.classList.toggle('is-single', !isTeam);

      rows.forEach(function (row, idx) {
        const idField = row.querySelector('[data-member-id]');
        const roleField = row.querySelector('[data-member-role]');
        const rmBtn = row.querySelector('[data-member-remove]');
        const promoteBtn = row.querySelector('[data-member-promote]');
        const mgrLeadBadge = row.querySelector('[data-manager-lead-badge]');
        const dragHandle = row.querySelector('[data-member-drag-handle]');
        const orderBtns = row.querySelector('[data-member-order-btns]');
        const upBtn = row.querySelector('[data-member-up]');
        const downBtn = row.querySelector('[data-member-down]');
        const foot = row.querySelector('[data-member-foot]');
        const isPinned = row.getAttribute('data-pinned-lead') === '1';

        if (idField) idField.name = 'members[' + idx + '][intern_id]';
        if (roleField) roleField.name = 'members[' + idx + '][role_name]';
        if (rmBtn) rmBtn.disabled = rows.length <= 1;
        if (mgrLeadBadge) mgrLeadBadge.style.display = (idx === 0 && isTeam) ? '' : 'none';
        if (promoteBtn) promoteBtn.style.display = (idx > 0 && isTeam) ? '' : 'none';
        if (dragHandle) dragHandle.style.display = isTeam ? '' : 'none';
        if (orderBtns) orderBtns.style.display = (isTeam && !isPinned) ? 'inline-flex' : 'none';
        if (upBtn) upBtn.disabled = isPinned || idx === 0 || (hasPinnedLead && idx === 1);
        if (downBtn) downBtn.disabled = isPinned || idx === rows.length - 1;

        if (foot) {
          const leftVisible = Array.from(foot.firstElementChild?.children || []).some(function (ch) {
            return ch.style.display !== 'none';
          });
          const rightVisible = orderBtns && orderBtns.style.display !== 'none';
          foot.style.display = (leftVisible || rightVisible) ? 'flex' : 'none';
        }
      });

      const badge = document.getElementById('projectTeamModeBadge');
      if (badge) {
        badge.textContent = isTeam ? ('Tim · ' + rows.length + ' orang') : 'Individu';
        badge.className = 'ui-chip' + (isTeam ? ' ui-chip--sky' : '');
      }
    }

    window.moveProjectMemberRow = function (btn, delta) {
      const container = document.getElementById('projectMembersContainer');
      const row = btn.closest('[data-member-row]');
      if (!container || !row || row.getAttribute('data-pinned-lead') === '1') return;

      const rows = Array.from(container.querySelectorAll('[data-member-row]'));
      const idx = rows.indexOf(row);
      const targetIdx = idx + delta;
      if (targetIdx < 0 || targetIdx >= rows.length) return;
      if (rows[targetIdx].getAttribute('data-pinned-lead') === '1') return;

      if (delta < 0) {
        container.insertBefore(row, rows[targetIdx]);
      } else {
        container.insertBefore(row, rows[targetIdx].nextElementSibling);
      }
      reindexProjectMembers();
      markDirty();
    };

    window.promoteProjectLead = function (btn) {
      const container = document.getElementById('projectMembersContainer');
      const row = btn.closest('[data-member-row]');
      if (!container || !row || container.firstElementChild === row) return;
      container.insertBefore(row, container.firstElementChild);
      reindexProjectMembers();
      markDirty();
    };

    window.addProjectMemberRow = function () {
      const container = document.getElementById('projectMembersContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-member-row]');
      if (rows.length >= 12) {
        if (typeof showToast === 'function') showToast('Maksimal 12 anggota per proyek.', 'err', 3000);
        return;
      }

      const idx = rows.length;
      const row = document.createElement('div');
      row.className = 'db-proj-member-item';
      row.setAttribute('data-member-row', '');
      row.setAttribute('data-locked', '0');
      row.setAttribute('data-pinned-lead', '0');

      const leftFootHtml = IS_MANAGER
        ? '<span class="db-proj-lead-tag is-lead" data-manager-lead-badge style="display:none;">Koordinator</span>' +
          '<button type="button" class="db-proj-promote-btn" onclick="promoteProjectLead(this)" data-member-promote>Jadikan Koordinator</button>'
        : '';

      row.innerHTML =
        '<div class="db-proj-member-item__top">' +
          '<button type="button" class="db-proj-drag-handle" data-member-drag-handle title="Seret untuk mengubah urutan anggota" aria-label="Seret untuk mengubah urutan anggota">' + iconHtml('grip-vertical') + '</button>' +
          '<span class="db-proj-member-item__avatar" data-member-avatar aria-hidden="true">?</span>' +
          '<div class="db-proj-member-item__who">' +
            '<div class="db-proj-picker" data-member-picker>' +
              '<input type="hidden" name="members[' + idx + '][intern_id]" value="" data-member-id>' +
              '<button type="button" class="db-proj-picker__trigger is-placeholder" data-picker-trigger aria-haspopup="listbox" aria-expanded="false">' +
                '<span class="db-proj-picker__value" data-picker-label><span class="db-proj-picker__placeholder">Pilih rekan tim...</span></span>' +
                iconHtml('chevron-down', 'db-proj-picker__chev') +
              '</button>' +
              '<div class="db-proj-picker__menu" data-picker-menu hidden>' +
                '<div class="db-proj-picker__search-wrap">' +
                  iconHtml('search') +
                  '<input type="search" class="db-proj-picker__search" data-picker-search placeholder="Cari nama atau kampus..." autocomplete="off">' +
                '</div>' +
                '<div class="db-proj-picker__list" role="listbox" data-picker-list></div>' +
              '</div>' +
            '</div>' +
          '</div>' +
          '<button type="button" class="db-btn db-btn--ghost db-btn--sm db-proj-member-item__rm" onclick="removeProjectMemberRow(this)" title="Hapus anggota" aria-label="Hapus anggota" data-member-remove>' + iconHtml('x') + '</button>' +
        '</div>' +
        '<div class="db-proj-member-item__role-block">' +
          '<span class="db-proj-member-item__role-label" aria-hidden="true">Berperan sebagai</span>' +
          '<div class="db-proj-role-combo" data-role-combo>' +
            '<input type="text" name="members[' + idx + '][role_name]" maxlength="80" autocomplete="off" placeholder="Pilih atau ketik peran..." aria-label="Peran anggota" class="db-input db-proj-role-input" data-member-role>' +
            '<button type="button" class="db-proj-role-combo__toggle" data-role-toggle title="Pilih peran dari saran" aria-label="Pilih peran dari saran" aria-expanded="false">' + iconHtml('chevron-down') + '</button>' +
            '<div class="db-proj-role-combo__menu" data-role-menu role="listbox" hidden></div>' +
          '</div>' +
        '</div>' +
        '<div class="db-proj-member-item__foot" data-member-foot>' +
          '<div style="display:flex;align-items:center;gap:6px;min-width:0;">' + leftFootHtml + '</div>' +
          '<div class="db-proj-order-btns" data-member-order-btns>' +
            '<button type="button" class="db-proj-order-btn" onclick="moveProjectMemberRow(this, -1)" title="Pindah ke urutan sebelumnya" aria-label="Pindah ke urutan sebelumnya" data-member-up>' + iconHtml('arrow-up') + '</button>' +
            '<button type="button" class="db-proj-order-btn" onclick="moveProjectMemberRow(this, 1)" title="Pindah ke urutan berikutnya" aria-label="Pindah ke urutan berikutnya" data-member-down>' + iconHtml('arrow-down') + '</button>' +
          '</div>' +
        '</div>';

      container.appendChild(row);
      const picker = row.querySelector('[data-member-picker]');
      if (picker) bindMemberPicker(picker);
      const roleCombo = row.querySelector('[data-role-combo]');
      if (roleCombo) bindRoleCombo(roleCombo);
      bindMemberDragRow(row);
      reindexProjectMembers();
      markDirty();

      const trigger = row.querySelector('[data-picker-trigger]');
      if (trigger) trigger.click();
    };

    window.removeProjectMemberRow = function (btn) {
      const container = document.getElementById('projectMembersContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-member-row]');
      if (rows.length <= 1) return;
      const row = btn.closest('[data-member-row]');
      if (row && row.getAttribute('data-locked') !== '1') {
        row.remove();
        reindexProjectMembers();
        markDirty();
      }
    };

    document.querySelectorAll('#projectMembersContainer [data-member-picker]').forEach(bindMemberPicker);
    document.querySelectorAll('#projectMembersContainer [data-role-combo]').forEach(bindRoleCombo);
    document.querySelectorAll('#projectMembersContainer [data-member-row]').forEach(bindMemberDragRow);
    reindexProjectMembers();

    /* ================================================================
       7. SUBMIT VALIDATION & CLEANUP
    ================================================================ */
    form.addEventListener('submit', function (e) {
      if (techDraftEl && techDraftEl.value.trim()) {
        addTechTagsFromString(techDraftEl.value);
        techDraftEl.value = '';
      }

      form.querySelectorAll('[data-link-url]').forEach(normalizeUrlInput);

      const emptyMemberPicker = Array.from(form.querySelectorAll('[data-member-row]')).find(function (row) {
        const idField = row.querySelector('[data-member-id]');
        return idField && !String(idField.value || '').trim();
      });

      if (emptyMemberPicker) {
        e.preventDefault();
        const trigger = emptyMemberPicker.querySelector('[data-picker-trigger]');
        if (trigger) {
          trigger.classList.add('is-invalid');
          trigger.scrollIntoView({ behavior: 'smooth', block: 'center' });
          trigger.click();
        }
        if (typeof showToast === 'function') {
          showToast('Pilih peserta untuk setiap baris anggota tim terlebih dahulu.', 'err', 3400);
        }
        return;
      }

      isSubmitting = true;
      isDirty = false;
      window.__prismaBeforeNavigate = null;
    }, { signal });
  })();
</script>
