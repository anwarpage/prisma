@php
  use App\Support\EvaluationScale;

  $canManageMentors = $user->isOperationalManager();
  $mentorView = $mentorView ?? 'directory';
  $mentorFilters = $mentorFilters ?? ['division' => '', 'load' => 'all'];
  $hasMentorFilter = ($mentorFilters['division'] ?? '') !== '';
  $directoryMentors = $filteredMentors ?? $mentors;
  $unassignedActiveCount = (int) ($unassignedActiveCount ?? 0);
@endphp

<div style="display:grid;gap:16px;">
  <div class="db-page-head">
    <div>
      <h1>Data Mentor</h1>
      <div data-prisma-swap="subtitle" style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($mentorView === 'grouping')
          Atur penempatan peserta magang aktif ke pembimbing BPS dengan seret-dan-lepas. Riwayat alumni tersedia di halaman detail tiap pembimbing.
        @else
          Daftar pembimbing aktif BPS Kabupaten Banjar beserta divisi penempatan, beban bimbingan aktif, dan indeks pembimbingan.
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      <nav aria-label="Halaman Data Mentor" class="db-seg-nav">
        <a
          href="{{ route('dashboard', ['tab' => 'mentors', 'view' => 'directory']) }}"
          data-pjax-full
          class="{{ $mentorView === 'directory' ? 'is-active' : '' }}"
          @if ($mentorView === 'directory') aria-current="page" @endif
        >Daftar Mentor</a>
        <a
          href="{{ route('dashboard', ['tab' => 'mentors', 'view' => 'grouping']) }}"
          data-pjax-full
          class="{{ $mentorView === 'grouping' ? 'is-active' : '' }}"
          @if ($mentorView === 'grouping') aria-current="page" @endif
        >
          <span>Pengelompokan Peserta</span>
          <span
            id="kanbanTabUnassignedBadge"
            class="db-seg-badge {{ $unassignedActiveCount > 0 ? '' : 'is-hidden' }}"
            title="Peserta aktif belum memiliki pembimbing"
          >{{ $unassignedActiveCount }}</span>
        </a>
      </nav>

      @if ($canManageMentors)
        <button type="button" onclick="openModal('modalAddMentor')" class="db-btn db-btn--primary">
          <x-ui.icon name="plus" size="16" />
          <span>Tambah Akun Mentor</span>
        </button>
      @endif
    </div>
  </div>

  @if ($mentorView === 'grouping')
    <div data-prisma-swap="body" style="display:grid;gap:16px;">
      @include('dashboard.partials.tab-mentors-kanban')
    </div>
  @else
    <!-- Single-Row Filter, Search & View Mode Toolbar (stasioner di luar swap, selaras dengan Data Peserta & Proyek Akhir) -->
    <div class="db-toolbar">
      <div class="db-toolbar__group">
        <nav aria-label="Filter beban bimbingan" class="db-seg-nav">
          @foreach (['all' => 'Semua', 'active' => 'Membimbing', 'empty' => 'Tersedia'] as $loadKey => $loadLabel)
            <a
              href="{{ route('dashboard', array_filter(['tab' => 'mentors', 'view' => 'directory', 'filter_load' => $loadKey === 'all' ? null : $loadKey, 'filter_division' => $mentorFilters['division'] ?: null])) }}"
              class="{{ ($mentorFilters['load'] ?? 'all') === $loadKey ? 'is-active' : '' }}"
              @if (($mentorFilters['load'] ?? 'all') === $loadKey) aria-current="page" @endif
            >{{ $loadLabel }}</a>
          @endforeach
        </nav>

        <form action="{{ route('dashboard') }}" method="GET" style="display:contents;">
          <input type="hidden" name="tab" value="mentors">
          <input type="hidden" name="view" value="directory">
          <input type="hidden" name="filter_load" value="{{ ($mentorFilters['load'] ?? 'all') !== 'all' ? $mentorFilters['load'] : '' }}">

          <select name="filter_division" class="db-select" style="width:auto;max-width:220px;height:34px;" onchange="this.form.requestSubmit()" aria-label="Filter divisi pembimbing">
            <option value="">Semua Divisi</option>
            @foreach (($activeDivisions ?? collect()) as $div)
              <option value="{{ $div->id }}" @selected((string) ($mentorFilters['division'] ?? '') === (string) $div->id)>{{ $div->name }}</option>
            @endforeach
          </select>
        </form>

        <span data-prisma-swap="toolbar-extra" style="display:contents;">
          @if ($hasMentorFilter)
            <a
              href="{{ route('dashboard', array_filter(['tab' => 'mentors', 'view' => 'directory', 'filter_load' => ($mentorFilters['load'] ?? 'all') !== 'all' ? $mentorFilters['load'] : null])) }}"
              class="db-btn db-btn--ghost db-btn--sm"
              title="Hapus filter divisi"
            >
              <x-ui.icon name="rotate-ccw" size="13" />
              <span>Reset</span>
            </a>
          @endif
        </span>
      </div>

      <div class="db-toolbar__group">
        <label class="db-local-search" aria-label="Saring pembimbing">
          <x-ui.icon name="search" size="16" />
          <input id="mentorLocalSearch" type="search" data-tab-search="mentors" placeholder="Cari nama, divisi, NIP..." autocomplete="off">
        </label>

        @php $mentorsAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['mentors.analytics'] ?? false); @endphp
        <button
          type="button"
          class="db-analytics-btn {{ $mentorsAnalyticsOn ? 'is-active' : '' }}"
          data-analytics-toggle-btn="mentors"
          aria-pressed="{{ $mentorsAnalyticsOn ? 'true' : 'false' }}"
          title="Tampilkan atau sembunyikan ringkasan grafik pembimbing"
          onclick="togglePageAnalytics('mentors', this)"
        >
          <x-ui.icon name="bar-chart-2" size="15" />
          <span>Analitik</span>
        </button>

        <div class="db-view-toggle" role="group" aria-label="Mode tampilan data mentor" id="mentorViewToggle">
          <button type="button" data-view="list" onclick="setMentorView('list')" title="Tampilan Tabel">
            <x-ui.icon name="list" size="16" />
            <span>List</span>
          </button>
          <button type="button" data-view="grid" onclick="setMentorView('grid')" title="Tampilan Grid Kartu">
            <x-ui.icon name="layout-grid" size="16" />
            <span>Grid</span>
          </button>
        </div>
      </div>
    </div>

    <div data-prisma-swap="body" style="display:grid;gap:16px;">
      @include('dashboard.partials.analytics-mentors')

      <!-- LIST TABLE VIEW (1 kolom = 1 informasi, selaras dengan Data Peserta) -->
      <div id="mentorsListView" class="db-card">
        <div class="db-table-wrap">
          <table class="db-table db-table--fixed">
            <colgroup>
              <col style="width:34%;">
              <col style="width:24%;">
              <col style="width:16%;">
              <col style="width:16%;">
              <col style="width:10%;">
            </colgroup>
            <thead>
              <tr>
                <th>Nama Pembimbing</th>
                <th>Divisi</th>
                <th>Bimbingan Aktif</th>
                <th>Indeks Pembimbing</th>
                <th style="text-align:right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($directoryMentors as $m)
                @php
                  $mInitials = collect(explode(' ', $m->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                  $mentorDetailUrl = route('dashboard.mentors.show', $m);
                  $fbAvg = $m->feedback_avg !== null ? round((float) $m->feedback_avg, 2) : null;
                  $fbGrade = $fbAvg !== null ? EvaluationScale::gradeFromAverage($fbAvg) : null;
                  $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
                      $m->user->name,
                      $m->nip,
                      $m->division_name,
                      $m->position,
                      implode(' ', $m->expertise_tags ?? []),
                  ]))));
                @endphp
                <tr
                  class="db-row-link"
                  onclick="if(!event.target.closest('a,button,img')){const a=this.querySelector('a[href]');if(a)a.click();}"
                  data-mentor-item
                  data-searchable-row="{{ $searchHaystack }}"
                >
                  <td>
                    <div style="display:flex;align-items:center;gap:11px;min-width:0;">
                      @if ($m->user->photo_url)
                        <img src="{{ $m->user->photo_url }}" alt="{{ $m->user->name }}" onclick="event.stopPropagation();openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" class="db-avatar-portrait">
                      @else
                        <span class="ui-avatar db-avatar-portrait-fallback">{{ $mInitials }}</span>
                      @endif
                      <div style="min-width:0;">
                        <a href="{{ $mentorDetailUrl }}" class="db-row-name">{{ $m->user->name }}</a>
                      </div>
                    </div>
                  </td>
                  <td style="font-size:13px;line-height:1.4;color:var(--p-body);">
                    {{ $m->division_name }}
                  </td>
                  <td>
                    <span class="ui-chip {{ $m->active_interns_count > 0 ? 'ui-chip--green' : '' }}">
                      {{ $m->active_interns_count > 0 ? $m->active_interns_count . ' aktif' : 'Tersedia' }}
                    </span>
                  </td>
                  <td style="font-variant-numeric:tabular-nums;">
                    @if ($fbAvg !== null)
                      <span class="ui-chip {{ EvaluationScale::toneOf($fbGrade) }}" title="{{ $user->isKepalaBps() ? 'Predikat rata-rata seluruh umpan balik peserta' : 'Predikat rata-rata agregat umpan balik alumni' }}">
                        {{ EvaluationScale::labelOf($fbGrade) }}
                      </span>
                    @else
                      <span style="font-size:13px;color:var(--u-faint);">Belum ada</span>
                    @endif
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <a href="{{ $mentorDetailUrl }}" class="db-btn db-btn--sm">Detail</a>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="5" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada pembimbing yang sesuai filter.</td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <!-- PORTRAIT GRID CARD VIEW (selaras dengan Data Peserta) -->
      <div id="mentorsGridView" style="display:none;gap:16px;">
        @if ($directoryMentors->isEmpty())
          <div class="db-card">
            <div class="db-empty">Belum ada pembimbing yang sesuai filter.</div>
          </div>
        @else
          <div class="db-intern-grid">
            @foreach ($directoryMentors as $m)
              @php
                $mInitials = collect(explode(' ', $m->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                $mentorDetailUrl = route('dashboard.mentors.show', $m);
                $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
                    $m->user->name,
                    $m->nip,
                    $m->division_name,
                    $m->position,
                    implode(' ', $m->expertise_tags ?? []),
                ]))));
              @endphp
              <a
                href="{{ $mentorDetailUrl }}"
                class="db-intern-card"
                data-mentor-item
                data-searchable-row="{{ $searchHaystack }}"
              >
                <div class="db-intern-card__media">
                  @if ($m->user->photo_url)
                    <img src="{{ $m->user->photo_url }}" alt="{{ $m->user->name }}" loading="lazy">
                  @else
                    <div class="db-intern-card__fallback" aria-hidden="true">{{ $mInitials }}</div>
                  @endif
                  <span class="db-intern-card__status ui-chip {{ $m->active_interns_count > 0 ? 'ui-chip--green' : '' }}">
                    {{ $m->active_interns_count > 0 ? $m->active_interns_count . ' aktif' : 'Tersedia' }}
                  </span>
                </div>
                <div class="db-intern-card__body">
                  <div class="db-intern-card__name">{{ $m->user->name }}</div>
                  <div class="db-intern-card__inst">{{ $m->division_name }}</div>
                </div>
              </a>
            @endforeach
          </div>
        @endif
      </div>

      <div id="mentorsFilterEmpty" class="db-card" style="display:none;">
        <div class="db-empty">Tidak ada pembimbing yang cocok dengan kata kunci pencarian.</div>
      </div>

      <script>
        (function () {
          const VIEW_KEY = 'prisma_mentors_view';
          let activeView = localStorage.getItem(VIEW_KEY) || (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list';

          window.setMentorView = function (mode) {
            activeView = mode === 'grid' ? 'grid' : 'list';
            localStorage.setItem(VIEW_KEY, activeView);
            const list = document.getElementById('mentorsListView');
            const grid = document.getElementById('mentorsGridView');
            if (list) list.style.display = activeView === 'list' ? '' : 'none';
            if (grid) grid.style.display = activeView === 'grid' ? 'grid' : 'none';
            document.querySelectorAll('#mentorViewToggle button').forEach(function (btn) {
              const isActive = btn.getAttribute('data-view') === activeView;
              btn.classList.toggle('is-active', isActive);
              btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
            applyMentorFilters();
          };

          window.applyMentorFilters = function () {
            const q = (document.getElementById('mentorLocalSearch')?.value || '').trim().toLowerCase();
            const containerId = activeView === 'grid' ? 'mentorsGridView' : 'mentorsListView';
            const container = document.getElementById(containerId);
            if (!container) return;

            const items = container.querySelectorAll('[data-mentor-item]');
            let shown = 0;
            items.forEach(function (el) {
              const hit = !q || (el.getAttribute('data-searchable-row') || '').includes(q);
              el.style.display = hit ? '' : 'none';
              if (hit) shown++;
            });

            const empty = document.getElementById('mentorsFilterEmpty');
            if (empty) empty.style.display = (items.length > 0 && shown === 0) ? '' : 'none';
          };

          setMentorView(activeView);
        })();
      </script>
    </div>
  @endif
</div>
