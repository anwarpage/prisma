<div style="display:grid;gap:20px;max-width:720px;">
  <div class="db-page-head">
    <h1>Pengaturan</h1>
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

  @if ($user->isOperationalManager())
    @php
      $quotaLeft = max(0, $officeQuota - $officeActiveCount);
      $quotaPct = $officeQuota > 0 ? min(100, round(($officeActiveCount / $officeQuota) * 100)) : 0;
    @endphp
    <div class="db-card" id="settingsQuotaCard" data-inbox-target="quota">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Kuota Kapasitas Magang Kantor</h2>
          <div class="db-card__sub">Batas kursi peserta aktif untuk seluruh kantor BPS Kabupaten Banjar</div>
        </div>
        <button type="button" class="db-btn db-btn--sm" onclick="openModal('modalOfficeQuota')">Atur Kuota</button>
      </div>
      <div class="db-card__body" style="display:grid;gap:10px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:13.5px;">
          <span>Terisi <strong>{{ $officeActiveCount }}</strong> dari <strong>{{ $officeQuota }}</strong> kursi aktif ({{ $quotaPct }}%)</span>
          <span class="ui-chip {{ $quotaLeft === 0 ? 'ui-chip--warn' : 'ui-chip--ok' }}">
            {{ $quotaLeft === 0 ? 'Kuota penuh' : 'Sisa ' . $quotaLeft . ' kursi' }}
          </span>
        </div>
        <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true">
          <span style="width:{{ $quotaPct }}%;"></span>
        </div>
      </div>
    </div>
  @endif
</div>
