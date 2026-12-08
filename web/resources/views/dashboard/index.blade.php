<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal" data-role="{{ $user->role }}" data-theme="{{ $user->theme }}" data-font="{{ $user->font_scale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Dashboard — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Workspace manajemen magang terpadu BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" content="#f8fafc">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Serif:wght@500;600&display=swap" rel="stylesheet">
<script>/* "Ikuti perangkat" diputuskan sebelum render agar tidak berkedip */
if (document.documentElement.dataset.theme === 'system') document.documentElement.dataset.theme = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';</script>
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/base.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/window/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/files/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/stat/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/diagrams/diagram.css') }}">
<link rel="stylesheet" href="{{ asset('assets/icons/icon.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/calendar/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/fields/fields.css') }}">
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}">
</head>
<body class="ui">
@php
  $roleLabels = [
      'SUPER_ADMIN' => 'Super Admin',
      'MENTOR' => 'Pembimbing BPS',
      'INTERN' => 'Peserta Magang',
  ];
  $roleLabel = $roleLabels[$user->role] ?? $user->role;

  // Hal yang perlu ditindaklanjuti akun ini: dipakai blok "Perlu Ditindaklanjuti" di Ringkasan dan badge sidebar
  $me = ($user->isIntern() && $user->internProfile) ? $user->internProfile : $user;
  $isLockedIntern = $user->isLockedIntern();
  $mustChangePassword = (bool) $user->must_change_password;
  $needsOnboarding = ! $mustChangePassword && $user->needsOnboarding();
  $today = today();
  $current = $summaryInterns->where('is_current', true);
  $todos = collect();
  $lacksReview = fn ($i, $dir) => ! $i->reviews->contains('direction', $dir);
  $endingSoon = $current->filter(fn ($i) => $i->stage === 'running' && $today->diffInDays($i->end_date) <= 7);
  if ($user->isSuperAdmin()) {
      $verifying = $summaryInterns->where('stage', 'verifying')->count();
      if ($verifying) $todos->push(['n' => $verifying, 'text' => $verifying . ' peserta sudah melengkapi data dan menunggu verifikasi Anda', 'tab' => 'interns', 'label' => 'Data Peserta']);
      $invited = $summaryInterns->where('stage', 'invited')->count();
      if ($invited) $todos->push(['n' => $invited, 'text' => $invited . ' peserta belum melengkapi data pendaftarannya (ingatkan lewat WhatsApp)', 'tab' => 'interns', 'label' => 'Data Peserta']);
      if ($endingSoon->count()) $todos->push(['n' => $endingSoon->count(), 'text' => $endingSoon->count() . ' peserta selesai magang dalam 7 hari: siapkan surat keterangan selesai', 'tab' => 'interns', 'label' => 'Data Peserta']);
      $noMentor = $current->where('stage', 'running')->whereNull('mentor_id')->count();
      if ($noMentor) $todos->push(['n' => $noMentor, 'text' => $noMentor . ' peserta aktif belum punya pembimbing', 'tab' => 'mentors', 'label' => 'Kelompok Bimbingan']);
      foreach ($mentors->filter(fn ($m) => $m->active_interns_count >= $m->max_quota) as $m) {
          $todos->push(['text' => 'Kuota Fungsi ' . $m->bps_division . ' (' . $m->user->name . ') sudah penuh', 'tab' => 'mentors', 'label' => 'Kelompok Bimbingan']);
      }
      $unreviewed = $summaryInterns->where('is_current', false)->where('status', '!=', 'CANCELLED')->filter(fn ($i) => $i->reviews->count() < 2)->count();
      if ($unreviewed) $todos->push(['n' => $unreviewed, 'text' => $unreviewed . ' alumni belum lengkap evaluasi dua arahnya', 'tab' => 'reviews', 'label' => 'Evaluasi']);
  } elseif ($user->isMentor()) {
      foreach ($summaryInterns->filter(fn ($i) => in_array($i->stage, ['running', 'alumni'], true) && $lacksReview($i, 'MENTOR_TO_INTERN')) as $i) {
          $todos->push(['text' => 'Anda belum mengevaluasi ' . $i->user->name, 'tab' => 'reviews', 'label' => 'Evaluasi']);
      }
      foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->contains('status', 'SUBMITTED')) as $i) {
          $pendingCount = $i->projects->where('status', 'SUBMITTED')->count();
          $todos->push(['text' => $pendingCount . ' proyek ' . $i->user->name . ' menunggu persetujuan Anda', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      }
      foreach ($current->filter(fn ($i) => $i->stage === 'running' && $i->has_project && $i->projects->isEmpty()) as $i) {
          $todos->push(['text' => $i->user->name . ' belum menambahkan proyek akhir', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      }
      foreach ($endingSoon as $i) {
          $todos->push(['text' => 'Magang ' . $i->user->name . ' berakhir ' . $i->end_date->translatedFormat('d M') . ', jangan lupa evaluasinya', 'tab' => 'reviews', 'label' => 'Evaluasi']);
      }
  } elseif ($me instanceof \App\Models\InternProfile && in_array($me->stage, ['running', 'alumni'], true)) {
      if ($me->mentor_id && $lacksReview($me, 'INTERN_TO_MENTOR')) $todos->push(['text' => 'Anda belum mengevaluasi pembimbing Anda', 'tab' => 'reviews', 'label' => 'Evaluasi']);
      if ($me->has_project && $me->projects->isEmpty()) $todos->push(['text' => 'Proyek akhir belum ditambahkan', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      elseif ($me->has_project && $me->projects->contains('status', 'REVISION')) $todos->push(['text' => 'Ada proyek akhir yang perlu direvisi sesuai catatan pembimbing', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      elseif ($me->has_project && $me->projects->contains('status', 'SUBMITTED')) $todos->push(['text' => 'Proyek akhir Anda menunggu persetujuan pembimbing', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      if (! $me->letters->contains('type', 'PENERIMAAN')) $todos->push(['text' => 'Surat penerimaan dari BPS belum diarsipkan; unggah jika Anda sudah menerimanya', 'tab' => 'archives', 'label' => 'Arsip Surat']);
  }
  $badges = $todos->groupBy('tab')->map(fn ($g) => $g->sum(fn ($t) => $t['n'] ?? 1));

  // Navigasi: grup hanya penanda (tidak bisa ditutup); grup tanpa judul ditaruh paling atas
  $navGroups = [
      [
          'group' => null,
          'items' => [
              ['id' => 'overview', 'label' => 'Ringkasan', 'icon' => 'squares-2x2', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
          ],
      ],
      [
          'group' => 'Magang',
          'items' => [
              ['id' => 'interns', 'label' => 'Data Peserta', 'icon' => 'users', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'mentors', 'label' => 'Kelompok Bimbingan', 'icon' => 'user-plus', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'projects', 'label' => 'Proyek Akhir', 'icon' => 'folder', 'roles' => $showProjects ? ['SUPER_ADMIN', 'MENTOR', 'INTERN'] : []],
              ['id' => 'reviews', 'label' => 'Evaluasi', 'icon' => 'chat-bubble-left-ellipsis', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
              ['id' => 'archives', 'label' => 'Arsip Surat', 'icon' => 'archive-box', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
          ],
      ],
      [
          'group' => 'Data Master',
          'items' => [
              ['id' => 'institutions', 'label' => 'Kampus & Jurusan', 'icon' => 'academic-cap', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'users', 'label' => 'Pengguna', 'icon' => 'shield-check', 'roles' => ['SUPER_ADMIN']],
          ],
      ],
  ];

  $tabMeta = [
      'overview' => ['group' => 'PRISMA', 'title' => 'Ringkasan'],
      'interns' => ['group' => 'Magang', 'title' => 'Data Peserta'],
      'mentors' => ['group' => 'Magang', 'title' => 'Kelompok Bimbingan'],
      'projects' => ['group' => 'Magang', 'title' => 'Proyek Akhir'],
      'reviews' => ['group' => 'Magang', 'title' => 'Evaluasi'],
      'archives' => ['group' => 'Magang', 'title' => 'Arsip Surat'],
      'institutions' => ['group' => 'Data Master', 'title' => 'Kampus & Jurusan'],
      'users' => ['group' => 'Data Master', 'title' => 'Pengguna'],
      'profile' => ['group' => 'Akun', 'title' => 'Akun Saya'],
      'settings' => ['group' => 'Akun', 'title' => 'Pengaturan'],
  ];

  $brandSub = match (true) {
      $user->isSuperAdmin() => 'Super Admin · BPS Banjar',
      $user->isMentor() => 'Fungsi ' . ($user->mentorProfile?->bps_division ?? 'BPS'),
      $isLockedIntern => 'Peserta · Mode Arsip',
      default => $me instanceof \App\Models\InternProfile && $me->mentor?->bps_division ? 'Peserta · Fungsi ' . $me->mentor->bps_division : 'Peserta · BPS Banjar',
  };

  $initials = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');

  $myPhoto = $me->photo_url;
  [$profileIncomplete, $profileIncompleteText] = match (true) {
      $user->isIntern() && $user->internProfile !== null => [
          ! $me->phone || ! $me->gender || ! $me->address || ! $me->emergency_contact_phone,
          'Data diri Anda belum lengkap. Lengkapi nomor WhatsApp, jenis kelamin, alamat domisili, dan kontak darurat di Akun Saya.',
      ],
      $user->mentorProfile !== null => [
          ! $user->phone || ! $user->mentorProfile->position,
          'Data pembimbing Anda belum lengkap. Lengkapi nomor WhatsApp dan jabatan di Akun Saya agar peserta dapat melihat profil pembimbingnya.',
      ],
      default => [
          ! $user->phone,
          'Lengkapi nomor WhatsApp Anda di Akun Saya.',
      ],
  };

  // Index untuk Global Command Palette (terbatas ketat pada data milik peran yang sedang login)
  $cmdItems = [];
  foreach ($navGroups as $grp) {
      foreach ($grp['items'] as $it) {
          if (in_array($user->role, $it['roles'], true)) {
              $cmdItems[] = [
                  'group' => 'Navigasi',
                  'title' => $it['label'],
                  'meta' => $grp['group'] ?? 'Utama',
                  'tab' => $it['id'],
                  'search' => strtolower($it['label'] . ' ' . ($grp['group'] ?? '')),
              ];
          }
      }
  }
  $cmdItems[] = ['group' => 'Navigasi', 'title' => 'Akun Saya', 'meta' => 'Akun', 'tab' => 'profile', 'search' => 'akun saya profil kata sandi'];
  $cmdItems[] = ['group' => 'Navigasi', 'title' => 'Pengaturan', 'meta' => 'Akun', 'tab' => 'settings', 'search' => 'pengaturan tema gelap terang font'];

  if ($user->isSuperAdmin() || $user->isMentor()) {
      foreach ($allInterns->take(60) as $ci) {
          $cmdItems[] = [
              'group' => 'Peserta Magang',
              'title' => $ci->user->name,
              'meta' => ($ci->institution?->canonical_name ?? 'Peserta') . ' · ' . ($ci->nim_nisn ?? ''),
              'tab' => 'interns',
              'query' => $ci->user->name,
              'search' => strtolower($ci->user->name . ' ' . ($ci->nim_nisn ?? '') . ' ' . ($ci->institution?->canonical_name ?? '')),
          ];
      }
      foreach ($mentors as $cm) {
          $cmdItems[] = [
              'group' => 'Pembimbing BPS',
              'title' => $cm->user->name,
              'meta' => 'Fungsi ' . $cm->bps_division,
              'tab' => 'mentors',
              'query' => $cm->user->name,
              'search' => strtolower($cm->user->name . ' ' . $cm->bps_division . ' ' . ($cm->nip ?? '')),
          ];
      }
  }
  if ($showProjects) {
      foreach ($projects->take(40) as $cp) {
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
  foreach ($letters->take(40) as $cl) {
      $cmdItems[] = [
          'group' => 'Arsip Surat',
          'title' => $cl->letter_number ?: ($cl->type_label ?? $cl->type),
          'meta' => $cl->institution?->canonical_name ?? ($cl->letter_date?->format('d M Y') ?? ''),
          'tab' => 'archives',
          'query' => $cl->letter_number ?: '',
          'search' => strtolower(($cl->letter_number ?? '') . ' ' . ($cl->type ?? '') . ' ' . ($cl->institution?->canonical_name ?? '')),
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
            <x-iconsax-out-sidebar-right class="ic ic-svg ic-16" />
          </span>
        </span>
        <span class="db-logo__text">
          <b>PRISMA</b><sup class="db-logo__ver">v1.0</sup>
        </span>
      </button>

      <!-- Single Sidebar Toggle Button -->
      <button type="button" class="db-collapse-btn" onclick="toggleSidebar()" title="Ciutkan sidebar" aria-label="Ciutkan sidebar">
        <x-iconsax-out-sidebar-left class="ic ic-svg ic-16" aria-hidden="true" />
      </button>
    </div>

    <!-- Quick Jump / Global Search Trigger inside Sidebar -->
    <div class="db-side__search">
      <button type="button" class="db-cmd-trigger" onclick="openCommandPalette()" title="Cari cepat (Ctrl+K)" aria-label="Cari cepat atau lompat ke menu (Ctrl+K)">
        <x-heroicon-o-magnifying-glass class="ic ic-svg ic-16" aria-hidden="true" />
        <span class="db-cmd-trigger__text">Cari cepat...</span>
        <span class="db-cmd-trigger__kbd">Ctrl K</span>
      </button>
    </div>

    <nav class="db-side__scroll" id="sidebarNavList">
      @foreach ($navGroups as $group)
        @php
          $groupItems = array_values(array_filter($group['items'], fn ($item) => in_array($user->role, $item['roles'], true)));
        @endphp
        @if (count($groupItems) > 0)
          <div class="db-nav-group">
            @if ($group['group'])
              <div class="db-nav-group__head">{{ $group['group'] }}</div>
            @endif

            <div class="db-nav-group__items">
              @foreach ($groupItems as $item)
                @php $isActive = $activeTab === $item['id']; @endphp
                <button
                  type="button"
                  data-nav-id="{{ $item['id'] }}"
                  data-nav-label="{{ $item['label'] }}"
                  onclick="switchTab('{{ $item['id'] }}', '{{ $item['label'] }}')"
                  title="{{ $item['label'] }}"
                  class="db-nav-item {{ $isActive ? 'is-active' : '' }}"
                  @if ($isActive) aria-current="page" @endif
                >
                  @svg('heroicon-o-' . $item['icon'], 'ic ic-svg ic-16', ['aria-hidden' => 'true'])
                  <span class="db-nav-item__label">{{ $item['label'] }}</span>
                  @if ($badges->get($item['id']))
                    <span class="db-nav-item__badge" aria-label="{{ $badges[$item['id']] }} perlu ditindaklanjuti">{{ $badges[$item['id']] }}</span>
                  @endif
                </button>
              @endforeach
            </div>
          </div>
        @endif
      @endforeach
    </nav>

    <!-- Pinned Footer in Sidebar: Panduan & Pengaturan -->
    <div class="db-side__foot">
      <a href="{{ route('panduan') }}" class="db-nav-item" title="Panduan PRISMA">
        <x-heroicon-o-question-mark-circle class="ic ic-svg ic-16" aria-hidden="true" />
        <span class="db-nav-item__label">Panduan</span>
      </a>
      <button
        type="button"
        data-nav-id="settings"
        data-nav-label="Pengaturan"
        onclick="switchTab('settings', 'Pengaturan')"
        title="Pengaturan"
        class="db-nav-item {{ $activeTab === 'settings' ? 'is-active' : '' }}"
      >
        <x-heroicon-o-cog-6-tooth class="ic ic-svg ic-16" aria-hidden="true" />
        <span class="db-nav-item__label">Pengaturan</span>
      </button>
    </div>
  </aside>

  <!-- MAIN WORKSPACE -->
  <div class="db-main">
@php
  $todoCount = $todos->count();
@endphp
    <header class="db-top">
      <div class="db-top__left">
        <!-- Mobile-only drawer button (hidden on desktop so only sidebar has toggle) -->
        <button type="button" class="db-mobile-open-btn" onclick="toggleSidebar()" aria-label="Buka menu">
          <x-iconsax-out-sidebar-right class="ic ic-svg ic-16" aria-hidden="true" />
        </button>

        @php
          $activeMeta = $tabMeta[$activeTab] ?? ['group' => 'PRISMA', 'title' => 'Ringkasan'];
        @endphp
        <div class="db-top__context" aria-label="Halaman aktif">
          <span class="db-top__group" id="dbTopGroup">{{ $activeMeta['group'] }}</span>
          <span class="db-top__sep" aria-hidden="true">/</span>
          <span class="db-top__title" id="dbTopTitle">{{ $activeMeta['title'] }}</span>
        </div>
      </div>

      <!-- Calm, Restraint-First Topbar Right -->
      <div class="db-top__right">
        @if ($todoCount > 0)
          <div class="db-notif-wrap">
            <button
              type="button"
              class="db-todo-pill"
              id="notifMenuBtn"
              onclick="toggleNotifMenu(event)"
              aria-expanded="false"
              aria-haspopup="menu"
            >
              <span class="db-todo-pill__dot" aria-hidden="true"></span>
              <span>{{ $todoCount }} perlu ditindak</span>
            </button>

            <div class="db-notif-menu" id="notifMenu" role="menu">
              <div class="db-notif-menu__head">
                <span class="db-notif-menu__title">Perlu Ditindaklanjuti</span>
                <span class="ui-chip ui-chip--orange">{{ $todoCount }} item</span>
              </div>
              <div class="db-notif-menu__list">
                @foreach ($todos as $todo)
                  <button
                    type="button"
                    class="db-notif-item"
                    onclick="switchTab('{{ $todo['tab'] }}'); closeNotifMenu();"
                  >
                    <span class="db-notif-item__dot" aria-hidden="true"></span>
                    <span class="db-notif-item__body">
                      <span class="db-notif-item__text">{{ $todo['text'] }}</span>
                      <span class="db-notif-item__tab">Buka {{ $todo['label'] }} →</span>
                    </span>
                  </button>
                @endforeach
              </div>
            </div>
          </div>
          <span class="db-top__div" aria-hidden="true"></span>
        @endif

        <button
          type="button"
          class="db-acct-btn"
          id="acctMenuBtn"
          onclick="toggleAccountMenu(event)"
          title="{{ $user->name }} · {{ $roleLabel }}"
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

        <div class="db-acct-menu" id="acctMenu">
          <div class="db-acct-menu__head" style="display:flex;align-items:center;gap:10px;">
            @if ($myPhoto)
              <img class="db-acct-photo" style="width:36px;height:36px;" src="{{ $myPhoto }}" alt="Foto {{ $user->name }}">
            @else
              <span class="ui-avatar" style="width:36px;height:36px;font-size:13px;flex-shrink:0;">{{ $initials }}</span>
            @endif
            <div style="min-width:0;">
              <div class="db-acct-menu__name">{{ $user->name }}</div>
              <div class="db-acct-menu__email">{{ $user->email }} · {{ $roleLabel }}</div>
            </div>
          </div>

          <button type="button" class="db-acct-menu__item" onclick="switchTab('profile', 'Akun Saya'); closeAccountMenu();">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            <span>Akun Saya</span>
          </button>

          <a href="{{ route('landing') }}" class="db-acct-menu__item">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            <span>Halaman Beranda</span>
          </a>

          <div style="border-top:1px solid var(--u-line);margin:4px 0;"></div>

          <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="db-acct-menu__item db-acct-menu__item--danger">
              <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" x2="9" y1="12" y2="12"/></svg>
              <span>Keluar</span>
            </button>
          </form>
        </div>
      </div>
    </header>

    <!-- INDEPENDENT MAIN SCROLL VIEWPORT -->
    <main class="db-scroll" id="dbScroll">
      <div class="db-container">
        @if ($isLockedIntern)
          <div class="db-banner db-banner--warn" role="status">
            <span><strong>Mode Arsip (Hanya Baca):</strong> Masa magang Anda telah selesai. Anda tetap dapat masuk untuk melihat dan mengunduh riwayat, surat, proyek, serta evaluasi, namun seluruh fitur perubahan telah dikunci.</span>
          </div>
        @endif

        @if ($mustChangePassword)
          <div class="db-banner db-banner--warn" role="alert">
            <span><strong>Ganti Kata Sandi Default:</strong> Demi keamanan akun, ubah kata sandi default Anda di bawah ini sebelum menggunakan fitur PRISMA lainnya.</span>
          </div>
        @elseif ($needsOnboarding)
          <div class="db-banner db-banner--warn" role="alert">
            <span><strong>Wajib Lengkapi Data Diri:</strong> Isi dan simpan formulir data diri di bawah ini terlebih dahulu sebelum mengakses menu lainnya.</span>
          </div>
        @endif

        <!-- TAB: OVERVIEW -->
        <section data-tab-panel="overview" style="{{ $activeTab === 'overview' ? '' : 'display:none;' }}">
          @if (! $isLockedIntern && ! $needsOnboarding && $profileIncomplete && $user->internProfile?->status !== 'PENDING')
            <div class="db-banner db-banner--info" style="margin-bottom:20px;">
              <span>{{ $profileIncompleteText }}</span>
              <button type="button" class="db-btn db-btn--sm" onclick="switchTab('profile', 'Akun Saya')">Lengkapi Sekarang</button>
            </div>
          @endif
          @include('dashboard.partials.tab-overview')
        </section>

        @if ($user->isSuperAdmin() || $user->isMentor())
          <!-- TAB: INTERNS -->
          <section data-tab-panel="interns" style="{{ $activeTab === 'interns' ? '' : 'display:none;' }}">
            @include('dashboard.partials.tab-interns')
          </section>

          <!-- TAB: INSTITUTIONS -->
          <section data-tab-panel="institutions" style="{{ $activeTab === 'institutions' ? '' : 'display:none;' }}">
            @include('dashboard.partials.tab-institutions')
          </section>

          <!-- TAB: KELOLA AKUN & BIMBINGAN -->
          <section data-tab-panel="mentors" style="{{ $activeTab === 'mentors' ? '' : 'display:none;' }}">
            @include('dashboard.partials.tab-mentors')
          </section>
        @endif

        <!-- TAB: ARCHIVES -->
        <section data-tab-panel="archives" style="{{ $activeTab === 'archives' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-archives')
        </section>

        @if ($showProjects)
          <!-- TAB: PROJECTS -->
          <section data-tab-panel="projects" style="{{ $activeTab === 'projects' ? '' : 'display:none;' }}">
            @include('dashboard.partials.tab-projects')
          </section>
        @endif

        <!-- TAB: REVIEWS -->
        <section data-tab-panel="reviews" style="{{ $activeTab === 'reviews' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-reviews')
        </section>

        <!-- TAB: AKUN SAYA -->
        <section data-tab-panel="profile" style="{{ $activeTab === 'profile' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-profile')
        </section>

        <!-- TAB: PENGATURAN TAMPILAN -->
        <section data-tab-panel="settings" style="{{ $activeTab === 'settings' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-settings')
        </section>

        @if ($user->isSuperAdmin())
          <!-- TAB: MANAJEMEN PENGGUNA -->
          <section data-tab-panel="users" style="{{ $activeTab === 'users' ? '' : 'display:none;' }}">
            @include('dashboard.partials.tab-users')
          </section>
        @endif
      </div>
    </main>
  </div>
</div>

<!-- GLOBAL MODAL: DETAIL BIODATA PESERTA MAGANG -->
<div id="modalInternDetail" class="db-modal" onclick="if(event.target===this)closeModal('modalInternDetail')">
  <div class="db-modal__panel" style="max-width:660px;">
    <div class="db-card__head">
      <div style="display:flex;align-items:center;gap:14px;min-width:0;">
        <img id="internDetailPhoto" src="" alt="" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:84px;height:84px;border-radius:14px;object-fit:cover;border:1px solid var(--u-line);display:none;cursor:zoom-in;flex-shrink:0;">
        <span id="internDetailInitials" class="ui-avatar" style="width:84px;height:84px;font-size:24px;border-radius:14px;flex-shrink:0;">M</span>
        <div style="min-width:0;">
          <h3 id="internDetailName" class="db-card__title" style="font-size:16px;">Detail Peserta Magang</h3>
          <div id="internDetailSub" class="db-card__sub" style="font-family:var(--font-mono);margin-top:2px;">NIM —</div>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <span id="internDetailStatus" class="ui-chip">Aktif</span>
        <button type="button" class="db-collapse-btn" onclick="closeModal('modalInternDetail')" aria-label="Tutup">&times;</button>
      </div>
    </div>

    <div class="db-card__body" style="display:grid;gap:14px;">
      <!-- Ringkasan Baca: Identitas, Akademik, Kontak & Darurat -->
      <div class="db-grid-2" style="padding:14px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;gap:12px 16px;">
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Institusi & Program Studi</div>
          <div id="internDetailInst" style="font-weight:500;margin-top:2px;">-</div>
          <div id="internDetailMajor" style="color:var(--u-muted);margin-top:1px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Pembimbing & Periode</div>
          <div id="internDetailMentor" style="font-weight:500;margin-top:2px;">-</div>
          <div id="internDetailPeriod" style="color:var(--u-muted);margin-top:1px;font-variant-numeric:tabular-nums;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Kontak Peserta</div>
          <div id="internDetailEmail" style="font-weight:500;margin-top:2px;word-break:break-word;">-</div>
          <div id="internDetailPhoneView" style="color:var(--u-muted);margin-top:2px;font-family:var(--font-mono);">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Jalur & Dokumen Arsip</div>
          <div id="internDetailTrack" style="font-weight:500;margin-top:2px;">-</div>
          <div id="internDetailDocs" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:5px;"></div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Tempat & Tanggal Lahir</div>
          <div id="internDetailBirthView" style="margin-top:2px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Alamat Domisili</div>
          <div id="internDetailAddressView" style="margin-top:2px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Kontak Darurat (Orang Tua / Wali)</div>
          <div id="internDetailEmgNameView" style="font-weight:500;margin-top:2px;">-</div>
          <div id="internDetailEmgPhoneView" style="color:var(--u-muted);margin-top:1px;font-family:var(--font-mono);">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Dosen / Guru Pembimbing</div>
          <div id="internDetailSupNameView" style="font-weight:500;margin-top:2px;">-</div>
          <div id="internDetailSupContactView" style="color:var(--u-muted);margin-top:1px;word-break:break-word;">-</div>
        </div>
      </div>

      <div id="internDetailReadActions" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
          <a id="internDetailWaBtn" href="#" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm" style="display:none;">Chat WhatsApp</a>
          <a id="internDetailMailBtn" href="#" class="db-btn db-btn--sm" style="display:none;">Kirim Email</a>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="button" id="internDetailEditToggle" class="db-btn db-btn--sm" onclick="toggleInternEditForm(true)" style="display:none;">Edit Biodata</button>
          <button type="button" class="db-btn db-btn--primary db-btn--sm" onclick="closeModal('modalInternDetail')">Tutup</button>
        </div>
      </div>

      <!-- Form Perbarui Biodata (tersembunyi secara default, dibuka hanya saat tombol Edit Biodata diklik) -->
      <form id="internDetailForm" action="#" method="POST" enctype="multipart/form-data" style="display:none;gap:12px;border-top:1px solid var(--u-line);padding-top:14px;">
        @csrf
        @method('PATCH')
        <input type="hidden" name="redirect_tab" id="internDetailRedirectTab" value="interns">

        <div style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">
          Edit Biodata Peserta
        </div>

        <div class="db-grid-3">
          <div class="db-field">
            <label class="db-label">No. WhatsApp / Telepon</label>
            <input type="tel" name="phone" id="internDetailPhoneInput" placeholder="0812-xxxx-xxxx" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Jenis Kelamin</label>
            <select name="gender" id="internDetailGenderInput" class="db-select">
              <option value="">-- Pilih --</option>
              <option value="L">Laki-laki (L)</option>
              <option value="P">Perempuan (P)</option>
            </select>
          </div>
          <div class="db-field">
            <label class="db-label">Semester / Kelas</label>
            <input type="number" name="semester" id="internDetailSemesterInput" min="1" max="14" placeholder="Opsional" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Tempat Lahir</label>
            <input type="text" name="birth_place" id="internDetailBirthPlaceInput" maxlength="100" placeholder="Contoh: Martapura" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Tanggal Lahir</label>
            <input type="date" name="birth_date" id="internDetailBirthDateInput" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Alamat Domisili</label>
            <input type="text" name="address" id="internDetailAddressInput" maxlength="255" placeholder="Alamat domisili selama magang..." class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Perbarui Foto Profil (Maks 2MB)</label>
            <input type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;font-size:12px;">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Kontak Darurat (Orang Tua / Wali)</label>
            <input type="text" name="emergency_contact_name" id="internDetailEmgNameInput" maxlength="120" placeholder="Nama & hubungan" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">No. HP Kontak Darurat</label>
            <input type="tel" name="emergency_contact_phone" id="internDetailEmgPhoneInput" maxlength="32" placeholder="0812-xxxx-xxxx" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Dosen / Guru Pembimbing</label>
            <input type="text" name="supervisor_name" id="internDetailSupNameInput" maxlength="120" placeholder="Nama dosen/guru pembimbing" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Kontak Dosen / Guru (WA / Email)</label>
            <input type="text" name="supervisor_contact" id="internDetailSupContactInput" maxlength="120" placeholder="No. WA atau email" class="db-input">
          </div>
        </div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
          <button type="button" class="db-btn" onclick="toggleInternEditForm(false)">Batal</button>
          <button type="submit" class="db-btn db-btn--primary">Simpan Biodata</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- GLOBAL MODAL: PROFIL PEMBIMBING BPS (dilihat oleh peserta & staf) -->
<div id="modalMentorDetail" class="db-modal" onclick="if(event.target===this)closeModal('modalMentorDetail')">
  <div class="db-modal__panel" style="max-width:560px;">
    <div class="db-card__head">
      <div style="display:flex;align-items:center;gap:14px;min-width:0;">
        <img id="mentorDetailPhoto" src="" alt="" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:84px;height:84px;border-radius:14px;object-fit:cover;border:1px solid var(--u-line);display:none;cursor:zoom-in;flex-shrink:0;">
        <span id="mentorDetailInitials" class="ui-avatar" style="width:84px;height:84px;font-size:24px;border-radius:14px;flex-shrink:0;">P</span>
        <div style="min-width:0;">
          <h3 id="mentorDetailName" class="db-card__title" style="font-size:16px;">Profil Pembimbing</h3>
          <div id="mentorDetailSub" class="db-card__sub" style="margin-top:2px;">Fungsi BPS</div>
        </div>
      </div>
      <button type="button" class="db-collapse-btn" onclick="closeModal('modalMentorDetail')" aria-label="Tutup">&times;</button>
    </div>

    <div class="db-card__body" style="display:grid;gap:14px;">
      <div class="db-grid-2" style="padding:14px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;gap:12px 16px;">
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">NIP</div>
          <div style="display:flex;align-items:center;gap:6px;margin-top:2px;">
            <span id="mentorDetailNip" style="font-family:var(--font-mono);font-weight:500;">-</span>
            <button type="button" id="mentorDetailCopyNip" class="db-btn db-btn--sm" style="height:22px;padding:0 7px;font-size:11px;" onclick="copyCredential(this)">Salin</button>
          </div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Fungsi / Tim Kerja</div>
          <div id="mentorDetailDivision" style="font-weight:500;margin-top:2px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Jabatan</div>
          <div id="mentorDetailPosition" style="font-weight:500;margin-top:2px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Pendidikan Terakhir</div>
          <div id="mentorDetailEdu" style="font-weight:500;margin-top:2px;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">Email Dinas</div>
          <div id="mentorDetailEmail" style="font-weight:500;margin-top:2px;word-break:break-word;">-</div>
        </div>
        <div>
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;">No. WhatsApp</div>
          <div id="mentorDetailPhone" style="font-family:var(--font-mono);margin-top:2px;">-</div>
        </div>
        <div id="mentorDetailTagsWrap" style="grid-column:1/-1;display:none;">
          <div style="color:var(--u-muted);font-size:11px;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:5px;">Bidang Keahlian</div>
          <div id="mentorDetailTags" style="display:flex;flex-wrap:wrap;gap:5px;"></div>
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
        <div style="display:flex;flex-wrap:wrap;gap:6px;">
          <a id="mentorDetailWaBtn" href="#" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--primary db-btn--sm" style="display:none;">Chat WhatsApp</a>
          <a id="mentorDetailMailBtn" href="#" class="db-btn db-btn--sm" style="display:none;">Kirim Email</a>
        </div>
        <button type="button" class="db-btn db-btn--sm" onclick="closeModal('modalMentorDetail')">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!-- GLOBAL MODAL: LIGHTBOX FOTO PROFIL -->
<div id="modalPhotoLightbox" class="db-modal" style="z-index:120;" onclick="if(event.target===this)closeModal('modalPhotoLightbox')">
  <div class="db-modal__panel" style="max-width:440px;">
    <div class="db-card__head">
      <h3 id="photoLightboxTitle" class="db-card__title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Foto Profil</h3>
      <button type="button" class="db-collapse-btn" onclick="closeModal('modalPhotoLightbox')" aria-label="Tutup">&times;</button>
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
        <img class="ic ic-20" src="{{ asset('assets/icons/pdf.svg') }}" alt="PDF">
        <div style="min-width:0;">
          <h3 id="pdfPreviewTitle" class="db-card__title" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">Preview Dokumen PDF</h3>
          <div class="db-card__sub">Pratinjau dokumen arsip resmi PRISMA BPS</div>
        </div>
      </div>
      <div style="display:flex;align-items:center;gap:8px;">
        <a id="pdfPreviewDownloadBtn" href="#" class="db-btn db-btn--primary db-btn--sm">
          <span>Unduh PDF</span>
        </a>
        <button type="button" class="db-collapse-btn" onclick="closePdfPreview()" aria-label="Tutup">&times;</button>
      </div>
    </div>
    <iframe id="pdfPreviewFrame" class="db-pdf-frame" title="Pratinjau PDF" src="about:blank"></iframe>
  </div>
</div>

<!-- GLOBAL MODAL: KONFIRMASI TINDAKAN (pengganti browser confirm()) -->
<div id="modalConfirm" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="confirmTitle" onclick="if(event.target===this)closeModal('modalConfirm')">
  <div class="db-modal__panel" style="max-width:420px;">
    <div class="db-card__head">
      <h3 class="db-card__title" id="confirmTitle">Konfirmasi Tindakan</h3>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalConfirm')" aria-label="Tutup">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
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

@unless ($isLockedIntern)
  @include('dashboard.partials.modals')
@endunless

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
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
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
  (function () {
    const savedCollapsed = localStorage.getItem('prisma_sidebar_collapsed') === '1';
    if (savedCollapsed && window.innerWidth > 960) {
      document.body.classList.add('is-collapsed');
    }
  })();

  function handleBrandClick(event) {
    if (document.body.classList.contains('is-collapsed') && window.innerWidth > 960) {
      event.preventDefault();
      toggleSidebar();
      return;
    }
    switchTab('overview');
  }

  function toggleSidebar() {
    if (window.innerWidth <= 960) {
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
    closeNotifMenu();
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

  function toggleNotifMenu(event) {
    event.stopPropagation();
    closeAccountMenu();
    const menu = document.getElementById('notifMenu');
    const btn = document.getElementById('notifMenuBtn');
    if (menu) {
      const open = menu.classList.toggle('is-open');
      if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
  }

  function closeNotifMenu() {
    const menu = document.getElementById('notifMenu');
    const btn = document.getElementById('notifMenuBtn');
    if (menu) menu.classList.remove('is-open');
    if (btn) btn.setAttribute('aria-expanded', 'false');
  }

  function toggleQuickTheme() {
    const root = document.documentElement;
    const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = nextTheme;
    const radio = document.querySelector('input[name="theme"][value="' + nextTheme + '"]');
    if (radio) radio.checked = true;

    const isLocked = @json($isLockedIntern);
    if (!isLocked) {
      const token = @json(csrf_token());
      const fontScale = root.dataset.font || 'normal';
      fetch(@json(route('dashboard.settings.update')), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': token
        },
        body: JSON.stringify({ theme: nextTheme, font_scale: fontScale })
      }).catch(function () {});
    }
  }

  document.addEventListener('click', function (e) {
    const menu = document.getElementById('acctMenu');
    const btn = document.getElementById('acctMenuBtn');
    if (menu && menu.classList.contains('is-open') && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
      closeAccountMenu();
    }
    const notif = document.getElementById('notifMenu');
    const notifBtn = document.getElementById('notifMenuBtn');
    if (notif && notif.classList.contains('is-open') && !notif.contains(e.target) && (!notifBtn || !notifBtn.contains(e.target))) {
      closeNotifMenu();
    }
  });

  const cmdItems = @json($cmdItems);
  const tabMetaMap = @json($tabMeta);
  let currentTab = @json($activeTab);

  // Floating Toast System dengan countdown progress bar & pause-on-hover
  const toastStack = document.getElementById('dbToastStack');
  function showToast(message, type, duration) {
    if (!toastStack || !message) return;
    const tone = ['ok', 'err', 'warn', 'info'].includes(type) ? type : 'ok';
    const ms = Number(duration) || (tone === 'err' ? 7000 : 4800);

    const icons = {
      ok: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
      err: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>',
      warn: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4"/><path d="M12 17h.01"/><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>',
      info: '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
    };

    const el = document.createElement('div');
    el.className = 'db-toast-item db-toast-item--' + tone;
    el.setAttribute('role', tone === 'err' ? 'alert' : 'status');
    el.style.setProperty('--toast-ms', ms + 'ms');

    const iconWrap = document.createElement('span');
    iconWrap.className = 'db-toast-item__icon';
    iconWrap.innerHTML = icons[tone];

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
    closeBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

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

  // Bind semua input pencarian lokal di tiap tab
  document.querySelectorAll('[data-tab-search]').forEach(function (input) {
    input.addEventListener('input', function () {
      const targetTab = input.getAttribute('data-tab-search');
      if (targetTab === 'projects' && typeof applyProjectFilters === 'function') {
        applyProjectFilters();
      } else if (targetTab === 'archives' && typeof applyArchiveFilters === 'function') {
        applyArchiveFilters();
      } else {
        filterTabRows(targetTab, input.value);
      }
    });
  });

  function showTab(tabId) {
    currentTab = tabId;

    document.querySelectorAll('[data-tab-panel]').forEach(panel => {
      const show = panel.getAttribute('data-tab-panel') === tabId;
      panel.style.display = show ? '' : 'none';
      if (show) {
        panel.classList.remove('db-tab-enter');
        void panel.offsetWidth;
        panel.classList.add('db-tab-enter');
      }
    });

    document.querySelectorAll('[data-nav-id]').forEach(btn => {
      const active = btn.getAttribute('data-nav-id') === tabId;
      btn.classList.toggle('is-active', active);
      if (active) btn.setAttribute('aria-current', 'page'); else btn.removeAttribute('aria-current');
    });

    const meta = tabMetaMap[tabId];
    if (meta) {
      const grpEl = document.getElementById('dbTopGroup');
      const titleEl = document.getElementById('dbTopTitle');
      if (grpEl) grpEl.textContent = meta.group;
      if (titleEl) titleEl.textContent = meta.title;
    }

    const scroller = document.getElementById('dbScroll');
    if (scroller) scroller.scrollTop = 0;

    closeMobileSidebar();
  }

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
      cmdResults.innerHTML = '<div class="db-notif-empty">Tidak ada hasil untuk "' + term.replace(/</g, '&lt;') + '".</div>';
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
    switchTab(item.tab);
    if (item.query) {
      const localInput = document.querySelector('[data-tab-search="' + item.tab + '"]');
      if (localInput) {
        localInput.value = item.query;
        localInput.dispatchEvent(new Event('input', { bubbles: true }));
        localInput.focus();
      }
    }
  }

  function openCommandPalette() {
    if (!cmdModal) return;
    closeAccountMenu();
    closeNotifMenu();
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

  // Tombol Back browser kembali ke tab sebelumnya
  function switchTab(tabId) {
    if (tabId !== currentTab) {
      const url = new URL(window.location.href);
      url.searchParams.set('tab', tabId);
      window.history.pushState({}, '', url.toString());
    }
    showTab(tabId);
  }

  window.addEventListener('popstate', function () {
    showTab(new URL(window.location.href).searchParams.get('tab') || 'overview');
  });

  function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('is-open');
  }

  function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('is-open');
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

  function toggleInternEditForm(show) {
    document.getElementById('internDetailForm').style.display = show ? 'grid' : 'none';
    document.getElementById('internDetailReadActions').style.display = show ? 'none' : 'flex';
  }

  function openInternDetailModal(data) {
    if (!data) return;
    const photoEl = document.getElementById('internDetailPhoto');
    const initialsEl = document.getElementById('internDetailInitials');
    if (data.photo_url) {
      photoEl.src = data.photo_url;
      photoEl.alt = data.name || '';
      photoEl.style.display = 'block';
      initialsEl.style.display = 'none';
    } else {
      photoEl.style.display = 'none';
      initialsEl.style.display = 'inline-grid';
      initialsEl.textContent = (data.name || 'M').split(' ').map(w => w[0]).slice(0, 2).join('');
    }

    document.getElementById('internDetailName').textContent = data.name || '-';
    const genderLabel = data.gender === 'L' ? 'Laki-laki' : (data.gender === 'P' ? 'Perempuan' : '');
    document.getElementById('internDetailSub').textContent = 'NIM/NISN ' + (data.nim_nisn || '-') + (genderLabel ? ' · ' + genderLabel : '');

    const stageTone = { running: 'ui-chip--ok', alumni: 'ui-chip--accent', verifying: 'ui-chip--warn', invited: 'ui-chip--warn' }[data.stage] || '';
    const statusEl = document.getElementById('internDetailStatus');
    statusEl.className = 'ui-chip' + (stageTone ? ' ' + stageTone : '');
    statusEl.textContent = data.status || '-';

    document.getElementById('internDetailInst').textContent = data.institution || '-';
    document.getElementById('internDetailMajor').textContent = (data.major || '-') + (data.semester ? ' · Semester ' + data.semester : '');
    document.getElementById('internDetailMentor').textContent = (data.mentor || '-') + ' (Fungsi ' + (data.division || '-') + ')';
    document.getElementById('internDetailPeriod').textContent = (data.period || '-') + (data.duration_days ? ' (' + data.duration_days + ' hari)' : '');
    document.getElementById('internDetailEmail').textContent = data.email || '-';
    document.getElementById('internDetailPhoneView').textContent = data.phone || 'Belum diisi';
    document.getElementById('internDetailTrack').textContent = data.admission_track || '-';

    const birthParts = [data.birth_place, data.birth_date_label].filter(Boolean);
    document.getElementById('internDetailBirthView').textContent = birthParts.length ? birthParts.join(', ') : 'Belum diisi';
    document.getElementById('internDetailAddressView').textContent = data.address || 'Belum diisi';
    document.getElementById('internDetailEmgNameView').textContent = data.emergency_contact_name || 'Belum diisi';
    document.getElementById('internDetailEmgPhoneView').textContent = data.emergency_contact_phone || '-';
    document.getElementById('internDetailSupNameView').textContent = data.supervisor_name || 'Belum diisi';
    document.getElementById('internDetailSupContactView').textContent = data.supervisor_contact || '-';

    const waBtn = document.getElementById('internDetailWaBtn');
    const waHref = waUrl(data.phone);
    waBtn.style.display = waHref ? '' : 'none';
    if (waHref) waBtn.href = waHref;

    const mailBtn = document.getElementById('internDetailMailBtn');
    mailBtn.style.display = data.email ? '' : 'none';
    if (data.email) mailBtn.href = 'mailto:' + data.email;

    const docsWrap = document.getElementById('internDetailDocs');
    docsWrap.innerHTML = '';
    if (data.cv_preview_url) {
      const cvBtn = document.createElement('button');
      cvBtn.type = 'button';
      cvBtn.className = 'db-btn db-btn--sm';
      cvBtn.textContent = 'Preview CV PDF';
      cvBtn.onclick = function () {
        closeModal('modalInternDetail');
        openPdfPreview(data.cv_preview_url, 'CV — ' + (data.name || ''), data.cv_download_url);
      };
      docsWrap.appendChild(cvBtn);
    }
    (data.letters || []).forEach(function (letter) {
      const letBtn = document.createElement('button');
      letBtn.type = 'button';
      letBtn.className = 'db-btn db-btn--sm';
      letBtn.textContent = letter.label;
      letBtn.onclick = function () {
        closeModal('modalInternDetail');
        openPdfPreview(letter.preview_url, letter.label + ' — ' + (data.name || ''), letter.download_url);
      };
      docsWrap.appendChild(letBtn);
    });

    const form = document.getElementById('internDetailForm');
    if (form && data.update_url) {
      form.action = data.update_url;
    }
    document.getElementById('internDetailRedirectTab').value = data.redirect_tab || 'interns';
    document.getElementById('internDetailPhoneInput').value = data.phone || '';
    document.getElementById('internDetailGenderInput').value = data.gender || '';
    document.getElementById('internDetailSemesterInput').value = data.semester || '';
    document.getElementById('internDetailBirthPlaceInput').value = data.birth_place || '';
    document.getElementById('internDetailBirthDateInput').value = data.birth_date || '';
    document.getElementById('internDetailAddressInput').value = data.address || '';
    document.getElementById('internDetailEmgNameInput').value = data.emergency_contact_name || '';
    document.getElementById('internDetailEmgPhoneInput').value = data.emergency_contact_phone || '';
    document.getElementById('internDetailSupNameInput').value = data.supervisor_name || '';
    document.getElementById('internDetailSupContactInput').value = data.supervisor_contact || '';

    document.getElementById('internDetailEditToggle').style.display = data.can_edit ? '' : 'none';
    toggleInternEditForm(false);
    openModal('modalInternDetail');
  }

  function openMentorDetailModal(data) {
    if (!data) return;
    const photoEl = document.getElementById('mentorDetailPhoto');
    const initialsEl = document.getElementById('mentorDetailInitials');
    if (data.photo_url) {
      photoEl.src = data.photo_url;
      photoEl.alt = data.name || '';
      photoEl.style.display = 'block';
      initialsEl.style.display = 'none';
    } else {
      photoEl.style.display = 'none';
      initialsEl.style.display = 'inline-grid';
      initialsEl.textContent = (data.name || 'P').split(' ').map(w => w[0]).slice(0, 2).join('');
    }

    document.getElementById('mentorDetailName').textContent = data.name || '-';
    document.getElementById('mentorDetailSub').textContent = (data.position ? data.position + ' · ' : '') + 'Fungsi ' + (data.division || '-');
    document.getElementById('mentorDetailNip').textContent = data.nip || '-';
    const copyBtn = document.getElementById('mentorDetailCopyNip');
    copyBtn.style.display = data.nip ? '' : 'none';
    copyBtn.setAttribute('data-copy', data.nip || '');
    copyBtn.textContent = 'Salin';
    document.getElementById('mentorDetailDivision').textContent = 'Fungsi ' + (data.division || '-');
    document.getElementById('mentorDetailPosition').textContent = data.position || 'Belum diisi';
    document.getElementById('mentorDetailEdu').textContent = data.last_education || 'Belum diisi';
    document.getElementById('mentorDetailEmail').textContent = data.email || '-';
    document.getElementById('mentorDetailPhone').textContent = data.phone || 'Belum diisi';

    const tagsWrap = document.getElementById('mentorDetailTagsWrap');
    const tagsEl = document.getElementById('mentorDetailTags');
    tagsEl.innerHTML = '';
    const tags = Array.isArray(data.expertise_tags) ? data.expertise_tags.filter(Boolean) : [];
    tagsWrap.style.display = tags.length ? '' : 'none';
    tags.forEach(function (t) {
      const chip = document.createElement('span');
      chip.className = 'ui-chip';
      chip.style.fontSize = '11.5px';
      chip.textContent = t;
      tagsEl.appendChild(chip);
    });

    const waBtn = document.getElementById('mentorDetailWaBtn');
    const waHref = waUrl(data.phone);
    waBtn.style.display = waHref ? '' : 'none';
    if (waHref) waBtn.href = waHref;

    const mailBtn = document.getElementById('mentorDetailMailBtn');
    mailBtn.style.display = data.email ? '' : 'none';
    if (data.email) mailBtn.href = 'mailto:' + data.email;

    openModal('modalMentorDetail');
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
      closeNotifMenu();
      closePdfPreview();
      // modal kata sandi sementara hanya ditutup lewat tombolnya, supaya tidak hilang sebelum dicatat
      document.querySelectorAll('.db-modal.is-open:not(#modalCredential)').forEach(m => m.classList.remove('is-open'));
    }
  });
</script>
</body>
</html>
