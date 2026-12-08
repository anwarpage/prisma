<!doctype html>
{{-- Brand: docs/brand_guidelines.md. Tata letak split-screen terinspirasi dash.s.id/auth/login:
     bingkai foto Gedung BPS Pusat (AVIF) tetap diam di kiri dengan brand BPS di kiri bawah,
     kolom autentikasi di kanan dengan sumbu rata kiri dan scroll independen. --}}
<html lang="id" data-type="software" data-radius="soft" data-buttons="solid" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Masuk ke PRISMA: Sistem Manajemen Magang BPS Kabupaten Banjar</title>
<meta name="description" content="Halaman autentikasi peserta magang, pembimbing, dan pengelola pada sistem PRISMA Badan Pusat Statistik Kabupaten Banjar.">
<meta property="og:type" content="website">
<meta property="og:title" content="Masuk ke PRISMA: Sistem Manajemen Magang BPS Kabupaten Banjar">
<meta property="og:description" content="Halaman autentikasi peserta magang, pembimbing, dan pengelola pada sistem PRISMA Badan Pusat Statistik Kabupaten Banjar.">
<link rel="icon" href="{{ asset('assets/logos/bps-icon.avif') }}" type="image/avif">
<meta name="theme-color" content="#ffffff">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&family=IBM+Plex+Serif:wght@500;600&display=swap" rel="stylesheet">
@env('local')
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&display=swap" rel="stylesheet">
@endenv
<style>
:root {
  --bps-blue: #005596; --bps-navy: #003366; --bps-sky: #0093dd; --bps-green: #6cbe45; --bps-orange: #f7941e;
  --p-bg: #f8fafc; --p-surface: #ffffff; --p-ink: #0f172a; --p-muted: #475569;
  --il-line: #e2e8f0; --error: #b91c1c;
  --s-2: 8px; --s-3: 12px; --s-4: 16px; --s-5: 24px; --s-6: 32px;
  --r-sm: 8px; --t-small: 14px;
  --ease: cubic-bezier(.2, .8, .2, 1); --m-in: 150ms;
  --font-display: "IBM Plex Serif", Georgia, "Times New Roman", serif;
  --font-text: "IBM Plex Sans", system-ui, -apple-system, sans-serif;
  --font-mono: "IBM Plex Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
}
*, *::before, *::after { box-sizing: border-box; }
html, body { margin: 0; font: 400 16px/1.5 var(--font-text); background: #ffffff; color: var(--p-ink); -webkit-font-smoothing: antialiased; }
a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid var(--bps-blue); outline-offset: 2px; }
.skip-link { position: absolute; left: -9999px; top: 8px; z-index: 50; padding: 10px 14px; border-radius: 8px; background: var(--bps-navy); color: #ffffff; font: 600 14px/1 var(--font-text); text-decoration: none; }
.skip-link:focus { left: 12px; }
.form { display: grid; }
.field { display: grid; }
.field :is(input)[aria-invalid="true"] { border-color: var(--error) !important; box-shadow: 0 0 0 3px rgb(185 28 28 / .12); }
.field__error { margin: 2px 0 0; font: 500 13.5px/1.4 var(--font-text); color: var(--error); }
.btn { display: inline-flex; align-items: center; justify-content: center; border: 1px solid transparent; font: 600 15.5px/1 var(--font-text); cursor: pointer; transition: background-color 140ms var(--ease), border-color 140ms var(--ease), transform 90ms var(--ease); }
.btn:active:not([disabled]) { transform: scale(.985); }
.btn--primary { background: var(--bps-blue); color: #ffffff; }
.btn--primary:hover { background: var(--bps-navy); }
.btn--secondary { background: #ffffff; color: var(--p-ink); border-color: var(--il-line); }

/* Desktop (>= 1024px): bingkai foto kiri dikunci setinggi viewport, hanya kolom form kanan yang scroll */
@media (min-width: 1024px) {
  html,
  body {
    height: 100%;
    overflow: hidden;
  }
}

main > section.login-shell,
.login-shell {
  padding: 0;
  height: 100vh;
  height: 100dvh;
  display: grid;
  grid-template-columns: minmax(0, 1.03fr) minmax(0, 0.97fr);
  overflow: hidden;
  background: #ffffff;
}

/* Panel visual kiri: foto Gedung BPS Pusat + identitas BPS di pojok kiri bawah */
.login-stage {
  padding: var(--s-3);
  height: 100%;
  min-height: 0;
  overflow: hidden;
}
.login-frame {
  position: relative;
  width: 100%;
  height: 100%;
  border-radius: 16px;
  overflow: hidden;
  background: #dbe6f0;
}
.login-frame::after {
  content: "";
  position: absolute;
  inset: auto 0 0 0;
  height: 176px;
  background: linear-gradient(180deg, rgb(0 28 56 / 0) 0%, rgb(0 28 56 / .46) 52%, rgb(0 28 56 / .82) 100%);
  pointer-events: none;
  z-index: 1;
}
.login-frame__img {
  width: 100%;
  height: 100%;
  display: block;
  object-fit: cover;
  object-position: center 28%;
}
.login-frame__brand {
  position: absolute;
  left: 24px;
  bottom: 24px;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
  color: #ffffff;
  transition: transform var(--m-in) var(--ease), opacity var(--m-in) var(--ease);
}
.login-frame__brand:hover {
  transform: translateY(-1px);
  opacity: .94;
}
.login-frame__brand:focus-visible {
  outline: 2px solid #ffffff;
  outline-offset: 4px;
  border-radius: 8px;
}
.login-frame__brand img {
  width: 44px;
  height: 34px;
  object-fit: contain;
  display: block;
  filter: drop-shadow(0 1px 3px rgb(0 0 0 / .32));
}
.login-frame__brand-text {
  display: grid;
  gap: 2px;
  line-height: 1.1;
  text-shadow: 0 1px 3px rgb(0 0 0 / .32);
}
.login-frame__brand-text b {
  font: 700 20px/1.05 var(--font-text);
  letter-spacing: -0.02em;
  color: #ffffff;
}
.login-frame__brand-text small {
  font: 500 12.5px/1.2 var(--font-text);
  color: rgb(255 255 255 / .88);
}

/* Panel kanan: satu-satunya kolom yang dapat di-scroll di desktop */
.login-panel {
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  height: 100%;
  min-height: 0;
  overflow-y: auto;
  overscroll-behavior: contain;
  padding: var(--s-6) var(--s-6) var(--s-4);
  background: #ffffff;
}
.login-card {
  width: 100%;
  max-width: 400px;
  margin: auto;
}

/* Top utility bar: di desktop menampilkan tautan balik "< Beranda" di kanan atas;
   di mobile/tablet (< 1024px) menjadi bar 56px penuh dengan logo PRISMA di kiri + "< Beranda" di kanan. */
.login-topbar {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: var(--s-3);
  padding: 0;
  flex: none;
}
.login-topbar__brand {
  display: none;
  align-items: center;
  gap: 9px;
  color: var(--bps-navy);
}
.login-topbar__brand img {
  width: 28px;
  height: 22px;
  object-fit: contain;
  display: block;
}
.login-topbar__brand b {
  font: 700 16px/1 var(--font-text);
  letter-spacing: -0.02em;
}
.login-topbar__back {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  min-height: 40px;
  padding: 0 2px;
  font-size: 14px;
  font-weight: 500;
  color: var(--p-muted);
  text-decoration: none;
  transition: color var(--m-in) var(--ease);
}
.login-topbar__back:hover {
  color: var(--bps-navy);
}
.login-panel__body {
  flex: 1 1 auto;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  min-height: 0;
}

/* Header rata kiri sejajar sumbu input: satu garis vertikal kokoh */
.login-head {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  text-align: left;
  margin-bottom: 28px;
}
.login-head h1 {
  font-family: var(--font-display);
  font-size: clamp(28px, 1.2vw + 22px, 32px);
  line-height: 1.15;
  font-weight: 600;
  letter-spacing: -0.02em;
  color: var(--bps-navy);
  margin: 0 0 8px;
}
.login-head p {
  font-size: 15px;
  line-height: 1.5;
  color: var(--p-muted);
  margin: 0;
}

/* Notifikasi sesi / galat */
.login-alert {
  padding: var(--s-3) var(--s-4);
  border-radius: var(--r-sm);
  font-size: var(--t-small);
  line-height: 1.45;
  margin-bottom: 20px;
}
.login-alert--err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.login-alert--ok { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }

/* Formulir: permukaan taktil (#f8fafc saat diam -> #ffffff saat fokus) */
.login-form {
  grid-template-columns: minmax(0, 1fr);
  gap: 18px;
}
.login-form .field {
  gap: 6px;
}
.login-form .field > label {
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
}
.login-form input:is([type="email"], [type="password"], [type="text"]) {
  width: 100%;
  height: 46px;
  padding-inline: 14px;
  background: #f8fafc;
  border: 1px solid #dbe2ea;
  border-radius: 10px;
  font: 400 16px/1.4 var(--font-text);
  color: var(--p-ink);
  transition: background-color 140ms var(--ease), border-color 140ms var(--ease), box-shadow 140ms var(--ease);
}
.login-form input:is([type="email"], [type="password"], [type="text"])::placeholder {
  color: #94a3b8;
}
.login-form input:is([type="email"], [type="password"], [type="text"]):hover:not(:focus) {
  background: #ffffff;
  border-color: #b6c3d1;
}
.login-form input:is([type="email"], [type="password"], [type="text"]):focus {
  outline: none;
  background: #ffffff;
  border-color: var(--bps-blue);
  box-shadow: 0 0 0 3px rgb(0 85 150 / .12);
}

/* Input kata sandi dengan tombol ikon mata */
.login-pass {
  position: relative;
}
.login-pass input {
  padding-right: 48px !important;
}
.login-pass__toggle {
  position: absolute;
  top: 0;
  right: 0;
  width: 46px;
  height: 46px;
  display: grid;
  place-items: center;
  border: 0;
  border-radius: 0 10px 10px 0;
  background: transparent;
  color: #64748b;
  cursor: pointer;
  transition: color 140ms var(--ease);
}
.login-pass__toggle:hover {
  color: var(--p-ink);
}
.login-pass__toggle:focus-visible {
  outline: 2px solid var(--bps-blue);
  outline-offset: -2px;
}
.login-pass__toggle[aria-pressed="true"] .ic-eye-open { display: none; }
.login-pass__toggle[aria-pressed="false"] .ic-eye-shut { display: none; }

/* Baris opsi: rapat ke input kata sandi, memberi jarak lega sebelum CTA */
.login-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--s-3);
  margin: -6px 0 4px;
}
.login-remember {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 44px;
  font-size: 14px;
  color: #334155;
  cursor: pointer;
  user-select: none;
}
.login-remember input {
  width: 17px;
  height: 17px;
  margin: 0;
  border-radius: 4px;
  accent-color: var(--bps-blue);
  cursor: pointer;
}
.login-link {
  color: var(--bps-blue);
  text-decoration: underline;
  text-decoration-color: transparent;
  text-underline-offset: 4px;
  transition: color var(--m-in) var(--ease), text-decoration-color var(--m-in) var(--ease);
}
.login-link:hover {
  color: var(--bps-navy);
  text-decoration-color: currentColor;
}
.login-forgot {
  display: inline-flex;
  align-items: center;
  min-height: 44px;
  font-size: 14px;
  font-weight: 500;
}

/* Tombol CTA utama & opsi SSO BPS */
.login-card .btn {
  width: 100%;
  height: 46px;
  border-radius: 10px;
  padding-inline: var(--s-4);
  font-weight: 600;
}
.login-submit {
  box-shadow: inset 0 1px 0 rgb(255 255 255 / .18), 0 1px 2px rgb(0 51 102 / .14);
  border-color: color-mix(in srgb, var(--bps-navy) 32%, var(--bps-blue));
}
.login-sep {
  display: flex;
  align-items: center;
  gap: var(--s-3);
  margin: 18px 0;
  font-size: 13px;
  color: #94a3b8;
}
.login-sep::before,
.login-sep::after {
  content: "";
  flex: 1;
  height: 1px;
  background: var(--il-line);
}
.login-sso {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  color: #475569;
  font-weight: 500;
  gap: 10px;
}
.login-sso img {
  width: 20px;
  height: 16px;
  object-fit: contain;
}
.login-sso__tag {
  font-size: 11.5px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 999px;
  background: #e2e8f0;
  color: #475569;
}
.login-sso[disabled] {
  cursor: not-allowed;
}
.login-sso[disabled]:hover {
  background: #f8fafc;
  border-color: #e2e8f0;
}

/* Baris bantuan di bawah tombol */
.login-help {
  margin: 20px 0 0;
  text-align: center;
  font-size: 14px;
  color: var(--p-muted);
}
.login-help .login-link {
  font-weight: 600;
}

/* Zona bawah: laci akun lokal dipisah dari form utama + footer 1 baris */
.login-bottom {
  width: 100%;
  max-width: 400px;
  margin: 24px auto 0;
  display: grid;
  gap: 14px;
}

/* Laci akun uji coba khusus APP_ENV=local: ringkas di zona bawah, 1-klik isi otomatis */
.login-demo {
  border: 1px dashed #cbd5e1;
  border-radius: 10px;
  background: #f8fafc;
  font-size: 13px;
}
.login-demo summary {
  display: flex;
  align-items: center;
  justify-content: space-between;
  min-height: 40px;
  padding: 0 12px;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  list-style: none;
}
.login-demo summary::-webkit-details-marker { display: none; }
.login-demo summary::after {
  content: "+";
  font-family: var(--font-mono);
  font-size: 15px;
  color: #64748b;
}
.login-demo[open] summary {
  border-bottom: 1px dashed #cbd5e1;
}
.login-demo[open] summary::after { content: "−"; }
.login-demo__list {
  display: grid;
  padding: var(--s-2);
  gap: 4px;
}
.login-demo__item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--s-2);
  width: 100%;
  min-height: 36px;
  padding: 6px 10px;
  border: 1px solid transparent;
  border-radius: 6px;
  background: #ffffff;
  color: var(--p-ink);
  font: 500 13px/1.3 var(--font-text);
  text-align: left;
  cursor: pointer;
  transition: border-color 120ms var(--ease), background-color 120ms var(--ease);
}
.login-demo__item:hover {
  border-color: color-mix(in srgb, var(--bps-blue) 35%, var(--il-line));
  background: #f0f7ff;
}
.login-demo__item code {
  font-family: var(--font-mono);
  font-size: 12px;
  color: var(--bps-blue);
}
.login-demo__hint {
  margin: 0;
  padding: 4px 10px 6px;
  font-size: 12px;
  color: var(--p-muted);
}

/* Footer 1 baris tenang: identitas legal instansi saja */
.login-foot {
  padding-bottom: 4px;
  font-size: 13px;
  color: var(--p-muted);
  text-align: center;
}

/* Tablet & ponsel (< 1024px): identitas 3 warna BPS + top utility bar + kartu terpusat */
@media (max-width: 1023px) {
  body::before {
    content: "";
    position: fixed;
    inset: 0 0 auto 0;
    height: 3px;
    background: linear-gradient(90deg, var(--bps-sky) 0 33.33%, var(--bps-green) 33.33% 66.66%, var(--bps-orange) 66.66%);
    z-index: 20;
  }
  .login-topbar {
    justify-content: space-between;
    height: 56px;
    padding: 0 20px;
    margin-top: 3px;
    background: #ffffff;
    border-bottom: 1px solid #eef2f6;
  }
  .login-topbar__brand {
    display: inline-flex;
  }
  .login-topbar__back {
    min-height: 44px;
  }
  main > section.login-shell,
  .login-shell {
    height: auto;
    min-height: 100vh;
    min-height: 100dvh;
    overflow: visible;
    grid-template-columns: minmax(0, 1fr);
    background: #f8fafc;
  }
  .login-stage {
    display: none;
  }
  .login-panel {
    height: auto;
    min-height: 100vh;
    min-height: 100dvh;
    overflow-y: visible;
    background: transparent;
    padding: 0;
  }
  .login-panel__body {
    padding: 36px var(--s-4) var(--s-5);
  }
  .login-card {
    max-width: 440px;
    padding: 36px;
    background: #ffffff;
    border: 1px solid var(--il-line);
    border-radius: 16px;
    box-shadow: 0 1px 3px rgb(15 23 42 / .04);
  }
  .login-bottom {
    max-width: 440px;
  }
}

@media (max-width: 639px) {
  main > section.login-shell,
  .login-shell {
    background: #ffffff;
  }
  .login-panel__body {
    padding: 28px 20px var(--s-5);
  }
  .login-card {
    padding: 0;
    border: 0;
    border-radius: 0;
    box-shadow: none;
  }
}
</style>
</head>
<body>
<a class="skip-link" href="#login-main">Lewati ke formulir masuk</a>

<main id="login-main">
  <section class="login-shell" data-enter aria-labelledby="login-h">
    <aside class="login-stage" aria-label="Gedung Badan Pusat Statistik Pusat">
      <div class="login-frame">
        <img
          class="login-frame__img"
          src="{{ asset('assets/images/bps-pusat.avif') }}"
          alt="Gedung Badan Pusat Statistik Pusat"
          width="896"
          height="1200"
          fetchpriority="high"
          decoding="async"
          data-enter-media
          data-source="client"
          data-subject="place"
        >
        <a class="login-frame__brand" href="{{ route('landing') }}" aria-label="PRISMA Badan Pusat Statistik Kabupaten Banjar, kembali ke beranda">
          <img src="{{ asset('assets/logos/bps-icon.avif') }}" alt="" width="44" height="34">
          <span class="login-frame__brand-text">
            <b>PRISMA</b>
            <small>BPS Kabupaten Banjar</small>
          </span>
        </a>
      </div>
    </aside>

    <div class="login-panel">
      <header class="login-topbar">
        <div class="login-topbar__brand">
          <img src="{{ asset('assets/logos/bps-icon.avif') }}" alt="" width="28" height="22">
          <b>PRISMA</b>
        </div>
        <a class="login-topbar__back" href="{{ route('landing') }}">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m15 18-6-6 6-6"/>
          </svg>
          <span>Beranda</span>
        </a>
      </header>

      <div class="login-panel__body">
      <div class="login-card">
        <div class="login-head">
          <h1 id="login-h">Masuk</h1>
          <p>Masukkan email dan kata sandi yang terdaftar.</p>
        </div>

        @if (session('status'))
          <div class="login-alert login-alert--ok" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any() && !$errors->has('email') && !$errors->has('password'))
          <div class="login-alert login-alert--err" role="alert">
            @foreach ($errors->all() as $error)
              <div>{{ $error }}</div>
            @endforeach
          </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="form login-form">
          @csrf
          <div class="field">
            <label for="email">Email</label>
            <input
              id="email"
              name="email"
              type="email"
              value="{{ old('email') }}"
              required
              autofocus
              autocomplete="email"
              placeholder="nama@bps.go.id"
              @error('email') aria-invalid="true" aria-describedby="email-err" @enderror
            >
            @error('email')
              <p class="field__error" id="email-err">{{ $message }}</p>
            @enderror
          </div>

          <div class="field">
            <label for="password">Kata sandi</label>
            <div class="login-pass">
              <input
                id="password"
                name="password"
                type="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan kata sandi"
                @error('password') aria-invalid="true" aria-describedby="password-err" @enderror
              >
              <button
                type="button"
                class="login-pass__toggle"
                aria-label="Tampilkan kata sandi"
                aria-pressed="false"
                onclick="const i = document.getElementById('password'), show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.setAttribute('aria-pressed', String(show)); this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');"
              >
                <svg class="ic-eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M2.06 12.35a1 1 0 0 1 0-.7C3.42 7.51 7.36 4.5 12 4.5s8.58 3.01 9.94 7.15a1 1 0 0 1 0 .7C20.58 16.49 16.64 19.5 12 19.5s-8.58-3.01-9.94-7.15Z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
                <svg class="ic-eye-shut" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M10.73 5.08A10.43 10.43 0 0 1 12 4.5c4.64 0 8.58 3.01 9.94 7.15a1 1 0 0 1 0 .7 10.6 10.6 0 0 1-4.29 5.58"/>
                  <path d="M6.61 6.61A10.62 10.62 0 0 0 2.06 11.65a1 1 0 0 0 0 .7C3.42 16.49 7.36 19.5 12 19.5a10.4 10.4 0 0 0 5.39-1.48"/>
                  <path d="M14.12 14.12a3 3 0 0 1-4.24-4.24"/>
                  <line x1="3" y1="3" x2="21" y2="21"/>
                </svg>
              </button>
            </div>
            @error('password')
              <p class="field__error" id="password-err">{{ $message }}</p>
            @enderror
          </div>

          <div class="login-meta">
            <label class="login-remember">
              <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
              <span>Ingat saya</span>
            </label>
            <a class="login-link login-forgot" href="{{ route('panduan') }}#faq">Lupa kata sandi?</a>
          </div>

          <button type="submit" class="btn btn--primary login-submit">Masuk</button>
        </form>

        <div class="login-sep" role="separator"><span>atau</span></div>

        {{-- Tombol saja: SSO BPS belum tersambung, jadi tidak boleh meloginkan siapa pun. --}}
        <button type="button" class="btn btn--secondary login-sso" disabled title="SSO BPS belum tersedia">
          <img src="{{ asset('assets/logos/bps-icon.avif') }}" alt="" width="20" height="16">
          <span>Masuk dengan SSO BPS</span>
          <span class="login-sso__tag">Segera hadir</span>
        </button>

        <p class="login-help">Belum punya akun? <a class="login-link" href="{{ route('panduan') }}">Lihat panduan alur akun</a></p>
      </div>

      <div class="login-bottom">
        {{-- shortcut: akun seeder ditulis tangan dan hanya tampil di APP_ENV=local, hapus blok ini sebelum deploy. --}}
        @env('local')
          <details class="login-demo">
            <summary>Akun uji coba lokal</summary>
            <div class="login-demo__list">
              <p class="login-demo__hint">Klik akun untuk mengisi email dan kata sandi (<code>password</code>) secara otomatis.</p>
              <button type="button" class="login-demo__item" data-demo-email="kepala.banjar@bps.go.id">
                <span>Kepala BPS</span><code>kepala.banjar@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="andi.ipds@bps.go.id">
                <span>Pembimbing IPDS</span><code>andi.ipds@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="rina.sosial@bps.go.id">
                <span>Pembimbing Sosial</span><code>rina.sosial@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="kaspul.anwar@mhs.ulm.ac.id">
                <span>Peserta Magang</span><code>kaspul.anwar@mhs.ulm.ac.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="fauzil.adhiem@mhs.ulm.ac.id">
                <span>Peserta Magang</span><code>fauzil.adhiem@mhs.ulm.ac.id</code>
              </button>
            </div>
          </details>
          <script>
            document.querySelectorAll('[data-demo-email]').forEach((btn) => {
              btn.addEventListener('click', () => {
                const email = document.getElementById('email');
                const pass = document.getElementById('password');
                email.value = btn.dataset.demoEmail;
                pass.value = 'password';
                email.dispatchEvent(new Event('input', { bubbles: true }));
                pass.dispatchEvent(new Event('input', { bubbles: true }));
                document.querySelector('.login-submit')?.focus();
              });
            });
          </script>
        @endenv

        <footer class="login-foot">&copy; {{ date('Y') }} BPS Kabupaten Banjar</footer>
      </div>
      </div>
    </div>
  </section>
</main>

<script>
  document.querySelector('.login-stage')?.addEventListener('wheel', (e) => {
    const panel = document.querySelector('.login-panel');
    if (panel && panel.scrollHeight > panel.clientHeight) {
      panel.scrollBy({ top: e.deltaY, behavior: 'auto' });
    }
  }, { passive: true });
</script>
</body>
</html>
