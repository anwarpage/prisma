@php
  use App\Http\Controllers\AcademicMasterController;
  use App\Models\AppSetting;
  use App\Support\DashboardWidgetRegistry;

  $canViewOfficeSettings = $canViewOfficeSettings ?? $user->canViewAllOfficeData();
  $canManageOfficeSettings = $user->isOperationalManager();
  $allowedSections = $canViewOfficeSettings
      ? ['appearance', 'workspace', 'analytics', 'security', 'office', 'policy', 'pdf', 'academic']
      : ['appearance', 'workspace', 'analytics', 'security'];
  $settingsSection = in_array($settingsSection ?? request()->query('section'), $allowedSections, true)
      ? ($settingsSection ?? request()->query('section'))
      : 'appearance';

  $prefs = $user->preferencesMap();
  $resolvedWidgets = $widgetPrefs ?? $user->widgetPreferences();
  $currentWidgetPreset = $activeWidgetPreset ?? $user->activeWidgetPreset();
  $resolvedWidgetCatalog = ! empty($widgetCatalog)
      ? $widgetCatalog
      : DashboardWidgetRegistry::groupedCatalogForRole($user->role, $resolvedWidgets);
  $quotaLeft = max(0, $officeQuota - $officeActiveCount);
  $quotaPct = $officeQuota > 0 ? min(100, (int) round(($officeActiveCount / $officeQuota) * 100)) : 0;
  $activeDivCount = ($activeDivisions ?? collect())->count();
  $sessionsList = $activeSessions ?? collect();
  $otherSessionCount = $sessionsList->where('is_current', false)->count();

  $policies = $internshipPolicies ?? AppSetting::internshipPolicies();
  $pdfConf = $pdfIdentity ?? AppSetting::pdfIdentity();
  $acadInstitutions = $settingsInstitutions ?? collect();
  $acadMajors = $settingsMajors ?? collect();
  $acadSub = ($academicSub ?? request()->query('academic_sub')) === 'majors' ? 'majors' : 'institutions';
  $instTypeLabels = AcademicMasterController::INSTITUTION_TYPES;
  $majorCatLabels = AcademicMasterController::MAJOR_CATEGORIES;
  $isPersonalSection = in_array($settingsSection, ['appearance', 'workspace', 'analytics'], true);
@endphp

<div class="db-settings-wrap">
  <div class="db-settings-head">
    <div class="db-page-head" style="margin:0;">
      <div>
        <h1>Pengaturan</h1>
        <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
          @if ($canViewOfficeSettings)
            Kelola preferensi pribadi realtime, kebijakan magang &amp; evaluasi, kop dokumen PDF, serta master data kantor BPS.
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
      @if ($isLockedIntern || ! $isPersonalSection) hidden @endif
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
          href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'analytics']) }}"
          class="db-settings-nav__item {{ $settingsSection === 'analytics' ? 'is-active' : '' }}"
          @if ($settingsSection === 'analytics') aria-current="page" @endif
        >
          <x-ui.icon name="bar-chart-3" size="16" />
          <span>Ringkasan &amp; Grafik</span>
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

          <a
            href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'policy']) }}"
            class="db-settings-nav__item {{ $settingsSection === 'policy' ? 'is-active' : '' }}"
            @if ($settingsSection === 'policy') aria-current="page" @endif
          >
            <x-ui.icon name="calendar-clock" size="16" />
            <span>Kebijakan Magang</span>
          </a>

          <a
            href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'pdf']) }}"
            class="db-settings-nav__item {{ $settingsSection === 'pdf' ? 'is-active' : '' }}"
            @if ($settingsSection === 'pdf') aria-current="page" @endif
          >
            <x-ui.icon name="file-text" size="16" />
            <span>Identitas &amp; Kop PDF</span>
          </a>

          <a
            href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'academic']) }}"
            class="db-settings-nav__item {{ $settingsSection === 'academic' ? 'is-active' : '' }}"
            @if ($settingsSection === 'academic') aria-current="page" @endif
          >
            <x-ui.icon name="graduation-cap" size="16" />
            <span>Master Akademik</span>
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

        <!-- Skala Ukuran Teks (Line Slider) + Kombinasi Font + Pratinjau Langsung -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Skala Ukuran Teks</h2>
              <div class="db-card__sub">Geser bilah untuk mengatur skala seluruh antarmuka secara langsung tanpa muat ulang halaman</div>
            </div>
            @php
              $scaleSteps = [
                  ['key' => 'small', 'label' => 'Ringkas', 'pct' => '92%'],
                  ['key' => 'normal', 'label' => 'Normal', 'pct' => '100%'],
                  ['key' => 'large', 'label' => 'Besar', 'pct' => '108%'],
                  ['key' => 'xlarge', 'label' => 'Lebih Besar', 'pct' => '116%'],
              ];
              $currentScaleIdx = collect($scaleSteps)->search(fn ($s) => $s['key'] === $user->font_scale);
              if ($currentScaleIdx === false) {
                  $currentScaleIdx = 1;
              }
              $currentScaleMeta = $scaleSteps[$currentScaleIdx];
              $sliderPct = round(($currentScaleIdx / (count($scaleSteps) - 1)) * 100, 2);
            @endphp
            <span id="fontScaleCurrentChip" class="ui-chip ui-chip--sky" style="font-family:var(--font-mono);">
              {{ $currentScaleMeta['label'] }} · {{ $currentScaleMeta['pct'] }}
            </span>
          </div>
          <div class="db-card__body" style="display:grid;gap:16px;">
            <div class="db-scale-slider-wrap">
              <div class="db-scale-slider-bar">
                <span class="db-scale-slider-cap db-scale-slider-cap--sm" aria-hidden="true">Aa</span>
                <input
                  id="prismaFontScaleSlider"
                  type="range"
                  min="0"
                  max="3"
                  step="1"
                  value="{{ $currentScaleIdx }}"
                  class="db-scale-range"
                  style="--slider-pct:{{ $sliderPct }}%;"
                  aria-label="Skala ukuran teks"
                  aria-valuetext="{{ $currentScaleMeta['label'] }} ({{ $currentScaleMeta['pct'] }})"
                  @disabled($isLockedIntern)
                  oninput="onPrismaScaleSliderInput(this.value)"
                  onchange="onPrismaScaleSliderCommit(this.value)"
                >
                <span class="db-scale-slider-cap db-scale-slider-cap--lg" aria-hidden="true">Aa</span>
              </div>

              <div class="db-scale-ticks" role="radiogroup" aria-label="Pilih tingkat skala teks">
                @foreach ($scaleSteps as $idx => $sMeta)
                  @php $isSelectedScale = $idx === $currentScaleIdx; @endphp
                  <button
                    type="button"
                    class="db-scale-tick {{ $isSelectedScale ? 'is-active' : '' }}"
                    data-setting-group="font_scale"
                    data-setting-value="{{ $sMeta['key'] }}"
                    role="radio"
                    aria-checked="{{ $isSelectedScale ? 'true' : 'false' }}"
                    @disabled($isLockedIntern)
                    onclick="updatePrismaSetting({ font_scale: '{{ $sMeta['key'] }}' })"
                  >
                    <span class="db-scale-tick__label">{{ $sMeta['label'] }}</span>
                    <span class="db-scale-tick__pct">{{ $sMeta['pct'] }}</span>
                  </button>
                @endforeach
              </div>
            </div>

            <div class="db-type-preview" aria-label="Pratinjau langsung tampilan">
              <div style="min-width:0;flex:1;">
                <div class="db-type-preview__eyebrow">Pratinjau Langsung</div>
                <div class="db-type-preview__title">BPS Kabupaten Banjar · PRISMA v1.0</div>
                <div class="db-type-preview__desc">Skala teks, kombinasi huruf, warna permukaan, dan kepadatan akan langsung menyesuaikan seluruh dashboard.</div>
              </div>
              <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <span class="ui-chip ui-chip--green">Aktif</span>
                <span class="ui-chip ui-chip--sky">14 Peserta</span>
                <span class="ui-chip" style="font-family:var(--font-mono);">98,4%</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Kombinasi Font (Curated Typography Presets) -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Kombinasi Font (Tipografi)</h2>
              <div class="db-card__sub">Pilih preset tipografi terkurasi — angka &amp; NIP/NIM tetap memakai huruf monospasi tabular agar tabel selalu rapi</div>
            </div>
          </div>
          <div class="db-card__body">
            @php
              $activeFontPreset = (string) ($prefs['font_preset'] ?? 'public-sans');
              $fontPreviewStacks = [
                  'public-sans' => '"Public Sans", system-ui, sans-serif',
                  'inter' => '"Inter", "Public Sans", system-ui, sans-serif',
                  'jakarta' => '"Plus Jakarta Sans", "Public Sans", system-ui, sans-serif',
                  'system' => 'system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
              ];
            @endphp
            <div class="db-font-grid" role="radiogroup" aria-label="Pilihan kombinasi font">
              @foreach (\App\Models\User::FONT_PRESETS as $presetKey => $presetMeta)
                @php $isSelectedFont = $activeFontPreset === $presetKey; @endphp
                <button
                  type="button"
                  class="db-font-card {{ $isSelectedFont ? 'is-active' : '' }}"
                  data-setting-group="font_preset"
                  data-setting-value="{{ $presetKey }}"
                  role="radio"
                  aria-checked="{{ $isSelectedFont ? 'true' : 'false' }}"
                  @disabled($isLockedIntern)
                  onclick="updatePrismaSetting({ font_preset: '{{ $presetKey }}' })"
                >
                  <div class="db-font-card__top">
                    <span class="db-font-card__sample" style="font-family:{{ $fontPreviewStacks[$presetKey] ?? 'inherit' }};">Aa</span>
                    <span class="db-font-card__check" aria-hidden="true">
                      <x-ui.icon name="check" size="12" />
                    </span>
                  </div>
                  <div class="db-font-card__title">{{ $presetMeta['label'] }}</div>
                  <div class="db-font-card__stack">{{ $presetMeta['stack'] }}</div>
                  <div class="db-font-card__desc">{{ $presetMeta['desc'] }}</div>
                </button>
              @endforeach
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
                  style="min-width:210px;height:34px;"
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
                  @foreach (\App\Http\Controllers\DashboardController::DEFAULT_PER_PAGE_OPTIONS as $perPageOpt)
                    <button
                      type="button"
                      class="db-seg-inline__btn {{ (int) ($prefs['default_per_page'] ?? 10) === $perPageOpt ? 'is-active' : '' }}"
                      data-setting-group="default_per_page"
                      data-setting-value="{{ $perPageOpt }}"
                      role="radio"
                      aria-checked="{{ (int) ($prefs['default_per_page'] ?? 10) === $perPageOpt ? 'true' : 'false' }}"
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
      {{-- SECTION 2B: RINGKASAN & GRAFIK (WIDGETS & VISUALISASI DATA PERSONAL)  --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'analytics')
        @if ($isLockedIntern)
          <div class="db-banner db-banner--warn" role="status">
            <span>Akun alumni berada dalam mode baca (arsip) sehingga perubahan visibilitas widget dinonaktifkan.</span>
          </div>
        @endif

        <!-- Preset 1-Klik -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Preset Visibilitas Grafik</h2>
              <div class="db-card__sub">Atur cepat seluruh blok Ringkasan dan panel grafik direktori — berlaku khusus untuk akun Anda</div>
            </div>
            <span
              id="widgetPresetCustomBadge"
              class="ui-chip ui-chip--sky"
              @if ($currentWidgetPreset !== 'custom') hidden @endif
            >Kustom</span>
          </div>
          <div class="db-card__body">
            <div class="db-preset-grid" role="radiogroup" aria-label="Preset tampilan grafik dan widget">
              @foreach (DashboardWidgetRegistry::PRESETS as $presetKey => $presetMeta)
                @php $isPresetActive = $currentWidgetPreset === $presetKey; @endphp
                <button
                  type="button"
                  class="db-preset-card {{ $isPresetActive ? 'is-active' : '' }}"
                  data-widget-preset-card="{{ $presetKey }}"
                  role="radio"
                  aria-checked="{{ $isPresetActive ? 'true' : 'false' }}"
                  @disabled($isLockedIntern)
                  onclick="applyPrismaWidgetPreset('{{ $presetKey }}')"
                >
                  <div class="db-preset-card__top">
                    <span class="ui-chip {{ $presetKey === 'executive' ? 'ui-chip--sky' : ($presetKey === 'balanced' ? 'ui-chip--ok' : '') }}">{{ $presetMeta['badge'] }}</span>
                    <span class="db-preset-card__check" aria-hidden="true">
                      <x-ui.icon name="check" size="12" />
                    </span>
                  </div>
                  <div class="db-preset-card__title">{{ $presetMeta['label'] }}</div>
                  <div class="db-preset-card__desc">{{ $presetMeta['desc'] }}</div>
                </button>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Pengaturan Per Halaman / Modul -->
        @php
          $kindLabels = [
              'metric' => ['Metrik', 'ui-chip--sky'],
              'chart' => ['Grafik', 'ui-chip--green'],
              'operational' => ['Operasional', ''],
          ];
        @endphp

        @foreach ($resolvedWidgetCatalog as $group)
          @php
            $masterWidget = $group['master'];
            $masterEnabled = $masterWidget ? (bool) $masterWidget['enabled'] : true;
            $enabledItemsCount = collect($group['items'])->where('enabled', true)->count();
            $totalItemsCount = count($group['items']);
          @endphp
          <div class="db-card" data-widget-page-card="{{ $group['page'] }}">
            <div class="db-card__head">
              <div style="display:flex;align-items:flex-start;gap:11px;min-width:0;flex:1;">
                <span class="db-widget-page-ico" aria-hidden="true">
                  <x-ui.icon :name="$group['icon']" size="16" />
                </span>
                <div style="min-width:0;">
                  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <h2 class="db-card__title">{{ $group['label'] }}</h2>
                    <span class="ui-chip" data-widget-page-counter="{{ $group['page'] }}" style="font-family:var(--font-mono);font-size:11px;">
                      {{ $enabledItemsCount }}/{{ $totalItemsCount }} aktif
                    </span>
                  </div>
                  <div class="db-card__sub">{{ $group['subtitle'] }}</div>
                </div>
              </div>

              @if ($masterWidget)
                <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                  <span style="font-size:12px;color:var(--u-muted);font-weight:500;">Panel Grafik</span>
                  <label class="db-switch" aria-label="{{ $masterWidget['label'] }}">
                    <input
                      type="checkbox"
                      data-widget-toggle="{{ $masterWidget['key'] }}"
                      data-widget-master="{{ $group['page'] }}"
                      @checked($masterEnabled)
                      @disabled($isLockedIntern)
                      onchange="togglePrismaWidget('{{ $masterWidget['key'] }}', this.checked)"
                    >
                    <span class="db-switch__track"></span>
                  </label>
                </div>
              @endif
            </div>

            <div
              class="db-settings-list {{ ($masterWidget && ! $masterEnabled) ? 'is-widget-group-muted' : '' }}"
              data-widget-children-of="{{ $group['page'] }}"
            >
              @foreach ($group['items'] as $item)
                @php
                  [$kLabel, $kClass] = $kindLabels[$item['kind']] ?? ['Widget', ''];
                @endphp
                <div class="db-settings-row">
                  <div class="db-settings-row__info">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:7px;">
                      <span class="db-settings-row__title">{{ $item['label'] }}</span>
                      <span class="ui-chip {{ $kClass }}" style="height:20px;font-size:10.5px;padding:0 7px;">{{ $kLabel }}</span>
                    </div>
                    <div class="db-settings-row__desc">{{ $item['description'] }}</div>
                  </div>
                  <div class="db-settings-row__control">
                    <label class="db-switch" aria-label="{{ $item['label'] }}">
                      <input
                        type="checkbox"
                        data-widget-toggle="{{ $item['key'] }}"
                        data-widget-page="{{ $group['page'] }}"
                        @checked((bool) $item['enabled'])
                        @disabled($isLockedIntern)
                        onchange="togglePrismaWidget('{{ $item['key'] }}', this.checked)"
                      >
                      <span class="db-switch__track"></span>
                    </label>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        @endforeach

        @unless ($isLockedIntern)
          <div class="db-card">
            <div class="db-settings-row">
              <div class="db-settings-row__info">
                <div class="db-settings-row__title">Kembalikan Pengaturan Grafik ke Bawaan Peran</div>
                <div class="db-settings-row__desc">Mengatur ulang visibilitas seluruh blok Ringkasan dan panel grafik direktori ke kurasi bawaan peran Anda tanpa mengubah tema atau preferensi ruang kerja lain.</div>
              </div>
              <div class="db-settings-row__control">
                <button type="button" class="db-btn db-btn--sm" onclick="applyPrismaWidgetPreset('balanced')">
                  <x-ui.icon name="rotate-ccw" size="14" />
                  <span>Bawaan Peran</span>
                </button>
              </div>
            </div>
          </div>
        @endunless

      {{-- ===================================================================== --}}
      {{-- SECTION 3: KEAMANAN, KREDENSIAL, OTP EMAIL, 2FA & SESI PERANGKAT      --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'security')
        @if ($user->must_change_password)
          <div class="db-banner db-banner--warn" role="alert">
            <span><strong>Wajib Ganti Kata Sandi Default:</strong> Demi keamanan akun, buat kata sandi baru yang kuat di bawah ini sebelum mengakses fitur PRISMA lainnya.</span>
          </div>
        @elseif ($isLockedIntern)
          <div class="db-banner db-banner--warn" role="status">
            <span>Akun alumni dalam mode baca (arsip). Email, kata sandi, 2FA, dan sesi tidak dapat diubah lagi.</span>
          </div>
        @endif

        <div class="db-security-grid">
          <!-- CARD A: UBAH KATA SANDI + STRENGTH METER 4 LEVEL -->
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Ubah Kata Sandi</h2>
                <div class="db-card__sub">Gunakan kombinasi kuat agar akun terlindungi dari peretasan</div>
              </div>
              <span class="ui-chip {{ $user->must_change_password ? 'ui-chip--warn' : 'ui-chip--ok' }}">
                {{ $user->must_change_password ? 'Perlu Diganti' : 'Aman' }}
              </span>
            </div>

            <div class="db-card__body">
              @if ($isLockedIntern && ! $user->must_change_password)
                <div style="font-size:13px;color:var(--u-muted);line-height:1.55;">
                  Email dan kata sandi tidak dapat diubah lagi karena masa magang Anda sudah selesai.
                </div>
              @else
                <form action="{{ route('dashboard.settings.security.password') }}" method="POST" style="display:grid;gap:14px;">
                  @csrf
                  <div class="db-field">
                    <label class="db-label" for="secPwCurrent">Kata Sandi Saat Ini</label>
                    <div class="db-pw-wrap">
                      <input id="secPwCurrent" type="password" name="current_password" required autocomplete="current-password" class="db-input">
                      <button type="button" class="db-pw-eye" onclick="togglePrismaPasswordVisibility(this)" aria-label="Tampilkan kata sandi">
                        <x-ui.icon name="eye" size="15" />
                      </button>
                    </div>
                  </div>

                  <div class="db-field">
                    <label class="db-label" for="secPwNew">Kata Sandi Baru</label>
                    <div class="db-pw-wrap">
                      <input
                        id="secPwNew"
                        type="password"
                        name="new_password"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="db-input"
                        oninput="evaluatePrismaPasswordStrength()"
                      >
                      <button type="button" class="db-pw-eye" onclick="togglePrismaPasswordVisibility(this)" aria-label="Tampilkan kata sandi baru">
                        <x-ui.icon name="eye" size="15" />
                      </button>
                    </div>
                  </div>

                  <!-- Live Strength Meter (Lemah / Sedang / Kuat / Sangat Kuat) + 5 Aturan Wajib -->
                  <div id="prismaPwMeter" class="db-pw-meter" data-level="0" aria-live="polite">
                    <div class="db-pw-meter__head">
                      <span style="color:var(--u-muted);font-weight:500;">Kekuatan Kata Sandi</span>
                      <span id="prismaPwStrengthLabel" class="db-pw-meter__label">Belum diisi</span>
                    </div>
                    <div class="db-pw-meter__bars" aria-hidden="true">
                      <span class="db-pw-meter__seg"></span>
                      <span class="db-pw-meter__seg"></span>
                      <span class="db-pw-meter__seg"></span>
                      <span class="db-pw-meter__seg"></span>
                    </div>
                    <div class="db-pw-rules">
                      <div class="db-pw-rule" data-pw-rule="length">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Minimal 8 karakter (12+ sangat kuat)</span>
                      </div>
                      <div class="db-pw-rule" data-pw-rule="upper">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Huruf besar (A–Z)</span>
                      </div>
                      <div class="db-pw-rule" data-pw-rule="lower">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Huruf kecil (a–z)</span>
                      </div>
                      <div class="db-pw-rule" data-pw-rule="number">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Angka (0–9)</span>
                      </div>
                      <div class="db-pw-rule" data-pw-rule="symbol">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Karakter simbol (!@#$%^&amp;* dll.)</span>
                      </div>
                      <div class="db-pw-rule" data-pw-rule="match">
                        <span class="db-pw-rule__dot" aria-hidden="true">✓</span>
                        <span>Konfirmasi kata sandi cocok</span>
                      </div>
                    </div>
                  </div>

                  <div class="db-field">
                    <label class="db-label" for="secPwConfirm">Ulangi Kata Sandi Baru</label>
                    <div class="db-pw-wrap">
                      <input
                        id="secPwConfirm"
                        type="password"
                        name="new_password_confirmation"
                        required
                        minlength="8"
                        autocomplete="new-password"
                        class="db-input"
                        oninput="evaluatePrismaPasswordStrength()"
                      >
                      <button type="button" class="db-pw-eye" onclick="togglePrismaPasswordVisibility(this)" aria-label="Tampilkan konfirmasi kata sandi">
                        <x-ui.icon name="eye" size="15" />
                      </button>
                    </div>
                  </div>

                  <label style="display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--p-body);cursor:pointer;">
                    <input type="hidden" name="revoke_other_sessions" value="0">
                    <input type="checkbox" name="revoke_other_sessions" value="1" checked>
                    <span>Akhiri sesi pada seluruh perangkat lain setelah kata sandi diubah</span>
                  </label>

                  <div style="display:flex;justify-content:flex-end;padding-top:6px;border-top:1px solid var(--u-line-soft);">
                    <button type="submit" class="db-btn db-btn--primary">
                      <x-ui.icon name="key-round" size="14" />
                      <span>Perbarui Kata Sandi</span>
                    </button>
                  </div>
                </form>
              @endif
            </div>
          </div>

          <!-- CARD B: ALAMAT EMAIL MASUK (ALUR VERIFIKASI OTP 6 DIGIT) -->
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Alamat Email Masuk</h2>
                <div class="db-card__sub">Perubahan email memerlukan konfirmasi sandi dan kode OTP 6 digit ke email baru</div>
              </div>
              <span class="ui-chip ui-chip--ok">Aktif</span>
            </div>

            <div class="db-card__body" style="display:grid;gap:14px;">
              <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 13px;border-radius:9px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
                <div style="min-width:0;">
                  <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:var(--u-faint);">Email Aktif Saat Ini</div>
                  <div style="font-size:13.5px;font-weight:600;color:var(--p-heading);word-break:break-all;margin-top:2px;">{{ $user->email }}</div>
                </div>
                <span style="font-size:11.5px;color:var(--u-muted);white-space:nowrap;">
                  Masuk terakhir: {{ $user->last_login_at ? $user->last_login_at->locale('id')->translatedFormat('d M, H:i') : 'Sekarang' }}
                </span>
              </div>

              @if ($isLockedIntern)
                <div style="font-size:13px;color:var(--u-muted);line-height:1.55;">
                  Alamat email tidak dapat diubah pada akun arsip alumni.
                </div>
              @elseif ($user->must_change_password)
                <div style="font-size:12.5px;color:var(--u-muted);line-height:1.55;">
                  Selesaikan penggantian kata sandi default terlebih dahulu untuk mengubah alamat email akun.
                </div>
              @else
                @if ($user->pending_email)
                  <div class="db-otp-box">
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                      <div>
                        <div style="font-size:12.5px;font-weight:700;color:var(--p-heading);">Menunggu Verifikasi OTP</div>
                        <div style="font-size:12px;color:var(--p-body);margin-top:2px;">
                          Kode 6 digit dikirim ke <strong>{{ $user->pending_email }}</strong>
                          @if ($user->email_otp_expires_at)
                            · Berlaku hingga {{ $user->email_otp_expires_at->locale('id')->translatedFormat('H:i') }} WITA
                          @endif
                        </div>
                      </div>
                      <form action="{{ route('dashboard.settings.security.email.cancel') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="db-btn db-btn--ghost db-btn--sm">Batalkan</button>
                      </form>
                    </div>

                    @if (! empty($devEmailOtp) && ($devEmailOtp['email'] ?? '') === $user->pending_email)
                      <div style="padding:8px 11px;border-radius:8px;background:var(--db-warn-bg);border:1px solid var(--db-warn-line);font-size:12px;color:var(--db-warn-ink);">
                        <strong>Mode Lokal (MAIL_MAILER=log):</strong> Kode OTP untuk pengujian Anda adalah
                        <strong style="font-family:var(--font-mono);font-size:13.5px;letter-spacing:0.12em;">{{ $devEmailOtp['code'] }}</strong>
                        (juga tercatat di <code>storage/logs/laravel.log</code>).
                      </div>
                    @endif

                    <form action="{{ route('dashboard.settings.security.email.verify') }}" method="POST" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                      @csrf
                      <input
                        type="text"
                        name="otp_code"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        placeholder="000000"
                        autocomplete="one-time-code"
                        aria-label="Kode OTP 6 digit"
                        class="db-input db-otp-input"
                      >
                      <button type="submit" class="db-btn db-btn--primary">
                        <x-ui.icon name="check" size="14" />
                        <span>Verifikasi &amp; Ganti Email</span>
                      </button>
                    </form>
                  </div>
                @endif

                <form action="{{ route('dashboard.settings.security.email.request') }}" method="POST" style="display:grid;gap:12px;">
                  @csrf
                  <div class="db-field">
                    <label class="db-label" for="secNewEmail">{{ $user->pending_email ? 'Ajukan / Kirim Ulang OTP ke Email Baru' : 'Alamat Email Baru' }}</label>
                    <input
                      id="secNewEmail"
                      type="email"
                      name="new_email"
                      value="{{ old('new_email', $user->pending_email ?? '') }}"
                      required
                      placeholder="nama.baru@bps.go.id"
                      autocomplete="email"
                      class="db-input"
                    >
                  </div>

                  <div class="db-field">
                    <label class="db-label" for="secEmailCurrentPw">Konfirmasi Kata Sandi Saat Ini</label>
                    <div class="db-pw-wrap">
                      <input id="secEmailCurrentPw" type="password" name="current_password" required autocomplete="current-password" class="db-input">
                      <button type="button" class="db-pw-eye" onclick="togglePrismaPasswordVisibility(this)" aria-label="Tampilkan kata sandi">
                        <x-ui.icon name="eye" size="15" />
                      </button>
                    </div>
                  </div>

                  <div style="display:flex;justify-content:flex-end;padding-top:6px;border-top:1px solid var(--u-line-soft);">
                    <button type="submit" class="db-btn db-btn--sm">
                      <x-ui.icon name="mail" size="14" />
                      <span>Kirim Kode OTP Verifikasi</span>
                    </button>
                  </div>
                </form>
              @endif
            </div>
          </div>
        </div>

        <!-- CARD C: VERIFIKASI 2 LANGKAH (GOOGLE AUTHENTICATOR / TOTP OFFLINE) -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Verifikasi 2 Langkah (Google Authenticator)</h2>
              <div class="db-card__sub">Lapisan keamanan tambahan berbasis kode 6 digit TOTP (bekerja 100% offline tanpa SMS/SMTP)</div>
            </div>
            @if ($user->hasTwoFactorEnabled())
              <span class="ui-chip ui-chip--ok">Aktif</span>
            @elseif ($user->hasPendingTwoFactorSetup())
              <span class="ui-chip ui-chip--warn">Menunggu Konfirmasi</span>
            @else
              <span class="ui-chip">Belum Aktif</span>
            @endif
          </div>

          <div class="db-card__body" style="display:grid;gap:14px;">
            @if (! empty($freshRecoveryCodes) && is_array($freshRecoveryCodes))
              <div class="db-otp-box">
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                  <div>
                    <div style="font-size:13px;font-weight:700;color:var(--p-heading);">Simpan 8 Kode Pemulihan (Recovery Codes) Ini Sekarang</div>
                    <div style="font-size:12px;color:var(--p-body);margin-top:2px;">
                      Gunakan salah satu kode ini jika ponsel Anda hilang. Masing-masing kode hanya berlaku sekali dan tidak akan ditampilkan lagi.
                    </div>
                  </div>
                  <button
                    type="button"
                    class="db-btn db-btn--sm"
                    onclick="copyPrismaText({{ Js::from(implode("\n", $freshRecoveryCodes)) }}, '8 kode pemulihan')"
                  >
                    <x-ui.icon name="copy" size="14" />
                    <span>Salin Semua</span>
                  </button>
                </div>
                <div class="db-recovery-grid">
                  @foreach ($freshRecoveryCodes as $rCode)
                    <span class="db-recovery-code">{{ $rCode }}</span>
                  @endforeach
                </div>
              </div>
            @endif

            @if ($isLockedIntern || $user->must_change_password)
              <div style="font-size:13px;color:var(--u-muted);">
                {{ $user->must_change_password ? 'Selesaikan penggantian kata sandi default terlebih dahulu untuk mengaktifkan Google Authenticator.' : 'Pengaturan 2FA dinonaktifkan pada akun arsip alumni.' }}
              </div>
            @elseif ($user->hasTwoFactorEnabled())
              <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 14px;border-radius:10px;background:var(--db-ok-bg);border:1px solid var(--db-ok-line);">
                <div style="min-width:0;">
                  <div style="font-size:13px;font-weight:600;color:var(--db-ok-ink);">Google Authenticator aktif melindungi akun Anda</div>
                  <div style="font-size:12px;color:var(--p-body);margin-top:2px;">
                    Diaktifkan {{ $user->two_factor_confirmed_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA · Sisa {{ $twoFactorRecoveryCount }} kode pemulihan.
                  </div>
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                  <button type="button" class="db-btn db-btn--sm" onclick="toggleAcademicPanel('sec2faRegenPanel')">Buat Ulang Kode Pemulihan</button>
                  <button type="button" class="db-btn db-btn--danger db-btn--sm" onclick="toggleAcademicPanel('sec2faDisablePanel')">Nonaktifkan 2FA</button>
                </div>
              </div>

              <form action="{{ route('dashboard.settings.security.2fa.recovery') }}" method="POST" id="sec2faRegenPanel" data-academic-panel class="db-div-row__merge" hidden>
                @csrf
                <span style="font-size:12.5px;font-weight:500;color:var(--p-heading);">Kata sandi saat ini:</span>
                <input type="password" name="current_password" required autocomplete="current-password" placeholder="Masukkan kata sandi..." class="db-input" style="max-width:240px;height:34px;">
                <button type="submit" class="db-btn db-btn--primary db-btn--sm">Buat 8 Kode Baru</button>
                <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('sec2faRegenPanel', false)">Batal</button>
              </form>

              <form action="{{ route('dashboard.settings.security.2fa.disable') }}" method="POST" id="sec2faDisablePanel" data-academic-panel class="db-div-row__merge" hidden>
                @csrf
                @method('DELETE')
                <input type="password" name="current_password" required autocomplete="current-password" placeholder="Kata sandi saat ini" class="db-input" style="max-width:200px;height:34px;">
                <input type="text" name="verification_code" required maxlength="32" placeholder="Kode 6 digit / Kode pemulihan" class="db-input" style="max-width:220px;height:34px;font-family:var(--font-mono);">
                <button type="submit" class="db-btn db-btn--danger db-btn--sm">Konfirmasi Nonaktifkan</button>
                <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('sec2faDisablePanel', false)">Batal</button>
              </form>
            @elseif ($user->hasPendingTwoFactorSetup() && $twoFactorQrSvg)
              <div class="db-2fa-setup-grid">
                <div class="db-2fa-qr-box">
                  {!! $twoFactorQrSvg !!}
                </div>
                <div style="display:grid;gap:12px;min-width:0;">
                  <div style="font-size:13px;color:var(--p-body);line-height:1.55;">
                    <strong>1.</strong> Buka <strong>Google Authenticator</strong>, Authy, atau Microsoft Authenticator di ponsel Anda.<br>
                    <strong>2.</strong> Pilih <em>Pindai kode QR</em> di samping, atau masukkan kunci penyiapan secara manual:
                  </div>
                  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <span class="db-2fa-secret-code">{{ $twoFactorManualSecret }}</span>
                    <button type="button" class="db-btn db-btn--sm" onclick="copyPrismaText({{ Js::from($user->two_factor_secret) }}, 'Kunci rahasia 2FA')">
                      <x-ui.icon name="copy" size="14" />
                      <span>Salin Kunci</span>
                    </button>
                  </div>
                  <div style="font-size:13px;color:var(--p-body);">
                    <strong>3.</strong> Masukkan kode 6 digit yang muncul di aplikasi untuk mengaktifkan:
                  </div>
                  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                    <form action="{{ route('dashboard.settings.security.2fa.confirm') }}" method="POST" style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;">
                      @csrf
                      <input
                        type="text"
                        name="totp_code"
                        inputmode="numeric"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        required
                        placeholder="000000"
                        autocomplete="one-time-code"
                        aria-label="Kode 6 digit Google Authenticator"
                        class="db-input db-otp-input"
                      >
                      <button type="submit" class="db-btn db-btn--primary">
                        <x-ui.icon name="shield-check" size="14" />
                        <span>Aktifkan 2FA</span>
                      </button>
                    </form>
                    <form action="{{ route('dashboard.settings.security.2fa.cancel') }}" method="POST">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="db-btn db-btn--ghost db-btn--sm">Batalkan</button>
                    </form>
                  </div>
                </div>
              </div>
            @else
              <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;">
                <div style="flex:1;min-width:240px;font-size:13px;color:var(--u-muted);line-height:1.55;">
                  Saat masuk dari perangkat baru, PRISMA akan meminta kode 6 digit dari aplikasi Google Authenticator di ponsel Anda selain kata sandi.
                </div>
                <form action="{{ route('dashboard.settings.security.2fa.setup') }}" method="POST">
                  @csrf
                  <button type="submit" class="db-btn db-btn--primary">
                    <x-ui.icon name="smartphone" size="14" />
                    <span>Siapkan Google Authenticator</span>
                  </button>
                </form>
              </div>
            @endif
          </div>
        </div>

        <!-- CARD D: SESI & PERANGKAT AKTIF (MULTI-DEVICE DATABASE) -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Sesi &amp; Perangkat Aktif</h2>
              <div class="db-card__sub">Pantau semua perangkat (laptop, PC, HP) yang sedang masuk ke akun Anda dan akhiri sesi yang tidak dikenal</div>
            </div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              <a href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'security']) }}" class="db-btn db-btn--ghost db-btn--sm">
                <x-ui.icon name="refresh-cw" size="14" />
                <span>Segarkan</span>
              </a>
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
          </div>

          @if (($sessionDriver ?? 'database') !== 'database')
            <div style="padding:12px 18px;background:var(--db-warn-bg);border-bottom:1px solid var(--db-warn-line);font-size:12.5px;color:var(--db-warn-ink);">
              Driver sesi saat ini adalah <code>{{ $sessionDriver }}</code>. Ubah <code>SESSION_DRIVER=database</code> di <code>.env</code> untuk melacak perangkat lain secara lintas perangkat.
            </div>
          @endif

          <div class="db-session-list">
            @forelse ($sessionsList as $sess)
              @php
                $sessIcon = match ($sess['device'] ?? 'desktop') {
                    'mobile' => 'smartphone',
                    'tablet' => 'tablet',
                    default => 'monitor',
                };
              @endphp
              <div class="db-session-row {{ $sess['is_current'] ? 'is-current' : '' }}">
                <div class="db-session-row__left">
                  <span class="db-session-icon" aria-hidden="true">
                    <x-ui.icon :name="$sessIcon" size="18" />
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
                <div class="db-field" style="flex:1;min-width:180px;max-width:280px;">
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
                        <x-ui.icon name="pencil" size="14" />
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

      {{-- ===================================================================== --}}
      {{-- SECTION 5 (FASE 2): KEBIJAKAN MAGANG & EVALUASI                       --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'policy' && $canViewOfficeSettings)
        <form action="{{ route('dashboard.settings.policies.update') }}" method="POST" style="display:grid;gap:18px;">
          @csrf
          @method('PATCH')

          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Jadwal Evaluasi Bulanan &amp; Pengingat</h2>
                <div class="db-card__sub">Atur aturan pembukaan formulir penilaian bulanan serta ambang peringatan akhir masa magang</div>
              </div>
              @unless ($canManageOfficeSettings)
                <span class="ui-chip">Mode Baca</span>
              @endunless
            </div>

            <div class="db-card__body" style="display:grid;gap:18px;">
              <div class="db-grid-3">
                <div class="db-field">
                  <label class="db-label" for="policyEvalOpenDays">Buka Form Evaluasi (H-N Hari)</label>
                  <input
                    id="policyEvalOpenDays"
                    type="number"
                    name="evaluation_open_days"
                    min="1"
                    max="30"
                    required
                    value="{{ old('evaluation_open_days', $policies['evaluation_open_days']) }}"
                    @disabled(! $canManageOfficeSettings)
                    class="db-input"
                  >
                  <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">
                    Pembimbing dapat mulai mengisi evaluasi bulanan mulai <strong>H-{{ $policies['evaluation_open_days'] }}</strong> sebelum akhir periode.
                  </div>
                </div>

                <div class="db-field">
                  <label class="db-label" for="policyEvalTailDays">Gabung Sisa Hari Akhir (&lt; N Hari)</label>
                  <input
                    id="policyEvalTailDays"
                    type="number"
                    name="evaluation_min_tail_days"
                    min="1"
                    max="28"
                    required
                    value="{{ old('evaluation_min_tail_days', $policies['evaluation_min_tail_days']) }}"
                    @disabled(! $canManageOfficeSettings)
                    class="db-input"
                  >
                  <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">
                    Jika sisa hari di bulan terakhir kurang dari <strong>{{ $policies['evaluation_min_tail_days'] }} hari</strong>, periode digabung ke bulan sebelumnya.
                  </div>
                </div>

                <div class="db-field">
                  <label class="db-label" for="policyEndingSoonDays">Pengingat Selesai Magang (H-N Hari)</label>
                  <input
                    id="policyEndingSoonDays"
                    type="number"
                    name="ending_soon_days"
                    min="1"
                    max="60"
                    required
                    value="{{ old('ending_soon_days', $policies['ending_soon_days']) }}"
                    @disabled(! $canManageOfficeSettings)
                    class="db-input"
                  >
                  <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">
                    Menampilkan pengingat surat keterangan selesai &amp; filter "Hampir Selesai" dalam <strong>{{ $policies['ending_soon_days'] }} hari</strong> terakhir.
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Kebijakan Logbook Harian &amp; Jam Kerja</h2>
                <div class="db-card__sub">Atur jam kerja standar (bawaan otomatis di form), jendela jam buka–tutup pengisian, dan batas toleransi isi susulan</div>
              </div>
            </div>

            <div class="db-card__body" style="display:grid;gap:16px;">
              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="policyWorkdayStart">Jam Masuk Standar (WITA)</label>
                  <input
                    id="policyWorkdayStart"
                    type="time"
                    name="workday_start"
                    required
                    value="{{ old('workday_start', $policies['workday_start']) }}"
                    @disabled(! $canManageOfficeSettings)
                    class="db-input"
                  >
                  <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">Terisi otomatis pada form logbook dan tetap bisa diubah manual oleh peserta bila berbeda.</div>
                </div>

                <div class="db-field">
                  <label class="db-label" for="policyWorkdayEnd">Jam Pulang Standar (WITA)</label>
                  <input
                    id="policyWorkdayEnd"
                    type="time"
                    name="workday_end"
                    required
                    value="{{ old('workday_end', $policies['workday_end']) }}"
                    @disabled(! $canManageOfficeSettings)
                    class="db-input"
                  >
                  <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">Bisa disesuaikan kapan saja (misal saat Ramadan atau jadwal kerja khusus).</div>
                </div>
              </div>

              <div style="border-top:1px solid var(--u-line-soft);padding-top:14px;display:grid;gap:14px;">
                <div class="db-grid-3">
                  <div class="db-field">
                    <label class="db-label" for="policyLogbookOpenTime">Jam Buka Pengisian (WITA)</label>
                    <input
                      id="policyLogbookOpenTime"
                      type="time"
                      name="logbook_open_time"
                      required
                      value="{{ old('logbook_open_time', $policies['logbook_open_time']) }}"
                      @disabled(! $canManageOfficeSettings)
                      class="db-input"
                    >
                    <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">Contoh: <code>00:01</code> (sepanjang hari) atau <code>07:30</code>.</div>
                  </div>

                  <div class="db-field">
                    <label class="db-label" for="policyLogbookCloseTime">Jam Tutup Pengisian (WITA)</label>
                    <input
                      id="policyLogbookCloseTime"
                      type="time"
                      name="logbook_close_time"
                      required
                      value="{{ old('logbook_close_time', $policies['logbook_close_time']) }}"
                      @disabled(! $canManageOfficeSettings)
                      class="db-input"
                    >
                    <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">Contoh: <code>23:59</code> (sepanjang hari) atau <code>21:00</code>.</div>
                  </div>

                  <div class="db-field">
                    <label class="db-label" for="policyLogbookGraceDays">Toleransi Susulan (Hari)</label>
                    <input
                      id="policyLogbookGraceDays"
                      type="number"
                      name="logbook_grace_days"
                      min="0"
                      max="30"
                      required
                      value="{{ old('logbook_grace_days', $policies['logbook_grace_days']) }}"
                      @disabled(! $canManageOfficeSettings)
                      class="db-input"
                    >
                    <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">Melewati <strong>H+{{ $policies['logbook_grace_days'] }}</strong>, peserta wajib menulis alasan susulan dan dikecualikan dari persetujuan massal.</div>
                  </div>
                </div>
              </div>

              @if ($canManageOfficeSettings)
                <div style="display:flex;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--u-line-soft);">
                  <button type="submit" class="db-btn db-btn--primary">Simpan Kebijakan Magang</button>
                </div>
              @endif
            </div>
          </div>
        </form>

        <div class="db-card">
          <div class="db-settings-row">
            <div class="db-settings-row__info">
              <div class="db-settings-row__title">Rubrik Penilaian Magang</div>
              <div class="db-settings-row__desc">
                Saat ini aktif <strong>{{ $activeGlobalAspectsCount ?? 0 }} aspek evaluasi peserta</strong> (bulanan) dan <strong>{{ $activeMentorFeedbackAspectsCount ?? 0 }} aspek evaluasi pembimbing</strong> (akhir periode).
              </div>
            </div>
            <div class="db-settings-row__control">
              <a
                href="{{ route('dashboard', ['tab' => 'reviews', 'view' => $canManageOfficeSettings ? 'aspects' : 'evaluations']) }}"
                class="db-btn db-btn--sm"
              >
                <span>{{ $canManageOfficeSettings ? 'Kelola Rubrik' : 'Lihat Evaluasi' }}</span>
                <x-ui.icon name="external-link" size="14" />
              </a>
            </div>
          </div>
        </div>

      {{-- ===================================================================== --}}
      {{-- SECTION 6 (FASE 2): IDENTITAS KANTOR & KOP DOKUMEN PDF                --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'pdf' && $canViewOfficeSettings)
        <div class="db-pdf-settings-grid">
          <form action="{{ route('dashboard.settings.pdf-identity.update') }}" method="POST" class="db-card">
            @csrf
            @method('PATCH')
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Identitas Instansi &amp; Format Kop PDF</h2>
                <div class="db-card__sub">Digunakan pada dokumen cetak resmi seperti Rekapitulasi Logbook Bulanan PDF</div>
              </div>
              @unless ($canManageOfficeSettings)
                <span class="ui-chip">Mode Baca</span>
              @endunless
            </div>

            <div class="db-card__body" style="display:grid;gap:14px;">
              <div class="db-field">
                <label class="db-label" for="pdfOfficeName">Nama Instansi / Satuan Kerja</label>
                <input
                  id="pdfOfficeName"
                  type="text"
                  name="office_name"
                  required
                  minlength="3"
                  maxlength="140"
                  value="{{ old('office_name', $pdfConf['office_name']) }}"
                  @disabled(! $canManageOfficeSettings)
                  oninput="updatePdfLivePreview()"
                  class="db-input"
                >
              </div>

              <div class="db-field">
                <label class="db-label" for="pdfOfficeSubtitle">Subjudul Kop Dokumen</label>
                <input
                  id="pdfOfficeSubtitle"
                  type="text"
                  name="office_subtitle"
                  required
                  minlength="3"
                  maxlength="180"
                  value="{{ old('office_subtitle', $pdfConf['office_subtitle']) }}"
                  @disabled(! $canManageOfficeSettings)
                  oninput="updatePdfLivePreview()"
                  class="db-input"
                >
              </div>

              <div class="db-field">
                <label class="db-label" for="pdfOfficeAddress">Alamat Kantor pada Kop (Opsional)</label>
                <input
                  id="pdfOfficeAddress"
                  type="text"
                  name="office_address"
                  maxlength="255"
                  placeholder="Contoh: Jl. Ahmad Yani Km. 37,5 Martapura, Kalimantan Selatan"
                  value="{{ old('office_address', $pdfConf['office_address']) }}"
                  @disabled(! $canManageOfficeSettings)
                  oninput="updatePdfLivePreview()"
                  class="db-input"
                >
              </div>

              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="pdfCity">Kota Penandatanganan</label>
                  <input
                    id="pdfCity"
                    type="text"
                    name="pdf_city"
                    required
                    minlength="2"
                    maxlength="80"
                    value="{{ old('pdf_city', $pdfConf['pdf_city']) }}"
                    @disabled(! $canManageOfficeSettings)
                    oninput="updatePdfLivePreview()"
                    class="db-input"
                  >
                </div>

                <div class="db-field">
                  <label class="db-label" for="pdfFooterNote">Catatan Kaki (Footer PDF)</label>
                  <input
                    id="pdfFooterNote"
                    type="text"
                    name="pdf_footer_note"
                    required
                    minlength="3"
                    maxlength="255"
                    value="{{ old('pdf_footer_note', $pdfConf['pdf_footer_note']) }}"
                    @disabled(! $canManageOfficeSettings)
                    oninput="updatePdfLivePreview()"
                    class="db-input"
                  >
                </div>
              </div>

              @if ($canManageOfficeSettings)
                <div style="display:flex;justify-content:flex-end;padding-top:10px;border-top:1px solid var(--u-line-soft);">
                  <button type="submit" class="db-btn db-btn--primary">Simpan Identitas &amp; Kop PDF</button>
                </div>
              @endif
            </div>
          </form>

          <!-- Live Mini A4 Paper Preview -->
          <div class="db-pdf-preview-wrap">
            <div class="db-card">
              <div class="db-card__head">
                <div>
                  <h2 class="db-card__title">Pratinjau Kop &amp; Kaki PDF</h2>
                  <div class="db-card__sub">Simulasi tata letak cetakan A4 secara langsung</div>
                </div>
                <span class="ui-chip ui-chip--sky">A4 Portrait</span>
              </div>
              <div class="db-card__body" style="background:var(--u-fill);">
                <div class="db-pdf-sheet" aria-label="Pratinjau dokumen PDF">
                  <div class="db-pdf-sheet__head">
                    <div id="pdfPrevOfficeName" class="db-pdf-sheet__title">{{ $pdfConf['office_name'] }}</div>
                    <div id="pdfPrevSubtitle" class="db-pdf-sheet__sub">{{ $pdfConf['office_subtitle'] }}</div>
                    <div id="pdfPrevAddress" class="db-pdf-sheet__addr" @if ($pdfConf['office_address'] === '') hidden @endif>{{ $pdfConf['office_address'] }}</div>
                  </div>

                  <div class="db-pdf-sheet__doc-title">Laporan Logbook Harian Magang</div>

                  <div class="db-pdf-sheet__skeleton" aria-hidden="true">
                    <span class="db-pdf-sheet__bar" style="width:72%;"></span>
                    <span class="db-pdf-sheet__bar" style="width:94%;opacity:0.65;"></span>
                    <span class="db-pdf-sheet__bar" style="width:85%;opacity:0.65;"></span>
                    <span class="db-pdf-sheet__bar" style="width:60%;opacity:0.5;"></span>
                  </div>

                  <div class="db-pdf-sheet__sign">
                    <div>
                      <div>Mengetahui,</div>
                      <div><strong id="pdfPrevSignOffice">Pembimbing {{ $pdfConf['office_name'] }}</strong></div>
                      <div class="db-pdf-sheet__sign-space"></div>
                      <div style="font-weight:700;text-decoration:underline;">Nama Pembimbing</div>
                    </div>
                    <div>
                      <div><span id="pdfPrevCity">{{ $pdfConf['pdf_city'] }}</span>, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
                      <div><strong>Peserta Magang</strong></div>
                      <div class="db-pdf-sheet__sign-space"></div>
                      <div style="font-weight:700;text-decoration:underline;">Nama Peserta</div>
                    </div>
                  </div>

                  <div class="db-pdf-sheet__foot">
                    <span id="pdfPrevFooter">{{ $pdfConf['pdf_footer_note'] }}</span> pada {{ now()->locale('id')->translatedFormat('d F Y, H:i') }} WITA.
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      {{-- ===================================================================== --}}
      {{-- SECTION 7 (FASE 2): MASTER DATA AKADEMIK (INSTITUSI & PRODI + MERGE)  --}}
      {{-- ===================================================================== --}}
      @elseif ($settingsSection === 'academic' && $canViewOfficeSettings)
        <div class="db-academic-toolbar">
          <nav class="db-seg-nav" aria-label="Jenis master data akademik">
            <a
              href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'institutions']) }}"
              class="{{ $acadSub === 'institutions' ? 'is-active' : '' }}"
              @if ($acadSub === 'institutions') aria-current="page" @endif
            >
              Kampus / Sekolah ({{ $acadInstitutions->count() }})
            </a>
            <a
              href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'majors']) }}"
              class="{{ $acadSub === 'majors' ? 'is-active' : '' }}"
              @if ($acadSub === 'majors') aria-current="page" @endif
            >
              Program Studi / Jurusan ({{ $acadMajors->count() }})
            </a>
          </nav>

          <label class="db-local-search" aria-label="Saring master akademik">
            <x-ui.icon name="search" size="16" />
            <input
              type="search"
              id="academicMasterSearch"
              placeholder="Saring {{ $acadSub === 'institutions' ? 'nama kampus atau sekolah' : 'nama program studi' }}..."
              oninput="filterAcademicRows(this.value)"
              autocomplete="off"
            >
          </label>
        </div>

        @if ($acadSub === 'institutions')
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Master Institusi (Kampus &amp; Sekolah)</h2>
                <div class="db-card__sub">Rapikan nama resmi institusi atau gabungkan entri duplikat/singkatan agar grafik statistik tetap akurat</div>
              </div>
              <div style="display:flex;align-items:center;gap:6px;">
                @unless ($canManageOfficeSettings)
                  <span class="ui-chip">Mode Baca</span>
                @endunless
                <span class="ui-chip ui-chip--sky">{{ $acadInstitutions->count() }} institusi</span>
              </div>
            </div>

            @if ($canManageOfficeSettings)
              <form action="{{ route('dashboard.settings.institutions.store') }}" method="POST" class="db-settings-div-add">
                @csrf
                <input type="hidden" name="academic_sub" value="institutions">
                <div class="db-field">
                  <label class="db-label" for="newInstName">Nama Resmi Institusi Baru</label>
                  <input id="newInstName" type="text" name="canonical_name" required minlength="2" maxlength="160" placeholder="Contoh: Universitas Lambung Mangkurat" class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="newInstType">Jenis Institusi</label>
                  <select id="newInstType" name="type" class="db-select">
                    @foreach ($instTypeLabels as $tKey => $tLabel)
                      <option value="{{ $tKey }}">{{ $tLabel }}</option>
                    @endforeach
                  </select>
                </div>
                <button type="submit" class="db-btn db-btn--primary" style="height:36px;">
                  <x-ui.icon name="plus" size="15" />
                  <span>Tambah Institusi</span>
                </button>
              </form>
            @endif

            <div class="db-div-list" id="academicMasterList">
              @forelse ($acadInstitutions as $inst)
                @php
                  $instTotalLinks = (int) ($inst->interns_count ?? 0) + (int) ($inst->letters_count ?? 0);
                  $instSearchKey = mb_strtolower($inst->canonical_name . ' ' . implode(' ', $inst->aliases ?? []));
                @endphp
                <div class="db-div-row" data-academic-row="{{ $instSearchKey }}">
                  <div class="db-div-row__main">
                    <div class="db-div-row__info">
                      <div class="db-div-row__title-wrap">
                        <span class="db-div-row__name">{{ $inst->canonical_name }}</span>
                        @if ($inst->type && isset($instTypeLabels[$inst->type]))
                          <span class="ui-chip" style="font-size:11px;">{{ $instTypeLabels[$inst->type] }}</span>
                        @endif
                      </div>
                      <div class="db-div-row__meta">
                        {{ $inst->active_interns_count ?? 0 }} peserta aktif · {{ $inst->interns_count ?? 0 }} total peserta · {{ $inst->letters_count ?? 0 }} dokumen surat
                      </div>
                      @if (! empty($inst->aliases))
                        <div class="db-alias-list">
                          <span style="font-size:11px;color:var(--u-faint);">Alias:</span>
                          @foreach (array_slice($inst->aliases, 0, 5) as $al)
                            <span class="db-alias-tag">{{ $al }}</span>
                          @endforeach
                        </div>
                      @endif
                    </div>

                    @if ($canManageOfficeSettings)
                      <div class="db-div-row__actions">
                        <button type="button" class="db-btn db-btn--sm" onclick="toggleAcademicPanel('inst-edit-{{ $inst->id }}')">
                          <x-ui.icon name="pencil" size="13" />
                          <span>Ubah</span>
                        </button>
                        @if ($acadInstitutions->count() > 1)
                          <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('inst-merge-{{ $inst->id }}')">
                            <x-ui.icon name="git-merge" size="14" />
                            <span>Gabungkan</span>
                          </button>
                        @endif
                        @if ($instTotalLinks === 0)
                          <form action="{{ route('dashboard.settings.institutions.destroy', $inst) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus permanen institusi "' . $inst->canonical_name . '"?') }}, true)">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="academic_sub" value="institutions">
                            <button type="submit" class="db-btn db-btn--danger db-btn--sm">Hapus</button>
                          </form>
                        @endif
                      </div>
                    @endif
                  </div>

                  @if ($canManageOfficeSettings)
                    <form
                      action="{{ route('dashboard.settings.institutions.update', $inst) }}"
                      method="POST"
                      class="db-div-row__edit"
                      id="inst-edit-{{ $inst->id }}"
                      data-academic-panel
                      hidden
                    >
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="academic_sub" value="institutions">
                      <input type="text" name="canonical_name" value="{{ $inst->canonical_name }}" required minlength="2" maxlength="160" class="db-input" style="height:34px;font-size:13px;" aria-label="Nama institusi">
                      <select name="type" class="db-select" style="height:34px;font-size:12.5px;" aria-label="Jenis institusi">
                        @foreach ($instTypeLabels as $tKey => $tLabel)
                          <option value="{{ $tKey }}" @selected($inst->type === $tKey)>{{ $tLabel }}</option>
                        @endforeach
                      </select>
                      <div style="display:flex;align-items:center;gap:6px;">
                        <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan</button>
                        <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('inst-edit-{{ $inst->id }}', false)">Batal</button>
                      </div>
                    </form>

                    @if ($acadInstitutions->count() > 1)
                      <form
                        action="{{ route('dashboard.settings.institutions.merge', $inst) }}"
                        method="POST"
                        class="db-div-row__merge"
                        id="inst-merge-{{ $inst->id }}"
                        data-academic-panel
                        onsubmit="return openConfirmModal(this, {{ Js::from('Gabungkan "' . $inst->canonical_name . '" ke institusi tujuan? Seluruh peserta dan surat akan dipindahkan ke institusi tujuan dan entri ini dihapus.') }}, true)"
                        hidden
                      >
                        @csrf
                        <input type="hidden" name="academic_sub" value="institutions">
                        <span style="font-size:12.5px;color:var(--p-heading);font-weight:500;">Gabungkan ke:</span>
                        <select name="target_institution_id" required class="db-select" style="flex:1;min-width:220px;height:34px;font-size:12.5px;" aria-label="Institusi tujuan">
                          <option value="">-- Pilih institusi tujuan --</option>
                          @foreach ($acadInstitutions as $targetInst)
                            @if ($targetInst->id !== $inst->id)
                              <option value="{{ $targetInst->id }}">{{ $targetInst->canonical_name }} ({{ $targetInst->interns_count ?? 0 }} peserta)</option>
                            @endif
                          @endforeach
                        </select>
                        <button type="submit" class="db-btn db-btn--primary db-btn--sm">Gabungkan Sekarang</button>
                        <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('inst-merge-{{ $inst->id }}', false)">Batal</button>
                      </form>
                    @endif
                  @endif
                </div>
              @empty
                <div class="db-empty">Belum ada data institusi terdaftar.</div>
              @endforelse
            </div>
          </div>
        @else
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Master Program Studi / Jurusan</h2>
                <div class="db-card__sub">Kelola nama kanonik program studi atau gabungkan duplikat typo agar pengelompokan peserta konsisten</div>
              </div>
              <div style="display:flex;align-items:center;gap:6px;">
                @unless ($canManageOfficeSettings)
                  <span class="ui-chip">Mode Baca</span>
                @endunless
                <span class="ui-chip ui-chip--sky">{{ $acadMajors->count() }} program studi</span>
              </div>
            </div>

            @if ($canManageOfficeSettings)
              <form action="{{ route('dashboard.settings.majors.store') }}" method="POST" class="db-settings-div-add">
                @csrf
                <input type="hidden" name="academic_sub" value="majors">
                <div class="db-field">
                  <label class="db-label" for="newMajorName">Nama Program Studi / Jurusan Baru</label>
                  <input id="newMajorName" type="text" name="canonical_name" required minlength="2" maxlength="160" placeholder="Contoh: Statistika" class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="newMajorCat">Rumpun / Kategori</label>
                  <select id="newMajorCat" name="category" class="db-select">
                    @foreach ($majorCatLabels as $cKey => $cLabel)
                      <option value="{{ $cKey }}">{{ $cLabel }}</option>
                    @endforeach
                  </select>
                </div>
                <button type="submit" class="db-btn db-btn--primary" style="height:36px;">
                  <x-ui.icon name="plus" size="15" />
                  <span>Tambah Prodi</span>
                </button>
              </form>
            @endif

            <div class="db-div-list" id="academicMasterList">
              @forelse ($acadMajors as $maj)
                @php
                  $majSearchKey = mb_strtolower($maj->canonical_name . ' ' . ($maj->category ?? '') . ' ' . implode(' ', $maj->aliases ?? []));
                @endphp
                <div class="db-div-row" data-academic-row="{{ $majSearchKey }}">
                  <div class="db-div-row__main">
                    <div class="db-div-row__info">
                      <div class="db-div-row__title-wrap">
                        <span class="db-div-row__name">{{ $maj->canonical_name }}</span>
                        @if ($maj->category)
                          <span class="ui-chip" style="font-size:11px;">{{ $majorCatLabels[$maj->category] ?? $maj->category }}</span>
                        @endif
                      </div>
                      <div class="db-div-row__meta">
                        {{ $maj->active_interns_count ?? 0 }} peserta aktif · {{ $maj->interns_count ?? 0 }} total peserta
                      </div>
                      @if (! empty($maj->aliases))
                        <div class="db-alias-list">
                          <span style="font-size:11px;color:var(--u-faint);">Alias:</span>
                          @foreach (array_slice($maj->aliases, 0, 5) as $al)
                            <span class="db-alias-tag">{{ $al }}</span>
                          @endforeach
                        </div>
                      @endif
                    </div>

                    @if ($canManageOfficeSettings)
                      <div class="db-div-row__actions">
                        <button type="button" class="db-btn db-btn--sm" onclick="toggleAcademicPanel('maj-edit-{{ $maj->id }}')">
                          <x-ui.icon name="pencil" size="13" />
                          <span>Ubah</span>
                        </button>
                        @if ($acadMajors->count() > 1)
                          <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('maj-merge-{{ $maj->id }}')">
                            <x-ui.icon name="git-merge" size="14" />
                            <span>Gabungkan</span>
                          </button>
                        @endif
                        @if (($maj->interns_count ?? 0) === 0)
                          <form action="{{ route('dashboard.settings.majors.destroy', $maj) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus permanen program studi "' . $maj->canonical_name . '"?') }}, true)">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="academic_sub" value="majors">
                            <button type="submit" class="db-btn db-btn--danger db-btn--sm">Hapus</button>
                          </form>
                        @endif
                      </div>
                    @endif
                  </div>

                  @if ($canManageOfficeSettings)
                    <form
                      action="{{ route('dashboard.settings.majors.update', $maj) }}"
                      method="POST"
                      class="db-div-row__edit"
                      id="maj-edit-{{ $maj->id }}"
                      data-academic-panel
                      hidden
                    >
                      @csrf
                      @method('PATCH')
                      <input type="hidden" name="academic_sub" value="majors">
                      <input type="text" name="canonical_name" value="{{ $maj->canonical_name }}" required minlength="2" maxlength="160" class="db-input" style="height:34px;font-size:13px;" aria-label="Nama program studi">
                      <select name="category" class="db-select" style="height:34px;font-size:12.5px;" aria-label="Kategori program studi">
                        @foreach ($majorCatLabels as $cKey => $cLabel)
                          <option value="{{ $cKey }}" @selected($maj->category === $cKey)>{{ $cLabel }}</option>
                        @endforeach
                      </select>
                      <div style="display:flex;align-items:center;gap:6px;">
                        <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan</button>
                        <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('maj-edit-{{ $maj->id }}', false)">Batal</button>
                      </div>
                    </form>

                    @if ($acadMajors->count() > 1)
                      <form
                        action="{{ route('dashboard.settings.majors.merge', $maj) }}"
                        method="POST"
                        class="db-div-row__merge"
                        id="maj-merge-{{ $maj->id }}"
                        data-academic-panel
                        onsubmit="return openConfirmModal(this, {{ Js::from('Gabungkan "' . $maj->canonical_name . '" ke program studi tujuan? Seluruh peserta akan dipindahkan dan entri ini dihapus.') }}, true)"
                        hidden
                      >
                        @csrf
                        <input type="hidden" name="academic_sub" value="majors">
                        <span style="font-size:12.5px;color:var(--p-heading);font-weight:500;">Gabungkan ke:</span>
                        <select name="target_major_id" required class="db-select" style="flex:1;min-width:220px;height:34px;font-size:12.5px;" aria-label="Program studi tujuan">
                          <option value="">-- Pilih program studi tujuan --</option>
                          @foreach ($acadMajors as $targetMaj)
                            @if ($targetMaj->id !== $maj->id)
                              <option value="{{ $targetMaj->id }}">{{ $targetMaj->canonical_name }} ({{ $targetMaj->interns_count ?? 0 }} peserta)</option>
                            @endif
                          @endforeach
                        </select>
                        <button type="submit" class="db-btn db-btn--primary db-btn--sm">Gabungkan Sekarang</button>
                        <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleAcademicPanel('maj-merge-{{ $maj->id }}', false)">Batal</button>
                      </form>
                    @endif
                  @endif
                </div>
              @empty
                <div class="db-empty">Belum ada data program studi terdaftar.</div>
              @endforelse
            </div>
          </div>
        @endif
      @endif
    </div>
  </div>
</div>
