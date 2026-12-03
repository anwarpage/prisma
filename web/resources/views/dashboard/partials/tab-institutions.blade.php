<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Master Kampus & Jurusan</h1>
      <p>Standarisasi nama institusi asal dan program studi untuk menjaga kebersihan agregasi data.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <label class="db-local-search" aria-label="Saring kampus atau jurusan">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="search" data-tab-search="institutions" placeholder="Saring kampus atau jurusan..." autocomplete="off">
      </label>
      <button type="button" onclick="openModal('modalAddMaster')" class="db-btn db-btn--primary">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        <span>Tambah Master Data</span>
      </button>
    </div>
  </div>

  <div class="db-grid-2">
    <!-- Master Institutions -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Institusi / Sekolah</h2>
          <div class="db-card__sub">{{ $institutions->count() }} entitas kanonik terdaftar</div>
        </div>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Nama Kanonik</th>
              <th>Tipe</th>
              <th>Peserta</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($institutions as $inst)
              <tr data-searchable-row="{{ $inst->canonical_name }} {{ $inst->type }}">
                <td>
                  <div style="font-weight:500;">{{ $inst->canonical_name }}</div>
                  @if (!empty($inst->aliases))
                    <div style="font-size:11px;color:var(--u-muted);margin-top:2px;">Alias: {{ implode(', ', $inst->aliases) }}</div>
                  @endif
                </td>
                <td><span class="ui-chip">{{ $inst->type }}</span></td>
                <td style="font-family:var(--font-mono);font-variant-numeric:tabular-nums;">
                  {{ $inst->interns_count }} <span style="color:var(--u-muted);font-size:11px;">({{ $inst->active_interns_count }} aktif)</span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- Master Majors -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Program Studi / Jurusan</h2>
          <div class="db-card__sub">{{ $majors->count() }} program studi terstandarisasi</div>
        </div>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Program Studi</th>
              <th>Rumpun</th>
              <th>Peserta</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($majors as $major)
              <tr data-searchable-row="{{ $major->canonical_name }} {{ $major->category }}">
                <td>
                  <div style="font-weight:500;">{{ $major->canonical_name }}</div>
                  @if (!empty($major->aliases))
                    <div style="font-size:11px;color:var(--u-muted);margin-top:2px;">Alias: {{ implode(', ', $major->aliases) }}</div>
                  @endif
                </td>
                <td><span class="ui-chip">{{ $major->category }}</span></td>
                <td style="font-family:var(--font-mono);font-variant-numeric:tabular-nums;">
                  {{ $major->interns_count }}
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
