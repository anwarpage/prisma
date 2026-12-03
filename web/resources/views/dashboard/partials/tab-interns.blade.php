<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Data Peserta Magang</h1>
      <p>Alur: admin mendaftarkan nama + email → peserta melengkapi data & dokumen → admin memverifikasi periode dan pembimbing → magang → otomatis jadi alumni saat tanggal selesai lewat.</p>
    </div>
    @if ($user->isSuperAdmin())
    <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
      <span>Daftarkan Peserta</span>
    </button>
    @endif
  </div>

  <!-- Aktif / Tidak aktif + Local Search -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav aria-label="Kelompok peserta" class="db-seg-nav">
        @foreach (['current' => 'Aktif & Calon', 'inactive' => 'Alumni & Dibatalkan', 'all' => 'Semua'] as $grp => $grpLabel)
          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $grp] + request()->only(['filter_institution', 'filter_track', 'filter_status'])) }}"
            class="{{ $internGroup === $grp ? 'is-active' : '' }}"
            @if ($internGroup === $grp && ! request('filter_stage')) aria-current="page" @endif
          >{{ $grpLabel }}</a>
        @endforeach
      </nav>
      @if (request('filter_stage') && isset(\App\Models\InternProfile::STAGES[request('filter_stage')]))
        <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $internGroup]) }}" class="db-btn db-btn--primary db-btn--sm" aria-current="page" title="Hapus filter tahap">Tahap: {{ \App\Models\InternProfile::STAGES[request('filter_stage')] }} ✕</a>
      @endif
    </div>

    <label class="db-local-search" aria-label="Saring peserta magang">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" data-tab-search="interns" placeholder="Saring peserta, kampus, NIM..." autocomplete="off">
    </label>
  </div>

  <!-- Filter Bar -->
  <form action="{{ route('dashboard') }}" method="GET" class="db-card">
    <input type="hidden" name="tab" value="interns">
    <input type="hidden" name="filter_group" value="{{ $internGroup }}">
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
        <label class="db-label">Program Magang</label>
        <select name="filter_track" class="db-select">
          <option value="">Semua Program</option>
          @foreach (\App\Models\InternProfile::TRACKS as $trackKey => $trackLabel)
            <option value="{{ $trackKey }}" {{ request('filter_track') === $trackKey ? 'selected' : '' }}>{{ $trackLabel }}</option>
          @endforeach
        </select>
      </div>

      <div class="db-field" style="flex:1;min-width:140px;">
        <label class="db-label">Status</label>
        <select name="filter_status" class="db-select">
          <option value="">Semua Status</option>
          @foreach (['ACTIVE' => 'Aktif', 'COMPLETED' => 'Selesai', 'PENDING' => 'Menunggu', 'CANCELLED' => 'Dibatalkan'] as $st => $stLabel)
            <option value="{{ $st }}" {{ request('filter_status') === $st ? 'selected' : '' }}>{{ $stLabel }}</option>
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
            <th>Program</th>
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
              $internDetailPayload = $intern->detailPayload('interns', $user->isSuperAdmin() || $intern->mentor_id === $user->mentorProfile?->id);
            @endphp
            <tr data-searchable-row="{{ $intern->user->name }} {{ $intern->nim_nisn }} {{ $intern->phone }} {{ $intern->institution?->canonical_name }} {{ $intern->major?->canonical_name }} {{ $intern->mentor?->bps_division }}">
              <td>
                <div style="display:flex;align-items:center;gap:10px;">
                  @if ($intern->photo_url)
                    <img src="{{ $intern->photo_url }}" alt="{{ $intern->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                  @else
                    <span class="ui-avatar" style="width:44px;height:44px;font-size:13px;border-radius:10px;flex-shrink:0;">{{ $internInitials }}</span>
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
                <span class="ui-chip {{ $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'ui-chip--orange' : 'ui-chip--green' }}">
                  <span class="ui-dot"></span>{{ $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'Pemagangan Nasional' : 'Magang Mandiri' }}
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
                @if ($intern->start_date)
                  <div>{{ $intern->start_date->format('d M Y') }} – {{ $intern->end_date->format('d M Y') }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $intern->duration_days }} hari{{ $intern->stage === 'verifying' ? ' · usulan peserta' : '' }}</div>
                @else
                  <span style="font-size:12px;color:var(--u-muted);">Belum diisi peserta</span>
                @endif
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
                  @foreach ($intern->letters as $l)
                    <button
                      type="button"
                      onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) }}', '{{ \App\Models\InternshipLetter::TYPES[$l->type] }} — {{ addslashes($intern->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) }}')"
                      class="db-btn db-btn--sm"
                      title="Preview & unduh {{ \App\Models\InternshipLetter::TYPES[$l->type] }} PDF"
                    >
                      <img class="ic ic-16" src="{{ asset('assets/icons/pdf.svg') }}" alt="">
                      <span>{{ $l->type === 'PENERIMAAN' ? 'Penerimaan' : 'Pengajuan' }}</span>
                    </button>
                  @endforeach
                </div>
              </td>
              <td>
                @php
                  $stageTone = ['running' => 'ui-chip--green', 'alumni' => 'ui-chip--sky', 'verifying' => 'ui-chip--orange', 'invited' => 'ui-chip--orange'][$intern->stage] ?? '';
                  $mentorReview = $intern->reviews->firstWhere('direction', 'MENTOR_TO_INTERN');
                @endphp
                <div style="display:grid;gap:6px;justify-items:start;">
                  <span class="ui-chip {{ $stageTone }}"><span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$intern->stage] }}</span>
                  @if ($intern->stage === 'alumni')
                    <span style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">
                      Nilai {{ $mentorReview && $user->isSuperAdmin() ? $mentorReview->score_overall . '/10' : '–' }} · Evaluasi {{ $intern->reviews->count() }}/2
                      @if ($intern->has_project)<br>Proyek {{ $intern->project_approved_at ? 'disetujui' : ($intern->project_title ? 'belum disetujui' : 'tidak diisi') }}@endif
                    </span>
                  @endif
                  @if ($user->isSuperAdmin())
                    @if ($intern->stage === 'verifying')
                      <button type="button" class="db-btn db-btn--primary db-btn--sm" onclick="openVerifyModal({{ Js::from([
                        'url' => route('dashboard.interns.verify', $intern),
                        'name' => $intern->user->name,
                        'start' => $intern->start_date?->toDateString(),
                        'end' => $intern->end_date?->toDateString(),
                        'mentor' => $intern->mentor_id,
                      ]) }})">Verifikasi</button>
                    @endif
                    @if ($intern->stage !== 'invited' && $intern->stage !== 'verifying')
                      <form action="{{ route('dashboard.interns.status', $intern) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <select aria-label="Ubah status {{ $intern->user->name }}" name="status" onchange="this.form.submit()" class="db-select" style="height:28px;font-size:12px;width:132px;">
                          @foreach (['ACTIVE' => 'Aktif', 'COMPLETED' => 'Selesai', 'CANCELLED' => 'Dibatalkan'] as $st => $stLabel)
                            <option value="{{ $st }}" @selected($intern->status === $st)>{{ $stLabel }}</option>
                          @endforeach
                        </select>
                      </form>
                    @endif
                  @endif
                </div>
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
