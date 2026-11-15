<div style="display:grid;gap:20px;max-width:720px;">
  <div class="db-page-head">
    <div>
      <h1>Pengaturan</h1>
      <p>Kelola informasi profil pengguna, kata sandi akses, dan preferensi ruang kerja Anda.</p>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Profil & Kredensial Sesi</h2>
        <div class="db-card__sub">Perbarui nama tampilan dan kata sandi akun Anda</div>
      </div>
      <span class="ui-chip">{{ $user->role }}</span>
    </div>
    <div class="db-card__body">
      <form action="{{ route('dashboard.profile.update') }}" method="POST" style="display:grid;gap:16px;">
        @csrf
        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Nama Lengkap</label>
            <input type="text" name="name" value="{{ $user->name }}" required class="db-input">
          </div>

          <div class="db-field">
            <label class="db-label">Alamat Email</label>
            <input type="email" value="{{ $user->email }}" disabled class="db-input" style="background:var(--u-fill);color:var(--u-muted);">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Hak Akses Sistem</label>
            <input type="text" value="{{ $user->role }}" disabled class="db-input" style="background:var(--u-fill);color:var(--u-muted);font-family:var(--font-mono);">
          </div>

          <div class="db-field">
            <label class="db-label">Kata Sandi Baru (Opsional)</label>
            <input type="password" name="new_password" placeholder="Kosongkan jika tidak diubah" class="db-input">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;padding-top:4px;">
          <button type="submit" class="db-btn db-btn--primary">Simpan Pengaturan</button>
        </div>
      </form>
    </div>
  </div>
</div>
