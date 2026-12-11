{{-- Peserta melengkapi biodata & berkas saat pertama masuk --}}
@php $hasLetter = $me->letters->isNotEmpty(); @endphp
<div class="db-card">
  <div class="db-card__head">
    <div>
      <h2 class="db-card__title">Lengkapi pendaftaran magang Anda</h2>
      <div class="db-card__sub">
        Isi biodata diri, data kampus/sekolah, CV, dan surat pengajuan agar seluruh menu magang dapat digunakan.
      </div>
    </div>
    <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Wajib dilengkapi</span>
  </div>

  <form action="{{ route('dashboard.onboarding') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
    @csrf
    <div class="db-grid-3">
      <div class="db-field">
        <label class="db-label" for="obNim">NIM / NISN</label>
        <input id="obNim" type="text" name="nim_nisn" required maxlength="32" value="{{ old('nim_nisn', $me->nim_nisn) }}" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="obTrack">Program magang</label>
        <select id="obTrack" name="admission_track" required class="db-select">
          @foreach (\App\Models\InternProfile::TRACKS as $trackKey => $trackLabel)
            <option value="{{ $trackKey }}" @selected(old('admission_track', $me->admission_track) === $trackKey)>{{ $trackLabel }}</option>
          @endforeach
        </select>
      </div>
      <div class="db-field">
        <label class="db-label" for="obSemester">Semester / kelas</label>
        <input id="obSemester" type="number" name="semester" min="1" max="14" value="{{ old('semester', $me->semester) }}" class="db-input">
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="obInst">Kampus / sekolah</label>
        <input id="obInst" type="text" name="institution_name" required maxlength="255" autocomplete="off" class="db-input"
          placeholder="Ketik nama, mis. Universitas Lambung…" value="{{ old('institution_name', $me->institution?->canonical_name) }}"
          data-suggest="{{ asset('data/perguruan-tinggi.json') }}" data-suggest-extra='@json($institutions->pluck('canonical_name'))'>
      </div>
      <div class="db-field">
        <label class="db-label" for="obMajor">Program studi / jurusan</label>
        <input id="obMajor" type="text" name="major_name" required maxlength="255" autocomplete="off" class="db-input"
          placeholder="Ketik nama, mis. Statistika" value="{{ old('major_name', $me->major?->canonical_name) }}"
          data-suggest="{{ asset('data/program-studi.json') }}" data-suggest-extra='@json($majors->pluck('canonical_name'))'>
      </div>
    </div>
    <p style="margin:-6px 0 0;font-size:12px;color:var(--u-muted);">Pilih dari saran (data PDDikti), atau ketik sendiri bila kampus/sekolah atau jurusan Anda tidak ada.</p>

    <div class="db-grid-3">
      <div class="db-field">
        <label class="db-label" for="obPhone">No. WhatsApp</label>
        <input id="obPhone" type="tel" name="phone" required maxlength="32" value="{{ old('phone', $me->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="obGender">Jenis kelamin</label>
        <select id="obGender" name="gender" required class="db-select">
          <option value="">-- Pilih --</option>
          <option value="L" @selected(old('gender', $me->gender) === 'L')>Laki-laki</option>
          <option value="P" @selected(old('gender', $me->gender) === 'P')>Perempuan</option>
        </select>
      </div>
      <div class="db-field">
        <label class="db-label" for="obAddress">Alamat domisili</label>
        <input id="obAddress" type="text" name="address" required maxlength="255" value="{{ old('address', $me->address) }}" class="db-input">
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="obBirthPlace">Tempat lahir</label>
        <input id="obBirthPlace" type="text" name="birth_place" required maxlength="100" value="{{ old('birth_place', $me->birth_place) }}" placeholder="Contoh: Martapura" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="obBirthDate">Tanggal lahir</label>
        <input id="obBirthDate" type="date" name="birth_date" required value="{{ old('birth_date', $me->birth_date?->toDateString()) }}" class="db-input">
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="obEmgName">Kontak darurat (orang tua / wali)</label>
        <input id="obEmgName" type="text" name="emergency_contact_name" required maxlength="120" value="{{ old('emergency_contact_name', $me->emergency_contact_name) }}" placeholder="Nama & hubungan, mis. Budi (Ayah)" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="obEmgPhone">No. HP kontak darurat</label>
        <input id="obEmgPhone" type="tel" name="emergency_contact_phone" required maxlength="32" value="{{ old('emergency_contact_phone', $me->emergency_contact_phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="obSupName">Dosen / guru pembimbing (opsional)</label>
        <input id="obSupName" type="text" name="supervisor_name" maxlength="120" value="{{ old('supervisor_name', $me->supervisor_name) }}" placeholder="Nama pembimbing kampus/sekolah" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="obSupContact">Kontak dosen / guru (WA / email)</label>
        <input id="obSupContact" type="text" name="supervisor_contact" maxlength="120" value="{{ old('supervisor_contact', $me->supervisor_contact) }}" placeholder="0813-xxxx-xxxx atau email" class="db-input">
      </div>
    </div>

    @if ($me->start_date && $me->end_date)
      <div style="padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:13px;">
        <strong>Periode magang ditetapkan BPS:</strong>
        {{ $me->start_date->format('d M Y') }} – {{ $me->end_date->format('d M Y') }} ({{ $me->duration_days }} hari)
      </div>
    @else
      <div class="db-grid-2">
        <div class="db-field">
          <label class="db-label" for="obStart">Usulan tanggal mulai</label>
          <input id="obStart" type="date" name="start_date" required value="{{ old('start_date', $me->start_date?->toDateString()) }}" class="db-input">
        </div>
        <div class="db-field">
          <label class="db-label" for="obEnd">Usulan tanggal selesai</label>
          <input id="obEnd" type="date" name="end_date" required value="{{ old('end_date', $me->end_date?->toDateString()) }}" class="db-input">
        </div>
      </div>
    @endif

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="obCv">CV (PDF, maks 5MB){{ $me->cv_file_path ? ' — sudah diunggah, isi hanya untuk mengganti' : '' }}</label>
        <input id="obCv" type="file" name="cv_file" accept="application/pdf" @required(! $me->cv_file_path) class="db-input" style="padding-top:5px;">
      </div>
      <div class="db-field">
        <label class="db-label" for="obPhoto">Foto Profil (opsional, maks 2MB)</label>
        <input id="obPhoto" type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;">
      </div>
    </div>

    @unless ($hasLetter)
      <fieldset style="display:grid;gap:12px;margin:0;padding:12px;border:1px solid var(--u-line);border-radius:10px;">
        <legend class="db-label" style="padding:0 6px;">Surat pengajuan dari kampus/sekolah</legend>
        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label" for="obLetterNo">Nomor surat</label>
            <input id="obLetterNo" type="text" name="letter_number" required maxlength="120" value="{{ old('letter_number') }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label" for="obLetterDate">Tanggal surat</label>
            <input id="obLetterDate" type="date" name="letter_date" required value="{{ old('letter_date') }}" class="db-input">
          </div>
        </div>
        <div class="db-field">
          <label class="db-label" for="obLetterFile">Berkas surat PDF (maks 5MB) — atau isi tautan Google Drive di bawah</label>
          <input id="obLetterFile" type="file" name="letter_file" accept="application/pdf" class="db-input" style="padding-top:5px;">
        </div>
        <div class="db-field">
          <label class="db-label" for="obLetterDrive">Atau tautan Google Drive surat (opsional jika sudah unggah PDF)</label>
          <input id="obLetterDrive" type="url" name="letter_external_url" maxlength="500" value="{{ old('letter_external_url') }}" placeholder="https://drive.google.com/file/d/.../view" class="db-input">
          <div style="font-size:11.5px;color:var(--u-muted);">Minimal lampirkan salah satu (berkas PDF atau tautan Google Drive dengan akses Viewer).</div>
        </div>
      </fieldset>
    @endunless

    <div style="display:flex;justify-content:flex-end;">
      <button type="submit" class="db-btn db-btn--primary">Simpan &amp; Lanjutkan</button>
    </div>
  </form>
</div>
