<div style="display:grid;gap:20px;max-width:720px;">
  <div class="db-page-head">
    <div>
      <h1>Akun Saya</h1>
      <p>Lengkapi data diri, nomor WhatsApp, serta email dan kata sandi untuk masuk.</p>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Data Diri</h2>
        <div class="db-card__sub">Identitas dan kontak yang tampil di PRISMA</div>
      </div>
      <span class="ui-chip">{{ $roleLabel }}</span>
    </div>
    <div class="db-card__body">
      <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data" style="display:grid;gap:16px;">
        @csrf
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:14px;padding:12px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
          @if ($myPhoto)
            <img src="{{ $myPhoto }}" alt="Foto {{ $user->name }}" style="width:56px;height:56px;border-radius:12px;object-fit:cover;border:1px solid var(--u-line);">
          @else
            <span class="ui-avatar" style="width:56px;height:56px;font-size:18px;border-radius:12px;">{{ $initials }}</span>
          @endif
          <div style="flex:1;min-width:160px;">
            <div style="font-size:13.5px;font-weight:500;">{{ $user->name }}</div>
            <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">
              @if ($user->isIntern() && $user->internProfile)
                NIM {{ $me->nim_nisn }} · {{ $me->institution?->canonical_name }}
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
          <label class="db-label" for="profileName">Nama Lengkap</label>
          <input id="profileName" type="text" name="name" value="{{ old('name', $user->name) }}" required class="db-input">
        </div>

        <div class="{{ $user->isIntern() ? 'db-grid-3' : 'db-grid-2' }}">
          <div class="db-field">
            <label class="db-label" for="profilePhone">No. WhatsApp / Telepon</label>
            <input id="profilePhone" type="text" name="phone" value="{{ old('phone', $me->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label" for="profileGender">Jenis Kelamin</label>
            <select id="profileGender" name="gender" class="db-select">
              <option value="">-- Pilih --</option>
              <option value="L" {{ $me->gender === 'L' ? 'selected' : '' }}>Laki-laki (L)</option>
              <option value="P" {{ $me->gender === 'P' ? 'selected' : '' }}>Perempuan (P)</option>
            </select>
          </div>
          @if ($user->isIntern())
            <div class="db-field">
              <label class="db-label" for="profileSemester">Semester / Kelas</label>
              <input id="profileSemester" type="number" name="semester" min="1" max="14" value="{{ old('semester', $me->semester) }}" placeholder="6" class="db-input">
            </div>
          @endif
        </div>

        <div class="db-field">
          <label class="db-label" for="profileAddress">Alamat Domisili</label>
          <input id="profileAddress" type="text" name="address" value="{{ old('address', $me->address) }}" placeholder="Alamat tempat tinggal saat ini..." class="db-input">
        </div>

        <div class="db-field">
          <label class="db-label" for="profileBio">Bio & Fokus Keahlian</label>
          <textarea id="profileBio" name="bio" rows="3" placeholder="Ringkasan peran, minat, atau keahlian..." class="db-textarea">{{ old('bio', $me->bio) }}</textarea>
        </div>

        <div style="display:flex;justify-content:flex-end;padding-top:4px;">
          <button type="submit" class="db-btn db-btn--primary">Simpan Data Diri</button>
        </div>
      </form>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Email & Kata Sandi</h2>
        <div class="db-card__sub">Email dipakai untuk masuk. Setiap perubahan di sini wajib dikonfirmasi dengan kata sandi saat ini.</div>
      </div>
    </div>
    <div class="db-card__body">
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
            <label class="db-label" for="pwNew">Kata Sandi Baru (kosongkan jika tidak diganti)</label>
            <input id="pwNew" type="password" name="new_password" minlength="8" autocomplete="new-password" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label" for="pwConfirm">Ulangi Kata Sandi Baru</label>
            <input id="pwConfirm" type="password" name="new_password_confirmation" minlength="8" autocomplete="new-password" class="db-input">
          </div>
        </div>
        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="db-btn db-btn--primary">Simpan Email & Kata Sandi</button>
        </div>
      </form>
    </div>
  </div>
</div>
