<!-- Kalender jadwal magang: linimasa satu baris per peserta, bisa diseret, kelompok bisa dilipat -->
<style>
  .cal-toolbar { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px 16px; padding:10px 20px; background:var(--u-fill); border-bottom:1px solid var(--u-line-soft); }
  .cal-toolbar > div { display:flex; flex-wrap:wrap; align-items:center; gap:8px; }
  .cal-range { margin-left:6px; font-size:13.5px; font-weight:600; color:var(--u-ink); font-variant-numeric:tabular-nums; }
  .cal-toolbar label { display:inline-flex; align-items:center; gap:6px; font-size:12px; color:var(--u-muted); }
  .cal-seg { display:inline-flex; border:1px solid var(--u-line); border-radius:8px; overflow:hidden; }
  .cal-seg button { height:28px; padding:0 10px; border:0; background:var(--p-surface); color:var(--u-muted); font:500 12px/1 var(--font-text); cursor:pointer; }
  .cal-seg button + button { border-left:1px solid var(--u-line); }
  .cal-seg button[aria-pressed="true"] { background:color-mix(in oklab, var(--p-accent) 12%, var(--p-surface)); color:var(--p-accent); font-weight:600; }

  .cal-scroll { --dw:5px; --cal-label:272px; --cal-hover:color-mix(in oklab, var(--u-fill) 60%, var(--p-surface)); position:relative; overflow:auto; max-height:480px; cursor:grab; user-select:none; overscroll-behavior-x:contain; font-size:12px; }
  .cal-scroll.is-drag { cursor:grabbing; }
  .cal-scroll:focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
  .cal-canvas { position:relative; width:calc(var(--cal-label) + var(--dw) * var(--days)); }

  .cal-head { position:sticky; top:0; z-index:3; display:flex; height:36px; background:var(--p-surface); border-bottom:1px solid var(--u-line); color:var(--u-muted); }
  .cal-corner, .cal-label { position:sticky; left:0; z-index:2; flex:0 0 var(--cal-label); width:var(--cal-label); box-sizing:border-box; background:var(--p-surface); border-right:1px solid var(--u-line); }
  .cal-corner { z-index:4; display:flex; align-items:center; padding-left:20px; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:0.04em; }
  .cal-months { position:relative; flex:1; }
  .cal-month { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); width:calc(var(--dw) * var(--n)); box-sizing:border-box; display:flex; align-items:center; padding-left:8px; border-left:1px solid var(--u-line); white-space:nowrap; overflow:hidden; }
  .cal-month b { font-weight:600; color:var(--u-ink); }
  .cal-now { position:absolute; bottom:-1px; left:calc(var(--dw) * var(--o)); width:9px; height:9px; margin-left:-3.5px; border-radius:50%; background:var(--db-danger); }

  .cal-grid { position:absolute; top:0; bottom:0; left:var(--cal-label); right:0; pointer-events:none; }
  .cal-grid i { position:absolute; top:0; bottom:0; left:calc(var(--dw) * var(--o)); border-left:1px solid var(--u-line-soft); }
  .cal-grid .is-now { border-left:2px solid var(--db-danger); }

  .cal-row { position:relative; display:flex; height:46px; border-bottom:1px solid var(--u-line-soft); }
  .cal-row:hover { background:color-mix(in oklab, var(--u-fill) 60%, transparent); }
  .cal-row:hover .cal-label { background:var(--cal-hover); }
  .cal-row--group { height:34px; background:var(--u-fill); }
  .cal-row--group:hover { background:var(--u-fill); }
  .cal-group { position:sticky; left:0; z-index:2; display:flex; align-items:center; gap:8px; padding:0 16px; border:0; background:transparent; color:var(--u-muted); font:inherit; white-space:nowrap; cursor:pointer; }
  .cal-group b { font-weight:600; color:var(--u-ink); }
  .cal-caret { flex:none; width:12px; height:12px; transition:transform 140ms var(--ease); }
  [aria-expanded="true"] > .cal-caret { transform:rotate(90deg); }

  .cal-name { width:100%; height:100%; display:flex; align-items:center; gap:10px; padding:0 10px 0 20px; border:0; background:transparent; color:var(--u-muted); font:inherit; text-align:left; cursor:pointer; }
  .cal-name > span { display:grid; min-width:0; line-height:1.35; }
  .cal-name b { font-size:12.5px; font-weight:600; color:var(--u-ink); }
  .cal-name small { font-size:11px; font-variant-numeric:tabular-nums; }
  .cal-name :is(b, small) { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .cal-dot { flex:none; width:8px; height:8px; border-radius:50%; box-sizing:border-box; }
  .cal-track { position:relative; flex:1; }

  .cal-bar, .cal-dot { background:color-mix(in oklab, var(--u-muted) 32%, var(--u-fill)); }
  :is(.cal-bar, .cal-dot)[data-state="running"] { background:var(--p-accent); }
  :is(.cal-bar, .cal-dot)[data-state="upcoming"] { background:var(--db-sky-bg); box-shadow:inset 0 0 0 1.5px var(--bps-sky); color:var(--db-sky-ink); }
  .cal-bar { container-type:inline-size; position:absolute; top:11px; bottom:11px; left:calc(var(--dw) * var(--o)); width:calc(var(--dw) * var(--n)); min-width:6px; display:flex; align-items:center; padding:0; border:0; border-radius:6px; overflow:clip; color:var(--u-ink); cursor:pointer; font:600 11px/1 var(--font-text); white-space:nowrap; transition:filter 120ms var(--ease); }
  .cal-bar[data-state="running"] { color:var(--p-accent-ink); }
  .cal-bar:hover { filter:brightness(1.08); }
  .cal-bar > span { position:sticky; left:calc(var(--cal-label) + 6px); padding:0 9px; }
  @container (max-width: 76px) { .cal-bar > span { display:none; } }

  .cal-edge { position:sticky; right:0; flex:none; width:0; }
  .cal-jump { position:absolute; top:11px; z-index:1; display:none; place-items:center; width:24px; height:24px; padding:0; border:1px solid var(--u-line); border-radius:50%; background:var(--p-surface); color:var(--u-muted); font:500 14px/1 var(--font-text); cursor:pointer; box-shadow:0 1px 3px rgb(15 23 42 / .08); }
  .cal-jump:hover { color:var(--p-accent); border-color:var(--p-accent); }
  .cal-label .cal-jump { left:calc(100% + 8px); }
  .cal-edge .cal-jump { right:8px; }
  .cal-row[data-off="l"] .cal-label .cal-jump, .cal-row[data-off="r"] .cal-edge .cal-jump { display:grid; }
  :is(.cal-name, .cal-group, .cal-jump, .cal-bar):focus-visible { outline:2px solid var(--p-accent); outline-offset:-2px; }
  .cal-empty { padding:20px; color:var(--u-muted); font-size:13px; }

  .cal-legend { display:flex; flex-wrap:wrap; align-items:center; gap:8px 16px; padding:11px 20px; border-top:1px solid var(--u-line); font-size:12px; color:var(--u-muted); }
  .cal-legend span { display:inline-flex; align-items:center; gap:6px; }
  .cal-legend .cal-bar { position:static; width:18px; height:10px; min-width:0; border-radius:3px; cursor:default; }

  .cal-pop { position:fixed; inset:auto; margin:0; width:300px; max-width:calc(100vw - 24px); box-sizing:border-box; padding:14px; border:1px solid var(--u-line); border-radius:12px; background:var(--p-surface); color:var(--u-ink); box-shadow:0 12px 32px -8px rgb(15 23 42 / .22); font:400 12.5px/1.45 var(--font-text); }
  .cal-pop:popover-open { display:grid; gap:8px; }
  .cal-pop__head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
  .cal-pop__head strong { font-size:13.5px; font-weight:600; }
  .cal-pop__muted { color:var(--u-muted); }
  .cal-pop dl { display:grid; grid-template-columns:auto 1fr; gap:4px 12px; margin:0; padding-top:8px; border-top:1px solid var(--u-line); }
  .cal-pop dt { color:var(--u-muted); }
  .cal-pop dd { margin:0; }

  @media (max-width: 640px) { .cal-scroll { --cal-label:168px; } .cal-name { padding-left:12px; } .cal-corner { padding-left:12px; } }
</style>

<div class="db-card">
  <div class="db-card__head">
    <div>
      <h2 class="db-card__title">{{ $calTitle ?? 'Kalender Jadwal Magang' }}</h2>
      <div class="db-card__sub">{{ $calSub ?? 'Satu baris untuk satu peserta. Seret linimasa untuk menggeser waktu, klik nama untuk rinciannya.' }}</div>
    </div>
  </div>

  <div class="cal-toolbar">
    <div>
      <button type="button" class="db-btn db-btn--sm" data-cal-nav="0">Hari ini</button>
      <button type="button" class="db-btn db-btn--sm" data-cal-nav="-1" aria-label="Waktu sebelumnya">‹</button>
      <button type="button" class="db-btn db-btn--sm" data-cal-nav="1" aria-label="Waktu berikutnya">›</button>
      <span class="cal-range" id="calRange"></span>
    </div>
    <div>
      @if ($staff)
        <label>Kelompokkan
          <select id="calGroup" class="db-select" style="width:auto;height:28px;font-size:12px;">
            <option value="program">Program &amp; batch</option>
            <option value="mentor">Pembimbing</option>
            <option value="institution">Institusi</option>
          </select>
        </label>
      @endif
      <label>Tampilkan
        <span class="cal-seg" role="group" aria-label="Rentang waktu yang ditampilkan">
          <button type="button" data-range="3">3 bulan</button>
          <button type="button" data-range="6">6 bulan</button>
          <button type="button" data-range="12">1 tahun</button>
        </span>
      </label>
    </div>
  </div>

  <div class="cal-scroll" id="calScroll" tabindex="0" role="group" aria-label="Linimasa jadwal magang. Seret atau gulir untuk berpindah waktu."></div>

  <div class="cal-legend">
    <span><i class="cal-bar" data-state="running"></i>Berjalan</span>
    <span><i class="cal-bar" data-state="upcoming"></i>Akan datang</span>
    <span><i class="cal-bar"></i>Selesai</span>
    <span><i style="width:2px;height:12px;background:var(--db-danger);"></i>Hari ini</span>
  </div>

  <div id="calPop" class="cal-pop" popover></div>
</div>

<script>
(() => {
  const data = {{ Js::from($calendar, JSON_UNESCAPED_UNICODE) }};
  const sc = document.getElementById('calScroll'), pop = document.getElementById('calPop');
  if (!sc) return;
  const sel = document.getElementById('calGroup'), rangeEl = document.getElementById('calRange');
  const DAY = 864e5, RANGE = { 3: 92, 6: 183, 12: 365 };
  const STATE = { running: ['Berjalan', 'ui-chip--ok'], upcoming: ['Akan datang', 'ui-chip--accent'], done: ['Selesai', ''] };

  const day = s => Date.parse(s) / DAY;
  const fmt = (n, o) => new Date(n * DAY).toLocaleDateString('id-ID', { timeZone: 'UTC', ...o });
  const dmy = n => fmt(n, { day: 'numeric', month: 'short', year: 'numeric' });
  const dm = n => fmt(n, { day: 'numeric', month: 'short' });
  const my = n => fmt(n, { month: 'short', year: 'numeric' });
  const monthStart = (n, add = 0) => { const d = new Date(n * DAY); return Date.UTC(d.getUTCFullYear(), d.getUTCMonth() + add, 1) / DAY; };
  const span = (a, b) => b - a + 1 >= 28 ? Math.round((b - a + 1) / 30) + ' bulan' : (b - a + 1) + ' hari';
  const h = (tag, props, ...kids) => { const el = Object.assign(document.createElement(tag), props); el.append(...kids.filter(Boolean)); return el; };
  const at = (el, o, n) => { el.style.setProperty('--o', o); if (n) el.style.setProperty('--n', n); return el; };

  const T = day(data.today);
  const items = data.interns.map(i => ({ ...i, s: day(i.start), e: day(i.end) }));
  const min = monthStart(Math.min(T, ...items.map(i => i.s)), -6);
  const max = monthStart(Math.max(T, ...items.map(i => i.e)), 13);
  const progress = i => i.state === 'running' ? `sisa ${i.e - T} hari` : i.state === 'done' ? 'selesai'
    : (i.s > T ? `mulai ${i.s - T} hari lagi` : 'menunggu diaktifkan');

  const GROUP = {
    program: i => i.batch ? 'Pemagangan Nasional · ' + i.batch : 'Magang Mandiri',
    mentor: i => i.mentor ? `Fungsi ${i.division} · ${i.mentor}` : 'Belum ada pembimbing',
    institution: i => i.institution,
  };

  const corner = h('div', { className: 'cal-corner' }, 'Peserta');
  const months = h('div', { className: 'cal-months' }), grid = h('div', { className: 'cal-grid' }), rows = h('div');
  for (let m = min; m < max; m = monthStart(m, 1)) {
    const jan = new Date(m * DAY).getUTCMonth() === 0;
    months.append(at(h('div', { className: 'cal-month' }, jan ? h('b', {}, my(m)) : fmt(m, { month: 'short' })), m - min, monthStart(m, 1) - m));
    grid.append(at(h('i'), m - min));
  }
  months.append(at(h('i', { className: 'cal-now', title: 'Hari ini, ' + dmy(T) }), T - min + 0.5));
  grid.append(at(h('i', { className: 'is-now' }), T - min + 0.5));
  const canvas = h('div', { className: 'cal-canvas' }, h('div', { className: 'cal-head' }, corner, months), grid, rows);
  canvas.style.setProperty('--days', max - min);
  sc.append(canvas);

  function showMember(i, ev) {
    const anchor = ev.currentTarget.getBoundingClientRect();
    pop.replaceChildren(...[
      h('div', { className: 'cal-pop__head' }, h('strong', {}, i.name), h('span', { className: 'ui-chip ' + STATE[i.state][1] }, STATE[i.state][0])),
      h('div', {}, `${dmy(i.s)} – ${dmy(i.e)} · ${span(i.s, i.e)}`),
      i.state === 'running' && h('div', { className: 'db-bar' }, h('span', { style: `width:${Math.round((T - i.s + 1) / (i.e - i.s + 1) * 100)}%` })),
      h('div', { className: 'cal-pop__muted' }, i.state === 'running' ? `Hari ke-${T - i.s + 1} dari ${i.e - i.s + 1}, ${progress(i)}` : progress(i).replace(/^./, c => c.toUpperCase())),
      h('dl', {}, ...[
        ['Program', i.track_label + (i.batch ? ' · ' + i.batch : '')],
        ['Pembimbing', i.mentor ? `${i.mentor} (Fungsi ${i.division})` : 'Belum ditetapkan'],
        ['Institusi', i.institution],
        ['Program studi', i.major],
      ].flatMap(([k, v]) => [h('dt', {}, k), h('dd', {}, v)])),
      i.detail && h('button', { type: 'button', className: 'db-btn db-btn--sm', onclick: () => { pop.hidePopover(); openInternDetailModal(i.detail); } }, 'Detail & biodata'),
    ].filter(Boolean));
    pop.showPopover();
    const z = parseFloat(getComputedStyle(pop).getPropertyValue('--db-zoom')) || 1, p = pop.getBoundingClientRect();
    const x = Math.max(8, Math.min((ev.clientX || anchor.left) - 24, innerWidth - p.width - 8));
    const y = anchor.bottom + 6 + p.height > innerHeight ? anchor.top - p.height - 6 : anchor.bottom + 6;
    pop.style.left = x / z + 'px';
    pop.style.top = Math.max(8, y) / z + 'px';
  }

  let dw = 5, range = 6;
  const view = () => sc.clientWidth - corner.offsetWidth;
  const smooth = () => matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
  function memberRow(i) {
    const open = e => showMember(i, e), when = `${dm(i.s)} – ${dmy(i.e)}`;
    const dot = h('i', { className: 'cal-dot' }), jump = (d, text, title) => h('button', { type: 'button', className: 'cal-jump', title, tabIndex: -1,
      onclick: () => sc.scrollTo({ left: (d - min) * dw - view() / 2, behavior: smooth() }) }, text);
    const bar = at(h('button', { type: 'button', className: 'cal-bar', tabIndex: -1, title: `${i.name}: ${when}, ${progress(i)}`, onclick: open },
      h('span', {}, span(i.s, i.e))), i.s - min, i.e - i.s + 1);
    dot.dataset.state = bar.dataset.state = i.state;
    const row = h('div', { className: 'cal-row' },
      h('div', { className: 'cal-label' },
        h('button', { type: 'button', className: 'cal-name', onclick: open }, dot, h('span', {}, h('b', {}, i.name), h('small', {}, `${when} · ${progress(i)}`))),
        jump(i.e, '‹', 'Jadwalnya sudah lewat di kiri, klik untuk ke sana')),
      h('div', { className: 'cal-track' }, bar),
      h('div', { className: 'cal-edge' }, jump(i.s, '›', 'Jadwalnya ada di kanan, klik untuk ke sana')));
    row.intern = i;
    return row;
  }

  const closed = new Set();
  function render() {
    const mode = sel?.value || 'program', groups = new Map();
    for (const i of items) {
      const label = GROUP[mode](i);
      if (!groups.has(label)) groups.set(label, { label, national: !!i.batch, members: [] });
      groups.get(label).members.push(i);
    }
    const list = [...groups.values()].sort((a, b) => mode === 'program' ? b.national - a.national : a.label.localeCompare(b.label));
    rows.replaceChildren();
    if (!list.length) rows.append(h('div', { className: 'cal-empty' }, 'Belum ada jadwal magang.'));
    for (const g of list) {
      const caret = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
      caret.setAttribute('viewBox', '0 0 24 24'); caret.setAttribute('class', 'cal-caret'); caret.setAttribute('aria-hidden', 'true');
      caret.innerHTML = '<path d="m9 6 6 6-6 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>';
      const head = h('button', { type: 'button', className: 'cal-group', onclick: () => {
        closed.has(g.label) ? closed.delete(g.label) : closed.add(g.label);
        render();
        [...rows.querySelectorAll('.cal-group')].find(b => b.dataset.key === g.label)?.focus();
      } }, caret, h('b', {}, g.label), g.members.length + ' peserta');
      head.dataset.key = g.label;
      head.setAttribute('aria-expanded', !closed.has(g.label));
      rows.append(h('div', { className: 'cal-row cal-row--group' }, head));
      if (!closed.has(g.label)) rows.append(...g.members.map(memberRow));
    }
    update();
  }

  function update() {
    if (!(view() > 0)) return;
    const a = min + sc.scrollLeft / dw, b = a + view() / dw;
    rangeEl.textContent = my(a) + ' – ' + my(Math.min(b, max) - 1);
    for (const r of rows.children) if (r.intern) r.dataset.off = r.intern.e < a ? 'l' : r.intern.s > b ? 'r' : '';
  }
  function fit(anchor, frac) {
    if (anchor == null) {
      const a = sc.scrollLeft / dw, v = view() / dw;
      anchor = T - min >= a && T - min <= a + v ? T - min : a + v / 2;
      frac = (anchor - a) / v;
    }
    dw = view() / RANGE[range];
    sc.style.setProperty('--dw', dw + 'px');
    document.querySelectorAll('.cal-seg [data-range]').forEach(b => b.setAttribute('aria-pressed', b.dataset.range == range));
    sc.scrollLeft = anchor * dw - view() * frac;
    update();
  }

  document.querySelectorAll('.cal-seg [data-range]').forEach(b => b.onclick = () => { range = b.dataset.range; fit(); });
  document.querySelectorAll('[data-cal-nav]').forEach(b => b.onclick = () => +b.dataset.calNav
    ? sc.scrollBy({ left: b.dataset.calNav * view() * 0.75, behavior: smooth() })
    : sc.scrollTo({ left: (T - min) * dw - view() / 3, behavior: smooth() }));
  if (sel) sel.onchange = render;
  sc.addEventListener('scroll', () => { if (pop.matches(':popover-open')) pop.hidePopover(); update(); });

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
  new ResizeObserver(() => { if (view() > 0) { ready ? fit() : fit(T - min, 1 / 3); ready = true; } }).observe(sc);
})();
</script>
