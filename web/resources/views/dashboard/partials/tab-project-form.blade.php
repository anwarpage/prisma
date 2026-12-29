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
      $inst = $int->institution?->canonical_name;

      return [
          'id' => (int) $int->id,
          'name' => (string) ($int->user?->name ?? 'Peserta'),
          'label' => ($int->user?->name ?? 'Peserta').($inst ? ' — '.$inst : ''),
      ];
  })->values()->all();

  $teammateNameMap = collect($teammateOptions)->pluck('name', 'id')->all();
@endphp

<div style="display:grid;gap:16px;">
  <!-- Top Action Strip (Selaras dengan Detail Proyek, tombol Simpan langsung tersedia di atas & bawah) -->
  <x-db.detail-header
    :back-url="$backUrl"
    :back-label="$isEdit ? 'Kembali ke Detail Proyek' : 'Kembali ke Proyek Akhir'"
  >
    <a href="{{ $backUrl }}" class="db-btn db-btn--sm">Batal</a>
    <button type="submit" form="projectEditorForm" class="db-btn db-btn--primary db-btn--sm">
      <x-ui.icon name="check" size="14" />
      <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</span>
    </button>
  </x-db.detail-header>

  <!-- Full-Width Section-Rail Card (100% lebar kanvas, 1 kartu terstruktur rapi ala Linear / Stripe) -->
  <form
    id="projectEditorForm"
    action="{{ $isEdit ? route('dashboard.projects.update', $proj) : route('dashboard.projects.store') }}"
    method="POST"
    enctype="multipart/form-data"
    class="db-card db-proj-editor"
  >
    @csrf
    @if ($isEdit)
      @method('PATCH')
    @endif

    <div class="db-card__head">
      <div>
        <h1 class="db-proj-editor__title">{{ $isEdit ? 'Edit Proyek' : 'Tambah Proyek Baru' }}</h1>
        <div class="db-card__sub">
          Lengkapi detail karya, susunan tim beserta perannya, serta tautan atau berkas panduan proyek.
        </div>
      </div>
    </div>

    <!-- SEKSI 1: INFORMASI PROYEK -->
    <section class="db-proj-rail-row" aria-label="Informasi proyek">
      <div class="db-proj-rail-row__aside">
        <h2 class="db-proj-rail-row__heading">Informasi Proyek</h2>
        <p class="db-proj-rail-row__desc">Judul, kategori karya, teknologi yang dipakai, dan ringkasan deskripsi proyek.</p>
      </div>

      <div class="db-proj-rail-row__main">
        <div class="db-field">
          <label class="db-label" for="projFormTitle">Judul Proyek <span style="color:var(--db-danger);">*</span></label>
          <input
            id="projFormTitle"
            type="text"
            name="title"
            required
            maxlength="255"
            value="{{ old('title', $proj?->title ?? '') }}"
            placeholder="Contoh: Dashboard Monitoring Survei Harga Konsumen BPS Banjar"
            class="db-input"
          >
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label" for="projFormCategory">Kategori Proyek <span style="color:var(--db-danger);">*</span></label>
            <select id="projFormCategory" name="category" required class="db-select">
              @foreach (\App\Models\InternProject::CATEGORIES as $catKey => $catLabel)
                <option value="{{ $catKey }}" @selected($selectedCategory === $catKey)>{{ $catLabel }}</option>
              @endforeach
            </select>
          </div>

          <div class="db-field">
            <label class="db-label" for="projFormTech">
              Teknologi &amp; Tools <span style="font-weight:400;color:var(--u-muted);">(opsional)</span>
            </label>
            <input
              id="projFormTech"
              type="text"
              name="tech_stack_raw"
              maxlength="300"
              value="{{ $initialTech }}"
              placeholder="Laravel, PostgreSQL, Python, Figma"
              oninput="renderProjectTechPreview()"
              class="db-input"
            >
          </div>
        </div>

        <div id="projFormTechPreview" class="db-proj-card__stack" style="display:none;margin-top:-4px;"></div>

        <div class="db-field">
          <label class="db-label" for="projFormDesc">Deskripsi <span style="color:var(--db-danger);">*</span></label>
          <textarea
            id="projFormDesc"
            name="description"
            rows="6"
            required
            maxlength="4000"
            placeholder="Jelaskan masalah yang diselesaikan, fitur atau luaran utama, serta manfaatnya untuk kegiatan BPS Kabupaten Banjar..."
            class="db-textarea"
          >{{ old('description', $proj?->description ?? '') }}</textarea>
        </div>
      </div>
    </section>

    <!-- SEKSI 2: TIM & PERAN -->
    <section class="db-proj-rail-row" aria-label="Tim dan peran proyek">
      <div class="db-proj-rail-row__aside">
        <h2 class="db-proj-rail-row__heading">Tim &amp; Peran</h2>
        <p id="projectTeamModeHint" class="db-proj-rail-row__desc">
          {{ count($initialMembers) > 1 ? 'Proyek Tim (' . count($initialMembers) . ' orang). Baris pertama berperan sebagai koordinator proyek.' : 'Proyek individu. Tambahkan rekan bila dikerjakan bersama.' }}
        </p>
      </div>

      <div class="db-proj-rail-row__main">
        <datalist id="projectRoleSuggestions">
          @foreach (\App\Models\InternProject::ROLE_PRESETS as $rolePreset)
            <option value="{{ $rolePreset }}"></option>
          @endforeach
        </datalist>

        <div id="projectMembersContainer" style="display:grid;gap:10px;">
          @foreach ($initialMembers as $mIdx => $mem)
            @php
              $mId = (int) ($mem['intern_id'] ?? 0);
              $isLockedSelf = $user->isIntern() && ($mId === $ownInternId || ($isEdit && $mId === $leadInternId));
            @endphp
            <div class="db-proj-member-clause" data-member-row data-locked="{{ $isLockedSelf ? '1' : '0' }}">
              <div class="db-proj-member-clause__person">
                @if ($isLockedSelf)
                  <input type="hidden" name="members[{{ $mIdx }}][intern_id]" value="{{ $mId }}" data-member-id>
                  <div class="db-proj-member-locked-field">
                    <span>{{ $teammateNameMap[$mId] ?? ($mId === $ownInternId ? $user->name : ($proj?->intern?->user?->name ?? 'Peserta')) }}</span>
                    <span class="db-proj-lead-tag" data-lead-badge>{{ $mId === $leadInternId ? 'Koordinator' : 'Anda' }}</span>
                  </div>
                @else
                  <div class="db-proj-member-select-wrap">
                    <select name="members[{{ $mIdx }}][intern_id]" required class="db-select" data-member-id aria-label="Pilih peserta">
                      <option value="">-- Pilih peserta --</option>
                      @foreach ($teammateOptions as $opt)
                        <option value="{{ $opt['id'] }}" @selected($mId === $opt['id'])>{{ $opt['label'] }}</option>
                      @endforeach
                    </select>
                    @if ($isManager)
                      <span class="db-proj-lead-tag db-proj-lead-tag--inline" data-manager-lead-badge style="{{ $mIdx === 0 ? '' : 'display:none;' }}">Koordinator</span>
                    @endif
                  </div>
                @endif
              </div>

              <span class="db-proj-member-clause__as" aria-hidden="true">sebagai</span>

              <input
                type="text"
                name="members[{{ $mIdx }}][role_name]"
                value="{{ $mem['role_name'] ?? '' }}"
                maxlength="80"
                list="projectRoleSuggestions"
                placeholder="Backend Engineer, UI/UX, dll."
                aria-label="Peran anggota"
                class="db-input"
                data-member-role
              >

              <div class="db-proj-member-clause__actions">
                @if ($isManager)
                  <button
                    type="button"
                    class="db-btn db-btn--ghost db-btn--sm"
                    onclick="promoteProjectLead(this)"
                    title="Jadikan Koordinator"
                    aria-label="Jadikan Koordinator"
                    data-member-promote
                    style="{{ $mIdx === 0 ? 'display:none;' : '' }}"
                  >
                    <x-ui.icon name="arrow-up" size="14" />
                  </button>
                @endif

                @unless ($isLockedSelf)
                  <button
                    type="button"
                    class="db-btn db-btn--ghost db-btn--sm"
                    onclick="removeProjectMemberRow(this)"
                    title="Hapus anggota"
                    aria-label="Hapus anggota"
                    data-member-remove
                  >
                    <x-ui.icon name="trash-2" size="14" />
                  </button>
                @endunless
              </div>
            </div>
          @endforeach
        </div>

        <div>
          <button type="button" class="db-btn db-btn--sm" onclick="addProjectMemberRow()">
            <x-ui.icon name="plus" size="14" />
            <span>Tambah Anggota</span>
          </button>
        </div>
      </div>
    </section>

    <!-- SEKSI 3: TAUTAN LAMPIRAN -->
    <section class="db-proj-rail-row" aria-label="Tautan lampiran proyek">
      <div class="db-proj-rail-row__aside">
        <h2 class="db-proj-rail-row__heading">Tautan Lampiran</h2>
        <p class="db-proj-rail-row__desc">Minimal 1 tautan wajib diisi (repositori, live demo, video, desain, atau Google Drive).</p>
      </div>

      <div class="db-proj-rail-row__main">
        <div id="projectLinksContainer" style="display:grid;gap:10px;">
          @foreach ($initialLinks as $idx => $lnk)
            <div class="db-proj-link-builder-row" data-link-row>
              <input
                type="text"
                name="links[{{ $idx }}][label]"
                value="{{ $lnk['label'] ?? '' }}"
                required
                maxlength="80"
                placeholder="Label (mis. GitHub, Live Demo)"
                aria-label="Label tautan"
                class="db-input"
              >
              <input
                type="url"
                name="links[{{ $idx }}][url]"
                value="{{ $lnk['url'] ?? '' }}"
                required
                maxlength="500"
                placeholder="https://..."
                aria-label="URL tautan"
                class="db-input"
              >
              <button
                type="button"
                class="db-btn db-btn--ghost db-btn--sm"
                onclick="removeProjectLinkRow(this)"
                title="Hapus tautan"
                aria-label="Hapus tautan"
              >
                <x-ui.icon name="trash-2" size="14" />
              </button>
            </div>
          @endforeach
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;">
          <button type="button" class="db-btn db-btn--sm" onclick="addProjectLinkRow()">
            <x-ui.icon name="plus" size="14" />
            <span>Tambah Tautan</span>
          </button>
          <span style="font-size:12px;color:var(--u-faint);" aria-hidden="true">|</span>
          @foreach (\App\Models\InternProject::LINK_PRESETS as $preset)
            <button type="button" class="db-proj-preset-chip" onclick="addProjectLinkRow({{ Js::from($preset) }})">
              + {{ $preset }}
            </button>
          @endforeach
        </div>
      </div>
    </section>

    <!-- SEKSI 4: BERKAS PDF USER GUIDE (OPSIONAL) -->
    <section class="db-proj-rail-row" aria-label="Berkas dokumentasi PDF">
      <div class="db-proj-rail-row__aside">
        <h2 class="db-proj-rail-row__heading">Dokumentasi PDF</h2>
        <p class="db-proj-rail-row__desc">Opsional (maks. 10MB) — unggah User Guide, manual pengguna, atau laporan akhir.</p>
      </div>

      <div class="db-proj-rail-row__main">
        <label class="db-proj-dropzone" for="projFormDoc">
          <x-ui.icon name="upload" size="18" style="color:var(--u-muted);flex-shrink:0;" />
          <div style="min-width:0;flex:1;">
            <div id="projDocFileLabel" style="font-size:13px;font-weight:500;color:var(--p-heading);">
              Pilih berkas PDF dari perangkat Anda
            </div>
            <div style="font-size:12px;color:var(--u-muted);">Format .pdf, ukuran maksimal 10MB</div>
          </div>
          <input
            id="projFormDoc"
            type="file"
            name="document_file"
            accept=".pdf,application/pdf"
            onchange="updateProjectDocLabel(this)"
            style="display:none;"
          >
        </label>

        @if ($isEdit && $proj->document_path)
          <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:9px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;">
            <div style="display:flex;align-items:center;gap:8px;min-width:0;">
              <x-ui.icon name="file-pdf-box" size="18" style="color:#dc2626;flex-shrink:0;" />
              <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">Saat ini: <strong>{{ $proj->document_display_name }}</strong></span>
            </div>
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:var(--db-danger);font-size:12px;flex-shrink:0;">
              <input type="checkbox" name="remove_document" value="1">
              <span>Hapus berkas ini</span>
            </label>
          </div>
        @endif
      </div>
    </section>

    <!-- Footer Aksi -->
    <div class="db-proj-form-foot">
      <span style="font-size:12px;color:var(--u-muted);">
        Kolom bertanda <span style="color:var(--db-danger);">*</span> wajib diisi.
      </span>
      <div style="display:flex;align-items:center;gap:8px;">
        <a href="{{ $backUrl }}" class="db-btn">Batal</a>
        <button type="submit" class="db-btn db-btn--primary">
          <x-ui.icon name="check" size="15" />
          <span>{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Proyek' }}</span>
        </button>
      </div>
    </div>
  </form>
</div>

<script>
  (function () {
    const TEAMMATE_OPTIONS = @json($teammateOptions);
    const IS_MANAGER = @json($isManager);

    function escapeHtml(str) {
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
    }

    function reindexProjectLinks() {
      const container = document.getElementById('projectLinksContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-link-row]');
      rows.forEach(function (row, idx) {
        const labelInp = row.querySelector('input[type="text"]');
        const urlInp = row.querySelector('input[type="url"]');
        const rmBtn = row.querySelector('button');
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
          const l = rows[i].querySelector('input[type="text"]');
          const u = rows[i].querySelector('input[type="url"]');
          if (l && u && !l.value.trim() && !u.value.trim()) {
            l.value = presetLabel;
            u.focus();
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
      row.className = 'db-proj-link-builder-row';
      row.setAttribute('data-link-row', '');
      row.innerHTML =
        '<input type="text" name="links[' + idx + '][label]" required maxlength="80" placeholder="Label (mis. GitHub, Live Demo)" aria-label="Label tautan" class="db-input">' +
        '<input type="url" name="links[' + idx + '][url]" required maxlength="500" placeholder="https://..." aria-label="URL tautan" class="db-input">' +
        '<button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="removeProjectLinkRow(this)" title="Hapus tautan" aria-label="Hapus tautan">' +
        '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ic ic-svg ic-14" style="--ic-s:14px;" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>' +
        '</button>';

      container.appendChild(row);
      reindexProjectLinks();

      const lInp = row.querySelector('input[type="text"]');
      const uInp = row.querySelector('input[type="url"]');
      if (presetLabel && lInp && uInp) {
        lInp.value = presetLabel;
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
    };

    function reindexProjectMembers() {
      const container = document.getElementById('projectMembersContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-member-row]');
      rows.forEach(function (row, idx) {
        const idField = row.querySelector('[data-member-id]');
        const roleField = row.querySelector('[data-member-role]');
        const rmBtn = row.querySelector('[data-member-remove]');
        const promoteBtn = row.querySelector('[data-member-promote]');
        const mgrLeadBadge = row.querySelector('[data-manager-lead-badge]');
        if (idField) idField.name = 'members[' + idx + '][intern_id]';
        if (roleField) roleField.name = 'members[' + idx + '][role_name]';
        if (rmBtn) rmBtn.disabled = rows.length <= 1;
        if (mgrLeadBadge) mgrLeadBadge.style.display = (idx === 0 && rows.length > 1) ? '' : 'none';
        if (promoteBtn) promoteBtn.style.display = (idx > 0 && rows.length > 1) ? '' : 'none';
      });
      const hint = document.getElementById('projectTeamModeHint');
      if (hint) {
        hint.textContent = rows.length > 1
          ? ('Proyek Tim (' + rows.length + ' orang). Baris pertama berperan sebagai koordinator proyek.')
          : 'Proyek individu. Tambahkan rekan bila dikerjakan bersama.';
      }
    }

    window.promoteProjectLead = function (btn) {
      const container = document.getElementById('projectMembersContainer');
      const row = btn.closest('[data-member-row]');
      if (!container || !row || container.firstElementChild === row) return;
      container.insertBefore(row, container.firstElementChild);
      reindexProjectMembers();
    };

    window.addProjectMemberRow = function () {
      const container = document.getElementById('projectMembersContainer');
      if (!container) return;
      const rows = container.querySelectorAll('[data-member-row]');
      if (rows.length >= 12) {
        if (typeof showToast === 'function') showToast('Maksimal 12 anggota per proyek.', 'err', 3000);
        return;
      }

      const usedIds = new Set(Array.from(container.querySelectorAll('[data-member-id]')).map(function (el) { return String(el.value); }));
      let optsHtml = '<option value="">-- Pilih rekan tim --</option>';
      TEAMMATE_OPTIONS.forEach(function (opt) {
        if (!usedIds.has(String(opt.id))) {
          optsHtml += '<option value="' + opt.id + '">' + escapeHtml(opt.label) + '</option>';
        }
      });

      const idx = rows.length;
      const row = document.createElement('div');
      row.className = 'db-proj-member-clause';
      row.setAttribute('data-member-row', '');
      row.setAttribute('data-locked', '0');

      const mgrBadge = IS_MANAGER
        ? '<span class="db-proj-lead-tag db-proj-lead-tag--inline" data-manager-lead-badge style="display:none;">Koordinator</span>'
        : '';
      const promoteBtn = IS_MANAGER
        ? '<button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="promoteProjectLead(this)" title="Jadikan Koordinator" aria-label="Jadikan Koordinator" data-member-promote>' +
          '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ic ic-svg ic-14" style="--ic-s:14px;" aria-hidden="true"><path d="m5 12 7-7 7 7"/><path d="M12 19V5"/></svg>' +
          '</button>'
        : '';

      row.innerHTML =
        '<div class="db-proj-member-clause__person">' +
          '<div class="db-proj-member-select-wrap">' +
            '<select name="members[' + idx + '][intern_id]" required class="db-select" data-member-id aria-label="Pilih rekan tim">' + optsHtml + '</select>' +
            mgrBadge +
          '</div>' +
        '</div>' +
        '<span class="db-proj-member-clause__as" aria-hidden="true">sebagai</span>' +
        '<input type="text" name="members[' + idx + '][role_name]" maxlength="80" list="projectRoleSuggestions" placeholder="Backend Engineer, UI/UX, dll." aria-label="Peran anggota" class="db-input" data-member-role>' +
        '<div class="db-proj-member-clause__actions">' +
          promoteBtn +
          '<button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="removeProjectMemberRow(this)" title="Hapus anggota" aria-label="Hapus anggota" data-member-remove>' +
            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ic ic-svg ic-14" style="--ic-s:14px;" aria-hidden="true"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/><line x1="10" x2="10" y1="11" y2="17"/><line x1="14" x2="14" y1="11" y2="17"/></svg>' +
          '</button>' +
        '</div>';

      container.appendChild(row);
      reindexProjectMembers();
      const sel = row.querySelector('select');
      if (sel) sel.focus();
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
      }
    };

    window.updateProjectDocLabel = function (input) {
      const label = document.getElementById('projDocFileLabel');
      if (!label) return;
      const file = input.files && input.files[0];
      label.textContent = file ? file.name : 'Pilih berkas PDF dari perangkat Anda';
    };

    window.renderProjectTechPreview = function () {
      const inp = document.getElementById('projFormTech');
      const box = document.getElementById('projFormTechPreview');
      if (!inp || !box) return;
      const tags = inp.value.split(',').map(function (t) { return t.trim(); }).filter(Boolean).slice(0, 12);
      box.innerHTML = '';
      box.style.display = tags.length > 0 ? 'flex' : 'none';
      tags.forEach(function (tag) {
        const span = document.createElement('span');
        span.className = 'db-proj-stack-item';
        span.textContent = tag;
        box.appendChild(span);
      });
    };

    reindexProjectLinks();
    reindexProjectMembers();
    renderProjectTechPreview();
  })();
</script>
