{{-- Kalender jadwal magang: palet resmi 3 warna BPS, label di dalam bar (split-contrast), kolom kiri murni Kategori, modal terstruktur --}}
<style>
  .cal-card, #modalCalCohort {
    --cal-today: #c93b2b;
    --bar-solid: #005596;
    --bar-pastel: #e6f0f8;
    --bar-border: #b6d2e8;
    --bar-solid-ink: #ffffff;
    --bar-pastel-ink: #003366;
  }
  .cal-card { display: grid; overflow: hidden; }

  /* Palet resmi 3 warna inti BPS (brand_guidelines.md) — kontras AAA di kedua zona */
  [data-cal-slot="0"] {
    --bar-solid: #005596;
    --bar-pastel: #e6f0f8;
    --bar-border: #b6d2e8;
    --bar-solid-ink: #ffffff;
    --bar-pastel-ink: #003366;
  }
  [data-cal-slot="1"] {
    --bar-solid: #6cbe45;
    --bar-pastel: #e9f6e2;
    --bar-border: #bfe0ae;
    --bar-solid-ink: #0f2a07;
    --bar-pastel-ink: #214c12;
  }
  [data-cal-slot="2"] {
    --bar-solid: #f7941e;
    --bar-pastel: #fef1e0;
    --bar-border: #f8d1a0;
    --bar-solid-ink: #361900;
    --bar-pastel-ink: #7c3f00;
  }

  :root[data-theme="dark"] .cal-card,
  :root[data-theme="dark"] #modalCalCohort {
    --cal-today: #e05a47;
  }
  :root[data-theme="dark"] [data-cal-slot="0"] {
    --bar-solid: #1e76bc;
    --bar-pastel: rgb(0 147 221 / 0.17);
    --bar-border: rgb(56 152 224 / 0.40);
    --bar-solid-ink: #ffffff;
    --bar-pastel-ink: #cfe7fb;
  }
  :root[data-theme="dark"] [data-cal-slot="1"] {
    --bar-solid: #63b43e;
    --bar-pastel: rgb(108 190 69 / 0.16);
    --bar-border: rgb(108 190 69 / 0.38);
    --bar-solid-ink: #0b1f05;
    --bar-pastel-ink: #d6f2c7;
  }
  :root[data-theme="dark"] [data-cal-slot="2"] {
    --bar-solid: #eb8c1c;
    --bar-pastel: rgb(247 148 30 / 0.16);
    --bar-border: rgb(247 148 30 / 0.38);
    --bar-solid-ink: #2b1300;
    --bar-pastel-ink: #fde2bf;
  }

  /* Header minimalis satu baris */
  .cal-top { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px 16px; padding:16px 20px 14px; border-bottom:1px solid var(--u-line-soft); }
  .cal-top__left { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 12px; min-width:0; }
  .cal-top__left h2 { margin:0; font-size:15px; font-weight:600; color:var(--p-heading); letter-spacing:-0.01em; }
  .cal-range { font-size:12px; color:var(--u-muted); font-variant-numeric:tabular-nums; }

  .cal-controls { display:flex; align-items:center; gap:8px; }
  .cal-step, .cal-scale { display:inline-flex; align-items:center; border:1px solid var(--u-line); border-radius:7px; overflow:hidden; background:var(--p-surface); }
  .cal-step button, .cal-scale button { height:28px; border:0; background:transparent; color:var(--u-muted); font:500 12px/1 var(--font-text); cursor:pointer; transition:background 120ms var(--ease), color 120ms var(--ease), opacity 120ms var(--ease); }
  .cal-step button { width:28px; padding:0; display:inline-grid; place-items:center; }
  .cal-step button:disabled { opacity:0.35; cursor:not-allowed; }
  .cal-scale button { padding:0 10px; white-space:nowrap; }
  .cal-step button + button, .cal-scale button + button { border-left:1px solid var(--u-line-soft); }
  .cal-step button:not(:disabled):hover, .cal-scale button:hover { background:var(--u-fill); color:var(--u-ink); }
  .cal-scale button[aria-pressed="true"] { background:color-mix(in oklab, var(--bps-blue) 10%, var(--p-surface)); color:var(--p-accent); font-weight:600; }

  /* Area linimasa datar */
  .cal-scroll { --dw:5px; --cal-label:250px; --cal-hover:color-mix(in oklab, var(--u-fill) 85%, var(--p-surface)); position:relative; overflow:auto; max-height:380px; cursor:grab; user-select:none; overscroll-behavior-x:contain; font-size:12.5px; }
  .cal-scroll.is-drag { cursor:grabbing; }
  .cal-scroll:focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
  .cal-canvas { position:relative; width:calc(var(--cal-label) + var(--dw) * var(--days)); }

  .cal-head { position:sticky; top:0; z-index:4; display:flex; height:36px; background:var(--u-fill); border-bottom:1px solid var(--u-line); color:var(--u-muted); }
  .cal-corner, .cal-label { position:sticky; left:0; z-index:2; flex:0 0 var(--cal-label); width:var(--cal-label); box-sizing:border-box; border-right:1px solid var(--u-line); }
  .cal-corner { z-index:5; display:flex; align-items:center; padding:0 16px 0 20px; background:var(--u-fill); font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:0.05em; }
  .cal-label { background:var(--p-surface); }

  .cal-months { position:relative; flex:1; }
  .cal-month { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); width:calc(var(--dw) * var(--n)); box-sizing:border-box; display:flex; align-items:center; padding-left:10px; border-left:1px solid var(--u-line-soft); font-size:11.5px; white-space:nowrap; overflow:hidden; }
  .cal-month b { font-weight:600; color:var(--p-heading); }
  .cal-now-dot { position:absolute; bottom:-4px; left:calc(var(--dw) * var(--o)); width:7px; height:7px; transform:translateX(-50%); border-radius:50%; background:var(--cal-today); box-shadow:0 0 0 2px var(--u-fill); z-index:3; }

  .cal-grid { position:absolute; top:36px; bottom:0; left:var(--cal-label); right:0; pointer-events:none; }
  .cal-grid i { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); border-left:1px solid var(--u-line-soft); }
  .cal-grid .is-now { z-index:3; border-left:1.5px solid var(--cal-today); opacity:0.88; }

  /* Baris kategori bersih: 1 baris murni nama kategori tanpa aksen warna */
  .cal-row { position:relative; display:flex; height:46px; border-bottom:1px solid var(--u-line-soft); transition:background 120ms var(--ease); }
  .cal-row:last-child { border-bottom:0; }
  .cal-row:hover { background:color-mix(in oklab, var(--u-fill) 65%, transparent); }
  .cal-row:hover .cal-label { background:var(--cal-hover); }

  .cal-cohort { width:100%; height:100%; display:flex; align-items:center; padding:0 16px 0 20px; border:0; background:transparent; color:var(--u-ink); font:inherit; text-align:left; cursor:pointer; }
  .cal-cohort__title { min-width:0; width:100%; font-size:13px; font-weight:500; color:var(--u-ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .cal-row:hover .cal-cohort__title { color:var(--p-heading); }

  .cal-track { position:relative; flex:1; }

  /* Bar dua zona BPS + teks di dalam bar (clip-path memotong tepat di garis Hari Ini agar kontras tetap tinggi) */
  .cal-bar {
    box-sizing: border-box;
    position: absolute;
    top: 8px;
    bottom: 8px;
    left: calc(var(--dw) * var(--o));
    width: calc(var(--dw) * var(--n));
    min-width: 12px;
    padding: 0;
    border: 1px solid var(--bar-border);
    border-radius: 6px;
    background: var(--bar-pastel);
    overflow: hidden;
    cursor: pointer;
    text-align: left;
    font: 500 11.5px/1 var(--font-text);
    font-variant-numeric: tabular-nums;
    transition: box-shadow 130ms var(--ease), transform 130ms var(--ease), border-color 130ms var(--ease);
  }
  .cal-bar:hover { border-color:var(--bar-solid); box-shadow:0 2px 8px rgb(15 23 42 / .10); transform:translateY(-0.5px); }
  .cal-bar:active { transform:translateY(0.5px); }

  .cal-bar__layer {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    padding: 0 10px;
    pointer-events: none;
  }
  .cal-bar__layer--pastel { color: var(--bar-pastel-ink); }
  .cal-bar__layer--solid {
    background: var(--bar-solid);
    color: var(--bar-solid-ink);
    clip-path: inset(0 calc(100% - var(--p, 0%)) 0 0);
  }
  .cal-bar__text {
    display: block;
    min-width: 0;
    width: 100%;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .cal-bar__text strong { font-weight: 600; }
  .cal-bar__meta { opacity: 0.82; }

  /* Tombol loncat bila bar berada di luar jendela layar */
  .cal-edge { position:sticky; right:0; flex:none; width:0; }
  .cal-jump { position:absolute; top:11px; z-index:2; display:none; place-items:center; width:24px; height:24px; padding:0; border:1px solid var(--u-line); border-radius:6px; background:var(--p-surface); color:var(--u-muted); font:500 14px/1 var(--font-text); cursor:pointer; box-shadow:0 1px 2px rgb(15 23 42 / .06); }
  .cal-jump:hover { color:var(--p-accent); border-color:var(--p-accent); }
  .cal-label .cal-jump { left:calc(100% + 8px); }
  .cal-edge .cal-jump { right:8px; }
  .cal-row[data-off="l"] .cal-label .cal-jump, .cal-row[data-off="r"] .cal-edge .cal-jump { display:grid; }

  :is(.cal-cohort, .cal-jump, .cal-bar, .cal-step button, .cal-scale button):focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
  .cal-empty { padding:28px 20px; text-align:center; color:var(--u-muted); font-size:13px; }

  /* Footer legenda ringkas */
  .cal-foot { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:8px 16px; padding:11px 20px; border-top:1px solid var(--u-line-soft); background:var(--u-fill); font-size:11.5px; color:var(--u-muted); }
  .cal-legend { display:flex; flex-wrap:wrap; align-items:center; gap:8px 16px; }
  .cal-legend__item { display:inline-flex; align-items:center; gap:6px; }
  .cal-legend__duo { position:relative; width:18px; height:9px; border-radius:3px; border:1px solid var(--bar-border); background:var(--bar-pastel); overflow:hidden; display:inline-block; box-sizing:border-box; }
  .cal-legend__duo::before { content:""; position:absolute; inset:0 45% 0 0; background:var(--bar-solid); }
  .cal-legend__now { width:2px; height:11px; border-radius:1px; background:var(--cal-today); display:inline-block; }
  .cal-hint { color:var(--u-faint); font-size:11.5px; }

  /* ================================================================ Modal Detail Kategori (Terstruktur & Bersih) */
  #modalCalCohort .cal-m-panel {
    max-width: 620px;
    max-height: min(86dvh, 720px);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-top: 3px solid var(--bar-solid);
  }
  .cal-m-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 18px 22px 16px;
    border-bottom: 1px solid var(--u-line-soft);
    flex: none;
  }
  .cal-m-head__main { min-width: 0; display: grid; gap: 6px; }
  .cal-m-eyebrow {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--u-muted);
  }
  .cal-m-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--bar-solid); flex: none; }
  .cal-m-sep { color: var(--u-faint); }
  .cal-m-state {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: var(--db-ok-ink, #15803d);
  }
  .cal-m-state--upcoming { color: var(--bps-sky, #0093dd); }
  .cal-m-title {
    margin: 0;
    font-size: 17px;
    font-weight: 600;
    line-height: 1.3;
    letter-spacing: -0.015em;
    color: var(--p-heading);
    word-break: break-word;
  }

  /* Strip metrik 3 kolom tanpa kotak bertumpuk */
  .cal-m-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    background: var(--u-fill);
    border-bottom: 1px solid var(--u-line-soft);
    flex: none;
  }
  .cal-m-stat {
    padding: 13px 22px;
    display: grid;
    gap: 2px;
    min-width: 0;
  }
  .cal-m-stat + .cal-m-stat { border-left: 1px solid var(--u-line-soft); }
  .cal-m-stat__k {
    font-size: 11px;
    font-weight: 500;
    color: var(--u-muted);
  }
  .cal-m-stat__v {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--p-heading);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .cal-m-stat__sub {
    font-size: 11.5px;
    color: var(--u-muted);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* Garis progres penuh menyatu di bawah strip metrik */
  .cal-m-progress {
    position: relative;
    height: 4px;
    background: var(--bar-pastel);
    flex: none;
  }
  .cal-m-progress > i {
    display: block;
    height: 100%;
    background: var(--bar-solid);
    transition: width 220ms var(--ease);
  }

  /* Daftar peserta datar dengan pemisah tipis (tanpa kartu-di-dalam-kartu) */
  .cal-m-body {
    flex: 1 1 auto;
    overflow-y: auto;
    min-height: 0;
  }
  .cal-m-sec {
    position: sticky;
    top: 0;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 11px 22px;
    background: var(--p-surface);
    border-bottom: 1px solid var(--u-line-soft);
    font-size: 11px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--u-muted);
  }
  .cal-m-list { display: grid; }
  .cal-m-member {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 12px 22px;
    border-bottom: 1px solid var(--u-line-soft);
    transition: background 120ms var(--ease);
  }
  .cal-m-member:last-child { border-bottom: 0; }
  .cal-m-member:hover { background: var(--u-fill); }

  .cal-m-member__lead { display: flex; align-items: center; gap: 12px; min-width: 0; flex: 1; }
  .cal-m-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    object-position: top center;
    flex: none;
    border: 1px solid var(--u-line);
    background: var(--u-fill);
  }
  .cal-m-init {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    flex: none;
    display: grid;
    place-items: center;
    font-size: 12px;
    font-weight: 600;
    color: var(--p-heading);
    background: var(--u-fill);
    border: 1px solid var(--u-line);
  }
  .cal-m-member__info { min-width: 0; display: grid; gap: 3px; }
  .cal-m-member__top { display: flex; align-items: center; gap: 8px; min-width: 0; }
  .cal-m-member__name {
    font-size: 13.5px;
    font-weight: 600;
    color: var(--p-heading);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .cal-m-div {
    flex: none;
    padding: 2px 7px;
    border-radius: 4px;
    background: var(--u-fill);
    border: 1px solid var(--u-line-soft);
    font-size: 11px;
    font-weight: 500;
    color: var(--u-muted);
    line-height: 1.3;
  }
  .cal-m-member__meta {
    font-size: 12px;
    color: var(--u-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .cal-m-member__act { flex: none; display: flex; align-items: center; gap: 8px; }

  @media (prefers-reduced-motion: reduce) {
    .cal-bar, .cal-m-progress > i { transition: none; }
  }
  @media (max-width: 640px) {
    .cal-top { padding:14px 16px 12px; }
    .cal-foot { padding:10px 16px; }
    .cal-scroll { --cal-label:168px; }
    .cal-corner { padding:0 12px 0 14px; }
    .cal-cohort { padding:0 12px 0 14px; }
    .cal-hint { display:none; }
    .cal-m-head, .cal-m-sec, .cal-m-member { padding-left: 16px; padding-right: 16px; }
    .cal-m-stats { grid-template-columns: 1fr; }
    .cal-m-stat { padding: 10px 16px; }
    .cal-m-stat + .cal-m-stat { border-left: 0; border-top: 1px solid var(--u-line-soft); }
    .cal-m-member { flex-wrap: wrap; }
  }
</style>

<div class="db-card cal-card">
  <div class="cal-top">
    <div class="cal-top__left">
      <h2>{{ $calTitle ?? 'Kalender Jadwal Magang' }}</h2>
      <span class="cal-range" id="calRange"></span>
    </div>

    <div class="cal-controls">
      <span class="cal-step" role="group" aria-label="Geser rentang waktu">
        <button type="button" data-cal-nav="-1" aria-label="Bulan sebelumnya"><x-ui.icon name="chevron-left" size="14" /></button>
        <button type="button" data-cal-nav="1" aria-label="Bulan berikutnya"><x-ui.icon name="chevron-right" size="14" /></button>
      </span>
      <span class="cal-scale" role="group" aria-label="Skala waktu kalender">
        <button type="button" data-range="3">3 Bln</button>
        <button type="button" data-range="6">6 Bln</button>
        <button type="button" data-range="12">1 Thn</button>
      </span>
    </div>
  </div>

  <div class="cal-scroll" id="calScroll" tabindex="0" role="group" aria-label="Linimasa jadwal magang aktif dan mendatang per kategori. Seret atau gulir untuk berpindah waktu."></div>

  <div class="cal-foot">
    <div class="cal-legend">
      <span class="cal-legend__item" data-cal-slot="0"><i class="cal-legend__duo" aria-hidden="true"></i>Solid: terlewati · Pastel: tersisa</span>
      <span class="cal-legend__item"><i class="cal-legend__now" aria-hidden="true"></i>Hari ini (<span id="calTodayLabel"></span>)</span>
    </div>
    <span class="cal-hint">Jadwal aktif &amp; mendatang · Klik kategori atau bar untuk detail</span>
  </div>
</div>

<!-- MODAL: DETAIL KATEGORI KALENDER -->
<div id="modalCalCohort" class="db-modal" onclick="if(event.target===this)closeModal('modalCalCohort')">
  <div id="calModalPanel" class="db-modal__panel cal-m-panel" data-cal-slot="0">
    <div class="cal-m-head">
      <div class="cal-m-head__main">
        <div class="cal-m-eyebrow">
          <i class="cal-m-dot" aria-hidden="true"></i>
          <span id="calModalTrack">Magang Mandiri</span>
          <span class="cal-m-sep" aria-hidden="true">·</span>
          <span id="calModalState" class="cal-m-state">Aktif</span>
        </div>
        <h3 id="calModalTitle" class="cal-m-title">Detail Kategori</h3>
      </div>
      <button type="button" class="db-icon-btn" onclick="closeModal('modalCalCohort')" aria-label="Tutup">
        <x-ui.icon name="x-mark" size="16" />
      </button>
    </div>

    <div id="calModalStats" class="cal-m-stats"></div>
    <div class="cal-m-progress" id="calModalProgress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
      <i id="calModalProgressFill" style="width:0%"></i>
    </div>

    <div class="cal-m-body">
      <div class="cal-m-sec">
        <span>Daftar Peserta</span>
        <span id="calModalCount">0 orang</span>
      </div>
      <div id="calModalList" class="cal-m-list"></div>
    </div>
  </div>
</div>

<script>
(() => {
  const data = {{ Js::from($calendar, JSON_UNESCAPED_UNICODE) }};
  const sc = document.getElementById('calScroll');
  if (!sc) return;

  const rangeEl = document.getElementById('calRange');
  const todayEl = document.getElementById('calTodayLabel');
  const navPrev = document.querySelector('[data-cal-nav="-1"]');
  const navNext = document.querySelector('[data-cal-nav="1"]');

  const modalPanel = document.getElementById('calModalPanel');
  const modalTrack = document.getElementById('calModalTrack');
  const modalState = document.getElementById('calModalState');
  const modalTitle = document.getElementById('calModalTitle');
  const modalStats = document.getElementById('calModalStats');
  const modalProgress = document.getElementById('calModalProgress');
  const modalProgressFill = document.getElementById('calModalProgressFill');
  const modalCount = document.getElementById('calModalCount');
  const modalList = document.getElementById('calModalList');

  const DAY = 864e5;
  const RANGE = { 3: 92, 6: 183, 12: 365 };
  const SLOT_COUNT = 3; // 3 warna resmi BPS: Biru, Hijau, Oranye

  const day = s => Date.parse(s) / DAY;
  const fmt = (n, o) => new Date(n * DAY).toLocaleDateString('id-ID', { timeZone: 'UTC', ...o });
  const dmy = n => fmt(n, { day: 'numeric', month: 'short', year: 'numeric' });
  const dm = n => fmt(n, { day: 'numeric', month: 'short' });
  const my = n => fmt(n, { month: 'short', year: 'numeric' });
  const monthStart = (n, add = 0) => { const d = new Date(n * DAY); return Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + add, 1) / DAY; };
  const spanLong = (a, b) => b - a + 1 >= 28 ? Math.round((b - a + 1) / 30) + ' bulan' : (b - a + 1) + ' hari';
  const spanShort = (a, b) => b - a + 1 >= 28 ? Math.round((b - a + 1) / 30) + ' bln' : (b - a + 1) + ' hr';
  const initials = name => (name || '?').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase();

  const h = (tag, props, ...kids) => {
    const el = document.createElement(tag);
    for (const [k, v] of Object.entries(props || {})) {
      if (k === 'role' || k.startsWith('aria-')) el.setAttribute(k, v);
      else el[k] = v;
    }
    el.append(...kids.filter(Boolean));
    return el;
  };
  const at = (el, o, n) => { el.style.setProperty('--o', o); if (n) el.style.setProperty('--n', n); return el; };

  const T = day(data.today);
  if (todayEl) todayEl.textContent = dmy(T);

  // Hanya jadwal aktif & mendatang (end >= hari ini)
  const items = (data.interns || [])
    .map(raw => ({
      ...raw,
      s: day(raw.start),
      e: day(raw.end),
      isNational: raw.track === 'MAGANGHUB_KEMNAKER',
    }))
    .filter(i => i.e >= T);

  // Batas scroll horizontal: awal peserta aktif (maks 12 bln ke belakang) hingga tepat 1 tahun ke depan
  const pastFloor = monthStart(T, -12);
  const earliestStart = items.length ? Math.min(...items.map(i => i.s)) : T;
  const min = Math.max(pastFloor, Math.min(monthStart(T, -1), monthStart(earliestStart, 0)));

  const futureCap = monthStart(T, 13);
  const latestEnd = items.length ? Math.max(...items.map(i => i.e)) : T;
  const max = Math.max(futureCap, monthStart(latestEnd, 2));

  // Pengelompokan datar 1 baris = 1 kategori aktif/mendatang
  const buildCohorts = () => {
    const map = new Map();
    for (const i of items) {
      const key = i.isNational
        ? 'nat:' + (i.batch || `${i.start}|${i.end}`)
        : `man:${i.institution}|${i.start}|${i.end}`;
      if (!map.has(key)) {
        map.set(key, {
          key,
          isNational: i.isNational,
          baseTitle: i.isNational
            ? (i.batch ? 'Pemagangan Nasional · ' + i.batch : 'Pemagangan Nasional')
            : i.institution,
          trackLabel: i.track_label,
          members: [],
        });
      }
      map.get(key).members.push(i);
    }

    const list = [...map.values()].map(g => {
      const s = Math.min(...g.members.map(m => m.s));
      const e = Math.max(...g.members.map(m => m.e));
      const isUpcoming = T < s;
      const total = Math.max(1, e - s + 1);
      const visualPct = T >= e ? 100 : (isUpcoming ? 0 : Math.min(100, Math.max(0, ((T - s + 0.5) / total) * 100)));
      const doneDays = isUpcoming ? 0 : Math.max(0, Math.min(total, T - s + 1));
      const pct = isUpcoming ? 0 : Math.min(100, Math.round((doneDays / total) * 100));
      const divs = [...new Set(g.members.map(m => m.division).filter(Boolean))];
      return { ...g, title: g.baseTitle, isUpcoming, s, e, total, doneDays, pct, visualPct, divs };
    }).sort((a, b) => {
      if (a.isUpcoming !== b.isUpcoming) return Number(a.isUpcoming) - Number(b.isUpcoming);
      if (a.isNational !== b.isNational) return Number(b.isNational) - Number(a.isNational);
      return a.s - b.s || a.baseTitle.localeCompare(b.baseTitle);
    });

    const counts = new Map();
    for (const g of list) counts.set(g.baseTitle, (counts.get(g.baseTitle) || 0) + 1);
    const seen = new Map();
    return list.map((g, idx) => {
      let title = g.baseTitle;
      if ((counts.get(g.baseTitle) || 0) > 1) {
        const seq = (seen.get(g.baseTitle) || 0) + 1;
        seen.set(g.baseTitle, seq);
        title = `${g.baseTitle} · Gel. ${seq}`;
      }
      return { ...g, title, slot: String(idx % SLOT_COUNT) };
    });
  };

  const cohorts = buildCohorts();

  const progressNote = g => {
    if (g.isUpcoming) return `Mulai ${g.s - T} hari lagi`;
    return `Hari ${g.doneDays}/${g.total} · sisa ${Math.max(0, g.e - T)} hr`;
  };

  const statCell = (label, value, sub, title) => h('div', { className: 'cal-m-stat' },
    h('span', { className: 'cal-m-stat__k' }, label),
    h('span', { className: 'cal-m-stat__v', title: title || value }, value),
    h('span', { className: 'cal-m-stat__sub', title: sub }, sub),
  );

  function openCohortModal(g) {
    modalPanel.dataset.calSlot = g.slot;
    modalTrack.textContent = g.isNational ? 'Program Pemagangan Nasional' : 'Magang Mandiri';
    modalState.textContent = g.isUpcoming ? 'Akan Datang' : 'Sedang Aktif';
    modalState.className = 'cal-m-state' + (g.isUpcoming ? ' cal-m-state--upcoming' : '');
    modalTitle.textContent = g.title;

    const divLabel = g.divs.length ? g.divs.join(', ') : 'Belum ditetapkan';
    const sameYear = new Date(g.s * DAY).getUTCFullYear() === new Date(g.e * DAY).getUTCFullYear();
    const periodStr = sameYear ? `${dm(g.s)} – ${dmy(g.e)}` : `${dmy(g.s)} – ${dmy(g.e)}`;

    modalStats.replaceChildren(
      statCell('Periode Magang', periodStr, `Durasi ${spanLong(g.s, g.e)}`),
      statCell('Progres Berjalan', `${g.pct}%`, progressNote(g)),
      statCell('Penempatan', `${g.members.length} peserta`, g.divs.length ? `Fungsi ${divLabel}` : divLabel, g.divs.length ? `Fungsi ${divLabel}` : divLabel),
    );

    modalProgress.setAttribute('aria-valuenow', String(g.pct));
    modalProgressFill.style.width = `${g.pct}%`;
    modalCount.textContent = `${g.members.length} orang`;

    modalList.replaceChildren(...g.members.map(m => {
      const metaBits = [];
      if (g.isNational && m.institution && m.institution !== 'Institusi belum diisi') metaBits.push(m.institution);
      if (m.major && m.major !== '-') metaBits.push(m.major);
      metaBits.push(m.mentor ? `Pembimbing: ${m.mentor}` : 'Pembimbing belum ditetapkan');

      const avatar = m.photo_url
        ? h('img', { className: 'cal-m-avatar', src: m.photo_url, alt: m.name, loading: 'lazy' })
        : h('span', { className: 'cal-m-init', 'aria-hidden': 'true' }, initials(m.name));

      const topKids = [h('span', { className: 'cal-m-member__name' }, m.name)];
      if (m.division) topKids.push(h('span', { className: 'cal-m-div' }, m.division));

      const actKids = [];
      if (m.detail_url) {
        actKids.push(h('a', {
          href: m.detail_url,
          className: 'db-btn db-btn--sm',
        }, 'Detail'));
      }

      return h('div', { className: 'cal-m-member' },
        h('div', { className: 'cal-m-member__lead' },
          avatar,
          h('div', { className: 'cal-m-member__info' },
            h('div', { className: 'cal-m-member__top' }, ...topKids),
            h('div', { className: 'cal-m-member__meta', title: metaBits.join(' · ') }, metaBits.join(' · ')),
          ),
        ),
        actKids.length ? h('div', { className: 'cal-m-member__act' }, ...actKids) : null,
      );
    }));

    if (typeof openModal === 'function') openModal('modalCalCohort');
  }

  // Bangun grid & header bulan
  const corner = h('div', { className: 'cal-corner' }, 'Kategori');
  const months = h('div', { className: 'cal-months' });
  const grid = h('div', { className: 'cal-grid' });
  const rows = h('div');

  for (let m = min; m < max; m = monthStart(m, 1)) {
    const jan = new Date(m * DAY).getUTCMonth() === 0;
    months.append(at(h('div', { className: 'cal-month' }, jan ? h('b', {}, my(m)) : fmt(m, { month: 'short' })), m - min, monthStart(m, 1) - m));
    grid.append(at(h('i'), m - min));
  }
  months.append(at(h('i', { className: 'cal-now-dot', title: 'Hari ini · ' + dmy(T) }), T - min + 0.5));
  grid.append(at(h('i', { className: 'is-now' }), T - min + 0.5));

  const canvas = h('div', { className: 'cal-canvas' }, h('div', { className: 'cal-head' }, corner, months), grid, rows);
  canvas.style.setProperty('--days', max - min);
  sc.append(canvas);

  let dw = 5, range = 6;
  const view = () => sc.clientWidth - corner.offsetWidth;
  const smooth = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

  @php
    $calJumpLeftSvg = svg('heroicon-o-chevron-left', 'ic ic-svg ic-14', ['width' => 14, 'height' => 14, 'aria-hidden' => 'true'])->toHtml();
    $calJumpRightSvg = svg('heroicon-o-chevron-right', 'ic ic-svg ic-14', ['width' => 14, 'height' => 14, 'aria-hidden' => 'true'])->toHtml();
  @endphp
  const calJumpLeftSvg = @json($calJumpLeftSvg);
  const calJumpRightSvg = @json($calJumpRightSvg);
  function makeJump(d, svgHtml, title) {
    const btn = h('button', {
      type: 'button',
      className: 'cal-jump',
      title,
      'aria-label': title,
      tabIndex: -1,
      onclick: () => sc.scrollTo({ left: (d - min) * dw - view() / 2, behavior: smooth() }),
    });
    btn.innerHTML = svgHtml;
    return btn;
  }

  function makeBarLabel(g, layerMod) {
    return h('span', { className: `cal-bar__layer cal-bar__layer--${layerMod}`, 'aria-hidden': 'true' },
      h('span', { className: 'cal-bar__text' },
        h('strong', {}, `${dm(g.s)} – ${dm(g.e)}`),
        h('span', { className: 'cal-bar__meta' }, ` · ${spanShort(g.s, g.e)} · ${g.members.length} org`),
      ),
    );
  }

  function render() {
    rows.replaceChildren();
    if (!cohorts.length) {
      rows.append(h('div', { className: 'cal-empty' }, 'Belum ada jadwal magang aktif atau mendatang.'));
      update();
      return;
    }

    for (const g of cohorts) {
      const tip = [
        `${g.title} (${g.members.length} peserta)`,
        `${dmy(g.s)} – ${dmy(g.e)} · ${spanLong(g.s, g.e)}`,
        progressNote(g),
        'Klik untuk melihat detail & daftar peserta',
      ].join('\n');

      const bar = at(h('button', {
        type: 'button',
        className: 'cal-bar',
        title: tip,
        'aria-label': `${g.title}, ${g.members.length} peserta, ${dmy(g.s)} sampai ${dmy(g.e)}, ${progressNote(g)}`,
        onclick: () => openCohortModal(g),
      },
        makeBarLabel(g, 'pastel'),
        makeBarLabel(g, 'solid'),
      ), g.s - min, g.e - g.s + 1);
      bar.style.setProperty('--p', `${g.visualPct.toFixed(2)}%`);

      const leftBtn = h('button', {
        type: 'button',
        className: 'cal-cohort',
        title: tip,
        onclick: () => openCohortModal(g),
      },
        h('span', { className: 'cal-cohort__title' }, g.title),
      );

      const row = h('div', { className: 'cal-row' },
        h('div', { className: 'cal-label' }, leftBtn, makeJump(g.e, calJumpLeftSvg, 'Jadwal berada di kiri, klik untuk menuju')),
        h('div', { className: 'cal-track' }, bar),
        h('div', { className: 'cal-edge' }, makeJump(g.s, calJumpRightSvg, 'Jadwal berada di kanan, klik untuk menuju')),
      );
      row.dataset.calSlot = g.slot;
      row.intern = { s: g.s, e: g.e };
      rows.append(row);
    }
    update();
  }

  function update() {
    if (!(view() > 0)) return;
    const a = min + sc.scrollLeft / dw, b = a + view() / dw;
    rangeEl.textContent = my(a) + ' – ' + my(Math.min(b, max) - 1);
    for (const r of rows.children) {
      if (r.intern) r.dataset.off = r.intern.e < a ? 'l' : r.intern.s > b ? 'r' : '';
    }
    if (navPrev) navPrev.disabled = sc.scrollLeft <= 1;
    if (navNext) navNext.disabled = sc.scrollLeft + sc.clientWidth >= sc.scrollWidth - 1;
  }

  function fit(anchor, frac) {
    if (anchor == null) {
      const a = sc.scrollLeft / dw, v = view() / dw;
      anchor = T - min >= a && T - min <= a + v ? T - min : a + v / 2;
      frac = (anchor - a) / v;
    }
    dw = view() / RANGE[range];
    sc.style.setProperty('--dw', dw + 'px');
    document.querySelectorAll('.cal-scale [data-range]').forEach(b => b.setAttribute('aria-pressed', b.dataset.range == range ? 'true' : 'false'));
    sc.scrollLeft = anchor * dw - view() * frac;
    update();
  }

  document.querySelectorAll('.cal-scale [data-range]').forEach(b => {
    b.onclick = () => { range = b.dataset.range; fit(); };
  });
  document.querySelectorAll('[data-cal-nav]').forEach(b => {
    b.onclick = () => sc.scrollBy({ left: b.dataset.calNav * view() * 0.75, behavior: smooth() });
  });
  sc.addEventListener('scroll', update);

  let drag = null, moved = false;
  sc.addEventListener('pointerdown', e => {
    moved = false;
    if (e.pointerType === 'mouse' && e.button === 0) drag = { x: e.clientX, y: e.clientY, l: sc.scrollLeft, t: sc.scrollTop };
  });
  sc.addEventListener('pointermove', e => {
    if (!drag) return;
    const z = parseFloat(getComputedStyle(sc).getPropertyValue('--db-zoom')) || 1;
    const dx = (e.clientX - drag.x) / z, dy = (e.clientY - drag.y) / z;
    if (!moved && Math.hypot(dx, dy) < 5) return;
    if (!moved) { moved = true; sc.setPointerCapture(e.pointerId); sc.classList.add('is-drag'); }
    sc.scrollLeft = drag.l - dx;
    sc.scrollTop = drag.t - dy;
  });
  const endDrag = () => { drag = null; sc.classList.remove('is-drag'); };
  sc.addEventListener('pointerup', endDrag);
  sc.addEventListener('pointercancel', endDrag);
  sc.addEventListener('click', e => { if (moved) { moved = false; e.stopPropagation(); e.preventDefault(); } }, true);

  render();
  let ready = false;
  new ResizeObserver(() => { if (view() > 0) { ready ? fit() : fit(T - min, 0.28); ready = true; } }).observe(sc);
})();
</script>
