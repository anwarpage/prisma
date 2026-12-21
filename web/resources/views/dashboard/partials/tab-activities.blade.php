@php
  $highTodos = $todos->where('priority', 'high')->values();
  $mediumTodos = $todos->where('priority', 'medium')->values();
  $normalTodos = $todos->filter(fn ($t) => ! in_array($t['priority'] ?? 'normal', ['high', 'medium'], true))->values();

  $todoGroups = collect([
      ['key' => 'high', 'title' => 'Prioritas Mendesak & Lewat Tenggat', 'tone' => 'ui-chip--danger', 'items' => $highTodos],
      ['key' => 'medium', 'title' => 'Menunggu Verifikasi & Tinjauan', 'tone' => 'ui-chip--warn', 'items' => $mediumTodos],
      ['key' => 'normal', 'title' => 'Pengingat & Kelengkapan Administrasi', 'tone' => 'ui-chip--sky', 'items' => $normalTodos],
  ])->filter(fn ($g) => $g['items']->isNotEmpty())->values();

  $unreadCount = (int) ($activityStats['unread_logs'] ?? 0);
  $readFilter = $activityFilters['read'] ?? '';
  $hasHistoryFilter = (bool) (($activityFilters['category'] ?? '') || ($activityFilters['intern_id'] ?? '') || $readFilter);
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Aktivitas &amp; Tindak Lanjut</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        Pusat terpadu antrean tindak lanjut dan notifikasi aktivitas PRISMA sesuai hak akses Anda.
      </div>
    </div>
  </div>

  <!-- KPI Strip -->
  <section class="db-stat-strip" aria-label="Ringkasan aktivitas dan tindak lanjut">
    <div class="db-stat">
      <div class="db-stat__label">Perlu Ditindaklanjuti</div>
      <div class="db-stat__val">{{ $activityStats['todos'] ?? $todos->count() }}</div>
      <div class="db-stat__meta">{{ ($activityStats['todos'] ?? $todos->count()) === 0 ? 'Semua antrean beres' : 'Selesai otomatis saat tugas dituntaskan' }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Prioritas Mendesak</div>
      <div class="db-stat__val">{{ $activityStats['high_todos'] ?? $highTodos->count() }}</div>
      <div class="db-stat__meta">Lewat tenggat atau perlu revisi segera</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Belum Dibaca</div>
      <div class="db-stat__val" id="actUnreadStatVal">{{ $unreadCount }}</div>
      <div class="db-stat__meta" id="actUnreadStatMeta">{{ $unreadCount === 0 ? 'Semua notifikasi aktivitas sudah dibaca' : 'Aktivitas baru dari pengguna lain' }}</div>
    </div>
    <div class="db-stat">
      <div class="db-stat__label">Aktivitas Hari Ini</div>
      <div class="db-stat__val">{{ $activityStats['today_logs'] ?? 0 }}</div>
      <div class="db-stat__meta">Total {{ $activityStats['total_logs'] ?? 0 }} riwayat tercatat</div>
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
          <select id="activityReadFilter" class="db-select" style="width:auto;min-width:148px;height:34px;" onchange="applyActivityFilters()" aria-label="Filter status baca">
            <option value="" @selected($readFilter === '')>Semua Status</option>
            <option value="unread" @selected($readFilter === 'unread')>Belum Dibaca ({{ $unreadCount }})</option>
          </select>

          <select id="activityCategoryFilter" class="db-select" style="width:auto;min-width:160px;height:34px;" onchange="applyActivityFilters()" aria-label="Filter kategori aktivitas">
            <option value="">Semua Kategori</option>
            @foreach (\App\Models\ActivityLog::CATEGORIES as $catKey => $catLabel)
              <option value="{{ $catKey }}" @selected(($activityFilters['category'] ?? '') === $catKey)>{{ $catLabel }}</option>
            @endforeach
          </select>

          @unless ($user->isIntern())
            <select id="activityInternFilter" class="db-select" style="width:auto;min-width:175px;height:34px;" onchange="applyActivityFilters()" aria-label="Filter peserta">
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
      <x-ui.icon name="search" size="16" />
      <input type="search" data-tab-search="activities" placeholder="Saring item di halaman ini..." autocomplete="off">
    </label>
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:16px;">
  @if ($activityView === 'todos')
    <!-- VIEW 1: PERLU DITINDAKLANJUTI (Deep-link spesifik + preview subjek terkait) -->
    @if ($todoGroups->isEmpty())
      <div class="db-card">
        <div class="db-empty">
          <strong>Tidak ada yang perlu ditindaklanjuti saat ini</strong>
          <span>Seluruh evaluasi, logbook, proyek akhir, dan administrasi dalam ruang lingkup Anda sudah beres.</span>
          <div style="margin-top:8px;">
            <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--sm"><span>Lihat Riwayat Semua Aktivitas</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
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
                @php
                  $subjects = $todo['subjects'] ?? [];
                  $subjectSearch = implode(' ', $subjects);
                @endphp
                <div
                  class="db-todo-row"
                  data-searchable-row="{{ mb_strtolower(($todo['text'] ?? '') . ' ' . ($todo['category'] ?? '') . ' ' . ($todo['label'] ?? '') . ' ' . $subjectSearch) }}"
                  style="padding:14px 18px;"
                >
                  <div style="display:flex;align-items:flex-start;gap:10px;min-width:0;flex:1;">
                    <span class="db-todo-row__dot {{ ($todo['priority'] ?? '') === 'high' ? 'is-high' : '' }}" style="margin-top:6px;" aria-hidden="true"></span>
                    <div style="min-width:0;display:grid;gap:5px;">
                      <div style="font-size:13.5px;color:var(--p-heading);font-weight:500;">{{ $todo['text'] }}</div>
                      <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                        @if (! empty($todo['category']))
                          <span class="ui-chip" style="font-size:11px;">{{ $todo['category'] }}</span>
                        @endif
                        @foreach ($subjects as $subj)
                          <span class="db-todo-subject">{{ $subj }}</span>
                        @endforeach
                        <span style="font-size:11.5px;color:var(--u-muted);">Tujuan: {{ $todo['label'] ?? '-' }}</span>
                      </div>
                    </div>
                  </div>
                  @if (! empty($todo['url']))
                    <a href="{{ $todo['url'] }}" class="db-btn db-btn--primary db-btn--sm" style="flex-shrink:0;">
                      <span>{{ $todo['action_label'] ?? 'Tindaklanjuti' }}</span>
                      <x-ui.icon name="arrow-right" size="13" />
                    </a>
                  @elseif (! empty($todo['tab']))
                    <button type="button" class="db-btn db-btn--primary db-btn--sm" style="flex-shrink:0;" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">{{ $todo['action_label'] ?? 'Buka' }}</button>
                  @endif
                </div>
              @endforeach
            </div>
          </div>
        @endforeach
      </div>
    @endif
  @else
    <!-- VIEW 2: SEMUA AKTIVITAS (Read/Unread, Detail Modal, Tandai Semua Dibaca) -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Riwayat Semua Aktivitas</h2>
          <div class="db-card__sub">Klik baris untuk membaca detail aktivitas lengkap. Aktivitas baru otomatis tertandai dibaca saat dibuka.</div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
          @if ($hasHistoryFilter)
            <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--ghost db-btn--sm">Reset Filter</a>
          @endif
          <button
            type="button"
            id="markAllReadBtn"
            class="db-btn {{ $unreadCount > 0 ? 'db-btn--primary' : '' }} db-btn--sm"
            onclick="markAllActivitiesRead(this)"
            @disabled($unreadCount === 0)
          >
            <x-ui.icon name="check" size="15" />
            <span id="markAllReadLabel">{{ $unreadCount > 0 ? 'Tandai semua telah dibaca (' . $unreadCount . ')' : 'Semua telah dibaca' }}</span>
          </button>
        </div>
      </div>

      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th style="width:155px;">Waktu</th>
              <th style="width:145px;">Kategori</th>
              <th>Aktivitas &amp; Keterangan</th>
              <th style="width:165px;">Pelaku</th>
              <th style="text-align:right;width:150px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($activityLogs as $log)
              @php
                $isRead = $log->isReadBy($user, $activityReadStates ?? []);
                $payload = $log->detailPayload($user, $isRead);
                $searchStr = mb_strtolower(implode(' ', [
                    $log->title,
                    $log->description ?? '',
                    $log->category_label,
                    $log->actor?->name ?? '',
                    $log->intern?->user?->name ?? '',
                ]));
              @endphp
              <tr
                class="db-act-row {{ $isRead ? 'is-read' : 'is-unread' }}"
                data-activity-row="{{ $log->id }}"
                data-is-read="{{ $isRead ? '1' : '0' }}"
                data-searchable-row="{{ $searchStr }}"
                onclick="if(!event.target.closest('a,button')){openActivityDetailModal({{ Js::from($payload) }}, this);}"
              >
                <td style="font-variant-numeric:tabular-nums;white-space:nowrap;">
                  <div style="display:flex;align-items:center;gap:8px;">
                    <span class="db-act-unread-dot" aria-label="{{ $isRead ? 'Sudah dibaca' : 'Belum dibaca' }}" title="{{ $isRead ? 'Sudah dibaca' : 'Belum dibaca' }}"></span>
                    <div>
                      <div style="font-weight:500;color:var(--u-ink);">{{ $log->created_at?->format('d M Y') }}</div>
                      <div style="font-size:11.5px;color:var(--u-muted);">{{ $log->created_at?->format('H:i') }} · {{ $log->created_at?->diffForHumans() }}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="ui-chip {{ $log->category_tone }}">{{ $log->category_label }}</span>
                </td>
                <td>
                  <div class="db-act-row__title">{{ $log->title }}</div>
                  @if ($log->description)
                    <div class="db-act-row__desc">{{ $log->description }}</div>
                  @endif
                </td>
                <td style="font-size:12.5px;color:var(--p-body);">
                  {{ $log->actor?->name ?? 'Sistem' }}
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <div style="display:inline-flex;align-items:center;gap:4px;">
                    <button
                      type="button"
                      class="db-icon-btn db-act-read-btn"
                      data-toggle-read-btn="{{ $log->id }}"
                      onclick="event.stopPropagation();toggleActivityRead({{ Js::from($payload) }}, this)"
                      title="{{ $isRead ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}"
                      aria-label="{{ $isRead ? 'Tandai belum dibaca' : 'Tandai sudah dibaca' }}"
                    >
                      <x-ui.icon :name="$isRead ? 'mail' : 'check'" size="14" />
                    </button>
                    <button
                      type="button"
                      class="db-btn db-btn--ghost db-btn--sm"
                      onclick="event.stopPropagation();openActivityDetailModal({{ Js::from($payload) }}, this.closest('tr'))"
                    >Detail</button>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:34px;color:var(--u-muted);">
                  {{ $readFilter === 'unread' ? 'Semua aktivitas sudah dibaca.' : 'Belum ada riwayat aktivitas yang sesuai filter.' }}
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
      const readVal = document.getElementById('activityReadFilter')?.value || '';
      const cat = document.getElementById('activityCategoryFilter')?.value || '';
      const internVal = document.getElementById('activityInternFilter')?.value || '';
      if (readVal) url.searchParams.set('filter_read', readVal);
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
