@php
  $canViewOfficeSettings = $canViewOfficeSettings ?? $user->canViewAllOfficeData();
  $canManageOfficeSettings = $user->isOperationalManager();
  $settingsSection = ($canViewOfficeSettings && ($settingsSection ?? request()->query('section')) === 'office')
      ? 'office'
      : 'appearance';

  $quotaLeft = max(0, $officeQuota - $officeActiveCount);
  $quotaPct = $officeQuota > 0 ? min(100, (int) round(($officeActiveCount / $officeQuota) * 100)) : 0;
  $activeDivCount = ($activeDivisions ?? collect())->count();
@endphp

<div style="display:grid;gap:20px;max-width:{{ $canViewOfficeSettings ? '1040px' : '740px' }};">
  <div class="db-page-head">
    <div>
      <h1>Pengaturan</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($canViewOfficeSettings)
          Kelola preferensi tampilan pribadi serta konfigurasi kuota kantor dan master divisi penempatan BPS.
        @else
          Sesuaikan mode warna dan ukuran teks antarmuka PRISMA untuk akun Anda.
        @endif
      </div>
    </div>
  </div>

  <div class="{{ $canViewOfficeSettings ? 'db-settings-shell' : '' }}">
    @if ($canViewOfficeSettings)
      <aside class="db-settings-nav" aria-label="Kategori pengaturan">
        <div class="db-settings-nav__group">
          <div class="db-settings-nav__label">Preferensi Akun</div>
          <a
            href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'appearance']) }}"
            class="db-settings-nav__item {{ $settingsSection === 'appearance' ? 'is-active' : '' }}"
            @if ($settingsSection === 'appearance') aria-current="page" @endif
          >
            <x-ui.icon name="palette" size="16" />
            <span>Tampilan</span>
          </a>
        </div>

        <div class="db-settings-nav__group">
          <div class="db-settings-nav__label">Organisasi &amp; Kantor</div>
          <a
            href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'office']) }}"
            class="db-settings-nav__item {{ $settingsSection === 'office' ? 'is-active' : '' }}"
            @if ($settingsSection === 'office') aria-current="page" @endif
          >
            <x-ui.icon name="building-2" size="16" />
            <span>Kantor &amp; Divisi</span>
            <span class="db-settings-nav__count">{{ $activeDivCount }}</span>
          </a>
        </div>
      </aside>
    @endif

    <div class="db-settings-panel" data-prisma-swap="body">
      @if ($settingsSection === 'appearance')
        <form action="{{ route('dashboard.settings.update') }}" method="POST" class="db-card">
          @csrf
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Tampilan Antarmuka</h2>
              <div class="db-card__sub">Mode warna dan skala ukuran teks yang diterapkan khusus untuk akun Anda</div>
            </div>
          </div>
          <div class="db-card__body" style="display:grid;gap:22px;">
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
              <div style="display:flex;justify-content:flex-end;padding-top:8px;border-top:1px solid var(--u-line-soft);">
                <button type="submit" class="db-btn db-btn--primary">Simpan Pengaturan</button>
              </div>
            @endif
          </div>
        </form>
      @elseif ($settingsSection === 'office' && $canViewOfficeSettings)
        <!-- 1. KUOTA KAPASITAS MAGANG KANTOR -->
        <div class="db-card" id="settingsQuotaCard" data-inbox-target="quota">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Kuota Kapasitas Magang Kantor</h2>
              <div class="db-card__sub">Batas maksimum kursi peserta aktif untuk seluruh kantor BPS Kabupaten Banjar</div>
            </div>
            @unless ($canManageOfficeSettings)
              <span class="ui-chip">Mode Baca</span>
            @endunless
          </div>
          <div class="db-card__body" style="display:grid;gap:14px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:13.5px;">
              <span>Terisi <strong>{{ $officeActiveCount }}</strong> dari <strong>{{ $officeQuota }}</strong> kursi aktif ({{ $quotaPct }}%)</span>
              <span class="ui-chip {{ $quotaLeft === 0 ? 'ui-chip--warn' : 'ui-chip--ok' }}">
                <span class="ui-dot"></span>{{ $quotaLeft === 0 ? 'Kuota penuh' : 'Sisa ' . $quotaLeft . ' kursi' }}
              </span>
            </div>
            <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true">
              <span style="width:{{ $quotaPct }}%;"></span>
            </div>

            @if ($canManageOfficeSettings)
              <form action="{{ route('dashboard.office-quota.update') }}" method="POST" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;padding-top:12px;border-top:1px solid var(--u-line-soft);">
                @csrf
                @method('PATCH')
                <input type="hidden" name="redirect_tab" value="settings">
                <input type="hidden" name="redirect_section" value="office">
                <div class="db-field" style="flex:1;min-width:180px;max-width:260px;">
                  <label class="db-label" for="settingsOfficeQuotaInput">Batas Kapasitas (1–500 kursi)</label>
                  <input id="settingsOfficeQuotaInput" type="number" name="office_quota" min="1" max="500" required value="{{ $officeQuota }}" class="db-input">
                </div>
                <button type="submit" class="db-btn db-btn--primary">Simpan Kuota</button>
              </form>
            @endif
          </div>
        </div>

        <!-- 2. MASTER DIVISI / FUNGSI PENEMPATAN -->
        <div class="db-card" id="settingsDivisionsCard">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Master Divisi / Fungsi Penempatan</h2>
              <div class="db-card__sub">Daftar tim kerja/fungsi BPS untuk penempatan pembimbing dan pengelompokan peserta magang</div>
            </div>
            <span class="ui-chip ui-chip--sky">{{ $activeDivCount }} aktif · {{ ($divisions ?? collect())->count() }} total</span>
          </div>

          <div class="db-card__body" style="display:grid;gap:16px;">
            @if ($canManageOfficeSettings)
              <form action="{{ route('dashboard.divisions.store') }}" method="POST" class="db-settings-div-add">
                @csrf
                <input type="hidden" name="redirect_tab" value="settings">
                <input type="hidden" name="redirect_section" value="office">
                <div class="db-field">
                  <label class="db-label" for="newDivisionName">Nama Divisi / Fungsi Baru</label>
                  <input id="newDivisionName" type="text" name="name" required minlength="2" maxlength="120" placeholder="Contoh: Tim Sensus Ekonomi" class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="newDivisionDesc">Keterangan Singkat (Opsional)</label>
                  <input id="newDivisionDesc" type="text" name="description" maxlength="255" placeholder="Ruang lingkup kegiatan magang..." class="db-input">
                </div>
                <button type="submit" class="db-btn db-btn--primary" style="height:36px;">
                  <x-ui.icon name="plus" size="15" />
                  <span>Tambah Divisi</span>
                </button>
              </form>
            @endif

            <div style="display:grid;gap:10px;">
              @forelse (($divisions ?? collect()) as $div)
                <div class="db-settings-div-row">
                  @if ($canManageOfficeSettings)
                    <form action="{{ route('dashboard.divisions.update', $div) }}" method="POST" style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="redirect_tab" value="settings">
                      <input type="hidden" name="redirect_section" value="office">
                      <input type="text" name="name" value="{{ $div->name }}" required minlength="2" maxlength="120" class="db-input" style="flex:1;min-width:170px;height:34px;font-size:13px;font-weight:500;" aria-label="Nama divisi">
                      <input type="text" name="description" value="{{ $div->description }}" maxlength="255" placeholder="Keterangan ruang lingkup..." class="db-input" style="flex:1.5;min-width:200px;height:34px;font-size:12.5px;" aria-label="Deskripsi divisi">
                      <button type="submit" class="db-btn db-btn--sm">Simpan</button>
                    </form>
                  @else
                    <div>
                      <div style="font-size:13.5px;font-weight:600;color:var(--p-heading);">{{ $div->name }}</div>
                      @if ($div->description)
                        <div style="font-size:12.5px;color:var(--u-muted);margin-top:2px;">{{ $div->description }}</div>
                      @endif
                    </div>
                  @endif

                  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12px;color:var(--u-muted);">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                      <span class="ui-chip {{ $div->is_active ? 'ui-chip--ok' : 'ui-chip--warn' }}" style="font-size:11px;">
                        <span class="ui-dot"></span>{{ $div->is_active ? 'Aktif' : 'Diarsipkan' }}
                      </span>
                      <span>{{ $div->active_mentors_count ?? 0 }} pembimbing aktif · {{ $div->mentors_count ?? 0 }} total</span>
                    </div>

                    @if ($canManageOfficeSettings)
                      <div style="display:flex;align-items:center;gap:6px;">
                        <form action="{{ route('dashboard.divisions.toggle', $div) }}" method="POST">
                          @csrf
                          @method('PATCH')
                          <input type="hidden" name="redirect_tab" value="settings">
                          <input type="hidden" name="redirect_section" value="office">
                          <button type="submit" class="db-btn db-btn--sm">{{ $div->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
                        </form>
                        @if (($div->mentors_count ?? 0) === 0)
                          <form action="{{ route('dashboard.divisions.destroy', $div) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus permanen divisi "' . $div->name . '"?') }}, true)">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="redirect_tab" value="settings">
                            <input type="hidden" name="redirect_section" value="office">
                            <button type="submit" class="db-btn db-btn--danger db-btn--sm">Hapus</button>
                          </form>
                        @endif
                      </div>
                    @endif
                  </div>
                </div>
              @empty
                <div class="db-empty">Belum ada divisi terdaftar.</div>
              @endforelse
            </div>
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
