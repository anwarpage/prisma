@php
  $canViewOfficeSettings = $canViewOfficeSettings ?? $user->canViewAllOfficeData();
  $canManageOfficeSettings = $user->isOperationalManager();
  $allowedSections = $canViewOfficeSettings
      ? ['appearance', 'workspace', 'security', 'office']
      : ['appearance', 'workspace', 'security'];
  $settingsSection = in_array($settingsSection ?? request()->query('section'), $allowedSections, true)
      ? ($settingsSection ?? request()->query('section'))
      : 'appearance';

  $prefs = $user->preferencesMap();
  $quotaLeft = max(0, $officeQuota - $officeActiveCount);
  $quotaPct = $officeQuota > 0 ? min(100, (int) round(($officeActiveCount / $officeQuota) * 100)) : 0;
  $activeDivCount = ($activeDivisions ?? collect())->count();
  $sessionsList = $activeSessions ?? collect();
  $otherSessionCount = $sessionsList->where('is_current', false)->count();
@endphp

<div class="db-settings-wrap">
  <div class="db-settings-head">
    <div class="db-page-head" style="margin:0;">
      <div>
        <h1>Pengaturan</h1>
        <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
          @if ($canViewOfficeSettings)
            Kelola preferensi tampilan realtime, ruang kerja, sesi perangkat, serta kuota kantor &amp; master divisi BPS.
          @else
            Sesuaikan tampilan antarmuka, perilaku ruang kerja, dan sesi perangkat aktif akun PRISMA Anda.
          @endif
        </div>
      </div>
    </div>

    <div
      id="settingsAutoSavePill"
      class="db-settings-save-pill"
      data-state="idle"
      role="status"
      aria-live="polite"
      @if ($isLockedIntern) hidden @endif
    >
      <span class="db-settings-save-pill__dot" aria-hidden="true"></span>
      <span id="settingsAutoSaveText">Perubahan disimpan otomatis</span>
    </div>
  </div>

  <div class="db-settings-shell">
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

        <a
          href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'workspace']) }}"
          class="db-settings-nav__item {{ $settingsSection === 'workspace' ? 'is-active' : '' }}"
          @if ($settingsSection === 'workspace') aria-current="page" @endif
        >
          <x-ui.icon name="sliders-horizontal" size="16" />
          <span>Ruang Kerja</span>
        </a>

        <a
          href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'security']) }}"
          class="db-settings-nav__item {{ $settingsSection === 'security' ? 'is-active' : '' }}"
          @if ($settingsSection === 'security') aria-current="page" @endif
        >
          <x-ui.icon name="shield-check" size="16" />
          <span>Keamanan &amp; Sesi</span>
          @if ($sessionsList->count() > 1)
            <span class="db-settings-nav__count">{{ $sessionsList->count() }}</span>
          @endif
        </a>
      </div>

      @if ($canViewOfficeSettings)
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
      @endif
    </aside>

    <div class="db-settings-panel" data-prisma-swap="body">
      {{-- ===================================================================== --}}
      {{-- SECTION 1: TAMPILAN (REALTIME AUTO-SAVE)                              --}}
      {{-- ===================================================================== --}}
      @if ($settingsSection === 'appearance')
        @if ($isLockedIntern)
          <div class="db-banner db-banner--warn" role="status">
            <span>Akun alumni berada dalam mode baca (arsip) sehingga perubahan pengaturan dinonaktifkan.</span>
          </div>
        @endif

        <!-- Mode Warna (Visual Preview Cards) -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Mode Warna</h2>
              <div class="db-card__sub">Pilih tema antarmuka — diterapkan seketika dan tersimpan otomatis untuk akun Anda</div>
            </div>
          </div>
          <div class="db-card__body">
            @php
              $themeCards = [
                  'light' => ['title' => 'Terang', 'sub' => 'Kontras bersih untuk ruang terang'],
                  'dark' => ['title' => 'Gelap', 'sub' => 'Nyaman untuk kerja malam & rendah silau'],
                  'system' => ['title' => 'Ikuti Perangkat', 'sub' => 'Otomatis sinkron dengan tema sistem'],
              ];
            @endphp
            <div class="db-theme-grid" role="radiogroup" aria-label="Mode warna antarmuka">
              @foreach ($themeCards as $themeKey => $themeMeta)
                @php $isSelectedTheme = $user->theme === $themeKey; @endphp
                <button
                  type="button"
                  class="db-theme-card {{ $isSelectedTheme ? 'is-active' : '' }}"
                  data-setting-group="theme"
                  data-setting-value="{{ $themeKey }}"
                  role="radio"
                  aria-checked="{{ $isSelectedTheme ? 'true' : 'false' }}"
                  @disabled($isLockedIntern)
                  onclick="updatePrismaSetting({ theme: '{{ $themeKey }}' })"
                >
                  @if ($themeKey === 'system')
                    <div class="db-theme-preview db-theme-preview--system" aria-hidden="true">
                      <div class="db-theme-preview__half">
                        <div class="db-theme-preview__rail">
                          <span class="db-theme-preview__dot"></span>
                          <span class="db-theme-preview__nav is-accent"></span>
                          <span class="db-theme-preview__nav"></span>
                          <span class="db-theme-preview__nav"></span>
                        </div>
                        <div class="db-theme-preview__body">
                          <span class="db-theme-preview__top"></span>
                          <div class="db-theme-preview__card">
                            <span class="db-theme-preview__line db-theme-preview__line--short"></span>
                            <span class="db-theme-preview__line"></span>
                          </div>
                        </div>
                      </div>
                      <div class="db-theme-preview__half db-theme-preview__half--dark">
                        <div class="db-theme-preview__rail">
                          <span class="db-theme-preview__dot"></span>
                          <span class="db-theme-preview__nav is-accent"></span>
                          <span class="db-theme-preview__nav"></span>
                          <span class="db-theme-preview__nav"></span>
                        </div>
                        <div class="db-theme-preview__body">
                          <span class="db-theme-preview__top"></span>
                          <div class="db-theme-preview__card">
                            <span class="db-theme-preview__line db-theme-preview__line--short"></span>
                            <span class="db-theme-preview__line"></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  @else
                    <div class="db-theme-preview {{ $themeKey === 'dark' ? 'db-theme-preview--dark' : '' }}" aria-hidden="true">
                      <div class="db-theme-preview__rail">
                        <span class="db-theme-preview__dot"></span>
                        <span class="db-theme-preview__nav is-accent"></span>
                        <span class="db-theme-preview__nav"></span>
                        <span class="db-theme-preview__nav"></span>
                      </div>
                      <div class="db-theme-preview__body">
                        <span class="db-theme-preview__top"></span>
                        <div class="db-theme-preview__card">
                          <span class="db-theme-preview__line db-theme-preview__line--short"></span>
                          <span class="db-theme-preview__line"></span>
                        </div>
                      </div>
                    </div>
                  @endif

                  <div class="db-theme-card__meta">
                    <div>
                      <div class="db-theme-card__title">{{ $themeMeta['title'] }}</div>
                      <div class="db-theme-card__sub">{{ $themeMeta['sub'] }}</div>
                    </div>
                    <span class="db-theme-card__check" aria-hidden="true">
                      <x-ui.icon name="check" size="12" />
                    </span>
                  </div>
                </button>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Ukuran Teks + Pratinjau Langsung -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Skala Ukuran Teks</h2>
              <div class="db-card__sub">Atur keterbacaan seluruh antarmuka secara langsung tanpa muat ulang halaman</div>
            </div>
          </div>
          <div class="db-card__body" style="display:grid;gap:14px;">
            @php
              $fontScales = [
                  'normal' => ['label' => 'Normal', 'pct' => '100%', 'glyphSize' => '15px'],
                  'large' => ['label' => 'Besar', 'pct' => '108%', 'glyphSize' => '18px'],
                  'xlarge' => ['label' => 'Lebih Besar', 'pct' => '116%', 'glyphSize' => '21px'],
              ];
            @endphp
            <div class="db-scale-grid" role="radiogroup" aria-label="Skala ukuran teks">
              @foreach ($fontScales as $scaleKey => $scaleMeta)
                @php $isSelectedScale = $user->font_scale === $scaleKey; @endphp
                <button
                  type="button"
                  class="db-scale-btn {{ $isSelectedScale ? 'is-active' : '' }}"
                  data-setting-group="font_scale"
                  data-setting-value="{{ $scaleKey }}"
                  role="radio"
                  aria-checked="{{ $isSelectedScale ? 'true' : 'false' }}"
                  @disabled($isLockedIntern)
                  onclick="updatePrismaSetting({ font_scale: '{{ $scaleKey }}' })"
                >
                  <div>
                    <div class="db-scale-btn__label">{{ $scaleMeta['label'] }}</div>
                    <div class="db-scale-btn__pct">{{ $scaleMeta['pct'] }}</div>
                  </div>
                  <span class="db-scale-btn__glyph" style="font-size:{{ $scaleMeta['glyphSize'] }};" aria-hidden="true">Aa</span>
                </button>
              @endforeach
            </div>

            <div class="db-type-preview" aria-label="Pratinjau langsung tampilan">
              <div style="min-width:0;flex:1;">
                <div class="db-type-preview__eyebrow">Pratinjau Langsung</div>
                <div class="db-type-preview__title">BPS Kabupaten Banjar · PRISMA v1.0</div>
                <div class="db-type-preview__desc">Skala teks, warna permukaan, dan kepadatan akan langsung menyesuaikan tampilan seluruh dashboard.</div>
              </div>
              <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <span class="ui-chip ui-chip--green">Aktif</span>
                <span class="ui-chip ui-chip--sky">14 Peserta</span>
                <span class="ui-chip" style="font-family:var(--font-mono);">98,4%</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Kenyamanan & Aksesibilitas -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Kenyamanan &amp; Aksesibilitas</h2>
              <div class="db-card__sub">Sesuaikan kerapatan ruang tabel, kartu, serta intensitas animasi antarmuka</div>
            </div>
          </div>
          <div class="db-settings-list">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Kepadatan Antarmuka</div>
                <div class="db-settings-row__desc">Mode Ringkas memadatkan jarak kartu dan baris tabel agar lebih banyak data terlihat di layar.</div>
              </div>
              <div class="db-settings-row__control">
                <div class="db-seg-inline" role="radiogroup" aria-label="Kepadatan antarmuka">
                  <button
                    type="button"
                    class="db-seg-inline__btn {{ ($prefs['density'] ?? 'comfortable') === 'comfortable' ? 'is-active' : '' }}"
                    data-setting-group="density"
                    data-setting-value="comfortable"
                    role="radio"
                    aria-checked="{{ ($prefs['density'] ?? 'comfortable') === 'comfortable' ? 'true' : 'false' }}"
                    @disabled($isLockedIntern)
                    onclick="updatePrismaSetting({ density: 'comfortable' })"
                  >Nyaman</button>
                  <button
                    type="button"
                    class="db-seg-inline__btn {{ ($prefs['density'] ?? 'comfortable') === 'compact' ? 'is-active' : '' }}"
                    data-setting-group="density"
                    data-setting-value="compact"
                    role="radio"
                    aria-checked="{{ ($prefs['density'] ?? 'comfortable') === 'compact' ? 'true' : 'false' }}"
                    @disabled($isLockedIntern)
                    onclick="updatePrismaSetting({ density: 'compact' })"
                  >Ringkas</button>
                </div>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Kurangi Animasi (Reduced Motion)</div>
                <div class="db-settings-row__desc">Nonaktifkan transisi dan animasi perpindahan agar navigasi terasa instan dan nyaman di perangkat berspesifikasi ringan.</div>
              </div>
              <div class="db-settings-row__control">
                <label class="db-switch" aria-label="Kurangi animasi">
                  <input
                    type="checkbox"
                    data-setting-toggle="reduced_motion"
                    @checked((bool) ($prefs['reduced_motion'] ?? false))
                    @disabled($isLockedIntern)
                    onchange="updatePrismaSetting({ reduced_motion: this.checked })"
                  >
                  <span class="db-switch__track"></span>
                </label>
              </div>
            </div>
          </div>
        </div>

      {{-- ===================================================================== --}}
      {{-- SECTION 2: RUANG KERJA & AKTIVITAS                                    --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'workspace')
        @if ($isLockedIntern)
          <div class="db-banner db-banner--warn" role="status">
            <span>Akun alumni berada dalam mode baca (arsip) sehingga perubahan preferensi ruang kerja dinonaktifkan.</span>
          </div>
        @endif

        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Navigasi &amp; Tampilan Data</h2>
              <div class="db-card__sub">Atur halaman awal saat masuk serta preferensi bawaan untuk daftar dan tabel</div>
            </div>
          </div>
          <div class="db-settings-list">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <label class="db-settings-row__title" for="prefDefaultTab">Halaman Awal Saat Masuk</label>
                <div class="db-settings-row__desc">Menu yang langsung dibuka ketika Anda mengakses PRISMA tanpa parameter tab khusus.</div>
              </div>
              <div class="db-settings-row__control">
                <select
                  id="prefDefaultTab"
                  class="db-select"
                  style="min-width:200px;height:34px;"
                  data-setting-select="default_tab"
                  @disabled($isLockedIntern)
                  onchange="updatePrismaSetting({ default_tab: this.value })"
                >
                  @foreach (($defaultTabOptions ?? []) as $opt)
                    <option value="{{ $opt['id'] }}" @selected(($prefs['default_tab'] ?? 'overview') === $opt['id'])>
                      {{ $opt['label'] }}
                    </option>
                  @endforeach
                </select>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Tata Letak Default Direktori</div>
                <div class="db-settings-row__desc">Tampilan bawaan untuk daftar Peserta, Pembimbing, Proyek Akhir, dan Dokumen.</div>
              </div>
              <div class="db-settings-row__control">
                <div class="db-seg-inline" role="radiogroup" aria-label="Tata letak default direktori">
                  <button
                    type="button"
                    class="db-seg-inline__btn {{ ($prefs['default_view'] ?? 'list') === 'list' ? 'is-active' : '' }}"
                    data-setting-group="default_view"
                    data-setting-value="list"
                    role="radio"
                    aria-checked="{{ ($prefs['default_view'] ?? 'list') === 'list' ? 'true' : 'false' }}"
                    @disabled($isLockedIntern)
                    onclick="updatePrismaSetting({ default_view: 'list' })"
                  >
                    <x-ui.icon name="layout-list" size="14" />
                    <span>Tabel</span>
                  </button>
                  <button
                    type="button"
                    class="db-seg-inline__btn {{ ($prefs['default_view'] ?? 'list') === 'grid' ? 'is-active' : '' }}"
                    data-setting-group="default_view"
                    data-setting-value="grid"
                    role="radio"
                    aria-checked="{{ ($prefs['default_view'] ?? 'list') === 'grid' ? 'true' : 'false' }}"
                    @disabled($isLockedIntern)
                    onclick="updatePrismaSetting({ default_view: 'grid' })"
                  >
                    <x-ui.icon name="layout-grid" size="14" />
                    <span>Kartu</span>
                  </button>
                </div>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Jumlah Baris Tabel Default</div>
                <div class="db-settings-row__desc">Jumlah item yang ditampilkan per halaman pada direktori dan daftar riwayat.</div>
              </div>
              <div class="db-settings-row__control">
                <div class="db-seg-inline" role="radiogroup" aria-label="Jumlah baris per halaman">
                  @foreach ([12, 24, 48] as $perPageOpt)
                    <button
                      type="button"
                      class="db-seg-inline__btn {{ (int) ($prefs['default_per_page'] ?? 12) === $perPageOpt ? 'is-active' : '' }}"
                      data-setting-group="default_per_page"
                      data-setting-value="{{ $perPageOpt }}"
                      role="radio"
                      aria-checked="{{ (int) ($prefs['default_per_page'] ?? 12) === $perPageOpt ? 'true' : 'false' }}"
                      @disabled($isLockedIntern)
                      onclick="updatePrismaSetting({ default_per_page: {{ $perPageOpt }} })"
                    >{{ $perPageOpt }}</button>
                  @endforeach
                </div>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Ciutkan Sidebar Secara Default</div>
                <div class="db-settings-row__desc">Tampilkan bilah navigasi kiri dalam mode ikon ringkas untuk memperluas area kerja desktop.</div>
              </div>
              <div class="db-settings-row__control">
                <label class="db-switch" aria-label="Ciutkan sidebar secara default">
                  <input
                    type="checkbox"
                    data-setting-toggle="sidebar_collapsed"
                    @checked((bool) ($prefs['sidebar_collapsed'] ?? false))
                    @disabled($isLockedIntern)
                    onchange="updatePrismaSetting({ sidebar_collapsed: this.checked })"
                  >
                  <span class="db-switch__track"></span>
                </label>
              </div>
            </div>
          </div>
        </div>

        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Pusat Aktivitas &amp; Notifikasi</h2>
              <div class="db-card__sub">Kendalikan cara kerja kotak masuk aktivitas dan penandaan status baca</div>
            </div>
          </div>
          <div class="db-settings-list">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Tampilan Default Aktivitas</div>
                <div class="db-settings-row__desc">Mode Otomatis membuka antrean tindak lanjut bila masih ada tugas, atau langsung ke riwayat bila sudah beres.</div>
              </div>
              <div class="db-settings-row__control">
                <div class="db-seg-inline" role="radiogroup" aria-label="Tampilan default aktivitas">
                  @foreach (['auto' => 'Otomatis', 'todos' => 'Tindak Lanjut', 'history' => 'Semua Riwayat'] as $actKey => $actLabel)
                    <button
                      type="button"
                      class="db-seg-inline__btn {{ ($prefs['activity_default_view'] ?? 'auto') === $actKey ? 'is-active' : '' }}"
                      data-setting-group="activity_default_view"
                      data-setting-value="{{ $actKey }}"
                      role="radio"
                      aria-checked="{{ ($prefs['activity_default_view'] ?? 'auto') === $actKey ? 'true' : 'false' }}"
                      @disabled($isLockedIntern)
                      onclick="updatePrismaSetting({ activity_default_view: '{{ $actKey }}' })"
                    >{{ $actLabel }}</button>
                  @endforeach
                </div>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Tandai Dibaca Otomatis Saat Dibuka</div>
                <div class="db-settings-row__desc">Otomatis ubah status notifikasi menjadi sudah dibaca begitu Anda membuka jendela detail aktivitasnya.</div>
              </div>
              <div class="db-settings-row__control">
                <label class="db-switch" aria-label="Tandai dibaca otomatis">
                  <input
                    type="checkbox"
                    data-setting-toggle="activity_auto_read"
                    @checked((bool) ($prefs['activity_auto_read'] ?? true))
                    @disabled($isLockedIntern)
                    onchange="updatePrismaSetting({ activity_auto_read: this.checked })"
                  >
                  <span class="db-switch__track"></span>
                </label>
              </div>
            </div>
          </div>
        </div>

        @unless ($isLockedIntern)
          <div class="db-card">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Kembalikan Preferensi ke Bawaan</div>
                <div class="db-settings-row__desc">Atur ulang mode warna, ukuran teks, kepadatan tampilan, serta preferensi ruang kerja ke setelan awal PRISMA.</div>
              </div>
              <div class="db-settings-row__control">
                <button type="button" class="db-btn db-btn--sm" onclick="resetPrismaPreferences()">
                  <x-ui.icon name="rotate-ccw" size="14" />
                  <span>Reset Preferensi</span>
                </button>
              </div>
            </div>
          </div>
        @endunless

      {{-- ===================================================================== --}}
      {{-- SECTION 3: KEAMANAN & SESI PERANGKAT                                  --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'security')
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Kredensial &amp; Akses Akun</h2>
              <div class="db-card__sub">Ringkasan keamanan masuk untuk akun {{ $user->email }}</div>
            </div>
            <button type="button" class="db-btn db-btn--sm" onclick="switchTab('profile', 'Akun Saya')">
              <x-ui.icon name="key-round" size="14" />
              <span>Ubah Email &amp; Sandi</span>
            </button>
          </div>
          <div class="db-settings-list">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Status Kata Sandi</div>
                <div class="db-settings-row__desc">
                  {{ $user->must_change_password ? 'Masih menggunakan kata sandi default — segera ganti demi keamanan akun.' : 'Kata sandi kustom aktif dan dilindungi enkripsi.' }}
                </div>
              </div>
              <div class="db-settings-row__control">
                <span class="ui-chip {{ $user->must_change_password ? 'ui-chip--warn' : 'ui-chip--ok' }}">
                  {{ $user->must_change_password ? 'Perlu Diganti' : 'Aman' }}
                </span>
              </div>
            </div>

            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Masuk Terakhir</div>
                <div class="db-settings-row__desc">Waktu tercatat saat akun Anda terakhir melakukan autentikasi ke PRISMA.</div>
              </div>
              <div class="db-settings-row__control" style="font-size:13px;font-weight:500;color:var(--p-heading);font-variant-numeric:tabular-nums;">
                {{ $user->last_login_at ? $user->last_login_at->locale('id')->translatedFormat('d M Y, H:i') : 'Sesi aktif saat ini' }}
              </div>
            </div>
          </div>
        </div>

        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Sesi &amp; Perangkat Aktif</h2>
              <div class="db-card__sub">Pantau perangkat yang sedang masuk ke akun Anda dan akhiri sesi yang tidak dikenal</div>
            </div>
            @if (! $isLockedIntern && $otherSessionCount > 0)
              <form
                action="{{ route('dashboard.settings.sessions.revoke-others') }}"
                method="POST"
                onsubmit="return openConfirmModal(this, 'Akhiri seluruh {{ $otherSessionCount }} sesi pada perangkat lain? Perangkat Anda saat ini akan tetap masuk.', true)"
              >
                @csrf
                <button type="submit" class="db-btn db-btn--danger db-btn--sm">
                  <x-ui.icon name="log-out" size="14" />
                  <span>Keluar dari Perangkat Lain ({{ $otherSessionCount }})</span>
                </button>
              </form>
            @endif
          </div>

          <div class="db-session-list">
            @forelse ($sessionsList as $sess)
              <div class="db-session-row {{ $sess['is_current'] ? 'is-current' : '' }}">
                <div class="db-session-row__left">
                  <span class="db-session-icon" aria-hidden="true">
                    <x-ui.icon :name="$sess['device'] === 'mobile' ? 'smartphone' : 'laptop'" size="18" />
                  </span>
                  <div style="min-width:0;">
                    <div class="db-session-row__title">
                      <span>{{ $sess['browser'] }} · {{ $sess['platform'] }}</span>
                      @if ($sess['is_current'])
                        <span class="ui-chip ui-chip--green" style="font-size:11px;">Perangkat ini</span>
                      @endif
                    </div>
                    <div class="db-session-row__meta">
                      <span style="font-family:var(--font-mono);font-size:11.5px;">IP {{ $sess['ip_address'] }}</span>
                      <span>·</span>
                      <span title="{{ $sess['last_active_formatted'] }}">{{ $sess['is_current'] ? 'Aktif sekarang' : 'Aktif ' . $sess['last_active_human'] }}</span>
                    </div>
                  </div>
                </div>

                @if (! $sess['is_current'] && ! $isLockedIntern)
                  <form action="{{ route('dashboard.settings.sessions.destroy', $sess['id']) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="db-btn db-btn--sm">Akhiri Sesi</button>
                  </form>
                @endif
              </div>
            @empty
              <div class="db-empty">Tidak ada data sesi aktif yang tercatat.</div>
            @endforelse
          </div>
        </div>

      {{-- ===================================================================== --}}
      {{-- SECTION 4: KANTOR & DIVISI (ADMIN / SUPER ADMIN / KEPALA BPS)         --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'office' && $canViewOfficeSettings)
        <!-- 1. KUOTA KAPASITAS MAGANG KANTOR -->
        <div class="db-card" id="settingsQuotaCard" data-inbox-target="quota">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Kuota Kapasitas Magang Kantor</h2>
              <div class="db-card__sub">Batas maksimum kursi peserta aktif untuk seluruh kantor BPS Kabupaten Banjar</div>
            </div>
            <div style="display:flex;align-items:center;gap:6px;">
              @unless ($canManageOfficeSettings)
                <span class="ui-chip">Mode Baca</span>
              @endunless
              <span class="ui-chip {{ $quotaLeft === 0 ? 'ui-chip--warn' : 'ui-chip--ok' }}">
                {{ $quotaLeft === 0 ? 'Kuota Penuh' : 'Sisa ' . $quotaLeft . ' Kursi' }}
              </span>
            </div>
          </div>

          <div class="db-card__body" style="display:grid;gap:16px;">
            <div class="db-quota-summary">
              <div class="db-quota-kpi">
                <span class="db-quota-kpi__label">Peserta Aktif</span>
                <span class="db-quota-kpi__val">{{ $officeActiveCount }}</span>
              </div>
              <div class="db-quota-kpi">
                <span class="db-quota-kpi__label">Batas Kapasitas</span>
                <span class="db-quota-kpi__val">{{ $officeQuota }}</span>
              </div>
              <div class="db-quota-kpi">
                <span class="db-quota-kpi__label">Tingkat Okupansi</span>
                <span class="db-quota-kpi__val">{{ $quotaPct }}%</span>
              </div>
            </div>

            <div style="display:grid;gap:6px;">
              <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true">
                <span style="width:{{ $quotaPct }}%;"></span>
              </div>
              <div style="font-size:12px;color:var(--u-muted);">
                Terisi <strong>{{ $officeActiveCount }}</strong> dari <strong>{{ $officeQuota }}</strong> kursi aktif ({{ $quotaPct }}%).
              </div>
            </div>

            @if ($canManageOfficeSettings)
              <form action="{{ route('dashboard.office-quota.update') }}" method="POST" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:12px;padding-top:14px;border-top:1px solid var(--u-line-soft);">
                @csrf
                @method('PATCH')
                <input type="hidden" name="redirect_tab" value="settings">
                <input type="hidden" name="redirect_section" value="office">
                <div class="db-field" style="flex:1;min-width:180px;max-width:260px;">
                  <label class="db-label" for="settingsOfficeQuotaInput">Ubah Batas Kapasitas (1–500 kursi)</label>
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

          <div class="db-div-list">
            @forelse (($divisions ?? collect()) as $div)
              <div class="db-div-row" data-division-row="{{ $div->id }}">
                <div class="db-div-row__main">
                  <div class="db-div-row__info">
                    <div class="db-div-row__title-wrap">
                      <span class="db-div-row__name">{{ $div->name }}</span>
                      <span class="ui-chip {{ $div->is_active ? 'ui-chip--ok' : 'ui-chip--warn' }}" style="font-size:11px;">
                        {{ $div->is_active ? 'Aktif' : 'Diarsipkan' }}
                      </span>
                    </div>
                    @if ($div->description)
                      <div class="db-div-row__desc">{{ $div->description }}</div>
                    @endif
                    <div class="db-div-row__meta">
                      {{ $div->active_mentors_count ?? 0 }} pembimbing aktif · {{ $div->mentors_count ?? 0 }} total terdaftar
                    </div>
                  </div>

                  @if ($canManageOfficeSettings)
                    <div class="db-div-row__actions">
                      <button
                        type="button"
                        class="db-btn db-btn--sm"
                        onclick="toggleDivisionEditRow({{ $div->id }})"
                        aria-expanded="false"
                        data-div-edit-btn="{{ $div->id }}"
                      >
                        <x-ui.icon name="pencil" size="13" />
                        <span>Ubah</span>
                      </button>

                      <form action="{{ route('dashboard.divisions.toggle', $div) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="redirect_tab" value="settings">
                        <input type="hidden" name="redirect_section" value="office">
                        <button type="submit" class="db-btn db-btn--ghost db-btn--sm">{{ $div->is_active ? 'Arsipkan' : 'Aktifkan' }}</button>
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

                @if ($canManageOfficeSettings)
                  <form
                    action="{{ route('dashboard.divisions.update', $div) }}"
                    method="POST"
                    class="db-div-row__edit"
                    id="divEditForm-{{ $div->id }}"
                    hidden
                  >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="redirect_tab" value="settings">
                    <input type="hidden" name="redirect_section" value="office">
                    <input type="text" name="name" value="{{ $div->name }}" required minlength="2" maxlength="120" class="db-input" style="height:34px;font-size:13px;" aria-label="Nama divisi">
                    <input type="text" name="description" value="{{ $div->description }}" maxlength="255" placeholder="Keterangan ruang lingkup..." class="db-input" style="height:34px;font-size:12.5px;" aria-label="Deskripsi divisi">
                    <div style="display:flex;align-items:center;gap:6px;">
                      <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan</button>
                      <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleDivisionEditRow({{ $div->id }}, false)">Batal</button>
                    </div>
                  </form>
                @endif
              </div>
            @empty
              <div class="db-empty">Belum ada divisi terdaftar.</div>
            @endforelse
          </div>
        </div>
      @endif
    </div>
  </div>
</div>
