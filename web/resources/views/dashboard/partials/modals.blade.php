@if ($user->isSuperAdmin() && in_array($activeTab, ['interns', 'users'], true))
<!-- MODAL: DAFTARKAN PESERTA (langsung Aktif; pembimbing opsional, bisa diatur manual nanti) -->
<div id="modalAddIntern" class="db-modal" onclick="if(event.target===this)closeModal('modalAddIntern')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Daftarkan Peserta Magang</h3>
        <div class="db-card__sub">Peserta langsung berstatus Aktif, lalu melengkapi biodata, CV, dan surat saat pertama masuk.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalAddIntern')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form action="{{ route('dashboard.interns.store') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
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
            <option value="{{ $m->id }}">Fungsi {{ $m->bps_division }} — {{ $m->user->name }} ({{ $m->active_interns_count }} aktif)</option>
          @endforeach
        </select>
      </div>
      <p style="margin:0;font-size:12px;color:var(--u-muted);">Akun dibuat dengan kata sandi default. Kuota kantor terisi {{ $officeActiveCount }} dari {{ $officeQuota }} kursi.</p>
      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddIntern')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary">Daftarkan Peserta</button>
      </div>
    </form>
  </div>
</div>
@endif

@if ($user->isSuperAdmin() && $activeTab === 'overview')
<!-- MODAL: ATUR KUOTA KANTOR GLOBAL -->
<div id="modalOfficeQuota" class="db-modal" onclick="if(event.target===this)closeModal('modalOfficeQuota')">
  <div class="db-modal__panel" style="max-width:420px;">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Atur Kuota Kantor BPS</h3>
        <div class="db-card__sub">Batas kursi magang aktif untuk seluruh kantor. Pembagian ke pembimbing diatur manual.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalOfficeQuota')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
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

@if (($user->isSuperAdmin() || $user->isMentor()) && $activeTab === 'institutions')
<!-- MODAL: TAMBAH MASTER KAMPUS / JURUSAN -->
<div id="modalAddMaster" class="db-modal" onclick="if(event.target===this)closeModal('modalAddMaster')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Tambah Master Kampus / Jurusan</h3>
        <div class="db-card__sub">Standarisasi nama kanonik di dalam database</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalAddMaster')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form action="{{ route('dashboard.master.store') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <div class="db-field">
        <label class="db-label">Jenis Master Data</label>
        <select name="entity_type" id="masterEntityType" onchange="toggleMasterType(this.value)" class="db-select">
          <option value="institution">Institusi / Kampus / Sekolah</option>
          <option value="major">Program Studi / Jurusan</option>
        </select>
      </div>

      <div class="db-field">
        <label class="db-label">Nama Kanonik Resmi</label>
        <input type="text" name="canonical_name" required placeholder="Contoh: Universitas Lambung Mangkurat" class="db-input">
      </div>

      <div class="db-field" id="fieldInstType">
        <label class="db-label">Tipe Institusi</label>
        <select name="type" class="db-select">
          <option value="UNIVERSITAS">UNIVERSITAS</option>
          <option value="POLITEKNIK">POLITEKNIK</option>
          <option value="SEKOLAH_TINGGI">SEKOLAH_TINGGI</option>
          <option value="SMK">SMK</option>
        </select>
      </div>

      <div class="db-field" id="fieldMajorCat" style="display:none;">
        <label class="db-label">Kategori Rumpun Keilmuan</label>
        <select name="category" class="db-select">
          <option value="IT">IT</option>
          <option value="STATISTIKA">STATISTIKA</option>
          <option value="EKONOMI">EKONOMI</option>
          <option value="SOSIAL">SOSIAL</option>
          <option value="ADMINISTRASI">ADMINISTRASI</option>
          <option value="LAINNYA">LAINNYA</option>
        </select>
      </div>

      <div class="db-field">
        <label class="db-label">Daftar Singkatan / Alias (Pisahkan dengan koma)</label>
        <input type="text" name="aliases_raw" placeholder="Contoh: ULM, Unlam" class="db-input">
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddMaster')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary">Simpan Master Data</button>
      </div>
    </form>
  </div>
</div>
@endif

@if (($user->isSuperAdmin() || $user->isIntern()) && $activeTab === 'archives')
<!-- MODAL: UNGGAH / EDIT ARSIP SURAT HYBRID (PDF / GOOGLE DRIVE / KEDUANYA) -->
<div id="modalAddLetter" class="db-modal" onclick="if(event.target===this)closeModal('modalAddLetter')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="letterModalTitle">Tambah Arsip Surat</h3>
        <div class="db-card__sub" id="letterModalSub">Pilih metode penyimpanan: unggah PDF, tautan Google Drive, atau keduanya</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalAddLetter')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form id="letterForm" action="{{ route('dashboard.letters.store') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <input type="hidden" name="_method" id="letterFormMethod" value="PATCH" disabled>
      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="letterNumberInput">Nomor Surat Resmi</label>
          <input id="letterNumberInput" type="text" name="letter_number" required maxlength="120" placeholder="B-102/UN8.1.31/PK.01/2026" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="letterDateInput">Tanggal Surat</label>
          <input id="letterDateInput" type="date" name="letter_date" value="{{ now()->toDateString() }}" required class="db-input">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="letterTypeInput">Jenis Surat</label>
        <select id="letterTypeInput" name="type" required class="db-select">
          @foreach (\App\Models\InternshipLetter::TYPES as $typeKey => $typeLabel)
            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
          @endforeach
        </select>
      </div>

      @if ($user->isSuperAdmin())
      <div class="db-field">
        <label class="db-label" for="letterInstInput">Institusi Peserta</label>
        <select id="letterInstInput" name="institution_id" required class="db-select">
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}">{{ $inst->canonical_name }}</option>
          @endforeach
        </select>
      </div>
      @endif

      <div class="db-field">
        <label class="db-label" for="letterNotesInput">Catatan Singkat (Opsional)</label>
        <input id="letterNotesInput" type="text" name="notes" maxlength="500" placeholder="Contoh: Surat pengantar kolektif mahasiswa..." class="db-input">
      </div>

      @if ($user->isSuperAdmin())
      <fieldset class="db-field" style="border:0;padding:0;margin:0;">
        <legend class="db-label" style="margin-bottom:5px;">Peserta yang Tercantum di Surat (bisa lebih dari satu)</legend>
        <input type="search" id="letterInternSearch" oninput="filterLetterInterns(this.value)" placeholder="Cari nama peserta atau institusi..." class="db-input" style="margin-bottom:6px;height:32px;font-size:12.5px;">
        <div id="letterInternList" style="max-height:170px;overflow-y:auto;border:1px solid var(--u-line);border-radius:8px;padding:6px;display:grid;gap:2px;">
          @foreach ($allInterns->sortByDesc('is_current') as $int)
            <label data-letter-intern="{{ mb_strtolower($int->user->name . ' ' . ($int->institution?->canonical_name ?? '')) }}" style="display:flex;align-items:center;gap:9px;padding:5px 6px;font-size:13px;cursor:pointer;">
              <input type="checkbox" name="intern_ids[]" value="{{ $int->id }}" style="width:15px;height:15px;accent-color:var(--p-accent);">
              <span>{{ $int->user->name }} <span style="color:var(--u-muted);font-size:12px;">· {{ $int->institution?->canonical_name }}</span></span>
            </label>
          @endforeach
        </div>
      </fieldset>
      @endif

      <!-- Pemilih Mode Penyimpanan Hybrid (Jelas & Tidak Ambigu) -->
      <div class="db-field">
        <label class="db-label">Sumber Dokumen Arsip</label>
        <div class="db-seg-nav" id="letterStorageModePicker" role="group" aria-label="Pilih sumber dokumen arsip" style="width:100%;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));">
          <button type="button" data-letter-mode="FILE" onclick="setLetterStorageMode('FILE')" class="is-active" style="justify-content:center;">Upload PDF</button>
          <button type="button" data-letter-mode="GDRIVE" onclick="setLetterStorageMode('GDRIVE')" style="justify-content:center;">Link Google Drive</button>
          <button type="button" data-letter-mode="HYBRID" onclick="setLetterStorageMode('HYBRID')" style="justify-content:center;">Keduanya (Hybrid)</button>
        </div>
      </div>

      <div class="db-field" id="letterPdfWrap">
        <label class="db-label" for="letterPdfInput" id="letterPdfLabel">Berkas PDF Surat (Maks 5MB)</label>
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
          Gunakan URL HTTPS dari <code>drive.google.com</code> atau <code>docs.google.com</code>. Pastikan izin akses tautan disetel ke <strong>Siapa saja yang memiliki tautan dapat melihat (Viewer)</strong>.
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddLetter')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary" id="letterSubmitBtn">Simpan Arsip</button>
      </div>
    </form>
  </div>
</div>
@endif

@if ($activeTab === 'logbooks' && $user->isIntern() && ! $isLockedIntern)
<!-- MODAL: CATAT / EDIT ABSEN & LOGBOOK HARIAN -->
<div id="modalLogbookForm" class="db-modal" onclick="if(event.target===this)closeModal('modalLogbookForm')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="logbookModalTitle">Catat Absen &amp; Logbook Harian</h3>
        <div class="db-card__sub" id="logbookModalSub">Isi kehadiran dan uraian pekerjaan Anda hari ini untuk diverifikasi pembimbing.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookForm')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form id="logbookForm" action="{{ route('dashboard.logbooks.store') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <input type="hidden" name="_method" id="logbookFormMethod" value="PATCH" disabled>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="logDateInput">Tanggal</label>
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
          <label class="db-label" for="logAttendanceInput">Status Kehadiran</label>
          <select id="logAttendanceInput" name="attendance_status" required onchange="syncLogbookAttendanceFields()" class="db-select">
            @foreach (\App\Models\DailyLogbook::ATTENDANCE_STATUSES as $attKey => $attLabel)
              <option value="{{ $attKey }}">{{ $attLabel }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-grid-2" id="logTimeRow">
        <div class="db-field">
          <label class="db-label" for="logCheckInInput">Jam Masuk</label>
          <input id="logCheckInInput" type="time" name="check_in_time" value="08:00" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="logCheckOutInput">Jam Pulang (Opsional)</label>
          <input id="logCheckOutInput" type="time" name="check_out_time" value="16:00" class="db-input">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label" for="logTitleInput" id="logTitleLabel">Ringkasan Kegiatan Utama</label>
        <input id="logTitleInput" type="text" name="activity_title" required minlength="3" maxlength="180" placeholder="Contoh: Pengolahan data kuesioner Susenas Blok IV" class="db-input">
      </div>

      <div class="db-field">
        <label class="db-label" for="logDescInput" id="logDescLabel">Uraian Kegiatan Harian</label>
        <textarea id="logDescInput" name="activity_description" rows="4" required minlength="10" maxlength="2000" placeholder="Jelaskan pekerjaan yang dikerjakan, metode/alat yang dipakai, dan kendala jika ada..." class="db-textarea"></textarea>
      </div>

      <div class="db-field" id="logOutputWrap">
        <label class="db-label" for="logOutputInput">Luaran / Hasil Kerja (Opsional)</label>
        <input id="logOutputInput" type="text" name="output_result" maxlength="255" placeholder="Contoh: 35 dokumen terverifikasi / 1 modul laporan selesai" class="db-input">
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalLogbookForm')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary" id="logbookSubmitBtn">Simpan Absen &amp; Logbook</button>
      </div>
    </form>
  </div>
</div>
@endif

@if (in_array($activeTab, ['logbooks', 'intern-detail'], true) && $user->isMentor())
<!-- MODAL: VERIFIKASI / REVISI LOGBOOK (KHUSUS PEMBIMBING) -->
<div id="modalLogbookReview" class="db-modal" onclick="if(event.target===this)closeModal('modalLogbookReview')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="logRevTitle">Verifikasi Logbook Harian</h3>
        <div class="db-card__sub" id="logRevMeta"></div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalLogbookReview')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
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

@if ($activeTab === 'projects' && ($user->isSuperAdmin() || ($user->isIntern() && $user->internProfile?->has_project)))
<!-- MODAL: TAMBAH / EDIT PROYEK AKHIR -->
<div id="modalProjectForm" class="db-modal" onclick="if(event.target===this)closeModal('modalProjectForm')">
  <div class="db-modal__panel db-modal__panel--wide">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="projectModalTitle">Tambah Proyek Akhir</h3>
        <div class="db-card__sub" id="projectModalSub">Lengkapi detail proyek, teknologi, tautan, dan lampiran laporan PDF jika ada.</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalProjectForm')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form id="projectForm" action="{{ route('dashboard.projects.store') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <input type="hidden" name="_method" id="projectFormMethod" value="PATCH" disabled>

      @if ($user->isSuperAdmin())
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
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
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
          <button type="button" id="projAddMilestoneToggle" class="db-btn db-btn--sm" style="display:none;" onclick="toggleMilestoneForm()">+ Tambah Milestone</button>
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

@if ($user->isSuperAdmin() && in_array($activeTab, ['mentors', 'users'], true))
  <!-- MODAL: TAMBAH PEMBIMBING BPS -->
  <div id="modalAddMentor" class="db-modal" onclick="if(event.target===this)closeModal('modalAddMentor')">
    <div class="db-modal__panel">
        <div class="db-card__head">
          <div>
            <h3 class="db-card__title">Tambah Pembimbing Fungsi BPS</h3>
            <div class="db-card__sub">Pembuatan akun pembimbing fungsi BPS</div>
          </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalAddMentor')" aria-label="Tutup">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      <form action="{{ route('dashboard.mentors.store') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
        @csrf
        <div class="db-field">
          <label class="db-label" for="addMentorName">Nama Lengkap & Gelar</label>
          <input id="addMentorName" type="text" name="name" required maxlength="150" placeholder="Nama pegawai BPS" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="addMentorEmail">Email Resmi BPS</label>
          <input id="addMentorEmail" type="email" name="email" required placeholder="nama@bps.go.id" class="db-input">
        </div>
        <p style="margin:0;font-size:12px;color:var(--u-muted);">Akun dibuat dengan kata sandi default. Pembimbing wajib mengganti kata sandi dan melengkapi NIP, fungsi BPS, serta jabatannya saat pertama kali masuk.</p>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
          <button type="button" class="db-btn" onclick="closeModal('modalAddMentor')">Batal</button>
          <button type="submit" class="db-btn db-btn--primary">Buat Akun Pembimbing</button>
        </div>
      </form>
    </div>
  </div>
@endif

@if ($user->isSuperAdmin() && $activeTab === 'mentors')
  <!-- MODAL: KELOMPOKKAN PESERTA KE PEMBIMBING (BULK / MULTI-ASSIGN) -->
  <div id="modalAssignInterns" class="db-modal" onclick="if(event.target===this)closeModal('modalAssignInterns')">
    <div class="db-modal__panel">
      <div class="db-card__head">
        <div>
          <h3 class="db-card__title">Kelompokkan Mahasiswa ke Pembimbing</h3>
          <div class="db-card__sub">Pilih pembimbing fungsi BPS dan centang peserta magang yang akan dikelompokkan</div>
        </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalAssignInterns')" aria-label="Tutup">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      <form action="{{ route('dashboard.mentors.assign') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
        @csrf
        <input type="hidden" name="redirect_tab" value="mentors">

        <div class="db-field">
          <label class="db-label">Pembimbing Tujuan</label>
          <select name="mentor_id" id="assignModalMentorSelect" required class="db-select">
            @foreach ($mentors as $m)
              <option value="{{ $m->id }}">Fungsi {{ $m->bps_division }} — {{ $m->user->name }} ({{ $m->active_interns_count }} aktif)</option>
            @endforeach
          </select>
        </div>

        <div class="db-field">
          <label class="db-label">Pilih Peserta Magang (Bisa lebih dari satu)</label>
          <div style="max-height:240px;overflow-y:auto;border:1px solid var(--u-line);border-radius:8px;padding:6px;display:grid;gap:4px;background:var(--u-fill);">
            @foreach ($allInterns->where('is_current', true) as $int)
              <label style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:6px;background:var(--p-surface);border:1px solid var(--u-line-soft);cursor:pointer;font-size:13px;">
                <span style="display:flex;align-items:center;gap:9px;min-width:0;">
                  <input type="checkbox" name="intern_ids[]" value="{{ $int->id }}" style="width:15px;height:15px;accent-color:var(--p-accent);">
                  <span style="min-width:0;">
                    <strong style="font-weight:500;display:block;">{{ $int->user->name }}</strong>
                    <span style="font-size:11.5px;color:var(--u-muted);">{{ $int->institution?->canonical_name }} · {{ $int->major?->canonical_name }}</span>
                  </span>
                </span>
                <span class="ui-chip" style="font-size:11px;flex-shrink:0;">
                  {{ $int->mentor ? ('Fungsi ' . $int->mentor->bps_division) : 'Belum Ada Mentor' }}
                </span>
              </label>
            @endforeach
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
          <button type="button" class="db-btn" onclick="closeModal('modalAssignInterns')">Batal</button>
          <button type="submit" class="db-btn db-btn--primary">Simpan Pengelompokan</button>
        </div>
      </form>
    </div>
  </div>
@endif

<script>
  function toggleMasterType(val) {
    const instField = document.getElementById('fieldInstType');
    const majorField = document.getElementById('fieldMajorCat');
    if (instField) instField.style.display = val === 'institution' ? '' : 'none';
    if (majorField) majorField.style.display = val === 'major' ? '' : 'none';
  }

  function filterLetterInterns(q) {
    const needle = (q || '').trim().toLowerCase();
    document.querySelectorAll('#letterInternList [data-letter-intern]').forEach(function (el) {
      el.style.display = (!needle || el.getAttribute('data-letter-intern').includes(needle)) ? 'flex' : 'none';
    });
  }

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

  function openLetterFormModal(data) {
    const form = document.getElementById('letterForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    letterFormIsEdit = isEdit;
    letterFormHasExistingFile = Boolean(isEdit && data.has_file);

    const methodEl = document.getElementById('letterFormMethod');
    const pdfInput = document.getElementById('letterPdfInput');
    const pdfHint = document.getElementById('letterPdfHint');
    const driveInput = document.getElementById('letterDriveInput');

    form.action = isEdit ? data.update_url : @json(route('dashboard.letters.store'));
    methodEl.disabled = !isEdit;

    document.getElementById('letterModalTitle').textContent = isEdit ? 'Edit Arsip Surat' : 'Tambah Arsip Surat';
    document.getElementById('letterModalSub').textContent = isEdit
      ? 'Perbarui metadata surat, berkas PDF lokal, atau tautan Google Drive'
      : 'Pilih metode penyimpanan: unggah PDF, tautan Google Drive, atau keduanya';
    document.getElementById('letterSubmitBtn').textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Arsip';

    document.getElementById('letterNumberInput').value = isEdit ? (data.letter_number || '') : '';
    document.getElementById('letterDateInput').value = isEdit ? (data.letter_date || '') : @json(now()->toDateString());
    document.getElementById('letterTypeInput').value = isEdit ? (data.type || 'PENGAJUAN') : 'PENGAJUAN';
    document.getElementById('letterNotesInput').value = isEdit ? (data.notes || '') : '';

    const instEl = document.getElementById('letterInstInput');
    if (instEl && isEdit && data.institution_id) {
      instEl.value = String(data.institution_id);
    }

    const selectedIds = new Set(isEdit && Array.isArray(data.intern_ids) ? data.intern_ids.map(Number) : []);
    document.querySelectorAll('#letterInternList input[type="checkbox"]').forEach(function (cb) {
      cb.checked = selectedIds.has(Number(cb.value));
    });
    const searchEl = document.getElementById('letterInternSearch');
    if (searchEl) {
      searchEl.value = '';
      filterLetterInterns('');
    }

    if (pdfInput) pdfInput.value = '';
    if (driveInput) driveInput.value = isEdit ? (data.external_url || '') : '';

    document.getElementById('letterPdfLabel').textContent = (isEdit && letterFormHasExistingFile)
      ? 'Ganti Berkas PDF Surat (Opsional, Maks 5MB)'
      : 'Berkas PDF Surat (Maks 5MB)';
    if (pdfHint) pdfHint.style.display = (isEdit && letterFormHasExistingFile) ? '' : 'none';

    const initialMode = isEdit ? (data.storage_mode || (data.external_url ? (data.has_file ? 'HYBRID' : 'GDRIVE') : 'FILE')) : 'FILE';
    setLetterStorageMode(initialMode);

    openModal('modalAddLetter');
  }

  function syncLogbookAttendanceFields() {
    const att = document.getElementById('logAttendanceInput')?.value || 'HADIR';
    const isWorking = att === 'HADIR' || att === 'DINAS_LUAR';
    const timeRow = document.getElementById('logTimeRow');
    const checkIn = document.getElementById('logCheckInInput');
    const titleLabel = document.getElementById('logTitleLabel');
    const descLabel = document.getElementById('logDescLabel');
    const outWrap = document.getElementById('logOutputWrap');

    if (timeRow) timeRow.style.display = isWorking ? '' : 'none';
    if (checkIn) {
      checkIn.required = isWorking;
      if (isWorking && !checkIn.value) checkIn.value = '08:00';
      if (!isWorking) checkIn.value = '';
    }
    if (titleLabel) titleLabel.textContent = isWorking ? 'Ringkasan Kegiatan Utama' : (att === 'IZIN' ? 'Alasan Izin' : 'Keterangan Sakit');
    if (descLabel) descLabel.textContent = isWorking ? 'Uraian Kegiatan Harian' : 'Penjelasan Singkat';
    if (outWrap) outWrap.style.display = isWorking ? '' : 'none';
  }

  function openLogbookFormModal(data) {
    const form = document.getElementById('logbookForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const methodEl = document.getElementById('logbookFormMethod');
    const dateEl = document.getElementById('logDateInput');

    form.action = isEdit ? data.update_url : @json(route('dashboard.logbooks.store'));
    methodEl.disabled = !isEdit;

    document.getElementById('logbookModalTitle').textContent = isEdit ? 'Edit Absen & Logbook' : 'Catat Absen & Logbook Harian';
    document.getElementById('logbookModalSub').textContent = isEdit
      ? 'Perbarui catatan tanggal ' + (data.log_date_label || '') + '. Perubahan akan diajukan ulang ke pembimbing.'
      : 'Isi kehadiran dan uraian pekerjaan Anda agar terekap di laporan PDF bulanan.';
    document.getElementById('logbookSubmitBtn').textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Absen & Logbook';

    if (dateEl) {
      dateEl.value = isEdit ? (data.log_date || '') : @json(now()->toDateString());
      dateEl.readOnly = isEdit;
    }
    document.getElementById('logAttendanceInput').value = isEdit ? (data.attendance_status || 'HADIR') : 'HADIR';
    document.getElementById('logCheckInInput').value = isEdit ? (data.check_in_time || '') : '08:00';
    document.getElementById('logCheckOutInput').value = isEdit ? (data.check_out_time || '') : '16:00';
    document.getElementById('logTitleInput').value = isEdit ? (data.activity_title || '') : '';
    document.getElementById('logDescInput').value = isEdit ? (data.activity_description || '') : '';
    document.getElementById('logOutputInput').value = isEdit ? (data.output_result || '') : '';

    syncLogbookAttendanceFields();
    openModal('modalLogbookForm');
  }

  function openLogbookReviewModal(data) {
    const form = document.getElementById('logbookReviewForm');
    if (!form || !data) return;
    form.action = data.review_url;
    document.getElementById('logRevTitle').textContent = 'Verifikasi Logbook — ' + (data.intern_name || '');
    document.getElementById('logRevMeta').textContent = (data.log_date_label || '') + ' · ' + (data.attendance_label || '');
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
