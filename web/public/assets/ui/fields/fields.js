/* fields: mengganti panel bawaan browser untuk dropdown, saran isian, dan kalender (gaya di fields.css).
   Elemen asli tetap ada dan tetap membawa name/value, jadi form, validasi server, onchange="this.form.submit()"
   dan kode yang menulis el.value tetap jalan. */
(() => {
  const ico = (d, cls = 'fx-ico') => `<svg class="${cls}" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${d}"/></svg>`;
  const CHEV = 'm4 6 4 4 4-4', CHECK = 'm3.5 8.5 3 3 6-7', LEFT = 'M10 4 6 8l4 4', RIGHT = 'm6 4 4 4-4 4',
    CAL = 'M2.5 4.5h11v9h-11zM2.5 7.5h11M5.5 2.5v3M10.5 2.5v3', SEARCH = 'M7 12A5 5 0 1 0 7 2a5 5 0 0 0 0 10zm7 2-3.5-3.5';
  const make = (tag, cls, html) => { const e = document.createElement(tag); if (cls) e.className = cls; if (html) e.innerHTML = html; return e; };
  const esc = s => s.replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const norm = s => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  let uid = 0;

  /* ---------- panel melayang (satu terbuka sekaligus) ---------- */
  let cur = null;
  const zoom = () => parseFloat(getComputedStyle(document.documentElement).getPropertyValue('--db-zoom')) || 1;
  function place() {
    if (!cur) return;
    const { pop, anchor } = cur, z = zoom(), r = anchor.getBoundingClientRect();
    if (!r.width) return close();
    pop.style.minWidth = r.width / z + 'px';
    const h = pop.offsetHeight * z, w = pop.offsetWidth * z, below = innerHeight - r.bottom;
    const up = below < h + 8 && r.top > below;
    pop.classList.toggle('is-up', up);
    pop.style.top = Math.max(8, up ? r.top - h - 4 : r.bottom + 4) / z + 'px';
    pop.style.left = Math.max(8, Math.min(r.left, innerWidth - w - 8)) / z + 'px';
  }
  function open(pop, anchor, onClose) {
    close();
    cur = { pop, anchor, onClose };
    anchor.setAttribute('aria-expanded', 'true');
    document.body.append(pop);
    place();
  }
  function close() {
    if (!cur) return;
    const c = cur; cur = null;
    c.pop.remove();
    c.anchor.setAttribute('aria-expanded', 'false');
    c.onClose?.();
  }
  document.addEventListener('pointerdown', e => { if (cur && !cur.pop.contains(e.target) && !cur.anchor.contains(e.target)) close(); }, true);
  document.addEventListener('scroll', e => { if (cur && !cur.pop.contains(e.target)) place(); }, true);
  addEventListener('resize', close);

  // Kode lain (modal, reset) menulis el.value langsung; tampilan ikut diperbarui
  function watch(el, props, cb) {
    for (const p of props) {
      const d = Object.getOwnPropertyDescriptor(Object.getPrototypeOf(el), p);
      Object.defineProperty(el, p, { configurable: true, get() { return d.get.call(el); }, set(v) { d.set.call(el, v); cb(); } });
    }
    el.form?.addEventListener('reset', () => setTimeout(cb));
  }
  const fire = el => { el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); };
  // label for="..." menunjuk ke kontrol baru agar klik label & pembaca layar tetap benar
  function relabel(src, ctl) {
    const labels = [...(src.labels || [])];
    if (!labels.length) { if (src.getAttribute('aria-label')) ctl.setAttribute('aria-label', src.getAttribute('aria-label')); return; }
    ctl.id = (src.id || 'fx') + '__fx' + (++uid);
    labels.forEach(l => { l.htmlFor = ctl.id; });
  }
  const wrapLike = (src, cls) => {
    const w = make('div', cls + (src.style.width || src.style.minWidth ? ' is-inline' : ''));
    src.before(w);
    return w;
  };

  /* ---------- daftar pilihan dengan navigasi keyboard (dipakai dropdown & saran) ---------- */
  function listbox(onPick) {
    const ul = make('ul', 'fx-list');
    ul.id = 'fx-list-' + (++uid);
    ul.setAttribute('role', 'listbox');
    let items = [], active = -1, owner = null;
    const api = {
      el: ul,
      set(lis, act = 0, ownerEl) {
        owner = ownerEl;
        ul.replaceChildren(...(lis.length ? lis : [make('li', 'fx-empty', 'Tidak ada hasil')]));
        items = lis;
        lis.forEach((li, i) => {
          li.id = ul.id + '-' + i;
          li.setAttribute('role', 'option');
          li.addEventListener('pointerdown', e => e.preventDefault()); // fokus tetap di kolom/tombol
          li.addEventListener('click', () => { if (li.getAttribute('aria-disabled') !== 'true') onPick(li); });
          li.addEventListener('pointermove', () => api.move(i, false));
        });
        api.move(act, true);
      },
      move(i, scroll = true) {
        if (!items.length) return;
        active = Math.max(0, Math.min(items.length - 1, i));
        items.forEach((li, j) => li.classList.toggle('is-active', j === active));
        owner?.setAttribute('aria-activedescendant', items[active].id);
        if (scroll) items[active].scrollIntoView({ block: 'nearest' });
      },
      key(e) {
        const step = { ArrowDown: 1, ArrowUp: -1, PageDown: 8, PageUp: -8 }[e.key];
        if (step) { e.preventDefault(); api.move(active + step); return true; }
        if (e.key === 'Home' || e.key === 'End') { e.preventDefault(); api.move(e.key === 'Home' ? 0 : items.length - 1); return true; }
        if (e.key === 'Enter' && items[active]) { e.preventDefault(); items[active].click(); return true; }
        return false;
      },
    };
    return api;
  }

  /* ---------- dropdown: <select class="db-select"> ---------- */
  function enhanceSelect(sel) {
    if (sel.multiple || sel.dataset.fx) return;
    sel.dataset.fx = '1';
    const wrap = wrapLike(sel, 'fx-sel');
    const btn = make('button', 'db-select fx-sel__btn', `<span></span>${ico(CHEV)}`);
    btn.type = 'button';
    btn.style.cssText = sel.style.cssText;
    btn.setAttribute('aria-haspopup', 'listbox');
    btn.setAttribute('aria-expanded', 'false');
    relabel(sel, btn);
    wrap.append(btn, sel);
    sel.classList.add('fx-vh');
    sel.tabIndex = -1;
    sel.setAttribute('aria-hidden', 'true');

    const render = () => {
      const o = sel.options[sel.selectedIndex];
      btn.firstChild.textContent = o ? o.textContent.trim() : '';
      btn.classList.toggle('is-placeholder', !o || o.value === '');
      btn.disabled = sel.disabled;
    };
    render();
    sel.addEventListener('change', render);
    watch(sel, ['value', 'selectedIndex'], render);

    const lb = listbox(li => {
      sel.selectedIndex = +li.dataset.i;
      close();
      btn.focus();
      fire(sel);
    });
    function show() {
      const pop = make('div', 'fx-pop');
      let search = null;
      if (sel.options.length > 8) {
        const bar = make('div', 'fx-pop__search', ico(SEARCH));
        search = make('input');
        search.type = 'text';
        search.placeholder = 'Cari…';
        search.setAttribute('aria-controls', lb.el.id);
        search.setAttribute('aria-label', 'Cari pilihan');
        bar.append(search);
        pop.append(bar);
        search.addEventListener('input', () => build(search.value));
        search.addEventListener('keydown', e => { if (!lb.key(e) && e.key === 'Escape') { close(); btn.focus(); } if (e.key === 'Tab') close(); });
      }
      pop.append(lb.el);
      const build = (q = '') => {
        const n = norm(q), lis = [];
        let act = 0;
        [...sel.options].forEach((o, i) => {
          if (o.hidden || (n && !norm(o.textContent).includes(n))) return;
          const li = make('li', 'fx-opt', `<span class="fx-opt__text"><span></span></span>${ico(CHECK)}`);
          li.querySelector('span span').textContent = o.textContent.trim() || '—';
          li.dataset.i = i;
          li.setAttribute('aria-selected', String(i === sel.selectedIndex));
          if (o.disabled) li.setAttribute('aria-disabled', 'true');
          if (i === sel.selectedIndex) act = lis.length;
          lis.push(li);
        });
        lb.set(lis, act, search || btn);
        place();
      };
      btn.setAttribute('aria-controls', lb.el.id);
      open(pop, btn, () => btn.removeAttribute('aria-activedescendant'));
      build();
      search?.focus();
    }
    btn.addEventListener('click', () => (cur?.anchor === btn ? close() : show()));
    btn.addEventListener('keydown', e => {
      const isOpen = cur?.anchor === btn;
      if (!isOpen && ['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) { e.preventDefault(); show(); return; }
      if (!isOpen) return;
      if (e.key === ' ') { e.preventDefault(); lb.key({ key: 'Enter', preventDefault() {} }); return; }
      if (e.key === 'Escape' || e.key === 'Tab') { close(); return; }
      lb.key(e);
    });
  }

  /* ---------- saran isian: <input data-suggest="url.json" data-suggest-extra='["nama",...]'> ---------- */
  const sources = {};
  function enhanceSuggest(inp) {
    if (inp.dataset.fx) return;
    inp.dataset.fx = '1';
    inp.setAttribute('role', 'combobox');
    inp.setAttribute('aria-autocomplete', 'list');
    inp.setAttribute('aria-expanded', 'false');
    let rows = null;
    // Baris dataset: "nama" atau ["nama", "singkatan", "kota"]; nama yang sudah ada di master BPS ikut disarankan
    const ready = () => rows ??= (sources[inp.dataset.suggest] ??= fetch(inp.dataset.suggest).then(r => r.json()).catch(() => []))
      .then(list => {
        const seen = new Set(), out = [];
        const add = (name, short = '', sub = '') => {
          const k = norm(name);
          if (k && !seen.has(k)) { seen.add(k); out.push({ name, short, sub, k, key: k + ' ' + norm(short) }); }
        };
        JSON.parse(inp.dataset.suggestExtra || '[]').forEach(n => add(n, '', 'Sudah terdaftar di BPS'));
        list.forEach(r => (Array.isArray(r) ? add(...r) : add(r)));
        return out;
      });
    const lb = listbox(li => {
      inp.value = li.dataset.v;
      close();
      fire(inp);
    });
    inp.addEventListener('focus', ready);
    inp.addEventListener('blur', () => { if (cur?.anchor === inp) close(); });
    inp.addEventListener('keydown', e => {
      if (cur?.anchor !== inp) { if (e.key === 'ArrowDown') { e.preventDefault(); update(); } return; }
      if (e.key === 'Escape') { e.preventDefault(); close(); return; }
      lb.key(e);
    });
    inp.addEventListener('input', e => { if (e.isTrusted) update(); });

    async function update() {
      const q = inp.value.trim(), nq = norm(q), all = await ready();
      if (nq.length < 2 || q !== inp.value.trim()) { if (nq.length < 2) close(); return; }
      const toks = nq.split(' ');
      const hits = all
        .filter(r => toks.every(t => r.key.includes(t)))
        .map(r => ({ r, s: r.k.startsWith(nq) ? 0 : (' ' + r.key).includes(' ' + toks[0]) ? 1 : 2 }))
        .sort((a, b) => a.s - b.s || a.r.name.length - b.r.name.length)
        .slice(0, 8);
      const hl = new RegExp('(' + toks.map(t => t.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')).join('|') + ')', 'gi');
      const mark = s => s.split(hl).map((p, i) => (i % 2 ? `<mark>${esc(p)}</mark>` : esc(p))).join('');
      const lis = hits.map(({ r }) => {
        const sub = [r.short, r.sub].filter(Boolean).join(' · ');
        const li = make('li', 'fx-opt', `<span class="fx-opt__text"><span>${mark(r.name)}</span>${sub ? `<span class="fx-opt__sub">${esc(sub)}</span>` : ''}</span>`);
        li.dataset.v = r.name;
        return li;
      });
      if (!all.some(r => r.k === nq)) {
        const li = make('li', 'fx-opt fx-opt--free', `<span class="fx-opt__text"><span>Gunakan “${esc(q)}”</span><span class="fx-opt__sub">Tidak ada di daftar, tulis manual</span></span>`);
        li.dataset.v = q;
        lis.push(li);
      }
      if (cur?.anchor !== inp) {
        const pop = make('div', 'fx-pop');
        pop.append(lb.el);
        inp.setAttribute('aria-controls', lb.el.id);
        open(pop, inp, () => inp.removeAttribute('aria-activedescendant'));
      }
      lb.set(lis, 0, inp);
      place();
    }
  }

  /* ---------- kalender: <input type="date"> ---------- */
  const MONTHS = [...Array(12)].map((_, m) => new Date(2020, m, 1).toLocaleDateString('id-ID', { month: 'long' }));
  const SHORT = d => d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  const LONG = d => d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const parse = s => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? new Date(+m[1], m[2] - 1, +m[3]) : null; };
  const addDays = (d, n) => new Date(d.getFullYear(), d.getMonth(), d.getDate() + n);
  const addMonths = (d, n) => { const t = new Date(d.getFullYear(), d.getMonth() + n, 1); return new Date(t.getFullYear(), t.getMonth(), Math.min(d.getDate(), new Date(t.getFullYear(), t.getMonth() + 1, 0).getDate())); };

  function enhanceDate(src) {
    if (src.dataset.fx) return;
    src.dataset.fx = '1';
    const wrap = wrapLike(src, 'fx-date');
    const show = make('input', src.className + ' fx-date__input');
    show.type = 'text';
    show.style.cssText = src.style.cssText;
    show.required = src.required;
    show.disabled = src.disabled;
    show.placeholder = 'Pilih tanggal';
    show.autocomplete = 'off';
    show.setAttribute('inputmode', 'none');
    show.setAttribute('aria-haspopup', 'dialog');
    show.setAttribute('aria-expanded', 'false');
    relabel(src, show);
    src.type = 'hidden'; // nilai YYYY-MM-DD tetap dikirim lewat elemen asli
    wrap.append(show, src);
    wrap.insertAdjacentHTML('beforeend', ico(CAL));

    const render = () => { const d = parse(src.value); show.value = d ? SHORT(d) : ''; show.title = d ? LONG(d) : ''; };
    render();
    watch(src, ['value'], render);
    const pick = d => { src.value = d ? iso(d) : ''; close(); show.focus(); fire(src); };
    const inRange = d => (!src.min || iso(d) >= src.min) && (!src.max || iso(d) <= src.max);

    show.addEventListener('beforeinput', e => e.preventDefault());
    show.addEventListener('click', () => (cur?.anchor === show ? close() : openCal()));
    show.addEventListener('keydown', e => {
      if (['Enter', ' ', 'ArrowDown'].includes(e.key)) { e.preventDefault(); openCal(); }
      else if ((e.key === 'Backspace' || e.key === 'Delete') && src.value) { e.preventDefault(); src.value = ''; fire(src); }
      else if (e.key === 'Escape') close();
    });

    function openCal() {
      const today = new Date(), sel = parse(src.value);
      let focus = sel || (inRange(today) ? today : parse(src.min) || parse(src.max) || today), mode = 'days';
      const pop = make('div', 'fx-pop fx-cal');
      pop.setAttribute('role', 'dialog');
      pop.setAttribute('aria-label', 'Pilih tanggal');
      pop.innerHTML = `<div class="ui-cal__head">
          <button type="button" class="fx-cal__title" aria-live="polite"></button><span class="ui-spacer"></span>
          <button type="button" class="ui-cal__nav" data-step="-1">${ico(LEFT, 'ui-icon')}</button>
          <button type="button" class="ui-cal__nav" data-step="1">${ico(RIGHT, 'ui-icon')}</button>
        </div><div class="fx-cal__body"></div>
        <div class="fx-cal__foot"><button type="button" class="db-btn db-btn--sm" data-act="clear">Hapus</button><button type="button" class="db-btn db-btn--sm" data-act="today">Hari ini</button></div>`;
      const title = pop.querySelector('.fx-cal__title'), body = pop.querySelector('.fx-cal__body');
      const [prev, next] = pop.querySelectorAll('.ui-cal__nav');

      function draw(moveFocus) {
        const y = focus.getFullYear(), m = focus.getMonth();
        title.innerHTML = mode === 'days' ? `${MONTHS[m]} <span>${y}</span>${ico(CHEV)}` : `${y}${ico(CHEV)}`;
        title.setAttribute('aria-label', mode === 'days' ? `Pilih bulan dan tahun, sekarang ${MONTHS[m]} ${y}` : `Kembali ke tanggal, tahun ${y}`);
        prev.setAttribute('aria-label', mode === 'days' ? 'Bulan sebelumnya' : 'Tahun sebelumnya');
        next.setAttribute('aria-label', mode === 'days' ? 'Bulan berikutnya' : 'Tahun berikutnya');
        if (mode === 'months') {
          body.innerHTML = `<div class="fx-cal__months">${MONTHS.map((n, i) =>
            `<button type="button" data-m="${i}" class="${sel && sel.getFullYear() === y && sel.getMonth() === i ? 'is-sel' : ''}" tabindex="${i === m ? 0 : -1}">${n.slice(0, 3)}</button>`).join('')}</div>`;
          place();
          if (moveFocus) body.querySelector(`[data-m="${m}"]`).focus({ preventScroll: true });
          return;
        }
        const first = new Date(y, m, 1), start = addDays(first, -((first.getDay() + 6) % 7)); // minggu mulai Senin
        let cells = '';
        for (let i = 0; i < 42; i++) {
          const d = addDays(start, i), k = iso(d), cls = ['ui-cal__d'];
          if (d.getMonth() !== m) cls.push('is-out');
          if (k === iso(today)) cls.push('is-today');
          if (sel && k === iso(sel)) cls.push('is-sel');
          cells += `<button type="button" class="${cls.join(' ')}" data-d="${k}" tabindex="${k === iso(focus) ? 0 : -1}" aria-label="${LONG(d)}"${sel && k === iso(sel) ? ' aria-pressed="true"' : ''}${inRange(d) ? '' : ' disabled'}><b>${d.getDate()}</b></button>`;
        }
        body.innerHTML = `<div class="ui-cal__dow" aria-hidden="true">${['Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb', 'Mg'].map(d => `<span>${d}</span>`).join('')}</div><div class="ui-cal__days">${cells}</div>`;
        place();
        if (moveFocus) body.querySelector(`[data-d="${iso(focus)}"]`)?.focus({ preventScroll: true });
      }

      title.addEventListener('click', () => { mode = mode === 'days' ? 'months' : 'days'; draw(true); });
      [prev, next].forEach(b => b.addEventListener('click', () => {
        focus = addMonths(focus, +b.dataset.step * (mode === 'days' ? 1 : 12));
        draw(false);
      }));
      body.addEventListener('click', e => {
        const b = e.target.closest('button');
        if (!b || b.disabled) return;
        if (b.dataset.d) pick(parse(b.dataset.d));
        else { focus = new Date(focus.getFullYear(), +b.dataset.m, 1); mode = 'days'; draw(true); }
      });
      pop.querySelector('[data-act="clear"]').addEventListener('click', () => pick(null));
      pop.querySelector('[data-act="today"]').addEventListener('click', () => { if (inRange(today)) pick(today); else { focus = today; mode = 'days'; draw(true); } });
      pop.addEventListener('keydown', e => {
        if (e.key === 'Escape') { e.preventDefault(); close(); show.focus(); return; }
        if (!e.target.closest('.fx-cal__body')) return;
        const days = mode === 'days';
        const moves = days
          ? { ArrowLeft: d => addDays(d, -1), ArrowRight: d => addDays(d, 1), ArrowUp: d => addDays(d, -7), ArrowDown: d => addDays(d, 7),
              Home: d => addDays(d, -((d.getDay() + 6) % 7)), End: d => addDays(d, 6 - ((d.getDay() + 6) % 7)),
              PageUp: d => addMonths(d, e.shiftKey ? -12 : -1), PageDown: d => addMonths(d, e.shiftKey ? 12 : 1) }
          : { ArrowLeft: d => addMonths(d, -1), ArrowRight: d => addMonths(d, 1), ArrowUp: d => addMonths(d, -3), ArrowDown: d => addMonths(d, 3),
              PageUp: d => addMonths(d, -12), PageDown: d => addMonths(d, 12) };
        if (!moves[e.key]) return;
        e.preventDefault();
        focus = moves[e.key](focus);
        draw(true);
      });
      // Tab keluar dari kalender menutupnya (klik di luar ditangani pointerdown global)
      pop.addEventListener('focusout', e => { if (e.relatedTarget && !pop.contains(e.relatedTarget) && e.relatedTarget !== show) close(); });

      open(pop, show);
      draw(true);
    }
  }

  function enhanceRoot(root) {
    const scope = root && typeof root.querySelectorAll === 'function' ? root : document;
    scope.querySelectorAll('select.db-select:not([data-fx-done])').forEach(el => {
      el.setAttribute('data-fx-done', '1');
      enhanceSelect(el);
    });
    scope.querySelectorAll('input[data-suggest]:not([data-fx-done])').forEach(el => {
      el.setAttribute('data-fx-done', '1');
      enhanceSuggest(el);
    });
    scope.querySelectorAll('input[type="date"]:not([data-fx-done])').forEach(el => {
      el.setAttribute('data-fx-done', '1');
      enhanceDate(el);
    });
  }

  window.prismaEnhanceFields = enhanceRoot;
  enhanceRoot(document);
})();
