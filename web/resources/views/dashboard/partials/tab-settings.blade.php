<div style="display:grid;gap:20px;max-width:720px;">
  <div class="db-page-head">
    <div>
      <h1>Pengaturan</h1>
      <p>Atur tampilan PRISMA. Pilihan ini tersimpan di akun Anda dan ikut ke perangkat mana pun Anda masuk.</p>
    </div>
  </div>

  <form action="{{ route('dashboard.settings.update') }}" method="POST" class="db-card">
    @csrf
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Tampilan</h2>
        <div class="db-card__sub">Mode warna dan ukuran teks</div>
      </div>
    </div>
    <div class="db-card__body" style="display:grid;gap:20px;">
      <fieldset class="db-choice">
        <legend class="db-label">Mode Warna</legend>
        @foreach (['light' => 'Terang', 'dark' => 'Gelap', 'system' => 'Ikuti perangkat'] as $value => $label)
          <label class="db-choice__opt">
            <input type="radio" name="theme" value="{{ $value }}" {{ $user->theme === $value ? 'checked' : '' }}>
            <span>{{ $label }}</span>
          </label>
        @endforeach
      </fieldset>

      <fieldset class="db-choice">
        <legend class="db-label">Ukuran Teks</legend>
        @foreach (['normal' => 'Normal', 'large' => 'Besar', 'xlarge' => 'Lebih besar'] as $value => $label)
          <label class="db-choice__opt">
            <input type="radio" name="font_scale" value="{{ $value }}" {{ $user->font_scale === $value ? 'checked' : '' }}>
            <span>{{ $label }}</span>
          </label>
        @endforeach
      </fieldset>

      @if ($isLockedIntern)
        <div style="font-size:13px;color:var(--u-muted);">Akun alumni dalam mode baca (arsip) dan tidak dapat mengubah pengaturan.</div>
      @else
        <div style="display:flex;justify-content:flex-end;">
          <button type="submit" class="db-btn db-btn--primary">Simpan Pengaturan</button>
        </div>
      @endif
    </div>
  </form>
</div>
