@php
  $me = $user->internProfile;
  $canWrite = $user->isIntern() && $me?->has_project && $me->is_current && ! $user->needsOnboarding();
  $canAddProject = $user->isSuperAdmin() || $canWrite;

  $eligibleInterns = $summaryInterns->where('is_current', true)->values();
  $submittedCount = $projectStats['submitted'] ?? $projects->where('status', 'SUBMITTED')->count();
  $approvedCount = $projectStats['approved'] ?? $projects->where('status', 'APPROVED')->count();
  $revisionCount = $projectStats['revision'] ?? $projects->where('status', 'REVISION')->count();
  $totalProjectsCount = $projectStats['total'] ?? $projects->count();
  $missingInternsCount = $eligibleInterns->filter(fn ($i) => $i->has_project && $i->projects->isEmpty())->count();

  $divisions = $mentors->pluck('bps_division')->filter()->unique()->sort()->values();
  $projectFilters = $projectFilters ?? ['status' => '', 'category' => '', 'division' => ''];
  $projectFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'projects',
      'filter_status' => $projectFilters['status'],
      'filter_category' => $projectFilters['category'],
      'filter_division' => $projectFilters['division'],
  ], $overrides), fn ($v) => $v !== null && $v !== '');

  $projectRows = $projects->map(function ($proj) use ($user) {
      $payload = $proj->payload($user);
      $hasLinks = (bool) ($proj->repo_url || $proj->demo_url || $proj->document_path);
      $searchBlob = mb_strtolower(implode(' ', [
          $proj->title,
          $proj->category_label,
          $proj->description,
          implode(' ', $proj->tech_stack ?? []),
          $proj->intern?->user?->name ?? '',
          $proj->intern?->institution?->canonical_name ?? '',
          $proj->intern?->mentor?->bps_division ?? '',
      ]));

      return [
          'proj' => $proj,
          'payload' => $payload,
          'hasLinks' => $hasLinks,
          'hasMenu' => $hasLinks || $payload['can_manage'],
          'search' => $searchBlob,
          'docPreviewUrl' => $proj->document_path ? route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj->id]) : null,
          'docDownloadUrl' => $proj->document_path ? route('dashboard.archives.download', ['type' => 'project', 'id' => $proj->id]) : null,
      ];
  });
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Proyek Akhir</h1>
    @if ($canAddProject)
      <button type="button" onclick="openProjectFormModal(null)" class="db-btn db-btn--primary">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        <span>Tambah Proyek</span>
      </button>
    @endif
  </div>

  @if ($user->isIntern() && ! $canWrite)
    <div class="db-banner db-banner--warn">
      <span>
        {{ ! $me?->has_project
            ? 'Program Anda tidak mewajibkan proyek akhir.'
            : ($user->needsOnboarding()
                ? 'Lengkapi biodata pendaftaran Anda terlebih dahulu sebelum menambahkan proyek akhir.'
                : 'Masa magang Anda telah selesai; daftar proyek akhir tersimpan dalam mode baca (arsip).') }}
      </span>
    </div>
  @endif

  <!-- KPI Strip -->
  <section class="db-stat-strip" data-prisma-swap="kpi" aria-label="Ringkasan proyek akhir">
    <div class="db-stat">
      <div class="db-stat__label">Total Proyek</div>
      <div class="db-stat__val">{{ $totalProjectsCount }}</div>
      <div class="db-stat__meta">{{ $user->isIntern() ? 'Portofolio proyek Anda' : 'Terkumpul di sistem' }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Menunggu Review</div>
      <div class="db-stat__val">{{ $submittedCount }}</div>
      <div class="db-stat__meta">Perlu ditinjau pembimbing</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Disetujui</div>
      <div class="db-stat__val">{{ $approvedCount }}</div>
      <div class="db-stat__meta">Sudah disahkan pembimbing</div>
    </div>
    @if ($user->isIntern())
      <div class="db-stat">
        <div class="db-stat__label">Perlu Revisi</div>
        <div class="db-stat__val">{{ $revisionCount }}</div>
        <div class="db-stat__meta">{{ $revisionCount ? 'Cek catatan pembimbing' : 'Tidak ada revisi aktif' }}</div>
      </div>
    @else
      <div class="db-stat">
        <div class="db-stat__label">Belum Mengumpulkan</div>
        <div class="db-stat__val">{{ $missingInternsCount }}</div>
        <div class="db-stat__meta">Peserta wajib proyek tanpa submisi</div>
      </div>
    @endif
  </section>

  <!-- Filter & View Mode Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav class="db-seg-nav" aria-label="Filter status proyek" id="projectStatusFilter">
        <a href="{{ route('dashboard', $projectFilterParams(['filter_status' => ''])) }}" class="{{ $projectFilters['status'] === '' ? 'is-active' : '' }}" @if ($projectFilters['status'] === '') aria-current="page" @endif>Semua ({{ $totalProjectsCount }})</a>
        <a href="{{ route('dashboard', $projectFilterParams(['filter_status' => 'SUBMITTED'])) }}" class="{{ $projectFilters['status'] === 'SUBMITTED' ? 'is-active' : '' }}" @if ($projectFilters['status'] === 'SUBMITTED') aria-current="page" @endif>Menunggu ({{ $submittedCount }})</a>
        <a href="{{ route('dashboard', $projectFilterParams(['filter_status' => 'REVISION'])) }}" class="{{ $projectFilters['status'] === 'REVISION' ? 'is-active' : '' }}" @if ($projectFilters['status'] === 'REVISION') aria-current="page" @endif>Revisi ({{ $revisionCount }})</a>
        <a href="{{ route('dashboard', $projectFilterParams(['filter_status' => 'APPROVED'])) }}" class="{{ $projectFilters['status'] === 'APPROVED' ? 'is-active' : '' }}" @if ($projectFilters['status'] === 'APPROVED') aria-current="page" @endif>Disetujui ({{ $approvedCount }})</a>
      </nav>

      <select id="projectCategoryFilter" class="db-select" style="width:auto;min-width:160px;height:34px;" onchange="applyProjectServerFilters()" aria-label="Filter kategori proyek">
        <option value="">Semua Kategori</option>
        @foreach (\App\Models\InternProject::CATEGORIES as $catKey => $catLabel)
          <option value="{{ $catKey }}" @selected($projectFilters['category'] === $catKey)>{{ $catLabel }}</option>
        @endforeach
      </select>

      @if ($user->isSuperAdmin())
        <select id="projectDivisionFilter" class="db-select" style="width:auto;min-width:150px;height:34px;" onchange="applyProjectServerFilters()" aria-label="Filter fungsi BPS">
          <option value="">Semua Fungsi BPS</option>
          @foreach ($divisions as $div)
            <option value="{{ $div }}" @selected($projectFilters['division'] === $div)>Fungsi {{ $div }}</option>
          @endforeach
        </select>
      @endif
    </div>

    <div class="db-toolbar__group">
      <label class="db-local-search" aria-label="Saring proyek akhir">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input id="projectLocalSearch" type="search" data-tab-search="projects" placeholder="Saring proyek atau peserta..." autocomplete="off">
      </label>

      <div class="db-view-toggle" role="group" aria-label="Mode tampilan proyek" id="projectViewToggle">
      <button type="button" data-view="grid" onclick="setProjectView('grid')" title="Tampilan Grid Card">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
        <span>Grid</span>
      </button>
      <button type="button" data-view="list" onclick="setProjectView('list')" title="Tampilan Daftar">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" x2="21" y1="6" y2="6"/><line x1="8" x2="21" y1="12" y2="12"/><line x1="8" x2="21" y1="18" y2="18"/><line x1="3" x2="3.01" y1="6" y2="6"/><line x1="3" x2="3.01" y1="12" y2="12"/><line x1="3" x2="3.01" y1="18" y2="18"/></svg>
        <span>List</span>
      </button>
    </div>
    </div>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
  <!-- GRID CARD VIEW -->
  <div id="projectsGridView" class="db-card-grid">
    @forelse ($projectRows as $row)
      @php
        $proj = $row['proj'];
        $payload = $row['payload'];
      @endphp
      <article
        class="db-item-card"
        data-project-item
        data-search="{{ $row['search'] }}"
      >
        <div class="db-item-card__body">
          <div class="db-item-card__top">
            <span class="ui-chip ui-chip--accent">{{ $proj->category_label }}</span>
            <span class="ui-chip {{ $proj->status_tone }}"><span class="ui-dot"></span>{{ $proj->status_label }}</span>
          </div>

          <h3 class="db-item-card__title">{{ $proj->title }}</h3>

          @unless ($user->isIntern())
            <div class="db-item-card__meta">
              <strong style="color:var(--u-ink);font-weight:500;">{{ $proj->intern?->user?->name }}</strong>
              <span>·</span>
              <span>{{ $proj->intern?->institution?->canonical_name ?? '-' }}</span>
              @if ($proj->intern?->mentor?->bps_division)
                <span>· Fungsi {{ $proj->intern->mentor->bps_division }}</span>
              @endif
            </div>
          @endunless

          <p class="db-item-card__desc">{{ $proj->description }}</p>

          @if (! empty($proj->tech_stack))
            <div class="db-item-card__tags">
              @foreach (array_slice($proj->tech_stack, 0, 5) as $tag)
                <span class="db-tech-tag">{{ $tag }}</span>
              @endforeach
              @if (count($proj->tech_stack) > 5)
                <span class="db-tech-tag">+{{ count($proj->tech_stack) - 5 }}</span>
              @endif
            </div>
          @endif

          @if ($proj->reviewer_note)
            <div class="db-item-card__note {{ $proj->status === 'APPROVED' ? 'db-item-card__note--ok' : '' }}">
              <strong>Catatan pembimbing:</strong> {{ \Illuminate\Support\Str::limit($proj->reviewer_note, 130) }}
            </div>
          @endif

          @php $mp = $payload['milestone_progress']; @endphp
          <div style="padding:8px 10px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);display:grid;gap:5px;">
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;">
              <span style="color:var(--u-muted);font-weight:500;">
                Milestone: <strong style="color:var(--p-heading);">{{ $mp['done'] }}/{{ $mp['total'] }}</strong> selesai
                @if ($mp['overdue'] > 0)
                  · <span style="color:var(--db-danger);">{{ $mp['overdue'] }} terlambat</span>
                @endif
              </span>
              <span style="font-variant-numeric:tabular-nums;font-weight:600;color:var(--p-heading);">{{ $mp['percent'] }}%</span>
            </div>
            <div class="db-bar {{ $mp['percent'] === 100 && $mp['total'] > 0 ? 'db-bar--ok' : '' }}"><span style="width:{{ $mp['percent'] }}%;"></span></div>
          </div>

          <div class="db-item-card__meta" style="margin-top:auto;padding-top:4px;">
            <span>Diperbarui {{ $proj->updated_at?->format('d M Y') }}</span>
            <span>· {{ count($payload['histories']) }} riwayat</span>
            @if ($proj->reviewed_at)
              <span>· Ditinjau {{ $proj->reviewed_at->format('d M Y') }}</span>
            @endif
          </div>
        </div>

        <div class="db-item-card__foot">
          <div class="db-item-card__actions">
            <button type="button" onclick="openProjectDetailModal({{ Js::from($payload) }})" class="db-btn db-btn--sm {{ $payload['can_review'] && $proj->status !== 'APPROVED' ? 'db-btn--primary' : '' }}">
              {{ $payload['can_review'] ? 'Tinjau & Milestone' : 'Detail & Milestone' }}
            </button>
          </div>

          @if ($row['hasMenu'])
            <div class="db-item-card__actions">
              <x-db.action-menu label="Aksi" :aria-label="'Aksi proyek ' . $proj->title" width="252px">
                @if ($proj->repo_url)
                  <x-db.action-item
                    :href="$proj->repo_url"
                    :external="true"
                    icon="code-bracket"
                    label="Buka Repositori"
                    description="Lihat kode sumber proyek di tab baru"
                  />
                @endif
                @if ($proj->demo_url)
                  <x-db.action-item
                    :href="$proj->demo_url"
                    :external="true"
                    icon="arrow-top-right-on-square"
                    label="Buka Demo"
                    description="Lihat pratinjau langsung aplikasi"
                  />
                @endif
                @if ($row['docPreviewUrl'])
                  <x-db.action-item
                    :img="asset('assets/icons/pdf.svg')"
                    label="Laporan PDF"
                    description="Pratinjau & unduh dokumen laporan"
                    onclick="openPdfPreview({{ Js::from($row['docPreviewUrl']) }}, {{ Js::from('Laporan — ' . $proj->title) }}, {{ Js::from($row['docDownloadUrl']) }})"
                  />
                @endif
                @if ($row['hasLinks'] && $payload['can_manage'])
                  <x-db.action-divider />
                @endif
                @if ($payload['can_manage'])
                  <x-db.action-item
                    icon="pencil-square"
                    label="Edit Proyek"
                    description="Perbarui judul, deskripsi, atau lampiran"
                    onclick="openProjectFormModal({{ Js::from($payload) }})"
                  />
                  <x-db.action-divider />
                  <form action="{{ route('dashboard.projects.destroy', $proj) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus proyek "' . $proj->title . '"? Tindakan ini tidak dapat dibatalkan.') }}, true)">
                    @csrf
                    @method('DELETE')
                    <x-db.action-item
                      type="submit"
                      icon="trash"
                      label="Hapus Proyek"
                      description="Tindakan ini tidak dapat dibatalkan"
                      :danger="true"
                    />
                  </form>
                @endif
              </x-db.action-menu>
            </div>
          @endif
        </div>
      </article>
    @empty
      <div class="db-card" style="grid-column:1/-1;">
        <div class="db-empty">
          <strong>{{ ($projectFilters['status'] || $projectFilters['category'] || $projectFilters['division']) ? 'Tidak ada proyek yang cocok dengan filter' : 'Belum ada proyek akhir' }}</strong>
          <span>{{ ($projectFilters['status'] || $projectFilters['category'] || $projectFilters['division']) ? 'Coba ubah filter status, kategori, atau fungsi BPS.' : ($canAddProject ? 'Klik tombol "Tambah Proyek" di kanan atas untuk menambahkan proyek pertama.' : 'Belum ada proyek yang diajukan oleh peserta.') }}</span>
        </div>
      </div>
    @endforelse
  </div>

  <!-- LIST TABLE VIEW -->
  <div id="projectsListView" class="db-card" style="display:none;">
    <div class="db-table-wrap">
      <table class="db-table">
        <thead>
          <tr>
            <th>Proyek &amp; Kategori</th>
            @unless ($user->isIntern())<th>Peserta</th>@endunless
            <th>Tautan &amp; Lampiran</th>
            <th>Status</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($projectRows as $row)
            @php
              $proj = $row['proj'];
              $payload = $row['payload'];
            @endphp
            <tr
              data-project-item
              data-search="{{ $row['search'] }}"
            >
              <td style="max-width:360px;">
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:3px;">
                  <span style="font-weight:600;color:var(--u-ink);">{{ $proj->title }}</span>
                  <span class="ui-chip ui-chip--accent" style="font-size:10.5px;">{{ $proj->category_label }}</span>
                </div>
                <div style="font-size:12px;color:var(--u-muted);line-height:1.45;">{{ \Illuminate\Support\Str::limit($proj->description, 120) }}</div>
                @if (! empty($proj->tech_stack))
                  <div class="db-item-card__tags" style="margin-top:5px;">
                    @foreach (array_slice($proj->tech_stack, 0, 4) as $tag)
                      <span class="db-tech-tag">{{ $tag }}</span>
                    @endforeach
                  </div>
                @endif
              </td>
              @unless ($user->isIntern())
                <td>
                  <div style="font-weight:500;">{{ $proj->intern?->user?->name }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $proj->intern?->institution?->canonical_name }} · Fungsi {{ $proj->intern?->mentor?->bps_division ?? '-' }}</div>
                </td>
              @endunless
              <td>
                <div style="display:flex;flex-wrap:wrap;gap:5px;">
                  @if ($proj->repo_url)
                    <a href="{{ $proj->repo_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Repo</a>
                  @endif
                  @if ($proj->demo_url)
                    <a href="{{ $proj->demo_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Demo</a>
                  @endif
                  @if ($row['docPreviewUrl'])
                    <button
                      type="button"
                      onclick="openPdfPreview({{ Js::from($row['docPreviewUrl']) }}, {{ Js::from('Laporan — ' . $proj->title) }}, {{ Js::from($row['docDownloadUrl']) }})"
                      class="db-btn db-btn--sm"
                    >PDF</button>
                  @endif
                  @if (! $row['hasLinks'])
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endif
                </div>
              </td>
              <td>
                @php $mp = $payload['milestone_progress']; @endphp
                <span class="ui-chip {{ $proj->status_tone }}"><span class="ui-dot"></span>{{ $proj->status_label }}</span>
                <div style="font-size:11px;color:var(--u-muted);margin-top:4px;font-variant-numeric:tabular-nums;">
                  Milestone {{ $mp['done'] }}/{{ $mp['total'] }} ({{ $mp['percent'] }}%)
                  @if ($mp['overdue'] > 0)
                    · <span style="color:var(--db-danger);">{{ $mp['overdue'] }} terlambat</span>
                  @endif
                </div>
              </td>
              <td style="text-align:right;white-space:nowrap;">
                <div style="display:inline-flex;align-items:center;gap:6px;">
                  <button type="button" onclick="openProjectDetailModal({{ Js::from($payload) }})" class="db-btn db-btn--sm {{ $payload['can_review'] && $proj->status !== 'APPROVED' ? 'db-btn--primary' : '' }}">
                    {{ $payload['can_review'] ? 'Tinjau & Milestone' : 'Detail & Milestone' }}
                  </button>
                  @if ($payload['can_manage'])
                    <x-db.action-menu :compact="true" :aria-label="'Aksi proyek ' . $proj->title" width="248px">
                      <x-db.action-item
                        icon="pencil-square"
                        label="Edit Proyek"
                        description="Perbarui judul, deskripsi, atau lampiran"
                        onclick="openProjectFormModal({{ Js::from($payload) }})"
                      />
                      <x-db.action-divider />
                      <form action="{{ route('dashboard.projects.destroy', $proj) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus proyek "' . $proj->title . '"? Tindakan ini tidak dapat dibatalkan.') }}, true)">
                        @csrf
                        @method('DELETE')
                        <x-db.action-item
                          type="submit"
                          icon="trash"
                          label="Hapus Proyek"
                          description="Tindakan ini tidak dapat dibatalkan"
                          :danger="true"
                        />
                      </form>
                    </x-db.action-menu>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="{{ $user->isIntern() ? 4 : 5 }}" style="text-align:center;padding:32px;color:var(--u-muted);">{{ ($projectFilters['status'] || $projectFilters['category'] || $projectFilters['division']) ? 'Tidak ada proyek yang cocok dengan filter.' : 'Belum ada proyek akhir yang tersimpan.' }}</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div id="projectsFilterEmpty" class="db-card" style="display:none;">
    <div class="db-empty">
      <strong>Tidak ada proyek yang cocok dengan filter</strong>
      <span>Coba ubah filter status, kategori, atau kata kunci pencarian.</span>
    </div>
  </div>

  @if ($projects instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $projects->total() > 0)
    <div class="db-card" style="overflow:hidden;">
      @include('dashboard.partials.pager', ['paginator' => $projects])
    </div>
  @endif

  <!-- MANAJEMEN KEWAJIBAN PROYEK PER PESERTA (Admin & Pembimbing) -->
  @unless ($user->isIntern())
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Kewajiban &amp; Kepatuhan Proyek per Peserta</h2>
          <div class="db-card__sub">Atur apakah peserta wajib mengumpulkan proyek akhir (Program Pemagangan Nasional default tidak wajib)</div>
        </div>
        <span class="ui-chip">{{ $eligibleInterns->count() }} peserta</span>
      </div>
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Peserta</th>
              <th>Program &amp; Pembimbing</th>
              <th>Jumlah Proyek</th>
              <th>Kewajiban</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($eligibleInterns as $int)
              @php
                $totalP = $int->projects->count();
                $okP = $int->projects->where('status', 'APPROVED')->count();
              @endphp
              <tr>
                <td>
                  <div style="font-weight:500;">{{ $int->user->name }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $int->institution?->canonical_name }}</div>
                </td>
                <td>
                  <div style="font-size:12.5px;">{{ $int->track_label }}</div>
                  <div style="font-size:12px;color:var(--u-muted);">{{ $int->mentor?->user?->name ?? 'Belum ada pembimbing' }} · Fungsi {{ $int->mentor?->bps_division ?? '-' }}</div>
                </td>
                <td>
                  @if (! $int->has_project)
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @elseif ($totalP === 0)
                    <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Belum mengumpulkan</span>
                  @else
                    <span class="ui-chip {{ $okP === $totalP ? 'ui-chip--ok' : 'ui-chip--accent' }}">{{ $totalP }} proyek ({{ $okP }} disetujui)</span>
                  @endif
                </td>
                <td>
                  <span class="ui-chip {{ $int->has_project ? 'ui-chip--ok' : '' }}">{{ $int->has_project ? 'Wajib proyek' : 'Tanpa proyek' }}</span>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <div style="display:inline-flex;gap:6px;">
                    @if ($user->isSuperAdmin() && $int->has_project)
                      <button type="button" onclick="openProjectFormModal(null, {{ $int->id }})" class="db-btn db-btn--sm">+ Proyek</button>
                    @endif
                    <form action="{{ route('dashboard.interns.project', $int) }}" method="POST" style="display:inline;">
                      @csrf
                      @method('PATCH')
                      <button type="submit" class="db-btn db-btn--sm">{{ $int->has_project ? 'Tandai tanpa proyek' : 'Wajibkan proyek' }}</button>
                    </form>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:24px;color:var(--u-muted);">Belum ada peserta yang diverifikasi.</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @endunless
  </div>
</div>

<script>
  (function () {
    const VIEW_KEY = 'prisma_projects_view';
    const defaultView = @json($user->isIntern() ? 'grid' : 'list');
    let activeView = localStorage.getItem(VIEW_KEY) || defaultView;

    window.setProjectView = function (mode) {
      activeView = mode === 'list' ? 'list' : 'grid';
      localStorage.setItem(VIEW_KEY, activeView);
      const grid = document.getElementById('projectsGridView');
      const list = document.getElementById('projectsListView');
      if (grid) grid.style.display = activeView === 'grid' ? '' : 'none';
      if (list) list.style.display = activeView === 'list' ? '' : 'none';
      document.querySelectorAll('#projectViewToggle button').forEach(btn => {
        btn.classList.toggle('is-active', btn.getAttribute('data-view') === activeView);
      });
      applyProjectFilters();
    };

    window.applyProjectServerFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'projects');
      const activeStatus = new URLSearchParams(window.location.search).get('filter_status') || '';
      if (activeStatus) url.searchParams.set('filter_status', activeStatus);
      const cat = document.getElementById('projectCategoryFilter')?.value || '';
      const div = document.getElementById('projectDivisionFilter')?.value || '';
      if (cat) url.searchParams.set('filter_category', cat);
      if (div) url.searchParams.set('filter_division', div);
      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'projects' });
      } else {
        window.location.href = url.toString();
      }
    };

    window.applyProjectFilters = function () {
      const q = (document.getElementById('projectLocalSearch')?.value || '').trim().toLowerCase();
      const containerId = activeView === 'list' ? 'projectsListView' : 'projectsGridView';
      const container = document.getElementById(containerId);
      if (!container) return;

      const items = container.querySelectorAll('[data-project-item]');
      let shown = 0;
      items.forEach(el => {
        const show = !q || (el.getAttribute('data-search') || '').includes(q);
        el.style.display = show ? '' : 'none';
        if (show) shown++;
      });

      const empty = document.getElementById('projectsFilterEmpty');
      if (empty) empty.style.display = (items.length > 0 && shown === 0) ? '' : 'none';
    };

    // Panggil langsung karena navigasi parsial App-Shell menyisipkan tab setelah DOMContentLoaded
    setProjectView(activeView);
  })();
</script>
