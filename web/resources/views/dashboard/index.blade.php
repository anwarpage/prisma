<!doctype html>
<html lang="id" data-type="software" data-radius="soft" data-buttons="tonal">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Dashboard — PRISMA BPS Kabupaten Banjar</title>
<meta name="description" content="Workspace manajemen magang terpadu BPS Kabupaten Banjar.">
<link rel="icon" href="{{ asset('bps.avif') }}" type="image/avif">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400..600&family=Geist+Mono:wght@400..500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/system.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/base.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/window/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/files/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/ui/stat/fragment.css') }}">
<link rel="stylesheet" href="{{ asset('assets/diagrams/diagram.css') }}">
<link rel="stylesheet" href="{{ asset('assets/icons/icon.css') }}">
<style>
:root {
  --p-bg: #f8fafc;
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
}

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
  height: 100vh;
  height: 100dvh;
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

/* Single Collapse Button "<" inside Sidebar */
.db-collapse-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--u-line);
  background: var(--p-surface);
  color: var(--u-muted);
  font-family: var(--font-mono);
  font-size: 14px;
  font-weight: 600;
  line-height: 1;
  display: inline-grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
  transition: background-color 140ms var(--ease), color 140ms var(--ease), border-color 140ms var(--ease);
}

.db-collapse-btn:hover {
  background: var(--u-fill);
  color: var(--u-ink);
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

/* Sidebar Search */
.db-side__search {
  padding: 14px 14px 8px;
  flex-shrink: 0;
}

.db-search-box {
  height: 38px;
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
  padding: 8px 12px 16px;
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
  height: 26px;
  padding: 0 10px;
  border: 0;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font: 600 11px/1 var(--font-text);
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: var(--u-faint);
  cursor: pointer;
  user-select: none;
  border-radius: 6px;
  transition: color 140ms var(--ease);
}

.db-nav-group__head:hover {
  color: var(--u-muted);
}

.db-nav-group__chev {
  width: 13px;
  height: 13px;
  transition: transform 160ms var(--ease);
}

.db-nav-group.is-group-closed .db-nav-group__chev {
  transform: rotate(-90deg);
}

.db-nav-group.is-group-closed .db-nav-group__items {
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

.db-nav-item__count {
  margin-left: auto;
  padding: 2px 7px;
  border-radius: 999px;
  background: var(--u-fill);
  font-family: var(--font-mono);
  font-size: 11px;
  color: var(--u-muted);
  font-variant-numeric: tabular-nums;
}

.db-nav-item.is-active .db-nav-item__count {
  background: color-mix(in oklab, var(--p-accent) 14%, transparent);
  color: var(--p-accent);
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
body.is-collapsed .db-side__search,
body.is-collapsed .db-nav-group__head,
body.is-collapsed .db-nav-item__label,
body.is-collapsed .db-nav-item__count,
body.is-collapsed .db-collapse-btn {
  display: none;
}

body.is-collapsed .db-nav-group.is-group-closed .db-nav-group__items {
  display: flex;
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

/* Top Bar (Clean: Breadcrumb on Left, User Account on Right) */
.db-top {
  height: 60px;
  flex-shrink: 0;
  padding: 0 28px;
  background: var(--p-surface);
  border-bottom: 1px solid var(--u-line);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  z-index: 20;
}

.db-top__left {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.db-crumb {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13.5px;
  color: var(--u-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.db-crumb__root {
  color: var(--u-muted);
}

.db-crumb__sep {
  color: var(--u-faint);
}

.db-crumb__current {
  color: var(--u-ink);
  font-weight: 500;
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
  box-shadow: 0 12px 32px -8px rgb(15 23 42 / 0.12), 0 2px 6px rgb(15 23 42 / 0.04);
  padding: 6px;
  display: none;
  z-index: 50;
}

.db-acct-menu.is-open {
  display: block;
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
  color: #b91c1c;
}

.db-acct-menu__item--danger:hover {
  background: #fef2f2;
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
  overflow: hidden;
}

.db-card__head {
  padding: 15px 18px;
  border-bottom: 1px solid var(--u-line);
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.db-card__title {
  font-size: 14px;
  font-weight: 500;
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
  padding: 16px 18px;
  display: grid;
  gap: 6px;
}

.db-metric__label {
  font-size: 12px;
  color: var(--u-muted);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.db-metric__val {
  font-size: 24px;
  line-height: 1.15;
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
  transition: background-color 140ms var(--ease), border-color 140ms var(--ease);
}

.db-btn:hover {
  background: var(--u-fill);
}

.db-btn--primary {
  background: var(--p-accent);
  border-color: var(--p-accent);
  color: var(--p-accent-ink);
}

.db-btn--primary:hover {
  background: #00447a;
  border-color: #00447a;
}

.db-btn--danger {
  color: #b91c1c;
  border-color: #fecaca;
  background: #fff;
}

.db-btn--danger:hover {
  background: #fef2f2;
}

.db-btn--sm {
  height: 28px;
  padding: 0 9px;
  font-size: 12px;
  border-radius: 6px;
}

/* Progress Bar */
.db-bar {
  height: 5px;
  border-radius: 999px;
  background: var(--u-fill-2);
  overflow: hidden;
}

.db-bar > span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--p-accent);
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
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  color: #166534;
}

.db-toast--err {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #991b1b;
}

/* Modal Backdrop */
.db-modal {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: rgb(15 23 42 / 0.45);
  display: none;
  place-items: center;
  padding: 20px;
}

.db-modal.is-open {
  display: grid;
}

.db-modal__panel {
  width: 100%;
  max-width: 540px;
  max-height: calc(100dvh - 40px);
  overflow-y: auto;
  background: var(--p-surface);
  border: 1px solid var(--u-line);
  border-radius: 14px;
  box-shadow: 0 24px 48px -12px rgb(15 23 42 / 0.18);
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

  // Filament-style Grouped Navigation (Kelola Akun only once here, Pengaturan at bottom footer)
  $navGroups = [
      [
          'group' => 'Utama',
          'items' => [
              [
                  'id' => 'overview',
                  'label' => 'Ringkasan',
                  'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN'],
                  'count' => null,
              ],
          ],
      ],
      [
          'group' => 'Manajemen Magang',
          'items' => [
              [
                  'id' => 'interns',
                  'label' => 'Data Peserta',
                  'roles' => ['SUPER_ADMIN', 'MENTOR'],
                  'count' => $interns->count(),
              ],
              [
                  'id' => 'archives',
                  'label' => 'Arsip Surat PDF',
                  'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN'],
                  'count' => $letters->count(),
              ],
              [
                  'id' => 'projects',
                  'label' => 'Proyek Akhir',
                  'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN'],
                  'count' => null,
              ],
          ],
      ],
      [
          'group' => 'Evaluasi & Referensi',
          'items' => [
              [
                  'id' => 'reviews',
                  'label' => 'Evaluasi Review',
                  'roles' => ['SUPER_ADMIN', 'MENTOR', 'INTERN'],
                  'count' => $visibleReviews->count(),
              ],
              [
                  'id' => 'institutions',
                  'label' => 'Kampus & Jurusan',
                  'roles' => ['SUPER_ADMIN', 'MENTOR'],
                  'count' => $institutions->count(),
              ],
          ],
      ],
      [
          'group' => 'Administrasi Sistem',
          'items' => [
              [
                  'id' => 'mentors',
                  'label' => 'Kelola Akun & Bimbingan',
                  'roles' => ['SUPER_ADMIN', 'MENTOR'],
                  'count' => $mentors->count(),
              ],
          ],
      ],
  ];

  $allLabels = collect($navGroups)
      ->pluck('items')
      ->flatten(1)
      ->pluck('label', 'id')
      ->put('profile', 'Pengaturan');

  $activeLabel = $allLabels->get($activeTab, 'Ringkasan');
  $initials = collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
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
          <span class="db-brand-btn__expand" aria-hidden="true">&gt;</span>
        </span>
        <span class="db-logo__text">PRISMA</span>
      </button>

      <!-- Single Sidebar Toggle Button using "<" -->
      <button type="button" class="db-collapse-btn" onclick="toggleSidebar()" title="Tutup panel sidebar" aria-label="Tutup sidebar">
        &lt;
      </button>
    </div>

    <div class="db-side__search">
      <label class="db-search-box" for="sidebarSearchInput">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="sidebarSearchInput" type="search" placeholder="Cari menu atau peserta..." autocomplete="off">
        <span class="ui-kbd">/</span>
      </label>
    </div>

    <nav class="db-side__scroll" id="sidebarNavList">
      @foreach ($navGroups as $gIndex => $group)
        @php
          $groupItems = array_values(array_filter($group['items'], fn ($item) => in_array($user->role, $item['roles'], true)));
        @endphp
        @if (count($groupItems) > 0)
          <div class="db-nav-group" data-nav-group="{{ $gIndex }}">
            <button type="button" class="db-nav-group__head" onclick="toggleNavGroup(this)">
              <span>{{ $group['group'] }}</span>
              <svg class="db-nav-group__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>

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
                  @if ($item['count'] !== null)
                    <span class="db-nav-item__count">{{ $item['count'] }}</span>
                  @endif
                </button>
              @endforeach
            </div>
          </div>
        @endif
      @endforeach
    </nav>

    <!-- Pinned Footer in Sidebar: Pengaturan (Settings) -->
    <div class="db-side__foot">
      <button
        type="button"
        data-nav-id="profile"
        data-nav-label="Pengaturan"
        onclick="switchTab('profile', 'Pengaturan')"
        title="Pengaturan"
        class="db-nav-item {{ $activeTab === 'profile' ? 'is-active' : '' }}"
      >
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/></svg>
        <span class="db-nav-item__label">Pengaturan</span>
      </button>
    </div>
  </aside>

  <!-- MAIN WORKSPACE -->
  <div class="db-main">
    <header class="db-top">
      <div class="db-top__left">
        <!-- Mobile-only drawer button (hidden on desktop so only sidebar has toggle) -->
        <button type="button" class="db-mobile-open-btn" onclick="toggleSidebar()" aria-label="Buka menu">&gt;</button>
        <nav class="db-crumb" aria-label="Breadcrumb">
          <span class="db-crumb__root">PRISMA</span>
          <span class="db-crumb__sep">/</span>
          <span id="breadcrumbCurrent" class="db-crumb__current">{{ $activeLabel }}</span>
        </nav>
      </div>

      <!-- Account in Top Bar (No duplicate "Kelola Akun" link) -->
      <div class="db-top__right">
        <button type="button" class="db-acct-btn" id="acctMenuBtn" onclick="toggleAccountMenu(event)" aria-expanded="false">
          <span class="ui-avatar" style="width:22px;height:22px;font-size:10px;">{{ $initials }}</span>
          <span>{{ $user->name }}</span>
          <svg class="ic ic-svg ic-16" style="width:14px;height:14px;color:var(--u-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
        </button>

        <div class="db-acct-menu" id="acctMenu">
          <div class="db-acct-menu__head">
            <div class="db-acct-menu__name">{{ $user->name }}</div>
            <div class="db-acct-menu__email">{{ $user->email }} · {{ $roleLabel }}</div>
          </div>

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

        <!-- TAB: OVERVIEW -->
        <section data-tab-panel="overview" style="{{ $activeTab === 'overview' ? '' : 'display:none;' }}">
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

        <!-- TAB: PROJECTS -->
        <section data-tab-panel="projects" style="{{ $activeTab === 'projects' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-projects')
        </section>

        <!-- TAB: REVIEWS -->
        <section data-tab-panel="reviews" style="{{ $activeTab === 'reviews' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-reviews')
        </section>

        <!-- TAB: PENGATURAN -->
        <section data-tab-panel="profile" style="{{ $activeTab === 'profile' ? '' : 'display:none;' }}">
          @include('dashboard.partials.tab-profile')
        </section>
      </div>
    </main>
  </div>
</div>

<!-- GLOBAL MODAL: PREVIEW PDF (For Surat Pengantar & CV) -->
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

@if ($user->isSuperAdmin() || $user->isMentor())
  @include('dashboard.partials.modals')
@endif

<script type="module" src="{{ asset('assets/diagrams/mount.js') }}"></script>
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

  function toggleNavGroup(btn) {
    const group = btn.closest('.db-nav-group');
    if (group) group.classList.toggle('is-group-closed');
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

  function switchTab(tabId, label) {
    document.querySelectorAll('[data-tab-panel]').forEach(panel => {
      panel.style.display = panel.getAttribute('data-tab-panel') === tabId ? '' : 'none';
    });

    document.querySelectorAll('[data-nav-id]').forEach(btn => {
      btn.classList.toggle('is-active', btn.getAttribute('data-nav-id') === tabId);
    });

    const crumb = document.getElementById('breadcrumbCurrent');
    if (crumb && label) crumb.textContent = label;

    const scroller = document.getElementById('dbScroll');
    if (scroller) scroller.scrollTop = 0;

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tabId);
    window.history.replaceState({}, '', url.toString());

    closeMobileSidebar();
  }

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

  function closePdfPreview() {
    const frame = document.getElementById('pdfPreviewFrame');
    if (frame) frame.src = 'about:blank';
    closeModal('modalPreviewPdf');
  }

  const searchInput = document.getElementById('sidebarSearchInput');
  document.addEventListener('keydown', function (e) {
    if (e.key === '/' && document.activeElement !== searchInput && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName)) {
      e.preventDefault();
      if (document.body.classList.contains('is-collapsed') && window.innerWidth > 960) {
        toggleSidebar();
      }
      searchInput?.focus();
    }
    if (e.key === 'Escape') {
      closeAccountMenu();
      closePdfPreview();
      document.querySelectorAll('.db-modal.is-open').forEach(m => m.classList.remove('is-open'));
    }
  });

  if (searchInput) {
    searchInput.addEventListener('input', function (e) {
      const q = e.target.value.trim().toLowerCase();
      document.querySelectorAll('#sidebarNavList [data-nav-id]').forEach(btn => {
        const label = (btn.getAttribute('data-nav-label') || '').toLowerCase();
        btn.style.display = (!q || label.includes(q)) ? '' : 'none';
      });
      document.querySelectorAll('[data-searchable-row]').forEach(row => {
        const text = (row.getAttribute('data-searchable-row') || '').toLowerCase();
        row.style.display = (!q || text.includes(q)) ? '' : 'none';
      });
    });
  }
</script>
</body>
</html>
