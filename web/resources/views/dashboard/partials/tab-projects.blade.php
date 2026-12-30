@php
  $me = $user->internProfile;
  $canWrite = $user->isIntern() && $me?->is_current && ! $user->needsOnboarding();
  $canAddProject = $user->isOperationalManager() || $canWrite;

  $statsTotal = (int) ($projectStats['total'] ?? $projects->count());
  $catCounts = $projectCategoryCounts ?? collect();

  $projectDivisions = ($activeDivisions ?? collect())
      ->pluck('name')
      ->merge($mentors->pluck('division_name'))
      ->filter()
      ->unique()
      ->sort()
      ->values();

  $projectFilters = $projectFilters ?? ['category' => '', 'team' => '', 'division' => ''];
  $hasSecondaryFilter = $projectFilters['category'] !== '' || $projectFilters['division'] !== '';
  $hasAnyFilter = $hasSecondaryFilter || $projectFilters['team'] !== '';
  $scopeParam = ($dualHatScope ?? 'all') === 'mine' ? 'mine' : '';

  $projectFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'projects',
      'filter_category' => $projectFilters['category'],
      'filter_team' => $projectFilters['team'],
      'filter_division' => $projectFilters['division'],
      'scope' => $scopeParam,
      'per_page' => request('per_page'),
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $projectRows = $projects->map(function ($proj) use ($scopeParam) {
      $members = $proj->resolvedMembers();
      $memberNames = $members->map(fn ($m) => $m['intern']->user?->name)->filter()->values();
      $memberRoles = $members->map(fn ($m) => $m['role_name'])->filter()->values();
      $divisions = $members->map(fn ($m) => $m['intern']->mentor?->division_name)->filter()->unique()->values();
      $institutions = $members->map(fn ($m) => $m['intern']->institution?->canonical_name)->filter()->unique()->values();

      $primaryName = $memberNames->first() ?? '—';
      $extraMemberCount = max(0, $memberNames->count() - 1);
      $allMemberNames = $memberNames->implode(', ');

      $searchBlob = mb_strtolower(trim(implode(' ', array_filter([
          $proj->title,
          $proj->category_label,
          $proj->description,
          implode(' ', $proj->tech_stack ?? []),
          $allMemberNames,
          $memberRoles->implode(' '),
          $divisions->implode(' '),
          $institutions->implode(' '),
      ]))));

      return [
          'proj' => $proj,
          'primaryName' => $primaryName,
          'extraMemberCount' => $extraMemberCount,
          'allMemberNames' => $allMemberNames,
          'updatedLabel' => $proj->updated_at?->locale('id')->translatedFormat('d M Y') ?? '—',
          'detailUrl' => route('dashboard.projects.show', array_filter(['project' => $proj, 'scope' => $scopeParam ?: null])),
          'search' => $searchBlob,
      ];
  });
@endphp

<div style="display:grid;gap:16px;">
  <!-- Page Header (Selaras dengan Data Peserta, Data Mentor, dan Dokumen) -->
  <div class="db-page-head">
    <div>
      <h1>Proyek Akhir</h1>
      <div data-prisma-swap="subtitle" style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($user->isIntern())
          Dokumentasi proyek akhir maupun proyek sukarela Anda selama magang — individu atau tim.
        @elseif ($user->isDualHatMentor())
          Mode {{ ($dualHatScope ?? 'all') === 'mine' ? 'Bimbingan Saya' : 'Semua Proyek Kantor' }} — portofolio karya peserta magang BPS Kabupaten Banjar.
        @else
          Portofolio karya peserta magang BPS Kabupaten Banjar, baik individu maupun kolaborasi tim.
        @endif
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($user->isDualHatMentor())
        <nav class="db-seg-nav" aria-label="Cakupan proyek">
          <a href="{{ route('dashboard', ['tab' => 'projects', 'scope' => 'all']) }}" class="{{ ($dualHatScope ?? 'all') === 'all' ? 'is-active' : '' }}">Semua Kantor</a>
          <a href="{{ route('dashboard', ['tab' => 'projects', 'scope' => 'mine']) }}" class="{{ ($dualHatScope ?? 'all') === 'mine' ? 'is-active' : '' }}">Bimbingan Saya</a>
        </nav>
      @endif
      @if ($canAddProject)
        <a href="{{ route('dashboard.projects.create', array_filter(['scope' => $scopeParam ?: null])) }}" class="db-btn db-btn--primary">
          <x-ui.icon name="plus" size="16" />
          <span>Tambah Proyek</span>
        </a>
      @endif
    </div>
  </div>

  <!-- Single-Row Filter, Dropdown Kategori, Search & View Mode Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      @if (! $user->isIntern())
        <nav aria-label="Format pengerjaan proyek" class="db-seg-nav">
          @foreach (['' => 'Semua', 'team' => 'Tim', 'solo' => 'Individu'] as $teamKey => $teamLabel)
            <a
              href="{{ route('dashboard', $projectFilterParams(['filter_team' => $teamKey])) }}"
              class="{{ $projectFilters['team'] === $teamKey ? 'is-active' : '' }}"
              @if ($projectFilters['team'] === $teamKey) aria-current="page" @endif
            >{{ $teamLabel }}</a>
          @endforeach
        </nav>
      @endif

      <select
        id="projectCategoryFilter"
        class="db-select"
        style="width:auto;min-width:195px;height:34px;"
        onchange="applyProjectServerFilters()"
        aria-label="Filter kategori proyek"
      >
        <option value="">Semua Kategori ({{ $statsTotal }})</option>
        @foreach (\App\Models\InternProject::CATEGORIES as $catKey => $catLabel)
          @php $cCount = (int) ($catCounts[$catKey] ?? 0); @endphp
          <option value="{{ $catKey }}" @selected($projectFilters['category'] === $catKey)>{{ $catLabel }} ({{ $cCount }})</option>
        @endforeach
      </select>

      @if ($user->canViewAllOfficeData() && ($dualHatScope ?? 'all') !== 'mine')
        <select
          id="projectDivisionFilter"
          class="db-select"
          style="width:auto;max-width:210px;height:34px;"
          onchange="applyProjectServerFilters()"
          aria-label="Filter divisi BPS"
        >
          <option value="">Semua Divisi</option>
          @foreach ($projectDivisions as $div)
            <option value="{{ $div }}" @selected($projectFilters['division'] === $div)>{{ $div }}</option>
          @endforeach
        </select>
      @endif

      <span data-prisma-swap="toolbar-extra" style="display:contents;">
        @if ($hasSecondaryFilter)
          <a
            href="{{ route('dashboard', $projectFilterParams(['filter_category' => '', 'filter_division' => ''])) }}"
            class="db-btn db-btn--ghost db-btn--sm"
            title="Hapus filter kategori dan divisi"
          >
            <x-ui.icon name="rotate-ccw" size="13" />
            <span>Reset</span>
          </a>
        @endif
      </span>
    </div>

    <div class="db-toolbar__group">
      <label class="db-local-search" for="projectLocalSearch" aria-label="Cari proyek">
        <x-ui.icon name="search" size="16" />
        <input id="projectLocalSearch" type="search" data-tab-search="projects" placeholder="Cari judul, peserta, kategori..." autocomplete="off">
      </label>

      @if ($user->isStaff())
        @php $projectsAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['projects.analytics'] ?? false); @endphp
        <button
          type="button"
          class="db-analytics-btn {{ $projectsAnalyticsOn ? 'is-active' : '' }}"
          data-analytics-toggle-btn="projects"
          aria-pressed="{{ $projectsAnalyticsOn ? 'true' : 'false' }}"
          title="Tampilkan atau sembunyikan ringkasan grafik proyek"
          onclick="togglePageAnalytics('projects', this)"
        >
          <x-ui.icon name="bar-chart-2" size="15" />
          <span>Analitik</span>
        </button>
      @endif

      <div class="db-view-toggle" role="group" aria-label="Mode tampilan proyek" id="projectViewToggle">
        <button type="button" data-view="list" onclick="setProjectView('list')" title="Tampilan Daftar">
          <x-ui.icon name="list" size="16" />
          <span>List</span>
        </button>
        <button type="button" data-view="grid" onclick="setProjectView('grid')" title="Tampilan Grid">
          <x-ui.icon name="layout-grid" size="16" />
          <span>Grid</span>
        </button>
      </div>
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:16px;">
    @include('dashboard.partials.analytics-projects')

    @if ($projectRows->isEmpty())
      <div id="projectsListView" hidden></div>
      <div id="projectsGridView" hidden></div>
      <div class="db-card">
        <div class="db-empty">
          <strong>{{ $hasAnyFilter ? 'Tidak ada proyek yang sesuai filter' : 'Belum ada proyek' }}</strong>
          <span>
            @if ($hasAnyFilter)
              Ubah atau tampilkan ulang semua proyek untuk melihat kategori, format pengerjaan, atau divisi lain.
            @elseif ($canAddProject)
              Dokumentasikan proyek akhir atau proyek sukarela Anda — baik dikerjakan sendiri maupun bersama tim.
            @else
              Belum ada proyek yang didokumentasikan oleh peserta magang.
            @endif
          </span>
          @if ($hasAnyFilter)
            <div style="margin-top:6px;">
              <a href="{{ route('dashboard', array_filter(['tab' => 'projects', 'scope' => $scopeParam])) }}" class="db-btn db-btn--sm">
                <x-ui.icon name="rotate-ccw" size="13" />
                <span>Tampilkan Semua Proyek</span>
              </a>
            </div>
          @elseif ($canAddProject)
            <div style="margin-top:6px;">
              <a href="{{ route('dashboard.projects.create', array_filter(['scope' => $scopeParam ?: null])) }}" class="db-btn db-btn--primary db-btn--sm">
                <x-ui.icon name="plus" size="14" />
                <span>Tambah Proyek Pertama</span>
              </a>
            </div>
          @endif
        </div>
      </div>
    @else
      <!-- LIST TABLE VIEW (1 kolom = 1 informasi, seluruh baris bisa diklik seperti Data Peserta & Mentor) -->
      <div id="projectsListView" class="db-card">
        <div class="db-table-wrap">
          <table class="db-table db-table--fixed">
            <colgroup>
              <col style="width:36%;">
              <col style="width:22%;">
              <col style="width:21%;">
              <col style="width:13%;">
              <col style="width:8%;">
            </colgroup>
            <thead>
              <tr>
                <th>Judul</th>
                <th>Kategori</th>
                <th>Peserta</th>
                <th>Diperbarui</th>
                <th style="text-align:right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($projectRows as $row)
                @php $proj = $row['proj']; @endphp
                <tr
                  class="db-row-link"
                  onclick="if(!event.target.closest('a,button,img')){const a=this.querySelector('a[href]');if(a)a.click();}"
                  data-project-item
                  data-search="{{ $row['search'] }}"
                >
                  <td>
                    <a href="{{ $row['detailUrl'] }}" class="db-row-name">{{ $proj->title }}</a>
                  </td>
                  <td style="font-size:13px;line-height:1.4;color:var(--p-body);">
                    {{ $proj->category_label }}
                  </td>
                  <td>
                    <div class="db-doc-intern-inline" title="{{ $row['allMemberNames'] }}">
                      <span class="db-doc-intern-inline__name">{{ $row['primaryName'] }}</span>
                      @if ($row['extraMemberCount'] > 0)
                        <span class="db-doc-overflow-pill">+{{ $row['extraMemberCount'] }}</span>
                      @endif
                    </div>
                  </td>
                  <td style="font-size:13px;color:var(--u-muted);font-variant-numeric:tabular-nums;white-space:nowrap;">
                    {{ $row['updatedLabel'] }}
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <a href="{{ $row['detailUrl'] }}" class="db-btn db-btn--sm">Detail</a>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        @if ($projects instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $projects->total() > 0)
          @include('dashboard.partials.pager', ['paginator' => $projects])
        @endif
      </div>

      <!-- CLEAN GRID CARD VIEW (4 slot terfokus, 1 informasi per slot, seluruh kartu bisa diklik) -->
      <div id="projectsGridView" style="display:none;gap:16px;">
        <div class="db-proj-grid">
          @foreach ($projectRows as $row)
            @php $proj = $row['proj']; @endphp
            <a
              href="{{ $row['detailUrl'] }}"
              class="db-proj-card"
              data-project-item
              data-search="{{ $row['search'] }}"
            >
              <div class="db-proj-card__cat">{{ $proj->category_label }}</div>

              <div class="db-proj-card__title">{{ $proj->title }}</div>

              <div class="db-proj-card__foot">
                <div class="db-doc-intern-inline" title="{{ $row['allMemberNames'] }}" style="min-width:0;flex:1;">
                  <span class="db-doc-intern-inline__name">{{ $row['primaryName'] }}</span>
                  @if ($row['extraMemberCount'] > 0)
                    <span class="db-doc-overflow-pill">+{{ $row['extraMemberCount'] }}</span>
                  @endif
                </div>
                <span class="db-proj-card__date">{{ $row['updatedLabel'] }}</span>
              </div>
            </a>
          @endforeach
        </div>

        @if ($projects instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $projects->total() > 0)
          <div class="db-card">
            @include('dashboard.partials.pager', ['paginator' => $projects])
          </div>
        @endif
      </div>

      <div id="projectsFilterEmpty" class="db-card" style="display:none;">
        <div class="db-empty">Tidak ada proyek yang cocok dengan kata kunci pencarian di halaman ini.</div>
      </div>
    @endif
  </div>
</div>

<script>
  (function () {
    const VIEW_KEY = 'prisma_projects_view';
    let activeView = localStorage.getItem(VIEW_KEY) || (window.__prismaPrefs && window.__prismaPrefs.default_view) || 'list';

    window.setProjectView = function (mode) {
      activeView = mode === 'grid' ? 'grid' : 'list';
      localStorage.setItem(VIEW_KEY, activeView);
      const list = document.getElementById('projectsListView');
      const grid = document.getElementById('projectsGridView');
      if (list && !list.hidden) list.style.display = activeView === 'list' ? '' : 'none';
      if (grid && !grid.hidden) grid.style.display = activeView === 'grid' ? 'grid' : 'none';
      document.querySelectorAll('#projectViewToggle button').forEach(function (btn) {
        const isActive = btn.getAttribute('data-view') === activeView;
        btn.classList.toggle('is-active', isActive);
        btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
      });
      applyProjectFilters();
    };

    window.applyProjectServerFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'projects');
      const currentParams = new URLSearchParams(window.location.search);
      const activeTeam = currentParams.get('filter_team') || '';
      const activeScope = currentParams.get('scope') || '';
      const activePerPage = currentParams.get('per_page') || '';
      if (activeTeam) url.searchParams.set('filter_team', activeTeam);
      if (activeScope === 'mine') url.searchParams.set('scope', 'mine');
      if (activePerPage) url.searchParams.set('per_page', activePerPage);

      const cat = document.getElementById('projectCategoryFilter')?.value || '';
      if (cat) url.searchParams.set('filter_category', cat);
      const div = document.getElementById('projectDivisionFilter')?.value || '';
      if (div) url.searchParams.set('filter_division', div);

      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'projects' });
      } else {
        window.location.href = url.toString();
      }
    };

    window.applyProjectFilters = function () {
      const q = (document.getElementById('projectLocalSearch')?.value || '').trim().toLowerCase();
      const containerId = activeView === 'grid' ? 'projectsGridView' : 'projectsListView';
      const container = document.getElementById(containerId);
      if (!container) return;

      const items = container.querySelectorAll('[data-project-item]');
      let shown = 0;
      items.forEach(function (el) {
        const show = !q || (el.getAttribute('data-search') || '').includes(q);
        el.style.display = show ? '' : 'none';
        if (show) shown++;
      });

      const empty = document.getElementById('projectsFilterEmpty');
      if (empty) empty.style.display = (items.length > 0 && shown === 0) ? '' : 'none';
    };

    setProjectView(activeView);
  })();
</script>
