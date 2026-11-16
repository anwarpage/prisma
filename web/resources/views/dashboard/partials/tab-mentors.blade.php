@php
  $unassignedInterns = $interns->whereNull('mentor_id');
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Kelompok Bimbingan</h1>
      <p>Tambahkan akun pembimbing fungsi BPS, kelola alokasi kuota, serta kelompokkan atau keluarkan mahasiswa magang per pembimbing.</p>
    </div>

    @if ($user->isSuperAdmin())
      <div style="display:flex;flex-wrap:wrap;gap:8px;">
        <button type="button" onclick="openModal('modalAssignInterns')" class="db-btn">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" x2="19" y1="8" y2="14"/><line x1="22" x2="16" y1="11" y2="11"/></svg>
          <span>Kelompokkan Peserta</span>
        </button>
        <button type="button" onclick="openModal('modalAddMentor')" class="db-btn db-btn--primary">
          <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
          <span>Tambah Akun Mentor</span>
        </button>
      </div>
    @endif
  </div>

  @if ($unassignedInterns->count() > 0 && $user->isSuperAdmin())
    <!-- Unassigned Interns Pool -->
    <div class="db-card" style="border-color:color-mix(in oklab, #d97706 40%, var(--p-surface));">
      <div class="db-card__head" style="background:color-mix(in oklab, #d97706 10%, var(--p-surface));">
        <div>
          <h2 class="db-card__title">Peserta Belum Memiliki Pembimbing ({{ $unassignedInterns->count() }})</h2>
          <div class="db-card__sub">Pilih mentor pembimbing untuk mengelompokkan peserta berikut ke fungsi kerja BPS</div>
        </div>
        <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Perlu Plotting</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Peserta</th>
              <th>Institusi & Jurusan</th>
              <th>Periode</th>
              <th>Tetapkan Pembimbing</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($unassignedInterns as $unint)
              <tr>
                <td>
                  <div style="font-weight:500;">{{ $unint->user->name }}</div>
                  <div style="font-size:12px;color:var(--u-muted);font-family:var(--font-mono);">{{ $unint->nim_nisn }}</div>
                </td>
                <td>
                  <div>{{ $unint->institution?->canonical_name }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $unint->major?->canonical_name }}</div>
                </td>
                <td style="font-variant-numeric:tabular-nums;">
                  {{ $unint->start_date?->format('d M Y') }} – {{ $unint->end_date?->format('d M Y') }}
                </td>
                <td>
                  <form action="{{ route('dashboard.interns.status', $unint) }}" method="POST" style="display:flex;align-items:center;gap:8px;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $unint->status }}">
                    <input type="hidden" name="redirect_tab" value="mentors">
                    <select name="mentor_id" required class="db-select" style="height:30px;font-size:12px;width:230px;">
                      <option value="">-- Pilih Mentor Fungsi --</option>
                      @foreach ($mentors as $mOption)
                        <option value="{{ $mOption->id }}">Fungsi {{ $mOption->bps_division }} — {{ $mOption->user->name }}</option>
                      @endforeach
                    </select>
                    <button type="submit" class="db-btn db-btn--primary db-btn--sm">Tetapkan</button>
                  </form>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  @endif

  <!-- Mentor Groups Grid -->
  <div class="db-grid-2">
    @foreach ($mentors as $m)
      @php
        $pct = $m->max_quota > 0 ? min(100, round(($m->active_interns_count / $m->max_quota) * 100)) : 0;
        $sisa = max(0, $m->max_quota - $m->active_interns_count);
      @endphp
      <div class="db-card" data-searchable-row="{{ $m->user->name }} {{ $m->nip }} {{ $m->bps_division }}">
        <div class="db-card__head">
          <div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="ui-chip">Fungsi {{ $m->bps_division }}</span>
              <h2 class="db-card__title">{{ $m->user->name }}</h2>
            </div>
            <div class="db-card__sub" style="font-family:var(--font-mono);margin-top:4px;">
              NIP {{ $m->nip }} · {{ $m->user->email }}
            </div>
          </div>

          <div style="display:flex;align-items:center;gap:6px;">
            @if ($sisa > 0)
              <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Sisa {{ $sisa }} kursi</span>
            @else
              <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Penuh</span>
            @endif

            @if ($user->isSuperAdmin())
              <form action="{{ route('dashboard.mentors.destroy', $m) }}" method="POST" onsubmit="return confirm('Hapus akun pembimbing ini? Peserta di bawahnya akan otomatis dilepas tanpa menghapus data peserta.')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="redirect_tab" value="mentors">
                <button type="submit" class="db-btn db-btn--danger db-btn--sm" title="Hapus Akun Mentor">Hapus</button>
              </form>
            @endif
          </div>
        </div>

        <div class="db-card__body" style="display:grid;gap:14px;">
          <!-- Quota Progress -->
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:5px;font-variant-numeric:tabular-nums;">
              <span style="color:var(--u-muted);">Kapasitas Bimbingan Aktif</span>
              <span style="font-weight:500;">{{ $m->active_interns_count }} / {{ $m->max_quota }} peserta ({{ $pct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $pct }}%"></span></div>
          </div>

          <!-- Grouped Interns List under this Mentor -->
          <div style="border-top:1px solid var(--u-line);padding-top:12px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
              <span style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">
                Anggota Kelompok Bimbingan ({{ $m->interns->count() }})
              </span>
              @if ($user->isSuperAdmin())
                <button type="button" onclick="openAssignModalForMentor('{{ $m->id }}')" class="db-btn db-btn--sm">
                  + Tambah Anggota
                </button>
              @endif
            </div>

            @if ($m->interns->count() > 0)
              <div style="display:grid;gap:6px;">
                @foreach ($m->interns as $member)
                  @php
                    $memInitials = collect(explode(' ', $member->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                    $memPayload = [
                        'id' => $member->id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                        'nim_nisn' => $member->nim_nisn,
                        'photo_url' => $member->photo_url,
                        'institution' => $member->institution?->canonical_name,
                        'major' => $member->major?->canonical_name,
                        'admission_track' => $member->admission_track === 'MAGANGHUB_KEMNAKER' ? 'MagangHub Kemnaker' : 'Kampus / Mandiri',
                        'mentor' => $m->user->name,
                        'division' => $m->bps_division,
                        'period' => ($member->start_date?->format('d M Y') ?? '-') . ' – ' . ($member->end_date?->format('d M Y') ?? '-'),
                        'duration_days' => $member->duration_days,
                        'status' => $member->status,
                        'phone' => $member->phone,
                        'gender' => $member->gender,
                        'semester' => $member->semester,
                        'address' => $member->address,
                        'bio' => $member->bio,
                        'project_title' => $member->project_title,
                        'project_description' => $member->project_description,
                        'project_url' => $member->project_url_or_file,
                        'cv_preview_url' => $member->cv_file_path ? route('dashboard.archives.preview', ['type' => 'cv', 'id' => $member->id]) : null,
                        'cv_download_url' => $member->cv_file_path ? route('dashboard.archives.download', ['type' => 'cv', 'id' => $member->id]) : null,
                        'letter_preview_url' => $member->letter_id ? route('dashboard.archives.preview', ['type' => 'letter', 'id' => $member->letter_id]) : null,
                        'letter_download_url' => $member->letter_id ? route('dashboard.archives.download', ['type' => 'letter', 'id' => $member->letter_id]) : null,
                        'update_url' => route('dashboard.interns.metadata', $member),
                        'redirect_tab' => 'mentors',
                    ];
                  @endphp
                  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;border:1px solid var(--u-line-soft);background:var(--u-fill);">
                    <div style="display:flex;align-items:center;gap:9px;min-width:0;">
                      @if ($member->photo_url)
                        <img src="{{ $member->photo_url }}" alt="{{ $member->user->name }}" style="width:32px;height:32px;border-radius:8px;object-fit:cover;border:1px solid var(--u-line);flex-shrink:0;">
                      @else
                        <span class="ui-avatar" style="width:32px;height:32px;font-size:11px;border-radius:8px;flex-shrink:0;">{{ $memInitials }}</span>
                      @endif
                      <div style="min-width:0;">
                        <button
                          type="button"
                          onclick="openInternDetailModal({{ Js::from($memPayload) }})"
                          style="border:0;background:transparent;padding:0;font:500 13px/1.25 var(--font-text);color:var(--p-accent);cursor:pointer;text-align:left;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;max-width:100%;"
                        >{{ $member->user->name }}</button>
                        <div style="font-size:11.5px;color:var(--u-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                          {{ $member->institution?->canonical_name }} · {{ $member->status }}
                        </div>
                      </div>
                    </div>

                    @if ($user->isSuperAdmin())
                      <form action="{{ route('dashboard.mentors.unassign', $member) }}" method="POST" style="flex-shrink:0;">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="redirect_tab" value="mentors">
                        <button type="submit" class="db-btn db-btn--danger db-btn--sm" title="Keluarkan peserta dari bimbingan mentor ini">
                          Keluarkan
                        </button>
                      </form>
                    @else
                      <span class="ui-chip" style="font-size:11px;">{{ $member->status }}</span>
                    @endif
                  </div>
                @endforeach
              </div>
            @else
              <div style="padding:12px;border-radius:8px;background:var(--u-fill);font-size:12px;color:var(--u-muted);text-align:center;">
                Belum ada mahasiswa yang dikelompokkan ke pembimbing ini.
              </div>
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
</div>

<script>
  function openAssignModalForMentor(mentorId) {
    const select = document.getElementById('assignModalMentorSelect');
    if (select && mentorId) {
      select.value = mentorId;
    }
    openModal('modalAssignInterns');
  }
</script>
