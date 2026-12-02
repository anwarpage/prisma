<div style="display:grid;gap:20px;max-width:720px;">
  <div class="db-page-head">
    <div>
      <h1>Akun Saya</h1>
      <p>Lengkapi data diri, kontak, serta email dan kata sandi untuk masuk.</p>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Data Diri</h2>
        <div class="db-card__sub">
          @if ($user->isIntern())
            Identitas dan kontak darurat yang dapat dilihat pembimbing serta Bagian Umum BPS
          @elseif ($user->mentorProfile)
            Identitas dan kontak dinas yang tampil ke peserta bimbingan Anda
          @else
            Identitas dan kontak akun Anda di PRISMA
          @endif
        </div>
      </div>
      <span class="ui-chip ui-chip--sky">{{ $roleLabel }}</span>
    </div>
    <div class="db-card__body">
      <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data" style="display:grid;gap:16px;">
        @csrf
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;padding:12px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
          @if ($myPhoto)
            <img src="{{ $myPhoto }}" alt="Foto {{ $user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:76px;height:76px;border-radius:14px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
          @else
            <span class="ui-avatar" style="width:76px;height:76px;font-size:22px;border-radius:14px;flex-shrink:0;">{{ $initials }}</span>
          @endif
          <div style="flex:1;min-width:160px;">
            <div style="font-size:13.5px;font-weight:500;">{{ $user->name }}</div>
            <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">
              @if ($user->isIntern() && $user->internProfile)
                NIM {{ $me->nim_nisn ?: '-' }} · {{ $me->institution?->canonical_name ?? 'Belum diisi' }}
              @elseif ($user->mentorProfile)
                NIP {{ $user->mentorProfile->nip }} · Fungsi {{ $user->mentorProfile->bps_division }}
              @else
                {{ $user->email }}
              @endif
            </div>
          </div>
          <div class="db-field" style="width:220px;">
            <label class="db-label" for="profilePhoto">Ganti Foto (maks 2MB)</label>
            <input id="profilePhoto" type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;font-size:11.5px;">
          </div>
        </div>

        <div class="db-field">
          <label class="db-label" for="profileName">{{ $user->isIntern() ? 'Nama Lengkap' : 'Nama Lengkap & Gelar' }}</label>
          <input id="profileName" type="text" name="name" value="{{ old('name', $user->name) }}" required class="db-input">
        </div>

        @if ($user->isIntern() && $user->internProfile)
          <div class="db-grid-3">
            <div class="db-field">
              <label class="db-label" for="profilePhone">No. WhatsApp / Telepon</label>
              <input id="profilePhone" type="tel" name="phone" value="{{ old('phone', $me->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label" for="profileGender">Jenis Kelamin</label>
              <select id="profileGender" name="gender" class="db-select">
                <option value="">-- Pilih --</option>
                <option value="L" @selected(old('gender', $me->gender) === 'L')>Laki-laki (L)</option>
                <option value="P" @selected(old('gender', $me->gender) === 'P')>Perempuan (P)</option>
              </select>
            </div>
            <div class="db-field">
              <label class="db-label" for="profileSemester">Semester / Kelas</label>
              <input id="profileSemester" type="number" name="semester" min="1" max="14" value="{{ old('semester', $me->semester) }}" placeholder="Opsional" class="db-input">
            </div>
          </div>

          <div class="db-grid-2">
            <div class="db-field">
              <label class="db-label" for="profileBirthPlace">Tempat Lahir</label>
              <input id="profileBirthPlace" type="text" name="birth_place" maxlength="100" value="{{ old('birth_place', $me->birth_place) }}" placeholder="Contoh: Martapura" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label" for="profileBirthDate">Tanggal Lahir</label>
              <input id="profileBirthDate" type="date" name="birth_date" value="{{ old('birth_date', $me->birth_date?->toDateString()) }}" class="db-input">
            </div>
          </div>

          <div class="db-field">
            <label class="db-label" for="profileAddress">Alamat Domisili</label>
            <input id="profileAddress" type="text" name="address" maxlength="255" value="{{ old('address', $me->address) }}" placeholder="Alamat tempat tinggal selama magang..." class="db-input">
          </div>

          <div class="db-grid-2">
            <div class="db-field">
              <label class="db-label" for="profileEmgName">Kontak Darurat (Orang Tua / Wali)</label>
              <input id="profileEmgName" type="text" name="emergency_contact_name" maxlength="120" value="{{ old('emergency_contact_name', $me->emergency_contact_name) }}" placeholder="Nama & hubungan, mis. Budi (Ayah)" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label" for="profileEmgPhone">No. HP Kontak Darurat</label>
              <input id="profileEmgPhone" type="tel" name="emergency_contact_phone" maxlength="32" value="{{ old('emergency_contact_phone', $me->emergency_contact_phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
            </div>
          </div>

          <div class="db-grid-2">
            <div class="db-field">
              <label class="db-label" for="profileSupName">Dosen / Guru Pembimbing</label>
              <input id="profileSupName" type="text" name="supervisor_name" maxlength="120" value="{{ old('supervisor_name', $me->supervisor_name) }}" placeholder="Nama dosen/guru dari kampus/sekolah" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label" for="profileSupContact">Kontak Dosen / Guru (WA / Email)</label>
              <input id="profileSupContact" type="text" name="supervisor_contact" maxlength="120" value="{{ old('supervisor_contact', $me->supervisor_contact) }}" placeholder="0813-xxxx-xxxx atau email" class="db-input">
            </div>
          </div>
        @else
          <div class="{{ $user->mentorProfile ? 'db-grid-2' : '' }}">
            <div class="db-field">
              <label class="db-label" for="profilePhone">No. WhatsApp / Telepon</label>
              <input id="profilePhone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
            </div>
            @if ($user->mentorProfile)
              <div class="db-field">
                <label class="db-label" for="profilePosition">Jabatan</label>
                <input id="profilePosition" type="text" name="position" maxlength="120" value="{{ old('position', $user->mentorProfile->position) }}" placeholder="Contoh: Pranata Komputer Ahli Muda" class="db-input">
              </div>
            @endif
          </div>

          @if ($user->mentorProfile)
            <div class="db-grid-2">
              <div class="db-field">
                <label class="db-label" for="profileLastEdu">Pendidikan Terakhir</label>
                <input id="profileLastEdu" type="text" name="last_education" maxlength="150" value="{{ old('last_education', $user->mentorProfile->last_education) }}" placeholder="Contoh: D4 Komputasi Statistik — Polstat STIS" class="db-input">
              </div>
              <div class="db-field">
                <label class="db-label" for="profileExpertise">Bidang Keahlian (pisahkan koma)</label>
                <input id="profileExpertise" type="text" name="expertise_raw" maxlength="255" value="{{ old('expertise_raw', implode(', ', $user->mentorProfile->expertise_tags ?? [])) }}" placeholder="Contoh: Statistika Sosial, Susenas" class="db-input">
              </div>
            </div>
          @endif
        @endif

        @unless ($isLockedIntern)
          <div style="display:flex;justify-content:flex-end;padding-top:4px;">
            <button type="submit" class="db-btn db-btn--primary">Simpan Data Diri</button>
          </div>
        @endunless
      </form>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Email & Kata Sandi</h2>
        <div class="db-card__sub">
          @if ($user->must_change_password)
            Anda masih menggunakan kata sandi default. Wajib masukkan kata sandi baru minimal 8 karakter.
          @else
            Email dipakai untuk masuk. Setiap perubahan di sini wajib dikonfirmasi dengan kata sandi saat ini.
          @endif
        </div>
      </div>
    </div>
    <div class="db-card__body">
      @if ($isLockedIntern)
        <div style="font-size:13px;color:var(--u-muted);">Akun alumni dalam mode baca (arsip). Email dan kata sandi tidak dapat diubah lagi.</div>
      @else
      <form action="{{ route('dashboard.credentials.update') }}" method="POST" style="display:grid;gap:16px;">
        @csrf
        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label" for="credEmail">Alamat Email</label>
            <input id="credEmail" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label" for="pwCurrent">Kata Sandi Saat Ini</label>
            <input id="pwCurrent" type="password" name="current_password" required autocomplete="current-password" class="db-input">
          </div>
        </div>
        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label" for="pwNew">Kata Sandi Baru {{ $user->must_change_password ? '(wajib)' : '(kosongkan jika tidak diganti)' }}</label>
            <input id="pwNew" type="password" name="new_password" minlength="8" @required($user->must_change_password) autocomplete="new-password" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label" for="pwConfirm">Ulangi Kata Sandi Baru</label>
            <input id="pwConfirm" type="password" name="new_password_confirmation" minlength="8" @required($user->must_change_password) autocomplete="new-password" class="db-input">
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="db-btn db-btn--primary">Simpan Email & Kata Sandi</button>
        </div>
      </form>
      @endif
    </div>
  </div>
</div>
