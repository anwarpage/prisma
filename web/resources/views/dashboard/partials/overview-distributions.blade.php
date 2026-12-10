{{-- Diagram Sebaran Asal Institusi & Program Studi (2 Kartu Mandiri, Icon Filter Popover & Icon Unduh PNG/JPG) --}}
<style>
  /* Grid 2 kartu selalu sama tinggi agar estetis dan sejajar */
  #distAnalyticsSection {
    align-items: stretch;
  }

  /* Kartu diagram: overflow visible agar popover filter & unduh tidak terpotong */
  .dist-card {
    position: relative;
    display: flex;
    flex-direction: column;
    height: 100%;
    min-width: 0;
    overflow: visible;
  }
  .dist-card.has-popover {
    z-index: 25;
  }

  .dist-card__head {
    padding: 14px 18px;
    border-bottom: 1px solid var(--u-line-soft);
    border-radius: 12px 12px 0 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
  }
  .dist-card__lead {
    min-width: 0;
    flex: 1;
  }
  .dist-card__title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 0;
  }
  .dist-card__dot {
    width: 8px;
    height: 8px;
    border-radius: 2px;
    flex-shrink: 0;
  }
  .dist-card__dot--inst { background: var(--bps-blue); }
  .dist-card__dot--major { background: var(--bps-green); }
  :root[data-theme="dark"] .dist-card__dot--inst { background: #38a3f1; }

  .dist-card__sub {
    margin-top: 2px;
    font-size: 12px;
    color: var(--u-muted);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* 2 Tombol Icon Ringkas di Kanan Header (Corong Filter + Unduh) */
  .dist-actions {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }
  .dist-pop-wrap {
    position: relative;
  }
  .dist-act-btn {
    position: relative;
    width: 32px;
    height: 32px;
    padding: 0;
    border-radius: 8px;
    border: 1px solid var(--u-line);
    background: var(--p-surface);
    color: var(--u-muted);
    display: inline-grid;
    place-items: center;
    cursor: pointer;
    transition: background 120ms var(--ease), color 120ms var(--ease), border-color 120ms var(--ease), transform 120ms var(--ease);
  }
  .dist-act-btn svg {
    width: 15px;
    height: 15px;
    display: block;
  }
  .dist-act-btn:not(:disabled):hover {
    background: var(--u-fill);
    border-color: var(--u-line-2);
    color: var(--p-heading);
    transform: translateY(-1px);
  }
  .dist-act-btn:not(:disabled):active {
    transform: scale(0.95);
  }
  .dist-act-btn[aria-expanded="true"] {
    background: color-mix(in oklab, var(--p-accent) 10%, var(--p-surface));
    border-color: color-mix(in oklab, var(--p-accent) 42%, var(--u-line));
    color: var(--p-accent);
  }
  .dist-act-btn.is-filtered {
    color: var(--p-accent);
    border-color: color-mix(in oklab, var(--p-accent) 38%, var(--u-line));
    background: color-mix(in oklab, var(--p-accent) 7%, var(--p-surface));
  }
  .dist-act-btn.is-filtered::after {
    content: "";
    position: absolute;
    top: 5px;
    right: 5px;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--p-accent);
    box-shadow: 0 0 0 1.5px var(--p-surface);
  }
  .dist-act-btn:disabled {
    opacity: 0.4;
    cursor: not-allowed;
  }

  /* Popover Mengambang (Filter & Unduh) */
  .dist-pop {
    position: absolute;
    top: calc(100% + 8px);
    right: 0;
    z-index: 40;
    background: var(--p-surface);
    border: 1px solid var(--u-line);
    border-radius: 11px;
    box-shadow: var(--db-popover-shadow);
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transform: translateY(-4px);
    transition: opacity 130ms var(--ease), transform 130ms var(--ease), visibility 130ms var(--ease);
  }
  .dist-pop.is-open {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transform: translateY(0);
  }

  /* Popover Filter (Corong) — self-contained tanpa native datepicker melayang */
  .dist-pop--filter {
    width: 332px;
    max-width: calc(100vw - 32px);
    overflow: hidden;
  }
  .dist-pop__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 15px;
    border-bottom: 1px solid var(--u-line-soft);
  }
  .dist-pop__title {
    font-size: 13px;
    font-weight: 600;
    color: var(--p-heading);
    letter-spacing: -0.01em;
  }
  .dist-pop__reset {
    border: 0;
    background: transparent;
    padding: 4px 7px;
    border-radius: 6px;
    font: 500 11.5px/1 var(--font-text);
    color: var(--p-accent);
    cursor: pointer;
    transition: background 120ms var(--ease), opacity 120ms var(--ease);
  }
  .dist-pop__reset:hover:not(:disabled) {
    background: color-mix(in oklab, var(--p-accent) 10%, transparent);
  }
  .dist-pop__reset:disabled {
    opacity: 0.35;
    cursor: default;
  }

  .dist-pop__body {
    padding: 14px 15px;
    display: grid;
    gap: 14px;
    max-height: min(74dvh, 520px);
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: thin;
    scrollbar-color: var(--u-line-2) transparent;
  }
  .dist-field {
    display: grid;
    gap: 6px;
  }
  .dist-field__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .dist-field__label {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.03em;
    text-transform: uppercase;
    color: var(--u-muted);
  }
  .dist-field__hint {
    font-size: 11px;
    color: var(--u-faint);
    line-height: 1.35;
  }

  /* Segmented Control Pilled Track (3-col & 2-col) */
  .dist-seg {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 3px;
    padding: 3px;
    border-radius: 9px;
    background: var(--u-fill-2);
    border: 1px solid var(--u-line-soft);
  }
  .dist-seg--2 {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .dist-seg button {
    height: 28px;
    padding: 0 8px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--u-muted);
    font: 500 12px/1 var(--font-text);
    cursor: pointer;
    white-space: nowrap;
    transition: background 130ms var(--ease), color 130ms var(--ease), box-shadow 130ms var(--ease);
  }
  .dist-seg button:hover { color: var(--u-ink); }
  .dist-seg button[aria-pressed="true"] {
    background: var(--p-surface);
    color: var(--p-heading);
    font-weight: 600;
    box-shadow: 0 1px 2px rgb(15 23 42 / 0.08), 0 0 0 1px var(--u-line);
  }
  :root[data-theme="dark"] .dist-seg button[aria-pressed="true"] {
    color: var(--p-accent);
    box-shadow: 0 1px 3px rgb(0 0 0 / 0.35), 0 0 0 1px var(--u-line-2);
  }

  /* Pilihan Tahun Berbentuk Grid Pill */
  .dist-year-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 6px;
  }
  .dist-year-pill {
    height: 32px;
    border-radius: 8px;
    border: 1px solid var(--u-line);
    background: var(--p-surface);
    color: var(--u-ink);
    font: 500 12.5px/1 var(--font-text);
    font-variant-numeric: tabular-nums;
    cursor: pointer;
    transition: background 120ms var(--ease), border-color 120ms var(--ease), color 120ms var(--ease);
  }
  .dist-year-pill:hover {
    background: var(--u-fill);
    border-color: var(--u-line-2);
  }
  .dist-year-pill[aria-pressed="true"] {
    background: var(--p-accent);
    border-color: var(--p-accent);
    color: var(--p-accent-ink);
    font-weight: 600;
  }

  /* Pemilih Rentang Tanggal Terpadu (Inline Mini Calendar) */
  .dist-range-box {
    display: grid;
    gap: 9px;
  }
  .dist-range-cards {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
    align-items: center;
    gap: 6px;
  }
  .dist-range-arrow {
    font-size: 12px;
    color: var(--u-faint);
    user-select: none;
  }
  .dist-range-btn {
    padding: 7px 10px;
    border-radius: 8px;
    border: 1px solid var(--u-line);
    background: var(--u-fill);
    text-align: left;
    display: grid;
    gap: 2px;
    cursor: pointer;
    min-width: 0;
    transition: border-color 120ms var(--ease), background 120ms var(--ease), box-shadow 120ms var(--ease);
  }
  .dist-range-btn:hover {
    border-color: var(--u-line-2);
    background: var(--p-surface);
  }
  .dist-range-btn.is-active {
    background: var(--p-surface);
    border-color: var(--p-accent);
    box-shadow: 0 0 0 2px color-mix(in oklab, var(--p-accent) 16%, transparent);
  }
  .dist-range-btn__k {
    font-size: 10px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--u-muted);
  }
  .dist-range-btn__v {
    font-size: 12px;
    font-weight: 600;
    font-variant-numeric: tabular-nums;
    color: var(--p-heading);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  /* Preset Periode Laporan BPS (Triwulan / Semester) */
  .dist-presets {
    display: flex;
    flex-wrap: wrap;
    gap: 5px;
  }
  .dist-preset-btn {
    height: 24px;
    padding: 0 8px;
    border-radius: 6px;
    border: 1px solid var(--u-line);
    background: var(--p-surface);
    color: var(--u-muted);
    font: 500 11px/1 var(--font-text);
    cursor: pointer;
    transition: background 120ms var(--ease), color 120ms var(--ease), border-color 120ms var(--ease);
  }
  .dist-preset-btn:hover {
    background: var(--u-fill);
    border-color: var(--u-line-2);
    color: var(--p-heading);
  }
  .dist-preset-btn.is-active {
    background: color-mix(in oklab, var(--p-accent) 11%, var(--p-surface));
    border-color: color-mix(in oklab, var(--p-accent) 36%, var(--u-line));
    color: var(--p-accent);
    font-weight: 600;
  }

  /* Kalender Mini Inline */
  .dist-cal {
    padding: 10px;
    border-radius: 9px;
    border: 1px solid var(--u-line);
    background: var(--u-fill);
    display: grid;
    gap: 8px;
  }
  .dist-cal__nav {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
  }
  .dist-cal__nav-btn {
    width: 26px;
    height: 26px;
    padding: 0;
    border-radius: 6px;
    border: 1px solid var(--u-line);
    background: var(--p-surface);
    color: var(--u-muted);
    font: 500 14px/1 var(--font-text);
    display: inline-grid;
    place-items: center;
    cursor: pointer;
    flex-shrink: 0;
    transition: background 120ms var(--ease), color 120ms var(--ease);
  }
  .dist-cal__nav-btn:hover {
    background: var(--u-fill-2);
    color: var(--p-heading);
  }
  .dist-cal__pickers {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    min-width: 0;
  }
  .dist-cal__select {
    height: 26px;
    padding: 0 6px;
    border-radius: 6px;
    border: 1px solid var(--u-line);
    background: var(--p-surface);
    color: var(--p-heading);
    font: 600 11.5px/1 var(--font-text);
    font-variant-numeric: tabular-nums;
    cursor: pointer;
    outline: none;
  }
  .dist-cal__select:focus-visible {
    border-color: var(--p-accent);
  }
  .dist-cal__dow,
  .dist-cal__days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 2px 0;
  }
  .dist-cal__dow span {
    text-align: center;
    font-size: 10px;
    font-weight: 600;
    color: var(--u-faint);
    padding: 2px 0;
  }
  .dist-cal__day {
    height: 28px;
    padding: 0;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--u-ink);
    font: 500 11.5px/1 var(--font-text);
    font-variant-numeric: tabular-nums;
    cursor: pointer;
    position: relative;
    transition: background 100ms var(--ease), color 100ms var(--ease);
  }
  .dist-cal__day:hover:not(.is-edge) {
    background: var(--u-fill-2);
  }
  .dist-cal__day.is-out {
    color: var(--u-faint);
    opacity: 0.55;
  }
  .dist-cal__day.is-today:not(.is-edge) {
    box-shadow: inset 0 0 0 1px var(--p-accent);
    color: var(--p-accent);
    font-weight: 600;
  }
  .dist-cal__day.is-in-range {
    background: color-mix(in oklab, var(--p-accent) 13%, var(--p-surface));
    color: var(--p-heading);
    border-radius: 0;
  }
  .dist-cal__day.is-edge {
    background: var(--p-accent);
    color: var(--p-accent-ink);
    font-weight: 600;
  }
  .dist-cal__day.is-start:not(.is-end) {
    border-radius: 6px 0 0 6px;
  }
  .dist-cal__day.is-end:not(.is-start) {
    border-radius: 0 6px 6px 0;
  }
  .dist-cal__day.is-start.is-end {
    border-radius: 6px;
  }

  .dist-divider {
    height: 1px;
    background: var(--u-line-soft);
    margin: 0 -15px;
  }
  .dist-is-hidden { display: none !important; }

  .dist-pop__foot {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 10px 14px;
    border-top: 1px solid var(--u-line-soft);
    background: var(--u-fill);
  }
  .dist-sync-btn {
    border: 0;
    background: transparent;
    padding: 4px 6px;
    margin-left: -6px;
    border-radius: 6px;
    font: 500 11.5px/1 var(--font-text);
    color: var(--u-muted);
    cursor: pointer;
    transition: background 120ms var(--ease), color 120ms var(--ease);
  }
  .dist-sync-btn:hover {
    background: var(--u-fill-2);
    color: var(--p-heading);
  }

  /* Popover Unduh (PNG / JPG) */
  .dist-pop--export {
    width: 218px;
    max-width: calc(100vw - 32px);
    padding: 5px;
    display: grid;
    gap: 2px;
  }
  .dist-exp-item {
    width: 100%;
    padding: 8px 10px;
    border: 0;
    border-radius: 7px;
    background: transparent;
    color: var(--u-ink);
    text-align: left;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    cursor: pointer;
    transition: background 120ms var(--ease);
  }
  .dist-exp-item:hover { background: var(--u-fill); }
  .dist-exp-item:active { transform: scale(0.99); }
  .dist-exp-item__text {
    display: grid;
    gap: 1px;
    min-width: 0;
  }
  .dist-exp-item__name {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--p-heading);
    line-height: 1.25;
  }
  .dist-exp-item__desc {
    font-size: 11px;
    color: var(--u-muted);
    line-height: 1.25;
  }
  .dist-exp-item__tag {
    flex-shrink: 0;
    padding: 2px 6px;
    border-radius: 5px;
    background: var(--u-fill-2);
    border: 1px solid var(--u-line-soft);
    font-family: var(--font-mono);
    font-size: 10.5px;
    font-weight: 600;
    color: var(--u-muted);
  }
  .dist-exp-item:hover .dist-exp-item__tag {
    color: var(--p-accent);
    border-color: color-mix(in oklab, var(--p-accent) 28%, transparent);
    background: color-mix(in oklab, var(--p-accent) 8%, var(--p-surface));
  }

  /* Area plot diagram batang horizontal — scrollbar vertikal diletakkan di tepi luar kartu, tanpa scrollbar horizontal */
  .dist-body {
    padding: 0;
    position: relative;
    flex: 1;
    display: flex;
    flex-direction: column;
    min-width: 0;
  }
  .dist-scroll {
    flex: 1;
    max-height: 360px;
    overflow-y: auto;
    overflow-x: hidden;
    padding: 16px 20px 14px 16px;
    scrollbar-width: thin;
    scrollbar-color: var(--u-line-2) transparent;
  }
  .dist-scroll::-webkit-scrollbar {
    width: 6px;
  }
  .dist-scroll::-webkit-scrollbar-track {
    background: transparent;
  }
  .dist-scroll::-webkit-scrollbar-thumb {
    background: var(--u-line-2);
    border-radius: 999px;
  }
  .dist-scroll::-webkit-scrollbar-thumb:hover {
    background: var(--u-muted);
  }

  .dist-chart {
    --dist-bar: var(--bps-blue);
    --dist-bar-hover: var(--bps-navy);
    --dist-label-w: 164px;
    --dist-val-w: 84px;
    --dist-col-gap: 12px;
    --dist-row-px: 6px;
    position: relative;
    display: grid;
    gap: 0;
    min-width: 0;
  }
  .dist-chart--major {
    --dist-bar: #55a630;
    --dist-bar-hover: #3f8420;
  }
  :root[data-theme="dark"] .dist-chart {
    --dist-bar: #2889d6;
    --dist-bar-hover: #4ba4ea;
  }
  :root[data-theme="dark"] .dist-chart--major {
    --dist-bar: #63b43e;
    --dist-bar-hover: #7cc958;
  }

  .dist-plot {
    position: relative;
    display: grid;
    gap: 8px;
    padding: 2px 0 8px;
    min-width: 0;
  }

  .dist-gridlines {
    position: absolute;
    top: 0;
    bottom: 0;
    left: calc(var(--dist-row-px) + var(--dist-label-w) + var(--dist-col-gap));
    right: calc(var(--dist-row-px) + var(--dist-val-w) + var(--dist-col-gap));
    pointer-events: none;
  }
  .dist-gridline {
    position: absolute;
    top: 0;
    bottom: 0;
    border-left: 1px dashed var(--u-line);
  }
  .dist-gridline--zero {
    border-left: 1px solid var(--u-line-2);
  }

  .dist-row {
    position: relative;
    z-index: 1;
    display: grid;
    grid-template-columns: var(--dist-label-w) minmax(0, 1fr) var(--dist-val-w);
    align-items: center;
    gap: var(--dist-col-gap);
    min-height: 30px;
    padding: 3px var(--dist-row-px);
    margin: 0;
    border-radius: 6px;
    box-sizing: border-box;
    transition: background 120ms var(--ease);
  }
  .dist-row:hover {
    background: color-mix(in oklab, var(--u-fill) 85%, transparent);
  }

  .dist-row__label {
    font-size: 12.5px;
    font-weight: 500;
    line-height: 1.3;
    color: var(--u-ink);
    text-align: right;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    word-break: break-word;
  }
  .dist-row--other .dist-row__label {
    color: var(--u-muted);
    font-style: italic;
  }

  .dist-row__track {
    position: relative;
    height: 22px;
    display: flex;
    align-items: center;
    min-width: 0;
  }
  .dist-row__bar {
    height: 20px;
    min-width: 4px;
    border-radius: 0 5px 5px 0;
    background: var(--dist-bar);
    transition: width 240ms var(--ease), background 120ms var(--ease);
  }
  .dist-row:hover .dist-row__bar {
    background: var(--dist-bar-hover);
  }
  .dist-row--other .dist-row__bar {
    background: var(--u-faint);
  }
  .dist-row--other:hover .dist-row__bar {
    background: var(--u-muted);
  }

  .dist-row__val {
    font-size: 12px;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
    color: var(--u-muted);
    display: flex;
    align-items: baseline;
    gap: 4px;
    min-width: 0;
  }
  .dist-row__val strong {
    font-weight: 600;
    color: var(--p-heading);
    font-size: 12.5px;
  }

  /* Sumbu X di bawah batang */
  .dist-axis {
    position: relative;
    margin-left: calc(var(--dist-row-px) + var(--dist-label-w) + var(--dist-col-gap));
    margin-right: calc(var(--dist-row-px) + var(--dist-val-w) + var(--dist-col-gap));
    height: 24px;
    border-top: 1px solid var(--u-line-2);
  }
  .dist-axis__tick {
    position: absolute;
    top: 4px;
    transform: translateX(-50%);
    font-size: 11px;
    color: var(--u-faint);
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .dist-axis__tick:first-child { transform: translateX(0); }
  .dist-axis__tick:last-child { transform: translateX(-100%); }

  .dist-foot {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 6px 12px;
    padding: 9px 18px;
    border-top: 1px solid var(--u-line-soft);
    border-radius: 0 0 12px 12px;
    background: var(--u-fill);
    font-size: 11.5px;
    color: var(--u-muted);
  }
  .dist-foot__axis-note {
    font-size: 11px;
    color: var(--u-faint);
  }

  .dist-empty {
    padding: 36px 16px;
    text-align: center;
    color: var(--u-muted);
    font-size: 13px;
  }

  /* Tooltip melayang ringan */
  .dist-tip {
    position: fixed;
    z-index: 90;
    pointer-events: none;
    max-width: 280px;
    padding: 9px 12px;
    border-radius: 8px;
    background: var(--p-surface);
    border: 1px solid var(--u-line);
    box-shadow: var(--db-popover-shadow);
    font-size: 12px;
    color: var(--u-ink);
    opacity: 0;
    transform: translateY(3px);
    transition: opacity 110ms var(--ease), transform 110ms var(--ease);
  }
  .dist-tip.is-show {
    opacity: 1;
    transform: translateY(0);
  }
  .dist-tip__name {
    font-weight: 600;
    color: var(--p-heading);
    line-height: 1.35;
    margin-bottom: 4px;
  }
  .dist-tip__stat {
    font-size: 12px;
    font-weight: 500;
    color: var(--u-ink);
    font-variant-numeric: tabular-nums;
  }
  .dist-tip__sub {
    margin-top: 3px;
    font-size: 11px;
    color: var(--u-muted);
  }

  :is(.dist-act-btn, .dist-seg button, .dist-year-pill, .dist-range-btn, .dist-preset-btn, .dist-cal__nav-btn, .dist-cal__day, .dist-exp-item, .dist-pop__reset, .dist-sync-btn):focus-visible {
    outline: 2px solid var(--p-accent);
    outline-offset: -2px;
  }

  @media (prefers-reduced-motion: reduce) {
    .dist-act-btn, .dist-pop, .dist-row__bar, .dist-tip { transition: none; }
  }
  @media (max-width: 640px) {
    .dist-card__head { padding: 12px 14px; }
    .dist-scroll { padding: 14px 16px 12px 12px; }
    .dist-foot { padding: 8px 14px; }
    .dist-chart {
      --dist-label-w: 112px;
      --dist-val-w: 70px;
      --dist-col-gap: 8px;
      --dist-row-px: 4px;
    }
  }
</style>

@php
  $distChartCards = [
      [
          'key' => 'institution',
          'cardId' => 'distCardInst',
          'title' => 'Sebaran Asal Institusi',
          'dotClass' => 'dist-card__dot--inst',
          'ariaChart' => 'Diagram batang horizontal sebaran asal institusi peserta magang',
      ],
      [
          'key' => 'major',
          'cardId' => 'distCardMajor',
          'title' => 'Sebaran Program Studi',
          'dotClass' => 'dist-card__dot--major',
          'ariaChart' => 'Diagram batang horizontal sebaran program studi peserta magang',
      ],
  ];
@endphp

<section id="distAnalyticsSection" class="db-grid-2" aria-label="Diagram sebaran institusi dan program studi">
  @foreach ($distChartCards as $card)
    @php $ck = $card['key']; @endphp
    <article class="db-card dist-card" id="{{ $card['cardId'] }}" data-dist-card="{{ $ck }}">
      <div class="dist-card__head">
        <div class="dist-card__lead">
          <div class="dist-card__title-row">
            <span class="dist-card__dot {{ $card['dotClass'] }}" aria-hidden="true"></span>
            <h2 class="db-card__title">{{ $card['title'] }}</h2>
          </div>
          <div class="dist-card__sub" data-dist-sub="{{ $ck }}">Memuat data...</div>
        </div>

        <div class="dist-actions">
          <!-- Tombol Icon Corong (Filter Popover) -->
          <div class="dist-pop-wrap">
            <button
              type="button"
              class="dist-act-btn"
              data-dist-pop-trigger="filter"
              data-dist-target="{{ $ck }}"
              aria-label="Filter {{ strtolower($card['title']) }}"
              aria-haspopup="dialog"
              aria-expanded="false"
              title="Filter rentang waktu & tampilan"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            </button>

            <div class="dist-pop dist-pop--filter" data-dist-pop="filter" data-dist-for="{{ $ck }}" role="dialog" aria-label="Pengaturan filter {{ strtolower($card['title']) }}">
              <div class="dist-pop__head">
                <span class="dist-pop__title">Filter Periode</span>
                <button type="button" class="dist-pop__reset" data-dist-reset="{{ $ck }}" disabled>Reset</button>
              </div>

              <div class="dist-pop__body">
                <div class="dist-field">
                  <span class="dist-field__label">Rentang Waktu</span>
                  <div class="dist-seg" role="group" aria-label="Mode rentang waktu">
                    <button type="button" data-dist-mode="{{ $ck }}" data-val="all" aria-pressed="true">Semua</button>
                    <button type="button" data-dist-mode="{{ $ck }}" data-val="year" aria-pressed="false">Per Tahun</button>
                    <button type="button" data-dist-mode="{{ $ck }}" data-val="range" aria-pressed="false">Tanggal</button>
                  </div>
                </div>

                <!-- Pilihan Tahun -->
                <div class="dist-field dist-is-hidden" data-dist-year-wrap="{{ $ck }}">
                  <span class="dist-field__label">Pilih Tahun</span>
                  <div class="dist-year-grid" data-dist-year-grid="{{ $ck }}" role="group" aria-label="Pilih tahun"></div>
                </div>

                <!-- Pemilih Rentang Tanggal Terpadu (Inline Mini Calendar) -->
                <div class="dist-field dist-is-hidden" data-dist-range-wrap="{{ $ck }}">
                  <div class="dist-range-box">
                    <div class="dist-range-cards">
                      <button type="button" class="dist-range-btn is-active" data-dist-edge="{{ $ck }}" data-edge="from">
                        <span class="dist-range-btn__k">Dari</span>
                        <span class="dist-range-btn__v" data-dist-from-label="{{ $ck }}">-</span>
                      </button>
                      <span class="dist-range-arrow" aria-hidden="true">&rarr;</span>
                      <button type="button" class="dist-range-btn" data-dist-edge="{{ $ck }}" data-edge="to">
                        <span class="dist-range-btn__k">Sampai</span>
                        <span class="dist-range-btn__v" data-dist-to-label="{{ $ck }}">-</span>
                      </button>
                    </div>

                    <div class="dist-presets" data-dist-presets="{{ $ck }}" role="group" aria-label="Preset periode laporan BPS">
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="q1">TW I</button>
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="q2">TW II</button>
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="q3">TW III</button>
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="q4">TW IV</button>
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="s1">Sem I</button>
                      <button type="button" class="dist-preset-btn" data-dist-preset="{{ $ck }}" data-preset="s2">Sem II</button>
                    </div>

                    <div class="dist-cal" data-dist-cal="{{ $ck }}">
                      <div class="dist-cal__nav">
                        <button type="button" class="dist-cal__nav-btn" data-dist-cal-step="{{ $ck }}" data-step="-1" aria-label="Bulan sebelumnya">&lsaquo;</button>
                        <div class="dist-cal__pickers">
                          <select class="dist-cal__select" data-dist-cal-month="{{ $ck }}" aria-label="Pilih bulan"></select>
                          <select class="dist-cal__select" data-dist-cal-year="{{ $ck }}" aria-label="Pilih tahun kalender"></select>
                        </div>
                        <button type="button" class="dist-cal__nav-btn" data-dist-cal-step="{{ $ck }}" data-step="1" aria-label="Bulan berikutnya">&rsaquo;</button>
                      </div>
                      <div class="dist-cal__dow" aria-hidden="true">
                        <span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span>
                      </div>
                      <div class="dist-cal__days" data-dist-cal-days="{{ $ck }}"></div>
                    </div>
                  </div>
                </div>

                <div class="dist-divider"></div>

                <div class="dist-field dist-is-hidden" data-dist-rule-wrap="{{ $ck }}">
                  <span class="dist-field__label">Aturan Hitung</span>
                  <div class="dist-seg dist-seg--2" role="group" aria-label="Aturan hitung periode">
                    <button type="button" data-dist-rule-btn="{{ $ck }}" data-val="overlap" aria-pressed="true">Berlangsung</button>
                    <button type="button" data-dist-rule-btn="{{ $ck }}" data-val="start" aria-pressed="false">Tanggal Mulai</button>
                  </div>
                  <span class="dist-field__hint" data-dist-rule-hint="{{ $ck }}">Menghitung peserta yang aktif/beririsan di periode ini.</span>
                </div>

                <div class="dist-field">
                  <span class="dist-field__label">Batas Tampilan</span>
                  <div class="dist-seg dist-seg--2" role="group" aria-label="Batas tampilan kategori">
                    <button type="button" data-dist-limit-btn="{{ $ck }}" data-val="10" aria-pressed="true">Top 10</button>
                    <button type="button" data-dist-limit-btn="{{ $ck }}" data-val="all" aria-pressed="false">Semua</button>
                  </div>
                </div>
              </div>

              <div class="dist-pop__foot">
                <button type="button" class="dist-sync-btn" data-dist-sync="{{ $ck }}" title="Terapkan filter periode ini ke kedua diagram">Samakan keduanya</button>
                <button type="button" class="db-btn db-btn--primary db-btn--sm" data-dist-close-pop>Selesai</button>
              </div>
            </div>
          </div>

          <!-- Tombol Icon Unduh Kecil (Dropdown PNG / JPG) -->
          <div class="dist-pop-wrap">
            <button
              type="button"
              class="dist-act-btn"
              data-dist-pop-trigger="export"
              data-dist-target="{{ $ck }}"
              aria-label="Unduh {{ strtolower($card['title']) }}"
              aria-haspopup="menu"
              aria-expanded="false"
              title="Unduh diagram (PNG / JPG)"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            </button>

            <div class="dist-pop dist-pop--export" data-dist-pop="export" data-dist-for="{{ $ck }}" role="menu" aria-label="Pilih format unduh {{ strtolower($card['title']) }}">
              <button type="button" class="dist-exp-item" role="menuitem" data-dist-export="{{ $ck }}" data-dist-fmt="png">
                <span class="dist-exp-item__text">
                  <span class="dist-exp-item__name">Unduh PNG</span>
                  <span class="dist-exp-item__desc">Latar transparan · Siap tempel</span>
                </span>
                <span class="dist-exp-item__tag">PNG</span>
              </button>
              <button type="button" class="dist-exp-item" role="menuitem" data-dist-export="{{ $ck }}" data-dist-fmt="jpg">
                <span class="dist-exp-item__text">
                  <span class="dist-exp-item__name">Unduh JPG</span>
                  <span class="dist-exp-item__desc">Latar putih · Ukuran ringkas</span>
                </span>
                <span class="dist-exp-item__tag">JPG</span>
              </button>
            </div>
          </div>
        </div>
      </div>

      <div class="dist-body">
        <div class="dist-scroll" data-dist-chart="{{ $ck }}" role="img" aria-label="{{ $card['ariaChart'] }}"></div>
      </div>

      <div class="dist-foot">
        <span data-dist-foot="{{ $ck }}">Diagram batang horizontal</span>
        <span class="dist-foot__axis-note">Satuan: peserta (orang)</span>
      </div>
    </article>
  @endforeach
</section>

<div id="distTooltip" class="dist-tip" role="tooltip" aria-hidden="true"></div>

<script>
(() => {
  const payload = {{ Js::from($distributionChartData, JSON_UNESCAPED_UNICODE) }};
  const root = document.getElementById('distAnalyticsSection');
  if (!root || !payload) return;

  const interns = Array.isArray(payload.interns) ? payload.interns : [];
  const todayIso = String(payload.today || new Date().toISOString().slice(0, 10));
  const currentYear = Number(todayIso.slice(0, 4)) || new Date().getFullYear();
  const tooltip = document.getElementById('distTooltip');

  // Daftar tahun otomatis dari data peserta + tahun berjalan
  const yearSet = new Set([currentYear]);
  for (const item of interns) {
    const sy = item.start ? Number(item.start.slice(0, 4)) : null;
    const ey = item.end ? Number(item.end.slice(0, 4)) : sy;
    if (sy && ey && sy <= ey) {
      for (let y = sy; y <= ey; y++) yearSet.add(y);
    } else if (sy) {
      yearSet.add(sy);
    }
  }
  const availableYears = [...yearSet].sort((a, b) => b - a);
  const defaultYear = String(availableYears[0] || currentYear);
  const minCalYear = Math.min(...availableYears, currentYear) - 2;
  const maxCalYear = Math.max(...availableYears, currentYear) + 2;
  const calYears = [];
  for (let y = maxCalYear; y >= minCalYear; y--) calYears.push(y);

  const MONTHS_ID = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
  ];

  const pad2 = n => String(n).padStart(2, '0');
  const toIso = (y, m, d) => `${y}-${pad2(m + 1)}-${pad2(d)}`;
  const lastDayOfMonth = (y, m) => new Date(Date.UTC(y, m + 1, 0)).getUTCDate();

  const makeDefaultState = () => ({
    mode: 'all', // 'all' | 'year' | 'range'
    year: defaultYear,
    from: `${currentYear}-01-01`,
    to: `${currentYear}-12-31`,
    rule: 'overlap', // 'overlap' | 'start'
    limit: '10', // '10' | 'all'
    calYear: currentYear,
    calMonth: Number(todayIso.slice(5, 7)) - 1 || 0,
    activeEdge: 'from', // 'from' | 'to'
  });

  const charts = {
    institution: {
      key: 'institution',
      unitSingular: 'institusi',
      exportTitle: 'Sebaran Peserta Magang Menurut Asal Institusi',
      filePrefix: 'sebaran-institusi',
      barColor: '#005596',
      chartClass: 'dist-chart',
      state: makeDefaultState(),
      snapshot: null,
    },
    major: {
      key: 'major',
      unitSingular: 'program studi',
      exportTitle: 'Sebaran Peserta Magang Menurut Program Studi',
      filePrefix: 'sebaran-program-studi',
      barColor: '#55a630',
      chartClass: 'dist-chart dist-chart--major',
      state: makeDefaultState(),
      snapshot: null,
    },
  };

  const chartKeys = Object.keys(charts);

  // Kumpulkan referensi DOM per kartu
  for (const key of chartKeys) {
    const cfg = charts[key];
    cfg.cardEl = root.querySelector(`[data-dist-card="${key}"]`);
    cfg.container = root.querySelector(`[data-dist-chart="${key}"]`);
    cfg.subEl = root.querySelector(`[data-dist-sub="${key}"]`);
    cfg.footEl = root.querySelector(`[data-dist-foot="${key}"]`);
    cfg.filterBtn = root.querySelector(`[data-dist-pop-trigger="filter"][data-dist-target="${key}"]`);
    cfg.exportBtn = root.querySelector(`[data-dist-pop-trigger="export"][data-dist-target="${key}"]`);
    cfg.resetBtn = root.querySelector(`[data-dist-reset="${key}"]`);
    cfg.syncBtn = root.querySelector(`[data-dist-sync="${key}"]`);
    cfg.modeBtns = [...root.querySelectorAll(`[data-dist-mode="${key}"]`)];
    cfg.yearWrap = root.querySelector(`[data-dist-year-wrap="${key}"]`);
    cfg.yearGrid = root.querySelector(`[data-dist-year-grid="${key}"]`);
    cfg.rangeWrap = root.querySelector(`[data-dist-range-wrap="${key}"]`);
    cfg.edgeBtns = [...root.querySelectorAll(`[data-dist-edge="${key}"]`)];
    cfg.fromLabel = root.querySelector(`[data-dist-from-label="${key}"]`);
    cfg.toLabel = root.querySelector(`[data-dist-to-label="${key}"]`);
    cfg.presetBtns = [...root.querySelectorAll(`[data-dist-preset="${key}"]`)];
    cfg.calStepBtns = [...root.querySelectorAll(`[data-dist-cal-step="${key}"]`)];
    cfg.calMonthSel = root.querySelector(`[data-dist-cal-month="${key}"]`);
    cfg.calYearSel = root.querySelector(`[data-dist-cal-year="${key}"]`);
    cfg.calDaysEl = root.querySelector(`[data-dist-cal-days="${key}"]`);
    cfg.ruleWrap = root.querySelector(`[data-dist-rule-wrap="${key}"]`);
    cfg.ruleBtns = [...root.querySelectorAll(`[data-dist-rule-btn="${key}"]`)];
    cfg.ruleHint = root.querySelector(`[data-dist-rule-hint="${key}"]`);
    cfg.limitBtns = [...root.querySelectorAll(`[data-dist-limit-btn="${key}"]`)];

    // Isi grid tombol tahun
    if (cfg.yearGrid) {
      cfg.yearGrid.replaceChildren(
        ...availableYears.map(y => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'dist-year-pill';
          btn.dataset.yearVal = String(y);
          btn.textContent = String(y);
          btn.addEventListener('click', () => {
            cfg.state.year = String(y);
            renderChart(key);
          });
          return btn;
        }),
      );
    }

    // Isi dropdown bulan & tahun di kalender mini inline
    if (cfg.calMonthSel) {
      cfg.calMonthSel.replaceChildren(
        ...MONTHS_ID.map((mName, idx) => {
          const opt = document.createElement('option');
          opt.value = String(idx);
          opt.textContent = mName;
          return opt;
        }),
      );
    }
    if (cfg.calYearSel) {
      cfg.calYearSel.replaceChildren(
        ...calYears.map(y => {
          const opt = document.createElement('option');
          opt.value = String(y);
          opt.textContent = String(y);
          return opt;
        }),
      );
    }
  }

  // Manajemen popover (hanya 1 terbuka; isolasi penuh agar klik di dalam panel tidak pernah menutupnya)
  let openPop = null; // { trigger, panel, card }

  function closeAllPopovers(restoreFocus = false) {
    if (!openPop) return;
    const { trigger, panel, card } = openPop;
    if (document.activeElement && panel.contains(document.activeElement)) {
      document.activeElement.blur();
    }
    panel.classList.remove('is-open');
    trigger.setAttribute('aria-expanded', 'false');
    if (card) card.classList.remove('has-popover');
    openPop = null;
    if (restoreFocus && trigger && !trigger.disabled) trigger.focus();
  }

  function togglePopover(trigger) {
    if (trigger.disabled) return;
    const type = trigger.dataset.distPopTrigger;
    const target = trigger.dataset.distTarget;
    const panel = root.querySelector(`[data-dist-pop="${type}"][data-dist-for="${target}"]`);
    const card = charts[target]?.cardEl;
    if (!panel) return;

    const alreadyOpen = openPop && openPop.panel === panel;
    closeAllPopovers(false);
    if (alreadyOpen) return;

    hideTip();
    panel.classList.add('is-open');
    trigger.setAttribute('aria-expanded', 'true');
    if (card) card.classList.add('has-popover');
    openPop = { trigger, panel, card };
  }

  root.querySelectorAll('[data-dist-pop]').forEach(panel => {
    panel.addEventListener('pointerdown', e => e.stopPropagation());
    panel.addEventListener('click', e => e.stopPropagation());
  });

  root.querySelectorAll('[data-dist-pop-trigger]').forEach(btn => {
    btn.addEventListener('pointerdown', e => e.stopPropagation());
    btn.addEventListener('click', e => {
      e.stopPropagation();
      togglePopover(btn);
    });
  });

  root.querySelectorAll('[data-dist-close-pop]').forEach(btn => {
    btn.addEventListener('click', () => closeAllPopovers(true));
  });

  const tabSig = window.__prismaTabSignal ? { signal: window.__prismaTabSignal } : undefined;

  document.addEventListener('pointerdown', e => {
    if (!openPop) return;
    const path = typeof e.composedPath === 'function' ? e.composedPath() : [];
    if (path.includes(openPop.panel) || path.includes(openPop.trigger)) return;
    if (openPop.panel.contains(e.target) || openPop.trigger.contains(e.target)) return;
    closeAllPopovers(false);
  }, tabSig);

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && openPop) {
      e.stopPropagation();
      closeAllPopovers(true);
    }
  }, tabSig);

  const fmtDateId = iso => {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return iso || '-';
    const [y, m, d] = iso.split('-').map(Number);
    return new Date(Date.UTC(y, m - 1, d)).toLocaleDateString('id-ID', {
      timeZone: 'UTC',
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
  };

  const fmtPct = (count, total) => {
    if (!total) return '0%';
    const raw = (count / total) * 100;
    const rounded = Math.round(raw * 10) / 10;
    return (Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(1).replace('.', ',')) + '%';
  };

  function niceTicks(maxVal) {
    const safeMax = Math.max(1, maxVal);
    if (safeMax <= 5) {
      return { max: safeMax, ticks: Array.from({ length: safeMax + 1 }, (_, i) => i) };
    }
    const steps = [1, 2, 5, 10, 20, 25, 50, 100, 200, 500, 1000];
    let step = 1;
    for (const s of steps) {
      if (Math.ceil(safeMax / s) <= 5) {
        step = s;
        break;
      }
      step = s;
    }
    const axisMax = Math.ceil(safeMax / step) * step;
    const ticks = [];
    for (let v = 0; v <= axisMax; v += step) ticks.push(v);
    return { max: axisMax, ticks };
  }

  function activeDateBounds(st) {
    if (st.mode === 'all') return null;
    if (st.mode === 'year') {
      return { from: `${st.year}-01-01`, to: `${st.year}-12-31` };
    }
    const a = st.from || `${currentYear}-01-01`;
    const b = st.to || `${currentYear}-12-31`;
    return a <= b ? { from: a, to: b } : { from: b, to: a };
  }

  function periodDescriptor(st) {
    const bounds = activeDateBounds(st);
    if (!bounds) {
      return {
        shortLabel: 'Semua waktu',
        exportLabel: 'Semua Waktu',
        fileSlug: 'semua-waktu',
      };
    }
    const ruleNote = st.rule === 'start' ? 'berdasarkan tanggal mulai' : 'berlangsung di periode';
    if (st.mode === 'year') {
      return {
        shortLabel: `Tahun ${st.year}`,
        exportLabel: `Tahun ${st.year} (${ruleNote})`,
        fileSlug: st.year,
      };
    }
    return {
      shortLabel: `${fmtDateId(bounds.from)} – ${fmtDateId(bounds.to)}`,
      exportLabel: `${fmtDateId(bounds.from)} – ${fmtDateId(bounds.to)} (${ruleNote})`,
      fileSlug: `${bounds.from}_sd_${bounds.to}`,
    };
  }

  function filterInterns(st) {
    const bounds = activeDateBounds(st);
    if (!bounds) return interns;
    return interns.filter(item => {
      const s = item.start;
      const e = item.end || item.start;
      if (!s) return false;
      if (st.rule === 'start') {
        return s >= bounds.from && s <= bounds.to;
      }
      return s <= bounds.to && (e || s) >= bounds.from;
    });
  }

  function aggregateField(list, field, unitSingular, limitVal) {
    const map = new Map();
    for (const item of list) {
      const label = (item[field] && String(item[field]).trim()) || 'Belum diisi';
      if (!map.has(label)) {
        map.set(label, { label, count: 0, active: 0, alumni: 0, isOther: false });
      }
      const entry = map.get(label);
      entry.count += 1;
      if (item.active) entry.active += 1;
      else entry.alumni += 1;
    }

    const sorted = [...map.values()].sort((a, b) => b.count - a.count || a.label.localeCompare(b.label, 'id'));
    const totalCategories = sorted.length;
    const limitNum = limitVal === 'all' ? Infinity : Number(limitVal) || 10;

    let rows = sorted;
    let groupedCount = 0;
    if (sorted.length > limitNum) {
      const top = sorted.slice(0, limitNum);
      const rest = sorted.slice(limitNum);
      groupedCount = rest.length;
      const other = rest.reduce(
        (acc, r) => ({
          label: `Lainnya (${rest.length} ${unitSingular})`,
          count: acc.count + r.count,
          active: acc.active + r.active,
          alumni: acc.alumni + r.alumni,
          isOther: true,
        }),
        { label: '', count: 0, active: 0, alumni: 0, isOther: true },
      );
      rows = [...top, other];
    }

    return { rows, totalCategories, totalInterns: list.length, groupedCount };
  }

  // Tooltip interaktif
  function showTip(evt, row, total) {
    if (!tooltip) return;
    const pct = fmtPct(row.count, total);
    tooltip.replaceChildren();
    const nameEl = document.createElement('div');
    nameEl.className = 'dist-tip__name';
    nameEl.textContent = row.label;
    const statEl = document.createElement('div');
    statEl.className = 'dist-tip__stat';
    statEl.textContent = `${row.count} peserta (${pct})`;
    const subEl = document.createElement('div');
    subEl.className = 'dist-tip__sub';
    subEl.textContent = `${row.active} aktif · ${row.alumni} alumni`;
    tooltip.append(nameEl, statEl, subEl);
    tooltip.setAttribute('aria-hidden', 'false');
    tooltip.classList.add('is-show');
    moveTip(evt);
  }

  function moveTip(evt) {
    if (!tooltip || !tooltip.classList.contains('is-show')) return;
    const pad = 14;
    const rect = tooltip.getBoundingClientRect();
    let x = evt.clientX + 14;
    let y = evt.clientY - rect.height - 10;
    if (x + rect.width > window.innerWidth - pad) x = evt.clientX - rect.width - 14;
    if (y < pad) y = evt.clientY + 16;
    tooltip.style.left = Math.max(pad, x) + 'px';
    tooltip.style.top = Math.max(pad, y) + 'px';
  }

  function hideTip() {
    if (!tooltip) return;
    tooltip.classList.remove('is-show');
    tooltip.setAttribute('aria-hidden', 'true');
  }

  function presetBoundsForYear(preset, y) {
    switch (preset) {
      case 'q1': return { from: `${y}-01-01`, to: `${y}-03-31`, m: 0 };
      case 'q2': return { from: `${y}-04-01`, to: `${y}-06-30`, m: 3 };
      case 'q3': return { from: `${y}-07-01`, to: `${y}-09-30`, m: 6 };
      case 'q4': return { from: `${y}-10-01`, to: `${y}-12-31`, m: 9 };
      case 's1': return { from: `${y}-01-01`, to: `${y}-06-30`, m: 0 };
      case 's2': return { from: `${y}-07-01`, to: `${y}-12-31`, m: 6 };
      default: return null;
    }
  }

  function renderMiniCalendar(cfg) {
    if (!cfg.calDaysEl) return;
    const st = cfg.state;
    const y = st.calYear;
    const m = st.calMonth;

    if (cfg.calMonthSel) cfg.calMonthSel.value = String(m);
    if (cfg.calYearSel) {
      if (![...cfg.calYearSel.options].some(o => Number(o.value) === y)) {
        const opt = document.createElement('option');
        opt.value = String(y);
        opt.textContent = String(y);
        cfg.calYearSel.append(opt);
      }
      cfg.calYearSel.value = String(y);
    }

    const firstDow = (new Date(Date.UTC(y, m, 1)).getUTCDay() + 6) % 7; // Senin = 0
    const daysInMonth = lastDayOfMonth(y, m);
    const prevM = m === 0 ? 11 : m - 1;
    const prevY = m === 0 ? y - 1 : y;
    const daysInPrev = lastDayOfMonth(prevY, prevM);
    const nextM = m === 11 ? 0 : m + 1;
    const nextY = m === 11 ? y + 1 : y;

    const bounds = activeDateBounds(st) || { from: st.from, to: st.to };
    const totalCells = Math.ceil((firstDow + daysInMonth) / 7) * 7;
    const frag = document.createDocumentFragment();

    for (let i = 0; i < totalCells; i++) {
      let cy = y, cm = m, cd = 1, isOut = false;
      if (i < firstDow) {
        cy = prevY; cm = prevM; cd = daysInPrev - firstDow + i + 1; isOut = true;
      } else if (i >= firstDow + daysInMonth) {
        cy = nextY; cm = nextM; cd = i - firstDow - daysInMonth + 1; isOut = true;
      } else {
        cd = i - firstDow + 1;
      }

      const iso = toIso(cy, cm, cd);
      const isStart = iso === bounds.from;
      const isEnd = iso === bounds.to;
      const isInRange = iso > bounds.from && iso < bounds.to;
      const isToday = iso === todayIso;

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dist-cal__day';
      if (isOut) btn.classList.add('is-out');
      if (isToday) btn.classList.add('is-today');
      if (isInRange) btn.classList.add('is-in-range');
      if (isStart || isEnd) btn.classList.add('is-edge');
      if (isStart) btn.classList.add('is-start');
      if (isEnd) btn.classList.add('is-end');
      btn.textContent = String(cd);
      btn.setAttribute('aria-label', fmtDateId(iso));

      btn.addEventListener('click', () => {
        if (st.activeEdge === 'from') {
          st.from = iso;
          if (st.to < iso) st.to = iso;
          st.activeEdge = 'to';
        } else {
          if (iso < st.from) {
            st.to = st.from;
            st.from = iso;
          } else {
            st.to = iso;
          }
          st.activeEdge = 'from';
        }
        if (isOut) {
          st.calYear = cy;
          st.calMonth = cm;
        }
        renderChart(cfg.key);
      });

      frag.append(btn);
    }

    cfg.calDaysEl.replaceChildren(frag);
  }

  function syncCardControls(cfg) {
    const st = cfg.state;
    const isFiltered = st.mode !== 'all' || st.limit !== '10';

    cfg.modeBtns.forEach(btn => {
      btn.setAttribute('aria-pressed', btn.dataset.val === st.mode ? 'true' : 'false');
    });
    cfg.yearWrap?.classList.toggle('dist-is-hidden', st.mode !== 'year');
    cfg.rangeWrap?.classList.toggle('dist-is-hidden', st.mode !== 'range');
    cfg.ruleWrap?.classList.toggle('dist-is-hidden', st.mode === 'all');

    cfg.yearGrid?.querySelectorAll('.dist-year-pill').forEach(btn => {
      btn.setAttribute('aria-pressed', btn.dataset.yearVal === st.year ? 'true' : 'false');
    });

    if (st.mode === 'range') {
      const bounds = activeDateBounds(st) || { from: st.from, to: st.to };
      if (cfg.fromLabel) cfg.fromLabel.textContent = fmtDateId(bounds.from);
      if (cfg.toLabel) cfg.toLabel.textContent = fmtDateId(bounds.to);
      cfg.edgeBtns.forEach(btn => {
        btn.classList.toggle('is-active', btn.dataset.edge === st.activeEdge);
      });
      cfg.presetBtns.forEach(btn => {
        const pb = presetBoundsForYear(btn.dataset.preset, st.calYear);
        btn.classList.toggle('is-active', Boolean(pb && pb.from === bounds.from && pb.to === bounds.to));
      });
      renderMiniCalendar(cfg);
    }

    cfg.ruleBtns.forEach(btn => {
      btn.setAttribute('aria-pressed', btn.dataset.val === st.rule ? 'true' : 'false');
    });
    if (cfg.ruleHint) {
      cfg.ruleHint.textContent = st.rule === 'start'
        ? 'Hanya menghitung peserta yang mulai magang di periode ini.'
        : 'Menghitung peserta yang aktif/beririsan di periode ini.';
    }

    cfg.limitBtns.forEach(btn => {
      btn.setAttribute('aria-pressed', btn.dataset.val === st.limit ? 'true' : 'false');
    });

    if (cfg.filterBtn) cfg.filterBtn.classList.toggle('is-filtered', isFiltered);
    if (cfg.resetBtn) cfg.resetBtn.disabled = !isFiltered;
  }

  function renderChart(key) {
    const cfg = charts[key];
    if (!cfg || !cfg.container) return;

    syncCardControls(cfg);

    const st = cfg.state;
    const filtered = filterInterns(st);
    const period = periodDescriptor(st);
    const agg = aggregateField(filtered, cfg.key, cfg.unitSingular, st.limit);
    cfg.snapshot = { period, agg };

    const hasData = agg.totalInterns > 0 && agg.rows.length > 0;
    if (cfg.exportBtn) cfg.exportBtn.disabled = !hasData;

    if (cfg.subEl) {
      cfg.subEl.textContent = hasData
        ? `${agg.totalCategories} ${cfg.unitSingular} · ${agg.totalInterns} peserta · ${period.shortLabel}`
        : `0 peserta · ${period.shortLabel}`;
    }

    if (cfg.footEl) {
      cfg.footEl.textContent = agg.groupedCount > 0
        ? `Top ${st.limit} + ${agg.groupedCount} ${cfg.unitSingular} lainnya`
        : `Menampilkan seluruh ${agg.totalCategories} ${cfg.unitSingular}`;
    }

    cfg.container.replaceChildren();
    if (!hasData) {
      const empty = document.createElement('div');
      empty.className = 'dist-empty';
      empty.textContent = 'Tidak ada data peserta magang pada periode yang dipilih.';
      cfg.container.append(empty);
      return;
    }

    const maxCount = Math.max(...agg.rows.map(r => r.count), 1);
    const scale = niceTicks(maxCount);

    const chartEl = document.createElement('div');
    chartEl.className = cfg.chartClass;

    const plotEl = document.createElement('div');
    plotEl.className = 'dist-plot';

    const gridEl = document.createElement('div');
    gridEl.className = 'dist-gridlines';
    gridEl.setAttribute('aria-hidden', 'true');
    for (const t of scale.ticks) {
      const line = document.createElement('i');
      line.className = 'dist-gridline' + (t === 0 ? ' dist-gridline--zero' : '');
      line.style.left = (t / scale.max) * 100 + '%';
      gridEl.append(line);
    }
    plotEl.append(gridEl);

    for (const row of agg.rows) {
      const pctStr = fmtPct(row.count, agg.totalInterns);
      const widthPct = (row.count / scale.max) * 100;

      const rowEl = document.createElement('div');
      rowEl.className = 'dist-row' + (row.isOther ? ' dist-row--other' : '');
      rowEl.tabIndex = 0;
      rowEl.setAttribute('aria-label', `${row.label}: ${row.count} peserta (${pctStr})`);

      const labelEl = document.createElement('div');
      labelEl.className = 'dist-row__label';
      labelEl.title = row.label;
      labelEl.textContent = row.label;

      const trackEl = document.createElement('div');
      trackEl.className = 'dist-row__track';
      const barEl = document.createElement('div');
      barEl.className = 'dist-row__bar';
      barEl.style.width = widthPct.toFixed(2) + '%';
      trackEl.append(barEl);

      const valEl = document.createElement('div');
      valEl.className = 'dist-row__val';
      const strongEl = document.createElement('strong');
      strongEl.textContent = String(row.count);
      const pctEl = document.createElement('span');
      pctEl.textContent = `(${pctStr})`;
      valEl.append(strongEl, pctEl);

      rowEl.addEventListener('pointerenter', e => showTip(e, row, agg.totalInterns));
      rowEl.addEventListener('pointermove', moveTip);
      rowEl.addEventListener('pointerleave', hideTip);
      rowEl.addEventListener('focus', () => {
        const rect = rowEl.getBoundingClientRect();
        showTip({ clientX: rect.left + rect.width * 0.55, clientY: rect.top }, row, agg.totalInterns);
      });
      rowEl.addEventListener('blur', hideTip);

      rowEl.append(labelEl, trackEl, valEl);
      plotEl.append(rowEl);
    }

    const axisEl = document.createElement('div');
    axisEl.className = 'dist-axis';
    axisEl.setAttribute('aria-hidden', 'true');
    for (const t of scale.ticks) {
      const tickEl = document.createElement('span');
      tickEl.className = 'dist-axis__tick';
      tickEl.style.left = (t / scale.max) * 100 + '%';
      tickEl.textContent = String(t);
      axisEl.append(tickEl);
    }

    chartEl.append(plotEl, axisEl);
    cfg.container.append(chartEl);
  }

  // Helper bungkus teks maks 2 baris untuk ekspor Canvas resolusi tinggi
  function wrapLabelLines(ctx, text, maxWidth, maxLines) {
    const words = String(text || '').split(/\s+/).filter(Boolean);
    if (!words.length) return [''];
    const lines = [];
    let current = words[0];

    for (let i = 1; i < words.length; i++) {
      const candidate = current + ' ' + words[i];
      if (ctx.measureText(candidate).width <= maxWidth) {
        current = candidate;
      } else {
        lines.push(current);
        current = words[i];
        if (lines.length === maxLines - 1) {
          const rest = [current, ...words.slice(i + 1)].join(' ');
          current = truncateText(ctx, rest, maxWidth);
          break;
        }
      }
    }
    lines.push(truncateText(ctx, current, maxWidth));
    return lines.slice(0, maxLines);
  }

  function truncateText(ctx, text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) return text;
    let lo = 0, hi = text.length;
    while (lo < hi) {
      const mid = Math.ceil((lo + hi) / 2);
      if (ctx.measureText(text.slice(0, mid) + '…').width <= maxWidth) lo = mid;
      else hi = mid - 1;
    }
    return text.slice(0, Math.max(1, lo)).trimEnd() + '…';
  }

  function drawRoundedRightRect(ctx, x, y, w, h, r) {
    const radius = Math.min(r, h / 2, w / 2);
    ctx.beginPath();
    ctx.moveTo(x, y);
    ctx.lineTo(x + w - radius, y);
    ctx.quadraticCurveTo(x + w, y, x + w, y + radius);
    ctx.lineTo(x + w, y + h - radius);
    ctx.quadraticCurveTo(x + w, y + h, x + w - radius, y + h);
    ctx.lineTo(x, y + h);
    ctx.closePath();
    ctx.fill();
  }

  // Ekspor PNG (latar transparan) / JPG (latar putih) — murni diagram saja tanpa bingkai/header/footer, pas seukuran diagram
  async function exportChart(chartKey, format) {
    const cfg = charts[chartKey];
    const snap = cfg?.snapshot;
    if (!cfg || !snap || !snap.agg.rows.length) return;

    const { agg, period } = snap;
    closeAllPopovers(false);

    if (document.fonts && document.fonts.ready) {
      try { await document.fonts.ready; } catch (_) {}
    }

    const isJpg = format === 'jpg';
    const scaleDpr = 2.5;
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    // Ukur lebar kolom label & nilai secara presisi agar tidak ada ruang kosong berlebih
    let maxLabelW = 0;
    for (const row of agg.rows) {
      ctx.font = (row.isOther ? 'italic 500' : '500') + ' 13px "Public Sans", system-ui, sans-serif';
      maxLabelW = Math.max(maxLabelW, ctx.measureText(row.label).width);
    }
    const labelColW = Math.min(280, Math.max(120, Math.ceil(maxLabelW) + 4));

    let maxValW = 0;
    for (const row of agg.rows) {
      ctx.font = '600 13px "Public Sans", system-ui, sans-serif';
      const cw = ctx.measureText(String(row.count)).width;
      ctx.font = '400 12px "Public Sans", system-ui, sans-serif';
      const pw = ctx.measureText(`(${fmtPct(row.count, agg.totalInterns)})`).width;
      maxValW = Math.max(maxValW, cw + 6 + pw);
    }
    const valColW = Math.ceil(maxValW) + 12;

    const padX = 20;
    const padTop = 18;
    const padBottom = 14;
    const titleBlockH = 48;
    const labelGap = 14;
    const rowH = 40;
    const axisH = 40;

    // Pastikan lebar gambar cukup untuk memuat judul utuh tanpa terpotong
    ctx.font = '600 16.5px "Public Sans", system-ui, sans-serif';
    const titleW = ctx.measureText(cfg.exportTitle).width;
    const basePlotW = 460;
    const plotX = padX + labelColW + labelGap;
    const minWForTitle = Math.ceil(titleW) + padX * 2;
    const W = Math.max(plotX + basePlotW + valColW + padX, minWForTitle);
    const plotW = W - plotX - valColW - padX;

    const plotTop = padTop + titleBlockH;
    const plotBottom = plotTop + agg.rows.length * rowH;
    const H = plotBottom + axisH + padBottom;

    canvas.width = Math.round(W * scaleDpr);
    canvas.height = Math.round(H * scaleDpr);
    ctx.scale(scaleDpr, scaleDpr);
    ctx.textBaseline = 'middle';

    // Latar: JPG putih solid; PNG transparan murni agar siap ditempel di mana saja
    if (isJpg) {
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, W, H);
    } else {
      ctx.clearRect(0, 0, W, H);
    }

    // Judul diagram + keterangan periode singkat (tanpa bingkai)
    ctx.textAlign = 'center';
    ctx.fillStyle = '#003366';
    ctx.font = '600 16.5px "Public Sans", system-ui, sans-serif';
    ctx.fillText(cfg.exportTitle, W / 2, padTop + 10);

    ctx.fillStyle = '#64748b';
    ctx.font = '400 12px "Public Sans", system-ui, sans-serif';
    ctx.fillText(`${period.exportLabel} · ${agg.totalInterns} peserta`, W / 2, padTop + 31);

    // 1. Gridlines vertikal & sumbu X
    const maxCount = Math.max(...agg.rows.map(r => r.count), 1);
    const scale = niceTicks(maxCount);

    for (const t of scale.ticks) {
      const x = plotX + (t / scale.max) * plotW;
      ctx.save();
      ctx.strokeStyle = t === 0 ? '#94a3b8' : '#cbd5e1';
      ctx.globalAlpha = t === 0 ? 1 : 0.7;
      ctx.lineWidth = t === 0 ? 1.25 : 1;
      if (t !== 0) ctx.setLineDash([4, 4]);
      ctx.beginPath();
      ctx.moveTo(x, plotTop - 2);
      ctx.lineTo(x, plotBottom + 4);
      ctx.stroke();
      ctx.restore();

      ctx.fillStyle = '#64748b';
      ctx.font = '500 11.5px "Public Sans", system-ui, sans-serif';
      ctx.textAlign = 'center';
      ctx.fillText(String(t), x, plotBottom + 17);
    }

    ctx.strokeStyle = '#94a3b8';
    ctx.lineWidth = 1;
    ctx.beginPath();
    ctx.moveTo(plotX, plotBottom + 4);
    ctx.lineTo(plotX + plotW, plotBottom + 4);
    ctx.stroke();

    ctx.fillStyle = '#64748b';
    ctx.font = '500 11px "Public Sans", system-ui, sans-serif';
    ctx.textAlign = 'center';
    ctx.fillText('Jumlah Peserta (orang)', plotX + plotW / 2, plotBottom + 34);

    // 2. Batang horizontal, label kategori (maks 2 baris), dan nilai + persentase
    agg.rows.forEach((row, idx) => {
      const cy = plotTop + idx * rowH + rowH / 2;

      ctx.fillStyle = row.isOther ? '#64748b' : '#0f172a';
      ctx.font = (row.isOther ? 'italic 500' : '500') + ' 13px "Public Sans", system-ui, sans-serif';
      ctx.textAlign = 'right';
      const lines = wrapLabelLines(ctx, row.label, labelColW, 2);
      if (lines.length === 1) {
        ctx.fillText(lines[0], padX + labelColW, cy);
      } else {
        ctx.fillText(lines[0], padX + labelColW, cy - 8);
        ctx.fillText(lines[1], padX + labelColW, cy + 8);
      }

      const barH = 22;
      const barW = Math.max(4, (row.count / scale.max) * plotW);
      ctx.fillStyle = row.isOther ? '#94a3b8' : cfg.barColor;
      drawRoundedRightRect(ctx, plotX, cy - barH / 2, barW, barH, 5);

      const valX = plotX + barW + 10;
      const countText = String(row.count);
      const pctText = `(${fmtPct(row.count, agg.totalInterns)})`;
      ctx.textAlign = 'left';
      ctx.fillStyle = '#003366';
      ctx.font = '600 13px "Public Sans", system-ui, sans-serif';
      ctx.fillText(countText, valX, cy);
      const countW = ctx.measureText(countText).width;

      ctx.fillStyle = '#475569';
      ctx.font = '400 12px "Public Sans", system-ui, sans-serif';
      ctx.fillText(pctText, valX + countW + 6, cy);
    });

    // 3. Unduh file
    const mime = isJpg ? 'image/jpeg' : 'image/png';
    const ext = isJpg ? 'jpg' : 'png';
    const filename = `${cfg.filePrefix}_${period.fileSlug}.${ext}`;

    const triggerDownload = href => {
      const a = document.createElement('a');
      a.href = href;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      if (typeof window.showToast === 'function') {
        window.showToast(`Diagram berhasil diunduh (${ext.toUpperCase()}).`, 'ok', 3200);
      }
    };

    if (canvas.toBlob) {
      canvas.toBlob(blob => {
        if (!blob) return;
        const url = URL.createObjectURL(blob);
        triggerDownload(url);
        setTimeout(() => URL.revokeObjectURL(url), 4000);
      }, mime, isJpg ? 0.95 : undefined);
    } else {
      triggerDownload(canvas.toDataURL(mime, isJpg ? 0.95 : undefined));
    }
  }

  // Binding kontrol per kartu
  for (const key of chartKeys) {
    const cfg = charts[key];

    cfg.modeBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        cfg.state.mode = btn.dataset.val;
        if (cfg.state.mode === 'range' && cfg.state.from) {
          cfg.state.calYear = Number(cfg.state.from.slice(0, 4)) || currentYear;
          cfg.state.calMonth = (Number(cfg.state.from.slice(5, 7)) || 1) - 1;
        }
        renderChart(key);
      });
    });

    cfg.edgeBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const edge = btn.dataset.edge;
        cfg.state.activeEdge = edge;
        const iso = edge === 'from' ? cfg.state.from : cfg.state.to;
        if (iso && /^\d{4}-\d{2}-\d{2}$/.test(iso)) {
          cfg.state.calYear = Number(iso.slice(0, 4));
          cfg.state.calMonth = Number(iso.slice(5, 7)) - 1;
        }
        renderChart(key);
      });
    });

    cfg.presetBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const pb = presetBoundsForYear(btn.dataset.preset, cfg.state.calYear);
        if (!pb) return;
        cfg.state.from = pb.from;
        cfg.state.to = pb.to;
        cfg.state.calMonth = pb.m;
        cfg.state.activeEdge = 'from';
        renderChart(key);
      });
    });

    cfg.calStepBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const step = Number(btn.dataset.step) || 0;
        let m = cfg.state.calMonth + step;
        let y = cfg.state.calYear;
        if (m < 0) { m = 11; y -= 1; }
        else if (m > 11) { m = 0; y += 1; }
        cfg.state.calMonth = m;
        cfg.state.calYear = y;
        renderMiniCalendar(cfg);
      });
    });

    cfg.calMonthSel?.addEventListener('change', () => {
      cfg.state.calMonth = Number(cfg.calMonthSel.value) || 0;
      renderMiniCalendar(cfg);
    });

    cfg.calYearSel?.addEventListener('change', () => {
      cfg.state.calYear = Number(cfg.calYearSel.value) || currentYear;
      syncCardControls(cfg);
    });

    cfg.ruleBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        cfg.state.rule = btn.dataset.val;
        renderChart(key);
      });
    });

    cfg.limitBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        cfg.state.limit = btn.dataset.val;
        renderChart(key);
      });
    });

    cfg.resetBtn?.addEventListener('click', () => {
      cfg.state = makeDefaultState();
      renderChart(key);
    });

    cfg.syncBtn?.addEventListener('click', () => {
      const cloned = { ...cfg.state };
      for (const otherKey of chartKeys) {
        charts[otherKey].state = { ...cloned };
        renderChart(otherKey);
      }
      if (typeof window.showToast === 'function') {
        window.showToast('Filter diterapkan ke kedua diagram.', 'ok', 2600);
      }
    });
  }

  root.querySelectorAll('[data-dist-export]').forEach(btn => {
    btn.addEventListener('click', () => {
      exportChart(btn.dataset.distExport, btn.dataset.distFmt);
    });
  });

  window.addEventListener('scroll', hideTip, window.__prismaTabSignal ? { capture: true, signal: window.__prismaTabSignal } : true);

  for (const key of chartKeys) renderChart(key);
})();
</script>
