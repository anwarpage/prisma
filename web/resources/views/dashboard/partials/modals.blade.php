@if (($user->isOperationalManager() || $user->canMentor()) && $activeTab === 'reviews')
<!-- MODAL: TAMBAH ASPEK RUBRIK / KURIKULUM (Reusable db.modal) -->
<x-db.modal
  id="modalAddAspect"
  title="Tambah Aspek Penilaian"
  title-id="addAspectModalTitle"
  subtitle="Aspek baru otomatis ditambahkan di urutan terakhir formulir evaluasi."
  subtitle-id="addAspectModalSub"
  size="md"
  :dismissable="true"
  :form="true"
  :form-action="route('dashboard.evaluation-aspects.store')"
  form-method="POST"
>
  <input type="hidden" name="scope" id="addAspectScopeInput" value="GLOBAL">
  <div class="db-field">
    <label class="db-label" for="addAspectNameInput">Nama Aspek Penilaian</label>
    <input
      id="addAspectNameInput"
      type="text"
      name="name"
      required
      minlength="3"
      maxlength="160"
      placeholder="Contoh: Etika kerja &amp; kepatuhan SOP"
      class="db-input"
      autocomplete="off"
    >
  </div>
  <div class="db-rubric-modal-tip">
    <x-ui.icon name="info" size="14" />
    <span>Gunakan frasa kualitas atau kompetensi (bukan kalimat tanya) agar selaras dengan predikat <strong>Sangat Kurang – Sangat Baik</strong>.</span>
  </div>

  <x-slot:footer>
    <span class="db-modal__foot-meta">Urutan dapat digeser langsung setelah tersimpan</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalAddAspect')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary">Simpan Aspek</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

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
@php
  $lbWin = $logbookWindow ?? \App\Models\AppSetting::logbookSubmissionWindow();
  $wdStart = $workdayDefaults['start'] ?? \App\Models\AppSetting::DEFAULT_WORKDAY_START;
  $wdEnd = $workdayDefaults['end'] ?? \App\Models\AppSetting::DEFAULT_WORKDAY_END;
@endphp
<!-- MODAL: CATAT / EDIT / REVISI LOGBOOK HARIAN (Reusable db.modal, static backdrop) -->
<x-db.modal
  id="modalLogbookForm"
  title="Isi Logbook Harian"
  title-id="logbookModalTitle"
  subtitle="Catat kehadiran dan kegiatan kerja Anda. Foto dokumentasi bersifat opsional."
  subtitle-id="logbookModalSub"
  size="md"
  :dismissable="false"
  :form="true"
  form-id="logbookForm"
  :form-action="route('dashboard.logbooks.store')"
  form-method="POST"
  form-enctype="multipart/form-data"
  form-onsubmit="return validateLogbookFormSubmit()"
>
  <input type="hidden" name="_method" id="logbookFormMethod" value="PATCH" disabled>
  <input type="hidden" name="prevent_overwrite" id="logbookPreventOverwrite" value="1">

  <!-- Kotak Peringatan Tanggal Sudah Terisi (mencegah silent overwrite) -->
  <div id="logFormDuplicateBanner" class="db-banner db-banner--warn" style="display:none;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin:0;">
    <span id="logFormDuplicateText" style="font-size:12.5px;"></span>
    <button type="button" id="logFormDuplicateEditBtn" class="db-btn db-btn--sm" style="display:none;">Edit Tanggal Ini</button>
  </div>

  <!-- Kotak Catatan Revisi dari Pembimbing (muncul otomatis saat mode Revisi) -->
  <div id="logFormRevisionBanner" class="db-log-rev-box" style="display:none;">
    <div class="db-log-rev-box__title">Catatan Revisi dari Pembimbing</div>
    <div id="logFormRevisionNote" style="white-space:pre-line;"></div>
  </div>

  <!-- Kotak Informasi Pengisian Susulan (Opsi 3A: Grace Period & Manual Review) -->
  <div id="logFormLateBanner" class="db-banner db-banner--info" style="display:none;margin:0;font-size:12.5px;line-height:1.5;">
    <span id="logFormLateBannerText"></span>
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
        onchange="checkLogbookDateDuplicate(); syncLogbookLateFields();"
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

  <div id="logTimeRow" style="display:grid;gap:6px;">
    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="logCheckInInput">Jam Masuk (WITA) <span class="db-req-star" aria-hidden="true">*</span></label>
        <input id="logCheckInInput" type="time" name="check_in_time" required value="{{ $wdStart }}" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="logCheckOutInput">Jam Pulang (WITA) <span class="db-req-star" aria-hidden="true">*</span></label>
        <input id="logCheckOutInput" type="time" name="check_out_time" required value="{{ $wdEnd }}" class="db-input">
      </div>
    </div>
    <div style="font-size:11.5px;color:var(--u-muted);">
      Terisi otomatis mengikuti jam kerja standar kantor ({{ $wdStart }}–{{ $wdEnd }} WITA) dan bisa diubah manual bila jadwal Anda berbeda.
    </div>
  </div>

  <!-- Alasan Pengisian Susulan (muncul saat log_date < today; wajib bila melewati grace period) -->
  <div class="db-field" id="logLateReasonWrap" style="display:none;">
    <label class="db-label" for="logLateReasonInput">
      <span id="logLateReasonLabel">Alasan Pengisian Susulan (Opsional)</span>
      <span id="logLateReasonStar" class="db-req-star" style="display:none;" aria-hidden="true">*</span>
    </label>
    <textarea
      id="logLateReasonInput"
      name="late_reason"
      rows="2"
      maxlength="500"
      placeholder="Jelaskan secara singkat kendala atau alasan mengapa catatan tanggal ini diisi susulan..."
      class="db-textarea"
    ></textarea>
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
    <label class="db-label" for="logPhotoInput" id="logPhotoLabel">Foto Dokumentasi Kegiatan (Opsional · JPG/PNG/WebP, maks. 3MB)</label>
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

  <x-slot:footer>
    <span class="db-modal__foot-meta">
      Jendela pengisian {{ $lbWin['is_all_day'] ? 'terbuka sepanjang hari' : $lbWin['open'] . '–' . $lbWin['close'] . ' WITA' }} · Toleransi H+{{ $lbWin['grace_days'] }}
    </span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalLogbookForm')">Batal</button>
      <button type="submit" class="db-btn db-btn--primary" id="logbookSubmitBtn">Simpan Logbook</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if (in_array($activeTab, ['logbooks', 'intern-detail'], true))
<!-- CENTERED STRUCTURED MODAL: DETAIL & VERIFIKASI LOGBOOK HARIAN (Reusable db.modal) -->
<x-db.modal
  id="modalLogbookDetail"
  title="Detail Logbook Harian"
  title-id="logDetTitle"
  subtitle=""
  subtitle-id="logDetMeta"
  size="lg"
  :dismissable="true"
>
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
      <span id="logDetAttendance" class="ui-chip">Hadir</span>
      <span id="logDetApproval" class="ui-chip">Menunggu Verifikasi</span>
      <span id="logDetLateChip" class="ui-chip ui-chip--warn" style="display:none;">Susulan</span>
    </div>

    <div id="logDetNavWrap" style="display:none;align-items:center;gap:4px;">
      <span id="logDetNavCounter" style="font-size:12px;color:var(--u-muted);font-variant-numeric:tabular-nums;margin-right:4px;"></span>
      <button type="button" id="logDetPrevBtn" class="db-icon-btn" onclick="stepLogbookModal(-1)" aria-label="Entri sebelumnya" title="Entri sebelumnya">
        <x-ui.icon name="chevron-left" size="15" />
      </button>
      <button type="button" id="logDetNextBtn" class="db-icon-btn" onclick="stepLogbookModal(1)" aria-label="Entri berikutnya" title="Entri berikutnya">
        <x-ui.icon name="chevron-right" size="15" />
      </button>
    </div>
  </div>

  <!-- Box Catatan Revisi / Verifikasi Pembimbing -->
  <div id="logDetReviewBox" style="display:none;padding:12px 14px;border-radius:10px;border:1px solid var(--u-line);background:var(--u-fill);font-size:13px;line-height:1.55;">
    <div id="logDetReviewHead" style="font-weight:700;margin-bottom:4px;">Catatan Pembimbing</div>
    <div id="logDetReviewNote" style="white-space:pre-line;"></div>
  </div>

  <!-- Box Informasi Pengisian Susulan (Opsi 3A) -->
  <div id="logDetLateBox" style="display:none;padding:12px 14px;border-radius:10px;border:1px solid color-mix(in oklab, #d97706 38%, var(--u-line));background:color-mix(in oklab, #d97706 8%, var(--p-surface));font-size:12.5px;line-height:1.55;">
    <div id="logDetLateHead" style="font-weight:700;color:#b45309;margin-bottom:3px;">Pengisian Susulan</div>
    <div id="logDetLateReason" style="white-space:pre-line;color:var(--u-ink);"></div>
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
      <dt>Dicatat / Diperbarui</dt>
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
    <div class="db-label" style="margin-bottom:6px;">Lampiran Foto Dokumentasi</div>
    <img id="logDetPhotoImg" src="" alt="Foto dokumentasi logbook" class="db-log-photo-thumb" onclick="openPhotoLightbox(this.src, document.getElementById('logDetTitle')?.textContent || 'Foto Dokumentasi')">
    <div style="font-size:11.5px;color:var(--u-muted);margin-top:4px;">Klik foto untuk memperbesar</div>
  </div>

  <!-- Inline Form Verifikasi Pembimbing (1-Step Review di dalam modal) -->
  @if ($user->canMentor())
    <form id="logDetInlineReviewForm" action="#" method="POST" style="display:none;padding-top:14px;border-top:1px solid var(--u-line-soft);gap:12px;">
      @csrf
      @method('PATCH')
      <input type="hidden" name="approval_status" id="logDetRevStatusInput" value="APPROVED">
      <input type="hidden" name="view" id="logDetRevViewInput" value="">
      <input type="hidden" name="filter_intern" id="logDetRevInternInput" value="">
      <input type="hidden" name="redirect_to" id="logDetRevRedirectInput" value="">

      <div class="db-field" style="margin:0;">
        <label class="db-label" for="logDetRevNoteInput">Verifikasi Pembimbing <span style="font-weight:400;color:var(--u-muted);">(catatan wajib jika meminta revisi)</span></label>
        <textarea id="logDetRevNoteInput" name="mentor_note" rows="3" maxlength="500" placeholder="Tuliskan catatan verifikasi atau poin perbaikan untuk peserta..." class="db-textarea"></textarea>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px;">
        <button type="button" class="db-btn db-btn--danger db-btn--sm" onclick="submitModalLogbookReview('REVISION')">Minta Revisi</button>
        <button type="button" class="db-btn db-btn--primary db-btn--sm" onclick="submitModalLogbookReview('APPROVED')">Setujui Logbook</button>
      </div>
    </form>
  @endif

  <x-slot:footer>
    <span id="logDetReviewerFoot" class="db-modal__foot-meta"></span>
    <div class="db-modal__foot-actions">
      <button type="button" id="logDetEditBtn" class="db-btn db-btn--sm" style="display:none;">Edit Logbook</button>
      <button type="button" class="db-btn db-btn--sm" onclick="closeModal('modalLogbookDetail')">Tutup</button>
    </div>
  </x-slot:footer>
</x-db.modal>
@endif

@if ($activeTab === 'logbooks')
<!-- MODAL: UNDUH / PREVIEW REKAP PDF LOGBOOK (PILIH BULAN) -->
<x-db.modal
  id="modalLogbookExport"
  title="Unduh Rekap PDF Logbook"
  title-id="logExportTitle"
  subtitle="Pilih bulan laporan yang ingin diunduh atau dipratinjau dalam format resmi A4 BPS."
  size="md"
  :dismissable="true"
>
  @unless ($user->isIntern())
    <div class="db-field">
      <label class="db-label" for="logExportInternSelect">Peserta Magang <span class="db-req-star" aria-hidden="true">*</span></label>
      <select id="logExportInternSelect" class="db-select" onchange="syncLogbookExportMonths()">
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

  <x-slot:footer>
    <span class="db-modal__foot-meta">Format resmi A4 BPS siap tanda tangan</span>
    <div class="db-modal__foot-actions">
      <button type="button" class="db-btn" onclick="closeModal('modalLogbookExport')">Batal</button>
      <button type="button" class="db-btn" onclick="triggerLogbookPdfExport(true)">Preview PDF</button>
      <button type="button" class="db-btn db-btn--primary" onclick="triggerLogbookPdfExport(false)">
        <x-ui.icon name="download" size="15" />
        <span>Unduh PDF</span>
      </button>
    </div>
  </x-slot:footer>
</x-db.modal>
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

  const __prismaWorkdayDefaults = @json([
    'start' => $workdayDefaults['start'] ?? \App\Models\AppSetting::DEFAULT_WORKDAY_START,
    'end' => $workdayDefaults['end'] ?? \App\Models\AppSetting::DEFAULT_WORKDAY_END,
  ]);
  const __prismaLogbookPolicy = @json([
    'today' => now()->toDateString(),
    'grace_days' => (int) (($logbookWindow ?? \App\Models\AppSetting::logbookSubmissionWindow())['grace_days'] ?? 3),
  ]);
  let __editingLogbookRecord = null;

  function syncLogbookAttendanceFields() {
    const att = document.getElementById('logAttendanceInput')?.value || 'HADIR';
    const isWorking = att === 'HADIR' || att === 'DINAS_LUAR';
    const timeRow = document.getElementById('logTimeRow');
    const checkIn = document.getElementById('logCheckInInput');
    const checkOut = document.getElementById('logCheckOutInput');
    const titleLabel = document.getElementById('logTitleLabel');
    const descLabel = document.getElementById('logDescLabel');
    const outWrap = document.getElementById('logOutputWrap');
    const outInput = document.getElementById('logOutputInput');
    const photoLabel = document.getElementById('logPhotoLabel');

    if (timeRow) timeRow.style.display = isWorking ? 'grid' : 'none';
    if (checkIn) {
      checkIn.required = isWorking;
      if (isWorking && !checkIn.value) checkIn.value = __prismaWorkdayDefaults.start || '08:00';
      if (!isWorking) checkIn.value = '';
    }
    if (checkOut) {
      checkOut.required = isWorking;
      if (isWorking && !checkOut.value) checkOut.value = __prismaWorkdayDefaults.end || '16:00';
      if (!isWorking) checkOut.value = '';
    }
    if (titleLabel) titleLabel.textContent = isWorking ? 'Ringkasan Kegiatan Utama' : (att === 'IZIN' ? 'Alasan Izin' : 'Keterangan Sakit');
    if (descLabel) descLabel.textContent = isWorking ? 'Uraian Kegiatan Harian' : 'Penjelasan Singkat';
    if (outWrap) outWrap.style.display = isWorking ? '' : 'none';
    if (outInput) {
      outInput.required = isWorking;
      if (!isWorking) outInput.value = '';
    }
    if (photoLabel) {
      photoLabel.textContent = isWorking
        ? 'Foto Dokumentasi Kegiatan (Opsional · JPG/PNG/WebP, maks. 3MB)'
        : 'Lampiran Surat Dokter / Bukti Izin (Opsional · JPG/PNG/WebP, maks. 3MB)';
    }
  }

  function syncLogbookLateFields() {
    const dateEl = document.getElementById('logDateInput');
    const banner = document.getElementById('logFormLateBanner');
    const bannerText = document.getElementById('logFormLateBannerText');
    const wrap = document.getElementById('logLateReasonWrap');
    const label = document.getElementById('logLateReasonLabel');
    const star = document.getElementById('logLateReasonStar');
    const input = document.getElementById('logLateReasonInput');
    if (!dateEl || !wrap || !input) return;

    let isLate = false;
    let daysLate = 0;
    let requiresManual = false;

    if (__editingLogbookRecord && __editingLogbookRecord.id) {
      isLate = Boolean(__editingLogbookRecord.is_late_submission);
      daysLate = Number(__editingLogbookRecord.late_days || 0);
      requiresManual = Boolean(__editingLogbookRecord.requires_manual_review);
    } else if (dateEl.value && __prismaLogbookPolicy.today) {
      const dSelected = Date.parse(dateEl.value + 'T00:00:00Z');
      const dToday = Date.parse(__prismaLogbookPolicy.today + 'T00:00:00Z');
      if (!Number.isNaN(dSelected) && !Number.isNaN(dToday)) {
        daysLate = Math.max(0, Math.round((dToday - dSelected) / 86400000));
        isLate = daysLate > 0;
        requiresManual = daysLate > __prismaLogbookPolicy.grace_days;
      }
    }

    if (!isLate) {
      if (banner) banner.style.display = 'none';
      wrap.style.display = 'none';
      input.required = false;
      input.minLength = 0;
      return;
    }

    wrap.style.display = '';
    if (banner && bannerText) {
      banner.style.display = '';
      banner.className = 'db-banner ' + (requiresManual ? 'db-banner--warn' : 'db-banner--info');
      bannerText.innerHTML = requiresManual
        ? '<strong>Pengajuan Susulan Lewat Batas (+' + daysLate + ' hari):</strong> Melewati toleransi H+' + __prismaLogbookPolicy.grace_days + ' hari. Alasan pengisian susulan wajib diisi dan entri ini akan ditinjau manual satu per satu oleh pembimbing.'
        : '<strong>Catatan Susulan (+' + daysLate + ' hari):</strong> Masih dalam batas toleransi H+' + __prismaLogbookPolicy.grace_days + ' hari. Entri akan ditandai sebagai susulan agar transparan bagi pembimbing.';
    }
    if (label) {
      label.textContent = requiresManual
        ? 'Alasan Pengisian Susulan (Wajib · min. 10 karakter)'
        : 'Alasan Pengisian Susulan (Opsional)';
    }
    if (star) star.style.display = requiresManual ? '' : 'none';
    input.required = requiresManual;
    input.minLength = requiresManual ? 10 : 0;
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
    const lateInput = document.getElementById('logLateReasonInput');
    if (lateInput && lateInput.required && lateInput.value.trim().length < 10) {
      lateInput.focus();
      lateInput.setCustomValidity('Alasan pengisian susulan wajib diisi minimal 10 karakter.');
      lateInput.reportValidity();
      lateInput.setCustomValidity('');
      return false;
    }
    return true;
  }

  function checkLogbookDateDuplicate() {
    const banner = document.getElementById('logFormDuplicateBanner');
    const textEl = document.getElementById('logFormDuplicateText');
    const editBtn = document.getElementById('logFormDuplicateEditBtn');
    const submitBtn = document.getElementById('logbookSubmitBtn');
    const methodEl = document.getElementById('logbookFormMethod');
    const dateEl = document.getElementById('logDateInput');
    if (!banner || !dateEl || !methodEl) return;

    // Hanya berlaku pada mode buat baru (methodEl.disabled === true)
    if (!methodEl.disabled) {
      banner.style.display = 'none';
      if (submitBtn) submitBtn.disabled = false;
      return;
    }

    const datesMap = window.__prismaInternDatesMap || {};
    const existing = datesMap[dateEl.value] || null;
    if (!existing) {
      banner.style.display = 'none';
      if (submitBtn) submitBtn.disabled = false;
      return;
    }

    banner.style.display = 'flex';
    if (existing.approval_status === 'APPROVED') {
      textEl.textContent = 'Tanggal ' + (existing.log_date_label || dateEl.value) + ' sudah disetujui pembimbing dan terkunci.';
      if (editBtn) editBtn.style.display = 'none';
      if (submitBtn) submitBtn.disabled = true;
    } else {
      textEl.textContent = 'Tanggal ' + (existing.log_date_label || dateEl.value) + ' sudah tercatat. Gunakan mode Edit agar tidak menimpa data lama secara tidak sengaja.';
      if (editBtn) {
        editBtn.style.display = '';
        editBtn.onclick = function () { openLogbookFormModal(existing); };
      }
      if (submitBtn) submitBtn.disabled = true;
    }
  }

  function openLogbookFormModal(data) {
    const form = document.getElementById('logbookForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const isRevision = Boolean(isEdit && data.is_revision);
    __editingLogbookRecord = isEdit ? data : null;
    const methodEl = document.getElementById('logbookFormMethod');
    const preventEl = document.getElementById('logbookPreventOverwrite');
    const dateEl = document.getElementById('logDateInput');

    form.action = isEdit ? data.update_url : @json(route('dashboard.logbooks.store'));
    methodEl.disabled = !isEdit;
    if (preventEl) preventEl.disabled = isEdit;

    document.getElementById('logbookModalTitle').textContent = isRevision
      ? 'Revisi Logbook Harian'
      : (isEdit ? 'Edit Logbook Harian' : 'Isi Logbook Harian');
    document.getElementById('logbookModalSub').textContent = isRevision
      ? 'Perbaiki catatan tanggal ' + (data.log_date_label || '') + ' sesuai masukan pembimbing lalu kirim ulang.'
      : (isEdit
          ? 'Perbarui catatan tanggal ' + (data.log_date_label || '') + '. Perubahan akan diajukan ulang ke pembimbing.'
          : 'Catat kehadiran dan kegiatan kerja Anda. Foto dokumentasi bersifat opsional.');
    document.getElementById('logbookSubmitBtn').textContent = isRevision
      ? 'Kirim Ulang Revisi'
      : (isEdit ? 'Simpan Perubahan' : 'Simpan Logbook');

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
    document.getElementById('logCheckInInput').value = isEdit ? (data.check_in_time || '') : (__prismaWorkdayDefaults.start || '08:00');
    document.getElementById('logCheckOutInput').value = isEdit ? (data.check_out_time || '') : (__prismaWorkdayDefaults.end || '16:00');
    document.getElementById('logTitleInput').value = isEdit ? (data.activity_title || '') : '';
    document.getElementById('logDescInput').value = isEdit ? (data.activity_description || '') : '';
    document.getElementById('logOutputInput').value = isEdit ? (data.output_result || '') : '';
    const lateReasonEl = document.getElementById('logLateReasonInput');
    if (lateReasonEl) lateReasonEl.value = isEdit ? (data.late_reason || '') : '';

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
    syncLogbookLateFields();
    updateLogbookDescCounter();
    checkLogbookDateDuplicate();
    openModal('modalLogbookForm');
  }

  let __activeLogbookModalIndex = -1;

  function openLogbookModalByIndex(idx, focusReview) {
    const list = Array.isArray(window.__prismaLogbookPayloads) ? window.__prismaLogbookPayloads : [];
    if (idx < 0 || idx >= list.length) return;
    __activeLogbookModalIndex = idx;
    openLogbookDetailModal(list[idx], Boolean(focusReview), idx, list.length);
  }
  const openLogbookDrawerByIndex = openLogbookModalByIndex;

  function stepLogbookModal(delta) {
    const list = Array.isArray(window.__prismaLogbookPayloads) ? window.__prismaLogbookPayloads : [];
    if (!list.length || __activeLogbookModalIndex < 0) return;
    const next = __activeLogbookModalIndex + delta;
    if (next < 0 || next >= list.length) return;
    openLogbookModalByIndex(next, false);
  }

  function openLogbookDetailModal(data, focusReview, idx, total) {
    if (!data) return;

    const navWrap = document.getElementById('logDetNavWrap');
    const navCounter = document.getElementById('logDetNavCounter');
    const prevBtn = document.getElementById('logDetPrevBtn');
    const nextBtn = document.getElementById('logDetNextBtn');
    if (navWrap) {
      if (typeof idx === 'number' && typeof total === 'number' && total > 1) {
        navWrap.style.display = 'inline-flex';
        if (navCounter) navCounter.textContent = (idx + 1) + ' / ' + total;
        if (prevBtn) prevBtn.disabled = idx <= 0;
        if (nextBtn) nextBtn.disabled = idx >= total - 1;
      } else {
        navWrap.style.display = 'none';
        __activeLogbookModalIndex = -1;
      }
    }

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
    const lateChip = document.getElementById('logDetLateChip');
    if (lateChip) {
      if (data.is_late_submission) {
        lateChip.style.display = '';
        lateChip.className = 'ui-chip ' + (data.requires_manual_review ? 'ui-chip--danger' : 'ui-chip--warn');
        lateChip.textContent = data.late_label || 'Susulan';
      } else {
        lateChip.style.display = 'none';
      }
    }

    document.getElementById('logDetTitle').textContent = data.activity_title || 'Detail Logbook Harian';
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
        internEl.textContent = data.intern_name + (data.division ? ' · ' + data.division : '');
      } else {
        internWrap.style.display = 'none';
      }
    }

    const lateBox = document.getElementById('logDetLateBox');
    const lateHead = document.getElementById('logDetLateHead');
    const lateReason = document.getElementById('logDetLateReason');
    if (lateBox && lateHead && lateReason) {
      if (data.is_late_submission) {
        lateBox.style.display = '';
        lateHead.textContent = data.requires_manual_review
          ? (data.late_label || 'Pengajuan Susulan Lewat Batas') + ' · Wajib Tinjau Manual'
          : (data.late_label || 'Pengisian Susulan');
        lateReason.textContent = data.late_reason
          ? data.late_reason
          : 'Diisi melewati tanggal kegiatan tanpa catatan tambahan.';
      } else {
        lateBox.style.display = 'none';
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

    // Inline Mentor Review Form di dalam Centered Modal
    const inlineRevForm = document.getElementById('logDetInlineReviewForm');
    if (inlineRevForm) {
      if (data.can_review) {
        inlineRevForm.style.display = 'grid';
        inlineRevForm.action = data.review_url;
        const noteInput = document.getElementById('logDetRevNoteInput');
        if (noteInput) noteInput.value = data.mentor_note || '';
        const viewInput = document.getElementById('logDetRevViewInput');
        if (viewInput) viewInput.value = window.__prismaLogbookActiveView || '';
        const internInput = document.getElementById('logDetRevInternInput');
        if (internInput) internInput.value = window.__prismaLogbookFilterIntern || '';
        const redirectInput = document.getElementById('logDetRevRedirectInput');
        if (redirectInput) redirectInput.value = window.__prismaLogbookRedirectTo || '';
      } else {
        inlineRevForm.style.display = 'none';
      }
    }

    openModal('modalLogbookDetail');
    if (focusReview) {
      setTimeout(function () {
        document.getElementById('logDetRevNoteInput')?.focus();
      }, 120);
    }
  }

  function submitModalLogbookReview(status) {
    const form = document.getElementById('logDetInlineReviewForm');
    const noteEl = document.getElementById('logDetRevNoteInput');
    const statusEl = document.getElementById('logDetRevStatusInput');
    if (!form || !statusEl) return;
    if (status === 'REVISION' && noteEl && !noteEl.value.trim()) {
      noteEl.focus();
      noteEl.setCustomValidity('Tuliskan catatan revisi agar peserta tahu bagian yang perlu diperbaiki.');
      noteEl.reportValidity();
      noteEl.setCustomValidity('');
      return;
    }
    statusEl.value = status;
    form.submit();
  }

  function selectLogbookExportMonth(monthVal) {
    if (!monthVal) return;
    const input = document.getElementById('logExportMonthInput');
    if (input) input.value = monthVal;
    document.querySelectorAll('#logExportMonthList [data-export-month]').forEach(function (btn) {
      btn.classList.toggle('is-selected', btn.getAttribute('data-export-month') === monthVal);
    });
  }

  function syncLogbookExportMonths() {
    const internSelect = document.getElementById('logExportInternSelect');
    const listWrap = document.getElementById('logExportMonthList');
    if (!internSelect || !listWrap) return;

    const internId = internSelect.value;
    const activeMonth = document.getElementById('logExportMonthInput')?.value || @json($logbookMonth ?? now()->format('Y-m'));
    const map = window.__prismaLogbookInternMonthsMap || {};

    if (!internId) {
      listWrap.innerHTML = '<div style="font-size:12.5px;color:var(--u-muted);padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);">Pilih peserta di atas untuk melihat daftar bulan yang tersedia.</div>';
      return;
    }

    const months = Array.isArray(map[internId]) ? map[internId] : [];
    if (!months.length) {
      listWrap.innerHTML = '<div style="font-size:12.5px;color:var(--u-muted);padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);">Peserta ini belum memiliki entri logbook. Anda tetap dapat memilih bulan di bawah untuk pratinjau format kosong.</div>';
      return;
    }

    listWrap.innerHTML = months.map(function (mOpt) {
      const isSel = mOpt.value === activeMonth ? ' is-selected' : '';
      const chipTone = mOpt.total > 0 ? (mOpt.approved === mOpt.total ? 'ui-chip--ok' : 'ui-chip--sky') : '';
      const revStr = mOpt.revision > 0 ? ' · ' + mOpt.revision + ' revisi' : '';
      return '<button type="button" class="db-export-month-item' + isSel + '" data-export-month="' + mOpt.value + '" data-export-label="' + mOpt.label + '" onclick="selectLogbookExportMonth(\'' + mOpt.value + '\')">'
        + '<div style="text-align:left;">'
        + '<div style="font-size:13.5px;font-weight:600;color:var(--p-heading);">' + mOpt.label + '</div>'
        + '<div style="font-size:11.5px;color:var(--u-muted);margin-top:2px;">' + mOpt.total + ' catatan · ' + mOpt.approved + ' disetujui' + revStr + '</div>'
        + '</div>'
        + '<span class="ui-chip ' + chipTone + '" style="font-size:11px;">' + mOpt.total + ' entri</span>'
        + '</button>';
    }).join('');
  }

  function openLogbookExportModal() {
    const activeMonth = document.getElementById('logbookMonthPicker')?.value || @json($logbookMonth ?? now()->format('Y-m'));
    selectLogbookExportMonth(activeMonth);
    const internFilter = document.getElementById('logbookInternFilter');
    const internSelect = document.getElementById('logExportInternSelect');
    if (internSelect) {
      if (internFilter && internFilter.value) {
        internSelect.value = internFilter.value;
      }
      syncLogbookExportMonths();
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
</script>
