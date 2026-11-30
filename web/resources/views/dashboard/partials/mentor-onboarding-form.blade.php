{{-- Pembimbing wajib melengkapi data dinas sendiri sebelum menggunakan fitur bimbingan --}}
@php $mp = $user->mentorProfile; @endphp
<div class="db-card">
  <div class="db-card__head">
    <div>
      <h2 class="db-card__title">Lengkapi Data Pembimbing BPS</h2>
      <div class="db-card__sub">Isi NIP, fungsi/divisi, jabatan, pendidikan terakhir, dan kontak dinas agar profil Anda tampil ke peserta bimbingan.</div>
    </div>
    <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Wajib dilengkapi</span>
  </div>

  <form action="{{ route('dashboard.mentor.onboarding') }}" method="POST" enctype="multipart/form-data" class="db-card__body" style="display:grid;gap:14px;">
    @csrf
    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="mobName">Nama Lengkap & Gelar</label>
        <input id="mobName" type="text" name="name" required maxlength="150" value="{{ old('name', $user->name) }}" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="mobPhone">No. WhatsApp / Telepon</label>
        <input id="mobPhone" type="tel" name="phone" required maxlength="32" value="{{ old('phone', $user->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="mobNip">NIP (18 Digit)</label>
        <input id="mobNip" type="text" name="nip" required maxlength="32" value="{{ old('nip', $mp?->nip) }}" placeholder="198804..." class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="mobDiv">Fungsi / Divisi BPS</label>
        <select id="mobDiv" name="bps_division" required class="db-select">
          <option value="">-- Pilih Fungsi --</option>
          @foreach (['IPDS', 'SOSIAL', 'PRODUKSI', 'DISTRIBUSI', 'NERACA', 'UMUM'] as $div)
            <option value="{{ $div }}" @selected(old('bps_division', $mp?->bps_division) === $div)>Fungsi {{ $div }}</option>
          @endforeach
        </select>
      </div>
    </div>

    <div class="db-grid-2">
      <div class="db-field">
        <label class="db-label" for="mobPos">Jabatan</label>
        <input id="mobPos" type="text" name="position" required maxlength="120" value="{{ old('position', $mp?->position) }}" placeholder="Contoh: Pranata Komputer Ahli Muda" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="mobEdu">Pendidikan Terakhir</label>
        <input id="mobEdu" type="text" name="last_education" required maxlength="150" value="{{ old('last_education', $mp?->last_education) }}" placeholder="Contoh: D4 Komputasi Statistik — Polstat STIS" class="db-input">
      </div>
    </div>

    <div class="db-grid-3">
      <div class="db-field">
        <label class="db-label" for="mobQuota">Kuota Maksimal Bimbingan</label>
        <input id="mobQuota" type="number" name="max_quota" min="1" max="20" value="{{ old('max_quota', $mp?->max_quota ?? 4) }}" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="mobTags">Bidang Keahlian (pisahkan koma)</label>
        <input id="mobTags" type="text" name="expertise_raw" maxlength="255" value="{{ old('expertise_raw', implode(', ', $mp?->expertise_tags ?? [])) }}" placeholder="Statistika, Laravel" class="db-input">
      </div>
      <div class="db-field">
        <label class="db-label" for="mobPhoto">Foto Profil (opsional, maks 2MB)</label>
        <input id="mobPhoto" type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;">
      </div>
    </div>

    <div style="display:flex;justify-content:flex-end;">
      <button type="submit" class="db-btn db-btn--primary">Simpan & Mulai Membimbing</button>
    </div>
  </form>
</div>
