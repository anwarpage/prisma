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
<!-- MODAL: UNGGAH / EDIT ARSIP SURAT PDF -->
<div id="modalAddLetter" class="db-modal" onclick="if(event.target===this)closeModal('modalAddLetter')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="letterModalTitle">Unggah Arsip Surat PDF</h3>
        <div class="db-card__sub" id="letterModalSub">Disimpan pada ruang arsip terproteksi</div>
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

      <div class="db-field">
        <label class="db-label" for="letterPdfInput" id="letterPdfLabel">Berkas PDF Surat (Maks 5MB)</label>
        <input id="letterPdfInput" type="file" name="pdf_file" accept="application/pdf" required class="db-input" style="padding-top:5px;">
        <div id="letterPdfHint" style="font-size:11.5px;color:var(--u-muted);display:none;">Kosongkan jika tidak ingin mengganti berkas PDF yang sudah ada.</div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddLetter')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary" id="letterSubmitBtn">Simpan Arsip PDF</button>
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

@if ($activeTab === 'projects' && $showProjects)
<!-- MODAL: DETAIL & REVIEW PROYEK AKHIR (Semua Peran) -->
<div id="modalProjectDetail" class="db-modal" onclick="if(event.target===this)closeModal('modalProjectDetail')">
  <div class="db-modal__panel db-modal__panel--wide">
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

    <div class="db-card__body" style="display:grid;gap:16px;">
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

  function openLetterFormModal(data) {
    const form = document.getElementById('letterForm');
    if (!form) return;
    const isEdit = Boolean(data && data.id);
    const methodEl = document.getElementById('letterFormMethod');
    const pdfInput = document.getElementById('letterPdfInput');
    const pdfHint = document.getElementById('letterPdfHint');

    form.action = isEdit ? data.update_url : @json(route('dashboard.letters.store'));
    methodEl.disabled = !isEdit;

    document.getElementById('letterModalTitle').textContent = isEdit ? 'Edit Arsip Surat PDF' : 'Unggah Arsip Surat PDF';
    document.getElementById('letterModalSub').textContent = isEdit ? 'Perbarui metadata surat atau ganti berkas PDF' : 'Disimpan pada ruang arsip terproteksi';
    document.getElementById('letterSubmitBtn').textContent = isEdit ? 'Simpan Perubahan' : 'Simpan Arsip PDF';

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

    pdfInput.value = '';
    pdfInput.required = !isEdit;
    document.getElementById('letterPdfLabel').textContent = isEdit ? 'Ganti Berkas PDF Surat (Opsional, Maks 5MB)' : 'Berkas PDF Surat (Maks 5MB)';
    if (pdfHint) pdfHint.style.display = isEdit ? '' : 'none';

    openModal('modalAddLetter');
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
