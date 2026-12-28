<!doctype html>
{{-- Brand: docs/brand_guidelines.md (biru #005596, navy #003366, hijau #6CBE45, oranye #F7941E, Public Sans + JetBrains Mono).
     Kit: nav-centre, close-type, footer terang (kartu putih + ilustrasi kantor BPS), buttons tonal. Halaman: beranda, tentang, fitur, panduan. --}}
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<meta property="og:type" content="website">
<meta property="og:title" content="@yield('title')">
<meta property="og:description" content="@yield('description')">
<meta property="og:image" content="{{ asset('share.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" content="#f8fafc">
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Public+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/cards.css') }}">
<link rel="stylesheet" href="{{ asset('assets/motion/motion.css') }}">
<link rel="stylesheet" href="{{ asset('assets/layout/layout.css') }}">
<link rel="stylesheet" href="{{ asset('css/marketing.css') }}?v={{ filemtime(public_path('css/marketing.css')) }}">
<script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
@stack('head')
</head>
<body>
@php
  $menu = ['tentang' => 'Tentang', 'fitur' => 'Fitur', 'panduan' => 'Panduan'];
  $authUser = auth()->user();
  $isActiveAuth = $authUser && (bool) $authUser->is_active;
  $authRoleLabels = \App\Models\User::ROLE_LABELS;
  $authRoleLabel = $isActiveAuth ? ($authRoleLabels[$authUser->role] ?? $authUser->role) : null;
  $authInitials = $isActiveAuth
      ? collect(explode(' ', trim($authUser->name)))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('')
      : '';
  $authPhoto = null;
  if ($isActiveAuth) {
      $authPhoto = ($authUser->isIntern() && $authUser->internProfile)
          ? $authUser->internProfile->photo_url
          : $authUser->photo_url;
  }
@endphp

<header class="nav nav--centre">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Lewati ke konten</a>
    <a class="nav__logo" href="{{ route('landing') }}" aria-label="PRISMA BPS Kabupaten Banjar, beranda">
      <img src="{{ asset('bps.avif') }}" alt="" width="36" height="36">
      <span class="nav__brand"><b>PRISMA</b><small>BPS Kabupaten Banjar</small></span>
    </a>
    <nav class="nav__links" aria-label="Utama">
      @foreach ($menu as $name => $label)
        <div class="nav__item"><a class="nav__link" href="{{ route($name) }}" @if (request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a></div>
      @endforeach
    </nav>
    <div class="nav__actions">
      @if ($isActiveAuth)
        <a class="btn btn--primary nav-dash-btn" href="{{ route('dashboard') }}">
          <span>Dashboard</span>
          <x-ui.icon name="arrow-right" size="15" />
        </a>
        <div class="nav-acct" id="navAcctWrap">
          <button
            type="button"
            class="nav-acct__btn"
            id="navAcctBtn"
            aria-expanded="false"
            aria-haspopup="menu"
            aria-controls="navAcctMenu"
            title="{{ $authUser->name }} · {{ $authRoleLabel }}"
          >
            @if ($authPhoto)
              <img class="nav-acct__photo" src="{{ $authPhoto }}" alt="{{ $authUser->name }}" width="34" height="34">
            @else
              <span class="nav-acct__avatar" aria-hidden="true">{{ $authInitials }}</span>
            @endif
          </button>
          <div class="nav-acct__menu" id="navAcctMenu" role="menu" hidden>
            <div class="nav-acct__head">
              <strong class="nav-acct__name">{{ $authUser->name }}</strong>
              <span class="nav-acct__role">{{ $authRoleLabel }}</span>
              <span class="nav-acct__email">{{ $authUser->email }}</span>
            </div>
            <div class="nav-acct__sep" role="separator"></div>
            <a class="nav-acct__item" role="menuitem" href="{{ route('dashboard') }}">
              <x-ui.icon name="layout-grid" size="15" />
              <span>Buka Dashboard</span>
            </a>
            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <button type="submit" class="nav-acct__item nav-acct__item--danger" role="menuitem">
                <x-ui.icon name="log-out" size="15" />
                <span>Keluar</span>
              </button>
            </form>
          </div>
        </div>
      @else
        <a class="btn btn--primary" href="{{ route('login') }}">Masuk</a>
      @endif
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
      <x-ui.icon name="menu" size="18" />
    </button>
  </div>
</header>

<main id="top">
@yield('content')
</main>

<footer class="footer closing site-footer" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="foot-top">
      <h2 id="close-h">@yield('close', 'Kelola magang BPS Banjar di PRISMA')</h2>
      <div class="foot-top__side">
        @if ($isActiveAuth)
          <p>Anda masuk sebagai <b>{{ $authUser->name }}</b> ({{ $authRoleLabel }}). Lanjutkan pekerjaan Anda di panel PRISMA.</p>
          <a class="btn btn--primary" href="{{ route('dashboard') }}">Buka Dashboard</a>
        @else
          <p>Masuk dengan akun yang dibuatkan mentor atau pengelola magang BPS Kabupaten Banjar.</p>
          <a class="btn btn--primary" href="{{ route('login') }}">Masuk</a>
        @endif
      </div>
    </div>

    <div class="foot-card">
    <nav class="foot-cols" aria-label="Footer">
      <div class="foot-col foot-col--brand">
        <a class="nav__logo" href="{{ route('landing') }}" aria-label="PRISMA BPS Kabupaten Banjar, beranda">
          <img src="{{ asset('bps.avif') }}" alt="" width="36" height="36">
          <span class="nav__brand"><b>PRISMA</b><small>BPS Kabupaten Banjar</small></span>
        </a>
        <p>Sistem manajemen magang internal Badan Pusat Statistik Kabupaten Banjar.</p>
        <img class="foot-values" src="{{ asset('assets/logos/bps-nilai.webp') }}" alt="BerAKHLAK, #BanggaMelayaniBangsa, Bangga Buatan Indonesia" width="640" height="152" loading="lazy">
      </div>
      <div class="foot-col"><h3>Produk</h3><ul>
        <li><a href="{{ route('tentang') }}">Tentang PRISMA</a></li>
        <li><a href="{{ route('fitur') }}">Semua fitur</a></li>
        <li><a href="{{ route('fitur') }}#kuota">Kuota per fungsi</a></li>
        <li><a href="{{ route('fitur') }}#evaluasi">Evaluasi dua arah</a></li>
      </ul></div>
      <div class="foot-col"><h3>Panduan</h3><ul>
        <li><a href="{{ route('panduan') }}#alur">Alur magang</a></li>
        <li><a href="{{ route('panduan') }}#peserta">Untuk peserta</a></li>
        <li><a href="{{ route('panduan') }}#mentor">Untuk mentor</a></li>
        <li><a href="{{ route('panduan') }}#kepala">Untuk Kepala BPS</a></li>
      </ul></div>
      <div class="foot-col"><h3>Aturan</h3><ul>
        <li><a href="{{ route('panduan') }}#peran">Hak akses peran</a></li>
        <li><a href="{{ route('panduan') }}#kuota">Aturan kuota</a></li>
        <li><a href="{{ route('panduan') }}#evaluasi">Aturan evaluasi</a></li>
        <li><a href="{{ route('panduan') }}#faq">Pertanyaan umum</a></li>
      </ul></div>
    </nav>

    <p class="foot-legal">&copy; {{ date('Y') }} Badan Pusat Statistik Kabupaten Banjar</p>
    </div>
  </div>
  @include('marketing.il.office')
  <script>
    (() => { const f = document.currentScript.closest('footer'); f.classList.add('fs-anim');   // tanpa JS, ilustrasi tetap tampil
      new IntersectionObserver((e, io) => { if (e.some(x => x.isIntersecting)) { f.classList.add('is-in'); io.disconnect(); } }, { threshold: .15 }).observe(f); })();
  </script>
</footer>

<script type="module" src="{{ asset('assets/system.js') }}"></script>
<script type="module" src="{{ asset('assets/motion/motion.js') }}"></script>
<script type="module" src="{{ asset('assets/layout/layout.js') }}"></script>
@if ($isActiveAuth)
<script>
(() => {
  const wrap = document.getElementById('navAcctWrap');
  const btn = document.getElementById('navAcctBtn');
  const menu = document.getElementById('navAcctMenu');
  if (!wrap || !btn || !menu) return;
  const setOpen = (open) => {
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    menu.hidden = !open;
  };
  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    setOpen(menu.hidden);
  });
  document.addEventListener('click', (e) => {
    if (!menu.hidden && !wrap.contains(e.target)) setOpen(false);
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && !menu.hidden) {
      setOpen(false);
      btn.focus();
    }
  });
})();
</script>
@endif
@stack('scripts')
</body>
</html>
