@php
  $highTodos = $todos->where('priority', 'high')->values();
  $mediumTodos = $todos->where('priority', 'medium')->values();
  $normalTodos = $todos->filter(fn ($t) => ! in_array($t['priority'] ?? 'normal', ['high', 'medium'], true))->values();

  $todoGroups = collect([
      ['key' => 'high', 'title' => 'Prioritas Mendesak & Lewat Tenggat', 'tone' => 'ui-chip--danger', 'items' => $highTodos],
      ['key' => 'medium', 'title' => 'Menunggu Verifikasi & Tinjauan', 'tone' => 'ui-chip--warn', 'items' => $mediumTodos],
      ['key' => 'normal', 'title' => 'Pengingat & Kelengkapan Administrasi', 'tone' => 'ui-chip--sky', 'items' => $normalTodos],
  ])->filter(fn ($g) => $g['items']->isNotEmpty())->values();

  $actFilterParams = fn (array $overrides = []) => array_filter(array_merge([
      'tab' => 'activities',
      'view' => $activityView,
      'filter_category' => $activityFilters['category'] ?? '',
      'filter_intern' => $activityFilters['intern_id'] ?? '',
  ], $overrides), fn ($v) => $v !== null && $v !== '');
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Aktivitas &amp; Tindak Lanjut</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Pusat terpadu seluruh tindakan yang perlu diselesaikan dan riwayat aktivitas PRISMA sesuai hak akses Anda.
      </div>
    </div>
  </div>

  <!-- KPI Strip -->
  <section class="db-stat-strip" aria-label="Ringkasan aktivitas dan tindak lanjut">
    <div class="db-stat">
      <div class="db-stat__label">Perlu Ditindaklanjuti</div>
      <div class="db-stat__val">{{ $activityStats['todos'] ?? $todos->count() }}</div>
      <div class="db-stat__meta">{{ ($activityStats['todos'] ?? $todos->count()) === 0 ? 'Semua antrean beres' : 'Hal yang menunggu aksi Anda' }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Prioritas Mendesak</div>
      <div class="db-stat__val">{{ $activityStats['high_todos'] ?? $highTodos->count() }}</div>
      <div class="db-stat__meta">Lewat tenggat atau perlu revisi segera</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Aktivitas Hari Ini</div>
      <div class="db-stat__val">{{ $activityStats['today_logs'] ?? 0 }}</div>
      <div class="db-stat__meta">Pembaruan tercatat hari ini</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Total Riwayat Tercatat</div>
      <div class="db-stat__val">{{ $activityStats['total_logs'] ?? 0 }}</div>
      <div class="db-stat__meta">Logbook, proyek, milestone, evaluasi &amp; surat</div>
    </div>
  </section>

  <!-- Sub-tab Navigation (Perlu Ditindaklanjuti vs Semua Aktivitas) -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav class="db-seg-nav" aria-label="Mode pusat aktivitas">
        <a
          href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'todos']) }}"
          class="{{ $activityView === 'todos' ? 'is-active' : '' }}"
          @if ($activityView === 'todos') aria-current="page" @endif
        >
          Perlu Ditindaklanjuti ({{ $todos->count() }})
        </a>
        <a
          href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}"
          class="{{ $activityView === 'history' ? 'is-active' : '' }}"
          @if ($activityView === 'history') aria-current="page" @endif
        >
          Semua Aktivitas ({{ $activityStats['total_logs'] ?? 0 }})
        </a>
      </nav>

      <span data-prisma-swap="toolbar-extra" style="display:contents;">
        @if ($activityView === 'history')
          <select id="activityCategoryFilter" class="db-select" style="width:auto;min-width:170px;height:34px;" onchange="applyActivityFilters()" aria-label="Filter kategori aktivitas">
            <option value="">Semua Kategori</option>
            @foreach (\App\Models\ActivityLog::CATEGORIES as $catKey => $catLabel)
              <option value="{{ $catKey }}" @selected(($activityFilters['category'] ?? '') === $catKey)>{{ $catLabel }}</option>
            @endforeach
          </select>

          @unless ($user->isIntern())
            <select id="activityInternFilter" class="db-select" style="width:auto;min-width:185px;height:34px;" onchange="applyActivityFilters()" aria-label="Filter peserta">
              <option value="">Semua Peserta</option>
              @foreach ($activityInterns as $ai)
                <option value="{{ $ai->id }}" @selected(($activityFilters['intern_id'] ?? '') === (string) $ai->id)>{{ $ai->user?->name }}</option>
              @endforeach
            </select>
          @endunless
        @endif
      </span>
    </div>

    <label class="db-local-search" aria-label="Saring aktivitas atau tindak lanjut">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" data-tab-search="activities" placeholder="Saring item di halaman ini..." autocomplete="off">
    </label>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:16px;">
  @if ($activityView === 'todos')
    <!-- VIEW 1: PERLU DITINDAKLANJUTI (Dikelompokkan berdasarkan prioritas & dilengkapi tombol aksi langsung) -->
    @if ($todoGroups->isEmpty())
      <div class="db-card">
        <div class="db-empty">
          <strong>Tidak ada yang perlu ditindaklanjuti saat ini</strong>
          <span>Seluruh evaluasi, logbook, proyek akhir, dan administrasi dalam ruang lingkup Anda sudah beres.</span>
          <div style="margin-top:8px;">
            <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--sm">Lihat Riwayat Semua Aktivitas &rarr;</a>
          </div>
        </div>
      </div>
    @else
      <div style="display:grid;gap:16px;">
        @foreach ($todoGroups as $group)
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">{{ $group['title'] }}</h2>
                <div class="db-card__sub">{{ $group['items']->count() }} tindakan menunggu penyelesaian</div>
              </div>
              <span class="ui-chip {{ $group['tone'] }}">{{ $group['items']->count() }} hal</span>
            </div>
            <div>
              @foreach ($group['items'] as $todo)
                <div
                  class="db-todo-row"
                  data-searchable-row="{{ mb_strtolower(($todo['text'] ?? '') . ' ' . ($todo['category'] ?? '') . ' ' . ($todo['label'] ?? '')) }}"
                  style="padding:13px 18px;"
                >
                  <div style="display:flex;align-items:flex-start;gap:10px;min-width:0;flex:1;">
                    <span class="db-todo-row__dot" style="margin-top:6px;" aria-hidden="true"></span>
                    <div style="min-width:0;display:grid;gap:3px;">
                      <div style="font-size:13.5px;color:var(--p-heading);font-weight:500;">{{ $todo['text'] }}</div>
                      <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                        @if (! empty($todo['category']))
                          <span class="ui-chip" style="font-size:11px;">{{ $todo['category'] }}</span>
                        @endif
                        <span style="font-size:11.5px;color:var(--u-muted);">Menu tujuan: {{ $todo['label'] ?? '-' }}</span>
                      </div>
                    </div>
                  </div>
                  @if (! empty($todo['url']))
                    <a href="{{ $todo['url'] }}" class="db-btn db-btn--primary db-btn--sm" style="flex-shrink:0;">Tindaklanjuti &rarr;</a>
                  @elseif (! empty($todo['tab']))
                    <button type="button" class="db-btn db-btn--primary db-btn--sm" style="flex-shrink:0;" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka &rarr;</button>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    @endif
  @else
    <!-- VIEW 2: SEMUA AKTIVITAS (Kronologis, terfilter, terpaginasi) -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Riwayat Semua Aktivitas</h2>
          <div class="db-card__sub">Catatan kronologis logbook, milestone proyek, evaluasi, arsip surat, dan perubahan bimbingan</div>
        </div>
        @if ($activityFilters['category'] || $activityFilters['intern_id'])
          <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--ghost db-btn--sm">Reset Filter</a>
        @endif
      </div>

      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th style="width:145px;">Waktu</th>
              <th style="width:150px;">Kategori</th>
              <th>Aktivitas &amp; Keterangan</th>
              <th style="width:170px;">Pelaku</th>
              <th style="text-align:right;width:110px;">Tautan</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($activityLogs as $log)
              @php
                $searchStr = mb_strtolower(implode(' ', [
                    $log->title,
                    $log->description ?? '',
                    $log->category_label,
                    $log->actor?->name ?? '',
                    $log->intern?->user?->name ?? '',
                ]));
              @endphp
              <tr data-searchable-row="{{ $searchStr }}">
                <td style="font-variant-numeric:tabular-nums;white-space:nowrap;">
                  <div style="font-weight:500;color:var(--u-ink);">{{ $log->created_at?->format('d M Y') }}</div>
                  <div style="font-size:11.5px;color:var(--u-muted);">{{ $log->created_at?->format('H:i') }} · {{ $log->created_at?->diffForHumans() }}</div>
                </td>
                <td>
                  <span class="ui-chip {{ $log->category_tone }}">{{ $log->category_label }}</span>
                </td>
                <td>
                  <div style="font-weight:500;color:var(--p-heading);">{{ $log->title }}</div>
                  @if ($log->description)
                    <div style="font-size:12px;color:var(--u-muted);margin-top:2px;line-height:1.45;">{{ $log->description }}</div>
                  @endif
                </td>
                <td style="font-size:12.5px;color:var(--p-body);">
                  {{ $log->actor?->name ?? 'Sistem' }}
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  @if ($log->target_url)
                    <a href="{{ $log->target_url }}" class="db-btn db-btn--ghost db-btn--sm">Buka &rarr;</a>
                  @elseif ($log->target_tab)
                    <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $log->target_tab }}')">Buka &rarr;</button>
                  @else
                    <span style="font-size:12px;color:var(--u-muted);">-</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:34px;color:var(--u-muted);">
                  Belum ada riwayat aktivitas yang sesuai filter.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($activityLogs instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $activityLogs->total() > 0)
        @include('dashboard.partials.pager', ['paginator' => $activityLogs])
      @endif
    </div>
  @endif
  </div>
</div>

<script>
  (function () {
    window.applyActivityFilters = function () {
      const url = new URL(@json(route('dashboard')), window.location.origin);
      url.searchParams.set('tab', 'activities');
      url.searchParams.set('view', 'history');
      const cat = document.getElementById('activityCategoryFilter')?.value || '';
      const internVal = document.getElementById('activityInternFilter')?.value || '';
      if (cat) url.searchParams.set('filter_category', cat);
      if (internVal) url.searchParams.set('filter_intern', internVal);
      if (typeof navigateDashboard === 'function') {
        navigateDashboard(url.toString(), { targetTab: 'activities' });
      } else {
        window.location.href = url.toString();
      }
    };
  })();
</script>
