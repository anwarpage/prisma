@php
  // Peserta menulis proyeknya, pembimbing menyetujui. Cakupan: admin semua, pembimbing bimbingannya, peserta dirinya.
  $projectRows = $summaryInterns->filter(fn ($i) => in_array($i->stage, ['running', 'upcoming', 'alumni'], true))->values();
  $projectState = fn ($i) => ! $i->has_project ? ['Tanpa proyek akhir', '']
      : ($i->project_approved_at ? ['Disetujui', 'ui-chip--ok']
      : ($i->project_title ? ['Menunggu persetujuan', 'ui-chip--warn'] : ['Belum diisi', '']));
  $me = $user->internProfile;
  $canWrite = $user->isIntern() && $me?->has_project && $me->status === 'ACTIVE' && ! $me->is_locked;
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Proyek Akhir</h1>
      <p>Peserta menulis judul, deskripsi, dan tautan hasil kerjanya; pembimbing menyetujui. Mengubah isi setelah disetujui akan meminta persetujuan ulang. Program Pemagangan Nasional tidak wajib proyek akhir.</p>
    </div>
  </div>

  <div class="{{ $user->isIntern() ? 'db-grid-split' : '' }}">
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">{{ $user->isIntern() ? 'Status Proyek Saya' : 'Proyek Peserta' }}</h2>
          <div class="db-card__sub">{{ $user->isMentor() ? 'Peserta bimbingan Anda' : ($user->isSuperAdmin() ? 'Seluruh peserta yang sudah diverifikasi' : 'Disetujui oleh pembimbing Anda') }}</div>
        </div>
      </div>

      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Proyek & Deskripsi</th>
              @unless ($user->isIntern())<th>Peserta</th>@endunless
              <th>Status</th>
              <th>Tautan</th>
              @unless ($user->isIntern())<th>Aksi</th>@endunless
            </tr>
          </thead>
          <tbody>
            @forelse ($projectRows as $int)
              @php [$stateLabel, $stateTone] = $projectState($int); @endphp
              <tr data-searchable-row="{{ $int->project_title }} {{ $int->user->name }} {{ $int->mentor?->bps_division }}">
                <td style="max-width:360px;">
                  @if ($int->has_project)
                    <div style="font-weight:500;">{{ $int->project_title ?: 'Belum ada judul proyek' }}</div>
                    <div style="font-size:12px;color:var(--u-muted);margin-top:3px;line-height:1.45;">{{ $int->project_description ?: 'Deskripsi proyek belum dilengkapi.' }}</div>
                  @else
                    <span style="font-size:12px;color:var(--u-muted);">Peserta ini tidak wajib proyek akhir.</span>
                  @endif
                </td>
                @unless ($user->isIntern())
                  <td>
                    <div style="font-weight:500;">{{ $int->user->name }}</div>
                    <div style="font-size:12px;color:var(--u-muted);">{{ $int->institution?->canonical_name }} · Fungsi {{ $int->mentor?->bps_division ?? '-' }}</div>
                  </td>
                @endunless
                <td>
                  <span class="ui-chip {{ $stateTone }}"><span class="ui-dot"></span>{{ $stateLabel }}</span>
                  @if ($int->project_approved_at)
                    <div style="font-size:11.5px;color:var(--u-muted);margin-top:4px;">{{ $int->project_approved_at->format('d M Y') }}</div>
                  @endif
                </td>
                <td>
                  @if ($int->project_url_or_file)
                    <a href="{{ $int->project_url_or_file }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Buka</a>
                  @else
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endif
                </td>
                @unless ($user->isIntern())
                  <td>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                      @if ($user->isMentor() && $int->has_project && $int->project_title)
                        <form action="{{ route('dashboard.interns.project.approve', $int) }}" method="POST">
                          @csrf
                          @method('PATCH')
                          <input type="hidden" name="approve" value="{{ $int->project_approved_at ? 0 : 1 }}">
                          <button type="submit" class="db-btn db-btn--sm {{ $int->project_approved_at ? '' : 'db-btn--primary' }}">{{ $int->project_approved_at ? 'Batalkan persetujuan' : 'Setujui' }}</button>
                        </form>
                      @endif
                      <form action="{{ route('dashboard.interns.project', $int) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="db-btn db-btn--sm">{{ $int->has_project ? 'Tandai tanpa proyek' : 'Wajibkan proyek' }}</button>
                      </form>
                    </div>
                  </td>
                @endunless
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada peserta yang sudah diverifikasi.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    @if ($user->isIntern())
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Tulis Proyek Akhir</h2>
            <div class="db-card__sub">Ringkasan masalah, metode, hasil, dan tautan repositori/laporan</div>
          </div>
        </div>
        <div class="db-card__body">
          @if ($canWrite)
            <form action="{{ route('dashboard.projects.update') }}" method="POST" style="display:grid;gap:14px;">
              @csrf
              <div class="db-field">
                <label class="db-label" for="prTitle">Judul proyek akhir</label>
                <input id="prTitle" type="text" name="project_title" required maxlength="255" value="{{ old('project_title', $me->project_title) }}" placeholder="Contoh: Dashboard Otomasi Survei Harga Konsumen" class="db-input">
              </div>
              <div class="db-field">
                <label class="db-label" for="prDesc">Deskripsi & luaran</label>
                <textarea id="prDesc" name="project_description" rows="5" required maxlength="1500" placeholder="Masalah yang diselesaikan, metode, dan hasil akhir..." class="db-textarea">{{ old('project_description', $me->project_description) }}</textarea>
              </div>
              <div class="db-field">
                <label class="db-label" for="prUrl">Tautan repositori / laporan (https://...)</label>
                <input id="prUrl" type="url" name="project_url_or_file" maxlength="255" value="{{ old('project_url_or_file', $me->project_url_or_file) }}" placeholder="https://github.com/..." class="db-input">
              </div>
              <button type="submit" class="db-btn db-btn--primary" style="width:100%;">{{ $me->project_approved_at ? 'Simpan (perlu persetujuan ulang)' : 'Simpan & ajukan ke pembimbing' }}</button>
            </form>
          @else
            <p style="margin:0;font-size:13px;color:var(--u-muted);">
              {{ ! $me?->has_project ? 'Program Anda tidak mewajibkan proyek akhir.' : ($me->status === 'PENDING' ? 'Proyek akhir bisa diisi setelah pendaftaran Anda diverifikasi.' : 'Magang Anda sudah selesai; proyek akhir tersimpan sebagai arsip.') }}
            </p>
          @endif
        </div>
      </div>
    @endif
  </div>
</div>
