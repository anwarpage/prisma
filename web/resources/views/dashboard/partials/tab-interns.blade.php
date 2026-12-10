<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Data Peserta Magang</h1>
    @if ($user->isSuperAdmin())
    <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
      <span>Daftarkan Peserta</span>
    </button>
    @endif
  </div>

  <!-- Aktif / Alumni / Semua + Local Search -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav aria-label="Kelompok peserta" class="db-seg-nav">
        @foreach (['active' => 'Aktif', 'alumni' => 'Alumni', 'all' => 'Semua'] as $grp => $grpLabel)
          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $grp] + request()->only(['filter_institution', 'filter_track'])) }}"
            class="{{ $internGroup === $grp ? 'is-active' : '' }}"
            @if ($internGroup === $grp) aria-current="page" @endif
          >{{ $grpLabel }}</a>
        @endforeach
      </nav>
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
            <th>Status</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($interns as $intern)
            @php
              $internInitials = collect(explode(' ', $intern->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
              $internDetailUrl = route('dashboard.interns.show', $intern);
              $internEvalSum = \App\Services\EvaluationScheduleService::summaryFor($intern);
              $canSeeEval = $user->isSuperAdmin() || ($user->isMentor() && $user->mentorProfile?->id === $intern->mentor_id);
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
                    <a
                      href="{{ $internDetailUrl }}"
                      style="font:500 13px/1.3 var(--font-text);color:var(--p-accent);text-decoration:none;display:inline-block;"
                    >{{ $intern->user->name }}</a>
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
                  <div style="font-size:12px;color:var(--u-muted);">{{ $intern->duration_days }} hari</div>
                @else
                  <span style="font-size:12px;color:var(--u-muted);">Belum ditetapkan</span>
                @endif
              </td>
              <td>
                @php
                  $stageTone = $intern->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky';
                  $evalGrade = ($canSeeEval && $internEvalSum['avg'] !== null) ? \App\Support\EvaluationScale::gradeFromAverage($internEvalSum['avg']) : null;
                @endphp
                <div style="display:grid;gap:6px;justify-items:start;">
                  <span class="ui-chip {{ $stageTone }}"><span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$intern->stage] }}</span>
                  @if (! $intern->submitted_at && $intern->is_current)
                    <span style="font-size:11.5px;color:var(--db-orange-ink);">Belum lengkapi biodata</span>
                  @endif
                  @if ($canSeeEval && $internEvalSum['total'] > 0)
                    <span style="font-size:11.5px;color:var(--u-muted);line-height:1.4;font-variant-numeric:tabular-nums;">
                      Evaluasi {{ $internEvalSum['completed'] }}/{{ $internEvalSum['total'] }} bln{{ $evalGrade ? ' · ' . $evalGrade . ' (' . number_format($internEvalSum['avg'], 1) . ')' : '' }}
                      @if ($intern->stage === 'alumni' && $intern->has_project)<br>Proyek {{ $intern->projects->contains('status', 'APPROVED') ? 'disetujui' : ($intern->projects->isNotEmpty() ? 'belum disetujui' : 'tidak diisi') }}@endif
                    </span>
                  @endif
                </div>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                @php
                  $canSwitchInternStatus = $user->isSuperAdmin() && (! $intern->end_date || $intern->end_date->gte(today()));
                  $hasInternMenu = (bool) $intern->cv_file_path || $intern->letters->isNotEmpty() || $canSwitchInternStatus;
                @endphp
                <div style="display:inline-flex;align-items:center;gap:6px;">
                  <a
                    href="{{ $internDetailUrl }}"
                    class="db-btn db-btn--sm"
                    title="Buka Halaman Detail & Histori Evaluasi Peserta"
                  >
                    <span>Detail</span>
                  </a>
                  @if ($hasInternMenu)
                    <x-db.action-menu :compact="true" :aria-label="'Aksi dan berkas ' . $intern->user->name" width="252px">
                      @if ($intern->cv_file_path)
                        <x-db.action-item
                          :img="asset('assets/icons/pdf.svg')"
                          label="Pratinjau CV"
                          description="Lihat atau unduh berkas CV PDF"
                          onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'cv', 'id' => $intern->id]) }}', 'CV — {{ addslashes($intern->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $intern->id]) }}')"
                        />
                      @endif
                      @foreach ($intern->letters as $l)
                        @php
                          $lLabel = \App\Models\InternshipLetter::TYPES[$l->type] ?? $l->type;
                        @endphp
                        <x-db.action-item
                          :img="asset('assets/icons/pdf.svg')"
                          :label="$lLabel"
                          description="Pratinjau & unduh berkas surat PDF"
                          onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) }}', '{{ addslashes($lLabel) }} — {{ addslashes($intern->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) }}')"
                        />
                      @endforeach
                      @if ($canSwitchInternStatus)
                        @if ($intern->cv_file_path || $intern->letters->isNotEmpty())
                          <x-db.action-divider />
                        @endif
                        <form
                          action="{{ route('dashboard.interns.status', $intern) }}"
                          method="POST"
                          @if ($intern->is_current) onsubmit="return openConfirmModal(this, 'Tandai {{ addslashes($intern->user->name) }} sebagai Alumni? Akun peserta akan beralih ke mode arsip.', false)" @endif
                        >
                          @csrf
                          @method('PATCH')
                          <input type="hidden" name="status" value="{{ $intern->is_current ? 'COMPLETED' : 'ACTIVE' }}">
                          @if ($intern->is_current)
                            <x-db.action-item
                              type="submit"
                              icon="academic-cap"
                              label="Tandai Sebagai Alumni"
                              description="Selesaikan masa magang peserta ini"
                            />
                          @else
                            <x-db.action-item
                              type="submit"
                              icon="arrow-path"
                              label="Aktifkan Kembali"
                              description="Kembalikan status magang menjadi aktif"
                            />
                          @endif
                        </form>
                      @endif
                    </x-db.action-menu>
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
    @include('dashboard.partials.pager', ['paginator' => $interns])
  </div>
</div>
