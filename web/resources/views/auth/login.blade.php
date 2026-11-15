<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-ground="sage" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Masuk — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Masuk ke sistem manajemen magang internal PRISMA BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" content="#f8fafc">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..700&family=Geist+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/motion/motion.css') }}">
<link rel="stylesheet" href="{{ asset('assets/backgrounds/backgrounds.css') }}">
<style>
/* the landing page's palette and type, unchanged (marketing/welcome.blade.php) */
:root {
  --p-bg: #f8fafc; --p-surface: #ffffff; --p-ink: #0f172a; --p-muted: #475569;
  --p-accent: #005596; --p-accent-ink: #f8fafc; --p-action: #005596; --p-action-ink: #f8fafc;
  --font-display: "Geist", system-ui, sans-serif;
  --font-text: "Geist", system-ui, sans-serif;
  --font-mono: "Geist Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 500;
  --display-tracking: -0.035em;
}
</style>
<script src="{{ asset('assets/backgrounds/backgrounds.js') }}"></script>
<style>
/* same secondary button as the landing page */
.btn--secondary { background: #ffffff !important; color: #0f172a !important; border: 1px solid rgb(15 23 42 / .2) !important; }

.login {
  min-height: 100vh;
  min-height: 100dvh;
  display: grid;
  padding: calc(var(--nav) + var(--s-6)) 0 var(--s-6);
}

.login > .wrap {
  display: grid;
  grid-template-columns: minmax(0, 5fr) minmax(0, 7fr);
  gap: var(--s-8);
}

.nav__actions { margin-left: auto; }

.login-col {
  display: grid;
  grid-template-rows: 1fr auto;
  gap: var(--s-6);
}

.login-box {
  align-self: center;
  width: 100%;
  max-width: 400px;
}

.login-box h1 {
  font-size: 36px;
  line-height: 1.1;
  margin: 0 0 var(--s-3);
}

.login-box > p {
  margin: 0 0 var(--s-6);
  color: var(--muted);
}

.login-box .btn {
  width: 100%;
  height: 48px;
}

.login-box .btn img {
  width: 20px;
  height: 20px;
  object-fit: contain;
}

.login-sep {
  display: flex;
  align-items: center;
  gap: var(--s-3);
  margin: var(--s-5) 0;
  font-size: var(--t-small);
  color: var(--muted);
}

.login-sep::before,
.login-sep::after {
  content: "";
  flex: 1;
  height: 1px;
  background: var(--line);
}

.login-form {
  grid-template-columns: minmax(0, 1fr);
}

.login-form input:is([type="email"], [type="password"], [type="text"]) {
  height: 48px;
  background: #ffffff;
}

.login-form input:focus-visible {
  outline-offset: 0;
  border-color: var(--action);
}

.login-pass {
  position: relative;
}

.login-pass input {
  padding-right: 112px;
}

.login-pass button {
  position: absolute;
  inset: 2px 2px 2px auto;
  padding: 0 var(--s-3);
  border: 0;
  background: none;
  color: var(--action);
  font: 500 var(--t-small)/1 var(--font-text);
  cursor: pointer;
}

.login-remember {
  display: inline-flex;
  align-items: center;
  gap: var(--s-2);
  min-height: 44px;
  font-size: var(--t-small);
  cursor: pointer;
}

.login-remember input {
  width: 18px;
  height: 18px;
  margin: 0;
  accent-color: var(--action);
}

.login-alert {
  padding: var(--s-3) var(--s-4);
  border-radius: var(--r-sm);
  font-size: var(--t-small);
  line-height: 1.45;
  margin-bottom: var(--s-5);
}

.login-alert--err {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
}

.login-alert--ok {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #15803d;
}

.login-foot {
  font-size: var(--t-label);
  color: var(--muted);
}

/* the landing hero's silk mat and dark product window, set beside the form */
.login-mat {
  position: relative;
  overflow: hidden;
  border-radius: var(--r-lg);
  background: linear-gradient(180deg, #c6d3df 0%, #dce3d6 100%);
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: var(--s-7);
  padding: var(--s-7);
}

.login-mat > * {
  position: relative;
  z-index: 1;
}

.login-say {
  display: grid;
  justify-items: start;
  gap: var(--s-4);
}

.login-say .pill {
  background: #ffffff;
}

.login-say p {
  margin: 0;
  max-width: 20ch;
  font: var(--display-weight) 36px/1.1 var(--font-display);
  letter-spacing: var(--display-tracking);
  color: var(--ink);
}

/* shortcut: copied from the landing hero's page CSS, move both to one shared file if a third page needs the window */
.d-win--dark { background: #141923; color: #e9ecee; border-radius: 12px; border: 1px solid rgb(255 255 255 / .1); overflow: hidden; box-shadow: 0 24px 60px -20px rgb(15 23 42 / .45); }
.d-win__bar { display: flex; align-items: center; gap: 10px; padding: 8px 14px; font-size: 13px; border-bottom: 1px solid rgb(255 255 255 / .08); color: #c2c8d2; }
.d-win__dots { display: inline-flex; gap: 6px; }
.d-win__dots i { width: 9px; height: 9px; border-radius: 50%; background: rgb(255 255 255 / .24); display: block; }
.d-win--dark .d-win__bar b { color: #eceef0; font-weight: 500; }
.d-win--dark .d-win__body { display: grid; grid-template-columns: 200px 1fr; align-items: start; }
.inbox { border-right: 1px solid rgb(255 255 255 / .08); padding: 8px; display: grid; align-content: start; gap: 2px; }
.inbox .q { height: 30px; margin-bottom: 4px; border-radius: 8px; background: rgb(255 255 255 / .07); display: flex; align-items: center; padding: 0 10px; color: #b8c0cc; font-size: 13px; }
.inbox .t { display: grid; grid-template-columns: 28px 1fr auto; gap: 1px 8px; padding: 6px 8px; border-radius: 8px; font-size: 12px; }
.inbox .t.is-on { background: rgb(255 255 255 / .08); }
.inbox .t i { grid-row: 1 / span 2; width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font: 600 11px/1 var(--font-text); font-style: normal; color: #0f172a; }
.inbox .t b { font-weight: 500; color: #f1f5f9; }
.inbox .t time { color: #b8c0cc; font-size: 11px; }
.inbox .t span { grid-column: 2 / -1; color: #c2c8d2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.convo { display: grid; min-width: 0; align-content: start; }
.d-chat { padding: 10px 14px; gap: 6px; display: grid; }
.d-msg { padding: 7px 11px; border-radius: 8px; font-size: 13px; line-height: 1.38; background: rgb(255 255 255 / .08); color: #f1f5f9; }
.d-tool { font-size: 12px; color: #a7f3d0; padding: 1px 4px; font-family: var(--font-mono); }
.d-msg--bot { background: #1e293b; max-width: 92%; }
.d-msg--bot small { margin-left: 8px; white-space: nowrap; color: #cbd5e1; font-size: 12px; }
.acts { display: flex; gap: 8px; }
.acts span { height: 28px; padding: 0 12px; border-radius: 8px; display: inline-flex; align-items: center; font-size: 12px; font-weight: 500; background: #005596; color: #f8fafc; }
.acts span + span { background: #ffffff; color: #0f172a; }

@media (max-width: 1279px) {
  .inbox { display: none; }
  .d-win--dark .d-win__body { grid-template-columns: 1fr; }
}

@media (max-width: 1023px) {
  .login > .wrap { grid-template-columns: minmax(0, 1fr); }
  .login-mat { display: none; }
  .login-box { margin-inline: auto; }
  .login-foot { text-align: center; }
}
</style>
</head>
<body>
<header class="nav">
  <div class="wrap nav__bar">
    <a class="nav__logo" href="{{ route('landing') }}"><span class="mark" data-mark="ring" aria-hidden="true"></span>PRISMA</a>
    <div class="nav__actions">
      <a class="nav__link" href="{{ route('landing') }}">Kembali ke beranda</a>
    </div>
  </div>
</header>

<main class="login">
  <div class="wrap">
    <div class="login-col">
      <div class="login-box">
        <h1>Masuk ke PRISMA</h1>
        <p>Sistem manajemen magang internal BPS Kabupaten Banjar.</p>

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

        {{-- Tombol saja: SSO BPS belum tersambung, jadi tidak boleh meloginkan siapa pun. --}}
        <button type="button" class="btn btn--secondary" disabled title="SSO BPS belum tersedia" style="opacity:.6;cursor:not-allowed;">
          <img src="{{ asset('bps.avif') }}" alt="">
          <span>Masuk dengan SSO BPS</span>
          <small>(segera hadir)</small>
        </button>

        <div class="login-sep">atau dengan email</div>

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

        {{-- shortcut: akun seeder ditulis tangan dan hanya tampil di APP_ENV=local, hapus blok ini sebelum deploy. --}}
        @env('local')
          <div class="login-alert" role="note" style="margin-top:16px;font-size:13px;line-height:1.6;">
            <strong>Akun uji coba</strong> — kata sandi semua akun: <code>password</code>
            <div>Kepala BPS: <code>kepala.banjar@bps.go.id</code></div>
            <div>Pembimbing IPDS: <code>andi.ipds@bps.go.id</code></div>
            <div>Pembimbing Sosial: <code>rina.sosial@bps.go.id</code></div>
            <div>Peserta magang: <code>kaspul.anwar@mhs.ulm.ac.id</code></div>
            <div>Peserta magang: <code>fauzil.adhiem@mhs.ulm.ac.id</code></div>
          </div>
        @endenv
      </div>

      <div class="login-foot">
        &copy; 2026 Badan Pusat Statistik Kabupaten Banjar
      </div>
    </div>

    <aside class="login-mat" data-fx="silk-folds" data-fx-seed="17" data-fx-palette='{"bg":"#c6d3df","surface":"#d6e0e9","ink":"#25303a","accent":"#7f9fbd"}'>
      <div class="login-say">
        <span class="pill"><span>PRISMA BPS</span><span class="muted">2 jalur</span></span>
        <p>Biodata, arsip surat, kuota ruangan, dan evaluasi dalam satu panel.</p>
      </div>

      <div class="ui d-win d-win--dark" data-ui="window" role="img" aria-label="Panel PRISMA memverifikasi kuota ruangan IPDS dan surat pengantar mahasiswa">
        <div class="d-win__bar"><span class="d-win__dots"><i></i><i></i><i></i></span><span><b>M. Kaspul Anwar</b> · NIM 230104040212</span></div>
        <div class="d-win__body">
          <div class="inbox">
            <div class="q">Cari peserta</div>
            <div class="t is-on"><i style="background:#6cbe45">KA</i><b>Kaspul Anwar</b><time>08:30</time><span>Surat 412/UN8 · IPDS</span></div>
            <div class="t"><i style="background:#f7941e">FA</i><b>Fauzil Adhiem</b><time>08:25</time><span>Surat 412/UN8 · IPDS</span></div>
          </div>
          <div class="convo">
            <div class="d-chat">
              <div class="d-msg">Pengajuan 2 mahasiswa Teknik Informatika periode 3 Nov s.d. 29 Jan di Fungsi IPDS.</div>
              <div class="d-tool">Memeriksa irisan tanggal aktif dan kuota pembimbing IPDS</div>
              <div class="d-msg d-msg--bot">Kuota Fungsi IPDS tersedia 2 kursi. Berkas PDF surat disimpan di arsip PRISMA.<small>Kuota 4/6</small></div>
              <div class="acts"><span>Simpan peserta</span><span>Buka PDF</span></div>
            </div>
          </div>
        </div>
      </div>
    </aside>
  </div>
</main>

<script type="module" src="{{ asset('assets/system.js') }}"></script>
</body>
</html>
