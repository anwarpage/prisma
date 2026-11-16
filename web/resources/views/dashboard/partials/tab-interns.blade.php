<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Data Peserta Magang</h1>
      <p>Daftar peserta lintas jalur penerimaan, institusi asal, pembimbing fungsi, dan status penempatan.</p>
    </div>
    <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
      <span>Tambah Peserta</span>
    </button>
  </div>

  <!-- Filter Bar -->
  <form action="{{ route('dashboard') }}" method="GET" class="db-card">
    <input type="hidden" name="tab" value="interns">
    <div class="db-card__body" style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px;">
      <div class="db-field" style="flex:1;min-width:180px;">
        <label class="db-label">Institusi / Kampus</label>
        <select name="filter_institution" class="db-select">
          <option value="">Semua Institusi</option>
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}" {{ request('filter_institution') == $inst->id ? 'selected' : '' }}>{{ $inst->canonical_name }}</option>
          @endforeach
        </select>
      </div>

      <div class="db-field" style="flex:1;min-width:160px;">
        <label class="db-label">Jalur Penerimaan</label>
        <select name="filter_track" class="db-select">
          <option value="">Semua Jalur</option>
          <option value="KAMPUS_MANDIRI" {{ request('filter_track') === 'KAMPUS_MANDIRI' ? 'selected' : '' }}>Kampus / Mandiri</option>
          <option value="MAGANGHUB_KEMNAKER" {{ request('filter_track') === 'MAGANGHUB_KEMNAKER' ? 'selected' : '' }}>MagangHub Kemnaker</option>
        </select>
      </div>

      <div class="db-field" style="flex:1;min-width:140px;">
        <label class="db-label">Status</label>
        <select name="filter_status" class="db-select">
          <option value="">Semua Status</option>
          @foreach (['ACTIVE', 'COMPLETED', 'PENDING', 'CANCELLED'] as $st)
            <option value="{{ $st }}" {{ request('filter_status') === $st ? 'selected' : '' }}>{{ $st }}</option>
          @endforeach
        </select>
      </div>

      <div style="display:flex;gap:6px;">
        <button type="submit" class="db-btn db-btn--primary">Filter</button>
        <a href="{{ route('dashboard', ['tab' => 'interns']) }}" class="db-btn">Reset</a>
      </div>
    </div>
  </form>

  <!-- Data Table -->
  <div class="db-card">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Peserta</th>
            <th>Institusi & Jurusan</th>
            <th>Jalur</th>
            <th>Pembimbing</th>
            <th>Periode</th>
            <th>Berkas & Detail</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($interns as $intern)
            @php
              $internInitials = collect(explode(' ', $intern->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
              $internDetailPayload = [
                  'id' => $intern->id,
                  'name' => $intern->user->name,
                  'email' => $intern->user->email,
                  'nim_nisn' => $intern->nim_nisn,
                  'photo_url' => $intern->photo_url,
                  'institution' => $intern->institution?->canonical_name,
                  'major' => $intern->major?->canonical_name,
                  'admission_track' => $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'MagangHub Kemnaker' : 'Kampus / Mandiri',
                  'mentor' => $intern->mentor?->user?->name ?? 'Belum ditetapkan',
                  'division' => $intern->mentor?->bps_division ?? '-',
                  'period' => ($intern->start_date?->format('d M Y') ?? '-') . ' – ' . ($intern->end_date?->format('d M Y') ?? '-'),
                  'duration_days' => $intern->duration_days,
                  'status' => $intern->status,
                  'phone' => $intern->phone,
                  'gender' => $intern->gender,
                  'semester' => $intern->semester,
                  'address' => $intern->address,
                  'bio' => $intern->bio,
                  'project_title' => $intern->project_title,
                  'project_description' => $intern->project_description,
                  'project_url' => $intern->project_url_or_file,
                  'cv_preview_url' => $intern->cv_file_path ? route('dashboard.archives.preview', ['type' => 'cv', 'id' => $intern->id]) : null,
                  'cv_download_url' => $intern->cv_file_path ? route('dashboard.archives.download', ['type' => 'cv', 'id' => $intern->id]) : null,
                  'letter_preview_url' => $intern->letter_id ? route('dashboard.archives.preview', ['type' => 'letter', 'id' => $intern->letter_id]) : null,
                  'letter_download_url' => $intern->letter_id ? route('dashboard.archives.download', ['type' => 'letter', 'id' => $intern->letter_id]) : null,
                  'update_url' => route('dashboard.interns.metadata', $intern),
                  'redirect_tab' => 'interns',
              ];
            @endphp
            <tr data-searchable-row="{{ $intern->user->name }} {{ $intern->nim_nisn }} {{ $intern->phone }} {{ $intern->institution?->canonical_name }} {{ $intern->major?->canonical_name }} {{ $intern->mentor?->bps_division }}">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  @if ($intern->photo_url)
                    <img src="{{ $intern->photo_url }}" alt="{{ $intern->user->name }}" style="width:36px;height:36px;border-radius:9px;object-fit:cover;border:1px solid var(--u-line);flex-shrink:0;">
                  @else
                    <span class="ui-avatar" style="width:36px;height:36px;font-size:12px;border-radius:9px;flex-shrink:0;">{{ $internInitials }}</span>
                  @endif
                  <div style="min-width:0;">
                    <button
                      type="button"
                      onclick="openInternDetailModal({{ Js::from($internDetailPayload) }})"
                      style="border:0;background:transparent;padding:0;font:500 13px/1.3 var(--font-text);color:var(--p-accent);cursor:pointer;text-align:left;"
                    >{{ $intern->user->name }}</button>
                    <div style="font-size:11.5px;color:var(--u-muted);font-family:var(--font-mono);">
                      {{ $intern->nim_nisn }}{{ $intern->phone ? ' · ' . $intern->phone : '' }}
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div style="font-weight:500;">{{ $intern->institution?->canonical_name }}</div>
                <div style="font-size:12px;color:var(--u-muted);">
                  {{ $intern->major?->canonical_name }}{{ $intern->semester ? ' · Sem ' . $intern->semester : '' }}
                </div>
              </td>
              <td>
                <span class="ui-chip">
                  {{ $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'MagangHub' : 'Kampus / Mandiri' }}
                </span>
              </td>
              <td>
                @if ($user->isSuperAdmin())
                  <form action="{{ route('dashboard.interns.status', $intern) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $intern->status }}">
                    <input type="hidden" name="redirect_tab" value="interns">
                    <select name="mentor_id" onchange="this.form.submit()" class="db-select" style="height:30px;font-size:12px;min-width:190px;">
                      <option value="">-- Belum Ditetapkan --</option>
                      @foreach ($mentors as $mOption)
                        <option value="{{ $mOption->id }}" {{ $intern->mentor_id === $mOption->id ? 'selected' : '' }}>
                          {{ $mOption->bps_division }} · {{ $mOption->user->name }}
                        </option>
                      @endforeach
                    </select>
                  </form>
                @else
                  <div>{{ $intern->mentor?->user?->name ?? 'Belum ditetapkan' }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">Fungsi {{ $intern->mentor?->bps_division ?? '-' }}</div>
                @endif
              </td>
              <td style="font-variant-numeric:tabular-nums;white-space:nowrap;">
                <div>{{ $intern->start_date?->format('d M Y') }} – {{ $intern->end_date?->format('d M Y') }}</div>
                <div style="font-size:12px;color:var(--u-muted);">{{ $intern->duration_days }} hari</div>
              </td>
              <td>
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                  <button
                    type="button"
                    onclick="openInternDetailModal({{ Js::from($internDetailPayload) }})"
                    class="db-btn db-btn--sm"
                    title="Lihat Biodata & Detail Mahasiswa"
                  >
                    <span>Detail</span>
                  </button>
                  @if ($intern->cv_file_path)
                    <button
                      type="button"
                      onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'cv', 'id' => $intern->id]) }}', 'CV — {{ addslashes($intern->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $intern->id]) }}')"
                      class="db-btn db-btn--sm"
                      title="Preview & Unduh CV PDF"
                    >
                      <img class="ic ic-16" src="{{ asset('assets/icons/pdf.svg') }}" alt="">
                      <span>CV</span>
                    </button>
                  @endif
                  @if ($intern->letter_id)
                    <button
                      type="button"
                      onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $intern->letter_id]) }}', 'Surat Pengantar — {{ addslashes($intern->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $intern->letter_id]) }}')"
                      class="db-btn db-btn--sm"
                      title="Preview & Unduh Surat Pengantar PDF"
                    >
                      <img class="ic ic-16" src="{{ asset('assets/icons/pdf.svg') }}" alt="">
                      <span>Surat</span>
                    </button>
                  @endif
                </div>
              </td>
              <td>
                <form action="{{ route('dashboard.interns.status', $intern) }}" method="POST" style="display:flex;align-items:center;gap:6px;">
                  @csrf
                  @method('PATCH')
                  <select name="status" onchange="this.form.submit()" class="db-select" style="height:28px;font-size:12px;width:122px;">
                    @foreach (['PENDING', 'ACTIVE', 'COMPLETED', 'CANCELLED'] as $st)
                      <option value="{{ $st }}" {{ $intern->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                  </select>
                </form>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada data peserta yang sesuai filter.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
