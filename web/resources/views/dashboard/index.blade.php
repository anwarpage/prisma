@php
  $userPrefs = $user->preferencesMap();
  $activeFontPreset = (string) ($userPrefs['font_preset'] ?? 'public-sans');
  $prismaPrefsPayload = array_merge($userPrefs, [
      'theme' => $user->theme,
      'font_scale' => $user->font_scale,
  ]);
@endphp
<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal" data-role="{{ $user->role }}" data-theme="{{ $user->theme }}" data-font="{{ $user->font_scale }}" data-font-preset="{{ $activeFontPreset }}" data-theme-pref="{{ $user->theme }}" data-density="{{ $userPrefs['density'] ?? 'comfortable' }}" data-motion="{{ ! empty($userPrefs['reduced_motion']) ? 'reduced' : 'normal' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Dashboard — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Workspace manajemen magang terpadu BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" id="prismaThemeColorMeta" content="#f1f3f6">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Public+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
@if ($activeFontPreset === 'inter')
<link id="prismaFontSheet-inter" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
@elseif ($activeFontPreset === 'jakarta')
<link id="prismaFontSheet-jakarta" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
@endif
<script>/* "Ikuti perangkat" diputuskan sebelum render agar tidak berkedip */
(function () {
  var root = document.documentElement;
  var resolved = root.dataset.themePref === 'system'
    ? (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')
    : root.dataset.themePref;
  root.dataset.theme = resolved === 'dark' ? 'dark' : 'light';
  var meta = document.getElementById('prismaThemeColorMeta');
  if (meta) meta.setAttribute('content', root.dataset.theme === 'dark' ? '#070d18' : '#f1f3f6');
})();
window.__prismaTabAbort = new AbortController();
window.__prismaTabSignal = window.__prismaTabAbort.signal;</script>
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/base.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/window/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/files/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/stat/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/diagrams/diagram.css') }}">
<link rel="stylesheet" href="{{ asset('assets/icons/icon.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/calendar/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/fields/fields.css') }}">
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v={{ filemtime(public_path('css/dashboard.css')) }}">
</head>
<body class="ui{{ session('login_welcome') ? ' is-login-arrival' : '' }}">
<div id="dbNavProgress" class="db-nav-progress" aria-hidden="true">
  <div id="dbNavProgressBar" class="db-nav-progress__bar"></div>
</div>
@php
  $roleLabels = \App\Models\User::ROLE_LABELS;
  $roleLabel = $user->roleLabel();
  $me = ($user->isIntern() && $user->internProfile) ? $user->internProfile : $user;

  $brandSub = match (true) {
      $user->isSuperAdmin() => 'Pengelola Sistem · BPS Banjar',
      $user->isKepalaBps() => 'Kepala BPS · Pemantauan Eksekutif',
      $user->isAdmin() => 'Admin Administrasi' . ($user->canMentor() ? ' · Pembimbing' : ' · BPS Banjar'),
      $user->isMentor() => 'Pembimbing · ' . ($user->mentorProfile?->division_name ?? 'BPS'),
      $isLockedIntern => 'Peserta · Mode Arsip',
      default => $me instanceof \App\Models\InternProfile && $me->mentor ? 'Peserta · ' . $me->mentor->division_name : 'Peserta · BPS Banjar',
  };

  $initials = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  $myPhoto = $me->photo_url;

  // Index untuk Global Command Palette (terbatas ketat pada data milik peran yang sedang login)
  $cmdItems = $cmdNavItems;

  if ($user->isStaff()) {
      foreach ($cmdInterns as $ci) {
          $cmdItems[] = [
              'group' => 'Peserta Magang',
              'title' => $ci->user->name,
              'meta' => ($ci->institution?->canonical_name ?? 'Peserta') . ' · ' . ($ci->nim_nisn ?? ''),
              'tab' => 'interns',
              'query' => $ci->user->name,
              'search' => strtolower($ci->user->name . ' ' . ($ci->nim_nisn ?? '') . ' ' . ($ci->institution?->canonical_name ?? '')),
          ];
      }
      if ($user->canViewAllOfficeData()) {
          foreach ($mentors as $cm) {
              $cmdItems[] = [
                  'group' => 'Pembimbing BPS',
                  'title' => $cm->user->name,
                  'meta' => $cm->division_name,
                  'tab' => 'mentors',
                  'query' => $cm->user->name,
                  'search' => strtolower($cm->user->name . ' ' . $cm->division_name . ' ' . ($cm->nip ?? '')),
              ];
          }
      }
  }
  if ($showProjects) {
      foreach ($cmdProjects as $cp) {
          $cmdItems[] = [
              'group' => 'Proyek Akhir',
              'title' => $cp->title,
              'meta' => $cp->intern?->user?->name ?? 'Proyek',
              'tab' => 'projects',
              'query' => $cp->title,
              'search' => strtolower($cp->title . ' ' . ($cp->intern?->user?->name ?? '')),
          ];
      }
  }
  foreach ($cmdLetters as $cl) {
      $cmdItems[] = [
          'group' => 'Dokumen',
          'title' => $cl->display_title,
          'meta' => $cl->institution?->canonical_name ?? ($cl->letter_date?->format('d M Y') ?? ''),
          'tab' => 'archives',
          'query' => $cl->letter_number ?: $cl->display_title,
          'search' => strtolower(($cl->title ?? '') . ' ' . ($cl->letter_number ?? '') . ' ' . ($cl->type_label ?? $cl->type ?? '') . ' ' . ($cl->institution?->canonical_name ?? '')),
      ];
  }
@endphp

<div class="db-shell">
  <div id="dbBackdrop" class="db-backdrop" onclick="closeMobileSidebar()"></div>

  <!-- SIDEBAR -->
  <aside class="db-side" aria-label="Navigasi utama">
    <div class="db-side__head">
      <!-- Frameless BPS Logo + PRISMA v1.0 superscript: when collapsed, hovering morphs BPS Logo into expand icon -->
      <button
        type="button"
        class="db-brand-btn"
        onclick="handleBrandClick(event)"
        title="PRISMA v1.0 — BPS Kabupaten Banjar"
        aria-label="PRISMA v1.0 BPS Kabupaten Banjar"
      >
        <span class="db-brand-btn__icon-wrap">
          <span class="db-brand-btn__mark">
            <img src="{{ asset('bps.avif') }}" alt="BPS">
          </span>
          <span class="db-brand-btn__expand" aria-hidden="true">
            <x-ui.icon name="panel-left" size="18" />
          </span>
        </span>
        <span class="db-logo__text">
          <b>PRISMA</b><sup class="db-logo__ver">v1.0</sup>
        </span>
      </button>

      <!-- Single Sidebar Toggle Button -->
      <button type="button" class="db-collapse-btn" onclick="toggleSidebar()" title="Ciutkan sidebar" aria-label="Ciutkan sidebar">
        <x-ui.icon name="panel-left" size="18" />
      </button>
    </div>

    <nav class="db-side__scroll" id="sidebarNavList">
      @foreach ($navGroups as $group)
        <div class="db-nav-group" role="group" aria-labelledby="navGroup-{{ $group['key'] }}">
          <div class="db-nav-group__head" id="navGroup-{{ $group['key'] }}">{{ $group['group'] }}</div>

          <div class="db-nav-group__items">
            @foreach ($group['items'] as $item)
              @php
                $isActive = $activeTab === $item['id']
                    || ($item['id'] === 'interns' && in_array($activeTab, \App\Support\DashboardNavigation::INTERNS_SUB_TABS, true))
                    || ($item['id'] === 'mentors' && in_array($activeTab, \App\Support\DashboardNavigation::MENTORS_SUB_TABS, true))
                    || ($item['id'] === 'projects' && in_array($activeTab, \App\Support\DashboardNavigation::PROJECTS_SUB_TABS, true));
              @endphp
              <button
                type="button"
                data-nav-id="{{ $item['id'] }}"
                data-nav-label="{{ $item['label'] }}"
                onclick="switchTab('{{ $item['id'] }}', '{{ $item['label'] }}')"
                title="{{ $item['label'] }}"
                class="db-nav-item {{ $isActive ? 'is-active' : '' }}"
                @if ($isActive) aria-current="page" @endif
              >
                <x-db.nav-icon :name="$item['icon']" />
                <span class="db-nav-item__label">{{ $item['label'] }}</span>
              </button>
            @endforeach
          </div>
        </div>
      @endforeach
    </nav>
  </aside>

  <!-- MAIN WORKSPACE -->
  <div class="db-main">
@php
  $todoCount = $todos->count();
  $inboxUnread = (int) ($unreadActivityCount ?? 0);
  $inboxUrgent = (int) ($urgentTodoCount ?? $todos->where('priority', 'high')->count());
  $inboxTitleParts = [];
  if ($inboxUnread > 0) $inboxTitleParts[] = $inboxUnread . ' aktivitas belum dibaca';
  if ($todoCount > 0) $inboxTitleParts[] = $todoCount . ' perlu ditindaklanjuti';
  $inboxTitle = $inboxTitleParts ? 'Aktivitas (' . implode(' · ', $inboxTitleParts) . ')' : 'Aktivitas';
@endphp
    <header class="db-top">
      <div class="db-top__left">
        <!-- Mobile-only drawer button (hidden on desktop so only sidebar has toggle) -->
        <button type="button" class="db-mobile-open-btn" onclick="toggleSidebar()" aria-label="Buka menu">
          <x-ui.icon name="menu" size="16" />
        </button>

        <nav class="db-top__context" id="dbTopBreadcrumb" aria-label="Breadcrumb">
          <ol class="db-top__crumbs" id="dbTopCrumbs">
            @foreach ($activeMeta['breadcrumbs'] as $crumbIndex => $crumb)
              @php $isLastCrumb = $crumbIndex === count($activeMeta['breadcrumbs']) - 1; @endphp
              @if ($crumbIndex > 0)
                <li class="db-top__sep" aria-hidden="true">/</li>
              @endif
              <li class="db-top__crumb {{ $isLastCrumb ? 'db-top__crumb--current' : '' }}"@if ($isLastCrumb) aria-current="page" title="{{ $crumb['label'] }}"@endif>
                @if (! $isLastCrumb && ! empty($crumb['tab']))
                  <button
                    type="button"
                    class="db-top__link"
                    onclick="switchTab('{{ $crumb['tab'] }}', '{{ $crumb['label'] }}')"
                  >{{ $crumb['label'] }}</button>
                @elseif ($isLastCrumb)
                  <span class="db-top__title" id="dbTopTitle">{{ $crumb['label'] }}</span>
                @else
                  <span class="db-top__group"@if ($crumbIndex === 0) id="dbTopGroup"@endif>{{ $crumb['label'] }}</span>
                @endif
              </li>
            @endforeach
          </ol>
        </nav>
      </div>

      <!-- Balanced Google-Style Topbar Right (tonal pill search + circular utils + 32px avatar, no divider) -->
      <div class="db-top__right">
        <button
          type="button"
          class="db-cmd-trigger"
          onclick="openCommandPalette()"
          title="Cari cepat (Ctrl+K)"
          aria-label="Cari cepat atau lompat ke menu (Ctrl+K)"
        >
          <x-ui.icon name="search" size="16" />
          <span class="db-cmd-trigger__text">Cari cepat...</span>
          <span class="db-cmd-trigger__kbd">Ctrl K</span>
        </button>

        <div class="db-top__utils">
          <a
            href="{{ route('panduan') }}"
            class="db-top-icon-btn"
            title="Panduan PRISMA"
            aria-label="Panduan PRISMA"
          >
            <x-ui.icon name="circle-question-mark" size="20" />
          </a>

          <button
            type="button"
            class="db-top-icon-btn {{ $activeTab === 'activities' ? 'is-active' : '' }}"
            id="activitiesTopBtn"
            data-nav-id="activities"
            data-nav-label="Aktivitas"
            data-urgent-todos="{{ $inboxUrgent }}"
            onclick="switchTab('activities', 'Aktivitas')"
            title="{{ $inboxTitle }}"
            aria-label="{{ $inboxTitle }}"
            @if ($activeTab === 'activities') aria-current="page" @endif
          >
            <x-ui.icon name="inbox" size="20" />
            <span
              id="inboxBadgeCount"
              class="db-top-icon-btn__badge"
              @if ($inboxUnread <= 0) hidden @endif
            >{{ $inboxUnread > 9 ? '9+' : $inboxUnread }}</span>
            <span
              id="inboxUrgentDot"
              class="db-top-icon-btn__dot"
              aria-hidden="true"
              @if ($inboxUnread > 0 || $inboxUrgent <= 0) hidden @endif
            ></span>
          </button>
        </div>

        <button
          type="button"
          class="db-acct-btn"
          id="acctMenuBtn"
          onclick="toggleAccountMenu(event)"
          title="{{ $user->name }}"
          aria-label="Menu akun {{ $user->name }}"
          aria-expanded="false"
          aria-haspopup="menu"
        >
          @if ($myPhoto)
            <img class="db-acct-photo" src="{{ $myPhoto }}" alt="{{ $user->name }}">
          @else
            <span class="ui-avatar db-acct-avatar">{{ $initials }}</span>
          @endif
        </button>

        <div class="db-acct-menu" id="acctMenu" role="menu" aria-label="Menu akun">
          <div class="db-acct-menu__head">
            <div class="db-acct-menu__name" title="{{ $user->name }}">{{ $user->name }}</div>
            <div class="db-acct-menu__email" title="{{ $user->email }}">{{ $user->email }}</div>
          </div>

          <div class="db-acct-menu__sep" role="separator"></div>

          <button type="button" class="db-acct-menu__item" role="menuitem" onclick="switchTab('profile', 'Akun Saya'); closeAccountMenu();">
            <x-ui.icon name="circle-user" size="16" />
            <span>Akun Saya</span>
          </button>

          <button type="button" class="db-acct-menu__item" role="menuitem" onclick="switchTab('settings', 'Pengaturan'); closeAccountMenu();">
            <x-ui.icon name="settings" size="16" />
            <span>Pengaturan</span>
          </button>

          <a href="{{ route('landing') }}" class="db-acct-menu__item" role="menuitem">
            <x-ui.icon name="house" size="16" />
            <span>Halaman Beranda</span>
          </a>

          <div class="db-acct-menu__sep" role="separator"></div>

          <button type="button" class="db-acct-menu__item db-acct-menu__item--danger" role="menuitem" onclick="openLogoutModal()">
            <x-ui.icon name="log-out" size="16" />
            <span>Keluar</span>
          </button>
        </div>
      </div>
    </header>

    <!-- INDEPENDENT MAIN SCROLL VIEWPORT -->
    <main class="db-scroll" id="dbScroll">
      <div class="db-container" id="dbMainContainer">
        @include('dashboard.partials.active-content')
      </div>
    </main>
  </div>
</div>

<!-- GLOBAL MODAL: LIGHTBOX FOTO PROFIL -->
<div id="modalPhotoLightbox" class="db-modal" style="z-index:120;" onclick="if(event.target===this)closeModal('modalPhotoLightbox')">
  <div class="db-modal__panel" style="max-width:440px;">
    <div class="db-card__head">
      <h3 id="photoLightboxTitle" class="db-card__title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Foto Profil</h3>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalPhotoLightbox')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>
    <div class="db-card__body" style="display:grid;place-items:center;padding:16px;">
      <img id="photoLightboxImg" src="" alt="" style="max-width:100%;max-height:70vh;border-radius:12px;object-fit:contain;border:1px solid var(--u-line);">
    </div>
  </div>
</div>

<!-- GLOBAL MODAL: PREVIEW PDF (surat & CV) -->
<div id="modalPreviewPdf" class="db-modal" onclick="if(event.target===this)closePdfPreview()">
  <div class="db-modal__panel db-modal__panel--pdf">
    <div class="db-card__head">
      <div style="display:flex;align-items:center;gap:10px;min-width:0;">
        <x-ui.icon name="file-pdf-box" size="20" style="color:#dc2626;" />
        <div style="min-width:0;">
          <h3 id="pdfPreviewTitle" class="db-card__title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Preview Dokumen PDF</h3>
          <div class="db-card__sub">Pratinjau dokumen arsip resmi PRISMA BPS</div>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <a id="pdfPreviewDownloadBtn" href="#" class="db-btn db-btn--primary db-btn--sm">
          <span>Unduh PDF</span>
        </a>
        <button type="button" class="db-icon-btn" onclick="closePdfPreview()" aria-label="Tutup">
          <x-ui.icon name="x" size="16" />
        </button>
      </div>
    </div>
    <iframe id="pdfPreviewFrame" class="db-pdf-frame" title="Pratinjau PDF" src="about:blank"></iframe>
  </div>
</div>

<!-- GLOBAL MODAL: DETAIL AKTIVITAS INBOX -->
<div id="modalActivityDetail" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="actDetailTitle" onclick="if(event.target===this)closeModal('modalActivityDetail')">
  <div class="db-modal__panel" style="max-width:540px;">
    <div class="db-card__head">
      <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;min-width:0;">
        <span id="actDetailCategory" class="ui-chip">Aktivitas</span>
        <span id="actDetailReadChip" class="ui-chip" style="font-size:11px;">Sudah dibaca</span>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalActivityDetail')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>
    <div class="db-card__body" style="display:grid;gap:16px;">
      <div style="display:grid;gap:6px;">
        <h3 id="actDetailTitle" style="margin:0;font-size:16px;line-height:1.4;color:var(--p-heading);font-weight:600;">Detail Aktivitas</h3>
        <p id="actDetailDesc" style="margin:0;font-size:13.5px;line-height:1.55;color:var(--p-body);"></p>
      </div>

      <dl class="db-grid-2" style="margin:0;padding:14px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;gap:12px 16px;">
        <div>
          <dt style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Waktu</dt>
          <dd id="actDetailTime" style="margin:2px 0 0;font-weight:500;color:var(--u-ink);font-variant-numeric:tabular-nums;">-</dd>
        </div>
        <div>
          <dt style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Pelaku</dt>
          <dd id="actDetailActor" style="margin:2px 0 0;font-weight:500;color:var(--u-ink);">-</dd>
        </div>
        <div id="actDetailInternWrap" style="display:none;">
          <dt style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Peserta Terkait</dt>
          <dd id="actDetailIntern" style="margin:2px 0 0;font-weight:500;color:var(--u-ink);">-</dd>
        </div>
        <div id="actDetailMentorWrap" style="display:none;">
          <dt style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Pembimbing Terkait</dt>
          <dd id="actDetailMentor" style="margin:2px 0 0;font-weight:500;color:var(--u-ink);">-</dd>
        </div>
      </dl>

      <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
        <button type="button" id="actDetailToggleReadBtn" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleCurrentActivityDetailRead()">Tandai belum dibaca</button>
        <div style="display:flex;align-items:center;gap:8px;">
          <button type="button" class="db-btn db-btn--sm" onclick="closeModal('modalActivityDetail')">Tutup</button>
          <a id="actDetailTargetBtn" href="#" class="db-btn db-btn--primary db-btn--sm" style="display:none;" onclick="closeModal('modalActivityDetail')">
            <span id="actDetailTargetLabel">Buka Halaman Terkait</span>
            <x-ui.icon name="arrow-right" size="14" />
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- GLOBAL MODAL: KONFIRMASI KELUAR (3-state morph selaras dengan halaman login) -->
<div id="modalLogout" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="logoutModalTitle" onclick="if(event.target===this)closeLogoutModal()">
  <div class="db-modal__panel db-logout-panel">
    <div class="db-card__head">
      <div style="display:flex;align-items:center;gap:10px;min-width:0;">
        <span class="db-logout-badge" aria-hidden="true">
          <x-ui.icon name="log-out" size="17" />
        </span>
        <div style="min-width:0;">
          <h3 class="db-card__title" id="logoutModalTitle">Keluar dari PRISMA?</h3>
          <div class="db-card__sub">Akhiri sesi aktif Anda pada perangkat ini</div>
        </div>
      </div>
      <button type="button" id="logoutCloseBtn" class="db-icon-btn" onclick="closeLogoutModal()" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>
    <form id="logoutForm" action="{{ route('logout') }}" method="POST" class="db-card__body" style="display:grid;gap:16px;">
      @csrf
      <div class="db-logout-account">
        @if ($myPhoto)
          <img class="db-logout-account__avatar" src="{{ $myPhoto }}" alt="{{ $user->name }}">
        @else
          <span class="ui-avatar db-logout-account__avatar--fallback">{{ $initials }}</span>
        @endif
        <div style="min-width:0;flex:1;">
          <div class="db-logout-account__name" title="{{ $user->name }}">{{ $user->name }}</div>
          <div class="db-logout-account__meta" title="{{ $user->email }}">{{ $user->email }}</div>
        </div>
      </div>
      <p style="margin:0;font-size:13.5px;line-height:1.55;color:var(--u-muted);">
        Sesi Anda akan ditutup dengan aman dan Anda akan diarahkan kembali ke halaman masuk.
      </p>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" id="logoutCancelBtn" class="db-btn" onclick="closeLogoutModal()">Batal</button>
        <button type="submit" id="logoutSubmitBtn" class="db-btn db-btn--danger db-morph-btn" data-state="idle" aria-busy="false">
          <span class="db-morph-btn__state db-morph-btn__state--idle">
            <x-ui.icon name="log-out" size="15" />
            <span>Keluar</span>
          </span>
          <span class="db-morph-btn__state db-morph-btn__state--loading" aria-hidden="true">
            <span class="db-morph-spinner"></span>
            <span>Mengakhiri sesi...</span>
          </span>
          <span class="db-morph-btn__state db-morph-btn__state--success" aria-hidden="true">
            <x-ui.icon name="check" size="16" class="db-morph-check" />
            <span>Sesi berakhir</span>
          </span>
        </button>
      </div>
      <span class="sr-only" id="logoutLiveStatus" role="status" aria-live="polite"></span>
    </form>
  </div>
</div>

<!-- GLOBAL MODAL: KONFIRMASI TINDAKAN (pengganti browser confirm()) -->
<div id="modalConfirm" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" onclick="if(event.target===this)closeModal('modalConfirm')">
  <div class="db-modal__panel" style="max-width:420px;">
    <div class="db-card__head">
      <h3 class="db-card__title" id="confirmTitle">Konfirmasi Tindakan</h3>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalConfirm')" aria-label="Tutup">
        <x-ui.icon name="x" size="16" />
      </button>
    </div>
    <div class="db-card__body" style="display:grid;gap:16px;">
      <p id="confirmMessage" style="margin:0;font-size:13.5px;line-height:1.55;color:var(--u-ink);"></p>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" class="db-btn" onclick="closeModal('modalConfirm')">Batal</button>
        <button type="button" id="confirmProceedBtn" class="db-btn db-btn--primary">Lanjutkan</button>
      </div>
    </div>
  </div>
</div>

<div id="dbTabModals">
  @include('dashboard.partials.modals')
</div>

@if ($cred = session('credential'))
<!-- MODAL: KATA SANDI SEMENTARA (hanya sekali; tidak tertutup lewat klik luar / Escape) -->
<div id="modalCredential" class="db-modal is-open" role="dialog" aria-modal="true" aria-labelledby="credentialTitle">
  <div class="db-modal__panel" style="max-width:440px;">
    <div class="db-card__head">
      <div>
        <h3 class="db-card__title" id="credentialTitle">Kata sandi sementara {{ $cred['name'] }}</h3>
        <div class="db-card__sub">Hanya ditampilkan sekali. Salin dan kirimkan ke pemilik akun sekarang.</div>
      </div>
    </div>
    <div class="db-card__body" style="display:grid;gap:14px;">
      <dl style="margin:0;display:grid;grid-template-columns:auto 1fr;gap:8px 14px;font-size:13.5px;">
        <dt style="color:var(--u-muted);">Email</dt><dd style="margin:0;">{{ $cred['email'] }}</dd>
        <dt style="color:var(--u-muted);">Kata sandi</dt><dd style="margin:0;font-family:var(--font-mono);font-weight:600;">{{ $cred['password'] }}</dd>
      </dl>
      <div style="display:flex;justify-content:flex-end;gap:8px;">
        <button type="button" class="db-btn" data-copy="{{ 'Email: ' . $cred['email'] . "
Kata sandi: " . $cred['password'] }}" onclick="copyCredential(this)">Salin</button>
        <button type="button" class="db-btn db-btn--primary" onclick="closeModal('modalCredential')">Sudah saya catat</button>
      </div>
    </div>
  </div>
</div>
@endif

<!-- FLOATING TOAST STACK (auto-dismiss dengan garis hitung mundur + pause on hover) -->
<div id="dbToastStack" class="db-toast-stack" aria-live="polite" aria-atomic="false"></div>

<!-- GLOBAL COMMAND PALETTE (Ctrl+K / /) -->
<div id="modalCommandPalette" class="db-cmd-modal" role="dialog" aria-modal="true" aria-label="Pencarian cepat PRISMA" onclick="if(event.target===this)closeCommandPalette()">
  <div class="db-cmd-panel">
    <div class="db-cmd-head">
      <x-ui.icon name="search" size="16" />
      <input id="cmdSearchInput" type="search" placeholder="Cari menu, peserta, pembimbing, proyek, atau surat..." autocomplete="off">
      <span class="db-cmd-trigger__kbd">ESC</span>
    </div>
    <div id="cmdResults" class="db-cmd-results" role="listbox"></div>
    <div class="db-cmd-foot">
      <span><kbd class="db-cmd-trigger__kbd">↑↓</kbd> pilih <kbd class="db-cmd-trigger__kbd">Enter</kbd> buka</span>
      <span>PRISMA Quick Jump</span>
    </div>
  </div>
</div>

<script type="module" src="{{ asset('assets/diagrams/mount.js') }}"></script>
<script src="{{ asset('assets/ui/fields/fields.js') }}" defer></script>
<script>
  const SIDEBAR_MOBILE_MAX_WIDTH = 1080;
  const isMobileSidebarViewport = () => window.innerWidth <= SIDEBAR_MOBILE_MAX_WIDTH;
  window.__prismaPrefs = @json($prismaPrefsPayload);
  window.__prismaWidgets = @json($user->widgetPreferences());
  window.__prismaWidgetPreset = @json($user->activeWidgetPreset());

  (function () {
    const rawSaved = localStorage.getItem('prisma_sidebar_collapsed');
    const savedCollapsed = rawSaved !== null
      ? rawSaved === '1'
      : Boolean(window.__prismaPrefs && window.__prismaPrefs.sidebar_collapsed);
    if (savedCollapsed && !isMobileSidebarViewport()) {
      document.body.classList.add('is-collapsed');
    }
  })();

  function handleBrandClick(event) {
    if (document.body.classList.contains('is-collapsed') && !isMobileSidebarViewport()) {
      event.preventDefault();
      toggleSidebar();
      return;
    }
    switchTab('overview');
  }

  function toggleSidebar() {
    if (isMobileSidebarViewport()) {
      document.body.classList.toggle('is-mobile-open');
      return;
    }
    const collapsed = document.body.classList.toggle('is-collapsed');
    localStorage.setItem('prisma_sidebar_collapsed', collapsed ? '1' : '0');
  }

  function closeMobileSidebar() {
    document.body.classList.remove('is-mobile-open');
  }

  function toggleAccountMenu(event) {
    event.stopPropagation();
    closeAllActionMenus();
    const menu = document.getElementById('acctMenu');
    const btn = document.getElementById('acctMenuBtn');
    if (menu) {
      const open = menu.classList.toggle('is-open');
      if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  }

  function closeAccountMenu() {
    const menu = document.getElementById('acctMenu');
    const btn = document.getElementById('acctMenuBtn');
    if (menu) menu.classList.remove('is-open');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  // Astryx-style Reusable Action Dropdown Menus (smart viewport positioning + keyboard nav)
  let openActionMenuEl = null;

  function closeAllActionMenus(exceptMenu) {
    document.querySelectorAll('[data-action-menu].is-open').forEach(function (menu) {
      if (exceptMenu && menu === exceptMenu) return;
      menu.classList.remove('is-open');
      const trig = menu.querySelector('[data-action-trigger]');
      const pop = menu.querySelector('[data-action-popover]');
      if (trig) trig.setAttribute('aria-expanded', 'false');
      if (pop) {
        pop.classList.remove('is-open', 'is-up');
      }
    });
    if (!exceptMenu) openActionMenuEl = null;
  }

  function positionActionPopover(menu) {
    const trig = menu.querySelector('[data-action-trigger]');
    const pop = menu.querySelector('[data-action-popover]');
    if (!trig || !pop) return;

    const zoom = parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--db-zoom')) || 1;
    const tr = trig.getBoundingClientRect();
    const popW = pop.offsetWidth * zoom;
    const popH = pop.offsetHeight * zoom;
    const gap = 6;
    const pad = 12;
    const vw = window.innerWidth;
    const vh = window.innerHeight;

    const align = pop.getAttribute('data-align') || 'right';
    let left = align === 'left' ? tr.left : (tr.right - popW);
    if (left < pad) left = pad;
    if (left + popW > vw - pad) left = Math.max(pad, vw - pad - popW);

    const spaceBelow = vh - tr.bottom - pad;
    const spaceAbove = tr.top - pad;
    const flipUp = spaceBelow < popH + gap && spaceAbove > spaceBelow;
    const top = flipUp
      ? Math.max(pad, tr.top - popH - gap)
      : Math.max(pad, Math.min(vh - pad - popH, tr.bottom + gap));

    pop.classList.toggle('is-up', flipUp);
    pop.style.left = (left / zoom) + 'px';
    pop.style.top = (top / zoom) + 'px';
  }

  function toggleActionMenu(menu) {
    if (!menu) return;
    const willOpen = !menu.classList.contains('is-open');
    closeAccountMenu();
    closeAllActionMenus(willOpen ? menu : null);
    if (!willOpen) return;

    const trig = menu.querySelector('[data-action-trigger]');
    const pop = menu.querySelector('[data-action-popover]');
    if (!trig || !pop) return;

    menu.classList.add('is-open');
    trig.setAttribute('aria-expanded', 'true');
    positionActionPopover(menu);
    pop.classList.add('is-open');
    openActionMenuEl = menu;
  }

  document.addEventListener('click', function (e) {
    const trig = e.target.closest('[data-action-trigger]');
    if (trig) {
      e.preventDefault();
      e.stopPropagation();
      toggleActionMenu(trig.closest('[data-action-menu]'));
      return;
    }

    const closeTarget = e.target.closest('[data-action-close]');
    if (closeTarget && closeTarget.closest('[data-action-popover]')) {
      closeAllActionMenus();
      return;
    }

    if (openActionMenuEl && !e.target.closest('[data-action-popover]')) {
      closeAllActionMenus();
    }
  });

  document.addEventListener('keydown', function (e) {
    if (!openActionMenuEl) return;
    const pop = openActionMenuEl.querySelector('[data-action-popover]');
    const trig = openActionMenuEl.querySelector('[data-action-trigger]');
    if (!pop) return;
    const items = Array.from(pop.querySelectorAll('[role="menuitem"]:not([disabled])'));
    if (!items.length) return;
    const idx = items.indexOf(document.activeElement);

    if (e.key === 'ArrowDown') {
      e.preventDefault();
      items[(idx + 1) % items.length].focus();
    } else if (e.key === 'ArrowUp') {
      e.preventDefault();
      items[(idx - 1 + items.length) % items.length].focus();
    } else if (e.key === 'Home') {
      e.preventDefault();
      items[0].focus();
    } else if (e.key === 'End') {
      e.preventDefault();
      items[items.length - 1].focus();
    } else if (e.key === 'Escape') {
      e.preventDefault();
      closeAllActionMenus();
      if (trig) trig.focus();
    }
  });

  window.addEventListener('resize', function () {
    if (openActionMenuEl) positionActionPopover(openActionMenuEl);
  });
  document.addEventListener('scroll', function (e) {
    if (openActionMenuEl && !e.target?.closest?.('[data-action-popover]')) {
      closeAllActionMenus();
    }
  }, true);

  document.addEventListener('click', function (e) {
    const menu = document.getElementById('acctMenu');
    const btn = document.getElementById('acctMenuBtn');
    if (menu && menu.classList.contains('is-open') && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
      closeAccountMenu();
    }
  });

  const cmdItems = @json($cmdItems);
  const tabMetaMap = @json($tabMeta);
  const internsSubTabs = @json(\App\Support\DashboardNavigation::INTERNS_SUB_TABS);
  const mentorsSubTabs = @json(\App\Support\DashboardNavigation::MENTORS_SUB_TABS);
  const projectsSubTabs = @json(\App\Support\DashboardNavigation::PROJECTS_SUB_TABS);
  let currentTab = @json($activeTab);

  // Floating Toast System dengan countdown progress bar & pause-on-hover
  @php
    $toastIcons = collect([
        'ok' => ['check', 16],
        'err' => ['circle-alert', 16],
        'warn' => ['triangle-alert', 16],
        'info' => ['info', 16],
        'close' => ['x', 14],
    ])->map(fn (array $cfg) => svg('lucide-' . $cfg[0], 'ic ic-svg ic-' . $cfg[1], ['width' => $cfg[1], 'height' => $cfg[1], 'aria-hidden' => 'true'])->toHtml())->all();
  @endphp
  const toastStack = document.getElementById('dbToastStack');
  const toastIcons = @json($toastIcons);
  function showToast(message, type, duration) {
    if (!toastStack || !message) return;
    const tone = ['ok', 'err', 'warn', 'info'].includes(type) ? type : 'ok';
    const ms = Number(duration) || (tone === 'err' ? 7000 : 4800);

    const el = document.createElement('div');
    el.className = 'db-toast-item db-toast-item--' + tone;
    el.setAttribute('role', tone === 'err' ? 'alert' : 'status');
    el.style.setProperty('--toast-ms', ms + 'ms');

    const iconWrap = document.createElement('span');
    iconWrap.className = 'db-toast-item__icon';
    iconWrap.innerHTML = toastIcons[tone];

    const body = document.createElement('div');
    body.className = 'db-toast-item__body';
    if (Array.isArray(message)) {
      message.forEach(function (line) {
        const div = document.createElement('div');
        div.textContent = String(line);
        body.appendChild(div);
      });
    } else {
      body.textContent = String(message);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'db-toast-item__close';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = toastIcons.close;

    const bar = document.createElement('div');
    bar.className = 'db-toast-item__bar';
    const fill = document.createElement('span');
    fill.className = 'db-toast-item__fill';
    bar.appendChild(fill);

    el.appendChild(iconWrap);
    el.appendChild(body);
    el.appendChild(closeBtn);
    el.appendChild(bar);
    toastStack.appendChild(el);

    let remaining = ms;
    let startedAt = Date.now();
    let timer = null;
    let dismissed = false;

    function dismiss() {
      if (dismissed) return;
      dismissed = true;
      clearTimeout(timer);
      el.classList.add('is-leaving');
      setTimeout(function () { el.remove(); }, 220);
    }

    function startTimer() {
      startedAt = Date.now();
      clearTimeout(timer);
      timer = setTimeout(dismiss, remaining);
      el.classList.remove('is-paused');
    }

    function pauseTimer() {
      if (dismissed) return;
      clearTimeout(timer);
      remaining = Math.max(0, remaining - (Date.now() - startedAt));
      el.classList.add('is-paused');
    }

    closeBtn.addEventListener('click', dismiss);
    el.addEventListener('mouseenter', pauseTimer);
    el.addEventListener('mouseleave', startTimer);
    el.addEventListener('focusin', pauseTimer);
    el.addEventListener('focusout', startTimer);

    requestAnimationFrame(function () {
      el.classList.add('is-shown');
      startTimer();
    });
  }
  window.showToast = showToast;

  @if (session('login_welcome'))
    showToast('Berhasil masuk sebagai ' + @json(session('login_welcome')) + '.', 'ok', 4200);
  @endif
  @if (session('status'))
    showToast(@json(session('status')), 'ok', 4800);
  @endif
  @if ($errors->any())
    showToast(@json($errors->all()), 'err', 7000);
  @endif

  // Saring baris lokal di tab tertentu
  function filterTabRows(tabId, rawQuery) {
    const q = String(rawQuery || '').trim().toLowerCase();
    const panel = document.querySelector('[data-tab-panel="' + tabId + '"]');
    if (!panel) return;
    const rows = panel.querySelectorAll('[data-searchable-row]');
    let shown = 0;
    rows.forEach(row => {
      const hit = !q || (row.getAttribute('data-searchable-row') || '').toLowerCase().includes(q);
      row.style.display = hit ? '' : 'none';
      if (hit) shown++;
    });
    let empty = panel.querySelector(':scope > .db-search-empty');
    if (!empty) {
      empty = document.createElement('div');
      empty.className = 'db-search-empty';
      panel.appendChild(empty);
    }
    empty.textContent = 'Tidak ada hasil untuk "' + rawQuery.trim() + '" di halaman ini.';
    empty.hidden = !(q && rows.length && !shown);
  }

  // Bind semua input pencarian lokal di tiap tab (aman dipanggil ulang setelah App-Shell swap)
  function bindLocalTabSearches(scope) {
    const root = scope || document;
    root.querySelectorAll('[data-tab-search]:not([data-search-bound])').forEach(function (input) {
      input.setAttribute('data-search-bound', '1');
      input.addEventListener('input', function () {
        const targetTab = input.getAttribute('data-tab-search');
        if (targetTab === 'projects' && typeof applyProjectFilters === 'function') {
          applyProjectFilters();
        } else if (targetTab === 'archives' && typeof applyArchiveFilters === 'function') {
          applyArchiveFilters();
        } else if (targetTab === 'interns' && typeof applyInternFilters === 'function') {
          applyInternFilters();
        } else if (targetTab === 'mentors') {
          if (input.id === 'assignLocalSearch' && typeof applyAssignFilters === 'function') {
            applyAssignFilters();
          } else if (typeof applyMentorFilters === 'function') {
            applyMentorFilters();
          } else {
            filterTabRows(targetTab, input.value);
          }
        } else {
          filterTabRows(targetTab, input.value);
        }
      });
    });
  }

  function applyQuerySearchFromUrl(urlStr) {
    const q = new URL(urlStr || window.location.href, window.location.origin).searchParams.get('q');
    if (!q) return;
    const localInput = document.querySelector('[data-tab-panel="' + currentTab + '"] [data-tab-search]');
    if (localInput) {
      localInput.value = q;
      localInput.dispatchEvent(new Event('input', { bubbles: true }));
    }
  }

  bindLocalTabSearches(document);
  applyQuerySearchFromUrl(window.location.href);

  // Global Command Palette
  const cmdModal = document.getElementById('modalCommandPalette');
  const cmdInput = document.getElementById('cmdSearchInput');
  const cmdResults = document.getElementById('cmdResults');
  let cmdFiltered = [];
  let cmdActiveIdx = 0;

  function renderCommandResults(q) {
    if (!cmdResults) return;
    const term = String(q || '').trim().toLowerCase();
    cmdFiltered = term
      ? cmdItems.filter(it => it.search.includes(term)).slice(0, 14)
      : cmdItems.filter(it => it.group === 'Navigasi');
    cmdActiveIdx = 0;

    if (!cmdFiltered.length) {
      cmdResults.innerHTML = '<div class="db-search-empty">Tidak ada hasil untuk "' + term.replace(/</g, '&lt;') + '".</div>';
      return;
    }

    let html = '';
    let lastGroup = '';
    cmdFiltered.forEach(function (it, idx) {
      if (it.group !== lastGroup) {
        html += '<div class="db-cmd-group">' + it.group + '</div>';
        lastGroup = it.group;
      }
      html += '<button type="button" class="db-cmd-item' + (idx === 0 ? ' is-selected' : '') + '" data-cmd-idx="' + idx + '" role="option">'
        + '<span class="db-cmd-item__left"><span class="db-cmd-item__title">' + it.title.replace(/</g, '&lt;') + '</span></span>'
        + '<span class="db-cmd-item__meta">' + (it.meta || '').replace(/</g, '&lt;') + '</span>'
        + '</button>';
    });
    cmdResults.innerHTML = html;

    cmdResults.querySelectorAll('[data-cmd-idx]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        executeCommandItem(cmdFiltered[Number(btn.getAttribute('data-cmd-idx'))]);
      });
    });
  }

  function executeCommandItem(item) {
    if (!item) return;
    closeCommandPalette();
    if (item.tab === currentTab && item.query) {
      const localInput = document.querySelector('[data-tab-search="' + item.tab + '"]');
      if (localInput) {
        localInput.value = item.query;
        localInput.dispatchEvent(new Event('input', { bubbles: true }));
        localInput.focus();
      }
      return;
    }
    switchTab(item.tab, null, item.query || '');
  }

  function openCommandPalette() {
    if (!cmdModal) return;
    closeAccountMenu();
    cmdModal.classList.add('is-open');
    if (cmdInput) {
      cmdInput.value = '';
      renderCommandResults('');
      setTimeout(function () { cmdInput.focus(); }, 20);
    }
  }

  function closeCommandPalette() {
    if (cmdModal) cmdModal.classList.remove('is-open');
  }

  if (cmdInput) {
    cmdInput.addEventListener('input', function () {
      renderCommandResults(cmdInput.value);
    });
    cmdInput.addEventListener('keydown', function (e) {
      if (!cmdFiltered.length) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        cmdActiveIdx = (cmdActiveIdx + (e.key === 'ArrowDown' ? 1 : -1) + cmdFiltered.length) % cmdFiltered.length;
        cmdResults.querySelectorAll('[data-cmd-idx]').forEach(function (btn, i) {
          btn.classList.toggle('is-selected', i === cmdActiveIdx);
          if (i === cmdActiveIdx) btn.scrollIntoView({ block: 'nearest' });
        });
      } else if (e.key === 'Enter') {
        e.preventDefault();
        executeCommandItem(cmdFiltered[cmdActiveIdx]);
      }
    });
  }

  // =========================================================================
  // App-Shell Partial Navigation + Intent Prefetch + Progress + Delayed Skeletons
  // =========================================================================
  const dashboardBaseUrl = @json(route('dashboard'));
  const dashboardPathname = new URL(dashboardBaseUrl, window.location.origin).pathname;
  const navCache = new Map();       // normalizedUrl -> { html, ts }
  const navInflight = new Map();    // normalizedUrl -> Promise<string|null>
  const NAV_CACHE_TTL_MS = 20000;
  const NAV_CACHE_MAX = 12;
  const SKELETON_DELAY_MS = 150;
  const SWAP_LOADING_DELAY_MS = 120;
  const PREFETCH_HOVER_MS = 75;
  let activeNavController = null;
  let activeNavSeq = 0;
  let skeletonTimer = null;
  let swapDimTimer = null;
  let progressTrickleTimer = null;
  let progressHideTimer = null;

  // =========================================================================
  // Sliding Pill Indicator untuk semua .db-seg-nav
  // =========================================================================
  const segNavResizeObserver = typeof ResizeObserver === 'function'
    ? new ResizeObserver(function (entries) {
        entries.forEach(function (entry) {
          syncSegNavIndicator(entry.target, false);
        });
      })
    : null;

  function ensureSegNavIndicator(nav) {
    if (!nav) return null;
    nav.classList.add('has-indicator');
    let indicator = nav.querySelector(':scope > .db-seg-nav__indicator');
    if (!indicator) {
      indicator = document.createElement('span');
      indicator.className = 'db-seg-nav__indicator';
      indicator.setAttribute('aria-hidden', 'true');
      nav.prepend(indicator);
    }
    if (segNavResizeObserver && !nav.dataset.segObserved) {
      nav.dataset.segObserved = '1';
      segNavResizeObserver.observe(nav);
    }
    return indicator;
  }

  function syncSegNavIndicator(nav, animate) {
    if (!nav) return;
    const indicator = ensureSegNavIndicator(nav);
    if (!indicator) return;

    const activeEl = nav.querySelector(':scope > a.is-active, :scope > button.is-active');
    if (!activeEl || activeEl.offsetWidth === 0 || activeEl.offsetHeight === 0) {
      indicator.classList.remove('is-ready');
      return;
    }

    const shouldAnimate = Boolean(animate) && indicator.classList.contains('is-ready');
    if (!shouldAnimate) {
      indicator.classList.add('is-no-anim');
    }

    indicator.style.width = activeEl.offsetWidth + 'px';
    indicator.style.height = activeEl.offsetHeight + 'px';
    indicator.style.transform = 'translate3d(' + activeEl.offsetLeft + 'px, ' + activeEl.offsetTop + 'px, 0)';
    indicator.classList.add('is-ready');

    if (!shouldAnimate) {
      void indicator.offsetWidth;
      requestAnimationFrame(function () {
        indicator.classList.remove('is-no-anim');
      });
    }
  }
  window.syncSegNavIndicator = syncSegNavIndicator;

  function initSegNavIndicators(scope) {
    (scope || document).querySelectorAll('.db-seg-nav').forEach(function (nav) {
      syncSegNavIndicator(nav, false);
    });
  }

  initSegNavIndicators(document);
  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(function () {
      initSegNavIndicators(document);
    });
  }
  if (!segNavResizeObserver) {
    window.addEventListener('resize', function () {
      initSegNavIndicators(document);
    });
  }

  function normalizeDashboardUrl(rawUrl) {
    const u = new URL(rawUrl, window.location.origin);
    u.hash = '';
    return u.toString();
  }

  function inferTabFromUrl(rawUrl) {
    const u = new URL(rawUrl, window.location.origin);
    if (u.pathname.startsWith(dashboardPathname + '/interns/')) {
      return 'intern-detail';
    }
    if (u.pathname.startsWith(dashboardPathname + '/mentors/')) {
      return 'mentor-detail';
    }
    return u.searchParams.get('tab') || 'overview';
  }

  function isSameOriginDashboardUrl(rawUrl) {
    try {
      const u = new URL(rawUrl, window.location.origin);
      if (u.origin !== window.location.origin) return false;
      if (u.pathname === dashboardPathname) return true;
      if (/^\/dashboard\/interns\/\d+\/?$/.test(u.pathname)) return true;
      if (/^\/dashboard\/mentors\/\d+\/?$/.test(u.pathname)) return true;
      return false;
    } catch (_) {
      return false;
    }
  }

  function startNavProgress() {
    const wrap = document.getElementById('dbNavProgress');
    const bar = document.getElementById('dbNavProgressBar');
    if (!wrap || !bar) return;
    clearTimeout(progressHideTimer);
    clearInterval(progressTrickleTimer);
    bar.style.transition = 'none';
    bar.style.transform = 'scaleX(0)';
    void bar.offsetWidth;
    wrap.classList.add('is-active');
    bar.style.transition = 'transform 220ms cubic-bezier(0.22, 1, 0.36, 1)';
    let pct = 0.22;
    bar.style.transform = 'scaleX(' + pct + ')';
    progressTrickleTimer = setInterval(function () {
      pct = Math.min(0.88, pct + (0.88 - pct) * 0.24);
      bar.style.transform = 'scaleX(' + pct + ')';
    }, 180);
  }

  function finishNavProgress() {
    const wrap = document.getElementById('dbNavProgress');
    const bar = document.getElementById('dbNavProgressBar');
    if (!wrap || !bar) return;
    clearInterval(progressTrickleTimer);
    bar.style.transition = 'transform 150ms var(--ease)';
    bar.style.transform = 'scaleX(1)';
    clearTimeout(progressHideTimer);
    progressHideTimer = setTimeout(function () {
      wrap.classList.remove('is-active');
      setTimeout(function () {
        if (!wrap.classList.contains('is-active')) {
          bar.style.transition = 'none';
          bar.style.transform = 'scaleX(0)';
        }
      }, 200);
    }, 140);
  }

  function renderTopBreadcrumbs(crumbs) {
    const listEl = document.getElementById('dbTopCrumbs');
    if (!listEl || !Array.isArray(crumbs) || !crumbs.length) return;
    listEl.textContent = '';
    crumbs.forEach(function (crumb, index) {
      const isLast = index === crumbs.length - 1;
      if (index > 0) {
        const sep = document.createElement('li');
        sep.className = 'db-top__sep';
        sep.setAttribute('aria-hidden', 'true');
        sep.textContent = '/';
        listEl.appendChild(sep);
      }
      const li = document.createElement('li');
      li.className = 'db-top__crumb' + (isLast ? ' db-top__crumb--current' : '');
      const label = crumb && crumb.label ? String(crumb.label) : '';
      if (!isLast && crumb && crumb.tab) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'db-top__link';
        btn.textContent = label;
        btn.addEventListener('click', function () {
          switchTab(String(crumb.tab), label);
        });
        li.appendChild(btn);
      } else if (isLast) {
        const span = document.createElement('span');
        span.className = 'db-top__title';
        span.id = 'dbTopTitle';
        span.setAttribute('aria-current', 'page');
        span.title = label;
        span.textContent = label;
        li.appendChild(span);
      } else {
        const span = document.createElement('span');
        span.className = 'db-top__group';
        if (index === 0) span.id = 'dbTopGroup';
        span.textContent = label;
        li.appendChild(span);
      }
      listEl.appendChild(li);
    });
  }

  function setOptimisticShellState(tabId, labelOverride, breadcrumbsOverride) {
    const navMatchTab = internsSubTabs.includes(tabId)
      ? 'interns'
      : (mentorsSubTabs.includes(tabId)
        ? 'mentors'
        : (projectsSubTabs.includes(tabId) ? 'projects' : tabId));
    document.querySelectorAll('[data-nav-id]').forEach(function (btn) {
      const hit = btn.getAttribute('data-nav-id') === navMatchTab;
      btn.classList.toggle('is-active', hit);
      if (hit) btn.setAttribute('aria-current', 'page');
      else btn.removeAttribute('aria-current');
    });
    const meta = tabMetaMap[tabId];
    let crumbs = Array.isArray(breadcrumbsOverride) && breadcrumbsOverride.length
      ? breadcrumbsOverride
      : (meta && Array.isArray(meta.breadcrumbs) ? meta.breadcrumbs.map(function (c) { return Object.assign({}, c); }) : null);
    if (crumbs && crumbs.length && labelOverride && !breadcrumbsOverride) {
      crumbs[crumbs.length - 1].label = labelOverride;
    }
    if (crumbs && crumbs.length) {
      renderTopBreadcrumbs(crumbs);
      return;
    }
    const groupEl = document.getElementById('dbTopGroup');
    const titleEl = document.getElementById('dbTopTitle');
    if (groupEl && meta && meta.group) groupEl.textContent = meta.group;
    if (titleEl && (labelOverride || (meta && meta.title))) {
      titleEl.textContent = labelOverride || meta.title;
    }
  }

  function buildSkeletonHtml(tabId) {
    if (tabId === 'overview') {
      return '<div class="db-skel-wrap" aria-busy="true" aria-label="Memuat ringkasan...">'
        + '<div class="db-skel-metrics">'
        + '<div class="db-skel-card"><div class="db-skel-line db-skel-line--sm" style="width:48%;"></div><div class="db-skel-line db-skel-line--lg" style="width:36%;"></div></div>'
        + '<div class="db-skel-card"><div class="db-skel-line db-skel-line--sm" style="width:52%;"></div><div class="db-skel-line db-skel-line--lg" style="width:42%;"></div></div>'
        + '<div class="db-skel-card"><div class="db-skel-line db-skel-line--sm" style="width:56%;"></div><div class="db-skel-line db-skel-line--lg" style="width:50%;"></div></div>'
        + '<div class="db-skel-card"><div class="db-skel-line db-skel-line--sm" style="width:60%;"></div><div class="db-skel-line db-skel-line--lg" style="width:46%;"></div></div>'
        + '</div>'
        + '<div class="db-skel-card" style="gap:14px;"><div class="db-skel-line" style="width:28%;"></div><div class="db-skel-box" style="height:124px;border-radius:10px;"></div></div>'
        + '<div class="db-skel-grid-2">'
        + '<div class="db-skel-card"><div class="db-skel-line" style="width:44%;"></div><div class="db-skel-box" style="height:180px;border-radius:10px;"></div></div>'
        + '<div class="db-skel-card"><div class="db-skel-line" style="width:48%;"></div><div class="db-skel-box" style="height:180px;border-radius:10px;"></div></div>'
        + '</div></div>';
    }
    if (tabId === 'archives' || tabId === 'projects' || tabId === 'mentors') {
      let cards = '';
      for (let i = 0; i < 6; i++) {
        cards += '<div class="db-skel-card"><div class="db-skel-line db-skel-line--sm" style="width:38%;"></div><div class="db-skel-line" style="width:82%;"></div><div class="db-skel-line db-skel-line--sm" style="width:64%;"></div><div class="db-skel-box" style="height:28px;border-radius:7px;margin-top:4px;"></div></div>';
      }
      return '<div class="db-skel-wrap" aria-busy="true" aria-label="Memuat konten...">'
        + '<div class="db-skel-toolbar"><div class="db-skel-box" style="width:240px;height:36px;border-radius:8px;"></div><div class="db-skel-box" style="width:140px;height:36px;border-radius:8px;"></div></div>'
        + '<div class="db-skel-grid-3">' + cards + '</div></div>';
    }
    if (tabId === 'intern-detail' || tabId === 'mentor-detail' || tabId === 'profile' || tabId === 'settings') {
      return '<div class="db-skel-wrap" aria-busy="true" aria-label="Memuat detail...">'
        + '<div class="db-skel-card" style="display:flex;align-items:center;gap:14px;"><div class="db-skel-box" style="width:56px;height:56px;border-radius:12px;flex-shrink:0;"></div><div style="display:grid;gap:8px;flex:1;"><div class="db-skel-line" style="width:36%;"></div><div class="db-skel-line db-skel-line--sm" style="width:52%;"></div></div></div>'
        + '<div class="db-skel-grid-2">'
        + '<div class="db-skel-card"><div class="db-skel-line" style="width:40%;"></div><div class="db-skel-line db-skel-line--sm" style="width:92%;"></div><div class="db-skel-line db-skel-line--sm" style="width:80%;"></div><div class="db-skel-line db-skel-line--sm" style="width:70%;"></div></div>'
        + '<div class="db-skel-card"><div class="db-skel-line" style="width:44%;"></div><div class="db-skel-line db-skel-line--sm" style="width:88%;"></div><div class="db-skel-line db-skel-line--sm" style="width:76%;"></div><div class="db-skel-line db-skel-line--sm" style="width:62%;"></div></div>'
        + '</div></div>';
    }
    let rows = '';
    for (let i = 0; i < 6; i++) {
      rows += '<div class="db-skel-row"><div class="db-skel-line" style="width:78%;"></div><div class="db-skel-line db-skel-line--sm" style="width:66%;"></div><div class="db-skel-line db-skel-line--sm" style="width:54%;"></div><div class="db-skel-line db-skel-line--sm" style="width:60%;"></div><div class="db-skel-box" style="height:28px;border-radius:7px;"></div></div>';
    }
    return '<div class="db-skel-wrap" aria-busy="true" aria-label="Memuat tabel...">'
      + '<div class="db-skel-toolbar"><div class="db-skel-box" style="width:260px;height:36px;border-radius:8px;"></div><div class="db-skel-box" style="width:150px;height:36px;border-radius:8px;"></div></div>'
      + '<div class="db-skel-card" style="padding:0;gap:0;overflow:hidden;">' + rows + '</div></div>';
  }

  function cachePartialHtml(urlKey, html) {
    if (navCache.has(urlKey)) navCache.delete(urlKey);
    navCache.set(urlKey, { html: html, ts: Date.now() });
    if (navCache.size > NAV_CACHE_MAX) {
      const oldestKey = navCache.keys().next().value;
      if (oldestKey) navCache.delete(oldestKey);
    }
  }

  window.clearPrismaNavCache = function () {
    navCache.clear();
  };

  function getCachedPartialHtml(urlKey) {
    const entry = navCache.get(urlKey);
    if (!entry) return null;
    if (Date.now() - entry.ts > NAV_CACHE_TTL_MS) {
      navCache.delete(urlKey);
      return null;
    }
    return entry.html;
  }

  function fetchPartialHtml(urlKey, options) {
    const opts = options || {};
    if (!opts.bypassCache) {
      const cached = getCachedPartialHtml(urlKey);
      if (cached) return Promise.resolve({ html: cached, fromCache: true });
    }
    if (navInflight.has(urlKey) && !opts.signal) {
      return navInflight.get(urlKey);
    }
    const headers = {
      'X-Prisma-Partial': '1',
      'X-Requested-With': 'XMLHttpRequest',
      'Accept': 'text/html',
    };
    if (opts.prefetch) headers['X-Prisma-Prefetch'] = '1';

    const fetchOpts = {
      method: 'GET',
      credentials: 'same-origin',
      headers: headers,
    };
    if (opts.signal) fetchOpts.signal = opts.signal;

    const reqPromise = fetch(urlKey, fetchOpts).then(function (res) {
      if (res.redirected || !res.ok) {
        return { fallback: true, finalUrl: res.url || urlKey };
      }
      return res.text().then(function (html) {
        if (!html || html.indexOf('data-prisma-partial="1"') === -1) {
          return { fallback: true, finalUrl: urlKey };
        }
        cachePartialHtml(urlKey, html);
        return { html: html, fromCache: false };
      });
    }).finally(function () {
      if (navInflight.get(urlKey) === reqPromise) {
        navInflight.delete(urlKey);
      }
    });

    if (!opts.signal) {
      navInflight.set(urlKey, reqPromise);
    }
    return reqPromise;
  }

  function executeInlineScripts(rootEl) {
    if (!rootEl) return;
    rootEl.querySelectorAll('script').forEach(function (oldScript) {
      const newScript = document.createElement('script');
      Array.from(oldScript.attributes).forEach(function (attr) {
        newScript.setAttribute(attr.name, attr.value);
      });
      newScript.textContent = oldScript.textContent;
      oldScript.parentNode.replaceChild(newScript, oldScript);
    });
  }

  function resetTabLifecycle() {
    window.__prismaBeforeNavigate = null;
    if (window.__prismaTabAbort) {
      try { window.__prismaTabAbort.abort(); } catch (_) {}
    }
    window.__prismaTabAbort = new AbortController();
    window.__prismaTabSignal = window.__prismaTabAbort.signal;
  }

  function clearSwapLoadingState(mainContainer) {
    clearTimeout(swapDimTimer);
    swapDimTimer = null;
    if (!mainContainer) return;
    mainContainer.querySelectorAll('[data-prisma-swap].is-swapping').forEach(function (el) {
      el.classList.remove('is-swapping');
    });
  }

  function syncSameTabControls(mainContainer, mainSlot) {
    const outsideSwap = function (root, selector) {
      return Array.from(root.querySelectorAll(selector)).filter(function (el) {
        return !el.closest('[data-prisma-swap]');
      });
    };

    // 1. Sinkronkan .db-seg-nav secara in-place (label counter, href, status aktif, posisi pill)
    const curNavs = outsideSwap(mainContainer, '.db-seg-nav');
    const incNavs = outsideSwap(mainSlot, '.db-seg-nav');
    curNavs.forEach(function (curNav, idx) {
      const incNav = curNav.id
        ? incNavs.find(function (n) { return n.id === curNav.id; }) || incNavs[idx]
        : incNavs[idx];
      if (!incNav) return;

      const curItems = Array.from(curNav.querySelectorAll(':scope > a, :scope > button'));
      const incItems = Array.from(incNav.querySelectorAll(':scope > a, :scope > button'));
      if (curItems.length === incItems.length) {
        curItems.forEach(function (curItem, itemIdx) {
          const incItem = incItems[itemIdx];
          if (curItem.tagName === 'A' && incItem.hasAttribute('href')) {
            curItem.setAttribute('href', incItem.getAttribute('href'));
          }
          if (curItem.innerHTML !== incItem.innerHTML) {
            curItem.innerHTML = incItem.innerHTML;
          }
          curItem.classList.toggle('is-active', incItem.classList.contains('is-active'));
          if (incItem.hasAttribute('aria-current')) {
            curItem.setAttribute('aria-current', incItem.getAttribute('aria-current'));
          } else {
            curItem.removeAttribute('aria-current');
          }
        });
        syncSegNavIndicator(curNav, true);
      } else {
        curNav.innerHTML = incNav.innerHTML;
        syncSegNavIndicator(curNav, false);
      }
    });

    // 1b. Sinkronkan .db-detail-tabs dan .db-settings-nav di luar [data-prisma-swap]
    ['.db-detail-tabs > a', '.db-settings-nav__item'].forEach(function (sel) {
      const curLinks = outsideSwap(mainContainer, sel);
      const incLinks = outsideSwap(mainSlot, sel);
      if (curLinks.length === incLinks.length) {
        curLinks.forEach(function (curLink, i) {
          const incLink = incLinks[i];
          curLink.classList.toggle('is-active', incLink.classList.contains('is-active'));
          if (incLink.hasAttribute('aria-current')) {
            curLink.setAttribute('aria-current', incLink.getAttribute('aria-current'));
          } else {
            curLink.removeAttribute('aria-current');
          }
        });
      }
    });

    // 1c. Sinkronkan visibilitas pill auto-save di header Pengaturan saat pindah section
    const curPill = mainContainer.querySelector('#settingsAutoSavePill');
    const incPill = mainSlot.querySelector('#settingsAutoSavePill');
    if (curPill && incPill) {
      curPill.hidden = incPill.hidden;
    }

    // 2. Sinkronkan hidden input, select, dan month picker di luar [data-prisma-swap]
    const curControls = outsideSwap(mainContainer, 'input[type="hidden"][name], select, input[type="month"]');
    const incControls = outsideSwap(mainSlot, 'input[type="hidden"][name], select, input[type="month"]');
    curControls.forEach(function (curEl) {
      const incEl = curEl.id
        ? incControls.find(function (el) { return el.id === curEl.id; })
        : (curEl.name ? incControls.find(function (el) { return el.name === curEl.name && el.type === curEl.type; }) : null);
      if (!incEl) return;
      if (curEl.value !== incEl.value) {
        curEl.value = incEl.value;
      }
    });
  }

  function applySwappedViewAndSearch(mainContainer, resolvedTab, urlKey) {
    const prefView = (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list';
    if (resolvedTab === 'archives' && typeof window.setArchiveView === 'function') {
      window.setArchiveView(localStorage.getItem('prisma_archives_view') || prefView);
    } else if (resolvedTab === 'projects' && typeof window.setProjectView === 'function') {
      const defaultProjView = prefView || (document.documentElement.dataset.role === 'INTERN' ? 'grid' : 'list');
      window.setProjectView(localStorage.getItem('prisma_projects_view') || defaultProjView);
    } else if (resolvedTab === 'interns' && typeof window.setInternView === 'function') {
      window.setInternView(localStorage.getItem('prisma_interns_view') || prefView);
    } else if (resolvedTab === 'mentors' && mainContainer.querySelector('#mentorsListView') && typeof window.setMentorView === 'function') {
      window.setMentorView(localStorage.getItem('prisma_mentors_view') || prefView);
    } else if (resolvedTab === 'reviews' && typeof window.initRubricSortables === 'function') {
      window.initRubricSortables(mainContainer);
    }

    const urlHasQ = new URL(urlKey, window.location.origin).searchParams.has('q');
    if (urlHasQ) {
      applyQuerySearchFromUrl(urlKey);
    } else {
      const localInput = mainContainer.querySelector('[data-tab-panel="' + resolvedTab + '"] [data-tab-search]');
      if (localInput && localInput.value) {
        localInput.dispatchEvent(new Event('input', { bubbles: true }));
      }
    }
  }

  async function navigateDashboard(targetUrl, options) {
    const opts = options || {};
    const urlKey = normalizeDashboardUrl(targetUrl);
    const targetTab = opts.targetTab || inferTabFromUrl(urlKey);
    const mainContainer = document.getElementById('dbMainContainer');
    const modalsContainer = document.getElementById('dbTabModals');

    if (!mainContainer || !modalsContainer) {
      window.location.href = urlKey;
      return;
    }

    closeMobileSidebar();
    closeAccountMenu();
    closeAllActionMenus();
    closeCommandPalette();

    if (urlKey === normalizeDashboardUrl(window.location.href) && !opts.skipPushState && !opts.bypassCache) {
      return;
    }

    if (!opts.bypassDirtyGuard && typeof window.__prismaBeforeNavigate === 'function') {
      const canLeave = window.__prismaBeforeNavigate(urlKey, opts);
      if (canLeave === false) {
        return;
      }
    }

    clearTimeout(skeletonTimer);
    clearSwapLoadingState(mainContainer);

    const curUrl = new URL(window.location.href, window.location.origin);
    const tgtUrl = new URL(urlKey, window.location.origin);
    const isSameTab = !opts.forceFullSwap
      && targetTab === currentTab
      && tgtUrl.pathname === curUrl.pathname
      && Boolean(mainContainer.querySelector('[data-prisma-swap]'));

    const seq = ++activeNavSeq;
    if (activeNavController) {
      try { activeNavController.abort(); } catch (_) {}
      activeNavController = null;
    }

    if (isSameTab) {
      const segNav = opts.sourceLink ? opts.sourceLink.closest('.db-seg-nav') : null;
      if (segNav && !segNav.closest('[data-prisma-swap]')) {
        segNav.querySelectorAll(':scope > a, :scope > button').forEach(function (item) {
          const isTarget = item === opts.sourceLink;
          item.classList.toggle('is-active', isTarget);
          if (isTarget) item.setAttribute('aria-current', 'page');
          else item.removeAttribute('aria-current');
        });
        syncSegNavIndicator(segNav, true);
      }
    } else {
      setOptimisticShellState(targetTab, opts.targetLabel);
    }

    const cachedHtml = opts.bypassCache ? null : getCachedPartialHtml(urlKey);

    if (!cachedHtml) {
      startNavProgress();
      if (isSameTab) {
        swapDimTimer = setTimeout(function () {
          if (seq !== activeNavSeq) return;
          mainContainer.querySelectorAll('[data-prisma-swap="body"], [data-prisma-swap="kpi"]').forEach(function (el) {
            el.classList.add('is-swapping');
          });
        }, SWAP_LOADING_DELAY_MS);
      } else {
        skeletonTimer = setTimeout(function () {
          if (seq !== activeNavSeq) return;
          mainContainer.innerHTML = buildSkeletonHtml(targetTab);
          const scrollEl = document.getElementById('dbScroll');
          if (scrollEl && !opts.preserveScroll) scrollEl.scrollTop = 0;
        }, SKELETON_DELAY_MS);
      }
    }

    try {
      let result;
      if (cachedHtml) {
        result = { html: cachedHtml, fromCache: true };
      } else if (navInflight.has(urlKey)) {
        result = await navInflight.get(urlKey);
      } else {
        activeNavController = new AbortController();
        result = await fetchPartialHtml(urlKey, {
          signal: activeNavController.signal,
          bypassCache: opts.bypassCache,
        });
      }

      if (seq !== activeNavSeq) return;
      clearTimeout(skeletonTimer);
      clearSwapLoadingState(mainContainer);

      if (!result || result.fallback) {
        window.location.href = (result && result.finalUrl) ? result.finalUrl : urlKey;
        return;
      }

      const tpl = document.createElement('template');
      tpl.innerHTML = result.html.trim();
      const rootPartial = tpl.content.querySelector('[data-prisma-partial="1"]');
      const mainSlot = rootPartial ? rootPartial.querySelector('[data-prisma-slot="main"]') : null;
      const modalsSlot = rootPartial ? rootPartial.querySelector('[data-prisma-slot="modals"]') : null;

      if (!rootPartial || !mainSlot) {
        window.location.href = urlKey;
        return;
      }

      const resolvedTab = rootPartial.getAttribute('data-tab') || targetTab;
      const resolvedGroup = rootPartial.getAttribute('data-group') || '';
      const resolvedTitle = rootPartial.getAttribute('data-title') || '';
      let resolvedBreadcrumbs = null;
      const rawBreadcrumbs = rootPartial.getAttribute('data-breadcrumbs');
      if (rawBreadcrumbs) {
        try {
          const parsedBreadcrumbs = JSON.parse(rawBreadcrumbs);
          if (Array.isArray(parsedBreadcrumbs) && parsedBreadcrumbs.length) {
            resolvedBreadcrumbs = parsedBreadcrumbs;
          }
        } catch (e) {}
      }
      const resolvedPageTitle = rootPartial.getAttribute('data-page-title') || '';
      const resolvedUnreadAttr = rootPartial.getAttribute('data-unread-activities');
      const resolvedUrgentAttr = rootPartial.getAttribute('data-urgent-todos');
      if (resolvedUnreadAttr !== null && resolvedUnreadAttr !== '' && typeof window.updateInboxBadge === 'function') {
        window.updateInboxBadge(Number(resolvedUnreadAttr), resolvedUrgentAttr !== null ? Number(resolvedUrgentAttr) : undefined);
      }

      const canSameTabSwap = isSameTab
        && resolvedTab === currentTab
        && Boolean(mainSlot.querySelector('[data-prisma-swap]'));

      if (canSameTabSwap) {
        if (resolvedPageTitle) document.title = resolvedPageTitle;

        if (!opts.skipPushState && urlKey !== normalizeDashboardUrl(window.location.href)) {
          history.pushState({ prismaUrl: urlKey, tab: resolvedTab }, '', urlKey);
        }

        syncSameTabControls(mainContainer, mainSlot);

        const incomingRegions = new Map();
        mainSlot.querySelectorAll('[data-prisma-swap]').forEach(function (el) {
          incomingRegions.set(el.getAttribute('data-prisma-swap'), el);
        });

        mainContainer.querySelectorAll('[data-prisma-swap]').forEach(function (targetRegion) {
          const key = targetRegion.getAttribute('data-prisma-swap');
          const incomingRegion = incomingRegions.get(key);
          if (!incomingRegion) return;
          targetRegion.innerHTML = incomingRegion.innerHTML;
          executeInlineScripts(targetRegion);
          bindLocalTabSearches(targetRegion);
          if (typeof window.prismaEnhanceFields === 'function') {
            window.prismaEnhanceFields(targetRegion);
          }
          initSegNavIndicators(targetRegion);
        });

        applySwappedViewAndSearch(mainContainer, resolvedTab, urlKey);
        if (typeof window.applyInboxHighlight === 'function') window.applyInboxHighlight(urlKey);
        if (!cachedHtml) finishNavProgress();
        return;
      }

      resetTabLifecycle();

      mainContainer.innerHTML = mainSlot.innerHTML;
      modalsContainer.innerHTML = modalsSlot ? modalsSlot.innerHTML : '';

      currentTab = resolvedTab;
      setOptimisticShellState(resolvedTab, resolvedTitle, resolvedBreadcrumbs);
      if (!resolvedBreadcrumbs) {
        const groupEl = document.getElementById('dbTopGroup');
        if (groupEl && resolvedGroup) groupEl.textContent = resolvedGroup;
      }
      if (resolvedPageTitle) document.title = resolvedPageTitle;

      if (!opts.skipPushState && urlKey !== normalizeDashboardUrl(window.location.href)) {
        history.pushState({ prismaUrl: urlKey, tab: resolvedTab }, '', urlKey);
      }

      executeInlineScripts(mainContainer);
      executeInlineScripts(modalsContainer);

      bindLocalTabSearches(mainContainer);
      if (typeof window.prismaEnhanceFields === 'function') {
        window.prismaEnhanceFields(mainContainer);
        window.prismaEnhanceFields(modalsContainer);
      }
      initSegNavIndicators(mainContainer);
      applyQuerySearchFromUrl(urlKey);

      const panel = mainContainer.querySelector('[data-tab-panel]');
      if (panel) {
        panel.classList.add('db-panel-enter');
        panel.addEventListener('animationend', function () {
          panel.classList.remove('db-panel-enter');
        }, { once: true });
      }

      const scrollEl = document.getElementById('dbScroll');
      if (scrollEl && !opts.preserveScroll) {
        scrollEl.scrollTop = 0;
      }
      if (typeof window.applyInboxHighlight === 'function') window.applyInboxHighlight(urlKey);

      if (!cachedHtml) finishNavProgress();
    } catch (err) {
      clearTimeout(skeletonTimer);
      clearSwapLoadingState(mainContainer);
      if (err && err.name === 'AbortError') return;
      finishNavProgress();
      window.location.href = urlKey;
    }
  }

  function switchTab(tabId, label, query) {
    const url = new URL(dashboardBaseUrl, window.location.origin);
    url.searchParams.set('tab', tabId);
    if (query) url.searchParams.set('q', query);
    const targetUrl = url.toString();

    if (tabId === currentTab && !query && normalizeDashboardUrl(window.location.href) === normalizeDashboardUrl(targetUrl)) {
      closeMobileSidebar();
      return;
    }

    navigateDashboard(targetUrl, { targetTab: tabId, targetLabel: label || null });
  }

  function changeDashboardPerPage(perPageValue) {
    const u = new window.URL(window.location.href);
    u.searchParams.set('per_page', String(perPageValue));
    u.searchParams.delete('page');
    if (typeof navigateDashboard === 'function') {
      navigateDashboard(u.toString());
    } else {
      window.location.href = u.toString();
    }
  }
  window.changeDashboardPerPage = changeDashboardPerPage;

  // Intent Prefetch on Hover / Focus (sidebar nav + internal dashboard links)
  let hoverPrefetchTimer = null;
  function schedulePrefetch(rawUrl) {
    if (!rawUrl || !isSameOriginDashboardUrl(rawUrl)) return;
    const urlKey = normalizeDashboardUrl(rawUrl);
    if (urlKey === normalizeDashboardUrl(window.location.href)) return;
    if (getCachedPartialHtml(urlKey) || navInflight.has(urlKey)) return;
    clearTimeout(hoverPrefetchTimer);
    hoverPrefetchTimer = setTimeout(function () {
      fetchPartialHtml(urlKey, { prefetch: true }).catch(function () {});
    }, PREFETCH_HOVER_MS);
  }

  document.addEventListener('pointerenter', function (e) {
    const navBtn = e.target?.closest?.('[data-nav-id]');
    if (navBtn) {
      const tabId = navBtn.getAttribute('data-nav-id');
      if (tabId) {
        const u = new URL(dashboardBaseUrl, window.location.origin);
        u.searchParams.set('tab', tabId);
        schedulePrefetch(u.toString());
      }
      return;
    }
    const link = e.target?.closest?.('a[href]');
    if (link && !link.hasAttribute('download') && !link.hasAttribute('data-no-pjax') && (!link.target || link.target === '_self')) {
      schedulePrefetch(link.href);
    }
  }, true);

  document.addEventListener('pointerleave', function (e) {
    if (e.target?.closest?.('[data-nav-id], a[href]')) {
      clearTimeout(hoverPrefetchTimer);
    }
  }, true);

  document.addEventListener('focusin', function (e) {
    const navBtn = e.target?.closest?.('[data-nav-id]');
    if (navBtn) {
      const tabId = navBtn.getAttribute('data-nav-id');
      if (tabId) {
        const u = new URL(dashboardBaseUrl, window.location.origin);
        u.searchParams.set('tab', tabId);
        schedulePrefetch(u.toString());
      }
    }
  });

  // Intercept klik link internal dashboard (pagination, filter pill, detail peserta, sub-view evaluasi)
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    const link = e.target?.closest?.('a[href]');
    if (!link) return;
    if (link.hasAttribute('download') || link.hasAttribute('data-no-pjax')) return;
    if (link.target && link.target !== '_self') return;
    if (!isSameOriginDashboardUrl(link.href)) return;

    e.preventDefault();
    navigateDashboard(link.href, {
      sourceLink: link,
      forceFullSwap: link.hasAttribute('data-pjax-full'),
    });
  });

  // Back / Forward browser navigation
  window.addEventListener('popstate', function () {
    if (isSameOriginDashboardUrl(window.location.href)) {
      navigateDashboard(window.location.href, { skipPushState: true, preserveScroll: true });
    } else {
      window.location.reload();
    }
  });

  // Intercept GET filter forms via App-Shell; bersihkan cache prefetch saat form mutasi (POST/PATCH/DELETE)
  document.addEventListener('submit', function (e) {
    const form = e.target;
    if (form && form.tagName === 'FORM') {
      const method = (form.getAttribute('method') || 'GET').toUpperCase();
      if (method === 'GET' && !form.hasAttribute('data-no-pjax')) {
        const action = form.getAttribute('action') || window.location.href;
        if (isSameOriginDashboardUrl(action)) {
          e.preventDefault();
          const u = new URL(action, window.location.origin);
          u.search = '';
          new FormData(form).forEach(function (val, key) {
            const str = String(val);
            if (str !== '') u.searchParams.append(key, str);
          });
          navigateDashboard(u.toString());
          return;
        }
      }
    }
    navCache.clear();
  }, true);

  // Simpan state awal agar popstate kembali ke halaman pertama bekerja mulus
  if (!history.state || !history.state.prismaUrl) {
    history.replaceState({ prismaUrl: normalizeDashboardUrl(window.location.href), tab: currentTab }, '', window.location.href);
  }

  function syncModalBodyLock() {
    const hasOpen = document.querySelector('.db-modal.is-open') !== null;
    document.body.classList.toggle('db-modal-open', hasOpen);
  }

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.add('is-open');
      initSegNavIndicators(el);
      syncModalBodyLock();
    }
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) {
      el.classList.remove('is-open');
      syncModalBodyLock();
    }
  }

  function nudgeStaticModal(modalEl) {
    const panel = modalEl?.querySelector('.db-modal__panel');
    if (!panel) return;
    panel.classList.remove('is-nudging');
    void panel.offsetWidth;
    panel.classList.add('is-nudging');
    setTimeout(function () { panel.classList.remove('is-nudging'); }, 240);
  }

  function handleModalBackdropClick(event, id) {
    if (event.target !== event.currentTarget) return;
    const modalEl = event.currentTarget;
    if (modalEl.getAttribute('data-static-modal') === 'true') {
      nudgeStaticModal(modalEl);
      return;
    }
    closeModal(id);
  }

  function openPdfPreview(previewUrl, title, downloadUrl) {
    const frame = document.getElementById('pdfPreviewFrame');
    const titleEl = document.getElementById('pdfPreviewTitle');
    const dlBtn = document.getElementById('pdfPreviewDownloadBtn');
    if (titleEl) titleEl.textContent = title || 'Preview Dokumen PDF';
    if (dlBtn) dlBtn.href = downloadUrl || previewUrl;
    if (frame) frame.src = previewUrl;
    openModal('modalPreviewPdf');
  }

  function waUrl(phone) {
    const digits = String(phone || '').replace(/\D+/g, '');
    if (!digits) return null;
    const normalized = digits.startsWith('0') ? '62' + digits.slice(1) : digits;
    return 'https://wa.me/' + normalized;
  }

  function openPhotoLightbox(src, caption) {
    if (!src) return;
    const img = document.getElementById('photoLightboxImg');
    img.src = src;
    img.alt = caption || 'Foto Profil';
    document.getElementById('photoLightboxTitle').textContent = caption || 'Foto Profil';
    openModal('modalPhotoLightbox');
  }

  function closePdfPreview() {
    const frame = document.getElementById('pdfPreviewFrame');
    if (frame) frame.src = 'about:blank';
    closeModal('modalPreviewPdf');
  }

  // =========================================================================
  // Inbox Read/Unread State, Activity Detail Modal & Context Highlight
  // =========================================================================
  const prismaCsrfToken = @json(csrf_token());
  @php
    $actReadIcons = [
        'check' => svg('lucide-check', 'ic ic-svg ic-14', ['width' => 14, 'height' => 14, 'aria-hidden' => 'true'])->toHtml(),
        'mail' => svg('lucide-mail', 'ic ic-svg ic-14', ['width' => 14, 'height' => 14, 'aria-hidden' => 'true'])->toHtml(),
    ];
  @endphp
  const actReadIcons = @json($actReadIcons);
  let currentActivityDetail = null;

  function updateInboxBadge(unreadCount, urgentCount) {
    const btn = document.getElementById('activitiesTopBtn');
    const badge = document.getElementById('inboxBadgeCount');
    const dot = document.getElementById('inboxUrgentDot');
    const unread = Math.max(0, Number(unreadCount) || 0);
    const urgent = urgentCount !== undefined
      ? Math.max(0, Number(urgentCount) || 0)
      : Number(btn?.getAttribute('data-urgent-todos') || 0);

    if (btn && urgentCount !== undefined) {
      btn.setAttribute('data-urgent-todos', String(urgent));
    }
    if (badge) {
      badge.textContent = unread > 9 ? '9+' : String(unread);
      badge.hidden = unread <= 0;
    }
    if (dot) {
      dot.hidden = unread > 0 || urgent <= 0;
    }
    const statVal = document.getElementById('actUnreadStatVal');
    const statMeta = document.getElementById('actUnreadStatMeta');
    if (statVal) statVal.textContent = String(unread);
    if (statMeta) {
      statMeta.textContent = unread === 0
        ? 'Semua notifikasi aktivitas sudah dibaca'
        : 'Aktivitas baru dari pengguna lain';
    }
    const readSelectOpt = document.querySelector('#activityReadFilter option[value="unread"]');
    if (readSelectOpt) readSelectOpt.textContent = 'Belum Dibaca (' + unread + ')';
    const markAllBtn = document.getElementById('markAllReadBtn');
    const markAllLabel = document.getElementById('markAllReadLabel');
    if (markAllBtn) {
      markAllBtn.disabled = unread === 0;
      markAllBtn.classList.toggle('db-btn--primary', unread > 0);
    }
    if (markAllLabel) {
      markAllLabel.textContent = unread > 0
        ? 'Tandai semua telah dibaca (' + unread + ')'
        : 'Semua telah dibaca';
    }
  }
  window.updateInboxBadge = updateInboxBadge;

  function syncActivityRowVisual(logId, isRead) {
    const row = document.querySelector('[data-activity-row="' + logId + '"]');
    if (!row) return;
    row.classList.toggle('is-read', isRead);
    row.classList.toggle('is-unread', !isRead);
    row.setAttribute('data-is-read', isRead ? '1' : '0');
    const dot = row.querySelector('.db-act-unread-dot');
    if (dot) {
      const label = isRead ? 'Sudah dibaca' : 'Belum dibaca';
      dot.setAttribute('title', label);
      dot.setAttribute('aria-label', label);
    }
    const toggleBtn = row.querySelector('[data-toggle-read-btn="' + logId + '"]');
    if (toggleBtn) {
      const btnLabel = isRead ? 'Tandai belum dibaca' : 'Tandai sudah dibaca';
      toggleBtn.setAttribute('title', btnLabel);
      toggleBtn.setAttribute('aria-label', btnLabel);
      toggleBtn.innerHTML = isRead ? actReadIcons.mail : actReadIcons.check;
    }
  }

  async function persistActivityReadState(toggleUrl, logId, nextIsRead) {
    const res = await fetch(toggleUrl, {
      method: 'PATCH',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': prismaCsrfToken,
        'X-Requested-With': 'XMLHttpRequest',
      },
      credentials: 'same-origin',
      body: JSON.stringify({ is_read: nextIsRead }),
    });
    if (!res.ok) throw new Error('Gagal memperbarui status baca.');
    const data = await res.json();
    navCache.clear();
    syncActivityRowVisual(logId, Boolean(data.is_read));
    updateInboxBadge(data.unread_count);
    return data;
  }

  function updateActivityModalReadUi(isRead) {
    const chip = document.getElementById('actDetailReadChip');
    const btn = document.getElementById('actDetailToggleReadBtn');
    if (chip) {
      chip.textContent = isRead ? 'Sudah dibaca' : 'Belum dibaca';
      chip.className = 'ui-chip ' + (isRead ? '' : 'ui-chip--sky');
    }
    if (btn) {
      btn.textContent = isRead ? 'Tandai belum dibaca' : 'Tandai sudah dibaca';
    }
  }

  function openActivityDetailModal(payload, rowEl) {
    if (!payload) return;
    const domRead = rowEl ? rowEl.getAttribute('data-is-read') === '1' : Boolean(payload.is_read);
    currentActivityDetail = Object.assign({}, payload, { is_read: domRead });

    const catEl = document.getElementById('actDetailCategory');
    if (catEl) {
      catEl.textContent = payload.category_label || 'Aktivitas';
      catEl.className = 'ui-chip ' + (payload.category_tone || '');
    }
    document.getElementById('actDetailTitle').textContent = payload.title || 'Detail Aktivitas';
    const descEl = document.getElementById('actDetailDesc');
    if (descEl) {
      descEl.textContent = payload.description || 'Tidak ada catatan tambahan pada aktivitas ini.';
      descEl.style.color = payload.description ? 'var(--p-body)' : 'var(--u-muted)';
    }
    document.getElementById('actDetailTime').textContent = (payload.created_at_formatted || '-') + (payload.created_at_human ? ' (' + payload.created_at_human + ')' : '');
    document.getElementById('actDetailActor').textContent = (payload.actor_name || 'Sistem') + (payload.actor_role ? ' · ' + payload.actor_role : '');

    const internWrap = document.getElementById('actDetailInternWrap');
    const internEl = document.getElementById('actDetailIntern');
    if (internWrap && internEl) {
      internWrap.style.display = payload.intern_name ? '' : 'none';
      internEl.textContent = payload.intern_name || '-';
    }
    const mentorWrap = document.getElementById('actDetailMentorWrap');
    const mentorEl = document.getElementById('actDetailMentor');
    if (mentorWrap && mentorEl) {
      mentorWrap.style.display = payload.mentor_name ? '' : 'none';
      mentorEl.textContent = payload.mentor_name || '-';
    }

    const targetBtn = document.getElementById('actDetailTargetBtn');
    const targetLabel = document.getElementById('actDetailTargetLabel');
    if (targetBtn) {
      if (payload.target_url) {
        targetBtn.href = payload.target_url;
        targetBtn.style.display = '';
        if (targetLabel) targetLabel.textContent = payload.target_label || 'Buka Halaman Terkait';
      } else {
        targetBtn.style.display = 'none';
      }
    }

    updateActivityModalReadUi(currentActivityDetail.is_read);
    openModal('modalActivityDetail');

    // Otomatis tandai sudah dibaca ketika pengguna membuka detail aktivitas baru (sesuai preferensi akun)
    const shouldAutoRead = !window.__prismaPrefs || window.__prismaPrefs.activity_auto_read !== false;
    if (shouldAutoRead && !currentActivityDetail.is_read && payload.toggle_url) {
      currentActivityDetail.is_read = true;
      updateActivityModalReadUi(true);
      syncActivityRowVisual(payload.id, true);
      persistActivityReadState(payload.toggle_url, payload.id, true).catch(function () {});
    }
  }
  window.openActivityDetailModal = openActivityDetailModal;

  async function toggleActivityRead(payload, btnEl) {
    if (!payload || !payload.toggle_url) return;
    const row = document.querySelector('[data-activity-row="' + payload.id + '"]');
    const currentlyRead = row ? row.getAttribute('data-is-read') === '1' : Boolean(payload.is_read);
    const nextIsRead = !currentlyRead;
    if (btnEl) btnEl.disabled = true;
    try {
      await persistActivityReadState(payload.toggle_url, payload.id, nextIsRead);
      if (currentActivityDetail && currentActivityDetail.id === payload.id) {
        currentActivityDetail.is_read = nextIsRead;
        updateActivityModalReadUi(nextIsRead);
      }
      showToast(nextIsRead ? 'Aktivitas ditandai telah dibaca.' : 'Aktivitas ditandai belum dibaca.', 'ok', 2800);
    } catch (err) {
      showToast(err?.message || 'Gagal mengubah status baca.', 'err', 4200);
    } finally {
      if (btnEl) btnEl.disabled = false;
    }
  }
  window.toggleActivityRead = toggleActivityRead;

  async function toggleCurrentActivityDetailRead() {
    if (!currentActivityDetail) return;
    const nextIsRead = !currentActivityDetail.is_read;
    try {
      await persistActivityReadState(currentActivityDetail.toggle_url, currentActivityDetail.id, nextIsRead);
      currentActivityDetail.is_read = nextIsRead;
      updateActivityModalReadUi(nextIsRead);
      showToast(nextIsRead ? 'Aktivitas ditandai telah dibaca.' : 'Aktivitas ditandai belum dibaca.', 'ok', 2800);
    } catch (err) {
      showToast(err?.message || 'Gagal mengubah status baca.', 'err', 4200);
    }
  }
  window.toggleCurrentActivityDetailRead = toggleCurrentActivityDetailRead;

  async function markAllActivitiesRead(btnEl) {
    const labelEl = document.getElementById('markAllReadLabel');
    const prevText = labelEl ? labelEl.textContent : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.setAttribute('aria-busy', 'true');
    }
    if (labelEl) labelEl.textContent = 'Menandai semua...';
    try {
      const res = await fetch(@json(route('dashboard.activities.mark-all-read')), {
        method: 'POST',
        headers: {
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });
      if (!res.ok) throw new Error('Gagal menandai semua aktivitas.');
      navCache.clear();
      document.querySelectorAll('[data-activity-row]').forEach(function (row) {
        const id = row.getAttribute('data-activity-row');
        if (id) syncActivityRowVisual(id, true);
      });
      updateInboxBadge(0);
      showToast('Semua aktivitas telah ditandai dibaca.', 'ok', 3400);
    } catch (err) {
      if (btnEl) btnEl.disabled = false;
      if (labelEl && prevText) labelEl.textContent = prevText;
      showToast(err?.message || 'Gagal menandai semua aktivitas.', 'err', 4200);
    } finally {
      if (btnEl) btnEl.setAttribute('aria-busy', 'false');
    }
  }
  window.markAllActivitiesRead = markAllActivitiesRead;

  function applyInboxHighlight(rawUrl) {
    const u = new URL(rawUrl || window.location.href, window.location.origin);
    const key = u.searchParams.get('from_inbox');
    if (!key) return;
    const target = document.querySelector('[data-inbox-target="' + CSS.escape(key) + '"]')
      || document.querySelector('[data-inbox-banner="' + CSS.escape(key) + '"]');
    if (!target) return;
    target.classList.remove('db-inbox-highlight');
    void target.offsetWidth;
    target.classList.add('db-inbox-highlight');
    target.scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(function () { target.classList.remove('db-inbox-highlight'); }, 2600);
  }
  window.applyInboxHighlight = applyInboxHighlight;
  applyInboxHighlight(window.location.href);

  // =========================================================================
  // Realtime Appearance & Workspace Preferences Engine (Instant Apply + Auto-Save)
  // =========================================================================
  const prismaSettingsUrl = @json(route('dashboard.settings.update'));
  const prismaDarkMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  let settingsSaveSeq = 0;
  let settingsPillTimer = null;

  function applyPrismaTheme(pref) {
    const normalized = ['light', 'dark', 'system'].includes(pref) ? pref : 'light';
    const root = document.documentElement;
    root.dataset.themePref = normalized;
    const resolved = normalized === 'system'
      ? (prismaDarkMedia && prismaDarkMedia.matches ? 'dark' : 'light')
      : normalized;
    root.dataset.theme = resolved;
    const meta = document.getElementById('prismaThemeColorMeta');
    if (meta) meta.setAttribute('content', resolved === 'dark' ? '#070d18' : '#f1f3f6');
  }
  window.applyPrismaTheme = applyPrismaTheme;

  if (prismaDarkMedia) {
    const onSystemThemeChange = function () {
      if (document.documentElement.dataset.themePref === 'system') {
        applyPrismaTheme('system');
      }
    };
    if (typeof prismaDarkMedia.addEventListener === 'function') {
      prismaDarkMedia.addEventListener('change', onSystemThemeChange);
    }
  }

  const PRISMA_SCALE_STEPS = [
    { key: 'small', label: 'Ringkas', pct: '92%' },
    { key: 'normal', label: 'Normal', pct: '100%' },
    { key: 'large', label: 'Besar', pct: '108%' },
    { key: 'xlarge', label: 'Lebih Besar', pct: '116%' },
  ];
  const PRISMA_FONT_SHEETS = {
    inter: 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap',
    jakarta: 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
  };

  function ensurePrismaFontLoaded(preset) {
    const href = PRISMA_FONT_SHEETS[preset];
    if (!href) return;
    const id = 'prismaFontSheet-' + preset;
    if (document.getElementById(id)) return;
    const link = document.createElement('link');
    link.id = id;
    link.rel = 'stylesheet';
    link.href = href;
    document.head.appendChild(link);
  }

  function applyPrismaFontScale(scale) {
    const foundIdx = PRISMA_SCALE_STEPS.findIndex(function (s) { return s.key === scale; });
    const idx = foundIdx >= 0 ? foundIdx : 1;
    const step = PRISMA_SCALE_STEPS[idx];
    document.documentElement.dataset.font = step.key;

    const slider = document.getElementById('prismaFontScaleSlider');
    if (slider) {
      slider.value = String(idx);
      const pct = ((idx / (PRISMA_SCALE_STEPS.length - 1)) * 100).toFixed(2) + '%';
      slider.style.setProperty('--slider-pct', pct);
      slider.setAttribute('aria-valuetext', step.label + ' (' + step.pct + ')');
    }
    const chip = document.getElementById('fontScaleCurrentChip');
    if (chip) {
      chip.textContent = step.label + ' · ' + step.pct;
    }
    requestAnimationFrame(function () {
      initSegNavIndicators(document);
    });
  }
  window.applyPrismaFontScale = applyPrismaFontScale;

  function onPrismaScaleSliderInput(rawIdx) {
    const idx = Math.min(PRISMA_SCALE_STEPS.length - 1, Math.max(0, parseInt(rawIdx, 10) || 0));
    const step = PRISMA_SCALE_STEPS[idx];
    if (!step) return;
    applyPrismaFontScale(step.key);
    syncSettingsControlsToPrefs(Object.assign({}, window.__prismaPrefs, { font_scale: step.key }));
  }
  window.onPrismaScaleSliderInput = onPrismaScaleSliderInput;

  function onPrismaScaleSliderCommit(rawIdx) {
    const idx = Math.min(PRISMA_SCALE_STEPS.length - 1, Math.max(0, parseInt(rawIdx, 10) || 0));
    const step = PRISMA_SCALE_STEPS[idx];
    if (!step) return;
    updatePrismaSetting({ font_scale: step.key });
  }
  window.onPrismaScaleSliderCommit = onPrismaScaleSliderCommit;

  function applyPrismaFontPreset(preset) {
    const allowed = ['public-sans', 'inter', 'jakarta', 'system'];
    const normalized = allowed.includes(preset) ? preset : 'public-sans';
    ensurePrismaFontLoaded(normalized);
    document.documentElement.dataset.fontPreset = normalized;
    requestAnimationFrame(function () {
      initSegNavIndicators(document);
    });
  }
  window.applyPrismaFontPreset = applyPrismaFontPreset;

  function applyPrismaDensity(density) {
    document.documentElement.dataset.density = density === 'compact' ? 'compact' : 'comfortable';
    requestAnimationFrame(function () {
      initSegNavIndicators(document);
    });
  }
  window.applyPrismaDensity = applyPrismaDensity;

  function applyPrismaMotion(reduced) {
    document.documentElement.dataset.motion = reduced ? 'reduced' : 'normal';
  }
  window.applyPrismaMotion = applyPrismaMotion;

  function togglePrismaPasswordVisibility(btn) {
    const wrap = btn && btn.closest('.db-pw-wrap');
    const input = wrap && wrap.querySelector('input');
    if (!input) return;
    const reveal = input.type === 'password';
    input.type = reveal ? 'text' : 'password';
    btn.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  }
  window.togglePrismaPasswordVisibility = togglePrismaPasswordVisibility;

  function evaluatePrismaPasswordStrength() {
    const pwEl = document.getElementById('secPwNew');
    const confirmEl = document.getElementById('secPwConfirm');
    const meter = document.getElementById('prismaPwMeter');
    const label = document.getElementById('prismaPwStrengthLabel');
    if (!pwEl || !meter || !label) return;

    const val = pwEl.value || '';
    const confirmVal = confirmEl ? confirmEl.value : '';
    const checks = {
      length: val.length >= 8,
      upper: /[A-Z]/.test(val),
      lower: /[a-z]/.test(val),
      number: /[0-9]/.test(val),
      symbol: /[^A-Za-z0-9]/.test(val),
      match: val.length > 0 && confirmVal.length > 0 && val === confirmVal,
    };

    Object.keys(checks).forEach(function (rule) {
      const row = meter.querySelector('[data-pw-rule="' + rule + '"]');
      if (row) row.classList.toggle('is-pass', Boolean(checks[rule]));
    });

    if (!val) {
      meter.dataset.level = '0';
      label.textContent = 'Belum diisi';
      return;
    }

    const corePassed = [checks.length, checks.upper, checks.lower, checks.number, checks.symbol].filter(Boolean).length;
    const isCommon = /(password|123456|qwerty|bpsbanjar|admin123)/i.test(val);
    let level = 1;
    let text = 'Lemah';

    if (isCommon || val.length < 6 || corePassed <= 2) {
      level = 1;
      text = 'Lemah';
    } else if (corePassed < 5) {
      level = 2;
      text = 'Sedang';
    } else if (val.length >= 12) {
      level = 4;
      text = 'Sangat Kuat';
    } else {
      level = 3;
      text = 'Kuat';
    }

    meter.dataset.level = String(level);
    label.textContent = text;
  }
  window.evaluatePrismaPasswordStrength = evaluatePrismaPasswordStrength;

  async function copyPrismaText(text, label) {
    try {
      if (navigator.clipboard && navigator.clipboard.writeText) {
        await navigator.clipboard.writeText(text);
      } else {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
      }
      showToast((label || 'Teks') + ' berhasil disalin ke papan klip.', 'ok', 2800);
    } catch (_) {
      showToast('Gagal menyalin teks.', 'err', 2800);
    }
  }
  window.copyPrismaText = copyPrismaText;

  function setSettingsSavePill(state, text) {
    const pill = document.getElementById('settingsAutoSavePill');
    const label = document.getElementById('settingsAutoSaveText');
    if (!pill || !label) return;
    clearTimeout(settingsPillTimer);
    pill.dataset.state = state;
    label.textContent = text;
    if (state === 'saved') {
      settingsPillTimer = setTimeout(function () {
        if (pill.dataset.state === 'saved') {
          pill.dataset.state = 'idle';
          label.textContent = 'Perubahan disimpan otomatis';
        }
      }, 2400);
    }
  }

  function applyPrefsToDom(prefs) {
    if (!prefs) return;
    applyPrismaTheme(prefs.theme);
    applyPrismaFontScale(prefs.font_scale);
    applyPrismaFontPreset(prefs.font_preset);
    applyPrismaDensity(prefs.density);
    applyPrismaMotion(Boolean(prefs.reduced_motion));
  }

  function syncSettingsControlsToPrefs(prefs) {
    if (!prefs) return;
    document.querySelectorAll('[data-setting-group]').forEach(function (btn) {
      const group = btn.getAttribute('data-setting-group');
      const val = btn.getAttribute('data-setting-value');
      if (!group || !(group in prefs)) return;
      const isMatch = String(prefs[group]) === String(val);
      btn.classList.toggle('is-active', isMatch);
      btn.setAttribute('aria-checked', isMatch ? 'true' : 'false');
    });
    document.querySelectorAll('[data-setting-toggle]').forEach(function (input) {
      const key = input.getAttribute('data-setting-toggle');
      if (key && key in prefs) {
        input.checked = Boolean(prefs[key]);
      }
    });
    document.querySelectorAll('[data-setting-select]').forEach(function (select) {
      const key = select.getAttribute('data-setting-select');
      if (key && key in prefs && String(select.value) !== String(prefs[key])) {
        select.value = String(prefs[key]);
      }
    });
  }

  async function updatePrismaSetting(patch) {
    if (!patch || typeof patch !== 'object') return;
    const prevSnapshot = Object.assign({}, window.__prismaPrefs);
    const nextPrefs = Object.assign({}, prevSnapshot, patch);
    window.__prismaPrefs = nextPrefs;

    // 1. Optimistic instant apply (<16ms)
    if ('theme' in patch) applyPrismaTheme(patch.theme);
    if ('font_scale' in patch) applyPrismaFontScale(patch.font_scale);
    if ('font_preset' in patch) applyPrismaFontPreset(patch.font_preset);
    if ('density' in patch) applyPrismaDensity(patch.density);
    if ('reduced_motion' in patch) applyPrismaMotion(Boolean(patch.reduced_motion));
    if ('sidebar_collapsed' in patch) {
      const collapsed = Boolean(patch.sidebar_collapsed);
      localStorage.setItem('prisma_sidebar_collapsed', collapsed ? '1' : '0');
      if (!isMobileSidebarViewport()) {
        document.body.classList.toggle('is-collapsed', collapsed);
      }
    }
    if ('default_view' in patch) {
      ['prisma_archives_view', 'prisma_projects_view', 'prisma_interns_view', 'prisma_mentors_view'].forEach(function (k) {
        localStorage.removeItem(k);
      });
    }
    syncSettingsControlsToPrefs(nextPrefs);

    const seq = ++settingsSaveSeq;
    setSettingsSavePill('saving', 'Menyimpan...');

    try {
      const res = await fetch(prismaSettingsUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(patch),
      });
      if (!res.ok) {
        let errMsg = 'Gagal menyimpan pengaturan.';
        try {
          const errData = await res.json();
          if (errData && errData.message) errMsg = errData.message;
        } catch (_) {}
        throw new Error(errMsg);
      }
      const data = await res.json();
      if (seq === settingsSaveSeq) {
        window.__prismaPrefs = Object.assign({}, data.preferences || {}, {
          theme: data.theme || nextPrefs.theme,
          font_scale: data.font_scale || nextPrefs.font_scale,
        });
        navCache.clear();
        setSettingsSavePill('saved', 'Tersimpan otomatis');
      }
    } catch (err) {
      if (seq === settingsSaveSeq) {
        window.__prismaPrefs = prevSnapshot;
        applyPrefsToDom(prevSnapshot);
        syncSettingsControlsToPrefs(prevSnapshot);
        setSettingsSavePill('error', 'Gagal menyimpan');
        showToast(err?.message || 'Gagal menyimpan pengaturan.', 'err', 4600);
      }
    }
  }
  window.updatePrismaSetting = updatePrismaSetting;

  async function resetPrismaPreferences() {
    const seq = ++settingsSaveSeq;
    setSettingsSavePill('saving', 'Mengembalikan bawaan...');
    try {
      const res = await fetch(prismaSettingsUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ reset_preferences: true }),
      });
      if (!res.ok) throw new Error('Gagal mengatur ulang preferensi.');
      const data = await res.json();
      const restored = Object.assign({}, data.preferences || {}, {
        theme: data.theme || 'light',
        font_scale: data.font_scale || 'normal',
      });
      window.__prismaPrefs = restored;
      ['prisma_archives_view', 'prisma_projects_view', 'prisma_interns_view', 'prisma_mentors_view', 'prisma_sidebar_collapsed'].forEach(function (k) {
        localStorage.removeItem(k);
      });
      if (!isMobileSidebarViewport()) {
        document.body.classList.remove('is-collapsed');
      }
      if (data.widgets) {
        window.__prismaWidgets = Object.assign({}, data.widgets);
      }
      if (data.widget_preset) {
        window.__prismaWidgetPreset = data.widget_preset;
      }
      applyPrefsToDom(restored);
      syncSettingsControlsToPrefs(restored);
      syncWidgetControlsToState(window.__prismaWidgets, window.__prismaWidgetPreset);
      navCache.clear();
      if (seq === settingsSaveSeq) {
        setSettingsSavePill('saved', 'Dikembalikan ke bawaan');
      }
      showToast('Seluruh preferensi antarmuka dan ruang kerja dikembalikan ke bawaan.', 'ok', 3600);
    } catch (err) {
      setSettingsSavePill('error', 'Gagal mengatur ulang');
      showToast(err?.message || 'Gagal mengatur ulang preferensi.', 'err', 4600);
    }
  }
  window.resetPrismaPreferences = resetPrismaPreferences;

  // =========================================================================
  // Widget & Analytics Visibility Engine (Dual-Entry: Settings + In-Context)
  // =========================================================================
  function syncWidgetControlsToState(widgetsMap, activePreset) {
    const map = widgetsMap || window.__prismaWidgets || {};
    const preset = activePreset || window.__prismaWidgetPreset || 'custom';

    document.querySelectorAll('[data-widget-toggle]').forEach(function (input) {
      const key = input.getAttribute('data-widget-toggle');
      if (key && key in map) {
        input.checked = Boolean(map[key]);
      }
    });

    document.querySelectorAll('[data-widget-preset-card]').forEach(function (card) {
      const key = card.getAttribute('data-widget-preset-card');
      const isMatch = key === preset;
      card.classList.toggle('is-active', isMatch);
      card.setAttribute('aria-checked', isMatch ? 'true' : 'false');
    });

    const customBadge = document.getElementById('widgetPresetCustomBadge');
    if (customBadge) {
      customBadge.hidden = preset !== 'custom';
    }

    document.querySelectorAll('[data-widget-page-card]').forEach(function (card) {
      const page = card.getAttribute('data-widget-page-card');
      if (!page) return;
      const masterInput = card.querySelector('[data-widget-master="' + page + '"]');
      const childrenWrap = card.querySelector('[data-widget-children-of="' + page + '"]');
      if (masterInput && childrenWrap) {
        childrenWrap.classList.toggle('is-widget-group-muted', !masterInput.checked);
      }
      const childInputs = card.querySelectorAll('[data-widget-page="' + page + '"]');
      const counter = card.querySelector('[data-widget-page-counter="' + page + '"]');
      if (counter && childInputs.length) {
        let onCount = 0;
        childInputs.forEach(function (el) { if (el.checked) onCount++; });
        counter.textContent = onCount + '/' + childInputs.length + ' aktif';
      }
    });

    document.querySelectorAll('[data-analytics-toggle-btn]').forEach(function (btn) {
      const page = btn.getAttribute('data-analytics-toggle-btn');
      const masterKey = page + '.analytics';
      if (masterKey in map) {
        const isOn = Boolean(map[masterKey]);
        btn.classList.toggle('is-active', isOn);
        btn.setAttribute('aria-pressed', isOn ? 'true' : 'false');
      }
    });
  }
  window.syncWidgetControlsToState = syncWidgetControlsToState;

  async function togglePrismaWidget(key, enabled, options) {
    if (!key) return;
    const opts = options || {};
    const prevWidgets = Object.assign({}, window.__prismaWidgets || {});
    const prevPreset = window.__prismaWidgetPreset || 'custom';
    const nextWidgets = Object.assign({}, prevWidgets);
    nextWidgets[key] = Boolean(enabled);

    window.__prismaWidgets = nextWidgets;
    syncWidgetControlsToState(nextWidgets, 'custom');

    const seq = ++settingsSaveSeq;
    setSettingsSavePill('saving', 'Menyimpan...');

    try {
      const payload = { widgets: {} };
      payload.widgets[key] = Boolean(enabled);

      const res = await fetch(prismaSettingsUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
      });
      if (!res.ok) {
        let msg = 'Gagal menyimpan pengaturan grafik.';
        try {
          const errJson = await res.json();
          if (errJson && errJson.message) msg = errJson.message;
        } catch (_) {}
        throw new Error(msg);
      }
      const data = await res.json();
      if (seq === settingsSaveSeq) {
        window.__prismaWidgets = Object.assign({}, data.widgets || nextWidgets);
        window.__prismaWidgetPreset = data.widget_preset || 'custom';
        syncWidgetControlsToState(window.__prismaWidgets, window.__prismaWidgetPreset);
        navCache.clear();
        setSettingsSavePill('saved', 'Tersimpan otomatis');
      }
      if (opts.refreshCurrentPage) {
        navigateDashboard(window.location.href, {
          bypassCache: true,
          skipPushState: true,
          preserveScroll: true,
          forceFullSwap: true,
        });
      }
    } catch (err) {
      if (seq === settingsSaveSeq) {
        window.__prismaWidgets = prevWidgets;
        window.__prismaWidgetPreset = prevPreset;
        syncWidgetControlsToState(prevWidgets, prevPreset);
        setSettingsSavePill('error', 'Gagal menyimpan');
      }
      showToast(err?.message || 'Gagal menyimpan pengaturan grafik.', 'err', 4200);
    }
  }
  window.togglePrismaWidget = togglePrismaWidget;

  async function applyPrismaWidgetPreset(preset, options) {
    if (!['minimal', 'balanced', 'executive'].includes(preset)) return;
    const opts = options || {};
    const prevWidgets = Object.assign({}, window.__prismaWidgets || {});
    const prevPreset = window.__prismaWidgetPreset || 'custom';

    const seq = ++settingsSaveSeq;
    setSettingsSavePill('saving', 'Menerapkan preset...');

    try {
      const res = await fetch(prismaSettingsUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify({ widget_preset: preset }),
      });
      if (!res.ok) throw new Error('Gagal menerapkan preset grafik.');
      const data = await res.json();
      if (seq === settingsSaveSeq) {
        window.__prismaWidgets = Object.assign({}, data.widgets || {});
        window.__prismaWidgetPreset = data.widget_preset || preset;
        syncWidgetControlsToState(window.__prismaWidgets, window.__prismaWidgetPreset);
        navCache.clear();
        setSettingsSavePill('saved', 'Preset diterapkan');
      }
      const presetNames = {
        minimal: 'Ringkas Operasional',
        balanced: 'Seimbang (Bawaan)',
        executive: 'Analitik Penuh',
      };
      showToast('Preset "' + (presetNames[preset] || preset) + '" diterapkan.', 'ok', 3000);
      if (opts.refreshCurrentPage) {
        navigateDashboard(window.location.href, {
          bypassCache: true,
          skipPushState: true,
          preserveScroll: true,
          forceFullSwap: true,
        });
      }
    } catch (err) {
      if (seq === settingsSaveSeq) {
        window.__prismaWidgets = prevWidgets;
        window.__prismaWidgetPreset = prevPreset;
        syncWidgetControlsToState(prevWidgets, prevPreset);
        setSettingsSavePill('error', 'Gagal menyimpan');
      }
      showToast(err?.message || 'Gagal menerapkan preset grafik.', 'err', 4200);
    }
  }
  window.applyPrismaWidgetPreset = applyPrismaWidgetPreset;

  function togglePageAnalytics(pageKey, btnEl) {
    if (!pageKey) return;
    const masterKey = pageKey + '.analytics';
    const currentOn = btnEl
      ? btnEl.getAttribute('aria-pressed') === 'true'
      : Boolean(window.__prismaWidgets && window.__prismaWidgets[masterKey]);
    const nextOn = !currentOn;
    if (btnEl) {
      btnEl.classList.toggle('is-active', nextOn);
      btnEl.setAttribute('aria-pressed', nextOn ? 'true' : 'false');
    }
    togglePrismaWidget(masterKey, nextOn, { refreshCurrentPage: true });
  }
  window.togglePageAnalytics = togglePageAnalytics;

  function closeOverviewCustomizer() {
    const pop = document.getElementById('overviewCustomizerPopover');
    const btn = document.getElementById('overviewCustomizerBtn');
    if (pop) pop.classList.remove('is-open');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }
  window.closeOverviewCustomizer = closeOverviewCustomizer;

  function toggleOverviewCustomizer(btnEl) {
    const pop = document.getElementById('overviewCustomizerPopover');
    if (!pop) return;
    const willOpen = !pop.classList.contains('is-open');
    closeAllActionMenus();
    closeAccountMenu();
    pop.classList.toggle('is-open', willOpen);
    if (btnEl) btnEl.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
  }
  window.toggleOverviewCustomizer = toggleOverviewCustomizer;

  document.addEventListener('click', function (e) {
    const wrap = document.getElementById('overviewCustomizerWrap');
    if (!wrap) return;
    if (!wrap.contains(e.target)) {
      closeOverviewCustomizer();
    }
  });

  function exportPrismaChartPng(cardId, filePrefix) {
    const card = document.getElementById(cardId);
    if (!card) return;
    const title = (card.querySelector('.db-acard__title')?.textContent || 'Grafik PRISMA').trim();
    const sub = (card.querySelector('.db-acard__sub')?.textContent || '').trim();
    const rows = Array.from(card.querySelectorAll('[data-export-label]')).map(function (el) {
      return {
        label: el.getAttribute('data-export-label') || '',
        value: el.getAttribute('data-export-value') || '',
        color: el.getAttribute('data-export-color') || '#005596',
        pct: Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-export-pct') || '0') || 0)),
      };
    });
    const svgEl = card.querySelector('svg[data-export-svg]');

    const scale = 2;
    const width = 760;
    const headerH = 84;
    const footerH = 44;
    const bodyH = svgEl ? 240 : Math.max(120, rows.length * 42 + 24);
    const height = headerH + bodyH + footerH;

    const canvas = document.createElement('canvas');
    canvas.width = width * scale;
    canvas.height = height * scale;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.scale(scale, scale);

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, width, height);

    ctx.fillStyle = '#005596';
    ctx.fillRect(0, 0, width, 4);

    ctx.fillStyle = '#0f172a';
    ctx.font = '600 18px "Public Sans", system-ui, sans-serif';
    ctx.fillText(title, 28, 38);

    if (sub) {
      ctx.fillStyle = '#64748b';
      ctx.font = '400 12.5px "Public Sans", system-ui, sans-serif';
      ctx.fillText(sub, 28, 58);
    }

    ctx.strokeStyle = '#e2e8f0';
    ctx.beginPath();
    ctx.moveTo(28, headerH - 8);
    ctx.lineTo(width - 28, headerH - 8);
    ctx.stroke();

    const finishExport = function () {
      ctx.fillStyle = '#94a3b8';
      ctx.font = '400 11px "Public Sans", system-ui, sans-serif';
      const stamp = new Date().toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
      ctx.fillText('PRISMA · BPS Kabupaten Banjar · Diekspor ' + stamp, 28, height - 16);

      const a = document.createElement('a');
      a.download = (filePrefix || 'grafik-prisma') + '-' + new Date().toISOString().slice(0, 10) + '.png';
      a.href = canvas.toDataURL('image/png');
      a.click();
      showToast('Grafik berhasil diunduh sebagai PNG.', 'ok', 2600);
    };

    if (svgEl) {
      const clone = svgEl.cloneNode(true);
      clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
      const svgText = new XMLSerializer().serializeToString(clone);
      const img = new Image();
      img.onload = function () {
        ctx.drawImage(img, 28, headerH + 6, width - 56, bodyH - 18);
        finishExport();
      };
      img.onerror = function () {
        finishExport();
      };
      img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svgText);
      return;
    }

    let y = headerH + 16;
    const barX = 240;
    const barMaxW = width - barX - 110;
    rows.forEach(function (r) {
      ctx.fillStyle = '#1e293b';
      ctx.font = '500 13px "Public Sans", system-ui, sans-serif';
      const trimmedLabel = r.label.length > 28 ? r.label.slice(0, 27) + '…' : r.label;
      ctx.fillText(trimmedLabel, 28, y + 14);

      ctx.fillStyle = '#f1f5f9';
      ctx.fillRect(barX, y + 3, barMaxW, 14);

      ctx.fillStyle = r.color;
      ctx.fillRect(barX, y + 3, Math.max(3, (barMaxW * r.pct) / 100), 14);

      ctx.fillStyle = '#0f172a';
      ctx.font = '600 12.5px "JetBrains Mono", monospace';
      ctx.textAlign = 'right';
      ctx.fillText(r.value, width - 28, y + 14);
      ctx.textAlign = 'left';

      y += 40;
    });

    finishExport();
  }
  window.exportPrismaChartPng = exportPrismaChartPng;

  function toggleDivisionEditRow(divId, forceOpen) {
    const targetForm = document.getElementById('divEditForm-' + divId);
    const targetBtn = document.querySelector('[data-div-edit-btn="' + divId + '"]');
    if (!targetForm) return;
    const willOpen = typeof forceOpen === 'boolean' ? forceOpen : targetForm.hidden;

    document.querySelectorAll('.db-div-row__edit').forEach(function (formEl) {
      formEl.hidden = true;
    });
    document.querySelectorAll('[data-div-edit-btn]').forEach(function (btnEl) {
      btnEl.setAttribute('aria-expanded', 'false');
    });

    if (willOpen) {
      targetForm.hidden = false;
      if (targetBtn) targetBtn.setAttribute('aria-expanded', 'true');
      const firstInput = targetForm.querySelector('input[name="name"]');
      if (firstInput) firstInput.focus();
    }
  }
  window.toggleDivisionEditRow = toggleDivisionEditRow;

  function toggleAcademicPanel(panelId, forceOpen) {
    const target = document.getElementById(panelId);
    if (!target) return;
    const willOpen = typeof forceOpen === 'boolean' ? forceOpen : target.hidden;
    document.querySelectorAll('[data-academic-panel]').forEach(function (el) {
      el.hidden = true;
    });
    if (willOpen) {
      target.hidden = false;
      const focusable = target.querySelector('input[type="text"], select');
      if (focusable) focusable.focus();
    }
  }
  window.toggleAcademicPanel = toggleAcademicPanel;

  // =========================================================================
  // Rubrik Penilaian & Kurikulum: Modal Tambah, Inline Edit, & Drag Reorder
  // =========================================================================
  function openAddAspectModal(scope, title, subtitle, placeholder) {
    const scopeInput = document.getElementById('addAspectScopeInput');
    const titleEl = document.getElementById('addAspectModalTitle');
    const subEl = document.getElementById('addAspectModalSub');
    const nameInput = document.getElementById('addAspectNameInput');
    if (scopeInput) scopeInput.value = scope || 'GLOBAL';
    if (titleEl && title) titleEl.textContent = title;
    if (subEl && subtitle) subEl.textContent = subtitle;
    if (nameInput) {
      nameInput.value = '';
      if (placeholder) nameInput.placeholder = placeholder;
    }
    openModal('modalAddAspect');
    if (nameInput) {
      setTimeout(function () { nameInput.focus(); }, 60);
    }
  }
  window.openAddAspectModal = openAddAspectModal;

  function toggleRubricEditRow(aspectId, forceOpen) {
    const targetForm = document.getElementById('rubricEditForm-' + aspectId);
    if (!targetForm) return;
    const willOpen = typeof forceOpen === 'boolean' ? forceOpen : targetForm.hidden;

    document.querySelectorAll('[data-rubric-edit-form]').forEach(function (formEl) {
      formEl.hidden = true;
      const parentRow = formEl.closest('.db-rubric-row');
      if (parentRow && parentRow.dataset.origDraggable === 'true') {
        parentRow.setAttribute('draggable', 'true');
      }
    });

    if (willOpen) {
      targetForm.hidden = false;
      const row = targetForm.closest('.db-rubric-row');
      if (row) {
        if (!row.dataset.origDraggable) {
          row.dataset.origDraggable = row.getAttribute('draggable') || 'false';
        }
        row.setAttribute('draggable', 'false');
      }
      const input = targetForm.querySelector('input[name="name"]');
      if (input) {
        input.focus();
        input.select();
      }
    }
  }
  window.toggleRubricEditRow = toggleRubricEditRow;

  function syncRubricNumbers(listEl) {
    const rows = Array.from(listEl.querySelectorAll(':scope > .db-rubric-row'));
    rows.forEach(function (row, idx) {
      const numEl = row.querySelector('[data-rubric-num]');
      if (numEl) numEl.textContent = String(idx + 1);
      const upBtn = row.querySelector('[data-rubric-move="up"]');
      const downBtn = row.querySelector('[data-rubric-move="down"]');
      if (upBtn) upBtn.disabled = idx === 0;
      if (downBtn) downBtn.disabled = idx === rows.length - 1;
    });
  }

  function setRubricSaveState(scope, state, text) {
    const pill = document.querySelector('[data-rubric-save-pill="' + scope + '"]');
    if (!pill) return;
    clearTimeout(pill._hideTimer);
    pill.hidden = false;
    pill.dataset.state = state;
    const label = pill.querySelector('[data-rubric-save-text]');
    if (label && text) label.textContent = text;
    if (state === 'saved') {
      pill._hideTimer = setTimeout(function () {
        pill.hidden = true;
        pill.dataset.state = 'idle';
      }, 2400);
    }
  }

  async function persistRubricOrder(listEl, prevOrderIds) {
    const scope = listEl.getAttribute('data-rubric-sortable');
    const url = listEl.getAttribute('data-reorder-url');
    if (!scope || !url) return;

    if (listEl._rubricSaving) {
      listEl._rubricQueued = true;
      return;
    }
    if (!listEl._rubricConfirmedIds) {
      listEl._rubricConfirmedIds = prevOrderIds;
    }

    const orderedIds = Array.from(listEl.querySelectorAll(':scope > .db-rubric-row'))
      .map(function (row) { return Number(row.getAttribute('data-aspect-id')); })
      .filter(function (id) { return Number.isFinite(id) && id > 0; });

    if (orderedIds.join(',') === listEl._rubricConfirmedIds.join(',')) return;

    listEl._rubricSaving = true;
    listEl._rubricQueued = false;
    setRubricSaveState(scope, 'saving', 'Menyimpan urutan...');
    try {
      const res = await fetch(url, {
        method: 'PATCH',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': prismaCsrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({ scope: scope, ordered_ids: orderedIds }),
      });
      if (!res.ok) {
        const errData = await res.json().catch(function () { return {}; });
        throw new Error(errData.message || 'Gagal menyimpan urutan aspek.');
      }
      listEl._rubricConfirmedIds = orderedIds;
      setRubricSaveState(scope, 'saved', 'Urutan tersimpan');
    } catch (err) {
      const rollbackIds = listEl._rubricConfirmedIds || prevOrderIds;
      const byId = new Map();
      listEl.querySelectorAll(':scope > .db-rubric-row').forEach(function (row) {
        byId.set(Number(row.getAttribute('data-aspect-id')), row);
      });
      rollbackIds.forEach(function (id) {
        const row = byId.get(id);
        if (row) listEl.appendChild(row);
      });
      syncRubricNumbers(listEl);
      listEl._rubricQueued = false;
      setRubricSaveState(scope, 'error', 'Gagal menyimpan');
      showToast(err?.message || 'Gagal menyimpan urutan aspek.', 'err', 4200);
    } finally {
      listEl._rubricSaving = false;
      if (listEl._rubricQueued) {
        persistRubricOrder(listEl, listEl._rubricConfirmedIds || prevOrderIds);
      }
    }
  }

  function moveRubricAspect(btn, delta) {
    const row = btn.closest('.db-rubric-row');
    const listEl = row ? row.parentElement : null;
    if (!row || !listEl || !listEl.hasAttribute('data-rubric-sortable')) return;

    const prevOrderIds = Array.from(listEl.querySelectorAll(':scope > .db-rubric-row'))
      .map(function (r) { return Number(r.getAttribute('data-aspect-id')); });

    if (delta < 0 && row.previousElementSibling) {
      listEl.insertBefore(row, row.previousElementSibling);
    } else if (delta > 0 && row.nextElementSibling) {
      listEl.insertBefore(row.nextElementSibling, row);
    } else {
      return;
    }

    syncRubricNumbers(listEl);
    btn.focus();
    persistRubricOrder(listEl, prevOrderIds);
  }
  window.moveRubricAspect = moveRubricAspect;

  function initRubricSortables(root) {
    const scopeRoot = root || document;
    scopeRoot.querySelectorAll('[data-rubric-sortable]').forEach(function (listEl) {
      if (listEl.dataset.rubricBound === '1') return;
      listEl.dataset.rubricBound = '1';

      let draggedRow = null;
      let prevOrderIds = [];

      function clearDropMarkers() {
        listEl.querySelectorAll('.is-drop-before, .is-drop-after').forEach(function (el) {
          el.classList.remove('is-drop-before', 'is-drop-after');
        });
      }

      listEl.addEventListener('dragstart', function (e) {
        const row = e.target.closest('.db-rubric-row');
        if (!row || row.parentElement !== listEl || row.getAttribute('draggable') !== 'true') {
          e.preventDefault();
          return;
        }
        const openEdit = row.querySelector('[data-rubric-edit-form]:not([hidden])');
        if (openEdit) {
          e.preventDefault();
          return;
        }
        draggedRow = row;
        prevOrderIds = Array.from(listEl.querySelectorAll(':scope > .db-rubric-row'))
          .map(function (r) { return Number(r.getAttribute('data-aspect-id')); });
        row.classList.add('is-dragging');
        if (e.dataTransfer) {
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', row.getAttribute('data-aspect-id') || '');
        }
      });

      listEl.addEventListener('dragover', function (e) {
        if (!draggedRow) return;
        const target = e.target.closest('.db-rubric-row');
        if (!target || target === draggedRow || target.parentElement !== listEl) return;
        e.preventDefault();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
        clearDropMarkers();
        const rect = target.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;
        target.classList.add(after ? 'is-drop-after' : 'is-drop-before');
      });

      listEl.addEventListener('drop', function (e) {
        if (!draggedRow) return;
        e.preventDefault();
        const target = e.target.closest('.db-rubric-row');
        if (target && target !== draggedRow && target.parentElement === listEl) {
          const rect = target.getBoundingClientRect();
          const after = e.clientY > rect.top + rect.height / 2;
          listEl.insertBefore(draggedRow, after ? target.nextElementSibling : target);
          syncRubricNumbers(listEl);
          persistRubricOrder(listEl, prevOrderIds);
        }
        clearDropMarkers();
      });

      listEl.addEventListener('dragend', function () {
        if (draggedRow) draggedRow.classList.remove('is-dragging');
        draggedRow = null;
        clearDropMarkers();
      });
    });
  }
  window.initRubricSortables = initRubricSortables;
  initRubricSortables(document);

  function filterAcademicRows(rawQuery) {
    const q = String(rawQuery || '').trim().toLowerCase();
    const list = document.getElementById('academicMasterList');
    if (!list) return;
    const rows = list.querySelectorAll('[data-academic-row]');
    let shown = 0;
    rows.forEach(function (row) {
      const hit = !q || (row.getAttribute('data-academic-row') || '').includes(q);
      row.style.display = hit ? '' : 'none';
      if (hit) shown++;
    });
    let emptyEl = list.querySelector(':scope > .db-search-empty');
    if (!emptyEl) {
      emptyEl = document.createElement('div');
      emptyEl.className = 'db-search-empty';
      list.appendChild(emptyEl);
    }
    emptyEl.textContent = 'Tidak ada entri yang cocok dengan "' + String(rawQuery || '').trim() + '".';
    emptyEl.hidden = !(q && rows.length && !shown);
  }
  window.filterAcademicRows = filterAcademicRows;

  function updatePdfLivePreview() {
    const nameVal = (document.getElementById('pdfOfficeName')?.value || '').trim() || 'Badan Pusat Statistik Kabupaten Banjar';
    const subVal = (document.getElementById('pdfOfficeSubtitle')?.value || '').trim() || 'Sistem PRISMA — Rekapitulasi Absensi & Logbook Harian Peserta Magang';
    const addrVal = (document.getElementById('pdfOfficeAddress')?.value || '').trim();
    const cityVal = (document.getElementById('pdfCity')?.value || '').trim() || 'Martapura';
    const footVal = (document.getElementById('pdfFooterNote')?.value || '').trim() || 'Dokumen ini dicetak secara otomatis melalui PRISMA BPS Kabupaten Banjar';

    const prevName = document.getElementById('pdfPrevOfficeName');
    const prevSub = document.getElementById('pdfPrevSubtitle');
    const prevAddr = document.getElementById('pdfPrevAddress');
    const prevSign = document.getElementById('pdfPrevSignOffice');
    const prevCity = document.getElementById('pdfPrevCity');
    const prevFoot = document.getElementById('pdfPrevFooter');

    if (prevName) prevName.textContent = nameVal;
    if (prevSub) prevSub.textContent = subVal;
    if (prevAddr) {
      prevAddr.textContent = addrVal;
      prevAddr.hidden = addrVal === '';
    }
    if (prevSign) prevSign.textContent = 'Pembimbing ' + nameVal;
    if (prevCity) prevCity.textContent = cityVal;
    if (prevFoot) prevFoot.textContent = footVal.replace(/\.+$/, '');
  }
  window.updatePdfLivePreview = updatePdfLivePreview;

  // =========================================================================
  // Smooth Logout Flow (Konfirmasi ringan + 3-state morph + shell exit)
  // =========================================================================
  let isLoggingOut = false;

  function openLogoutModal() {
    closeAccountMenu();
    closeAllActionMenus();
    const btn = document.getElementById('logoutSubmitBtn');
    const cancelBtn = document.getElementById('logoutCancelBtn');
    const closeBtn = document.getElementById('logoutCloseBtn');
    if (btn && !isLoggingOut) {
      btn.dataset.state = 'idle';
      btn.disabled = false;
      btn.setAttribute('aria-busy', 'false');
    }
    if (cancelBtn) cancelBtn.disabled = false;
    if (closeBtn) closeBtn.disabled = false;
    openModal('modalLogout');
    setTimeout(function () {
      document.getElementById('logoutCancelBtn')?.focus();
    }, 30);
  }
  window.openLogoutModal = openLogoutModal;

  function closeLogoutModal() {
    if (isLoggingOut) return;
    closeModal('modalLogout');
  }
  window.closeLogoutModal = closeLogoutModal;

  (function () {
    const form = document.getElementById('logoutForm');
    const btn = document.getElementById('logoutSubmitBtn');
    const cancelBtn = document.getElementById('logoutCancelBtn');
    const closeBtn = document.getElementById('logoutCloseBtn');
    const liveStatus = document.getElementById('logoutLiveStatus');
    const progressWrap = document.getElementById('dbNavProgress');
    const shell = document.querySelector('.db-shell');
    if (!form || !btn || typeof window.fetch !== 'function') return;

    const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wait = (ms) => new Promise(resolve => setTimeout(resolve, ms));

    function setLogoutState(state) {
      btn.dataset.state = state;
      btn.setAttribute('aria-busy', state === 'loading' ? 'true' : 'false');
      const busy = state !== 'idle';
      btn.disabled = busy;
      if (cancelBtn) cancelBtn.disabled = busy;
      if (closeBtn) closeBtn.disabled = busy;
    }

    form.addEventListener('submit', async function (event) {
      if (isLoggingOut) {
        event.preventDefault();
        return;
      }
      event.preventDefault();
      isLoggingOut = true;

      const startedAt = performance.now();
      const minBusyMs = prefersReducedMotion() ? 0 : 300;
      const successHoldMs = prefersReducedMotion() ? 60 : 320;
      const leaveFadeMs = prefersReducedMotion() ? 0 : 180;

      setLogoutState('loading');
      startNavProgress();
      if (liveStatus) liveStatus.textContent = 'Mengakhiri sesi PRISMA Anda...';

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: new FormData(form),
          credentials: 'same-origin',
        });

        const elapsed = performance.now() - startedAt;
        if (elapsed < minBusyMs) await wait(minBusyMs - elapsed);

        const contentType = response.headers.get('content-type') || '';
        const data = contentType.includes('application/json') ? await response.json() : null;

        if ((response.ok && data?.ok) || response.status === 419 || response.status === 401) {
          const redirectUrl = (data && data.redirect) ? data.redirect : @json(route('login'));
          progressWrap?.classList.add('is-success');
          finishNavProgress();
          setLogoutState('success');
          if (liveStatus) liveStatus.textContent = 'Sesi berakhir dengan aman. Mengarahkan ke halaman masuk...';

          await wait(successHoldMs);
          if (leaveFadeMs > 0) {
            document.getElementById('modalLogout')?.classList.add('is-leaving');
            shell?.classList.add('is-leaving');
            await wait(leaveFadeMs);
          }
          window.location.assign(redirectUrl);
          return;
        }

        throw new Error(data?.message || 'Gagal mengakhiri sesi.');
      } catch (err) {
        isLoggingOut = false;
        progressWrap?.classList.remove('is-success');
        finishNavProgress();
        setLogoutState('idle');
        const msg = (err && err.message) ? err.message : 'Tidak dapat terhubung ke server. Coba keluar kembali.';
        if (liveStatus) liveStatus.textContent = msg;
        showToast(msg, 'err', 5200);
      }
    });
  })();

  let pendingConfirmForm = null;
  let pendingConfirmSubmitter = null;
  function openConfirmModal(target, message, danger) {
    const form = target.tagName === 'FORM' ? target : target.closest('form');
    if (!form) return true;
    pendingConfirmForm = form;
    pendingConfirmSubmitter = target.tagName === 'BUTTON' ? target : null;
    document.getElementById('confirmMessage').textContent = message;
    const btn = document.getElementById('confirmProceedBtn');
    btn.className = 'db-btn ' + (danger ? 'db-btn--danger' : 'db-btn--primary');
    btn.textContent = danger ? 'Ya, Lanjutkan' : 'Lanjutkan';
    openModal('modalConfirm');
    return false;
  }

  document.getElementById('confirmProceedBtn')?.addEventListener('click', function () {
    const form = pendingConfirmForm;
    const submitter = pendingConfirmSubmitter;
    pendingConfirmForm = null;
    pendingConfirmSubmitter = null;
    closeModal('modalConfirm');
    if (!form) return;
    if (submitter && submitter.name) {
      const hidden = document.createElement('input');
      hidden.type = 'hidden';
      hidden.name = submitter.name;
      hidden.value = submitter.value;
      form.appendChild(hidden);
    }
    form.submit();
  });

  function copyCredential(btn) {
    navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
      btn.textContent = 'Tersalin';
      showToast('Berhasil disalin ke papan klip.', 'ok', 3000);
    });
  }

  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      if (cmdModal && cmdModal.classList.contains('is-open')) {
        closeCommandPalette();
      } else {
        openCommandPalette();
      }
      return;
    }
    if (e.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
      const localSearch = document.querySelector('[data-tab-panel="' + currentTab + '"] [data-tab-search]');
      e.preventDefault();
      if (localSearch) {
        localSearch.focus();
      } else {
        openCommandPalette();
      }
      return;
    }
    if (e.key === 'Escape') {
      closeCommandPalette();
      closeAccountMenu();
      closeAllActionMenus();
      closeOverviewCustomizer();
      closePdfPreview();
      // Modal form statis (data-static-modal="true"), modal kredensial, dan modal logout sedang memproses tidak ditutup via Escape
      document.querySelectorAll('.db-modal.is-open:not(#modalCredential)').forEach(function (m) {
        if (m.getAttribute('data-static-modal') === 'true') return;
        if (m.id === 'modalLogout' && isLoggingOut) return;
        m.classList.remove('is-open');
      });
      syncModalBodyLock();
    }
  });
</script>
</body>
</html>
