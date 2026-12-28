@php
  $unassignedInterns = $allInterns->where('is_current', true)->whereNull('mentor_id');
  $canManageMentors = $user->isOperationalManager();
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Data Mentor &amp; Divisi</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Daftar pembimbing aktif (termasuk Admin/TI yang merangkap pembimbing) dan pengelompokan divisi/fungsi magang.
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <nav aria-label="Cakupan anggota bimbingan" class="db-seg-nav">
        <a href="{{ route('dashboard', ['tab' => 'mentors']) }}" class="{{ ! $showMentorAlumni ? 'is-active' : '' }}">Aktif</a>
        <a href="{{ route('dashboard', ['tab' => 'mentors', 'show_alumni' => 1]) }}" class="{{ $showMentorAlumni ? 'is-active' : '' }}">Termasuk Alumni</a>
      </nav>
      <label class="db-local-search" aria-label="Saring pembimbing atau divisi">
        <x-ui.icon name="search" size="16" />
        <input type="search" data-tab-search="mentors" placeholder="Saring pembimbing atau divisi..." autocomplete="off">
      </label>
      @if ($canManageMentors)
        <button type="button" onclick="openModal('modalManageDivisions')" class="db-btn">
          <x-ui.icon name="layout-grid" size="16" />
          <span>Kelola Divisi ({{ ($activeDivisions ?? collect())->count() }})</span>
        </button>
        <button type="button" onclick="openModal('modalAssignInterns')" class="db-btn">
          <x-ui.icon name="user-plus" size="16" />
          <span>Kelompokkan Peserta</span>
        </button>
        <button type="button" onclick="openModal('modalAddMentor')" class="db-btn db-btn--primary">
          <x-ui.icon name="plus" size="16" />
          <span>Tambah Akun Mentor</span>
        </button>
      @endif
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
  @if ($unassignedInterns->count() > 0 && $canManageMentors)
    <!-- Unassigned Interns Pool -->
    <div class="db-card" id="unassignedInternsCard" data-inbox-target="unassigned" style="border-color:color-mix(in oklab, #d97706 40%, var(--p-surface));">
      <div class="db-card__head" style="background:color-mix(in oklab, #d97706 10%, var(--p-surface));">
        <div>
          <h2 class="db-card__title">Peserta Belum Memiliki Pembimbing ({{ $unassignedInterns->count() }})</h2>
          <div class="db-card__sub">Pilih pembimbing untuk mengelompokkan peserta ke divisi/fungsi penempatan</div>
        </div>
        <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Perlu Plotting</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Peserta</th>
              <th>Institusi &amp; Jurusan</th>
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
                    <select name="mentor_id" required class="db-select" style="height:30px;font-size:12px;width:250px;">
                      <option value="">-- Pilih Pembimbing --</option>
                      @foreach ($mentors as $mOption)
                        <option value="{{ $mOption->id }}">{{ $mOption->division_name }} — {{ $mOption->user->name }}</option>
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
        $mInitials = collect(explode(' ', $m->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
      @endphp
      <div class="db-card" data-searchable-row="{{ $m->user->name }} {{ $m->nip }} {{ $m->division_name }} {{ $m->last_education }}">
        <div class="db-card__head">
          <div style="display:flex;align-items:flex-start;gap:12px;min-width:0;">
            @if ($m->user->photo_url)
              <img src="{{ $m->user->photo_url }}" alt="{{ $m->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:48px;height:48px;border-radius:11px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
            @else
              <span class="ui-avatar" style="width:48px;height:48px;font-size:15px;border-radius:11px;flex-shrink:0;">{{ $mInitials }}</span>
            @endif
            <div style="min-width:0;">
              <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                <span class="ui-chip ui-chip--sky">{{ $m->division_name }}</span>
                @if ($m->user->isDualHatMentor())
                  <span class="ui-chip ui-chip--accent" style="font-size:10.5px;">{{ $m->user->shortRoleLabel() }}</span>
                @endif
                <button
                  type="button"
                  onclick="openMentorDetailModal({{ Js::from($m->detailPayload()) }})"
                  class="db-card__title"
                  style="border:0;background:transparent;padding:0;color:var(--p-accent);cursor:pointer;text-align:left;"
                >{{ $m->user->name }}</button>
              </div>
              <div class="db-card__sub" style="margin-top:3px;">
                <span style="font-family:var(--font-mono);">NIP {{ $m->nip ?: '-' }}</span>{{ $m->user->phone ? ' · ' . $m->user->phone : '' }}
              </div>
            </div>
          </div>

          <div style="display:flex;align-items:center;gap:6px;">
            <span class="ui-chip {{ $m->active_interns_count > 0 ? 'ui-chip--green' : '' }}">{{ $m->active_interns_count }} aktif</span>

            <x-db.action-menu :compact="true" :aria-label="'Aksi pembimbing ' . $m->user->name" width="256px">
              <x-db.action-item
                icon="id-card"
                label="Lihat Profil Pembimbing"
                description="NIP, divisi, kontak, dan keahlian"
                onclick="openMentorDetailModal({{ Js::from($m->detailPayload()) }})"
              />
              @if ($canManageMentors)
                <x-db.action-item
                  icon="user-plus"
                  label="Tambah Anggota Bimbingan"
                  description="Masukkan peserta ke pembimbing ini"
                  onclick="openAssignModalForMentor('{{ $m->id }}')"
                />
                <x-db.action-item
                  icon="layout-grid"
                  label="Pindah Divisi / Fungsi"
                  description="Ubah penempatan divisi saat rolling"
                  onclick="openMentorDivisionModal({{ Js::from(['name' => $m->user->name, 'division_id' => $m->division_id, 'url' => route('dashboard.mentors.division', $m)]) }})"
                />
                @if ($m->user->isMentor() && in_array($m->user_id, $deletableMentorUserIds ?? [], true))
                  <x-db.action-divider />
                  <form action="{{ route('dashboard.mentors.destroy', $m) }}" method="POST" onsubmit="return openConfirmModal(this, 'Hapus permanen akun pembimbing ini? Hanya untuk akun salah input tanpa riwayat.', true)">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_tab" value="mentors">
                    <x-db.action-item
                      type="submit"
                      icon="trash-2"
                      label="Hapus Akun Kosong"
                      description="Hanya untuk akun belum pernah dipakai"
                      :danger="true"
                    />
                  </form>
                @endif
              @endif
            </x-db.action-menu>
          </div>
        </div>

        <div class="db-card__body" style="display:grid;gap:14px;">
          @if (! empty($m->expertise_tags))
            <div style="display:flex;flex-wrap:wrap;gap:5px;">
              @foreach ($m->expertise_tags as $tag)
                <span class="ui-chip" style="font-size:11px;">{{ $tag }}</span>
              @endforeach
            </div>
          @endif

          <!-- Grouped Interns List under this Mentor -->
          <div style="border-top:1px solid var(--u-line);padding-top:12px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;">
              <span style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">
                {{ $showMentorAlumni ? 'Seluruh Anggota Bimbingan' : 'Anggota Aktif' }} ({{ $m->interns->count() }})@if (! $showMentorAlumni && $m->total_interns_count > $m->interns->count()) · {{ $m->total_interns_count }} total @endif
              </span>
              @if ($canManageMentors)
                <button type="button" onclick="openAssignModalForMentor('{{ $m->id }}')" class="db-btn db-btn--sm">
                  <x-ui.icon name="plus" size="14" /><span>Tambah Anggota</span>
                </button>
              @endif
            </div>

            @if ($m->interns->count() > 0)
              <div style="display:grid;gap:6px;">
                @foreach ($m->interns as $member)
                  @php
                    $memInitials = collect(explode(' ', $member->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                    [$memStatusLabel, $memStatusTone] = $member->is_current ? ['Aktif', 'ui-chip--green'] : ['Alumni', 'ui-chip--sky'];
                  @endphp
                  <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;border:1px solid var(--u-line-soft);background:var(--u-fill);">
                    <div style="display:flex;align-items:center;gap:9px;min-width:0;">
                      @if ($member->photo_url)
                        <img src="{{ $member->photo_url }}" alt="{{ $member->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:38px;height:42px;border-radius:9px;object-fit:cover;object-position:50% 18%;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                      @else
                        <span class="ui-avatar" style="width:38px;height:38px;font-size:12px;border-radius:9px;flex-shrink:0;">{{ $memInitials }}</span>
                      @endif
                      <div style="min-width:0;">
                        <a
                          href="{{ route('dashboard.interns.show', $member) }}"
                          style="font:500 13px/1.25 var(--font-text);color:var(--p-accent);text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;max-width:100%;"
                        >{{ $member->user->name }}</a>
                        <div style="font-size:11.5px;color:var(--u-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                          {{ $member->institution?->canonical_name }} · {{ $memStatusLabel }}
                        </div>
                      </div>
                    </div>

                    @if ($canManageMentors)
                      <x-db.action-menu :compact="true" :aria-label="'Aksi anggota ' . $member->user->name" width="248px">
                        <x-db.action-item
                          :href="route('dashboard.interns.show', $member)"
                          icon="user"
                          label="Lihat Detail Peserta"
                          description="Biodata, evaluasi, dan proyek akhir"
                        />
                        <x-db.action-divider />
                        <form action="{{ route('dashboard.mentors.unassign', $member) }}" method="POST">
                          @csrf
                          @method('PATCH')
                          <input type="hidden" name="redirect_tab" value="mentors">
                          <x-db.action-item
                            type="submit"
                            icon="user-minus"
                            label="Keluarkan dari Bimbingan"
                            description="Lepas peserta tanpa menghapus data"
                            :danger="true"
                          />
                        </form>
                      </x-db.action-menu>
                    @else
                      <span class="ui-chip {{ $memStatusTone }}" style="font-size:11px;">{{ $memStatusLabel }}</span>
                    @endif
                  </div>
                @endforeach
              </div>
            @else
              <div style="padding:12px;border-radius:8px;background:var(--u-fill);font-size:12px;color:var(--u-muted);text-align:center;">
                Belum ada peserta yang dikelompokkan ke pembimbing ini.
              </div>
            @endif
          </div>
        </div>
      </div>
    @endforeach
  </div>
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
