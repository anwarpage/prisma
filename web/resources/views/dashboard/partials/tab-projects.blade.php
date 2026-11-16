<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Dokumentasi Proyek Akhir</h1>
      <p>Luaran tugas akhir peserta. Proyek akhir tidak berlaku untuk semua peserta, misalnya Program Pemagangan Nasional atau jurusan tertentu.</p>
    </div>
  </div>

  <div class="db-grid-split">
    <!-- Left: Project Repository List -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Katalog Proyek Peserta</h2>
          <div class="db-card__sub">Daftar hasil kerja yang telah didokumentasikan</div>
        </div>
      </div>

      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Proyek & Deskripsi</th>
              <th>Peserta</th>
              <th>Fungsi</th>
              <th>Tautan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($allInterns as $int)
              <tr data-searchable-row="{{ $int->project_title }} {{ $int->user->name }} {{ $int->mentor?->bps_division }}">
                <td style="max-width:340px;">
                  @if ($int->has_project)
                    <div style="font-weight:500;">{{ $int->project_title ?: 'Belum ada judul proyek' }}</div>
                    <div style="font-size:12px;color:var(--u-muted);margin-top:3px;line-height:1.45;">
                      {{ $int->project_description ?: 'Deskripsi proyek belum dilengkapi.' }}
                    </div>
                  @else
                    <span class="ui-chip">Tanpa proyek akhir</span>
                  @endif
                  @if (! $user->isIntern())
                    <form action="{{ route('dashboard.interns.project', $int) }}" method="POST" style="margin-top:6px;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="db-btn db-btn--sm">{{ $int->has_project ? 'Tandai tanpa proyek' : 'Wajibkan proyek' }}</button>
                    </form>
                  @endif
                </td>
                <td>
                  <div style="font-weight:500;">{{ $int->user->name }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $int->institution?->canonical_name }}</div>
                </td>
                <td><span class="ui-chip">{{ $int->mentor?->bps_division ?? '-' }}</span></td>
                <td>
                  @if ($int->project_url_or_file)
                    <a href="{{ $int->project_url_or_file }}" target="_blank" rel="noopener" class="db-btn db-btn--sm">
                      <img class="ic ic-16 ic-ink" src="{{ asset('assets/icons/github.svg') }}" alt="">
                      <span>Buka</span>
                    </a>
                  @else
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="4" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada data proyek.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right: Form Update Project -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Perbarui Dokumentasi Proyek</h2>
          <div class="db-card__sub">Simpan ringkasan teknis dan tautan repositori</div>
        </div>
      </div>
      <div class="db-card__body">
        <form action="{{ route('dashboard.projects.update') }}" method="POST" style="display:grid;gap:14px;">
          @csrf
          @if (! $user->isIntern())
            <div class="db-field">
              <label class="db-label">Pilih Peserta Magang</label>
              <select name="intern_id" required class="db-select">
                @foreach ($allInterns->where('has_project', true) as $int)
                  <option value="{{ $int->id }}">{{ $int->user->name }} — {{ $int->institution?->canonical_name }}</option>
                @endforeach
              </select>
            </div>
          @endif

          <div class="db-field">
            <label class="db-label">Judul Proyek Akhir</label>
            <input
              type="text"
              name="project_title"
              required
              value="{{ $user->isIntern() ? ($user->internProfile?->project_title ?? '') : '' }}"
              placeholder="Contoh: Dashboard Otomasi Survei Harga Konsumen"
              class="db-input"
            >
          </div>

          <div class="db-field">
            <label class="db-label">Deskripsi & Luaran Teknis</label>
            <textarea
              name="project_description"
              rows="4"
              required
              placeholder="Jelaskan masalah yang diselesaikan, metode, dan hasil akhir proyek..."
              class="db-textarea"
            >{{ $user->isIntern() ? ($user->internProfile?->project_description ?? '') : '' }}</textarea>
          </div>

          <div class="db-field">
            <label class="db-label">Tautan Repositori / Laporan</label>
            <input
              type="text"
              name="project_url_or_file"
              value="{{ $user->isIntern() ? ($user->internProfile?->project_url_or_file ?? '') : '' }}"
              placeholder="https://github.com/..."
              class="db-input"
            >
          </div>

          <button type="submit" class="db-btn db-btn--primary" style="width:100%;">Simpan Dokumentasi</button>
        </form>
      </div>
    </div>
  </div>
</div>
