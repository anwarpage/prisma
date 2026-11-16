<!doctype html>
{{-- Brand: docs/brand_guidelines.md. Dua kolom tanpa kartu pembungkus: satu panel ilustrasi di kiri, formulir langsung di atas latar halaman di kanan. --}}
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Masuk — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Masuk ke sistem manajemen magang internal PRISMA BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" content="#f8fafc">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400..700&family=JetBrains+Mono:wght@400..600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/motion/motion.css') }}">
<link rel="stylesheet" href="{{ asset('css/marketing.css') }}">
<style>
/* Muat satu layar di desktop, tetapi tidak dikunci: bila isi lebih tinggi dari layar (pesan galat, zoom, ponsel), halaman boleh bergulir. */
.login { min-height: 100vh; min-height: 100dvh; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: var(--s-4); padding: var(--s-4); background: var(--p-surface); }

/* panel kiri: satu-satunya kartu, penuh ilustrasi (views/marketing/il/office.blade.php, mode $tall) */
.login-art { position: relative; overflow: hidden; border-radius: 24px; padding: var(--s-4);
  background: linear-gradient(180deg, color-mix(in srgb, var(--bps-sky) 10%, #fff) 0%, color-mix(in srgb, var(--bps-sky) 30%, #fff) 100%); }
.login-art .foot-scene { position: absolute; inset: 0; margin: 0; }
.login-art .foot-scene svg { height: 100%; }
.login-art .fs-flag { animation: fs-wave 1.6s ease-in-out .4s 4 alternate; }
.login-art .fs-car { animation: fs-drive 4.5s cubic-bezier(.2, .7, .2, 1) .3s backwards; }
.login-note { position: relative; z-index: 1; width: fit-content; padding: var(--s-3) var(--s-4); background: rgb(255 255 255 / .82); border-radius: var(--r-md);
  font-size: 13px; line-height: 1.7; color: var(--muted); }
.login-note strong { color: var(--ink); }
.login-note code { font-family: var(--font-mono); font-size: 12px; color: var(--ink); }

.login-col { display: grid; grid-template-columns: minmax(0, 1fr); grid-template-rows: 1fr auto; gap: var(--s-4); padding: var(--s-5) var(--s-5) var(--s-3); }
.login-box { align-self: center; justify-self: center; width: 100%; max-width: 360px; }
.login-box .nav__logo { margin-bottom: var(--s-5); }
.login-box h1 { font-size: 32px; line-height: 1.1; margin: 0 0 var(--s-2); color: var(--bps-navy); }
.login-box > p { margin: 0 0 var(--s-4); color: var(--muted); }
.login-box .btn { width: 100%; height: 44px; padding-inline: var(--s-3); }
.login-box .btn small { font-size: 12px; }
.login-box .btn img { width: 20px; height: 20px; object-fit: contain; }
.login-box .btn--secondary { background: var(--p-surface); color: var(--ink); border: 1px solid var(--il-line); }
.login-box .btn[disabled] { opacity: .6; cursor: not-allowed; }
.login-sep { display: flex; align-items: center; gap: var(--s-3); margin: var(--s-3) 0; font-size: var(--t-small); color: var(--muted); }
.login-sep::before, .login-sep::after { content: ""; flex: 1; height: 1px; background: var(--il-line); }
.login-form { grid-template-columns: minmax(0, 1fr); gap: var(--s-3); }
.login-form input:is([type="email"], [type="password"], [type="text"]) { height: 44px; background: var(--p-surface); }
.login-form input:focus-visible { outline-offset: 0; border-color: var(--action); }
.login-pass { position: relative; }
.login-pass input { padding-right: 112px; }
.login-pass button { position: absolute; inset: 2px 2px 2px auto; padding: 0 var(--s-3); border: 0; background: none; color: var(--action); font: 500 var(--t-small)/1 var(--font-text); cursor: pointer; }
.login-remember { display: inline-flex; align-items: center; gap: var(--s-2); min-height: 44px; font-size: var(--t-small); cursor: pointer; }
.login-remember input { width: 18px; height: 18px; margin: 0; accent-color: var(--action); }
.login-alert { padding: var(--s-3) var(--s-4); border-radius: var(--r-sm); font-size: var(--t-small); line-height: 1.45; margin-bottom: var(--s-4); }
.login-alert--err { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
.login-alert--ok { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }
.login-foot { font-size: 13px; color: var(--muted); text-align: center; }

@media (max-width: 899px) {
  .login { grid-template-columns: minmax(0, 1fr); align-content: center; }
  .login-col { padding: var(--s-5) var(--s-2); }
  .login-box .btn small { display: none; }
  /* ponsel: ilustrasi disembunyikan; panel hanya tampil bila memuat catatan akun uji coba */
  .login-art { order: 1; padding: 0; background: none; border-radius: 0; }
  .login-art .foot-scene { display: none; }
  .login-art:not(:has(.login-note)) { display: none; }
  .login-note { width: auto; background: var(--p-bg); }
}
@media (prefers-reduced-motion: reduce) { .login-art .fs-flag, .login-art .fs-car { animation: none; } }
</style>
</head>
<body>
<main class="login">
    <aside class="login-art">
      {{-- shortcut: akun seeder ditulis tangan dan hanya tampil di APP_ENV=local, hapus blok ini sebelum deploy. --}}
      @env('local')
        <div class="login-note" role="note">
          <strong>Akun uji coba</strong> — kata sandi semua akun: <code>password</code>
          <div>Kepala BPS: <code>kepala.banjar@bps.go.id</code></div>
          <div>Pembimbing IPDS: <code>andi.ipds@bps.go.id</code></div>
          <div>Pembimbing Sosial: <code>rina.sosial@bps.go.id</code></div>
          <div>Peserta magang: <code>kaspul.anwar@mhs.ulm.ac.id</code></div>
          <div>Peserta magang: <code>fauzil.adhiem@mhs.ulm.ac.id</code></div>
        </div>
      @endenv
      @include('marketing.il.office', ['tall' => true])
    </aside>

    <div class="login-col">
      <div class="login-box">
        <a class="nav__logo" href="{{ route('landing') }}" aria-label="PRISMA BPS Kabupaten Banjar, kembali ke beranda">
          <img src="{{ asset('bps.avif') }}" alt="" width="36" height="36">
          <span class="nav__brand"><b>PRISMA</b><small>BPS Kabupaten Banjar</small></span>
        </a>
        <h1>Masuk ke PRISMA</h1>
        <p>Gunakan akun dari pengelola magang.</p>

        @if (session('status'))
          <div class="login-alert login-alert--ok" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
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
              @error('email') aria-invalid="true" @enderror
            >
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
              >
              <button type="button" aria-pressed="false" onclick="const i = this.previousElementSibling, show = i.type === 'password'; i.type = show ? 'text' : 'password'; this.textContent = show ? 'Sembunyikan' : 'Tampilkan'; this.setAttribute('aria-pressed', show)">Tampilkan</button>
            </div>
          </div>

          <label class="login-remember">
            <input type="checkbox" name="remember" value="1">
            Ingat saya di perangkat ini
          </label>

          <button type="submit" class="btn btn--primary">Masuk</button>
        </form>

        <div class="login-sep">atau</div>

        {{-- Tombol saja: SSO BPS belum tersambung, jadi tidak boleh meloginkan siapa pun. --}}
        <button type="button" class="btn btn--secondary" disabled title="SSO BPS belum tersedia">
          <img src="{{ asset('bps.avif') }}" alt="">
          <span>Masuk dengan SSO BPS</span>
          <small>(segera hadir)</small>
        </button>
      </div>

      <div class="login-foot">&copy; {{ date('Y') }} Badan Pusat Statistik Kabupaten Banjar</div>
    </div>
</main>

<script type="module" src="{{ asset('assets/system.js') }}"></script>
</body>
</html>
