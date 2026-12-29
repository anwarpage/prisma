<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Verifikasi 2 Langkah — PRISMA BPS Kabupaten Banjar</title>
<link rel="icon" href="{{ asset('assets/logos/bps-icon.avif') }}" type="image/avif">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root {
  --bps-blue: #005596;
  --bps-navy: #003366;
  --p-bg: #f1f3f6;
  --p-surface: #ffffff;
  --p-ink: #0f172a;
  --p-muted: #526071;
  --line: #e2e8f0;
  --danger: #b91c1c;
  --danger-bg: #fef2f2;
  --danger-line: #fecaca;
}
*, *::before, *::after { box-sizing: border-box; }
body {
  margin: 0;
  min-height: 100vh;
  display: grid;
  place-items: center;
  padding: 24px;
  background: var(--p-bg);
  color: var(--p-ink);
  font-family: "Public Sans", system-ui, -apple-system, sans-serif;
  -webkit-font-smoothing: antialiased;
}
.tfa-card {
  width: 100%;
  max-width: 440px;
  background: var(--p-surface);
  border: 1px solid var(--line);
  border-radius: 16px;
  padding: 32px 28px;
  box-shadow: 0 12px 32px -12px rgb(15 23 42 / 0.12);
  display: grid;
  gap: 20px;
}
.tfa-brand {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-weight: 700;
  font-size: 16px;
  color: var(--bps-navy);
}
.tfa-brand img { width: 28px; height: 24px; object-fit: contain; }
h1 {
  margin: 0;
  font-size: 21px;
  font-weight: 700;
  color: var(--bps-navy);
  letter-spacing: -0.02em;
}
.tfa-sub {
  margin: 6px 0 0;
  font-size: 13.5px;
  line-height: 1.55;
  color: var(--p-muted);
}
.tfa-alert {
  padding: 11px 13px;
  border-radius: 10px;
  background: var(--danger-bg);
  border: 1px solid var(--danger-line);
  color: var(--danger);
  font-size: 13px;
  font-weight: 500;
}
.tfa-field {
  display: grid;
  gap: 7px;
}
.tfa-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--bps-navy);
}
.tfa-input {
  width: 100%;
  height: 48px;
  padding: 0 14px;
  border-radius: 10px;
  border: 1.5px solid #cbd5e1;
  font-family: "JetBrains Mono", ui-monospace, monospace;
  font-size: 22px;
  font-weight: 700;
  letter-spacing: 0.28em;
  text-align: center;
  color: var(--bps-navy);
  outline: none;
  transition: border-color 140ms ease, box-shadow 140ms ease;
}
.tfa-input:focus {
  border-color: var(--bps-blue);
  box-shadow: 0 0 0 3px rgb(0 85 150 / 0.14);
}
.tfa-input.is-recovery {
  font-size: 17px;
  letter-spacing: 0.14em;
  text-transform: uppercase;
}
.tfa-btn {
  width: 100%;
  height: 44px;
  border: 0;
  border-radius: 10px;
  background: var(--bps-blue);
  color: #ffffff;
  font: 600 14.5px/1 "Public Sans", system-ui, sans-serif;
  cursor: pointer;
  transition: background-color 140ms ease;
}
.tfa-btn:hover { background: var(--bps-navy); }
.tfa-foot {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 8px;
  border-top: 1px solid var(--line);
  font-size: 13px;
}
.tfa-link {
  background: none;
  border: 0;
  padding: 0;
  color: var(--bps-blue);
  font: 600 13px/1.4 "Public Sans", system-ui, sans-serif;
  text-decoration: none;
  cursor: pointer;
}
.tfa-link:hover { text-decoration: underline; }
</style>
</head>
<body>
  <main class="tfa-card">
    <div class="tfa-brand">
      <img src="{{ asset('bps.avif') }}" alt="Logo BPS">
      <span>PRISMA · BPS Kabupaten Banjar</span>
    </div>

    <div>
      <h1>Verifikasi 2 Langkah</h1>
      <p class="tfa-sub" id="tfaHintText">
        Masukkan kode 6 digit dari aplikasi <strong>Google Authenticator</strong> untuk akun <strong>{{ $maskedEmail }}</strong>.
      </p>
    </div>

    @if ($errors->any())
      <div class="tfa-alert" role="alert">
        {{ $errors->first() }}
      </div>
    @endif

    <form action="{{ route('two-factor.verify') }}" method="POST" style="display:grid;gap:16px;">
      @csrf
      <div class="tfa-field">
        <label class="tfa-label" for="tfaCodeInput" id="tfaCodeLabel">Kode 6 Digit Authenticator</label>
        <input
          id="tfaCodeInput"
          type="text"
          name="code"
          inputmode="numeric"
          autocomplete="one-time-code"
          maxlength="16"
          required
          autofocus
          placeholder="000000"
          class="tfa-input"
        >
      </div>

      <button type="submit" class="tfa-btn">Verifikasi &amp; Masuk</button>
    </form>

    <div class="tfa-foot">
      <button type="button" class="tfa-link" id="tfaToggleModeBtn" onclick="toggleTfaRecoveryMode()">
        Gunakan kode pemulihan
      </button>
      <a href="{{ route('login') }}" class="tfa-link" style="color:var(--p-muted);font-weight:500;">Kembali ke halaman masuk</a>
    </div>
  </main>

  <script>
    let tfaRecoveryMode = false;
    function toggleTfaRecoveryMode() {
      tfaRecoveryMode = !tfaRecoveryMode;
      const input = document.getElementById('tfaCodeInput');
      const label = document.getElementById('tfaCodeLabel');
      const hint = document.getElementById('tfaHintText');
      const btn = document.getElementById('tfaToggleModeBtn');
      if (!input || !label || !hint || !btn) return;
      input.value = '';
      if (tfaRecoveryMode) {
        input.classList.add('is-recovery');
        input.setAttribute('inputmode', 'text');
        input.placeholder = 'XXXX-XXXX';
        label.textContent = 'Kode Pemulihan (Recovery Code)';
        hint.innerHTML = 'Masukkan salah satu <strong>kode pemulihan 8 karakter</strong> yang Anda simpan saat mengaktifkan 2FA.';
        btn.textContent = 'Kembali ke kode 6 digit Authenticator';
      } else {
        input.classList.remove('is-recovery');
        input.setAttribute('inputmode', 'numeric');
        input.placeholder = '000000';
        label.textContent = 'Kode 6 Digit Authenticator';
        hint.innerHTML = 'Masukkan kode 6 digit dari aplikasi <strong>Google Authenticator</strong> untuk akun <strong>{{ e($maskedEmail) }}</strong>.';
        btn.textContent = 'Gunakan kode pemulihan';
      }
      input.focus();
    }
  </script>
</body>
</html>
