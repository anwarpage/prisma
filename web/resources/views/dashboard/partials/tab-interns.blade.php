@php
  $internGenderFilter = $internGenderFilter ?? '';
  $hasInternFilter = request()->filled('filter_institution') || request()->filled('filter_track') || $internGenderFilter !== '' || ! empty($internIssueFilter);
  $internsAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['interns.analytics'] ?? false);
@endphp

<div style="display:grid;gap:16px;">
  <div class="db-page-head">
    <div>
      <h1>Data Peserta Magang</h1>
      @if ($user->isMentor())
        <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">Hanya menampilkan peserta yang sedang atau pernah Anda bimbing.</div>
      @elseif ($user->isDualHatMentor())
        <div data-prisma-swap="subtitle" style="font-size:13px;color:var(--u-muted);margin-top:2px;">Mode {{ ($dualHatScope ?? 'all') === 'mine' ? 'Bimbingan Saya' : 'Semua Peserta Kantor' }} (merangkap Pembimbing).</div>
      @endif
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($user->isDualHatMentor())
        <nav class="db-seg-nav" aria-label="Cakupan Dual-Hat">
          <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $internGroup, 'scope' => 'all']) }}" class="{{ ($dualHatScope ?? 'all') === 'all' ? 'is-active' : '' }}">Semua Kantor</a>
          <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $internGroup, 'scope' => 'mine']) }}" class="{{ ($dualHatScope ?? 'all') === 'mine' ? 'is-active' : '' }}">Bimbingan Saya</a>
        </nav>
      @endif
      @if ($user->isOperationalManager())
        <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
          <x-ui.icon name="plus" size="16" />
          <span>Daftarkan Peserta</span>
        </button>
      @endif
    </div>
  </div>

  <!-- Single-Row Filter, Search & View Mode Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav aria-label="Kelompok peserta" class="db-seg-nav">
        @foreach (['active' => 'Aktif', 'alumni' => 'Alumni', 'all' => 'Semua'] as $grp => $grpLabel)
          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $grp] + request()->only(['filter_institution', 'filter_track', 'filter_gender', 'per_page', 'scope'])) }}"
            class="{{ $internGroup === $grp ? 'is-active' : '' }}"
            @if ($internGroup === $grp) aria-current="page" @endif
          >{{ $grpLabel }}</a>
        @endforeach
      </nav>

      <form action="{{ route('dashboard') }}" method="GET" style="display:contents;">
        <input type="hidden" name="tab" value="interns">
        <input type="hidden" name="filter_group" value="{{ $internGroup }}">
        @if (($dualHatScope ?? 'all') === 'mine')
          <input type="hidden" name="scope" value="mine">
        @endif
        @if ($internGenderFilter !== '')
          <input type="hidden" name="filter_gender" value="{{ $internGenderFilter }}">
        @endif
        @if (request()->filled('per_page'))
          <input type="hidden" name="per_page" value="{{ request('per_page') }}">
        @endif

        <select name="filter_institution" class="db-select" style="width:auto;max-width:210px;height:34px;" onchange="this.form.requestSubmit()" aria-label="Filter institusi">
          <option value="">Semua Institusi</option>
          @foreach ($institutions as $inst)
            <option value="{{ $inst->id }}" @selected(request('filter_institution') == $inst->id)>{{ $inst->canonical_name }}</option>
          @endforeach
        </select>

        <select name="filter_track" class="db-select" style="width:auto;height:34px;" onchange="this.form.requestSubmit()" aria-label="Filter program magang">
          <option value="">Semua Program</option>
          @foreach (\App\Models\InternProfile::TRACKS as $trackKey => $trackLabel)
            <option value="{{ $trackKey }}" @selected(request('filter_track') === $trackKey)>{{ $trackLabel }}</option>
          @endforeach
        </select>
      </form>

      <span data-prisma-swap="toolbar-extra" style="display:contents;">
        @if ($internGenderFilter !== '')
          @php
            $genderChipLabel = match ($internGenderFilter) {
                'L' => 'Gender: Laki-laki',
                'P' => 'Gender: Perempuan',
                default => 'Gender: Belum diisi',
            };
          @endphp
          <span class="ui-chip ui-chip--sky" style="height:28px;">{{ $genderChipLabel }}</span>
        @endif
        @if ($hasInternFilter)
          <a
            href="{{ route('dashboard', array_filter(['tab' => 'interns', 'filter_group' => $internGroup, 'scope' => ($dualHatScope ?? 'all') === 'mine' ? 'mine' : null])) }}"
            class="db-btn db-btn--ghost db-btn--sm"
            title="Hapus semua filter aktif"
          >
            <x-ui.icon name="rotate-ccw" size="13" />
            <span>Reset</span>
          </a>
        @endif
      </span>
    </div>

    <div class="db-toolbar__group">
      <label class="db-local-search" aria-label="Saring peserta magang">
        <x-ui.icon name="search" size="16" />
        <input id="internLocalSearch" type="search" data-tab-search="interns" placeholder="Cari nama, kampus, NIM..." autocomplete="off">
      </label>

      @if ($user->isStaff())
        <button
          type="button"
          class="db-analytics-btn {{ $internsAnalyticsOn ? 'is-active' : '' }}"
          data-analytics-toggle-btn="interns"
          aria-pressed="{{ $internsAnalyticsOn ? 'true' : 'false' }}"
          title="Tampilkan atau sembunyikan ringkasan grafik peserta"
          onclick="togglePageAnalytics('interns', this)"
        >
          <x-ui.icon name="bar-chart-2" size="15" />
          <span>Analitik</span>
        </button>
      @endif

      <div class="db-view-toggle" role="group" aria-label="Mode tampilan peserta magang" id="internViewToggle">
        <button type="button" data-view="list" onclick="setInternView('list')" title="Tampilan Tabel">
          <x-ui.icon name="list" size="16" />
          <span>List</span>
        </button>
        <button type="button" data-view="grid" onclick="setInternView('grid')" title="Tampilan Grid Kartu">
          <x-ui.icon name="layout-grid" size="16" />
          <span>Grid</span>
        </button>
      </div>
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:16px;">
    @include('dashboard.partials.analytics-interns')

    <!-- LIST TABLE VIEW -->
    <div id="internsListView" class="db-card">
      <div class="db-table-wrap">
        <table class="db-table db-table--fixed">
          <colgroup>
            <col style="width:24%;">
            <col style="width:23%;">
            <col style="width:15%;">
            <col style="width:18%;">
            <col style="width:10%;">
            <col style="width:10%;">
          </colgroup>
          <thead>
            <tr>
              <th>Peserta</th>
              <th>Institusi</th>
              <th>Program</th>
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
                $sameYear = $intern->start_date && $intern->end_date && $intern->start_date->year === $intern->end_date->year;
                $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
                    $intern->user->name,
                    $intern->nim_nisn,
                    $intern->phone,
                    $intern->institution?->canonical_name,
                    $intern->major?->canonical_name,
                    $intern->mentor?->division_name,
                ]))));
              @endphp
              <tr
                class="db-row-link"
                onclick="if(!event.target.closest('a,button,img')){const a=this.querySelector('a[href]');if(a)a.click();}"
                data-intern-item
                data-searchable-row="{{ $searchHaystack }}"
              >
                <td>
                  <div style="display:flex;align-items:center;gap:11px;min-width:0;">
                    @if ($intern->photo_url)
                      <img src="{{ $intern->photo_url }}" alt="{{ $intern->user->name }}" onclick="event.stopPropagation();openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" class="db-avatar-portrait">
                    @else
                      <span class="ui-avatar db-avatar-portrait-fallback">{{ $internInitials }}</span>
                    @endif
                    <div style="min-width:0;">
                      <a href="{{ $internDetailUrl }}" class="db-row-name">{{ $intern->user->name }}</a>
                      @if ($user->isMentor() && $intern->mentor_id !== $user->mentorProfile?->id)
                        <div style="margin-top:3px;"><span class="ui-chip ui-chip--warn" style="font-size:10.5px;">Riwayat Bimbingan</span></div>
                      @endif
                    </div>
                  </div>
                </td>
                <td style="font-size:13px;line-height:1.4;color:var(--p-body);">
                  {{ $intern->institution?->canonical_name ?? 'Institusi belum diisi' }}
                </td>
                <td style="font-size:13px;color:var(--p-body);">
                  {{ $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'Pemagangan Nasional' : 'Magang Mandiri' }}
                </td>
                <td style="font-size:13px;color:var(--u-muted);font-variant-numeric:tabular-nums;">
                  @if ($intern->start_date && $intern->end_date)
                    {{ $intern->start_date->format($sameYear ? 'd M' : 'd M Y') }} – {{ $intern->end_date->format('d M Y') }}
                  @else
                    Belum ditetapkan
                  @endif
                </td>
                <td>
                  <span class="ui-chip {{ $intern->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky' }}">{{ \App\Models\InternProfile::STAGES[$intern->stage] }}</span>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <a href="{{ $internDetailUrl }}" class="db-btn db-btn--sm">Detail</a>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" style="text-align:center;padding:32px;color:var(--u-muted);">Belum ada data peserta yang sesuai filter.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @include('dashboard.partials.pager', ['paginator' => $interns])
    </div>

    <!-- PORTRAIT GRID CARD VIEW -->
    <div id="internsGridView" style="display:none;gap:16px;">
      @if ($interns->isEmpty())
        <div class="db-card">
          <div class="db-empty">Belum ada data peserta yang sesuai filter.</div>
        </div>
      @else
        <div class="db-intern-grid">
          @foreach ($interns as $intern)
            @php
              $internInitials = collect(explode(' ', $intern->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
              $internDetailUrl = route('dashboard.interns.show', $intern);
              $sameYear = $intern->start_date && $intern->end_date && $intern->start_date->year === $intern->end_date->year;
              $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
                  $intern->user->name,
                  $intern->nim_nisn,
                  $intern->phone,
                  $intern->institution?->canonical_name,
                  $intern->major?->canonical_name,
                  $intern->mentor?->division_name,
              ]))));
            @endphp
            <a
              href="{{ $internDetailUrl }}"
              class="db-intern-card"
              data-intern-item
              data-searchable-row="{{ $searchHaystack }}"
            >
              <div class="db-intern-card__media">
                @if ($intern->photo_url)
                  <img src="{{ $intern->photo_url }}" alt="{{ $intern->user->name }}" loading="lazy">
                @else
                  <div class="db-intern-card__fallback" aria-hidden="true">{{ $internInitials }}</div>
                @endif
                <span class="db-intern-card__status ui-chip {{ $intern->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky' }}">
                  <span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$intern->stage] }}
                </span>
              </div>
              <div class="db-intern-card__body">
                <div class="db-intern-card__name">{{ $intern->user->name }}</div>
                <div class="db-intern-card__inst">
                  {{ $intern->institution?->canonical_name ?? 'Institusi belum diisi' }}
                </div>
                @if ($user->isMentor() && $intern->mentor_id !== $user->mentorProfile?->id)
                  <div style="margin-top:4px;"><span class="ui-chip ui-chip--warn" style="font-size:10.5px;">Riwayat Bimbingan</span></div>
                @endif
              </div>
            </a>
          @endforeach
        </div>

        <div class="db-card">
          @include('dashboard.partials.pager', ['paginator' => $interns])
        </div>
      @endif
    </div>

    <div id="internsFilterEmpty" class="db-card" style="display:none;">
      <div class="db-empty">Tidak ada peserta yang cocok dengan kata kunci pencarian di halaman ini.</div>
    </div>
  </div>
</div>

<script>
  (function () {
    const VIEW_KEY = 'prisma_interns_view';
    let activeView = localStorage.getItem(VIEW_KEY) || (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list';

    window.setInternView = function (mode) {
      activeView = mode === 'grid' ? 'grid' : 'list';
      localStorage.setItem(VIEW_KEY, activeView);
      const list = document.getElementById('internsListView');
      const grid = document.getElementById('internsGridView');
      if (list) list.style.display = activeView === 'list' ? '' : 'none';
      if (grid) grid.style.display = activeView === 'grid' ? 'grid' : 'none';
      document.querySelectorAll('#internViewToggle button').forEach(btn => {
        const isActive = btn.getAttribute('data-view') === activeView;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      applyInternFilters();
    };

    window.applyInternFilters = function () {
      const q = (document.getElementById('internLocalSearch')?.value || '').trim().toLowerCase();
      const containerId = activeView === 'grid' ? 'internsGridView' : 'internsListView';
      const container = document.getElementById(containerId);
      if (!container) return;

      const items = container.querySelectorAll('[data-intern-item]');
      let shown = 0;
      items.forEach(el => {
        const hit = !q || (el.getAttribute('data-searchable-row') || '').includes(q);
        el.style.display = hit ? '' : 'none';
        if (hit) shown++;
      });

      const empty = document.getElementById('internsFilterEmpty');
      if (empty) empty.style.display = (items.length > 0 && shown === 0) ? '' : 'none';
    };

    setInternView(activeView);
  })();
</script>
