<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal" data-theme="{{ $user->theme }}" data-font="{{ $user->font_scale }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Dashboard — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Workspace manajemen magang terpadu BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..600&family=Geist+Mono:wght@400..500&display=swap" rel="stylesheet">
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
<style>
:root {
  --p-bg: #f1f5f9;
  --p-surface: #ffffff;
  --p-ink: #0f172a;
  --p-muted: #475569;
  --p-accent: #005596;
  --p-accent-ink: #f8fafc;
  --p-action: #005596;
  --p-action-ink: #f8fafc;
  --font-display: "Geist", system-ui, sans-serif;
  --font-text: "Geist", system-ui, sans-serif;
  --font-mono: "Geist Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
  --display-weight: 500;
  --display-tracking: -0.03em;
  --u-line-soft: color-mix(in oklab, var(--p-ink) 6%, transparent);
  --u-faint: color-mix(in oklab, var(--p-muted) 68%, var(--p-surface));
  --db-ok: #15803d;
  --db-ok-bg: color-mix(in oklab, #16a34a 11%, var(--p-surface));
  --db-warn: #b45309;
  --db-warn-bg: color-mix(in oklab, #d97706 12%, var(--p-surface));
  --db-danger: color-mix(in oklab, #dc2626 78%, var(--p-ink));
  --db-danger-bg: color-mix(in oklab, #dc2626 10%, var(--p-surface));
  --db-card-shadow: 0 1px 2px rgb(15 23 42 / 0.04), 0 4px 12px -6px rgb(15 23 42 / 0.06);
  --db-card-shadow-hover: 0 2px 6px rgb(15 23 42 / 0.06), 0 10px 24px -10px rgb(15 23 42 / 0.1);
}

:root[data-theme="dark"] {
  color-scheme: dark;
  --p-bg: #0a101d;
  --p-surface: #121b2e;
  --p-ink: #e6ebf3;
  --p-muted: #9aa8bb;
  --p-accent: #5cabea;
  --p-accent-ink: #06121f;
  --p-action: #5cabea;
  --p-action-ink: #06121f;
  --u-line-soft: color-mix(in oklab, var(--p-ink) 7%, transparent);
  --u-faint: color-mix(in oklab, var(--p-muted) 62%, var(--p-surface));
  --db-ok: #4ade80;
  --db-ok-bg: color-mix(in oklab, #22c55e 16%, var(--p-surface));
  --db-warn: #fbbf24;
  --db-warn-bg: color-mix(in oklab, #f59e0b 16%, var(--p-surface));
  --db-danger: #f87171;
  --db-danger-bg: color-mix(in oklab, #ef4444 16%, var(--p-surface));
  --db-card-shadow: inset 0 1px 0 rgb(255 255 255 / 0.04), 0 2px 8px rgb(0 0 0 / 0.28);
  --db-card-shadow-hover: inset 0 1px 0 rgb(255 255 255 / 0.07), 0 8px 20px -6px rgb(0 0 0 / 0.45);
}

/* Semantic status chips + hindari dobel dot saat .ui-dot dipakai */
.ui-chip:has(> .ui-dot)::before { display: none; }
.ui-chip { font-size: 12px; }
.ui-chip--ok {
  background: var(--db-ok-bg);
  color: var(--db-ok);
  box-shadow: inset 0 0 0 1px color-mix(in oklab, var(--db-ok) 24%, transparent);
}
.ui-chip--ok::before,
.ui-chip--ok .ui-dot { background: var(--db-ok); opacity: 1; }
.ui-chip--warn {
  background: var(--db-warn-bg);
  color: var(--db-warn);
  box-shadow: inset 0 0 0 1px color-mix(in oklab, var(--db-warn) 26%, transparent);
}
.ui-chip--warn::before,
.ui-chip--warn .ui-dot { background: var(--db-warn); opacity: 1; }
.ui-chip--accent .ui-dot { background: var(--p-accent); }

/* Ukuran teks: seluruh antarmuka diperbesar proporsional (ukuran font ditulis dalam px) */
:root { --db-zoom: 1; }
:root[data-font="large"] { --db-zoom: 1.1; }
:root[data-font="xlarge"] { --db-zoom: 1.2; }

html, body {
  height: 100%;
  margin: 0;
  overflow: hidden;
  background: var(--p-bg);
  color: var(--p-ink);
  font-family: var(--font-text);
}

/* App Shell — Fixed viewport with independent scroll regions */
.db-shell {
  zoom: var(--db-zoom);
  height: calc(100vh / var(--db-zoom));
  height: calc(100dvh / var(--db-zoom));
  width: 100%;
  display: flex;
  overflow: hidden;
  background: var(--p-bg);
}

/* Sidebar */
.db-side {
  width: 280px;
  height: 100%;
  flex-shrink: 0;
  display: flex;
  flex-direction: column;
  background: var(--p-surface);
  border-right: 1px solid var(--u-line);
  transition: width 200ms var(--ease), transform 200ms var(--ease);
  z-index: 30;
}

.db-side__head {
  height: 60px;
  padding: 0 14px 0 16px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid var(--u-line);
  flex-shrink: 0;
}

/* Brand Button with BPS Logo & Hover Morph to ">" when Collapsed */
.db-brand-btn {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 5px 8px;
  margin-left: -8px;
  border-radius: 9px;
  border: 0;
  background: transparent;
  font: 600 15.5px/1 var(--font-display);
  letter-spacing: -0.025em;
  color: var(--p-ink);
  cursor: pointer;
  white-space: nowrap;
  transition: background-color 150ms var(--ease);
}

.db-brand-btn__icon-wrap {
  position: relative;
  width: 28px;
  height: 28px;
  display: inline-grid;
  place-items: center;
  border-radius: 7px;
  flex-shrink: 0;
}

.db-brand-btn__mark,
.db-brand-btn__expand {
  grid-area: 1 / 1;
  display: inline-grid;
  place-items: center;
  transition: opacity 140ms var(--ease), transform 140ms var(--ease);
}

.db-brand-btn__mark img {
  width: 22px;
  height: 22px;
  object-fit: contain;
  display: block;
}

.db-brand-btn__expand {
  opacity: 0;
  transform: scale(0.84);
  font-family: var(--font-mono);
  font-size: 16px;
  font-weight: 600;
  line-height: 1;
  color: var(--u-ink);
}

/* Single Collapse Button & Icon Button */
.db-collapse-btn,
.db-icon-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-muted);
  display: inline-grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
  transition: background-color 140ms var(--ease), color 140ms var(--ease), border-color 140ms var(--ease), transform 120ms var(--ease);
}

.db-icon-btn {
  border-color: transparent;
  background: transparent;
}

.db-collapse-btn:hover,
.db-icon-btn:hover {
  background: var(--u-fill);
  color: var(--u-ink);
  border-color: var(--u-line);
}

.db-collapse-btn:active,
.db-icon-btn:active {
  transform: scale(0.94);
}

.db-mobile-open-btn {
  display: none;
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-ink);
  font-family: var(--font-mono);
  font-size: 14px;
  font-weight: 600;
  place-items: center;
  cursor: pointer;
}

/* Top Bar Search (cakupan: tab aktif) */
.db-search-box {
  flex: 1;
  max-width: 440px;
  height: 36px;
  padding: 0 10px 0 12px;
  border-radius: 9px;
  border: 1px solid var(--u-line);
  background: var(--u-fill);
  display: flex;
  align-items: center;
  gap: 9px;
  color: var(--u-muted);
  transition: border-color 140ms var(--ease), background-color 140ms var(--ease);
}

.db-search-box[hidden] {
  display: none;
}

.db-search-box:focus-within {
  background: var(--p-surface);
  border-color: var(--p-accent);
}

.db-search-box input {
  width: 100%;
  border: 0;
  outline: none;
  background: transparent;
  font: 400 13.5px/1 var(--font-text);
  color: var(--u-ink);
}

.db-search-box input::placeholder {
  color: var(--u-faint);
}

/* Independent Sidebar Scroll Container */
.db-side__scroll {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  overscroll-behavior: contain;
  padding: 14px 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

/* Filament-style Navigation Group */
.db-nav-group {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.db-nav-group__head {
  padding: 4px 12px 2px;
  font: 600 11px/1.4 var(--font-text);
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--u-faint);
}

.db-nav-group__items {
  display: none;
}

.db-nav-group__items {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.db-nav-item {
  height: 38px;
  padding: 0 12px;
  border-radius: 9px;
  border: 0;
  background: transparent;
  color: var(--u-muted);
  font: 400 13.5px/1 var(--font-text);
  display: flex;
  align-items: center;
  gap: 11px;
  width: 100%;
  text-align: left;
  cursor: pointer;
  white-space: nowrap;
  position: relative;
  transition: background-color 140ms var(--ease), color 140ms var(--ease);
}

.db-nav-item:hover {
  background: var(--u-fill);
  color: var(--u-ink);
}

.db-nav-item.is-active {
  background: color-mix(in oklab, var(--p-accent) 9%, var(--p-surface));
  color: var(--p-accent);
  font-weight: 500;
}

.db-nav-item.is-active::before {
  content: "";
  position: absolute;
  left: 0;
  top: 8px;
  bottom: 8px;
  width: 3px;
  border-radius: 0 3px 3px 0;
  background: var(--p-accent);
}

.db-nav-item .ic-svg {
  width: 17px;
  height: 17px;
  color: var(--u-muted);
  flex-shrink: 0;
  transition: color 140ms var(--ease);
}

.db-nav-item:hover .ic-svg {
  color: var(--u-ink);
}

.db-nav-item.is-active .ic-svg {
  color: var(--p-accent);
}

/* Badge hanya untuk hal yang menunggu tindakan akun ini */
.db-nav-item__badge {
  margin-left: auto;
  min-width: 20px;
  padding: 2px 6px;
  border-radius: 999px;
  background: var(--p-accent);
  color: #fff;
  font: 600 11px/1.3 var(--font-mono);
  text-align: center;
  font-variant-numeric: tabular-nums;
}

body.is-collapsed .db-nav-item__badge {
  position: absolute;
  top: 8px;
  right: 9px;
  min-width: 0;
  width: 8px;
  height: 8px;
  padding: 0;
  font-size: 0;
  box-shadow: 0 0 0 2px var(--p-surface);
}

/* Sidebar Pinned Footer (Pengaturan) */
.db-side__foot {
  padding: 12px;
  border-top: 1px solid var(--u-line);
  flex-shrink: 0;
}

/* Collapsed Desktop Rail: BPS Logo morphs into ">" on hover */
body.is-collapsed .db-side {
  width: 68px;
}

body.is-collapsed .db-logo__text,
body.is-collapsed .db-nav-group__head,
body.is-collapsed .db-nav-item__label,
body.is-collapsed .db-collapse-btn {
  display: none;
}

body.is-collapsed .db-side__head {
  justify-content: center;
  padding: 0;
}

body.is-collapsed .db-brand-btn {
  margin-left: 0;
  padding: 6px;
}

body.is-collapsed .db-brand-btn:hover {
  background: var(--u-fill-2);
}

body.is-collapsed .db-brand-btn:hover .db-brand-btn__mark {
  opacity: 0;
  transform: scale(0.8);
}

body.is-collapsed .db-brand-btn:hover .db-brand-btn__expand {
  opacity: 1;
  transform: scale(1);
}

body.is-collapsed .db-side__scroll {
  padding: 10px 10px 14px;
  gap: 6px;
}

body.is-collapsed .db-nav-item {
  justify-content: center;
  padding: 0;
  width: 46px;
  height: 42px;
  margin: 0 auto;
}

/* Main Pane */
.db-main {
  flex: 1;
  height: 100%;
  min-width: 0;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

/* Top Bar: konteks/search kiri, akun kanan */
.db-top {
  height: 60px;
  flex-shrink: 0;
  padding: 0 28px;
  background: color-mix(in oklab, var(--p-surface) 90%, transparent);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border-bottom: 1px solid var(--u-line);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  z-index: 20;
}

.db-top__left {
  flex: 1;
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.db-top__crumb {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  white-space: nowrap;
}

.db-top__title {
  font-size: 14px;
  font-weight: 600;
  letter-spacing: -0.015em;
  color: var(--u-ink);
}

.db-top__sep {
  color: var(--u-faint);
  font-size: 12px;
}

.db-top__role {
  font-size: 12px;
  color: var(--u-muted);
  overflow: hidden;
  text-overflow: ellipsis;
}

.db-search-empty {
  padding: 28px 16px;
  text-align: center;
  color: var(--u-muted);
  font-size: 13.5px;
}

.db-top__right {
  display: flex;
  align-items: center;
  gap: 10px;
  position: relative;
}

/* Account Trigger & Dropdown in Top Bar */
.db-acct-btn {
  height: 36px;
  padding: 0 10px 0 7px;
  border-radius: 9px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-ink);
  font: 500 13px/1 var(--font-text);
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  transition: background-color 140ms var(--ease), border-color 140ms var(--ease);
}

.db-acct-btn:hover {
  background: var(--u-fill);
}

.db-acct-menu {
  position: absolute;
  top: calc(100% + 8px);
  right: 0;
  width: 256px;
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  border-radius: 12px;
  box-shadow: 0 14px 36px -8px rgb(15 23 42 / 0.16), 0 2px 6px rgb(15 23 42 / 0.05);
  padding: 6px;
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transform: translateY(-4px) scale(0.98);
  transform-origin: top right;
  transition: opacity 150ms var(--ease), transform 150ms var(--ease), visibility 150ms var(--ease);
  z-index: 50;
}

.db-acct-menu.is-open {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
  transform: translateY(0) scale(1);
}

.db-acct-menu__head {
  padding: 8px 10px;
  border-bottom: 1px solid var(--u-line);
  margin-bottom: 4px;
}

.db-acct-menu__name {
  font-size: 13px;
  font-weight: 500;
  color: var(--u-ink);
}

.db-acct-menu__email {
  font-size: 12px;
  color: var(--u-muted);
  margin-top: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
}

.db-acct-menu__item {
  width: 100%;
  height: 34px;
  padding: 0 10px;
  border-radius: 7px;
  border: 0;
  background: transparent;
  color: var(--u-ink);
  font: 400 13px/1 var(--font-text);
  display: flex;
  align-items: center;
  gap: 8px;
  text-align: left;
  text-decoration: none;
  cursor: pointer;
}

.db-acct-menu__item:hover {
  background: var(--u-fill);
}

.db-acct-menu__item--danger {
  color: var(--db-danger);
}

.db-acct-menu__item--danger:hover {
  background: var(--db-danger-bg);
}

.db-acct-photo {
  width: 22px;
  height: 22px;
  border-radius: 50%;
  object-fit: cover;
}

/* Pilihan radio di Pengaturan */
.db-choice {
  border: 0;
  padding: 0;
  margin: 0;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.db-choice legend {
  margin-bottom: 8px;
}

.db-choice__opt {
  height: 36px;
  padding: 0 13px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  font-size: 13px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}

.db-choice__opt:has(:checked) {
  border-color: var(--p-accent);
  background: color-mix(in oklab, var(--p-accent) 9%, var(--p-surface));
}

.db-choice__opt input {
  accent-color: var(--p-accent);
}

/* Independent Main Scroll Container */
.db-scroll {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  overscroll-behavior: contain;
  padding: 28px 32px 56px;
}

.db-container {
  max-width: 1140px;
  margin: 0 auto;
  display: grid;
  gap: 24px;
}

/* Page Section Header */
.db-page-head {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
}

.db-page-head h1 {
  font-size: 21px;
  line-height: 1.25;
  font-weight: 500;
  letter-spacing: -0.025em;
  color: var(--u-ink);
  margin: 0;
}

.db-page-head p {
  font-size: 13.5px;
  line-height: 1.5;
  color: var(--u-muted);
  margin: 4px 0 0;
}

/* Clean SaaS Panels, Tables & Forms */
.db-card {
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  border-radius: 12px;
  box-shadow: var(--db-card-shadow);
  overflow: hidden;
  transition: border-color 160ms var(--ease), box-shadow 160ms var(--ease);
}

.db-card__head {
  padding: 15px 18px;
  border-bottom: 1px solid var(--u-line-soft);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.db-card__title {
  font-size: 14px;
  font-weight: 600;
  letter-spacing: -0.01em;
  color: var(--u-ink);
  margin: 0;
}

.db-card__sub {
  font-size: 12px;
  color: var(--u-muted);
  margin-top: 2px;
}

.db-card__body {
  padding: 18px;
}

/* Metric Grid */
.db-metrics {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.db-metric {
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  border-radius: 12px;
  box-shadow: var(--db-card-shadow);
  padding: 16px 18px;
  display: grid;
  gap: 8px;
  transition: transform 160ms var(--ease), box-shadow 160ms var(--ease), border-color 160ms var(--ease);
}

.db-metric:hover {
  transform: translateY(-1px);
  box-shadow: var(--db-card-shadow-hover);
  border-color: color-mix(in oklab, var(--p-accent) 26%, var(--u-line));
}

.db-metric__label {
  font-size: 12px;
  font-weight: 500;
  color: var(--u-muted);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.db-metric__icon {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: color-mix(in oklab, var(--p-accent) 9%, var(--p-surface));
  color: var(--p-accent);
  display: inline-grid;
  place-items: center;
  flex-shrink: 0;
}

.db-metric__icon--ok {
  background: var(--db-ok-bg);
  color: var(--db-ok);
}

.db-metric__icon--warn {
  background: var(--db-warn-bg);
  color: var(--db-warn);
}

.db-metric__val {
  font-size: 26px;
  line-height: 1.1;
  font-weight: 600;
  letter-spacing: -0.03em;
  color: var(--u-ink);
  font-variant-numeric: tabular-nums;
}

.db-metric__meta {
  font-size: 12px;
  color: var(--u-muted);
}

/* Grid helpers */
.db-grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.db-grid-3 {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.db-grid-split {
  display: grid;
  grid-template-columns: 1.55fr 1fr;
  gap: 16px;
  align-items: start;
}

/* Table */
.db-table-wrap {
  width: 100%;
  overflow-x: auto;
}

.db-table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
  font-size: 13px;
}

.db-table th {
  padding: 10px 16px;
  font-size: 11px;
  font-weight: 500;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  color: var(--u-muted);
  background: var(--u-fill);
  border-bottom: 1px solid var(--u-line);
  white-space: nowrap;
}

.db-table td {
  padding: 12px 16px;
  border-bottom: 1px solid var(--u-line-soft);
  color: var(--u-ink);
  vertical-align: middle;
}

.db-table tbody tr:last-child td {
  border-bottom: 0;
}

.db-table tbody tr:hover td {
  background: color-mix(in oklab, var(--u-fill) 55%, transparent);
}

/* Form Controls */
.db-field {
  display: grid;
  gap: 5px;
}

.db-label {
  font-size: 12px;
  font-weight: 500;
  color: var(--u-ink);
}

.db-input,
.db-select,
.db-textarea {
  width: 100%;
  height: 36px;
  padding: 0 11px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-ink);
  font: 400 13px/1.4 var(--font-text);
  transition: border-color 140ms var(--ease);
}

.db-textarea {
  height: auto;
  padding: 8px 11px;
  resize: vertical;
}

.db-input:focus,
.db-select:focus,
.db-textarea:focus {
  outline: none;
  border-color: var(--p-accent);
  box-shadow: 0 0 0 3px color-mix(in oklab, var(--p-accent) 16%, transparent);
}

.db-btn {
  height: 36px;
  padding: 0 13px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-ink);
  font: 500 13px/1 var(--font-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  cursor: pointer;
  text-decoration: none;
  white-space: nowrap;
  transition: background-color 140ms var(--ease), border-color 140ms var(--ease), box-shadow 140ms var(--ease), transform 110ms var(--ease);
}

.db-btn:hover {
  background: var(--u-fill);
  border-color: var(--u-line-2);
}

.db-btn:active {
  transform: translateY(1px) scale(0.985);
}

.db-btn--primary {
  background: var(--p-accent);
  border-color: var(--p-accent);
  color: var(--p-accent-ink);
  box-shadow: 0 1px 2px color-mix(in oklab, var(--p-accent) 28%, transparent);
}

.db-btn--primary:hover {
  background: color-mix(in oklab, var(--p-accent) 86%, #000);
  border-color: color-mix(in oklab, var(--p-accent) 86%, #000);
  box-shadow: 0 3px 10px -2px color-mix(in oklab, var(--p-accent) 40%, transparent);
}

.db-btn--danger {
  color: var(--db-danger);
  border-color: color-mix(in oklab, #dc2626 35%, var(--p-surface));
  background: var(--p-surface);
}

.db-btn--danger:hover {
  background: var(--db-danger-bg);
}

.db-btn--sm {
  height: 28px;
  padding: 0 9px;
  font-size: 12px;
  border-radius: 6px;
}

/* Progress Bar */
.db-bar {
  height: 6px;
  border-radius: 999px;
  background: var(--u-fill-2);
  overflow: hidden;
}

.db-bar > span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--p-accent);
  transition: width 320ms var(--ease);
}

/* Segmented Navigation */
.db-seg-nav {
  display: inline-flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 4px;
  padding: 4px;
  border-radius: 10px;
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  box-shadow: var(--db-card-shadow);
}

.db-seg-nav a {
  height: 30px;
  padding: 0 12px;
  border-radius: 7px;
  font: 500 12.5px/1 var(--font-text);
  color: var(--u-muted);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  text-decoration: none;
  transition: background-color 140ms var(--ease), color 140ms var(--ease);
}

.db-seg-nav a:hover {
  color: var(--u-ink);
  background: var(--u-fill);
}

.db-seg-nav a.is-active {
  background: var(--p-accent);
  color: var(--p-accent-ink);
}

/* Section Kicker & Interactive Rows */
.db-section-kicker {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: var(--u-muted);
  margin-top: 4px;
}

.db-section-kicker::after {
  content: "";
  flex: 1;
  height: 1px;
  background: var(--u-line);
}

.db-todo-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid var(--u-line-soft);
  background: var(--u-fill);
  font-size: 13px;
  transition: background-color 140ms var(--ease), border-color 140ms var(--ease), transform 140ms var(--ease);
}

.db-todo-row:hover {
  background: var(--p-surface);
  border-color: color-mix(in oklab, var(--p-accent) 28%, var(--u-line));
}

.db-todo-row__text {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.db-todo-row__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--db-warn);
  flex-shrink: 0;
}

/* Interactive 1-10 Score Selector */
.db-score-scale {
  display: grid;
  grid-template-columns: repeat(10, minmax(0, 1fr));
  gap: 4px;
}

.db-score-scale label {
  position: relative;
  height: 32px;
  border-radius: 7px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-muted);
  font: 500 12px/1 var(--font-mono);
  display: grid;
  place-items: center;
  cursor: pointer;
  transition: background-color 120ms var(--ease), border-color 120ms var(--ease), color 120ms var(--ease), transform 100ms var(--ease);
}

.db-score-scale label:hover {
  background: var(--u-fill);
  color: var(--u-ink);
}

.db-score-scale label:has(input:checked) {
  background: var(--p-accent);
  border-color: var(--p-accent);
  color: var(--p-accent-ink);
  font-weight: 600;
}

.db-score-scale input {
  position: absolute;
  opacity: 0;
  pointer-events: none;
}

/* Empty State */
.db-empty {
  display: grid;
  justify-items: center;
  gap: 6px;
  padding: 28px 16px;
  text-align: center;
  color: var(--u-muted);
  font-size: 13px;
}

/* Subtle Tab Entrance */
@keyframes db-tab-in {
  from { opacity: 0; transform: translateY(4px); }
  to { opacity: 1; transform: translateY(0); }
}

.db-tab-enter {
  animation: db-tab-in 180ms var(--ease) both;
}

/* Alerts */
.db-toast {
  padding: 11px 14px;
  border-radius: 10px;
  font-size: 13px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.db-toast--ok {
  background: color-mix(in oklab, #16a34a 10%, var(--p-surface));
  border: 1px solid color-mix(in oklab, #16a34a 35%, var(--p-surface));
  color: color-mix(in oklab, #16a34a 55%, var(--p-ink));
}

.db-toast--err {
  background: var(--db-danger-bg);
  border: 1px solid color-mix(in oklab, #dc2626 35%, var(--p-surface));
  color: var(--db-danger);
}

.db-toast--warn {
  background: color-mix(in oklab, #d97706 10%, var(--p-surface));
  border: 1px solid color-mix(in oklab, #d97706 35%, var(--p-surface));
  color: color-mix(in oklab, #d97706 55%, var(--p-ink));
}

/* Modal Backdrop */
.db-modal {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: rgb(15 23 42 / 0.45);
  backdrop-filter: blur(3px);
  -webkit-backdrop-filter: blur(3px);
  display: grid;
  place-items: center;
  padding: 20px;
  opacity: 0;
  visibility: hidden;
  pointer-events: none;
  transition: opacity 180ms var(--ease), visibility 180ms var(--ease);
}

.db-modal.is-open {
  opacity: 1;
  visibility: visible;
  pointer-events: auto;
}

.db-modal__panel {
  zoom: var(--db-zoom);
  width: 100%;
  max-width: 540px;
  max-height: calc((100dvh - 40px) / var(--db-zoom));
  overflow-y: auto;
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  border-radius: 14px;
  box-shadow: 0 24px 48px -12px rgb(15 23 42 / 0.22);
  transform: translateY(8px) scale(0.985);
  transition: transform 180ms var(--ease);
}

.db-modal.is-open .db-modal__panel {
  transform: translateY(0) scale(1);
}

.db-modal__panel--pdf {
  max-width: 920px;
  height: min(86dvh, 780px);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.db-pdf-frame {
  flex: 1;
  width: 100%;
  border: 0;
  background: #e2e8f0;
}

/* Mobile Drawer Overlay */
.db-backdrop {
  position: fixed;
  inset: 0;
  background: rgb(15 23 42 / 0.35);
  z-index: 25;
  display: none;
}

@media (max-width: 960px) {
  .db-metrics {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .db-grid-2,
  .db-grid-3,
  .db-grid-split {
    grid-template-columns: 1fr;
  }
  .db-side {
    position: fixed;
    inset: 0 auto 0 0;
    transform: translateX(-100%);
    width: 280px !important;
  }
  body.is-mobile-open .db-side {
    transform: translateX(0);
  }
  body.is-mobile-open .db-backdrop {
    display: block;
  }
  .db-mobile-open-btn {
    display: inline-grid;
  }
  .db-scroll {
    padding: 20px 16px 48px;
  }
}

@media (max-width: 560px) {
  .db-top {
    padding: 0 16px;
  }
  .db-acct-btn__name,
  .db-search-box .ui-kbd {
    display: none;
  }
  .db-metrics {
    grid-template-columns: 1fr;
  }
}
</style>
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
      foreach ($current->filter(fn ($i) => $i->has_project && $i->project_title && ! $i->project_approved_at) as $i) {
          $todos->push(['text' => 'Proyek ' . $i->user->name . ' menunggu persetujuan Anda', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      }
      foreach ($current->filter(fn ($i) => $i->stage === 'running' && $i->has_project && ! $i->project_title) as $i) {
          $todos->push(['text' => $i->user->name . ' belum mengisi proyek akhir', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      }
      foreach ($endingSoon as $i) {
          $todos->push(['text' => 'Magang ' . $i->user->name . ' berakhir ' . $i->end_date->translatedFormat('d M') . ', jangan lupa evaluasinya', 'tab' => 'reviews', 'label' => 'Evaluasi']);
      }
  } elseif ($me instanceof \App\Models\InternProfile && in_array($me->stage, ['running', 'alumni'], true)) {
      if ($me->mentor_id && $lacksReview($me, 'INTERN_TO_MENTOR')) $todos->push(['text' => 'Anda belum mengevaluasi pembimbing Anda', 'tab' => 'reviews', 'label' => 'Evaluasi']);
      if ($me->has_project && ! $me->project_title) $todos->push(['text' => 'Proyek akhir belum diisi', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      elseif ($me->has_project && ! $me->project_approved_at) $todos->push(['text' => 'Proyek akhir Anda menunggu persetujuan pembimbing', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
      if (! $me->letters->contains('type', 'PENERIMAAN')) $todos->push(['text' => 'Surat penerimaan dari BPS belum diarsipkan; unggah jika Anda sudah menerimanya', 'tab' => 'archives', 'label' => 'Arsip Surat']);
  }
  $badges = $todos->groupBy('tab')->map(fn ($g) => $g->sum(fn ($t) => $t['n'] ?? 1));

  // Navigasi: grup hanya penanda (tidak bisa ditutup); grup tanpa judul ditaruh paling atas
  $navGroups = [
      [
          'group' => null,
          'items' => [
              ['id' => 'overview', 'label' => 'Ringkasan', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
          ],
      ],
      [
          'group' => 'Magang',
          'items' => [
              ['id' => 'interns', 'label' => 'Data Peserta', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'mentors', 'label' => 'Kelompok Bimbingan', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'projects', 'label' => 'Proyek Akhir', 'roles' => $showProjects ? ['SUPER_ADMIN', 'MENTOR', 'INTERN'] : []],
              ['id' => 'reviews', 'label' => 'Evaluasi', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
              ['id' => 'archives', 'label' => 'Arsip Surat', 'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN']],
          ],
      ],
      [
          'group' => 'Data Master',
          'items' => [
              ['id' => 'institutions', 'label' => 'Kampus & Jurusan', 'roles' => ['SUPER_ADMIN', 'MENTOR']],
              ['id' => 'users', 'label' => 'Pengguna', 'roles' => ['SUPER_ADMIN']],
          ],
      ],
  ];

  $searchHints = [
      'interns' => 'Cari peserta, kampus, NIM...',
      'mentors' => 'Cari pembimbing atau fungsi...',
      'projects' => 'Cari proyek atau peserta...',
      'reviews' => 'Cari evaluasi...',
      'archives' => 'Cari nomor atau jenis surat...',
      'institutions' => 'Cari kampus atau jurusan...',
      'users' => 'Cari nama atau email...',
  ];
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
@endphp

<div class="db-shell">
  <div id="dbBackdrop" class="db-backdrop" onclick="closeMobileSidebar()"></div>

  <!-- SIDEBAR -->
  <aside class="db-side" aria-label="Navigasi utama">
    <div class="db-side__head">
      <!-- Brand Button with BPS Logo: when collapsed, hovering morphs BPS Logo into ">" -->
      <button
        type="button"
        class="db-brand-btn"
        onclick="handleBrandClick(event)"
        title="Buka panel sidebar"
        aria-label="PRISMA BPS"
      >
        <span class="db-brand-btn__icon-wrap">
          <span class="db-brand-btn__mark">
            <img src="{{ asset('bps.avif') }}" alt="BPS">
          </span>
          <span class="db-brand-btn__expand" aria-hidden="true">
            <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m14 9 3 3-3 3"/></svg>
          </span>
        </span>
        <span class="db-logo__text">PRISMA</span>
      </button>

      <!-- Single Sidebar Toggle Button -->
      <button type="button" class="db-collapse-btn" onclick="toggleSidebar()" title="Tutup panel sidebar" aria-label="Tutup sidebar">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/><path d="m16 15-3-3 3-3"/></svg>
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
                  @switch($item['id'])
                    @case('overview')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
                      @break
                    @case('interns')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                      @break
                    @case('mentors')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
                      @break
                    @case('users')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/></svg>
                      @break
                    @case('institutions')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/><path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/><path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/><path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/></svg>
                      @break
                    @case('archives')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/></svg>
                      @break
                    @case('projects')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>
                      @break
                    @case('reviews')
                      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                      @break
                  @endswitch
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

    <!-- Pinned Footer in Sidebar: Pengaturan tampilan (semua peran) -->
    <div class="db-side__foot">
      <button
        type="button"
        data-nav-id="settings"
        data-nav-label="Pengaturan"
        onclick="switchTab('settings', 'Pengaturan')"
        title="Pengaturan"
        class="db-nav-item {{ $activeTab === 'settings' ? 'is-active' : '' }}"
      >
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
        <span class="db-nav-item__label">Pengaturan</span>
      </button>
    </div>
  </aside>

  <!-- MAIN WORKSPACE -->
  <div class="db-main">
@php
  $tabTitles = [
      'overview' => 'Ringkasan',
      'interns' => 'Data Peserta',
      'mentors' => 'Kelompok Bimbingan',
      'projects' => 'Proyek Akhir',
      'reviews' => 'Evaluasi',
      'archives' => 'Arsip Surat',
      'institutions' => 'Kampus & Jurusan',
      'users' => 'Pengguna',
      'profile' => 'Akun Saya',
      'settings' => 'Pengaturan',
  ];
@endphp
    <header class="db-top">
      <div class="db-top__left">
        <!-- Mobile-only drawer button (hidden on desktop so only sidebar has toggle) -->
        <button type="button" class="db-mobile-open-btn" onclick="toggleSidebar()" aria-label="Buka menu">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="18" y2="18"/></svg>
        </button>
        <div class="db-top__crumb" id="topBarCrumb" @if (isset($searchHints[$activeTab])) hidden @endif>
          <span class="db-top__title" id="topBarTitle">{{ $tabTitles[$activeTab] ?? 'Dashboard' }}</span>
          <span class="db-top__sep" aria-hidden="true">/</span>
          <span class="db-top__role">{{ $roleLabel }}{{ $user->mentorProfile ? ' · Fungsi ' . $user->mentorProfile->bps_division : '' }}</span>
        </div>
        <label class="db-search-box" for="topSearchInput" @if (! isset($searchHints[$activeTab])) hidden @endif>
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
          <input id="topSearchInput" type="search" placeholder="{{ $searchHints[$activeTab] ?? '' }}" aria-label="Cari di halaman ini" autocomplete="off">
          <span class="ui-kbd">/</span>
        </label>
      </div>

      <!-- Account in Top Bar (No duplicate "Kelola Akun" link) -->
      <div class="db-top__right">
        <button type="button" class="db-acct-btn" id="acctMenuBtn" onclick="toggleAccountMenu(event)" aria-expanded="false" aria-haspopup="menu">
          @if ($myPhoto)
            <img class="db-acct-photo" src="{{ $myPhoto }}" alt="">
          @else
            <span class="ui-avatar" style="width:22px;height:22px;font-size:10px;">{{ $initials }}</span>
          @endif
          <span class="db-acct-btn__name">{{ $user->name }}</span>
          <svg class="ic ic-svg ic-16" style="width:14px;height:14px;color:var(--u-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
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
        @if (session('status'))
          <div class="db-toast db-toast--ok">
            <span>{{ session('status') }}</span>
          </div>
        @endif

        @if ($errors->any())
          <div class="db-toast db-toast--err">
            <div>
              @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
              @endforeach
            </div>
          </div>
        @endif

        @if ($isLockedIntern)
          <div class="db-toast db-toast--warn" role="status">
            <span><strong>Mode Arsip (Hanya Baca):</strong> Masa magang Anda telah selesai. Anda tetap dapat masuk untuk melihat dan mengunduh riwayat, surat, proyek, serta evaluasi, namun seluruh fitur perubahan telah dikunci.</span>
          </div>
        @endif

        @if ($mustChangePassword)
          <div class="db-toast db-toast--warn" role="alert">
            <span><strong>Ganti Kata Sandi Default:</strong> Demi keamanan akun, ubah kata sandi default Anda di bawah ini sebelum menggunakan fitur PRISMA lainnya.</span>
          </div>
        @elseif ($needsOnboarding)
          <div class="db-toast db-toast--warn" role="alert">
            <span><strong>Wajib Lengkapi Data Diri:</strong> Isi dan simpan formulir data diri di bawah ini terlebih dahulu sebelum mengakses menu lainnya.</span>
          </div>
        @endif

        <!-- TAB: OVERVIEW -->
        <section data-tab-panel="overview" style="{{ $activeTab === 'overview' ? '' : 'display:none;' }}">
          @if (! $isLockedIntern && ! $needsOnboarding && $profileIncomplete && $user->internProfile?->status !== 'PENDING')
            <div class="db-toast db-toast--warn" style="margin-bottom:20px;">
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
    switchTab('overview', 'Ringkasan');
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
    const menu = document.getElementById('acctMenu');
    if (menu) menu.classList.toggle('is-open');
  }

  function closeAccountMenu() {
    const menu = document.getElementById('acctMenu');
    if (menu) menu.classList.remove('is-open');
  }

  document.addEventListener('click', function (e) {
    const menu = document.getElementById('acctMenu');
    const btn = document.getElementById('acctMenuBtn');
    if (menu && menu.classList.contains('is-open') && !menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
      menu.classList.remove('is-open');
    }
  });

  const searchInput = document.getElementById('topSearchInput');
  const topBarCrumb = document.getElementById('topBarCrumb');
  const topBarTitle = document.getElementById('topBarTitle');
  const searchHints = @json($searchHints);
  const tabTitles = @json($tabTitles);
  let currentTab = @json($activeTab);

  // Saring baris hanya di tab aktif, beri pesan saat kosong
  function filterRows(q) {
    const panel = document.querySelector('[data-tab-panel="' + currentTab + '"]');
    if (!panel) return;
    const rows = panel.querySelectorAll('[data-searchable-row]');
    let shown = 0;
    rows.forEach(row => {
      const hit = !q || row.getAttribute('data-searchable-row').toLowerCase().includes(q);
      row.style.display = hit ? '' : 'none';
      if (hit) shown++;
    });
    let empty = panel.querySelector(':scope > .db-search-empty');
    if (!empty) {
      empty = document.createElement('div');
      empty.className = 'db-search-empty';
      panel.appendChild(empty);
    }
    empty.textContent = 'Tidak ada hasil untuk "' + q + '" di halaman ini.';
    empty.hidden = !(q && rows.length && !shown);
  }

  function showTab(tabId) {
    const hasSearch = Boolean(searchHints[tabId]);
    if (searchInput) {
      searchInput.value = '';
      filterRows('');
      searchInput.placeholder = searchHints[tabId] || '';
      searchInput.closest('label').hidden = !hasSearch;
    }
    if (topBarCrumb) {
      topBarCrumb.hidden = hasSearch;
      if (topBarTitle) topBarTitle.textContent = tabTitles[tabId] || 'Dashboard';
    }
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

    const scroller = document.getElementById('dbScroll');
    if (scroller) scroller.scrollTop = 0;

    closeMobileSidebar();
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
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && searchInput && !searchInput.closest('label').hidden && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
      e.preventDefault();
      searchInput.focus();
    }
    if (e.key === 'Escape') {
      closeAccountMenu();
      closePdfPreview();
      // modal kata sandi sementara hanya ditutup lewat tombolnya, supaya tidak hilang sebelum dicatat
      document.querySelectorAll('.db-modal.is-open:not(#modalCredential)').forEach(m => m.classList.remove('is-open'));
    }
  });

  if (searchInput) {
    searchInput.addEventListener('input', function (e) {
      filterRows(e.target.value.trim().toLowerCase());
    });
  }
</script>
</body>
</html>
