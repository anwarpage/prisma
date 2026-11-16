<!-- MODAL: TAMBAH PESERTA MAGANG -->
<div id="modalAddIntern" class="db-modal" onclick="if(event.target===this)closeModal('modalAddIntern')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Tambah Peserta Magang</h3>
        <div class="db-card__sub">Pencatatan peserta baru ke dalam sistem</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalAddIntern')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form action="{{ route('dashboard.interns.store') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Nama Lengkap</label>
          <input type="text" name="name" required placeholder="Nama mahasiswa/siswa" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Email Akun</label>
          <input type="email" name="email" required placeholder="nama@kampus.ac.id" class="db-input">
        </div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">NIM / NISN</label>
          <input type="text" name="nim_nisn" required placeholder="2110817210001" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Program Magang</label>
          <select name="admission_track" required class="db-select">
            @foreach (\App\Models\InternProfile::TRACKS as $trackKey => $trackLabel)
              <option value="{{ $trackKey }}">{{ $trackLabel }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Institusi Asal</label>
          <select name="institution_id" required class="db-select">
            @foreach ($institutions as $inst)
              <option value="{{ $inst->id }}">{{ $inst->canonical_name }}</option>
            @endforeach
          </select>
        </div>
        <div class="db-field">
          <label class="db-label">Program Studi / Jurusan</label>
          <select name="major_id" required class="db-select">
            @foreach ($majors as $major)
              <option value="{{ $major->id }}">{{ $major->canonical_name }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Pembimbing BPS</label>
          <select name="mentor_id" required class="db-select">
            @foreach ($mentors as $m)
              <option value="{{ $m->id }}">Fungsi {{ $m->bps_division }} — {{ $m->user->name }}</option>
            @endforeach
          </select>
        </div>
        <div class="db-field">
          <label class="db-label" for="addInternLetters">Surat Terkait (opsional, bisa lebih dari satu)</label>
          <select name="letter_ids[]" id="addInternLetters" multiple size="3" class="db-select" style="height:auto;padding:4px;">
            @foreach ($letters as $l)
              <option value="{{ $l->id }}">{{ $l->type === 'PENERIMAAN' ? 'Penerimaan' : 'Pengajuan' }} · {{ $l->letter_number }}</option>
            @endforeach
          </select>
        </div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Tanggal Mulai</label>
          <input type="date" name="start_date" value="{{ now()->toDateString() }}" required class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Tanggal Selesai</label>
          <input type="date" name="end_date" value="{{ now()->addMonths(2)->toDateString() }}" required class="db-input">
        </div>
      </div>

      <div class="db-grid-3">
        <div class="db-field">
          <label class="db-label">No. WhatsApp / Telepon</label>
          <input type="text" name="phone" placeholder="0812-xxxx-xxxx" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Jenis Kelamin</label>
          <select name="gender" class="db-select">
            <option value="">-- Pilih --</option>
            <option value="L">Laki-laki (L)</option>
            <option value="P">Perempuan (P)</option>
          </select>
        </div>
        <div class="db-field">
          <label class="db-label">Semester / Kelas</label>
          <input type="number" name="semester" min="1" max="14" placeholder="6" class="db-input">
        </div>
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Alamat Domisili</label>
          <input type="text" name="address" placeholder="Jl. A. Yani Km 36, Banjarbaru" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Foto Profil Mahasiswa (Maks 2MB)</label>
          <input type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label">Bio / Fokus Keahlian Singkat</label>
        <input type="text" name="bio" placeholder="Fokus keahlian mahasiswa/siswa..." class="db-input">
      </div>

      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Status Penempatan</label>
          <select name="status" required class="db-select">
            <option value="ACTIVE">ACTIVE</option>
            <option value="PENDING">PENDING</option>
            <option value="COMPLETED">COMPLETED</option>
          </select>
        </div>
        <div class="db-field">
          <label class="db-label">Berkas CV PDF (Maks 5MB)</label>
          <input type="file" name="cv_file" accept="application/pdf" class="db-input" style="padding-top:5px;">
        </div>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddIntern')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary">Simpan Peserta</button>
      </div>
    </form>
  </div>
</div>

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

<!-- MODAL: UNGGAH SURAT PENGANTAR PDF -->
<div id="modalAddLetter" class="db-modal" onclick="if(event.target===this)closeModal('modalAddLetter')">
  <div class="db-modal__panel">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title">Unggah Arsip Surat PDF</h3>
        <div class="db-card__sub">Disimpan pada ruang arsip terproteksi</div>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalAddLetter')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
      </button>
    </div>

    <form action="{{ route('dashboard.letters.store') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
      @csrf
      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label">Nomor Surat Resmi</label>
          <input type="text" name="letter_number" required placeholder="B-102/UN8.1.31/PK.01/2026" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label">Tanggal Surat</label>
          <input type="date" name="letter_date" value="{{ now()->toDateString() }}" required class="db-input">
        </div>
      </div>

      <div class="db-field">
        <label class="db-label">Jenis Surat</label>
        <select name="type" required class="db-select">
          @foreach (\App\Models\InternshipLetter::TYPES as $typeKey => $typeLabel)
            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
          @endforeach
        </select>
      </div>

      <div class="db-field">
        <label class="db-label">Institusi Peserta</label>
        <select name="institution_id" required class="db-select">
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}">{{ $inst->canonical_name }}</option>
          @endforeach
        </select>
      </div>

      <div class="db-field">
        <label class="db-label">Catatan Singkat</label>
        <input type="text" name="notes" placeholder="Surat pengantar kolektif mahasiswa..." class="db-input">
      </div>

      <fieldset class="db-field" style="border:0;padding:0;margin:0;">
        <legend class="db-label" style="margin-bottom:5px;">Peserta yang Tercantum di Surat (bisa lebih dari satu)</legend>
        <div style="max-height:170px;overflow-y:auto;border:1px solid var(--u-line);border-radius:8px;padding:6px;display:grid;gap:2px;">
          @foreach ($allInterns as $int)
            <label style="display:flex;align-items:center;gap:9px;padding:5px 6px;font-size:13px;cursor:pointer;">
              <input type="checkbox" name="intern_ids[]" value="{{ $int->id }}" style="width:15px;height:15px;accent-color:var(--p-accent);">
              <span>{{ $int->user->name }} <span style="color:var(--u-muted);font-size:12px;">· {{ $int->institution?->canonical_name }}</span></span>
            </label>
          @endforeach
        </div>
      </fieldset>

      <div class="db-field">
        <label class="db-label">Berkas PDF Surat (Maks 5MB)</label>
        <input type="file" name="pdf_file" accept="application/pdf" required class="db-input" style="padding-top:5px;">
      </div>

      <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
        <button type="button" class="db-btn" onclick="closeModal('modalAddLetter')">Batal</button>
        <button type="submit" class="db-btn db-btn--primary">Simpan Arsip PDF</button>
      </div>
    </form>
  </div>
</div>

@if ($user->isSuperAdmin())
  <!-- MODAL: TAMBAH PEMBIMBING BPS -->
  <div id="modalAddMentor" class="db-modal" onclick="if(event.target===this)closeModal('modalAddMentor')">
    <div class="db-modal__panel">
      <div class="db-card__head">
        <div>
          <h3 class="db-card__title">Tambah Pembimbing Fungsi BPS</h3>
          <div class="db-card__sub">Pembuatan akun mentor dan alokasi kuota</div>
        </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalAddMentor')" aria-label="Tutup">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
      </div>

      <form action="{{ route('dashboard.mentors.store') }}" method="POST" class="db-card__body" style="display:grid;gap:14px;">
        @csrf
        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Nama Lengkap & Gelar</label>
            <input type="text" name="name" required placeholder="Nama pegawai BPS" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Email Resmi BPS</label>
            <input type="email" name="email" required placeholder="nama@bps.go.id" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">NIP (18 Digit)</label>
            <input type="text" name="nip" required placeholder="198804..." class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Fungsi / Divisi BPS</label>
            <select name="bps_division" required class="db-select">
              @foreach (['IPDS', 'SOSIAL', 'PRODUKSI', 'DISTRIBUSI', 'NERACA', 'UMUM'] as $div)
                <option value="{{ $div }}">Fungsi {{ $div }}</option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Kuota Maksimal Bimbingan</label>
            <input type="number" name="max_quota" value="4" min="1" max="20" required class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Keahlian (Pisahkan koma)</label>
            <input type="text" name="expertise_raw" placeholder="Statistika, Web Dev" class="db-input">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;">
          <button type="button" class="db-btn" onclick="closeModal('modalAddMentor')">Batal</button>
          <button type="submit" class="db-btn db-btn--primary">Simpan Pembimbing</button>
        </div>
      </form>
    </div>
  </div>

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
              <option value="{{ $m->id }}">Fungsi {{ $m->bps_division }} — {{ $m->user->name }} (Terisi {{ $m->active_interns_count }}/{{ $m->max_quota }})</option>
            @endforeach
          </select>
        </div>

        <div class="db-field">
          <label class="db-label">Pilih Peserta Magang (Bisa lebih dari satu)</label>
          <div style="max-height:240px;overflow-y:auto;border:1px solid var(--u-line);border-radius:8px;padding:6px;display:grid;gap:4px;background:var(--u-fill);">
            @foreach ($interns as $int)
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
</script>
