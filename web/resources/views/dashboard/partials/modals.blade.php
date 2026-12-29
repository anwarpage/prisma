@if ($user->isOperationalManager() && in_array($activeTab, ['interns', 'users'], true))
<!-- MODAL: DAFTARKAN PESERTA (Reusable db.modal, static backdrop) -->
<x-db.modal
  id="modalAddIntern"
  title="Daftarkan Peserta Magang"
  subtitle="Peserta langsung berstatus Aktif, lalu melengkapi biodata, CV, dan surat saat pertama masuk."
  size="md"
  :dismissable="false"
  :form="true"
  :form-action="route('dashboard.interns.store')"
  form-method="POST"
>
  <div class="db-field">
    <label class="db-label" for="addInternName">Nama lengkap</label>
    <input id="addInternName" type="text" name="name" required maxlength="150" placeholder="Sesuai surat pengajuan" class="db-input">
  </div>
  <div class="db-field">
    <label class="db-label" for="addInternEmail">Email</label>
    <input id="addInternEmail" type="email" name="email" required placeholder="nama@kampus.ac.id" class="db-input">
  </div>
  <div class="db-grid-2">
    <div class="db-field">
      <label class="db-label" for="addInternStart">Tanggal mulai magang</label>
      <input id="addInternStart" type="date" name="start_date" required value="{{ now()->toDateString() }}" class="db-input">
    </div>
    <div class="db-field">
      <label class="db-label" for="addInternEnd">Tanggal selesai magang</label>
      <input id="addInternEnd" type="date" name="end_date" required value="{{ now()->addMonths(3)->toDateString() }}" class="db-input">
    </div>
  </div>
  <div class="db-field">
    <label class="db-label" for="addInternMentor">Pembimbing BPS (opsional, bisa diatur nanti)</label>
    <select id="addInternMentor" name="mentor_id" class="db-select">
      <option value="">-- Tentukan nanti --</option>
      @foreach ($mentors as $m)
        <option value="{{ $m->id }}">{{ $m->division_name }} — {{ $m->user->name }} ({{ $m->active_interns_count }} aktif)</option>
      @endforeach
    </select>
  </div>
  <p style="margin:0;font-size:12px;color:var(--u-muted);">Akun dibuat dengan kata sandi default. Peserta wajib mengganti sandi saat pertama masuk.</p>

  <x-slot:footer>
    <span class="db-modal__foot-meta">Kuota terisi <strong>{{ $officeActiveCount }}/{{ $officeQuota }}</strong> kursi</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalAddIntern')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary">Daftarkan Peserta</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if ($user->isOperationalManager() && $activeTab === 'overview')
<!-- MODAL: ATUR KUOTA KANTOR GLOBAL -->
<div id="modalOfficeQuota" class="db-modal" onclick="if(event.target===this)closeModal('modalOfficeQuota')">
  <div class="db-modal__panel" style="max-width:420px;">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Atur Kuota Kantor BPS</h3>
        <div class="db-card__sub">Batas kursi magang aktif untuk seluruh kantor. Pembagian ke pembimbing diatur manual.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalOfficeQuota')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <form action="{{ route('dashboard.office-quota.update') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      @method('PATCH')
      <input type="hidden" name="redirect_tab" value="overview">
      <div class="db-field">
        <label class="db-label" for="officeQuotaInput">Kapasitas Kuota Kantor (kursi)</label>
        <input id="officeQuotaInput" type="number" name="office_quota" min="1" max="500" required value="{{ $officeQuota }}" class="db-input">
      </div>
      <p style="margin:0;font-size:12px;color:var(--u-muted);">Saat ini terisi <strong>{{ $officeActiveCount }}</strong> peserta aktif.</p>
      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
        <button type="button" class="db-btn" onclick="closeModal('modalOfficeQuota')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary">Simpan Kuota</button>
      </div>
    </form>
  </div>
</div>
@endif

@php
  $docUploadableTypes = \App\Models\InternshipLetter::uploadableTypesFor($user);
  $canOpenDocumentModal = $docUploadableTypes !== []
      && in_array($activeTab, ['archives', 'intern-detail'], true)
      && (! $user->isIntern() || ($user->internProfile?->institution_id && ! $isLockedIntern));
  $docInternPickerOptions = ! $user->isIntern()
      ? $allInterns->sortByDesc('is_current')->map(fn ($int) => [
          'id' => (int) $int->id,
          'name' => (string) ($int->user?->name ?? 'Peserta'),
          'nim' => (string) ($int->nim_nisn ?? ''),
          'institution_id' => $int->institution_id ? (int) $int->institution_id : null,
          'institution_name' => (string) ($int->institution?->canonical_name ?? ''),
          'is_current' => (bool) $int->is_current,
      ])->values()->all()
      : [];
@endphp

@if ($canOpenDocumentModal)
<!-- MODAL: TAMBAHKAN / EDIT DOKUMEN (Reusable db.modal, static backdrop + GitHub topic tags) -->
<x-db.modal
  id="modalAddLetter"
  title="Tambahkan Dokumen"
  title-id="letterModalTitle"
  subtitle="Unggah berkas PDF lokal, tautan Google Drive, atau keduanya sekaligus."
  subtitle-id="letterModalSub"
  size="md"
  :dismissable="false"
  :form="true"
  form-id="letterForm"
  :form-action="route('dashboard.letters.store')"
  form-method="POST"
  form-enctype="multipart/form-data"
>
  <input type="hidden" name="_method" id="letterFormMethod" value="PATCH" disabled>
  <input type="hidden" name="redirect_to" id="letterRedirectTo" value="">
  <input type="hidden" name="redirect_intern_id" id="letterRedirectInternId" value="">

  <div class="db-field">
    <label class="db-label" for="letterTypeInput">Kategori Dokumen</label>
    <select id="letterTypeInput" name="type" required class="db-select" onchange="syncDocumentNumberVisibility()">
      @foreach ($docUploadableTypes as $typeKey)
        <option value="{{ $typeKey }}">{{ \App\Models\InternshipLetter::TYPES[$typeKey] ?? $typeKey }}</option>
      @endforeach
    </select>
    <div id="letterCvHint" style="display:none;font-size:11.5px;color:var(--u-muted);line-height:1.45;">
      Dapat berupa berkas CV atau Resume terbaru peserta (disarankan PDF berbasis teks, bukan hasil foto atau scan).
    </div>
  </div>

  <div class="db-field">
    <label class="db-label" for="letterTitleInput">Judul Dokumen</label>
    <input id="letterTitleInput" type="text" name="title" required maxlength="200" placeholder="Contoh: Surat Pengantar ULM Gelombang 1 atau CV Budi Santoso" class="db-input">
  </div>

  <div class="db-grid-2">
    <div class="db-field" id="letterNumberWrap">
      <label class="db-label" for="letterNumberInput" id="letterNumberLabel">Nomor Surat (Opsional)</label>
      <input id="letterNumberInput" type="text" name="letter_number" maxlength="120" placeholder="B-102/UN8.1.31/PK.01/2026" class="db-input">
    </div>
    <div class="db-field">
      <label class="db-label" for="letterDateInput">Tanggal Dokumen</label>
      <input id="letterDateInput" type="date" name="letter_date" value="{{ now()->toDateString() }}" class="db-input">
    </div>
  </div>

  @if (! $user->isIntern())
  <!-- Input Peserta Terkait: Model GitHub Topic Tags Autocomplete -->
  <div class="db-field">
    <label class="db-label" for="docInternTagInput">
      Peserta Terkait
      <span style="font-weight:400;color:var(--u-muted);">{{ $user->isMentor() && ! $user->isOperationalManager() ? '(wajib, peserta bimbingan aktif)' : '(ketik nama untuk menambahkan)' }}</span>
    </label>
    <div class="db-tag-picker" id="docInternTagPicker">
      <div class="db-tag-picker__control" id="docInternTagControl" onclick="document.getElementById('docInternTagInput')?.focus()">
        <div id="docInternTagChips" style="display:contents;"></div>
        <input
          type="text"
          id="docInternTagInput"
          class="db-tag-picker__input"
          placeholder="Ketik nama peserta, NIM, atau kampus..."
          autocomplete="off"
          aria-autocomplete="list"
          aria-controls="docInternTagMenu"
          aria-expanded="false"
        >
      </div>
      <div id="docInternTagMenu" class="db-tag-picker__menu" role="listbox" aria-label="Rekomendasi peserta"></div>
      <div id="docInternHiddenInputs"></div>
    </div>
  </div>

  <div class="db-field">
    <label class="db-label" for="letterInstInput">Institusi <span style="font-weight:400;color:var(--u-muted);">(otomatis dari peserta atau pilih manual)</span></label>
    <select id="letterInstInput" name="institution_id" class="db-select">
      <option value="">-- Otomatis dari peserta / Tanpa institusi --</option>
      @foreach ($institutions as $inst)
        <option value="{{ $inst->id }}">{{ $inst->canonical_name }}</option>
      @endforeach
    </select>
  </div>
  @endif

  <!-- Pemilih Mode Penyimpanan Hybrid -->
  <div class="db-field">
    <label class="db-label">Sumber Dokumen</label>
    <div class="db-seg-nav" id="letterStorageModePicker" role="group" aria-label="Pilih sumber dokumen" style="width:100%;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));">
      <button type="button" data-letter-mode="FILE" onclick="setLetterStorageMode('FILE')" class="is-active" style="justify-content:center;">Upload PDF</button>
      <button type="button" data-letter-mode="GDRIVE" onclick="setLetterStorageMode('GDRIVE')" style="justify-content:center;">Link Google Drive</button>
      <button type="button" data-letter-mode="HYBRID" onclick="setLetterStorageMode('HYBRID')" style="justify-content:center;">Keduanya (Hybrid)</button>
    </div>
  </div>

  <div class="db-field" id="letterPdfWrap">
    <label class="db-label" for="letterPdfInput" id="letterPdfLabel">Berkas PDF (Maks 5MB)</label>
    <input id="letterPdfInput" type="file" name="pdf_file" accept="application/pdf" class="db-input" style="padding-top:5px;">
    <div id="letterPdfHint" style="font-size:11.5px;color:var(--u-muted);display:none;">Kosongkan jika tidak ingin mengganti berkas PDF yang sudah tersimpan.</div>
    <div id="letterRemovePdfWrap" style="display:none;align-items:center;justify-content:space-between;gap:8px;margin-top:6px;padding:7px 10px;border-radius:7px;background:var(--u-fill);border:1px solid var(--u-line);font-size:12px;">
      <span>Berkas PDF lokal sudah tersimpan.</span>
      <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:var(--db-danger);">
        <input type="checkbox" name="remove_pdf" id="letterRemovePdf" value="1">
        <span>Hapus PDF lokal</span>
      </label>
    </div>
  </div>

  <div class="db-field" id="letterDriveWrap" style="display:none;">
    <label class="db-label" for="letterDriveInput">Tautan Google Drive</label>
    <input id="letterDriveInput" type="url" name="external_url" maxlength="500" placeholder="https://drive.google.com/file/d/.../view" class="db-input">
    <div style="font-size:11.5px;color:var(--u-muted);line-height:1.45;">
      Gunakan URL HTTPS dari <code>drive.google.com</code> atau <code>docs.google.com</code> dengan izin akses <strong>Viewer</strong>.
    </div>
  </div>

  <div class="db-field">
    <label class="db-label" for="letterNotesInput">Catatan Singkat (Opsional)</label>
    <input id="letterNotesInput" type="text" name="notes" maxlength="500" placeholder="Contoh: Berkas pengantar kolektif gelombang 1..." class="db-input">
  </div>

  <x-slot:footer>
    <span class="db-modal__foot-meta">Tekan <strong>Batal</strong> atau <strong>×</strong> untuk menutup</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalAddLetter')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary" id="letterSubmitBtn">Simpan Dokumen</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if (in_array($activeTab, ['archives', 'intern-detail'], true))
<!-- MODAL: DETAIL DOKUMEN (Read-only, dismissable) -->
<x-db.modal
  id="modalDocumentDetail"
  title="Detail Dokumen"
  title-id="docDetTitle"
  subtitle="Informasi lengkap berkas dan peserta terkait"
  subtitle-id="docDetSub"
  size="md"
  :dismissable="true"
>
  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
    <span id="docDetTypeChip" class="ui-chip">Dokumen</span>
    <span id="docDetStorageChip" class="ui-chip">PDF Lokal</span>
  </div>

  <dl class="db-profile-readonly" style="margin:0;">
    <div>
      <dt>Nomor Surat</dt>
      <dd id="docDetNumber" style="font-family:var(--font-mono);font-size:12.5px;">-</dd>
    </div>
    <div>
      <dt>Tanggal Dokumen</dt>
      <dd id="docDetDate" style="font-variant-numeric:tabular-nums;">-</dd>
    </div>
    <div>
      <dt>Institusi</dt>
      <dd id="docDetInst">-</dd>
    </div>
    <div>
      <dt>Diunggah Oleh</dt>
      <dd id="docDetUploader">-</dd>
    </div>
  </dl>

  <div id="docDetNotesWrap" style="display:none;">
    <div class="db-label" style="margin-bottom:6px;">Catatan</div>
    <div id="docDetNotes" style="font-size:13px;line-height:1.55;color:var(--u-ink);padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);white-space:pre-line;"></div>
  </div>

  <div>
    <div class="db-label" style="margin-bottom:6px;">Peserta Terkait</div>
    <div id="docDetInterns" style="display:flex;flex-wrap:wrap;gap:6px;"></div>
  </div>

  <x-slot:footer>
    <div id="docDetPrimaryActions" style="display:inline-flex;flex-wrap:wrap;gap:8px;"></div>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalDocumentDetail')">Tutup</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if ($activeTab === 'logbooks' && $user->isIntern() && ! $isLockedIntern)
<!-- MODAL: CATAT / EDIT / REVISI ABSEN & LOGBOOK HARIAN -->
<div id="modalLogbookForm" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="logbookModalTitle" onclick="if(event.target===this)closeModal('modalLogbookForm')">
  <div class="db-modal__panel" style="max-width:620px;">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="logbookModalTitle">Catat Absen &amp; Logbook Harian</h3>
        <div class="db-card__sub" id="logbookModalSub">Semua kolom isian wajib dilengkapi. Foto dokumentasi bersifat opsional.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookForm')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <form id="logbookForm" action="{{ route('dashboard.logbooks.store') }}" method="POST" enctype="multipart/form-data" onsubmit="return validateLogbookFormSubmit()" class="db-card__body" style="display:grid;gap:14px;max-height:78vh;overflow-y:auto;">
      @csrf
      <input type="hidden" name="_method" id="logbookFormMethod" value="PATCH" disabled>

      <!-- Kotak Catatan Revisi dari Pembimbing (muncul otomatis saat mode Revisi) -->
      <div id="logFormRevisionBanner" class="db-log-rev-box" style="display:none;">
        <div class="db-log-rev-box__title">Catatan Revisi dari Pembimbing</div>
        <div id="logFormRevisionNote" style="white-space:pre-line;"></div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="logDateInput">Tanggal <span class="db-req-star" aria-hidden="true">*</span></label>
          <input
            id="logDateInput"
            type="date"
            name="log_date"
            required
            value="{{ now()->toDateString() }}"
            max="{{ now()->toDateString() }}"
            @if ($user->internProfile?->start_date) min="{{ $user->internProfile->start_date->toDateString() }}" @endif
            class="db-input"
          >
        </div>
        <div class="db-field">
          <label class="db-label" for="logAttendanceInput">Status Kehadiran <span class="db-req-star" aria-hidden="true">*</span></label>
          <select id="logAttendanceInput" name="attendance_status" required onchange="syncLogbookAttendanceFields()" class="db-select">
            @foreach (\App\Models\DailyLogbook::ATTENDANCE_STATUSES as $attKey => $attLabel)
              <option value="{{ $attKey }}">{{ $attLabel }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-grid-2" id="logTimeRow">
        <div class="db-field">
          <label class="db-label" for="logCheckInInput">Jam Masuk <span class="db-req-star" aria-hidden="true">*</span></label>
          <input id="logCheckInInput" type="time" name="check_in_time" required value="{{ $workdayDefaults['start'] ?? '08:00' }}" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="logCheckOutInput">Jam Pulang <span class="db-req-star" aria-hidden="true">*</span></label>
          <input id="logCheckOutInput" type="time" name="check_out_time" required value="{{ $workdayDefaults['end'] ?? '16:00' }}" class="db-input">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="logTitleInput"><span id="logTitleLabel">Ringkasan Kegiatan Utama</span> <span class="db-req-star" aria-hidden="true">*</span></label>
        <input id="logTitleInput" type="text" name="activity_title" required minlength="3" maxlength="180" placeholder="Contoh: Pengolahan data kuesioner Susenas Blok IV" class="db-input">
      </div>

      <div class="db-field">
        <div style="display:flex;align-items:baseline;justify-content:space-between;gap:8px;">
          <label class="db-label" for="logDescInput" style="margin:0;"><span id="logDescLabel">Uraian Kegiatan Harian</span> <span class="db-req-star" aria-hidden="true">*</span></label>
          <span id="logDescCounter" style="font-size:11px;color:var(--u-muted);font-variant-numeric:tabular-nums;">0 / min. 10 karakter</span>
        </div>
        <textarea id="logDescInput" name="activity_description" rows="4" required minlength="10" maxlength="2000" oninput="updateLogbookDescCounter()" placeholder="Jelaskan pekerjaan yang dikerjakan, metode/alat yang dipakai, dan kendala jika ada..." class="db-textarea"></textarea>
      </div>

      <div class="db-field" id="logOutputWrap">
        <label class="db-label" for="logOutputInput"><span id="logOutputLabel">Luaran / Hasil Kerja</span> <span class="db-req-star" aria-hidden="true">*</span></label>
        <input id="logOutputInput" type="text" name="output_result" required minlength="3" maxlength="255" placeholder="Contoh: 35 dokumen terverifikasi / 1 modul laporan selesai" class="db-input">
      </div>

      <div class="db-field">
        <label class="db-label" for="logPhotoInput">Foto Dokumentasi Kegiatan (Opsional · JPG/PNG/WebP, maks. 3MB)</label>
        <input id="logPhotoInput" type="file" name="photo_file" accept="image/jpeg,image/png,image/webp" onchange="previewLogbookPhoto(this)" class="db-input" style="padding-top:5px;font-size:12px;">

        <div id="logPhotoNewPreviewWrap" class="db-log-photo-preview" style="display:none;margin-top:8px;">
          <img id="logPhotoNewPreviewImg" src="" alt="Pratinjau foto dokumentasi" onclick="openPhotoLightbox(this.src, 'Pratinjau Foto Dokumentasi')">
          <div style="min-width:0;flex:1;">
            <div id="logPhotoNewName" style="font-size:12.5px;font-weight:600;color:var(--p-heading);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"></div>
            <div style="font-size:11.5px;color:var(--u-muted);">Siap diunggah bersama logbook</div>
          </div>
          <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="clearLogbookNewPhoto()">Batal</button>
        </div>

        <div id="logPhotoExistingWrap" class="db-log-photo-preview" style="display:none;margin-top:8px;">
          <img id="logPhotoExistingImg" src="" alt="Foto dokumentasi tersimpan" onclick="openPhotoLightbox(this.src, 'Foto Dokumentasi Logbook')">
          <div style="min-width:0;flex:1;">
            <div style="font-size:12.5px;font-weight:600;color:var(--p-heading);">Foto dokumentasi tersimpan</div>
            <div style="font-size:11.5px;color:var(--u-muted);">Pilih file baru di atas jika ingin mengganti foto.</div>
          </div>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-size:12px;color:var(--db-danger);flex-shrink:0;">
            <input type="checkbox" name="remove_photo" id="logRemovePhoto" value="1">
            <span>Hapus foto</span>
          </label>
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:8px;border-top:1px solid var(--u-line-soft);">
        <button type="button" class="db-btn" onclick="closeModal('modalLogbookForm')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary" id="logbookSubmitBtn">Simpan Absen &amp; Logbook</button>
      </div>
    </form>
  </div>
</div>
@endif

@if (in_array($activeTab, ['logbooks', 'intern-detail'], true))
<!-- MODAL: DETAIL ABSEN & LOGBOOK HARIAN (Tersedia untuk semua peran termasuk Alumni/Mode Arsip) -->
<div id="modalLogbookDetail" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="logDetTitle" onclick="if(event.target===this)closeModal('modalLogbookDetail')">
  <div class="db-modal__panel" style="max-width:640px;">
    <div class="db-card__head">
      <div style="min-width:0;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:4px;">
          <span id="logDetAttendance" class="ui-chip">Hadir</span>
          <span id="logDetApproval" class="ui-chip">Menunggu Verifikasi</span>
        </div>
        <h3 class="db-card__title" id="logDetTitle">Detail Logbook</h3>
        <div class="db-card__sub" id="logDetMeta"></div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookDetail')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <div class="db-card__body" style="display:grid;gap:16px;max-height:76vh;overflow-y:auto;">
      <!-- Box Catatan Revisi / Verifikasi Pembimbing -->
      <div id="logDetReviewBox" style="display:none;padding:12px 14px;border-radius:10px;border:1px solid var(--u-line);background:var(--u-fill);font-size:13px;line-height:1.55;">
        <div id="logDetReviewHead" style="font-weight:700;margin-bottom:4px;">Catatan Pembimbing</div>
        <div id="logDetReviewNote" style="white-space:pre-line;"></div>
      </div>

      <!-- Ringkasan Meta Waktu & Peserta -->
      <dl class="db-profile-readonly" style="margin:0;">
        <div>
          <dt>Tanggal</dt>
          <dd id="logDetDate" style="font-variant-numeric:tabular-nums;">-</dd>
        </div>
        <div>
          <dt>Jam Kerja</dt>
          <dd id="logDetTime" style="font-family:var(--font-mono);font-size:12.5px;">-</dd>
        </div>
        <div id="logDetInternWrap" style="display:none;">
          <dt>Peserta</dt>
          <dd id="logDetIntern">-</dd>
        </div>
        <div>
          <dt>Terakhir Diperbarui</dt>
          <dd id="logDetUpdated" style="font-variant-numeric:tabular-nums;">-</dd>
        </div>
      </dl>

      <div>
        <div class="db-label" style="margin-bottom:6px;">Uraian Kegiatan Harian</div>
        <div id="logDetDesc" style="font-size:13.5px;line-height:1.65;color:var(--u-ink);white-space:pre-line;padding:12px 14px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);"></div>
      </div>

      <div id="logDetOutputWrap">
        <div class="db-label" style="margin-bottom:6px;">Luaran / Hasil Kerja</div>
        <div id="logDetOutput" style="font-size:13px;line-height:1.55;color:var(--p-heading);font-weight:500;"></div>
      </div>

      <div id="logDetPhotoWrap" style="display:none;">
        <div class="db-label" style="margin-bottom:6px;">Foto Dokumentasi Kegiatan</div>
        <img id="logDetPhotoImg" src="" alt="Foto dokumentasi logbook" class="db-log-photo-thumb" onclick="openPhotoLightbox(this.src, document.getElementById('logDetTitle')?.textContent || 'Foto Dokumentasi')">
        <div style="font-size:11.5px;color:var(--u-muted);margin-top:4px;">Klik foto untuk memperbesar</div>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;padding-top:10px;border-top:1px solid var(--u-line-soft);">
        <div id="logDetReviewerFoot" style="font-size:12px;color:var(--u-muted);"></div>
        <div style="display:inline-flex;flex-wrap:wrap;gap:8px;">
          <button type="button" id="logDetReviewBtn" class="db-btn db-btn--primary db-btn--sm" style="display:none;">Verifikasi / Revisi</button>
          <button type="button" id="logDetEditBtn" class="db-btn db-btn--sm" style="display:none;">Edit Logbook</button>
          <button type="button" class="db-btn db-btn--sm" onclick="closeModal('modalLogbookDetail')">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

@if ($activeTab === 'logbooks')
<!-- MODAL: UNDUH / PREVIEW REKAP PDF LOGBOOK (PILIH BULAN) -->
<div id="modalLogbookExport" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="logExportTitle" onclick="if(event.target===this)closeModal('modalLogbookExport')">
  <div class="db-modal__panel" style="max-width:520px;">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="logExportTitle">Unduh Rekap PDF Logbook</h3>
        <div class="db-card__sub">Pilih bulan laporan yang ingin diunduh atau dipratinjau dalam format resmi A4 BPS.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookExport')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <div class="db-card__body" style="display:grid;gap:14px;">
      @unless ($user->isIntern())
        <div class="db-field">
          <label class="db-label" for="logExportInternSelect">Peserta Magang <span class="db-req-star" aria-hidden="true">*</span></label>
          <select id="logExportInternSelect" class="db-select">
            <option value="">-- Pilih peserta --</option>
            @foreach ($logbookInterns as $li)
              <option value="{{ $li->id }}" @selected(($logbookFilters['intern_id'] ?? '') === (string) $li->id)>
                {{ $li->user?->name }} — {{ $li->institution?->canonical_name ?? '-' }}
              </option>
            @endforeach
          </select>
        </div>
      @endunless

      @if (($logbookAvailableMonths ?? collect())->isNotEmpty())
        <div class="db-field">
          <label class="db-label">Pilih Bulan Cepat</label>
          <div class="db-export-month-list" id="logExportMonthList">
            @foreach ($logbookAvailableMonths as $mOpt)
              <button
                type="button"
                class="db-export-month-item {{ $mOpt['value'] === $logbookMonth ? 'is-selected' : '' }}"
                data-export-month="{{ $mOpt['value'] }}"
                data-export-label="{{ $mOpt['label'] }}"
                onclick="selectLogbookExportMonth({{ Js::from($mOpt['value']) }})"
              >
                <div style="text-align:left;">
                  <div style="font-size:13.5px;font-weight:600;color:var(--p-heading);">{{ $mOpt['label'] }}</div>
                  <div style="font-size:11.5px;color:var(--u-muted);margin-top:2px;">
                    {{ $mOpt['total'] }} catatan · {{ $mOpt['approved'] }} disetujui{{ $mOpt['revision'] > 0 ? ' · ' . $mOpt['revision'] . ' revisi' : '' }}
                  </div>
                </div>
                <span class="ui-chip {{ $mOpt['total'] > 0 ? ($mOpt['approved'] === $mOpt['total'] ? 'ui-chip--ok' : 'ui-chip--sky') : '' }}" style="font-size:11px;">
                  {{ $mOpt['total'] > 0 ? $mOpt['total'] . ' entri' : 'Kosong' }}
                </span>
              </button>
            @endforeach
          </div>
        </div>
      @endif

      <div class="db-field">
        <label class="db-label" for="logExportMonthInput">Atau Pilih Bulan Lainnya</label>
        <input
          id="logExportMonthInput"
          type="month"
          value="{{ $logbookMonth }}"
          onchange="selectLogbookExportMonth(this.value)"
          class="db-input"
        >
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;padding-top:8px;border-top:1px solid var(--u-line-soft);">
        <button type="button" class="db-btn" onclick="closeModal('modalLogbookExport')">Batal</button>
        <button type="button" class="db-btn" onclick="triggerLogbookPdfExport(true)">Preview PDF</button>
        <button type="button" class="db-btn db-btn--primary" onclick="triggerLogbookPdfExport(false)">
          <x-ui.icon name="download" size="15" />
          <span>Unduh PDF</span>
        </button>
      </div>
    </div>
  </div>
</div>
@endif

@if (in_array($activeTab, ['logbooks', 'intern-detail'], true) && $user->canMentor())
<!-- MODAL: VERIFIKASI / REVISI LOGBOOK (KHUSUS PEMBIMBING) -->
<div id="modalLogbookReview" class="db-modal" onclick="if(event.target===this)closeModal('modalLogbookReview')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="logRevTitle">Verifikasi Logbook Harian</h3>
        <div class="db-card__sub" id="logRevMeta"></div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookReview')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <form id="logbookReviewForm" action="#" method="POST" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      @method('PATCH')
      <input type="hidden" name="approval_status" id="logRevStatusInput" value="APPROVED">
      @if ($activeTab === 'intern-detail')
        <input type="hidden" name="redirect_to" value="intern-detail">
      @endif

      <div style="padding:12px 14px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);display:grid;gap:6px;font-size:13px;">
        <div style="font-weight:600;color:var(--p-heading);" id="logRevActivityTitle"></div>
        <div style="color:var(--p-body);line-height:1.5;white-space:pre-line;" id="logRevActivityDesc"></div>
        <div id="logRevOutput" style="font-size:12px;color:var(--u-muted);display:none;"></div>
        <div id="logRevPhotoWrap" style="display:none;margin-top:6px;">
          <img id="logRevPhotoImg" src="" alt="Foto dokumentasi logbook" class="db-log-photo-thumb" style="max-height:180px;" onclick="openPhotoLightbox(this.src, 'Foto Dokumentasi Peserta')">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="logRevNoteInput">Catatan Pembimbing (wajib diisi jika meminta revisi)</label>
        <textarea id="logRevNoteInput" name="mentor_note" rows="3" maxlength="500" placeholder="Tuliskan catatan verifikasi atau poin perbaikan untuk peserta..." class="db-textarea"></textarea>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;padding-top:4px;">
        <button type="button" class="db-btn" onclick="closeModal('modalLogbookReview')">Batal</button>
        <button type="button" class="db-btn db-btn--danger" onclick="submitLogbookReview('REVISION')">Minta Revisi</button>
        <button type="button" class="db-btn db-btn--primary" onclick="submitLogbookReview('APPROVED')">Setujui Logbook</button>
      </div>
    </form>
  </div>
</div>
@endif

@if ($activeTab === 'projects' && ($user->isOperationalManager() || ($user->isIntern() && ! $isLockedIntern && $user->internProfile?->has_project)))
<!-- MODAL: TAMBAH / EDIT PROYEK AKHIR -->
<div id="modalProjectForm" class="db-modal" onclick="if(event.target===this)closeModal('modalProjectForm')">
  <div class="db-modal__panel db-modal__panel--wide">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="projectModalTitle">Tambah Proyek Akhir</h3>
        <div class="db-card__sub" id="projectModalSub">Lengkapi detail proyek, teknologi, tautan, dan lampiran laporan PDF jika ada.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalProjectForm')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <form id="projectForm" action="{{ route('dashboard.projects.store') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <input type="hidden" name="_method" id="projectFormMethod" value="PATCH" disabled>

      @if ($user->isOperationalManager())
      <div class="db-field" id="projectInternField">
        <label class="db-label" for="projectInternSelect">Peserta Pemilik Proyek</label>
        <select id="projectInternSelect" name="intern_id" required class="db-select">
          <option value="">-- Pilih peserta --</option>
          @foreach ($allInterns->sortByDesc('is_current') as $int)
            <option value="{{ $int->id }}">{{ $int->user->name }} — {{ $int->institution?->canonical_name ?? 'Belum lengkapi data' }} ({{ \App\Models\InternProfile::STAGES[$int->stage] }})</option>
          @endforeach
        </select>
      </div>
      @endif

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="projectTitleInput">Judul Proyek</label>
          <input id="projectTitleInput" type="text" name="title" required maxlength="255" placeholder="Contoh: Dashboard Otomasi Survei Harga Konsumen" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="projectCategoryInput">Kategori Proyek</label>
          <select id="projectCategoryInput" name="category" required class="db-select">
            @foreach (\App\Models\InternProject::CATEGORIES as $catKey => $catLabel)
              <option value="{{ $catKey }}">{{ $catLabel }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="projectDescInput">Deskripsi &amp; Luaran</label>
        <textarea id="projectDescInput" name="description" rows="4" required maxlength="2000" placeholder="Jelaskan latar belakang masalah, metode pengerjaan, dan hasil/dampak untuk BPS..." class="db-textarea"></textarea>
      </div>

      <div class="db-field">
        <label class="db-label" for="projectTechInput">Teknologi / Tools (Opsional, pisahkan dengan koma)</label>
        <input id="projectTechInput" type="text" name="tech_stack_raw" maxlength="300" placeholder="Contoh: Laravel, PostgreSQL, Python, Tableau, Figma" class="db-input">
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="projectRepoInput">Tautan Repositori (Opsional)</label>
          <input id="projectRepoInput" type="url" name="repo_url" maxlength="255" placeholder="https://github.com/..." class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="projectDemoInput">Tautan Demo / Presentasi (Opsional)</label>
          <input id="projectDemoInput" type="url" name="demo_url" maxlength="255" placeholder="https://..." class="db-input">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="projectDocInput">Lampiran Laporan / Dokumentasi PDF (Opsional, Maks 5MB)</label>
        <input id="projectDocInput" type="file" name="document_file" accept="application/pdf" class="db-input" style="padding-top:5px;">
        <div id="projectExistingDocWrap" style="display:none;align-items:center;justify-content:space-between;gap:8px;margin-top:6px;padding:8px 10px;border-radius:7px;background:var(--u-fill);border:1px solid var(--u-line);font-size:12px;">
          <span>Berkas laporan PDF sudah terlampir.</span>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;color:var(--db-danger);">
            <input type="checkbox" name="remove_document" id="projectRemoveDoc" value="1">
            <span>Hapus lampiran</span>
          </label>
        </div>
      </div>

      <p id="projectReapproveNotice" style="display:none;margin:0;font-size:12px;color:var(--db-warn);">
        Mengubah isi proyek akan mengembalikan statusnya ke <strong>Menunggu Review</strong> agar pembimbing meninjau versi terbaru.
      </p>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalProjectForm')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary" id="projectSubmitBtn">Simpan Proyek</button>
      </div>
    </form>
  </div>
</div>
@endif

@if (in_array($activeTab, ['projects', 'intern-detail'], true) && $showProjects)
<!-- MODAL: DETAIL, MILESTONE, RIWAYAT & REVIEW PROYEK AKHIR (Semua Peran) -->
<div id="modalProjectDetail" class="db-modal" onclick="if(event.target===this)closeModal('modalProjectDetail')">
  <div class="db-modal__panel db-modal__panel--wide" style="max-width:760px;">
    <div class="db-card__head">
      <div style="min-width:0;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-bottom:4px;">
          <span id="projDetCategory" class="ui-chip ui-chip--accent"></span>
          <span id="projDetStatus" class="ui-chip"></span>
        </div>
        <h3 class="db-card__title" id="projDetTitle">Detail Proyek</h3>
        <div class="db-card__sub" id="projDetMeta"></div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalProjectDetail')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>

    <div class="db-card__body" style="display:grid;gap:16px;max-height:76vh;overflow-y:auto;">
      <div>
        <div class="db-label" style="margin-bottom:6px;">Deskripsi &amp; Luaran</div>
        <div id="projDetDesc" style="font-size:13.5px;line-height:1.6;color:var(--u-ink);white-space:pre-line;"></div>
      </div>

      <div id="projDetTechWrap" style="display:none;">
        <div class="db-label" style="margin-bottom:6px;">Teknologi / Tools</div>
        <div id="projDetTech" class="db-item-card__tags"></div>
      </div>

      <div>
        <div class="db-label" style="margin-bottom:6px;">Tautan &amp; Lampiran</div>
        <div id="projDetLinks" style="display:flex;flex-wrap:wrap;gap:8px;"></div>
      </div>

      <div id="projDetNoteBox" style="display:none;padding:12px 14px;border-radius:8px;border:1px solid var(--u-line);background:var(--u-fill);font-size:13px;line-height:1.5;">
        <div style="font-weight:600;margin-bottom:4px;" id="projDetNoteHead">Catatan Pembimbing</div>
        <div id="projDetNoteText" style="white-space:pre-line;"></div>
      </div>

      <!-- MILESTONE & PROGRES TAHAPAN -->
      <div style="padding-top:14px;border-top:1px solid var(--u-line);display:grid;gap:10px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
          <div>
            <div class="db-label" style="margin:0;">Milestone &amp; Tahapan Proyek</div>
            <div id="projMilestoneSummary" style="font-size:12px;color:var(--u-muted);margin-top:2px;"></div>
          </div>
          <button type="button" id="projAddMilestoneToggle" class="db-btn db-btn--sm" style="display:none;" onclick="toggleMilestoneForm()"><x-ui.icon name="plus" size="14" /><span>Tambah Milestone</span></button>
        </div>

        <div class="db-bar"><span id="projMilestoneBar" style="width:0%;"></span></div>

        <!-- Form Tambah Milestone -->
        <form id="projMilestoneForm" action="#" method="POST" style="display:none;gap:10px;padding:12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line);">
          @csrf
          @if ($activeTab === 'intern-detail')
            <input type="hidden" name="redirect_to" value="intern-detail">
          @endif
          <div class="db-grid-2">
            <div class="db-field">
              <label class="db-label" for="msTitleInput">Nama Tahap / Milestone</label>
              <input id="msTitleInput" type="text" name="title" required minlength="3" maxlength="180" placeholder="Contoh: Rancang Skema Database & API" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label" for="msTargetInput">Target Selesai (Opsional)</label>
              <input id="msTargetInput" type="date" name="target_date" class="db-input">
            </div>
          </div>
          <div class="db-grid-2">
            <div class="db-field">
              <label class="db-label" for="msStatusInput">Status Awal</label>
              <select id="msStatusInput" name="status" class="db-select">
                @foreach (\App\Models\ProjectMilestone::STATUSES as $msKey => $msLabel)
                  <option value="{{ $msKey }}">{{ $msLabel }}</option>
                @endforeach
              </select>
            </div>
            <div class="db-field">
              <label class="db-label" for="msDescInput">Catatan Singkat (Opsional)</label>
              <input id="msDescInput" type="text" name="description" maxlength="500" placeholder="Target luaran tahap ini..." class="db-input">
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" class="db-btn db-btn--sm" onclick="toggleMilestoneForm(false)">Batal</button>
            <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan Milestone</button>
          </div>
        </form>

        <div id="projMilestoneList" style="display:grid;gap:8px;"></div>
      </div>

      <!-- RIWAYAT PROYEK & MILESTONE (TIMELINE IMMUTABLE) -->
      <div style="padding-top:14px;border-top:1px solid var(--u-line);display:grid;gap:8px;">
        <div class="db-label" style="margin:0;">Riwayat Milestone &amp; Review Proyek</div>
        <div id="projHistoryList" style="display:grid;gap:6px;max-height:210px;overflow-y:auto;"></div>
      </div>

      <!-- Panel Review (Khusus Pembimbing peserta terkait) -->
      <form id="projReviewForm" action="#" method="POST" style="display:none;gap:12px;padding-top:14px;border-top:1px solid var(--u-line);">
        @csrf
        @method('PATCH')
        <input type="hidden" name="status" id="projReviewStatusInput" value="APPROVED">
        <div class="db-field">
          <label class="db-label" for="projReviewNote">Catatan Pembimbing (wajib diisi jika meminta revisi)</label>
          <textarea id="projReviewNote" name="reviewer_note" rows="3" maxlength="1000" placeholder="Tuliskan masukan, apresiasi, atau poin yang perlu diperbaiki..." class="db-textarea"></textarea>
        </div>
        <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;">
          <button type="button" class="db-btn db-btn--danger" onclick="submitProjectReview('REVISION')">Minta Revisi</button>
          <button type="button" class="db-btn db-btn--primary" onclick="submitProjectReview('APPROVED')">Setujui Proyek</button>
        </div>
      </form>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding-top:6px;border-top:1px solid var(--u-line-soft);">
        <div style="font-size:12px;color:var(--u-muted);" id="projDetUpdated"></div>
        <div style="display:inline-flex;gap:8px;">
          <button type="button" id="projDetEditBtn" class="db-btn" style="display:none;">Edit Proyek</button>
          <button type="button" class="db-btn" onclick="closeModal('modalProjectDetail')">Tutup</button>
        </div>
      </div>
    </div>
  </div>
</div>
@endif

@if ($user->isOperationalManager() && in_array($activeTab, ['mentors', 'users'], true))
<!-- MODAL: TAMBAH PEMBIMBING BPS (Reusable db.modal, static backdrop) -->
<x-db.modal
  id="modalAddMentor"
  title="Tambah Akun Pembimbing BPS"
  subtitle="Pembuatan akun pembimbing untuk penempatan peserta magang"
  size="md"
  :dismissable="false"
  :form="true"
  :form-action="route('dashboard.mentors.store')"
  form-method="POST"
>
  <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
  <div class="db-field">
    <label class="db-label" for="addMentorName">Nama Lengkap &amp; Gelar</label>
    <input id="addMentorName" type="text" name="name" required maxlength="150" placeholder="Nama pegawai BPS" class="db-input">
  </div>
  <div class="db-field">
    <label class="db-label" for="addMentorEmail">Email Resmi BPS</label>
    <input id="addMentorEmail" type="email" name="email" required placeholder="nama@bps.go.id" class="db-input">
  </div>
  <div class="db-field">
    <label class="db-label" for="addMentorDivision">Divisi / Fungsi Penempatan (Opsional)</label>
    <select id="addMentorDivision" name="division_id" class="db-select">
      <option value="">-- Dilengkapi pembimbing saat onboarding --</option>
      @foreach (($activeDivisions ?? collect()) as $div)
        <option value="{{ $div->id }}">{{ $div->name }}</option>
      @endforeach
    </select>
  </div>
  <p style="margin:0;font-size:12px;color:var(--u-muted);">Akun dibuat dengan kata sandi default. Pembimbing wajib mengganti sandi dan melengkapi NIP serta divisi saat masuk pertama.</p>

  <x-slot:footer>
    <span class="db-modal__foot-meta">Tekan <strong>Batal</strong> atau <strong>×</strong> untuk menutup</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalAddMentor')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary">Buat Akun Pembimbing</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if ($user->isSuperAdmin() && $activeTab === 'users')
<!-- MODAL: TAMBAH AKUN PEJABAT / ADMIN (Reusable db.modal, static backdrop) -->
<x-db.modal
  id="modalAddStaffAccount"
  title="Tambah Akun Pejabat / Pengelola"
  subtitle="Buat akun individu baru untuk Kepala BPS, Admin Administrasi, atau Super Admin (TI)."
  size="md"
  :dismissable="false"
  :form="true"
  :form-action="route('dashboard.accounts.store')"
  form-method="POST"
>
  <div class="db-field">
    <label class="db-label" for="addStaffName">Nama Lengkap &amp; Gelar</label>
    <input id="addStaffName" type="text" name="name" required maxlength="150" placeholder="Nama lengkap pegawai BPS" class="db-input">
  </div>
  <div class="db-field">
    <label class="db-label" for="addStaffEmail">Email Resmi BPS</label>
    <input id="addStaffEmail" type="email" name="email" required placeholder="nama@bps.go.id" class="db-input">
  </div>
  <div class="db-field">
    <label class="db-label" for="addStaffRole">Peran Akses</label>
    <select id="addStaffRole" name="role" required class="db-select" onchange="toggleStaffDualHatVisibility(this.value)">
      <option value="ADMIN">Admin Administrasi (Bagian Umum)</option>
      <option value="KEPALA_BPS">Kepala BPS (Pimpinan · Read-Only Oversight)</option>
      <option value="SUPER_ADMIN">Pengelola Sistem (Super Admin TI)</option>
    </select>
  </div>
  <div id="addStaffDualHatWrap" style="display:grid;gap:10px;padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
    <label style="display:flex;align-items:center;gap:8px;font-size:13px;cursor:pointer;">
      <input type="checkbox" name="is_mentor_active" value="1" id="addStaffDualHatCheck" style="width:15px;height:15px;accent-color:var(--p-accent);">
      <span><strong>Aktifkan Rangkap Pembimbing (Dual-Hat)</strong> — izinkan membimbing peserta magang secara langsung</span>
    </label>
    <div class="db-field">
      <label class="db-label" for="addStaffDiv">Divisi Penempatan (jika merangkap Pembimbing)</label>
      <select id="addStaffDiv" name="division_id" class="db-select">
        <option value="">-- Pilih Divisi --</option>
        @foreach (($activeDivisions ?? collect()) as $div)
          <option value="{{ $div->id }}">{{ $div->name }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <x-slot:footer>
    <span class="db-modal__foot-meta">Tekan <strong>Batal</strong> atau <strong>×</strong> untuk menutup</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalAddStaffAccount')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary">Buat Akun</button>
    </div>
  </x-slot:footer>
</x-db.modal>

  <!-- MODAL: UBAH PERAN / ROTASI JABATAN -->
  <div id="modalChangeRole" class="db-modal" role="dialog" aria-modal="true" onclick="if(event.target===this)closeModal('modalChangeRole')">
    <div class="db-modal__panel" style="max-width:440px;">
      <div class="db-card__head">
        <div>
          <h3 class="db-card__title">Ubah Peran / Rotasi Jabatan</h3>
          <div class="db-card__sub" id="changeRoleSub">Pilih peran baru untuk akun ini</div>
        </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalChangeRole')" aria-label="Tutup">
          <x-ui.icon name="x" size="16" />
        </button>
      </div>
      <form id="changeRoleForm" action="#" method="POST" class="db-card__body" style="display:grid;gap:14px;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="change_role">
        <div class="db-field">
          <label class="db-label" for="changeRoleSelect">Peran Baru</label>
          <select id="changeRoleSelect" name="role" required class="db-select">
            <option value="SUPER_ADMIN">Pengelola Sistem (Admin TI)</option>
            <option value="KEPALA_BPS">Kepala BPS (Pimpinan)</option>
            <option value="ADMIN">Admin Administrasi</option>
            <option value="MENTOR">Pembimbing BPS</option>
          </select>
        </div>
        <p style="margin:0;font-size:12px;color:var(--u-muted);">Perubahan peran langsung dicatat pada Audit Log Tata Kelola. Untuk mengangkat ke Kepala BPS, pastikan tidak ada bimbingan aktif tersisa.</p>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
          <button type="button" class="db-btn" onclick="closeModal('modalChangeRole')">Batal</button>
          <button type="submit" class="db-btn db-btn--primary">Simpan Peran</button>
        </div>
      </form>
    </div>
  </div>
@endif

@if ($user->isOperationalManager() && $activeTab === 'users')
  <!-- MODAL: NONAKTIFKAN / OFFBOARD AKUN -->
  <div id="modalDeactivateAccount" class="db-modal" role="dialog" aria-modal="true" onclick="if(event.target===this)closeModal('modalDeactivateAccount')">
    <div class="db-modal__panel" style="max-width:460px;">
      <div class="db-card__head">
        <div>
          <h3 class="db-card__title">Nonaktifkan / Offboard Akun</h3>
          <div class="db-card__sub" id="deactivateSub">Kunci akses masuk dan pertahankan seluruh arsip riwayat.</div>
        </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalDeactivateAccount')" aria-label="Tutup">
          <x-ui.icon name="x" size="16" />
        </button>
      </div>
      <form id="deactivateAccountForm" action="#" method="POST" class="db-card__body" style="display:grid;gap:14px;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="action" value="deactivate">
        <div class="db-field">
          <label class="db-label" for="deactivateReasonSelect">Alasan Penonaktifan</label>
          <select id="deactivateReasonSelect" class="db-select" onchange="document.getElementById('deactivateReasonInput').value = this.value">
            @foreach (\App\Models\User::DEACTIVATION_REASONS as $rOpt)
              <option value="{{ $rOpt }}">{{ $rOpt }}</option>
            @endforeach
          </select>
        </div>
        <div class="db-field">
          <label class="db-label" for="deactivateReasonInput">Detail Alasan (Tercatat di Audit Log)</label>
          <input id="deactivateReasonInput" type="text" name="deactivation_reason" required maxlength="255" value="Mutasi / Pindah Satker" class="db-input">
        </div>
        <p style="margin:0;font-size:12px;color:var(--u-muted);">Seluruh sesi login aktif pengguna akan diputus seketika. Jika akun ini masih membimbing peserta aktif, alihkan dulu pesertanya di menu Data Mentor.</p>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
          <button type="button" class="db-btn" onclick="closeModal('modalDeactivateAccount')">Batal</button>
          <button type="submit" class="db-btn db-btn--danger">Nonaktifkan Akun</button>
        </div>
      </form>
    </div>
  </div>
@endif

<script>
  function toggleStaffDualHatVisibility(role) {
    const wrap = document.getElementById('addStaffDualHatWrap');
    const check = document.getElementById('addStaffDualHatCheck');
    if (!wrap) return;
    const isKepala = role === 'KEPALA_BPS';
    wrap.style.display = isKepala ? 'none' : 'grid';
    if (isKepala && check) check.checked = false;
  }

  function openChangeRoleModal(data) {
    const form = document.getElementById('changeRoleForm');
    const sub = document.getElementById('changeRoleSub');
    const sel = document.getElementById('changeRoleSelect');
    if (form && data.url) form.action = data.url;
    if (sub && data.name) sub.textContent = 'Ubah peran untuk ' + data.name;
    if (sel && data.role) sel.value = data.role;
    openModal('modalChangeRole');
  }

  function openDeactivateModal(data) {
    const form = document.getElementById('deactivateAccountForm');
    const sub = document.getElementById('deactivateSub');
    if (form && data.url) form.action = data.url;
    if (sub && data.name) sub.textContent = 'Nonaktifkan akun ' + data.name + ' (sesi aktif langsung diputus)';
    openModal('modalDeactivateAccount');
  }

  var docInternCatalog = @json($docInternPickerOptions ?? []);
  var docSelectedInterns = [];
  var docTagHighlightIndex = -1;
  var docTagSuggestions = [];
  var docInstAutoFilled = false;
  var docNumberedTypes = @json(\App\Models\InternshipLetter::NUMBERED_TYPES);

  function syncDocumentNumberVisibility() {
    const typeEl = document.getElementById('letterTypeInput');
    const numWrap = document.getElementById('letterNumberWrap');
    const numLabel = document.getElementById('letterNumberLabel');
    const numInput = document.getElementById('letterNumberInput');
    const cvHint = document.getElementById('letterCvHint');
    if (!typeEl || !numWrap) return;
    const type = typeEl.value || 'PENGAJUAN';
    const isCv = type === 'CV_RESUME';
    numWrap.style.display = isCv ? 'none' : '';
    if (cvHint) cvHint.style.display = isCv ? '' : 'none';
    if (isCv && numInput) {
      numInput.value = '';
    }
    if (numLabel) {
      numLabel.textContent = docNumberedTypes.includes(type) ? 'Nomor Surat (Opsional)' : 'Nomor Dokumen (Opsional)';
    }
  }

  function renderDocInternTags() {
    const chipsEl = document.getElementById('docInternTagChips');
    const hiddenEl = document.getElementById('docInternHiddenInputs');
    const inputEl = document.getElementById('docInternTagInput');
    if (!chipsEl || !hiddenEl) return;

    chipsEl.innerHTML = '';
    hiddenEl.innerHTML = '';

    docSelectedInterns.forEach(function (intern) {
      const chip = document.createElement('span');
      chip.className = 'db-tag-chip';

      const nameSpan = document.createElement('span');
      nameSpan.className = 'db-tag-chip__name';
      nameSpan.textContent = intern.name;
      chip.appendChild(nameSpan);

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'db-tag-chip__remove';
      removeBtn.setAttribute('aria-label', 'Hapus ' + intern.name);
      removeBtn.textContent = '×';
      removeBtn.addEventListener('click', function (ev) {
        ev.stopPropagation();
        removeDocInternTag(intern.id);
      });
      chip.appendChild(removeBtn);
      chipsEl.appendChild(chip);

      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = 'intern_ids[]';
      hidden.value = String(intern.id);
      hiddenEl.appendChild(hidden);
    });

    if (inputEl) {
      inputEl.placeholder = docSelectedInterns.length > 0
        ? 'Tambah peserta lain...'
        : 'Ketik nama peserta, NIM, atau kampus...';
    }
  }

  function closeDocInternMenu() {
    const menu = document.getElementById('docInternTagMenu');
    const input = document.getElementById('docInternTagInput');
    if (menu) {
      menu.classList.remove('is-open');
      menu.innerHTML = '';
    }
    if (input) input.setAttribute('aria-expanded', 'false');
    docTagSuggestions = [];
    docTagHighlightIndex = -1;
  }

  function addDocInternTag(internObj) {
    if (!internObj || !internObj.id) return;
    const idNum = Number(internObj.id);
    if (docSelectedInterns.some(function (x) { return Number(x.id) === idNum; })) return;

    docSelectedInterns.push({
      id: idNum,
      name: internObj.name || 'Peserta',
      institution_id: internObj.institution_id || null,
      institution_name: internObj.institution_name || '',
    });

    // Auto-fill institusi dari peserta pertama bila belum dipilih manual
    const instEl = document.getElementById('letterInstInput');
    if (instEl && internObj.institution_id && (!instEl.value || docInstAutoFilled)) {
      instEl.value = String(internObj.institution_id);
      docInstAutoFilled = true;
    }

    renderDocInternTags();
    const input = document.getElementById('docInternTagInput');
    if (input) {
      input.value = '';
      input.focus();
    }
    closeDocInternMenu();
  }

  function removeDocInternTag(id) {
    const idNum = Number(id);
    docSelectedInterns = docSelectedInterns.filter(function (x) { return Number(x.id) !== idNum; });
    renderDocInternTags();
    if (docSelectedInterns.length === 0 && docInstAutoFilled) {
      const instEl = document.getElementById('letterInstInput');
      if (instEl) instEl.value = '';
      docInstAutoFilled = false;
    }
  }

  function renderDocInternSuggestions(query) {
    const menu = document.getElementById('docInternTagMenu');
    const input = document.getElementById('docInternTagInput');
    if (!menu || !input) return;

    const q = (query || '').trim().toLowerCase();
    if (!q) {
      closeDocInternMenu();
      return;
    }

    const selectedSet = new Set(docSelectedInterns.map(function (x) { return Number(x.id); }));
    docTagSuggestions = docInternCatalog.filter(function (item) {
      if (selectedSet.has(Number(item.id))) return false;
      const haystack = (item.name + ' ' + (item.nim || '') + ' ' + (item.institution_name || '')).toLowerCase();
      return haystack.includes(q);
    }).slice(0, 8);

    menu.innerHTML = '';
    if (docTagSuggestions.length === 0) {
      const empty = document.createElement('div');
      empty.className = 'db-tag-picker__empty';
      empty.textContent = 'Peserta tidak ditemukan.';
      menu.appendChild(empty);
      docTagHighlightIndex = -1;
    } else {
      docTagHighlightIndex = 0;
      docTagSuggestions.forEach(function (item, idx) {
        const opt = document.createElement('button');
        opt.type = 'button';
        opt.role = 'option';
        opt.className = 'db-tag-picker__option' + (idx === 0 ? ' is-highlighted' : '');
        opt.setAttribute('data-tag-opt-idx', String(idx));

        const left = document.createElement('div');
        left.style.minWidth = '0';
        const nameEl = document.createElement('div');
        nameEl.className = 'db-tag-picker__opt-name';
        nameEl.textContent = item.name;
        const metaEl = document.createElement('div');
        metaEl.className = 'db-tag-picker__opt-meta';
        metaEl.textContent = [item.nim, item.institution_name].filter(Boolean).join(' · ') || 'Institusi belum diisi';
        left.appendChild(nameEl);
        left.appendChild(metaEl);

        const badge = document.createElement('span');
        badge.className = 'ui-chip ' + (item.is_current ? 'ui-chip--green' : '');
        badge.style.fontSize = '10.5px';
        badge.textContent = item.is_current ? 'Aktif' : 'Alumni';

        opt.appendChild(left);
        opt.appendChild(badge);
        opt.addEventListener('mousedown', function (ev) {
          ev.preventDefault();
          addDocInternTag(item);
        });
        menu.appendChild(opt);
      });
    }

    menu.classList.add('is-open');
    input.setAttribute('aria-expanded', 'true');
  }

  function updateDocTagHighlight() {
    document.querySelectorAll('#docInternTagMenu .db-tag-picker__option').forEach(function (el, idx) {
      const active = idx === docTagHighlightIndex;
      el.classList.toggle('is-highlighted', active);
      if (active) el.scrollIntoView({ block: 'nearest' });
    });
  }

  (function initDocInternTagPicker() {
    const input = document.getElementById('docInternTagInput');
    const picker = document.getElementById('docInternTagPicker');
    const instEl = document.getElementById('letterInstInput');
    if (instEl && !instEl.dataset.tagBound) {
      instEl.dataset.tagBound = '1';
      instEl.addEventListener('change', function () {
        docInstAutoFilled = false;
      });
    }
    if (!input || !picker || input.dataset.tagBound) return;
    input.dataset.tagBound = '1';

    input.addEventListener('input', function () {
      renderDocInternSuggestions(input.value);
    });

    input.addEventListener('keydown', function (ev) {
      if (ev.key === 'ArrowDown') {
        if (docTagSuggestions.length > 0) {
          ev.preventDefault();
          docTagHighlightIndex = (docTagHighlightIndex + 1) % docTagSuggestions.length;
          updateDocTagHighlight();
        }
      } else if (ev.key === 'ArrowUp') {
        if (docTagSuggestions.length > 0) {
          ev.preventDefault();
          docTagHighlightIndex = (docTagHighlightIndex - 1 + docTagSuggestions.length) % docTagSuggestions.length;
          updateDocTagHighlight();
        }
      } else if (ev.key === 'Enter') {
        if (docTagSuggestions.length > 0 && docTagHighlightIndex >= 0) {
          ev.preventDefault();
          addDocInternTag(docTagSuggestions[docTagHighlightIndex]);
        }
      } else if (ev.key === 'Backspace' && input.value === '' && docSelectedInterns.length > 0) {
        removeDocInternTag(docSelectedInterns[docSelectedInterns.length - 1].id);
      } else if (ev.key === 'Escape') {
        if (docTagSuggestions.length > 0 || document.getElementById('docInternTagMenu')?.classList.contains('is-open')) {
          ev.preventDefault();
          ev.stopPropagation();
          closeDocInternMenu();
        }
      }
    });

    if (!window.__docInternClickOutsideBound) {
      window.__docInternClickOutsideBound = true;
      document.addEventListener('click', function (ev) {
        const activePicker = document.getElementById('docInternTagPicker');
        if (activePicker && !activePicker.contains(ev.target)) {
          closeDocInternMenu();
        }
      });
    }
  })();

  var letterFormIsEdit = false;
  var letterFormHasExistingFile = false;

  function setLetterStorageMode(mode) {
    const resolved = ['FILE', 'GDRIVE', 'HYBRID'].includes(mode) ? mode : 'FILE';
    document.querySelectorAll('#letterStorageModePicker [data-letter-mode]').forEach(function (btn) {
      btn.classList.toggle('is-active', btn.getAttribute('data-letter-mode') === resolved);
    });
    if (typeof window.syncSegNavIndicator === 'function') {
      window.syncSegNavIndicator(document.getElementById('letterStorageModePicker'), true);
    }

    const pdfWrap = document.getElementById('letterPdfWrap');
    const driveWrap = document.getElementById('letterDriveWrap');
    const pdfInput = document.getElementById('letterPdfInput');
    const driveInput = document.getElementById('letterDriveInput');
    const removePdfWrap = document.getElementById('letterRemovePdfWrap');
    const removePdfCb = document.getElementById('letterRemovePdf');

    const showPdf = resolved === 'FILE' || resolved === 'HYBRID';
    const showDrive = resolved === 'GDRIVE' || resolved === 'HYBRID';

    if (pdfWrap) pdfWrap.style.display = showPdf ? '' : 'none';
    if (driveWrap) driveWrap.style.display = showDrive ? '' : 'none';

    if (pdfInput) {
      pdfInput.required = showPdf && (!letterFormIsEdit || !letterFormHasExistingFile);
    }
    if (driveInput) {
      driveInput.required = showDrive;
      if (!showDrive) driveInput.value = '';
    }
    if (removePdfWrap && removePdfCb) {
      if (resolved === 'GDRIVE' && letterFormIsEdit && letterFormHasExistingFile) {
        removePdfCb.checked = true;
        removePdfWrap.style.display = 'none';
      } else {
        removePdfCb.checked = false;
        removePdfWrap.style.display = (letterFormIsEdit && letterFormHasExistingFile && resolved === 'HYBRID') ? 'flex' : 'none';
      }
    }
  }

  function openLetterFormModal(data, preset) {
    const form = document.getElementById('letterForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const opts = preset || {};
    letterFormIsEdit = isEdit;
    letterFormHasExistingFile = Boolean(isEdit && data.has_file);

    const methodEl = document.getElementById('letterFormMethod');
    const pdfInput = document.getElementById('letterPdfInput');
    const pdfHint = document.getElementById('letterPdfHint');
    const driveInput = document.getElementById('letterDriveInput');
    const redirectToEl = document.getElementById('letterRedirectTo');
    const redirectInternEl = document.getElementById('letterRedirectInternId');

    form.action = isEdit ? data.update_url : @json(route('dashboard.letters.store'));
    methodEl.disabled = !isEdit;
    if (redirectToEl) redirectToEl.value = opts.redirect_to || (isEdit && data.redirect_to ? data.redirect_to : '');
    if (redirectInternEl) redirectInternEl.value = opts.redirect_intern_id || (isEdit && data.redirect_intern_id ? String(data.redirect_intern_id) : '');

    document.getElementById('letterModalTitle').textContent = isEdit ? 'Edit Dokumen' : 'Tambahkan Dokumen';
    document.getElementById('letterModalSub').textContent = isEdit
      ? 'Perbarui detail dokumen, berkas PDF lokal, atau tautan Google Drive.'
      : 'Unggah berkas PDF lokal, tautan Google Drive, atau keduanya sekaligus.';
    document.getElementById('letterSubmitBtn').textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Dokumen';

    const typeEl = document.getElementById('letterTypeInput');
    if (typeEl) {
      const targetType = isEdit ? (data.type || 'PENGAJUAN') : (opts.type || typeEl.options[0]?.value || 'PENGAJUAN');
      if (Array.from(typeEl.options).some(function (o) { return o.value === targetType; })) {
        typeEl.value = targetType;
      }
    }

    document.getElementById('letterTitleInput').value = isEdit ? (data.title || data.letter_number || '') : '';
    document.getElementById('letterNumberInput').value = isEdit ? (data.letter_number || '') : '';
    document.getElementById('letterDateInput').value = isEdit ? (data.letter_date || '') : @json(now()->toDateString());
    document.getElementById('letterNotesInput').value = isEdit ? (data.notes || '') : '';
    syncDocumentNumberVisibility();

    // Reset & isi tag peserta
    docSelectedInterns = [];
    docInstAutoFilled = false;
    const instEl = document.getElementById('letterInstInput');
    if (instEl) instEl.value = '';

    const prefillIds = isEdit && Array.isArray(data.intern_ids)
      ? data.intern_ids.map(Number)
      : (opts.intern_id ? [Number(opts.intern_id)] : []);
    const prefillMap = new Map();
    if (isEdit && Array.isArray(data.intern_items)) {
      data.intern_items.forEach(function (it) { prefillMap.set(Number(it.id), it); });
    }
    docInternCatalog.forEach(function (it) {
      if (!prefillMap.has(Number(it.id))) prefillMap.set(Number(it.id), it);
    });
    prefillIds.forEach(function (id) {
      const found = prefillMap.get(id) || (opts.intern_id && Number(opts.intern_id) === id ? {
        id: id,
        name: opts.intern_name || 'Peserta',
        institution_id: opts.institution_id || null,
      } : null);
      if (found) {
        docSelectedInterns.push({
          id: Number(found.id),
          name: found.name || 'Peserta',
          institution_id: found.institution_id || null,
        });
      }
    });
    renderDocInternTags();
    closeDocInternMenu();
    const tagInput = document.getElementById('docInternTagInput');
    if (tagInput) tagInput.value = '';

    if (instEl) {
      const instVal = isEdit ? data.institution_id : (opts.institution_id || docSelectedInterns[0]?.institution_id || '');
      instEl.value = instVal ? String(instVal) : '';
      docInstAutoFilled = !isEdit && Boolean(instVal);
    }

    if (pdfInput) pdfInput.value = '';
    if (driveInput) driveInput.value = isEdit ? (data.external_url || '') : '';

    document.getElementById('letterPdfLabel').textContent = (isEdit && letterFormHasExistingFile)
      ? 'Ganti Berkas PDF (Opsional, Maks 5MB)'
      : 'Berkas PDF (Maks 5MB)';
    if (pdfHint) pdfHint.style.display = (isEdit && letterFormHasExistingFile) ? '' : 'none';

    const initialMode = isEdit ? (data.storage_mode || (data.external_url ? (data.has_file ? 'HYBRID' : 'GDRIVE') : 'FILE')) : 'FILE';
    setLetterStorageMode(initialMode);

    openModal('modalAddLetter');
  }

  function openDocumentDetailModal(doc) {
    if (!doc) return;
    document.getElementById('docDetTitle').textContent = doc.title || 'Detail Dokumen';
    document.getElementById('docDetSub').textContent = doc.type_label || 'Dokumen';

    const typeChip = document.getElementById('docDetTypeChip');
    if (typeChip) {
      typeChip.className = 'ui-chip ' + (doc.type_tone || '');
      typeChip.textContent = doc.type_label || 'Dokumen';
    }
    const storageChip = document.getElementById('docDetStorageChip');
    if (storageChip) {
      storageChip.className = 'ui-chip ' + (doc.storage_tone || '');
      storageChip.textContent = doc.storage_label || 'PDF Lokal';
    }

    document.getElementById('docDetNumber').textContent = doc.letter_number || '—';
    document.getElementById('docDetDate').textContent = doc.date_label || '—';
    document.getElementById('docDetInst').textContent = doc.institution_name || '—';
    document.getElementById('docDetUploader').textContent = doc.uploader_name || '—';

    const notesWrap = document.getElementById('docDetNotesWrap');
    const notesEl = document.getElementById('docDetNotes');
    if (doc.notes) {
      notesWrap.style.display = '';
      notesEl.textContent = doc.notes;
    } else {
      notesWrap.style.display = 'none';
    }

    const internsEl = document.getElementById('docDetInterns');
    internsEl.innerHTML = '';
    const list = Array.isArray(doc.interns) ? doc.interns : [];
    if (list.length === 0) {
      const muted = document.createElement('span');
      muted.style.cssText = 'font-size:12.5px;color:var(--u-muted);';
      muted.textContent = 'Dokumen umum (tidak ditautkan ke peserta tertentu)';
      internsEl.appendChild(muted);
    } else {
      list.forEach(function (it) {
        if (it.url) {
          const link = document.createElement('a');
          link.href = it.url;
          link.className = 'ui-chip';
          link.style.textDecoration = 'none';
          link.textContent = it.name;
          internsEl.appendChild(link);
        } else {
          const chip = document.createElement('span');
          chip.className = 'ui-chip';
          chip.textContent = it.name;
          internsEl.appendChild(chip);
        }
      });
    }

    const actionsEl = document.getElementById('docDetPrimaryActions');
    actionsEl.innerHTML = '';
    if (doc.preview_url) {
      const prevBtn = document.createElement('button');
      prevBtn.type = 'button';
      prevBtn.className = 'db-btn db-btn--primary db-btn--sm';
      prevBtn.textContent = 'Preview PDF';
      prevBtn.addEventListener('click', function () {
        closeModal('modalDocumentDetail');
        openPdfPreview(doc.preview_url, doc.title, doc.download_url);
      });
      actionsEl.appendChild(prevBtn);
    }
    if (doc.download_url) {
      const dlLink = document.createElement('a');
      dlLink.href = doc.download_url;
      dlLink.className = 'db-btn db-btn--sm';
      dlLink.textContent = 'Unduh PDF';
      actionsEl.appendChild(dlLink);
    }
    if (doc.drive_url) {
      const gdLink = document.createElement('a');
      gdLink.href = doc.drive_url;
      gdLink.target = '_blank';
      gdLink.rel = 'noopener noreferrer';
      gdLink.className = 'db-btn ' + (doc.preview_url ? '' : 'db-btn--primary ') + 'db-btn--sm';
      gdLink.textContent = 'Buka Google Drive';
      actionsEl.appendChild(gdLink);
    }

    openModal('modalDocumentDetail');
  }

  function updateLogbookDescCounter() {
    const descEl = document.getElementById('logDescInput');
    const counterEl = document.getElementById('logDescCounter');
    if (!descEl || !counterEl) return;
    const len = descEl.value.trim().length;
    counterEl.textContent = len + ' / min. 10 karakter';
    counterEl.style.color = len >= 10 ? 'var(--bps-green)' : 'var(--u-muted)';
  }

  function clearLogbookNewPhoto() {
    const input = document.getElementById('logPhotoInput');
    const wrap = document.getElementById('logPhotoNewPreviewWrap');
    const img = document.getElementById('logPhotoNewPreviewImg');
    if (input) input.value = '';
    if (img && img.dataset.objectUrl) {
      URL.revokeObjectURL(img.dataset.objectUrl);
      delete img.dataset.objectUrl;
      img.src = '';
    }
    if (wrap) wrap.style.display = 'none';
  }

  function previewLogbookPhoto(input) {
    const file = input && input.files && input.files[0];
    const wrap = document.getElementById('logPhotoNewPreviewWrap');
    const img = document.getElementById('logPhotoNewPreviewImg');
    const nameEl = document.getElementById('logPhotoNewName');
    if (!file || !file.type.startsWith('image/')) {
      clearLogbookNewPhoto();
      return;
    }
    if (img && img.dataset.objectUrl) {
      URL.revokeObjectURL(img.dataset.objectUrl);
    }
    const url = URL.createObjectURL(file);
    if (img) {
      img.src = url;
      img.dataset.objectUrl = url;
    }
    if (nameEl) nameEl.textContent = file.name;
    if (wrap) wrap.style.display = 'flex';
  }

  function syncLogbookAttendanceFields() {
    const att = document.getElementById('logAttendanceInput')?.value || 'HADIR';
    const isWorking = att === 'HADIR' || att === 'DINAS_LUAR';
    const timeRow = document.getElementById('logTimeRow');
    const checkIn = document.getElementById('logCheckInInput');
    const checkOut = document.getElementById('logCheckOutInput');
    const titleLabel = document.getElementById('logTitleLabel');
    const descLabel = document.getElementById('logDescLabel');
    const outLabel = document.getElementById('logOutputLabel');
    const outInput = document.getElementById('logOutputInput');

    if (timeRow) timeRow.style.display = isWorking ? '' : 'none';
    if (checkIn) {
      checkIn.required = isWorking;
      if (isWorking && !checkIn.value) checkIn.value = '08:00';
      if (!isWorking) checkIn.value = '';
    }
    if (checkOut) {
      checkOut.required = isWorking;
      if (isWorking && !checkOut.value) checkOut.value = '16:00';
      if (!isWorking) checkOut.value = '';
    }
    if (titleLabel) titleLabel.textContent = isWorking ? 'Ringkasan Kegiatan Utama' : (att === 'IZIN' ? 'Alasan Izin' : 'Keterangan Sakit');
    if (descLabel) descLabel.textContent = isWorking ? 'Uraian Kegiatan Harian' : 'Penjelasan Singkat';
    if (outLabel) outLabel.textContent = isWorking ? 'Luaran / Hasil Kerja' : 'Tindak Lanjut / Keterangan Pendukung';
    if (outInput) {
      outInput.required = true;
      outInput.placeholder = isWorking
        ? 'Contoh: 35 dokumen terverifikasi / 1 modul laporan selesai'
        : 'Contoh: Sudah koordinasi pembimbing & tugas dilanjutkan besok';
    }
  }

  function validateLogbookFormSubmit() {
    const att = document.getElementById('logAttendanceInput')?.value || 'HADIR';
    const isWorking = att === 'HADIR' || att === 'DINAS_LUAR';
    if (isWorking) {
      const checkIn = document.getElementById('logCheckInInput');
      const checkOut = document.getElementById('logCheckOutInput');
      if (checkIn && checkOut && checkIn.value && checkOut.value && checkOut.value <= checkIn.value) {
        checkOut.focus();
        checkOut.setCustomValidity('Jam pulang harus lebih akhir daripada jam masuk.');
        checkOut.reportValidity();
        checkOut.setCustomValidity('');
        return false;
      }
    }
    return true;
  }

  function openLogbookFormModal(data) {
    const form = document.getElementById('logbookForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const isRevision = Boolean(isEdit && data.is_revision);
    const methodEl = document.getElementById('logbookFormMethod');
    const dateEl = document.getElementById('logDateInput');

    form.action = isEdit ? data.update_url : @json(route('dashboard.logbooks.store'));
    methodEl.disabled = !isEdit;

    document.getElementById('logbookModalTitle').textContent = isRevision
      ? 'Revisi Absen & Logbook'
      : (isEdit ? 'Edit Absen & Logbook' : 'Catat Absen & Logbook Harian');
    document.getElementById('logbookModalSub').textContent = isRevision
      ? 'Perbaiki catatan tanggal ' + (data.log_date_label || '') + ' sesuai masukan pembimbing lalu kirim ulang.'
      : (isEdit
          ? 'Perbarui catatan tanggal ' + (data.log_date_label || '') + '. Perubahan akan diajukan ulang ke pembimbing.'
          : 'Semua kolom isian wajib dilengkapi. Foto dokumentasi bersifat opsional.');
    document.getElementById('logbookSubmitBtn').textContent = isRevision
      ? 'Kirim Ulang Revisi'
      : (isEdit ? 'Simpan Perubahan' : 'Simpan Absen & Logbook');

    const revBanner = document.getElementById('logFormRevisionBanner');
    const revNote = document.getElementById('logFormRevisionNote');
    if (revBanner && revNote) {
      if (isRevision && data.mentor_note) {
        revNote.textContent = data.mentor_note;
        revBanner.style.display = 'grid';
      } else {
        revBanner.style.display = 'none';
        revNote.textContent = '';
      }
    }

    if (dateEl) {
      dateEl.value = isEdit ? (data.log_date || '') : @json(now()->toDateString());
      dateEl.readOnly = isEdit;
    }
    document.getElementById('logAttendanceInput').value = isEdit ? (data.attendance_status || 'HADIR') : 'HADIR';
    document.getElementById('logCheckInInput').value = isEdit ? (data.check_in_time || '') : @json($workdayDefaults['start'] ?? '08:00');
    document.getElementById('logCheckOutInput').value = isEdit ? (data.check_out_time || '') : @json($workdayDefaults['end'] ?? '16:00');
    document.getElementById('logTitleInput').value = isEdit ? (data.activity_title || '') : '';
    document.getElementById('logDescInput').value = isEdit ? (data.activity_description || '') : '';
    document.getElementById('logOutputInput').value = isEdit ? (data.output_result || '') : '';

    clearLogbookNewPhoto();
    const existingWrap = document.getElementById('logPhotoExistingWrap');
    const existingImg = document.getElementById('logPhotoExistingImg');
    const removeCb = document.getElementById('logRemovePhoto');
    if (existingWrap && existingImg && removeCb) {
      removeCb.checked = false;
      if (isEdit && data.photo_url) {
        existingImg.src = data.photo_url;
        existingWrap.style.display = 'flex';
      } else {
        existingImg.src = '';
        existingWrap.style.display = 'none';
      }
    }

    syncLogbookAttendanceFields();
    updateLogbookDescCounter();
    openModal('modalLogbookForm');
  }

  function openLogbookDetailModal(data) {
    if (!data) return;
    const attChip = document.getElementById('logDetAttendance');
    if (attChip) {
      attChip.className = 'ui-chip ' + (data.attendance_tone || '');
      attChip.innerHTML = '<span class="ui-dot"></span>' + (data.attendance_label || '-');
    }
    const appChip = document.getElementById('logDetApproval');
    if (appChip) {
      appChip.className = 'ui-chip ' + (data.approval_tone || '');
      appChip.innerHTML = '<span class="ui-dot"></span>' + (data.approval_label || '-');
    }

    document.getElementById('logDetTitle').textContent = data.activity_title || 'Detail Logbook';
    document.getElementById('logDetMeta').textContent = (data.log_date_label || '-')
      + (data.work_duration ? ' · Durasi ' + data.work_duration : '');

    document.getElementById('logDetDate').textContent = data.log_date_label || '-';
    const timeStr = data.check_in_time
      ? (data.check_in_time + (data.check_out_time ? ' – ' + data.check_out_time : '') + (data.work_duration ? ' (' + data.work_duration + ')' : ''))
      : 'Tidak ada jam kerja (' + (data.attendance_label || '-') + ')';
    document.getElementById('logDetTime').textContent = timeStr;
    document.getElementById('logDetUpdated').textContent = data.updated_at_label || data.created_at_label || '-';

    const internWrap = document.getElementById('logDetInternWrap');
    const internEl = document.getElementById('logDetIntern');
    if (internWrap && internEl) {
      if (!@json($user->isIntern()) && data.intern_name) {
        internWrap.style.display = '';
        internEl.textContent = data.intern_name + (data.division ? ' (Fungsi ' + data.division + ')' : '');
      } else {
        internWrap.style.display = 'none';
      }
    }

    document.getElementById('logDetDesc').textContent = data.activity_description || '-';
    const outWrap = document.getElementById('logDetOutputWrap');
    const outEl = document.getElementById('logDetOutput');
    if (outWrap && outEl) {
      if (data.output_result) {
        outWrap.style.display = '';
        outEl.textContent = data.output_result;
      } else {
        outWrap.style.display = 'none';
      }
    }

    const photoWrap = document.getElementById('logDetPhotoWrap');
    const photoImg = document.getElementById('logDetPhotoImg');
    if (photoWrap && photoImg) {
      if (data.photo_url) {
        photoImg.src = data.photo_url;
        photoWrap.style.display = '';
      } else {
        photoImg.src = '';
        photoWrap.style.display = 'none';
      }
    }

    const revBox = document.getElementById('logDetReviewBox');
    const revHead = document.getElementById('logDetReviewHead');
    const revNote = document.getElementById('logDetReviewNote');
    if (revBox && revHead && revNote) {
      if (data.mentor_note) {
        revBox.style.display = '';
        revBox.className = data.is_revision ? 'db-log-rev-box' : '';
        if (!data.is_revision) {
          revBox.style.cssText = 'padding:12px 14px;border-radius:10px;border:1px solid var(--u-line);background:var(--u-fill);font-size:13px;line-height:1.55;';
        } else {
          revBox.style.cssText = '';
        }
        const prefix = data.is_revision
          ? 'Catatan Revisi Pembimbing'
          : (data.approval_status === 'PENDING' ? 'Catatan Pembimbing Sebelumnya' : 'Catatan Pembimbing');
        revHead.textContent = prefix + (data.reviewer_name ? ' (' + data.reviewer_name + ')' : '');
        revHead.className = data.is_revision ? 'db-log-rev-box__title' : '';
        revNote.textContent = data.mentor_note;
      } else {
        revBox.style.display = 'none';
      }
    }

    const footEl = document.getElementById('logDetReviewerFoot');
    if (footEl) {
      if (data.reviewed_at_label) {
        footEl.textContent = 'Ditinjau ' + (data.reviewer_name ? 'oleh ' + data.reviewer_name + ' · ' : '') + data.reviewed_at_label;
      } else {
        footEl.textContent = 'Belum diverifikasi pembimbing';
      }
    }

    const editBtn = document.getElementById('logDetEditBtn');
    if (editBtn) {
      if (data.can_edit && document.getElementById('modalLogbookForm')) {
        editBtn.style.display = '';
        editBtn.className = 'db-btn db-btn--sm ' + (data.is_revision ? 'db-btn--danger' : 'db-btn--primary');
        editBtn.textContent = data.is_revision ? 'Kerjakan Revisi' : 'Edit Logbook';
        editBtn.onclick = function () {
          closeModal('modalLogbookDetail');
          openLogbookFormModal(data);
        };
      } else {
        editBtn.style.display = 'none';
      }
    }

    const reviewBtn = document.getElementById('logDetReviewBtn');
    if (reviewBtn) {
      if (data.can_review && document.getElementById('modalLogbookReview')) {
        reviewBtn.style.display = '';
        reviewBtn.onclick = function () {
          closeModal('modalLogbookDetail');
          openLogbookReviewModal(data);
        };
      } else {
        reviewBtn.style.display = 'none';
      }
    }

    openModal('modalLogbookDetail');
  }

  function selectLogbookExportMonth(monthVal) {
    if (!monthVal) return;
    const input = document.getElementById('logExportMonthInput');
    if (input) input.value = monthVal;
    document.querySelectorAll('#logExportMonthList [data-export-month]').forEach(function (btn) {
      btn.classList.toggle('is-selected', btn.getAttribute('data-export-month') === monthVal);
    });
  }

  function openLogbookExportModal() {
    const activeMonth = document.getElementById('logbookMonthPicker')?.value || @json($logbookMonth ?? now()->format('Y-m'));
    selectLogbookExportMonth(activeMonth);
    const internFilter = document.getElementById('logbookInternFilter');
    const internSelect = document.getElementById('logExportInternSelect');
    if (internSelect && internFilter && internFilter.value) {
      internSelect.value = internFilter.value;
    }
    openModal('modalLogbookExport');
  }

  function triggerLogbookPdfExport(isPreview) {
    const monthVal = document.getElementById('logExportMonthInput')?.value || '';
    if (!/^\d{4}-\d{2}$/.test(monthVal)) {
      if (typeof showToast === 'function') showToast('Pilih bulan logbook terlebih dahulu.', 'warn');
      return;
    }

    const url = new URL(@json(route('dashboard.logbooks.pdf')), window.location.origin);
    url.searchParams.set('month', monthVal);

    const internSelect = document.getElementById('logExportInternSelect');
    if (internSelect) {
      if (!internSelect.value) {
        internSelect.focus();
        if (typeof showToast === 'function') showToast('Pilih peserta terlebih dahulu untuk mengunduh rekap PDF.', 'warn');
        return;
      }
      url.searchParams.set('intern_id', internSelect.value);
    }

    const downloadUrl = url.toString();
    closeModal('modalLogbookExport');

    if (isPreview && typeof openPdfPreview === 'function') {
      url.searchParams.set('inline', '1');
      const selectedBtn = document.querySelector('#logExportMonthList [data-export-month="' + monthVal + '"]');
      const monthLabel = selectedBtn?.getAttribute('data-export-label') || monthVal;
      openPdfPreview(url.toString(), 'Rekap Logbook — ' + monthLabel, downloadUrl);
      return;
    }

    window.location.href = downloadUrl;
  }

  function openLogbookReviewModal(data) {
    const form = document.getElementById('logbookReviewForm');
    if (!form || !data) return;
    form.action = data.review_url;
    document.getElementById('logRevTitle').textContent = 'Verifikasi Logbook — ' + (data.intern_name || '');
    document.getElementById('logRevMeta').textContent = (data.log_date_label || '')
      + ' · ' + (data.attendance_label || '')
      + (data.check_in_time ? ' (' + data.check_in_time + (data.check_out_time ? '–' + data.check_out_time : '') + ')' : '');
    document.getElementById('logRevActivityTitle').textContent = data.activity_title || '-';
    document.getElementById('logRevActivityDesc').textContent = data.activity_description || '-';
    const outEl = document.getElementById('logRevOutput');
    if (outEl) {
      if (data.output_result) {
        outEl.style.display = '';
        outEl.textContent = 'Luaran: ' + data.output_result;
      } else {
        outEl.style.display = 'none';
      }
    }
    const revPhotoWrap = document.getElementById('logRevPhotoWrap');
    const revPhotoImg = document.getElementById('logRevPhotoImg');
    if (revPhotoWrap && revPhotoImg) {
      if (data.photo_url) {
        revPhotoImg.src = data.photo_url;
        revPhotoWrap.style.display = '';
      } else {
        revPhotoImg.src = '';
        revPhotoWrap.style.display = 'none';
      }
    }
    document.getElementById('logRevNoteInput').value = data.mentor_note || '';
    openModal('modalLogbookReview');
  }

  function submitLogbookReview(status) {
    const noteEl = document.getElementById('logRevNoteInput');
    if (status === 'REVISION' && !noteEl.value.trim()) {
      noteEl.focus();
      noteEl.setCustomValidity('Tuliskan catatan revisi agar peserta tahu bagian yang perlu diperbaiki.');
      noteEl.reportValidity();
      noteEl.setCustomValidity('');
      return;
    }
    document.getElementById('logRevStatusInput').value = status;
    document.getElementById('logbookReviewForm').submit();
  }

  function toggleMilestoneForm(forceState) {
    const form = document.getElementById('projMilestoneForm');
    if (!form) return;
    const isHidden = form.style.display === 'none' || !form.style.display;
    const show = typeof forceState === 'boolean' ? forceState : isHidden;
    form.style.display = show ? 'grid' : 'none';
    if (show) {
      const titleInput = document.getElementById('msTitleInput');
      if (titleInput) titleInput.focus();
    }
  }

  function openProjectFormModal(data, defaultInternId) {
    const form = document.getElementById('projectForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const methodEl = document.getElementById('projectFormMethod');

    form.action = isEdit ? data.update_url : @json(route('dashboard.projects.store'));
    methodEl.disabled = !isEdit;

    document.getElementById('projectModalTitle').textContent = isEdit ? 'Edit Proyek Akhir' : 'Tambah Proyek Akhir';
    document.getElementById('projectModalSub').textContent = isEdit ? 'Perbarui informasi, tautan, atau lampiran proyek.' : 'Lengkapi detail proyek, teknologi, tautan, dan lampiran laporan PDF jika ada.';
    document.getElementById('projectSubmitBtn').textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Proyek';

    const internField = document.getElementById('projectInternField');
    const internSelect = document.getElementById('projectInternSelect');
    if (internField && internSelect) {
      internField.style.display = isEdit ? 'none' : '';
      internSelect.required = !isEdit;
      internSelect.value = defaultInternId ? String(defaultInternId) : '';
    }

    document.getElementById('projectTitleInput').value = isEdit ? (data.title || '') : '';
    document.getElementById('projectCategoryInput').value = isEdit ? (data.category || 'APLIKASI_WEB') : 'APLIKASI_WEB';
    document.getElementById('projectDescInput').value = isEdit ? (data.description || '') : '';
    document.getElementById('projectTechInput').value = isEdit ? (data.tech_stack_raw || '') : '';
    document.getElementById('projectRepoInput').value = isEdit ? (data.repo_url || '') : '';
    document.getElementById('projectDemoInput').value = isEdit ? (data.demo_url || '') : '';

    const docInput = document.getElementById('projectDocInput');
    if (docInput) docInput.value = '';
    const existingWrap = document.getElementById('projectExistingDocWrap');
    const removeCb = document.getElementById('projectRemoveDoc');
    if (existingWrap && removeCb) {
      removeCb.checked = false;
      existingWrap.style.display = (isEdit && data.has_document) ? 'flex' : 'none';
    }

    const notice = document.getElementById('projectReapproveNotice');
    if (notice) {
      notice.style.display = (isEdit && @json($user->isIntern())) ? '' : 'none';
    }

    openModal('modalProjectForm');
  }

  function openProjectDetailModal(data) {
    if (!data) return;
    document.getElementById('projDetCategory').textContent = data.category_label || '-';
    const st = document.getElementById('projDetStatus');
    st.className = 'ui-chip ' + (data.status_tone || '');
    st.innerHTML = '<span class="ui-dot"></span>' + (data.status_label || '-');

    document.getElementById('projDetTitle').textContent = data.title || '-';
    document.getElementById('projDetMeta').textContent = (data.intern_name || '-') + ' · ' + (data.institution || '-') + ' · Pembimbing: ' + (data.mentor_name || '-') + ' (Fungsi ' + (data.division || '-') + ')';
    document.getElementById('projDetDesc').textContent = data.description || '-';

    const techWrap = document.getElementById('projDetTechWrap');
    const techEl = document.getElementById('projDetTech');
    techEl.innerHTML = '';
    const tags = Array.isArray(data.tech_stack) ? data.tech_stack.filter(Boolean) : [];
    techWrap.style.display = tags.length ? '' : 'none';
    tags.forEach(function (t) {
      const span = document.createElement('span');
      span.className = 'db-tech-tag';
      span.textContent = t;
      techEl.appendChild(span);
    });

    const linksEl = document.getElementById('projDetLinks');
    linksEl.innerHTML = '';
    let hasLink = false;
    if (data.repo_url) {
      hasLink = true;
      const a = document.createElement('a');
      a.href = data.repo_url;
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
      a.className = 'db-btn db-btn--sm';
      a.textContent = 'Buka Repositori';
      linksEl.appendChild(a);
    }
    if (data.demo_url) {
      hasLink = true;
      const a = document.createElement('a');
      a.href = data.demo_url;
      a.target = '_blank';
      a.rel = 'noopener noreferrer';
      a.className = 'db-btn db-btn--sm';
      a.textContent = 'Buka Demo / Presentasi';
      linksEl.appendChild(a);
    }
    if (data.doc_preview_url) {
      hasLink = true;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'db-btn db-btn--primary db-btn--sm';
      btn.textContent = 'Preview Laporan PDF';
      btn.onclick = function () {
        closeModal('modalProjectDetail');
        openPdfPreview(data.doc_preview_url, 'Laporan — ' + (data.title || ''), data.doc_download_url);
      };
      linksEl.appendChild(btn);

      const dl = document.createElement('a');
      dl.href = data.doc_download_url;
      dl.className = 'db-btn db-btn--sm';
      dl.textContent = 'Unduh PDF';
      linksEl.appendChild(dl);
    }
    if (!hasLink) {
      const empty = document.createElement('span');
      empty.style.fontSize = '12.5px';
      empty.style.color = 'var(--u-muted)';
      empty.textContent = 'Belum ada tautan atau berkas PDF terlampir.';
      linksEl.appendChild(empty);
    }

    const noteBox = document.getElementById('projDetNoteBox');
    if (data.reviewer_note) {
      noteBox.style.display = '';
      document.getElementById('projDetNoteHead').textContent = 'Catatan Pembimbing' + (data.reviewer_name ? ' (' + data.reviewer_name + ')' : '') + (data.reviewed_at_label ? ' · ' + data.reviewed_at_label : '');
      document.getElementById('projDetNoteText').textContent = data.reviewer_note;
    } else {
      noteBox.style.display = 'none';
    }

    // Milestone & Progress rendering
    const csrfToken = @json(csrf_token());
    const mp = data.milestone_progress || { total: 0, done: 0, percent: 0, overdue: 0 };
    const msSummaryEl = document.getElementById('projMilestoneSummary');
    if (msSummaryEl) {
      msSummaryEl.textContent = mp.total > 0
        ? (mp.done + ' dari ' + mp.total + ' milestone selesai (' + mp.percent + '%)' + (mp.overdue > 0 ? ' · ' + mp.overdue + ' melewati target' : ''))
        : 'Belum ada milestone ditambahkan.';
    }
    const msBar = document.getElementById('projMilestoneBar');
    if (msBar) msBar.style.width = (mp.percent || 0) + '%';

    const msForm = document.getElementById('projMilestoneForm');
    const msToggle = document.getElementById('projAddMilestoneToggle');
    if (msForm && msToggle) {
      msForm.style.display = 'none';
      msForm.reset();
      if (data.can_manage_milestones && data.milestone_store_url) {
        msForm.action = data.milestone_store_url;
        msToggle.style.display = '';
      } else {
        msToggle.style.display = 'none';
      }
    }

    const msListEl = document.getElementById('projMilestoneList');
    if (msListEl) {
      msListEl.innerHTML = '';
      const milestones = Array.isArray(data.milestones) ? data.milestones : [];
      if (!milestones.length) {
        const empty = document.createElement('div');
        empty.style.cssText = 'padding:12px;border-radius:8px;background:var(--u-fill);font-size:12.5px;color:var(--u-muted);text-align:center;';
        empty.textContent = 'Belum ada tahap milestone. Tambahkan milestone agar progres proyek tercatat terstruktur.';
        msListEl.appendChild(empty);
      } else {
        milestones.forEach(function (ms) {
          const row = document.createElement('div');
          row.style.cssText = 'display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:10px 12px;border-radius:8px;border:1px solid var(--u-line-soft);background:var(--u-fill);';

          const left = document.createElement('div');
          left.style.cssText = 'min-width:0;flex:1;display:grid;gap:3px;';

          const topLine = document.createElement('div');
          topLine.style.cssText = 'display:flex;flex-wrap:wrap;align-items:center;gap:6px;';
          const titleEl = document.createElement('strong');
          titleEl.style.cssText = 'font-size:13px;color:var(--p-heading);';
          titleEl.textContent = ms.title;
          const chip = document.createElement('span');
          chip.className = 'ui-chip ' + (ms.status_tone || '');
          chip.style.fontSize = '11px';
          chip.textContent = ms.status_label + ' (' + ms.progress_percent + '%)';
          topLine.appendChild(titleEl);
          topLine.appendChild(chip);

          if (ms.is_overdue) {
            const ov = document.createElement('span');
            ov.className = 'ui-chip ui-chip--danger';
            ov.style.fontSize = '10.5px';
            ov.textContent = 'Lewat Target';
            topLine.appendChild(ov);
          }
          left.appendChild(topLine);

          if (ms.description) {
            const desc = document.createElement('div');
            desc.style.cssText = 'font-size:12px;color:var(--p-body);';
            desc.textContent = ms.description;
            left.appendChild(desc);
          }

          const meta = document.createElement('div');
          meta.style.cssText = 'font-size:11.5px;color:var(--u-muted);';
          const metaParts = [];
          if (ms.target_date_label) metaParts.push('Target: ' + ms.target_date_label);
          if (ms.completed_at_label) metaParts.push('Selesai: ' + ms.completed_at_label);
          meta.textContent = metaParts.join(' · ') || 'Tanpa batas target';
          left.appendChild(meta);

          row.appendChild(left);

          if (data.can_manage_milestones) {
            const actions = document.createElement('div');
            actions.style.cssText = 'display:inline-flex;align-items:center;gap:6px;flex-shrink:0;';

            const nextStatus = ms.status === 'DONE' ? 'IN_PROGRESS' : (ms.status === 'IN_PROGRESS' ? 'DONE' : 'IN_PROGRESS');
            const nextLabel = ms.status === 'DONE' ? 'Buka Ulang' : (ms.status === 'IN_PROGRESS' ? 'Tandai Selesai' : 'Mulai');

            const updForm = document.createElement('form');
            updForm.method = 'POST';
            updForm.action = ms.update_url;
            updForm.style.display = 'inline';
            updForm.innerHTML = '<input type="hidden" name="_token" value="' + csrfToken + '">'
              + '<input type="hidden" name="_method" value="PATCH">'
              + '<input type="hidden" name="status" value="' + nextStatus + '">';
            const updBtn = document.createElement('button');
            updBtn.type = 'submit';
            updBtn.className = 'db-btn db-btn--sm ' + (nextStatus === 'DONE' ? 'db-btn--primary' : '');
            updBtn.textContent = nextLabel;
            updForm.appendChild(updBtn);
            actions.appendChild(updForm);

            const delForm = document.createElement('form');
            delForm.method = 'POST';
            delForm.action = ms.delete_url;
            delForm.style.display = 'inline';
            delForm.innerHTML = '<input type="hidden" name="_token" value="' + csrfToken + '">'
              + '<input type="hidden" name="_method" value="DELETE">';
            const delBtn = document.createElement('button');
            delBtn.type = 'submit';
            delBtn.className = 'db-btn db-btn--ghost db-btn--sm';
            delBtn.style.color = 'var(--db-danger)';
            delBtn.textContent = 'Hapus';
            delForm.appendChild(delBtn);
            actions.appendChild(delForm);

            row.appendChild(actions);
          }

          msListEl.appendChild(row);
        });
      }
    }

    // History timeline rendering
    const histListEl = document.getElementById('projHistoryList');
    if (histListEl) {
      histListEl.innerHTML = '';
      const histories = Array.isArray(data.histories) ? data.histories : [];
      if (!histories.length) {
        const empty = document.createElement('div');
        empty.style.cssText = 'font-size:12px;color:var(--u-muted);padding:8px 0;';
        empty.textContent = 'Belum ada catatan riwayat pada proyek ini.';
        histListEl.appendChild(empty);
      } else {
        histories.forEach(function (h) {
          const item = document.createElement('div');
          item.style.cssText = 'padding:8px 10px;border-radius:7px;border:1px solid var(--u-line-soft);background:var(--p-surface);display:grid;gap:2px;font-size:12px;';

          const header = document.createElement('div');
          header.style.cssText = 'display:flex;flex-wrap:wrap;justify-content:space-between;gap:6px;';
          const title = document.createElement('strong');
          title.style.color = 'var(--p-heading)';
          title.textContent = h.title;
          const time = document.createElement('span');
          time.style.cssText = 'color:var(--u-muted);font-variant-numeric:tabular-nums;';
          time.textContent = h.created_at_label;
          header.appendChild(title);
          header.appendChild(time);
          item.appendChild(header);

          const sub = document.createElement('div');
          sub.style.color = 'var(--u-muted)';
          sub.textContent = h.event_label + ' · Oleh ' + (h.actor_name || 'Sistem');
          item.appendChild(sub);

          if (h.note) {
            const note = document.createElement('div');
            note.style.cssText = 'margin-top:3px;color:var(--p-body);white-space:pre-line;';
            note.textContent = h.note;
            item.appendChild(note);
          }

          histListEl.appendChild(item);
        });
      }
    }

    const reviewForm = document.getElementById('projReviewForm');
    if (data.can_review) {
      reviewForm.style.display = 'grid';
      reviewForm.action = data.review_url;
      document.getElementById('projReviewNote').value = data.reviewer_note || '';
    } else {
      reviewForm.style.display = 'none';
    }

    document.getElementById('projDetUpdated').textContent = 'Diperbarui ' + (data.updated_at_label || '-');

    const editBtn = document.getElementById('projDetEditBtn');
    if (data.can_manage) {
      editBtn.style.display = '';
      editBtn.onclick = function () {
        closeModal('modalProjectDetail');
        openProjectFormModal(data);
      };
    } else {
      editBtn.style.display = 'none';
    }

    openModal('modalProjectDetail');
  }

  function submitProjectReview(status) {
    const noteEl = document.getElementById('projReviewNote');
    if (status === 'REVISION' && !noteEl.value.trim()) {
      noteEl.focus();
      noteEl.setCustomValidity('Tuliskan catatan revisi agar peserta tahu bagian yang perlu diperbaiki.');
      noteEl.reportValidity();
      noteEl.setCustomValidity('');
      return;
    }
    document.getElementById('projReviewStatusInput').value = status;
    document.getElementById('projReviewForm').submit();
  }
</script>
