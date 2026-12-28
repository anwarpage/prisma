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
<link href="https://fonts.googleapis.com/css2?family=Public+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
@env('local')
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
@endenv
<style>
:root {
  --bps-blue: #005596; --bps-navy: #003366; --bps-sky: #0093dd; --bps-green: #6cbe45; --bps-orange: #f7941e;
  --p-bg: #f8fafc; --p-surface: #ffffff; --p-ink: #0f172a; --p-muted: #475569;
  --il-line: #e2e8f0; --error: #b91c1c;
  --s-2: 8px; --s-3: 12px; --s-4: 16px; --s-5: 24px; --s-6: 32px;
  --r-sm: 8px; --t-small: 14px;
  --ease: cubic-bezier(.2, .8, .2, 1); --m-in: 150ms;
  --font-display: "Public Sans", system-ui, -apple-system, sans-serif;
  --font-text: "Public Sans", system-ui, -apple-system, sans-serif;
  --font-mono: "JetBrains Mono", ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace;
}
*, *::before, *::after { box-sizing: border-box; }
html, body { margin: 0; font: 400 16px/1.5 var(--font-text); background: #ffffff; color: var(--p-ink); -webkit-font-smoothing: antialiased; }
a:focus-visible, button:focus-visible, summary:focus-visible { outline: 2px solid var(--bps-blue); outline-offset: 2px; }
.skip-link { position: absolute; left: -9999px; top: 8px; z-index: 50; padding: 10px 14px; border-radius: 8px; background: var(--bps-navy); color: #ffffff; font: 600 14px/1 var(--font-text); text-decoration: none; }
.skip-link:focus { left: 12px; }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }

/* Hairline progress bar di tepi atas, selaras dengan .db-nav-progress di dashboard */
.login-progress {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 2.5px;
  z-index: 60;
  pointer-events: none;
  opacity: 0;
  transition: opacity 180ms var(--ease);
}
.login-progress.is-active {
  opacity: 1;
}
.login-progress__bar {
  height: 100%;
  width: 100%;
  transform-origin: 0 50%;
  transform: scaleX(0);
  background: linear-gradient(90deg, var(--bps-blue), var(--bps-sky));
  box-shadow: 0 0 10px rgb(0 147 221 / .5);
  transition: transform 240ms cubic-bezier(.22, 1, .36, 1), background-color 200ms var(--ease);
}
.login-progress.is-success .login-progress__bar {
  background: linear-gradient(90deg, #15803d, var(--bps-green));
  box-shadow: 0 0 10px rgb(108 190 69 / .55);
}

.form { display: grid; }
.field { display: grid; }
.field :is(input)[aria-invalid="true"] { border-color: var(--error) !important; box-shadow: 0 0 0 3px rgb(185 28 28 / .12); }
.field__error { margin: 2px 0 0; font: 500 13.5px/1.4 var(--font-text); color: var(--error); }
.field__error[hidden],
.login-alert[hidden] { display: none; }
.btn { display: inline-flex; align-items: center; justify-content: center; border: 1px solid transparent; font: 600 15.5px/1 var(--font-text); cursor: pointer; transition: background-color 180ms var(--ease), border-color 180ms var(--ease), box-shadow 180ms var(--ease), transform 90ms var(--ease); }
.btn:active:not([disabled]) { transform: scale(.985); }
.btn--primary { background: var(--bps-blue); color: #ffffff; }
.btn--primary:hover:not([disabled]) { background: var(--bps-navy); }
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
  letter-spacing: -0.03em;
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

/* Floating Toast Stack (selaras dengan .db-toast-stack di dashboard) */
.login-toast-stack {
  position: fixed;
  top: 20px;
  right: clamp(16px, 2.5vw, 32px);
  z-index: 70;
  display: flex;
  flex-direction: column;
  gap: 10px;
  width: min(390px, calc(100vw - 32px));
  pointer-events: none;
}
.login-toast {
  position: relative;
  overflow: hidden;
  pointer-events: auto;
  display: flex;
  align-items: flex-start;
  gap: 11px;
  padding: 13px 14px 16px;
  border-radius: 11px;
  background: #ffffff;
  border: 1px solid #e2e8f0;
  box-shadow: 0 14px 32px -8px rgb(15 23 42 / .18), 0 2px 8px rgb(15 23 42 / .06);
  color: var(--p-ink);
  font-size: 13.5px;
  line-height: 1.48;
  opacity: 0;
  transform: translateX(18px) scale(.98);
  transition: opacity 190ms var(--ease), transform 210ms var(--ease);
}
.login-toast.is-shown { opacity: 1; transform: translateX(0) scale(1); }
.login-toast.is-leaving { opacity: 0; transform: translateX(16px) scale(.97); }
.login-toast__icon {
  width: 26px;
  height: 26px;
  border-radius: 8px;
  display: inline-grid;
  place-items: center;
  flex-shrink: 0;
  margin-top: -1px;
}
.login-toast--ok .login-toast__icon { background: #f0fdf4; color: #15803d; }
.login-toast--info .login-toast__icon { background: #eff6ff; color: var(--bps-blue); }
.login-toast__body { flex: 1; min-width: 0; font-weight: 500; color: var(--p-ink); }
.login-toast__close {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  border: 0;
  background: transparent;
  color: #94a3b8;
  display: inline-grid;
  place-items: center;
  cursor: pointer;
  flex-shrink: 0;
  margin: -2px -4px 0 0;
  transition: background-color 120ms var(--ease), color 120ms var(--ease);
}
.login-toast__close:hover { background: #f1f5f9; color: var(--p-ink); }
.login-toast__bar {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 0;
  height: 3px;
  background: #f1f5f9;
}
.login-toast__fill {
  display: block;
  width: 100%;
  height: 100%;
  transform-origin: left center;
  animation: login-toast-countdown var(--toast-ms, 5200ms) linear forwards;
}
.login-toast--ok .login-toast__fill { background: #16a34a; }
.login-toast--info .login-toast__fill { background: var(--bps-blue); }
.login-toast.is-paused .login-toast__fill { animation-play-state: paused; }
@keyframes login-toast-countdown {
  from { transform: scaleX(1); }
  to { transform: scaleX(0); }
}
@media (prefers-reduced-motion: reduce) {
  .login-toast { transform: none; }
}
@media (max-width: 639px) {
  .login-toast-stack { top: 68px; left: 14px; right: 14px; width: auto; }
}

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

/* Tombol CTA utama (3-state morph: idle -> loading -> success) & opsi SSO BPS */
.login-card .btn {
  width: 100%;
  height: 46px;
  border-radius: 10px;
  padding-inline: var(--s-4);
  font-weight: 600;
}
.login-form .field,
.login-form .login-meta {
  transition: opacity 180ms var(--ease);
}
.login-form[data-submitting="true"] .field,
.login-form[data-submitting="true"] .login-meta {
  opacity: .64;
  pointer-events: none;
}
.login-submit {
  position: relative;
  display: grid;
  place-items: center;
  overflow: hidden;
  box-shadow: inset 0 1px 0 rgb(255 255 255 / .18), 0 1px 2px rgb(0 51 102 / .14);
  border-color: color-mix(in srgb, var(--bps-navy) 32%, var(--bps-blue));
}
.login-submit::after {
  content: "";
  position: absolute;
  inset: 0;
  background: linear-gradient(105deg, transparent 22%, rgb(255 255 255 / .16) 50%, transparent 78%);
  transform: translateX(-110%);
  opacity: 0;
  pointer-events: none;
}
.login-submit[data-state="loading"] {
  background: var(--bps-navy);
  border-color: var(--bps-navy);
  cursor: progress;
  box-shadow: inset 0 1px 0 rgb(255 255 255 / .12), 0 2px 8px rgb(0 51 102 / .2);
}
.login-submit[data-state="loading"]::after {
  opacity: 1;
  animation: login-sheen 1.25s var(--ease) infinite;
}
.login-submit[data-state="success"] {
  background: #15803d;
  border-color: #166534;
  cursor: default;
  box-shadow: inset 0 1px 0 rgb(255 255 255 / .22), 0 4px 12px rgb(21 128 61 / .28);
}
.login-submit__state {
  grid-area: 1 / 1;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  white-space: nowrap;
  opacity: 0;
  transform: translateY(9px);
  pointer-events: none;
  transition: opacity 180ms var(--ease), transform 220ms cubic-bezier(.22, 1, .36, 1);
}
.login-submit[data-state="idle"] .login-submit__state--idle,
.login-submit[data-state="loading"] .login-submit__state--loading,
.login-submit[data-state="success"] .login-submit__state--success {
  opacity: 1;
  transform: translateY(0);
}
.login-submit[data-state="loading"] .login-submit__state--idle,
.login-submit[data-state="success"] .login-submit__state--idle,
.login-submit[data-state="success"] .login-submit__state--loading {
  transform: translateY(-9px);
}
.login-submit__arrow {
  width: 15px;
  height: 15px;
  flex: none;
  transition: transform 150ms var(--ease);
}
@media (hover: hover) and (pointer: fine) {
  .login-submit[data-state="idle"]:hover .login-submit__arrow {
    transform: translateX(3px);
  }
}
.login-spinner {
  width: 16px;
  height: 16px;
  flex: none;
  border-radius: 999px;
  border: 2px solid rgb(255 255 255 / .32);
  border-top-color: #ffffff;
  animation: login-spin 640ms linear infinite;
}
.login-check {
  width: 17px;
  height: 17px;
  flex: none;
}
.login-check path {
  stroke-dasharray: 26;
  stroke-dashoffset: 26;
  transition: stroke-dashoffset 280ms cubic-bezier(.22, 1, .36, 1) 70ms;
}
.login-submit[data-state="success"] .login-check path {
  stroke-dashoffset: 0;
}

@keyframes login-spin {
  to { transform: rotate(360deg); }
}
@keyframes login-sheen {
  0% { transform: translateX(-110%); }
  100% { transform: translateX(110%); }
}
@keyframes login-shake {
  0%, 100% { transform: translateX(0); }
  20% { transform: translateX(-5px); }
  45% { transform: translateX(4px); }
  70% { transform: translateX(-3px); }
  88% { transform: translateX(2px); }
}
@keyframes login-card-enter {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
@keyframes login-media-enter {
  from { transform: scale(1.035); }
  to { transform: scale(1); }
}
@keyframes login-brand-enter {
  from { opacity: 0; transform: translateY(6px); }
  to { opacity: 1; transform: translateY(0); }
}
.login-form.is-shake {
  animation: login-shake 320ms var(--ease);
}
.login-card.is-leaving {
  opacity: 0;
  transform: translateY(-6px);
  transition: opacity 200ms var(--ease), transform 200ms var(--ease);
}
@media (prefers-reduced-motion: no-preference) {
  @view-transition {
    navigation: auto;
  }
  .login-frame__img {
    animation: login-media-enter 720ms cubic-bezier(.22, 1, .36, 1) both;
  }
  .login-frame__brand {
    animation: login-brand-enter 420ms cubic-bezier(.22, 1, .36, 1) 80ms both;
  }
  .login-card {
    animation: login-card-enter 380ms cubic-bezier(.22, 1, .36, 1) both;
  }
}
@media (prefers-reduced-motion: reduce) {
  .login-submit::after { display: none; }
  .login-submit__state,
  .login-submit__arrow,
  .login-check path,
  .login-card.is-leaving { transition: opacity 120ms linear; transform: none !important; }
  .login-form.is-shake { animation: none; }
  .login-check path { stroke-dashoffset: 0; }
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
.login-demo__ic {
  color: #64748b;
  flex-shrink: 0;
}
.login-demo[open] summary {
  border-bottom: 1px dashed #cbd5e1;
}
.login-demo[open] .login-demo__ic--plus { display: none; }
.login-demo:not([open]) .login-demo__ic--minus { display: none; }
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
<div id="loginProgress" class="login-progress" aria-hidden="true">
  <div id="loginProgressBar" class="login-progress__bar"></div>
</div>
<div id="loginToastStack" class="login-toast-stack" aria-live="polite" aria-atomic="false"></div>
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
          <x-ui.icon name="chevron-left" size="15" />
          <span>Beranda</span>
        </a>
      </header>

      <div class="login-panel__body">
      <div class="login-card">
        <div class="login-head">
          <h1 id="login-h">Masuk</h1>
          <p>Masukkan email dan kata sandi yang terdaftar.</p>
        </div>

        @if ($errors->any() && !$errors->has('email') && !$errors->has('password'))
          <div class="login-alert login-alert--err" id="loginAlertGeneral" role="alert">
            @foreach ($errors->all() as $error)
              <div>{{ $error }}</div>
            @endforeach
          </div>
        @else
          <div class="login-alert login-alert--err" id="loginAlertGeneral" role="alert" hidden></div>
        @endif

        <form id="loginForm" action="{{ route('login.submit') }}" method="POST" class="form login-form">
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
            <p class="field__error" id="email-err" @unless($errors->has('email')) hidden @endunless>@error('email'){{ $message }}@enderror</p>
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
                <x-ui.icon name="eye" size="18" class="ic-eye-open" />
                <x-ui.icon name="eye-off" size="18" class="ic-eye-shut" />
              </button>
            </div>
            <p class="field__error" id="password-err" @unless($errors->has('password')) hidden @endunless>@error('password'){{ $message }}@enderror</p>
          </div>

          <div class="login-meta">
            <label class="login-remember">
              <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
              <span>Ingat saya</span>
            </label>
            <a class="login-link login-forgot" href="{{ route('panduan') }}#faq">Lupa kata sandi?</a>
          </div>

          <button type="submit" id="loginSubmitBtn" class="btn btn--primary login-submit" data-state="idle" aria-busy="false">
            <span class="login-submit__state login-submit__state--idle">
              <span>Masuk</span>
              <x-ui.icon name="arrow-right" size="15" class="login-submit__arrow" />
            </span>
            <span class="login-submit__state login-submit__state--loading" aria-hidden="true">
              <span class="login-spinner"></span>
              <span>Memverifikasi...</span>
            </span>
            <span class="login-submit__state login-submit__state--success" aria-hidden="true">
              <x-ui.icon name="check" size="17" class="login-check" />
              <span>Berhasil masuk</span>
            </span>
          </button>
          <span class="sr-only" id="loginLiveStatus" role="status" aria-live="polite"></span>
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
            <summary>
              <span>Akun uji coba lokal</span>
              <x-ui.icon name="plus" size="15" class="login-demo__ic login-demo__ic--plus" />
              <x-ui.icon name="minus" size="15" class="login-demo__ic login-demo__ic--minus" />
            </summary>
            <div class="login-demo__list">
              <p class="login-demo__hint">Klik akun untuk mengisi email dan kata sandi (<code>password</code>) secara otomatis.</p>
              <button type="button" class="login-demo__item" data-demo-email="andi.pratama@bps.go.id">
                <span>Super Admin (Prakom)</span><code>andi.pratama@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="ahmad.zaki@bps.go.id">
                <span>Kepala BPS</span><code>ahmad.zaki@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="siti.rahmawati@bps.go.id">
                <span>Admin Administrasi</span><code>siti.rahmawati@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="rina.wulandari@bps.go.id">
                <span>Pembimbing</span><code>rina.wulandari@bps.go.id</code>
              </button>
              <button type="button" class="login-demo__item" data-demo-email="kaspul.anwar@mhs.ulm.ac.id">
                <span>Peserta Magang</span><code>kaspul.anwar@mhs.ulm.ac.id</code>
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

  (() => {
    const stack = document.getElementById('loginToastStack');
    const initialMsg = @json(session('logout_farewell') ?? session('status'));
    if (!stack || !initialMsg) return;

    @php
      $loginToastIcons = [
          'ok' => svg('lucide-check', 'ic ic-svg ic-16', ['width' => 16, 'height' => 16, 'aria-hidden' => 'true'])->toHtml(),
          'close' => svg('lucide-x', 'ic ic-svg ic-14', ['width' => 14, 'height' => 14, 'aria-hidden' => 'true'])->toHtml(),
      ];
    @endphp
    const icons = @json($loginToastIcons);

    function showLoginToast(message, tone, duration) {
      const ms = Number(duration) || 5200;
      const el = document.createElement('div');
      el.className = 'login-toast login-toast--' + (tone || 'ok');
      el.setAttribute('role', 'status');
      el.style.setProperty('--toast-ms', ms + 'ms');

      const iconWrap = document.createElement('span');
      iconWrap.className = 'login-toast__icon';
      iconWrap.innerHTML = icons.ok;

      const body = document.createElement('div');
      body.className = 'login-toast__body';
      body.textContent = String(message);

      const closeBtn = document.createElement('button');
      closeBtn.type = 'button';
      closeBtn.className = 'login-toast__close';
      closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
      closeBtn.innerHTML = icons.close;

      const bar = document.createElement('div');
      bar.className = 'login-toast__bar';
      const fill = document.createElement('span');
      fill.className = 'login-toast__fill';
      bar.appendChild(fill);

      el.append(iconWrap, body, closeBtn, bar);
      stack.appendChild(el);

      let remaining = ms;
      let startedAt = Date.now();
      let timer = null;
      let dismissed = false;

      function dismiss() {
        if (dismissed) return;
        dismissed = true;
        clearTimeout(timer);
        el.classList.add('is-leaving');
        setTimeout(() => el.remove(), 220);
      }
      function startTimer() {
        startedAt = Date.now();
        clearTimeout(timer);
        timer = setTimeout(dismiss, remaining);
        el.classList.remove('is-paused');
      }
      function pauseTimer() {
        if (dismissed) return;
        clearTimeout(timer);
        remaining = Math.max(0, remaining - (Date.now() - startedAt));
        el.classList.add('is-paused');
      }

      closeBtn.addEventListener('click', dismiss);
      el.addEventListener('mouseenter', pauseTimer);
      el.addEventListener('mouseleave', startTimer);
      el.addEventListener('focusin', pauseTimer);
      el.addEventListener('focusout', startTimer);

      requestAnimationFrame(() => {
        el.classList.add('is-shown');
        startTimer();
      });
    }

    showLoginToast(initialMsg, 'ok', 5200);
  })();

  (() => {
    const form = document.getElementById('loginForm');
    const btn = document.getElementById('loginSubmitBtn');
    const card = document.querySelector('.login-card');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const emailErr = document.getElementById('email-err');
    const passwordErr = document.getElementById('password-err');
    const generalAlert = document.getElementById('loginAlertGeneral');
    const liveStatus = document.getElementById('loginLiveStatus');
    const progressWrap = document.getElementById('loginProgress');
    const progressBar = document.getElementById('loginProgressBar');

    if (!form || !btn || typeof window.fetch !== 'function') return;

    const prefersReducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

    let isSubmitting = false;
    let trickleTimer = null;
    let hideTimer = null;

    function startProgress() {
      if (!progressWrap || !progressBar) return;
      clearTimeout(hideTimer);
      clearInterval(trickleTimer);
      progressWrap.classList.remove('is-success');
      progressBar.style.transition = 'none';
      progressBar.style.transform = 'scaleX(0)';
      void progressBar.offsetWidth;
      progressWrap.classList.add('is-active');
      progressBar.style.transition = 'transform 220ms cubic-bezier(.22, 1, .36, 1)';
      let pct = 0.24;
      progressBar.style.transform = `scaleX(${pct})`;
      trickleTimer = setInterval(() => {
        pct = Math.min(0.86, pct + (0.86 - pct) * 0.22);
        progressBar.style.transform = `scaleX(${pct})`;
      }, 160);
    }

    function finishProgress(success) {
      if (!progressWrap || !progressBar) return;
      clearInterval(trickleTimer);
      if (success) {
        progressWrap.classList.add('is-success');
        progressBar.style.transition = 'transform 160ms var(--ease)';
        progressBar.style.transform = 'scaleX(1)';
        return;
      }
      progressBar.style.transition = 'transform 140ms var(--ease)';
      progressBar.style.transform = 'scaleX(1)';
      hideTimer = setTimeout(() => {
        progressWrap.classList.remove('is-active', 'is-success');
        setTimeout(() => {
          if (!progressWrap.classList.contains('is-active')) {
            progressBar.style.transition = 'none';
            progressBar.style.transform = 'scaleX(0)';
          }
        }, 180);
      }, 120);
    }

    function setButtonState(state) {
      btn.dataset.state = state;
      btn.setAttribute('aria-busy', state === 'loading' ? 'true' : 'false');
      btn.disabled = state !== 'idle';
      form.dataset.submitting = state === 'idle' ? 'false' : 'true';
    }

    function clearFieldError(input, errEl) {
      if (!input || !errEl) return;
      input.removeAttribute('aria-invalid');
      input.removeAttribute('aria-describedby');
      errEl.textContent = '';
      errEl.hidden = true;
    }

    function setFieldError(input, errEl, message) {
      if (!input || !errEl) return;
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', errEl.id);
      errEl.textContent = message;
      errEl.hidden = false;
    }

    function clearAllErrors() {
      clearFieldError(emailInput, emailErr);
      clearFieldError(passwordInput, passwordErr);
      if (generalAlert) {
        generalAlert.textContent = '';
        generalAlert.hidden = true;
      }
    }

    function showGeneralError(message) {
      if (!generalAlert) return;
      generalAlert.textContent = message;
      generalAlert.hidden = false;
    }

    function triggerShake() {
      if (prefersReducedMotion()) return;
      form.classList.remove('is-shake');
      void form.offsetWidth;
      form.classList.add('is-shake');
    }

    function resetToIdle() {
      isSubmitting = false;
      clearInterval(trickleTimer);
      clearTimeout(hideTimer);
      setButtonState('idle');
      card?.classList.remove('is-leaving');
      progressWrap?.classList.remove('is-active', 'is-success');
      if (progressBar) {
        progressBar.style.transition = 'none';
        progressBar.style.transform = 'scaleX(0)';
      }
    }

    emailInput?.addEventListener('input', () => {
      if (emailInput.getAttribute('aria-invalid') === 'true') {
        clearFieldError(emailInput, emailErr);
      }
    });
    passwordInput?.addEventListener('input', () => {
      if (passwordInput.getAttribute('aria-invalid') === 'true') {
        clearFieldError(passwordInput, passwordErr);
      }
    });

    window.addEventListener('pageshow', () => {
      if (isSubmitting || btn.dataset.state !== 'idle' || card?.classList.contains('is-leaving')) {
        resetToIdle();
      }
    });

    form.addEventListener('submit', async (event) => {
      if (isSubmitting) {
        event.preventDefault();
        return;
      }
      if (!form.checkValidity()) {
        return;
      }

      event.preventDefault();
      isSubmitting = true;
      clearAllErrors();

      const payload = new FormData(form);
      const startedAt = performance.now();
      const minVerifyMs = prefersReducedMotion() ? 0 : 320;
      const successHoldMs = prefersReducedMotion() ? 60 : 340;
      const leaveFadeMs = prefersReducedMotion() ? 0 : 180;

      setButtonState('loading');
      startProgress();
      if (liveStatus) liveStatus.textContent = 'Memverifikasi kredensial akun Anda...';

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: payload,
          credentials: 'same-origin',
        });

        const elapsed = performance.now() - startedAt;
        if (elapsed < minVerifyMs) {
          await wait(minVerifyMs - elapsed);
        }

        const contentType = response.headers.get('content-type') || '';
        const data = contentType.includes('application/json') ? await response.json() : null;

        if (response.ok && data?.ok && data.redirect) {
          finishProgress(true);
          setButtonState('success');
          if (liveStatus) liveStatus.textContent = 'Berhasil masuk. Membuka dashboard PRISMA...';

          await wait(successHoldMs);
          if (leaveFadeMs > 0) {
            card?.classList.add('is-leaving');
            await wait(leaveFadeMs);
          }
          window.location.assign(data.redirect);
          return;
        }

        if (response.status === 419) {
          finishProgress(false);
          setButtonState('idle');
          isSubmitting = false;
          showGeneralError('Sesi halaman telah kedaluwarsa. Memuat ulang halaman...');
          if (liveStatus) liveStatus.textContent = 'Sesi halaman kedaluwarsa, memuat ulang.';
          await wait(700);
          window.location.reload();
          return;
        }

        finishProgress(false);
        setButtonState('idle');
        isSubmitting = false;

        if (response.status === 422 && data?.errors) {
          const emailMsg = data.errors.email?.[0];
          const passMsg = data.errors.password?.[0];
          if (emailMsg) setFieldError(emailInput, emailErr, emailMsg);
          if (passMsg) setFieldError(passwordInput, passwordErr, passMsg);
          if (!emailMsg && !passMsg) {
            showGeneralError(data.message || 'Email atau kata sandi tidak valid.');
          }
          if (liveStatus) liveStatus.textContent = emailMsg || passMsg || data.message || 'Gagal masuk.';
          triggerShake();

          if (passMsg) {
            passwordInput?.focus();
            passwordInput?.select();
          } else if (emailMsg && emailInput?.value) {
            passwordInput?.focus();
            passwordInput?.select();
          } else {
            emailInput?.focus();
          }
          return;
        }

        const fallbackMsg = data?.message
          || (response.status === 429
            ? 'Terlalu banyak percobaan masuk. Coba lagi sebentar lagi.'
            : 'Terjadi kendala saat memproses permintaan masuk. Silakan coba lagi.');
        showGeneralError(fallbackMsg);
        if (liveStatus) liveStatus.textContent = fallbackMsg;
        triggerShake();
      } catch (_) {
        finishProgress(false);
        setButtonState('idle');
        isSubmitting = false;
        const netMsg = 'Tidak dapat terhubung ke server. Periksa koneksi Anda lalu coba lagi.';
        showGeneralError(netMsg);
        if (liveStatus) liveStatus.textContent = netMsg;
        triggerShake();
      }
    });
  })();
</script>
</body>
</html>
