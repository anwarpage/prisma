<!doctype html>
<!-- data-type: software (SKILL.md section 1)
     deal: hero centred, nav nav-centre, close close-type, footer footer-statement, rhythm space, buttons tonal, mark ring, ground sage
     effect: silk-folds (hero), card ground gradient-mesh (features)
     moments: word-highlight (#statement) -->
<html lang="id" data-type="software" data-radius="soft" data-ground="sage" data-buttons="tonal" data-motion>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>PRISMA: Sistem manajemen magang internal untuk BPS Kabupaten Banjar</title>
<meta name="description" content="PRISMA mengelola siklus hidup peserta magang Jalur Mandiri Kampus dan Maganghub Kemnaker, arsip PDF surat pengajuan, dan evaluasi dua arah berprivasi di BPS Kabupaten Banjar.">
<meta property="og:type" content="website">
<meta property="og:title" content="PRISMA: Sistem manajemen magang internal untuk BPS Kabupaten Banjar">
<meta property="og:description" content="Kelola riwayat biodata peserta, kuota irisan tanggal, arsip surat PDF, dan evaluasi Blind Review dua arah di BPS Kabupaten Banjar.">
<meta property="og:image" content="share.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<meta name="theme-color" content="#f8fafc">
<!-- <link rel="canonical" href="https://prisma-banjar.bps.go.id/"> -->
<meta name="site-kind" content="software">
<meta name="page-type" content="software">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..700&family=Geist+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/system.css">
<link rel="stylesheet" href="assets/ui/cards.css">
<link rel="stylesheet" href="assets/motion/motion.css">
<link rel="stylesheet" href="assets/backgrounds/backgrounds.css">
<link rel="stylesheet" href="assets/layout/layout.css">
<link rel="stylesheet" href="assets/icons/icon.css">
<style>
:root {
  --p-bg: #f8fafc; --p-surface: #ffffff; --p-ink: #0f172a; --p-muted: #475569;
  --p-accent: #005596; --p-accent-ink: #f8fafc; --p-action: #005596; --p-action-ink: #f8fafc;
  --p-inv-bg: #0f172a; --p-inv-surface: #1c2437; --p-inv-ink: #f8fafc; --p-inv-muted: #969ba6;
  --p-inv-accent: #f8fafc; --p-inv-accent-ink: #0f172a; --p-inv-action: #f8fafc; --p-inv-action-ink: #0f172a;
  --font-display: "Geist", system-ui, sans-serif;
  --font-text: "Geist", system-ui, sans-serif;
  --font-mono: "Geist Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 500;
  --display-tracking: -0.035em;
  --display-tracking-xl: -0.045em;
}
</style>
<link rel="stylesheet" href="assets/ui/base.css">
<link rel="stylesheet" href="assets/ui/window/fragment.css">
<link rel="stylesheet" href="assets/ui/calendar/fragment.css">
<link rel="stylesheet" href="assets/ui/files/fragment.css">
<link rel="stylesheet" href="assets/ui/toggles/fragment.css">
<link rel="stylesheet" href="assets/ui/checklist/fragment.css">
<link rel="stylesheet" href="assets/ui/stat/fragment.css">
<link rel="stylesheet" href="assets/diagrams/diagram.css">
<script>document.documentElement.classList.add('m-enter');setTimeout(()=>document.documentElement.classList.add('m-enter-done'),700)</script>
<script src="assets/backgrounds/backgrounds.js"></script>
<script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
<link rel="modulepreload" href="assets/moments/moments.js">
<link rel="modulepreload" href="assets/moments/lib.js">
<link rel="modulepreload" href="assets/moments/word-highlight/moment.js">
<style>
  /* Secondary button contrast on sage ground & focus visibility on dark mocks */
  .btn--secondary { background: #ffffff !important; color: #0f172a !important; border: 1px solid rgb(15 23 42 / .2) !important; }
  .ui-pause:focus-visible, .loop-pause:focus-visible { opacity: 1 !important; outline: 2px solid #005596 !important; outline-offset: 2px !important; background: #ffffff !important; color: #0f172a !important; }
  .ui-files__status { border-radius: var(--r-sm, 8px) !important; background: #005596 !important; color: #f8fafc !important; border-color: transparent !important; }
  .ui-files__status .ui-dot { background: #6cbe45 !important; }
  .ui-chip { border-radius: var(--r-sm, 8px) !important; }

  /* Hero centred window CSS fallback and layout */
  .hero__window {
    background: linear-gradient(180deg, #c6d3df 0%, #dce3d6 100%);
  }
  .d-win--dark {
    background: #141923;
    color: #e9ecee;
    border-radius: 12px;
    border: 1px solid rgb(255 255 255 / .1);
    overflow: hidden;
  }
  .d-win__bar {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 14px;
    font-size: 13px;
    border-bottom: 1px solid rgb(255 255 255 / .08);
    color: #c2c8d2;
  }
  .d-win__dots { display: inline-flex; gap: 6px; }
  .d-win__dots i { width: 9px; height: 9px; border-radius: 50%; background: rgb(255 255 255 / .24); display: block; }
  .d-win--dark .d-win__bar b { color: #eceef0; font-weight: 500; }
  .d-win--dark .d-win__bar .sp { flex: 1; }
  .d-win--dark .d-win__body { display: grid; grid-template-columns: 220px 1fr; align-items: start; }
  .inbox { border-right: 1px solid rgb(255 255 255 / .08); padding: 8px; display: grid; align-content: start; gap: 2px; }
  .inbox .q { height: 30px; margin-bottom: 4px; border-radius: 8px; background: rgb(255 255 255 / .07); display: flex; align-items: center; padding: 0 10px; color: #b8c0cc; font-size: 13px; }
  .inbox .t { display: grid; grid-template-columns: 28px 1fr auto; gap: 1px 8px; padding: 6px 8px; border-radius: 8px; font-size: 12px; }
  .inbox .t.is-on { background: rgb(255 255 255 / .08); }
  .inbox .t i { grid-row: 1 / span 2; width: 28px; height: 28px; border-radius: 50%; display: grid; place-items: center; font: 600 11px/1 var(--font-text); font-style: normal; color: #0f172a; }
  .inbox .t b { font-weight: 500; color: #f1f5f9; }
  .inbox .t time { color: #b8c0cc; font-size: 11px; }
  .inbox .t span { grid-column: 2 / -1; color: #c2c8d2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .convo { display: grid; min-width: 0; align-content: start; }
  .hero__window .d-chat { padding: 10px 14px; gap: 6px; display: grid; }
  .d-msg { padding: 7px 11px; border-radius: 8px; font-size: 13px; line-height: 1.38; background: rgb(255 255 255 / .08); color: #f1f5f9; }
  .d-msg--me small { display: none; }
  .d-tool { font-size: 12px; color: #a7f3d0; padding: 1px 4px; font-family: var(--font-mono); }
  .d-msg--bot { background: #1e293b; color: #f1f5f9; max-width: 92%; }
  .d-msg--bot small { display: inline; margin: 0 0 0 8px; white-space: nowrap; color: #cbd5e1; font-size: 12px; }
  .acts { display: flex; gap: 8px; }
  .acts span { height: 28px; padding: 0 12px; border-radius: 8px; display: inline-flex; align-items: center; font-size: 12px; font-weight: 500; background: #005596; color: #f8fafc; }
  .acts span + span { background: #ffffff; color: #0f172a; }
  @media (max-width: 1023px) {
    .inbox { display: none; }
    .d-win--dark .d-win__body { grid-template-columns: 1fr; }
  }
  @media (max-width: 639px) {
    .hero__window .d-win__bar .sp ~ span, .hero__window .d-msg--bot small, .hero__window .d-tool { display: none; }
    .hero__window .d-chat { font-size: 13px; padding: 10px 12px; }
  }

  /* App frame recipe (sections-library.md) */
  .app.ui { display: grid; grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); margin-top: var(--s-6); background: var(--u-bg); border: 1px solid var(--u-border); border-radius: var(--u-r); box-shadow: var(--u-shadow); }
  .app > .app__pane { position: relative; min-width: 0; min-height: 0; overflow: hidden; }
  .app > .app__pane + .app__pane { border-left: 1px solid var(--u-line); }
  .app > .app__pane > .ui-panel { width: 100%; border: 0; border-radius: 0; box-shadow: none; }
  .app > .app__pane::after { content: ""; position: absolute; inset: auto 0 0 0; height: 40px; background: linear-gradient(transparent, var(--u-bg)); pointer-events: none; }
  @media (min-width: 1024px) and (max-width: 1279px) { .app.ui { grid-template-columns: minmax(0, 5fr) minmax(0, 7fr); } }
  @media (max-width: 1023px) {
    .app.ui { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto minmax(0, 1fr); }
    .app > .app__pane--list { max-height: 220px; }
    .app > .app__pane--list::after { display: none; }
    .app .ui-win__side { display: none; }
    .app .ui-win__body { grid-template-columns: minmax(0, 1fr); }
    .app > .app__pane + .app__pane { border-left: 0; border-top: 1px solid var(--u-line); }
  }
  @media (max-width: 639px) {
    .app.ui { grid-template-rows: minmax(0, 1fr); }
    .app > .app__pane--list { display: none; }
    .app > .app__pane + .app__pane { border-top: 0; }
  }

  /* Split diagram panel sizing so #alur has full visual presence across all viewports */
  #alur > .wrap > .grid { flex: 1 1 auto; align-items: stretch; }
  #alur .panel--split-dg { display: flex; align-items: stretch; min-height: 440px; padding: 0; overflow: hidden; }
  #alur .panel--split-dg > .dg { flex: 1 1 auto; width: 100%; height: 100%; min-height: 440px; }

  /* Card group panel heights & responsive stretch so every section stays exact screen height */
  #fitur .panel { --p-h: 240px; }
  #peran .panel { --p-h: 210px; }
  @media (min-width: 640px) {
    #fitur > .wrap > .grid,
    #fitur > .wrap > .group > .grid { align-self: stretch; flex: 1 1 auto; min-height: 0; align-items: stretch; }
    #fitur .card, #peran .card { display: flex; flex-direction: column; }
    #fitur .card > .panel, #peran .card > .panel { flex: 1 1 auto; }
  }
  @media (min-width: 1024px) and (max-width: 1279px) {
    #peran > .wrap > .grid > .card.span-4 { grid-column: auto / span 4 !important; }
    #peran .ui-tg__sub { display: none; }
    #peran .at-rise.fit { --ax: 16px !important; }
  }
  @media (min-width: 640px) and (max-width: 1023px) {
    #peran > .wrap > .grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    #peran > .wrap > .grid > .card { grid-column: auto / span 1 !important; }
    #peran .panel { --p-h: 190px; }
    #peran .ui-tg__sub { display: none; }
    #peran .at-rise.fit { --ax: 14px !important; }
    #fitur .panel { --p-h: 220px; }
    #alur .panel--split-dg, #alur .panel--split-dg > .dg { min-height: 360px; }
    #alur > .wrap > .grid { row-gap: 44px; }
  }
  @media (max-width: 639px) {
    #fitur .panel { --p-h: 130px; }
    #peran .panel { --p-h: 72px; }
    #peran > .wrap > .grid { row-gap: 14px; }
    #fitur .stage, #peran .stage { --fade-h: 20px; }
    #fitur .card p, #peran .card p { display: none; }
    #alur .panel--split-dg, #alur .panel--split-dg > .dg { min-height: 280px; }
    #alur > .wrap > .grid { row-gap: 40px; }
    .btn--wide { min-width: 0; width: 100%; }
    .nav__actions .nav__link { display: none; }
  }
  @media (max-width: 389px) {
    .nav__actions .btn { padding-inline: 10px; font-size: 12px; }
  }
</style>
</head>
<body>
<!-- type: software
     deal: hero centred, nav nav-centre, close close-type, footer footer-statement, rhythm space, buttons tonal, mark ring, ground sage
     moments: word-highlight (#statement) -->

<header class="nav nav--centre">
  <div class="wrap nav__bar">
    <a class="skip-link" href="#top">Skip to content</a>
    <a class="nav__logo" href="#top"><span class="mark" data-mark="ring" aria-hidden="true"></span>PRISMA</a>
    <nav class="nav__links" aria-label="Utama">
      <div class="nav__item"><a class="nav__link" href="#panel">Panel</a></div>
      <div class="nav__item"><a class="nav__link" href="#fitur">Modul</a></div>
      <div class="nav__item"><a class="nav__link" href="#statement">Evaluasi</a></div>
      <div class="nav__item"><a class="nav__link" href="#alur">Alur</a></div>
      <div class="nav__item"><a class="nav__link" href="#peran">Peran</a></div>
    </nav>
    <div class="nav__actions">
      <a class="nav__link" href="#peran">Akses Peran</a>
      <a class="btn btn--primary" href="/login">Masuk sistem magang</a>
    </div>
    <button class="nav__toggle" type="button" aria-expanded="false" aria-label="Menu">
      <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true"><path d="M2 5h14M2 13h14" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
    </button>
  </div>
</header>

<main id="top">
  <!-- Section 1: HERO (centred, 1 screen) -->
  <section class="hero hero--centred" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text">
      <div class="hero__c">
        <a class="pill" href="#alur"><span>PRISMA BPS</span><span class="muted">2 jalur</span></a>
        <h1 id="hero-h" aria-label="PRISMA mengelola magang di BPS Banjar"><span class="ly-mark" aria-hidden="true"></span> Sistem magang internal BPS Banjar</h1>
        <p class="hero__lead">Catat biodata mahasiswa Jalur Mandiri Kampus dan Maganghub Kemnaker, arsip surat PDF, kuota ruangan, serta evaluasi dua arah dalam 3 peran terpisah.</p>
        <div class="btn-row">
          <a class="btn btn--primary" href="/login">Masuk sistem magang</a>
          <a class="btn btn--secondary" href="#alur">Lihat alur magang</a>
        </div>
      </div>
      <div class="hero__window" data-fx="silk-folds" data-fx-seed="17" data-fx-palette='{"bg":"#c6d3df","surface":"#d6e0e9","ink":"#25303a","accent":"#7f9fbd"}' role="img" aria-label="Panel PRISMA memverifikasi kuota ruangan IPDS dan surat pengantar mahasiswa">
        <div class="ui ly-piece d-win d-win--dark" data-ui="window" aria-hidden="true">
          <div class="d-win__bar"><span class="d-win__dots"><i></i><i></i><i></i></span><span><b>M. Kaspul Anwar</b> · NIM 230104040212</span><span class="sp"></span><span>Jalur Kampus · Fungsi IPDS</span></div>
          <div class="d-win__body">
            <div class="inbox">
              <div class="q">Cari peserta</div>
              <div class="t is-on"><i style="background:#6cbe45">KA</i><b>Kaspul Anwar</b><time>08:30</time><span>Surat 412/UN8 · IPDS</span></div>
              <div class="t"><i style="background:#f7941e">FA</i><b>Fauzil Adhiem</b><time>08:25</time><span>Surat 412/UN8 · IPDS</span></div>
            </div>
            <div class="convo">
              <div class="d-chat" data-ly-steps="900">
                <div class="d-msg d-msg--me">Pengajuan 2 mahasiswa Teknik Informatika periode 3 Nov s.d. 29 Jan di Fungsi IPDS.<small>08:30</small></div>
                <div class="d-tool" data-step>Memeriksa irisan tanggal aktif dan kuota pembimbing IPDS</div>
                <div class="d-msg d-msg--bot" data-step>Kuota Fungsi IPDS tersedia 2 kursi. Berkas PDF surat disimpan di arsip PRISMA.<small>Kuota 4/6</small></div>
                <div class="acts" data-step><span>Simpan peserta</span><span>Buka PDF</span></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div></div>
  </section>

  <!-- Section 2: APP-FRAME (1 screen) -->
  <section class="section" id="panel" aria-labelledby="panel-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5">
          <h2 id="panel-h">Panel sistem peserta dan jadwal kuota</h2>
        </div>
        <div class="span-6 start-7">
          <p class="muted">Staf pembimbing memantau daftar mahasiswa aktif, asal kampus, berkas surat, dan irisan jadwal penempatan per fungsi BPS.</p>
        </div>
      </div>
      <div class="ui app fill" role="img" aria-label="Jendela aplikasi PRISMA menampilkan daftar mahasiswa magang di sebelah kiri dan kalender irisan kuota di sebelah kanan" data-ui-pause-host>
        <div class="app__pane app__pane--list">
          <div class="ui ui-panel ui-win" data-ui="window" data-open="Aktif" data-work="Proses" data-done="Selesai">
            <div class="ui-win__bar">
              <span class="ui-dots" aria-hidden="true"><i></i><i></i><i></i></span>
              <span class="ui-win__crumb">PRISMA <i>/</i> <b>Peserta</b></span>
              <span class="ui-spacer"></span>
              <span class="ui-win__search" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="7" cy="7" r="4.5"/><path d="m10.5 10.5 3 3"/></svg><span class="ui-win__ph">Cari</span><span class="ui-kbd">/</span></span>
            </div>
            <div class="ui-win__body">
              <nav class="ui-win__side" aria-hidden="true">
                <span class="ui-win__nav is-on"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M2.5 9h3l1 1.5h3l1-1.5h3"/><path d="M2.5 9 4 3.5h8L13.5 9v3.5h-11z"/></svg>Aktif<em>12</em></span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="8" cy="6" r="2.5"/><path d="M3.5 13.5c.6-2.3 2.4-3.5 4.5-3.5s3.9 1.2 4.5 3.5"/></svg>Bimbingan<em>4</em></span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><circle cx="8" cy="8" r="5.5"/><path d="M8 5v3l2 1.5"/></svg>Menunggu<em>2</em></span>
                <span class="ui-win__nav"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m3.5 8.4 2.8 2.8 6.2-6.4"/></svg>Alumni</span>
                <span class="ui-win__label">Fungsi BPS</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>IPDS</span>
                <span class="ui-win__nav"><span class="ui-win__hash">#</span>Sosial</span>
              </nav>
              <div class="ui-win__main">
                <div class="ui-win__cols" aria-hidden="true"><span>Peserta</span><span>Fungsi</span><span>Status</span><span>Sisa</span></div>
                <ul class="ui-win__rows">
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="1">KA</span><span class="ui-win__who">Kaspul Anwar</span><span class="ui-win__sub">IPDS · ULM</span><span class="ui-win__st" data-st>Aktif</span><span class="ui-win__age">78h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">FA</span><span class="ui-win__who">Fauzil Adhiem</span><span class="ui-win__sub">IPDS · ULM</span><span class="ui-win__st" data-st>Aktif</span><span class="ui-win__age">78h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="4">RN</span><span class="ui-win__who">Rina Nurliani</span><span class="ui-win__sub">Sosial · Kemnaker</span><span class="ui-win__st" data-st>Aktif</span><span class="ui-win__age">45h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="2">DP</span><span class="ui-win__who">Dimas Pratama</span><span class="ui-win__sub">Produksi · ULM</span><span class="ui-win__st is-you" data-st>Review</span><span class="ui-win__age">5h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="5">SA</span><span class="ui-win__who">Siti Aminah</span><span class="ui-win__sub">Neraca · Kemnaker</span><span class="ui-win__st" data-st>Aktif</span><span class="ui-win__age">60h</span></li>
                  <li class="ui-win__row" data-row><span class="ui-avatar" data-tone="3">HB</span><span class="ui-win__who">Hendra Bachtiar</span><span class="ui-win__sub">Distribusi · ULM</span><span class="ui-win__st is-done" data-st>Selesai</span><span class="ui-win__age">0h</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
        <div class="app__pane app__pane--open" data-ui-loop>
          <div class="ui ui-panel ui-calendar" data-ui="calendar" data-start="9" data-end="20" data-month="Nov">
            <div class="ui-cal__head">
              <div class="ui-cal__month">November <span>2026</span></div>
              <span class="ui-spacer"></span>
              <span class="ui-chip ui-chip--plain ui-chip--ink" data-cal-range>Nov 9 – 20</span>
              <span class="ui-cal__nav" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M10 4 6 8l4 4"/></svg></span>
              <span class="ui-cal__nav" aria-hidden="true"><svg class="ui-icon" viewBox="0 0 16 16"><path d="m6 4 4 4-4 4"/></svg></span>
            </div>
            <div class="ui-cal__dow" aria-hidden="true"><span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span></div>
            <div class="ui-cal__days">
              <span class="ui-cal__d is-out"><b>26</b></span><span class="ui-cal__d is-out"><b>27</b></span><span class="ui-cal__d is-out"><b>28</b></span><span class="ui-cal__d is-out"><b>29</b></span><span class="ui-cal__d is-out"><b>30</b></span><span class="ui-cal__d is-out"><b>31</b></span><span class="ui-cal__d" data-d="1"><b>1</b></span>
              <span class="ui-cal__d" data-d="2"><b>2</b></span><span class="ui-cal__d" data-d="3"><b>3</b></span><span class="ui-cal__d" data-d="4"><b>4</b></span><span class="ui-cal__d" data-d="5"><b>5</b></span><span class="ui-cal__d" data-d="6"><b>6</b></span><span class="ui-cal__d" data-d="7"><b>7</b></span><span class="ui-cal__d" data-d="8"><b>8</b></span>
              <span class="ui-cal__d is-start" data-d="9"><b>9</b></span><span class="ui-cal__d is-in" data-d="10"><b>10</b></span><span class="ui-cal__d is-in is-today" data-d="11"><b>11</b></span><span class="ui-cal__d is-in" data-d="12"><b>12</b></span><span class="ui-cal__d is-in" data-d="13"><b>13</b></span><span class="ui-cal__d is-in" data-d="14"><b>14</b></span><span class="ui-cal__d is-in" data-d="15"><b>15</b></span>
              <span class="ui-cal__d is-in" data-d="16"><b>16</b></span><span class="ui-cal__d is-in" data-d="17"><b>17</b></span><span class="ui-cal__d is-in" data-d="18"><b>18</b></span><span class="ui-cal__d is-in" data-d="19"><b>19</b></span><span class="ui-cal__d is-end" data-d="20"><b>20</b></span><span class="ui-cal__d" data-d="21"><b>21</b></span><span class="ui-cal__d" data-d="22"><b>22</b></span>
              <span class="ui-cal__d" data-d="23"><b>23</b></span><span class="ui-cal__d" data-d="24"><b>24</b></span><span class="ui-cal__d" data-d="25"><b>25</b></span><span class="ui-cal__d" data-d="26"><b>26</b></span><span class="ui-cal__d is-mark" data-d="27"><b>27</b></span><span class="ui-cal__d" data-d="28"><b>28</b></span><span class="ui-cal__d" data-d="29"><b>29</b></span>
            </div>
            <div class="ui-cal__events">
              <div class="ui-cal__ev" data-ev="9">
                <span class="ui-cal__date"><b>09</b><i>Nov</i></span>
                <span class="ui-cal__evtext"><span class="ui-cal__evtitle">Orientasi Fungsi IPDS</span><span class="ui-cal__evsub">Verifikasi surat kampus</span></span>
              </div>
              <div class="ui-cal__ev" data-ev="20">
                <span class="ui-cal__date"><b>20</b><i>Nov</i></span>
                <span class="ui-cal__evtext"><span class="ui-cal__evtitle">Evaluasi proyek magang</span><span class="ui-cal__evsub">Pemeriksaan draf laporan</span></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Section 3: FEATURES-2X2 (2 screens, .g2: Group 1 = h2 + 2 cards, Group 2 = 2 cards) -->
  <section class="section g2" id="fitur" aria-labelledby="fitur-h">
    <div class="wrap">
      <div class="group">
        <div class="section-head">
          <h2 id="fitur-h">4 modul inti sistem magang PRISMA</h2>
        </div>
        <div class="grid">
          <article class="card card--row card--open span-6">
            <h3>Brankas surat PDF magang</h3>
            <p>Berkas PDF surat pengantar kampus dan laporan proyek tersimpan langsung pada profil mahasiswa.</p>
            <div class="panel" data-fx="gradient-mesh" data-fx-seed="23" data-fx-palette='{"bg":"#c6d3df","surface":"#d6e0e9","ink":"#25303a","accent":"#3f6a92"}' data-fx-params='{"drift":0}'>
              <div class="stage stage--fade-br"><div class="at-corner wide" style="--w:560px;--ax:24px;--ay:28px" data-ui-loop>
                <div class="ui ui-files" data-ui="files" data-reading="Arsip {n}/{total}">
                  <div class="ui-files__status"><span class="ui-dot"></span><span data-files-status>6 berkas PDF</span></div>
                  <ul class="ui-files__grid">
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="pdf" src="assets/icons/pdf.svg" alt=""></span>
                      <span class="ui-file__name">Pengantar.pdf</span>
                      <span class="ui-file__kind">Surat</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="pdf" src="assets/icons/pdf.svg" alt=""></span>
                      <span class="ui-file__name">Balasan.pdf</span>
                      <span class="ui-file__kind">Resmi</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="pdf" src="assets/icons/pdf.svg" alt=""></span>
                      <span class="ui-file__name">Berkas_CV.pdf</span>
                      <span class="ui-file__kind">Seleksi</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="github" src="assets/icons/github.svg" alt=""></span>
                      <span class="ui-file__name">Repo_PRISMA</span>
                      <span class="ui-file__kind">Kode</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="google-sheets" src="assets/icons/google-sheets.svg" alt=""></span>
                      <span class="ui-file__name">Kuota_2026</span>
                      <span class="ui-file__kind">Data</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                    <li class="ui-file is-done">
                      <span class="ui-file__icon"><img data-icon="pdf" src="assets/icons/pdf.svg" alt=""></span>
                      <span class="ui-file__name">Sertifikat.pdf</span>
                      <span class="ui-file__kind">Alumni</span>
                      <span class="ui-file__bar"><i></i></span>
                      <span class="ui-file__check"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="m4.5 8.2 2.3 2.3 4.7-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                    </li>
                  </ul>
                </div>
              </div></div>
            </div>
          </article>

          <article class="card card--row card--open span-6">
            <h3>Privasi evaluasi 2 arah PRISMA</h3>
            <p>Ulasan antara mentor dan peserta tetap terkunci rapat hingga kedua pihak mengirimkan penilaian.</p>
            <div class="panel" data-fx="gradient-mesh" data-fx-seed="31" data-fx-palette='{"bg":"#dce3d6","surface":"#e7ece2","ink":"#232c20","accent":"#5a8f3d"}' data-fx-params='{"drift":0}'>
              <div class="stage stage--fade-b"><div class="at-rise fit" style="--ax:28px;--ay:20px" data-ui-loop>
                <div class="ui ui-panel ui-toggles" data-ui="toggles">
                  <div class="ui-toggles__head">Aturan Privasi Evaluasi</div>
                  <ul class="ui-toggles__list">
                    <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Kunci silang penilaian</span><span class="ui-tg__sub">Mencegah bias ulasan</span></span><button class="ui-switch is-on" type="button" aria-label="Kunci silang penilaian"></button></li>
                    <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Isolasi bimbingan mentor</span><span class="ui-tg__sub">Khusus mahasiswa sendiri</span></span><button class="ui-switch is-on" type="button" aria-label="Isolasi bimbingan mentor"></button></li>
                    <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Buka otomatis akhir periode</span><span class="ui-tg__sub">Saat tanggal surat selesai</span></span><button class="ui-switch is-on" type="button" aria-label="Buka otomatis akhir periode"></button></li>
                  </ul>
                </div>
              </div></div>
            </div>
          </article>
        </div>
      </div>

      <div class="grid">
        <article class="card card--row card--open span-6">
          <h3>Tahapan verifikasi magang BPS</h3>
          <p>Setiap tahapan penerimaan tercatat jelas dari surat masuk hingga penerbitan surat selesai.</p>
          <div class="panel" data-fx="gradient-mesh" data-fx-seed="41" data-fx-palette='{"bg":"#e6dfd5","surface":"#efeae2","ink":"#2e261d","accent":"#b8732a"}' data-fx-params='{"drift":0}'>
            <div class="stage stage--fade-br"><div class="at-corner" style="--w:420px;--ax:24px;--ay:24px" data-ui-loop>
              <div class="ui ui-panel ui-checks" data-ui="checklist">
                <div class="ui-checks__head"><span class="ui-checks__title">Tahapan Penerimaan</span><span class="ui-checks__count" data-checks-count>3 / 4</span></div>
                <div class="ui-checks__bar"><i data-checks-bar style="--k:0.75"></i></div>
                <ul class="ui-checks__list">
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Unggah PDF surat pengajuan</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Cek kuota irisan tanggal</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Tetapkan mentor pembimbing</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Selesaikan evaluasi 2 arah</span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>

        <article class="card card--row card--open span-6">
          <h3>Kapasitas 6 fungsi kerja BPS</h3>
          <p>Hitung sisa kursi bimbingan berdasarkan irisan tanggal mulai dan selesai pada setiap ruangan.</p>
          <div class="panel" data-fx="gradient-mesh" data-fx-seed="53" data-fx-palette='{"bg":"#d2dfe8","surface":"#dde7ee","ink":"#1f2d38","accent":"#2978a8"}' data-fx-params='{"drift":0}'>
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--ax:28px;--ay:24px" data-ui-loop>
              <div class="ui ui-panel ui-stat" data-ui="stat" data-target="96" data-suffix="%">
                <div class="ui-stat__head">
                  <div class="ui-stat__top"><span class="ui-stat__title">Review akhir</span><span class="ui-stat__range">2026</span></div>
                  <div class="ui-stat__row">
                    <span class="ui-stat__num" data-stat-num>96%</span>
                    <span class="ui-chip ui-chip--good"><svg class="ui-icon" viewBox="0 0 16 16"><path d="M4 11 11 4M5.5 4H11v5.5"/></svg>+14%</span>
                  </div>
                </div>
                <svg class="ui-stat__svg" viewBox="0 0 380 120" aria-hidden="true">
                  <defs>
                    <linearGradient id="ui-stat-fill-1" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="0%" stop-color="var(--u-accent)" stop-opacity=".18"/>
                      <stop offset="100%" stop-color="var(--u-accent)" stop-opacity="0"/>
                    </linearGradient>
                  </defs>
                  <line class="ui-stat__grid" x1="0" y1="30" x2="380" y2="30"/>
                  <line class="ui-stat__grid" x1="0" y1="65" x2="380" y2="65"/>
                  <line class="ui-stat__grid" x1="0" y1="100" x2="380" y2="100"/>
                  <path class="ui-stat__area" fill="url(#ui-stat-fill-1)" d="M4 96 C 48 92, 68 72, 110 74 C 152 76, 174 52, 214 54 C 254 56, 276 34, 316 28 C 344 24, 360 18, 376 14 L 376 116 L 4 116 Z"/>
                  <path class="ui-stat__line" d="M4 96 C 48 92, 68 72, 110 74 C 152 76, 174 52, 214 54 C 254 56, 276 34, 316 28 C 344 24, 360 18, 376 14"/>
                  <circle class="ui-stat__dot" cx="376" cy="14" r="4"/>
                </svg>
              </div>
            </div></div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- Section 4: DEALT MOMENT — word-highlight (1 screen) -->
  <section id="statement" class="section mo-wh" data-moment="word-highlight" aria-labelledby="statement-title">
    <div class="wrap">
      <p class="mo-wh__kicker" id="statement-title">Evaluasi dua arah PRISMA</p>
      <p class="mo-wh__text" data-wh-text>Ulasan akhir magang di WhatsApp pribadi sering sungkan dan rawan menyontek. PRISMA mengunci penilaian mentor dan mahasiswa hingga kedua belah pihak selesai mengirim.</p>
      <div class="mo-wh__foot">
        <span>Terbuka otomatis saat kedua pihak selesai menilai</span>
        <span>Diakses sesuai wewenang peran di BPS Kabupaten Banjar</span>
      </div>
    </div>
  </section>
  <script type="module">
    import { mount } from './assets/moments/moments.js';
    import * as wordHighlight from './assets/moments/word-highlight/moment.js';
    mount(document.querySelector('#statement'), wordHighlight);
  </script>

  <!-- Section 5: SPLIT-TEXT-LEFT — Dual-Track Architecture Diagram (1 screen) -->
  <section class="section" id="alur" aria-labelledby="alur-h">
    <div class="wrap">
      <div class="grid">
        <div class="span-5 stack-5">
          <h2 id="alur-h">Alur 2 jalur magang PRISMA</h2>
          <p class="muted">Baik pengajuan kolektif kampus maupun peserta mandiri Maganghub Kemnaker diproses dalam satu alur penempatan yang seragam.</p>
          <p><a class="link" href="#peran">Lihat 3 peran akses</a></p>
        </div>
        <div class="panel panel--split-dg span-6 start-7">
          <div class="dg" data-diagram data-dg-still><script type="application/json">{
            "layout": "bowtie",
            "motion": { "pulse": "none" },
            "alt": "Berkas Jalur Kampus dan Maganghub Kemnaker diproses di PRISMA lalu ditempatkan ke Fungsi IPDS, Sosial, dan Produksi.",
            "sources": [
              { "label": "Kampus", "icon": "pdf", "sub": "Surat" },
              { "label": "Kemnaker", "icon": "ui:file-text", "sub": "CV" }
            ],
            "core": { "label": "PRISMA", "icon": "postgres" },
            "targets": [
              { "label": "IPDS", "icon": "ui:cpu", "sub": "Data" },
              { "label": "Sosial", "icon": "ui:users", "sub": "Survei" },
              { "label": "Produksi", "icon": "ui:layers", "sub": "Sensus" }
            ]
          }</script></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Section 6: STEPS — 3 Role Access Levels (1 screen) -->
  <section class="section" id="peran" aria-labelledby="peran-h">
    <div class="wrap">
      <div class="section-head">
        <h2 id="peran-h">3 peran akses di sistem PRISMA</h2>
      </div>
      <div class="grid fill">
        <article class="card card--row card--open span-4">
          <h3>01 · Kepala BPS Banjar</h3>
          <p>Memantau statistik penempatan, asal kampus, dan hasil evaluasi.</p>
          <div class="panel panel--tinted">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--ax:28px;--ay:20px" data-ui-loop>
              <div class="ui ui-panel ui-stat" data-ui="stat" data-target="24" data-suffix=" mhs">
                <div class="ui-stat__head">
                  <div class="ui-stat__top"><span class="ui-stat__title">Peserta aktif</span><span class="ui-stat__range">2026</span></div>
                  <div class="ui-stat__row">
                    <span class="ui-stat__num" data-stat-num>24 mhs</span>
                    <span class="ui-chip ui-chip--good">6 fungsi</span>
                  </div>
                </div>
                <svg class="ui-stat__svg" viewBox="0 0 380 120" aria-hidden="true">
                  <line class="ui-stat__grid" x1="0" y1="40" x2="380" y2="40"/>
                  <line class="ui-stat__grid" x1="0" y1="85" x2="380" y2="85"/>
                  <path class="ui-stat__line" d="M4 95 C 70 88, 120 68, 190 60 C 260 52, 310 30, 376 18"/>
                  <circle class="ui-stat__dot" cx="376" cy="18" r="4"/>
                </svg>
              </div>
            </div></div>
          </div>
        </article>

        <article class="card card--row card--open span-4">
          <h3>02 · Mentor Fungsi BPS</h3>
          <p>Mengelola berkas pengajuan, kuota ruangan, dan nilai bimbingan.</p>
          <div class="panel panel--pattern-grid">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--ax:28px;--ay:20px" data-ui-loop>
              <div class="ui ui-panel ui-toggles" data-ui="toggles">
                <div class="ui-toggles__head">Wewenang Mentor</div>
                <ul class="ui-toggles__list">
                  <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Input surat</span><span class="ui-tg__sub">Jalur kampus</span></span><button class="ui-switch is-on" type="button" aria-label="Input surat"></button></li>
                  <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Atur kuota</span><span class="ui-tg__sub">Kursi aktif</span></span><button class="ui-switch is-on" type="button" aria-label="Atur kuota"></button></li>
                  <li class="ui-tg" data-row><span class="ui-tg__text"><span class="ui-tg__name">Nilai peserta</span><span class="ui-tg__sub">Bimbingan sendiri</span></span><button class="ui-switch is-on" type="button" aria-label="Nilai peserta"></button></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>

        <article class="card card--row card--open span-4">
          <h3>03 · Peserta Magang BPS</h3>
          <p>Melengkapi biodata profil, laporan proyek, dan ulasan mentor.</p>
          <div class="panel panel--warm">
            <div class="stage stage--fade-b"><div class="at-rise fit" style="--ax:28px;--ay:20px" data-ui-loop>
              <div class="ui ui-panel ui-checks" data-ui="checklist">
                <div class="ui-checks__head"><span class="ui-checks__title">Agenda Peserta</span><span class="ui-checks__count" data-checks-count>2 / 3</span></div>
                <div class="ui-checks__bar"><i data-checks-bar style="--k:0.66"></i></div>
                <ul class="ui-checks__list">
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Lengkapi NIM</span></li>
                  <li class="ui-check is-done"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Unggah proyek</span></li>
                  <li class="ui-check"><span class="ui-check__box"><svg viewBox="0 0 16 16"><path d="m4.5 8.2 2.3 2.3 4.7-5"/></svg></span><span class="ui-check__label">Ulasan mentor</span></li>
                </ul>
              </div>
            </div></div>
          </div>
        </article>
      </div>
    </div>
  </section>
</main>

<!-- Section 7: FOOTER.CLOSING (footer-statement + close-type, 1 screen) -->
<footer class="footer closing footer--statement" id="contact" aria-labelledby="close-h">
  <div class="wrap">
    <div class="closing__cta close--type">
      <div class="section-head">
        <h2 id="close-h">Kelola magang BPS di PRISMA sekarang</h2>
        <p>Gunakan akun email resmi BPS atau akun mahasiswa yang telah diaktifkan oleh pembimbing lapangan.</p>
      </div>
      <a class="btn btn--primary btn--xl btn--wide" href="/login">Masuk sistem magang<svg class="m-arrow" viewBox="0 0 12 12" aria-hidden="true"><path class="m-arrow__stem" d="M1 6h8"/><path class="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5"/></svg></a>
    </div>
    <div class="closing__links">
      <div class="grid">
        <div class="span-6 stack-4">
          <a class="nav__logo" href="#top"><span class="mark" data-mark="ring" aria-hidden="true"></span>PRISMA</a>
          <p class="footer__lede">Sistem manajemen riwayat dan evaluasi magang BPS Kabupaten Banjar.</p>
        </div>
        <div class="span-3 footer__col"><h3>Navigasi</h3><ul><li><a href="#panel">Panel kuota</a></li><li><a href="#fitur">4 modul inti</a></li><li><a href="#alur">Alur 2 jalur</a></li></ul></div>
        <div class="span-3 footer__col"><h3>Akses</h3><ul><li><a href="#peran">3 peran akses</a></li><li><a href="/login">Portal PRISMA</a></li><li><a href="/admin/login">Panel Filament</a></li></ul></div>
      </div>
      <div class="footer__legal">
        <span>&copy; 2026 Badan Pusat Statistik Kabupaten Banjar &middot; Nama dan logo produk adalah merek dagang pemiliknya</span>
      </div>
    </div>
  </div>
</footer>

<script type="module" src="assets/system.js"></script>
<script type="module" src="assets/motion/motion.js"></script>
<script type="module" src="assets/layout/layout.js"></script>
<script type="module" src="assets/diagrams/mount.js"></script>
</body>
</html>
