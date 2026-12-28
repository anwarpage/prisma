@php
  $canDrag = $user->isOperationalManager();
  $unassignedCount = $unassignedActiveInterns->count();
  $assignedActiveCount = (int) $mentors->sum(fn ($m) => $m->interns->count());
  $mentorOptionsList = $mentors->map(fn ($m) => [
      'id' => $m->id,
      'name' => $m->user->name,
      'division' => $m->division_name,
  ])->values();

  // Kelompokkan pembimbing berdasarkan Divisi sesuai urutan master divisions
  $divisionOrder = ($divisions ?? collect())->pluck('sort_order', 'id');
  $mentorGroups = $mentors
      ->groupBy(fn ($m) => $m->division_id ? (string) $m->division_id : 'unassigned_div')
      ->map(function ($group, $key) use ($divisionOrder) {
          $first = $group->first();
          $isUnset = $key === 'unassigned_div';
          return [
              'key' => $isUnset ? '' : (string) $key,
              'name' => $isUnset ? 'Divisi Belum Ditetapkan' : $first->division_name,
              'sort' => $isUnset ? 999999 : (int) ($divisionOrder[$first->division_id] ?? 9999),
              'mentors' => $group->sortBy(fn ($m) => mb_strtolower($m->user->name))->values(),
              'active_count' => (int) $group->sum(fn ($m) => $m->interns->count()),
          ];
      })
      ->sortBy('sort')
      ->values();
@endphp

<!-- Toolbar Pengelompokan: Filter Divisi, Search & Ringkasan Penempatan -->
<div class="db-toolbar">
  <div class="db-toolbar__group">
    <select id="assignDivisionFilter" class="db-select" style="width:auto;max-width:220px;height:34px;" onchange="applyAssignFilters()" aria-label="Filter pembimbing berdasarkan divisi">
      <option value="">Semua Divisi ({{ $mentors->count() }} mentor)</option>
      @foreach (($activeDivisions ?? collect()) as $div)
        <option value="{{ $div->id }}">{{ $div->name }}</option>
      @endforeach
    </select>

    <label class="db-local-search" aria-label="Cari peserta atau pembimbing">
      <x-ui.icon name="search" size="16" />
      <input id="assignLocalSearch" type="search" data-tab-search="mentors" placeholder="Cari peserta atau mentor..." autocomplete="off">
    </label>
  </div>

  <div class="db-toolbar__group" style="font-size:12.5px;color:var(--u-muted);">
    <span class="ui-chip {{ $unassignedCount > 0 ? 'ui-chip--warn' : 'ui-chip--ok' }}" id="assignSummaryUnassigned">
      <span data-assign-unassigned-label>{{ $unassignedCount }} belum ditempatkan</span>
    </span>
    <span style="font-variant-numeric:tabular-nums;">
      <strong style="color:var(--p-heading);" id="assignSummaryAssigned">{{ $assignedActiveCount }}</strong> aktif tersebar · {{ $mentors->count() }} pembimbing
    </span>
    @unless ($canDrag)
      <span class="ui-chip">Mode Baca</span>
    @endunless
  </div>
</div>

<!-- Adaptive Smart Split Workspace: Panel Kiri Sticky (hanya saat unassigned > 0) + Grup Divisi -> Pembimbing -> Peserta -->
<div
  class="db-assign {{ $unassignedCount === 0 ? 'is-all-assigned' : '' }}"
  id="mentorAssignBoard"
  data-can-drag="{{ $canDrag ? '1' : '0' }}"
  role="region"
  aria-label="Ruang kerja pengelompokan peserta aktif"
>
  <!-- PANEL KIRI (ADAPTIVE STICKY): PESERTA AKTIF BELUM DITEMPATKAN -->
  <aside
    class="db-card db-assign__pool {{ $unassignedCount > 0 ? 'has-pending' : '' }}"
    data-assign-col=""
    data-mentor-name="Belum Ditempatkan"
    data-inbox-target="unassigned"
    aria-label="Peserta belum memiliki pembimbing"
  >
    <div class="db-card__head">
      <div style="min-width:0;">
        <h2 class="db-card__title">Belum Ada Pembimbing</h2>
        <div class="db-card__sub">
          {{ $canDrag ? 'Seret ke pembimbing di kanan atau gunakan + Tambah' : 'Peserta aktif yang menunggu penempatan' }}
        </div>
      </div>
      <span class="ui-chip {{ $unassignedCount > 0 ? 'ui-chip--warn' : '' }}" data-assign-count>{{ $unassignedCount }}</span>
    </div>

    <div class="db-assign__list db-assign__list--pool" data-assign-list>
      @foreach ($unassignedActiveInterns as $uIntern)
        @php
          $uInit = collect(explode(' ', $uIntern->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
          $uInst = $uIntern->institution?->canonical_name ?? 'Institusi belum diisi';
          $uSearch = mb_strtolower(trim(implode(' ', array_filter([
              $uIntern->user->name,
              $uIntern->nim_nisn,
              $uInst,
              $uIntern->major?->canonical_name,
          ]))));
        @endphp
        <div
          class="db-assign__item"
          draggable="{{ $canDrag ? 'true' : 'false' }}"
          data-assign-card
          data-intern-id="{{ $uIntern->id }}"
          data-intern-name="{{ $uIntern->user->name }}"
          data-intern-inst="{{ $uInst }}"
          data-intern-photo="{{ $uIntern->photo_url ?? '' }}"
          data-intern-initials="{{ $uInit }}"
          data-current-mentor=""
          data-placement-url="{{ route('dashboard.mentors.placement', $uIntern) }}"
          data-card-search="{{ $uSearch }}"
        >
          @if ($canDrag)
            <span class="db-assign__grip" title="Seret untuk menempatkan" aria-hidden="true">
              <x-ui.icon name="grip-vertical" size="14" />
            </span>
          @endif

          @if ($uIntern->photo_url)
            <img src="{{ $uIntern->photo_url }}" alt="{{ $uIntern->user->name }}" class="db-assign__avatar" draggable="false">
          @else
            <span class="ui-avatar db-assign__avatar-fallback">{{ $uInit }}</span>
          @endif

          <div class="db-assign__item-info">
            <a href="{{ route('dashboard.interns.show', $uIntern) }}" class="db-assign__item-name" draggable="false">{{ $uIntern->user->name }}</a>
            <div class="db-assign__item-meta" title="{{ $uInst }}">{{ $uInst }}</div>
          </div>

          @if ($canDrag)
            <div class="db-assign__item-actions">
              <button
                type="button"
                class="db-icon-btn db-assign__remove-btn"
                title="Keluarkan dari kelompok"
                aria-label="Keluarkan {{ $uIntern->user->name }} dari kelompok"
                onclick="unassignCardDirect(this)"
              >
                <x-ui.icon name="user-minus" size="14" />
              </button>
              <button
                type="button"
                class="db-icon-btn db-assign__move-btn"
                title="Pilih pembimbing"
                aria-label="Pindahkan {{ $uIntern->user->name }}"
                onclick="openAssignQuickMove(this)"
              >
                <x-ui.icon name="ellipsis" size="15" />
              </button>
            </div>
          @endif
        </div>
      @endforeach

      <div class="db-assign__empty" data-assign-empty style="{{ $unassignedCount === 0 ? '' : 'display:none;' }}">
        Semua peserta aktif telah ditempatkan.
      </div>
    </div>

    @if ($canDrag)
      <div class="db-assign__drop-hint" aria-hidden="true">
        Lepaskan di sini untuk mengeluarkan dari kelompok
      </div>
    @endif
  </aside>

  <!-- AREA KANAN: HIERARKI DIVISI -> KARTU PEMBIMBING LEBAR PENUH -> PESERTA -->
  <div class="db-assign__main">
    @if ($canDrag)
      <!-- Strip dropzone kontekstual saat semua peserta sudah ditempatkan (panel kiri tersembunyi) & user sedang menyeret kartu -->
      <div
        id="assignUnassignDropStrip"
        class="db-assign__unassign-strip"
        data-assign-unassign-strip
        role="region"
        aria-label="Lepas pembimbing"
      >
        <x-ui.icon name="user-minus" size="16" />
        <span>Lepaskan kartu peserta di sini untuk mengeluarkan dari kelompok pembimbing</span>
      </div>
    @endif

    <div class="db-assign__groups" id="assignGroupsContainer">
      @foreach ($mentorGroups as $group)
        <section
          class="db-assign__group"
          data-division-group="{{ $group['key'] }}"
          aria-label="Divisi {{ $group['name'] }}"
        >
          <header class="db-assign__group-head">
            <h2 class="db-assign__group-title">{{ $group['name'] }}</h2>
            <span class="db-assign__group-meta">
              {{ $group['mentors']->count() }} pembimbing ·
              <span data-div-active-count>{{ $group['active_count'] }}</span> peserta aktif
            </span>
          </header>

          <div class="db-assign__group-cards">
            @foreach ($group['mentors'] as $m)
              @php
                $mInit = collect(explode(' ', $m->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                $mSearch = mb_strtolower(trim($m->user->name . ' ' . $m->division_name . ' ' . ($m->nip ?? '')));
              @endphp
              <article
                class="db-card db-assign__mentor"
                data-assign-col="{{ $m->id }}"
                data-division-id="{{ $m->division_id ?? '' }}"
                data-mentor-name="{{ $m->user->name }}"
                data-mentor-division="{{ $m->division_name }}"
                data-mentor-search="{{ $mSearch }}"
                aria-label="Kelompok bimbingan {{ $m->user->name }}"
              >
                <div class="db-card__head">
                  <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                    @if ($m->user->photo_url)
                      <img src="{{ $m->user->photo_url }}" alt="{{ $m->user->name }}" class="db-assign__mentor-avatar">
                    @else
                      <span class="ui-avatar db-assign__mentor-avatar-fallback">{{ $mInit }}</span>
                    @endif
                    <div style="min-width:0;">
                      <a href="{{ route('dashboard.mentors.show', $m) }}" class="db-assign__mentor-name" title="Buka profil {{ $m->user->name }}">{{ $m->user->name }}</a>
                    </div>
                  </div>

                  <div class="db-assign__mentor-actions">
                    <span class="ui-chip {{ $m->interns->count() > 0 ? 'ui-chip--green' : '' }}" data-assign-count>
                      {{ $m->interns->count() > 0 ? $m->interns->count() . ' aktif' : 'Tersedia' }}
                    </span>

                    @if ($canDrag)
                      <button
                        type="button"
                        class="db-btn db-btn--sm db-assign__add-btn"
                        data-assign-add-btn
                        data-mentor-id="{{ $m->id }}"
                        data-mentor-name="{{ $m->user->name }}"
                        data-mentor-division="{{ $m->division_name }}"
                        onclick="openManualAssignModal(this)"
                        @disabled($unassignedCount === 0)
                        title="{{ $unassignedCount === 0 ? 'Semua peserta aktif sudah ditempatkan' : 'Tambah peserta belum punya pembimbing ke ' . $m->user->name }}"
                      >
                        <x-ui.icon name="plus" size="14" />
                        <span>Tambah</span>
                      </button>
                    @endif
                  </div>
                </div>

                <div class="db-assign__list db-assign__list--members" data-assign-list>
                  @foreach ($m->interns as $member)
                    @php
                      $memInit = collect(explode(' ', $member->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                      $memInst = $member->institution?->canonical_name ?? 'Institusi belum diisi';
                      $memSearch = mb_strtolower(trim(implode(' ', array_filter([
                          $member->user->name,
                          $member->nim_nisn,
                          $memInst,
                          $member->major?->canonical_name,
                      ]))));
                    @endphp
                    <div
                      class="db-assign__item"
                      draggable="{{ $canDrag ? 'true' : 'false' }}"
                      data-assign-card
                      data-intern-id="{{ $member->id }}"
                      data-intern-name="{{ $member->user->name }}"
                      data-intern-inst="{{ $memInst }}"
                      data-intern-photo="{{ $member->photo_url ?? '' }}"
                      data-intern-initials="{{ $memInit }}"
                      data-current-mentor="{{ $m->id }}"
                      data-placement-url="{{ route('dashboard.mentors.placement', $member) }}"
                      data-card-search="{{ $memSearch }}"
                    >
                      @if ($canDrag)
                        <span class="db-assign__grip" title="Seret untuk memindahkan" aria-hidden="true">
                          <x-ui.icon name="grip-vertical" size="14" />
                        </span>
                      @endif

                      @if ($member->photo_url)
                        <img src="{{ $member->photo_url }}" alt="{{ $member->user->name }}" class="db-assign__avatar" draggable="false">
                      @else
                        <span class="ui-avatar db-assign__avatar-fallback">{{ $memInit }}</span>
                      @endif

                      <div class="db-assign__item-info">
                        <a href="{{ route('dashboard.interns.show', $member) }}" class="db-assign__item-name" draggable="false">{{ $member->user->name }}</a>
                        <div class="db-assign__item-meta" title="{{ $memInst }}">{{ $memInst }}</div>
                      </div>

                      @if ($canDrag)
                        <div class="db-assign__item-actions">
                          <button
                            type="button"
                            class="db-icon-btn db-assign__remove-btn"
                            title="Keluarkan dari kelompok"
                            aria-label="Keluarkan {{ $member->user->name }} dari kelompok"
                            onclick="unassignCardDirect(this)"
                          >
                            <x-ui.icon name="user-minus" size="14" />
                          </button>
                          <button
                            type="button"
                            class="db-icon-btn db-assign__move-btn"
                            title="Pindahkan pembimbing"
                            aria-label="Pindahkan {{ $member->user->name }}"
                            onclick="openAssignQuickMove(this)"
                          >
                            <x-ui.icon name="ellipsis" size="15" />
                          </button>
                        </div>
                      @endif
                    </div>
                  @endforeach

                  <div class="db-assign__empty" data-assign-empty style="{{ $m->interns->isEmpty() ? '' : 'display:none;' }}">
                    {{ $canDrag ? 'Belum ada bimbingan aktif — seret peserta ke sini atau klik Tambah.' : 'Belum ada peserta aktif.' }}
                  </div>
                </div>

                @if ($canDrag)
                  <div class="db-assign__drop-hint" aria-hidden="true">
                    Lepaskan untuk menempatkan ke {{ $m->user->name }}
                  </div>
                @endif
              </article>
            @endforeach
          </div>
        </section>
      @endforeach
    </div>

    <div id="assignFilterEmpty" class="db-card" style="display:none;">
      <div class="db-empty">Tidak ada pembimbing atau peserta yang cocok dengan filter saat ini.</div>
    </div>
  </div>
</div>

@if ($canDrag)
  <!-- Modal Tambah Peserta Manual (khusus peserta aktif yang belum memiliki pembimbing) -->
  <div id="modalAssignManual" class="db-modal" role="dialog" aria-modal="true" aria-labelledby="manualAssignTitle" onclick="if(event.target===this)closeModal('modalAssignManual')">
    <div class="db-modal__panel" style="max-width:520px;">
      <div class="db-card__head">
        <div style="min-width:0;">
          <h3 class="db-card__title" id="manualAssignTitle">Tambah Peserta ke Pembimbing</h3>
          <div class="db-card__sub" id="manualAssignSub">Pilih satu atau beberapa peserta aktif yang belum memiliki pembimbing</div>
        </div>
        <button type="button" class="db-icon-btn" onclick="closeModal('modalAssignManual')" aria-label="Tutup">
          <x-ui.icon name="x" size="16" />
        </button>
      </div>

      <form id="manualAssignForm" onsubmit="submitManualAssign(event)" class="db-card__body" style="display:grid;gap:14px;">
        <input type="hidden" id="manualAssignMentorId" value="">

        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
          <label class="db-local-search" style="flex:1;width:auto;min-width:0;" aria-label="Cari peserta belum ditempatkan">
            <x-ui.icon name="search" size="15" />
            <input id="manualAssignSearch" type="search" oninput="filterManualAssignList(this.value)" placeholder="Cari nama atau kampus..." autocomplete="off">
          </label>
          <button type="button" id="manualAssignSelectAllBtn" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleManualAssignAll()">Pilih Semua</button>
        </div>

        <div id="manualAssignList" class="db-assign-manual-list"></div>

        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:8px;border-top:1px solid var(--u-line-soft);">
          <button type="button" class="db-btn" onclick="closeModal('modalAssignManual')">Batal</button>
          <button type="submit" id="manualAssignSubmitBtn" class="db-btn db-btn--primary" disabled>Tambahkan Peserta</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Popover Quick-Move 1-klik (tanpa nested select) untuk rotasi pembimbing & mobile -->
  <div id="assignQuickMovePopover" class="db-assign-popover" role="dialog" aria-label="Pindahkan peserta" style="display:none;">
    <div class="db-assign-popover__head">
      <strong id="assignQuickMoveTitle">Pindahkan Peserta</strong>
      <button type="button" class="db-icon-btn" onclick="closeAssignQuickMove()" aria-label="Tutup">
        <x-ui.icon name="x" size="14" />
      </button>
    </div>
    <div class="db-assign-popover__body">
      <div class="db-label" style="margin:0;">Pilih Pembimbing Tujuan</div>
      <div class="db-assign-popover__list" id="assignQuickMoveList">
        @foreach ($mentorOptionsList as $opt)
          <button
            type="button"
            class="db-assign-popover__opt"
            data-quick-target="{{ $opt['id'] }}"
            onclick="selectAssignQuickMove('{{ $opt['id'] }}')"
          >
            <span class="db-assign-popover__opt-name">{{ $opt['name'] }}</span>
            <span class="db-assign-popover__opt-div">{{ $opt['division'] }}</span>
          </button>
        @endforeach
      </div>
      <div class="db-assign-popover__foot">
        <a id="assignQuickMoveDetailLink" href="#" class="db-btn db-btn--ghost db-btn--sm">Detail Peserta</a>
        <button type="button" id="assignQuickMoveUnassignBtn" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);" onclick="selectAssignQuickMove('')">Keluarkan</button>
      </div>
    </div>
  </div>

  <!-- Floating Undo Toast (6 detik) -->
  <div id="assignUndoToast" class="db-assign-undo" role="status" aria-live="polite" style="display:none;">
    <span id="assignUndoText">Penempatan diperbarui.</span>
    <button type="button" id="assignUndoBtn" class="db-btn db-btn--sm">
      <x-ui.icon name="rotate-ccw" size="13" />
      <span>Batalkan</span>
    </button>
  </div>
@endif

<script>
  (function () {
    const board = document.getElementById('mentorAssignBoard');
    if (!board) return;

    if (window.__prismaAssignAbort) {
      try { window.__prismaAssignAbort.abort(); } catch (_) {}
    }
    const assignAbort = new AbortController();
    window.__prismaAssignAbort = assignAbort;
    if (window.__prismaTabSignal) {
      if (window.__prismaTabSignal.aborted) {
        assignAbort.abort();
      } else {
        window.__prismaTabSignal.addEventListener('abort', function () {
          assignAbort.abort();
        }, { once: true });
      }
    }
    const signal = assignAbort.signal;
    const canDrag = board.getAttribute('data-can-drag') === '1';
    const csrfToken = @json(csrf_token());
    const assignBulkUrl = @json(route('dashboard.mentors.assign'));
    let draggedCard = null;
    let quickMoveCard = null;
    let undoTimer = null;
    let lastMove = null;

    function getUnassignedCol() {
      return board.querySelector('[data-assign-col=""]');
    }

    function updateColumnVisuals(col) {
      if (!col) return;
      const list = col.querySelector('[data-assign-list]');
      if (!list) return;
      const cards = list.querySelectorAll('[data-assign-card]');
      const count = cards.length;
      const badge = col.querySelector('[data-assign-count]');
      const empty = list.querySelector('[data-assign-empty]');
      const isUnassigned = col.getAttribute('data-assign-col') === '';

      if (badge) {
        if (isUnassigned) {
          badge.textContent = String(count);
          badge.classList.toggle('ui-chip--warn', count > 0);
          col.classList.toggle('has-pending', count > 0);
        } else {
          badge.textContent = count > 0 ? (count + ' aktif') : 'Tersedia';
          badge.classList.toggle('ui-chip--green', count > 0);
        }
      }
      if (empty) {
        empty.style.display = count === 0 ? '' : 'none';
      }
    }

    function syncDivisionGroupCounts() {
      board.querySelectorAll('[data-division-group]').forEach(function (group) {
        const countEl = group.querySelector('[data-div-active-count]');
        if (!countEl) return;
        const activeTotal = group.querySelectorAll('[data-assign-card]').length;
        countEl.textContent = String(activeTotal);
      });
    }

    function syncBoardSummaries() {
      const unassignedCol = getUnassignedCol();
      const unassignedCount = unassignedCol ? unassignedCol.querySelectorAll('[data-assign-card]').length : 0;
      const totalCards = board.querySelectorAll('[data-assign-card]').length;
      const assignedCount = Math.max(0, totalCards - unassignedCount);

      // Adaptive Smart Split: sembunyikan panel kiri saat 0 unassigned agar kartu pembimbing melebar 100%
      board.classList.toggle('is-all-assigned', unassignedCount === 0);

      const labelEl = document.querySelector('[data-assign-unassigned-label]');
      if (labelEl) labelEl.textContent = unassignedCount + ' belum ditempatkan';
      const summaryChip = document.getElementById('assignSummaryUnassigned');
      if (summaryChip) {
        summaryChip.classList.toggle('ui-chip--warn', unassignedCount > 0);
        summaryChip.classList.toggle('ui-chip--ok', unassignedCount === 0);
      }
      const assignedEl = document.getElementById('assignSummaryAssigned');
      if (assignedEl) assignedEl.textContent = String(assignedCount);

      const tabBadge = document.getElementById('kanbanTabUnassignedBadge');
      if (tabBadge) {
        tabBadge.textContent = String(unassignedCount);
        tabBadge.classList.toggle('is-hidden', unassignedCount === 0);
      }

      // Sinkronkan status tombol + Tambah pada setiap kartu pembimbing
      board.querySelectorAll('[data-assign-add-btn]').forEach(function (btn) {
        btn.disabled = unassignedCount === 0;
        const mName = btn.getAttribute('data-mentor-name') || 'pembimbing';
        btn.title = unassignedCount === 0
          ? 'Semua peserta aktif sudah ditempatkan'
          : 'Tambah peserta belum punya pembimbing ke ' + mName;
      });

      syncDivisionGroupCounts();
    }

    window.applyAssignFilters = function () {
      const divId = document.getElementById('assignDivisionFilter')?.value || '';
      const q = (document.getElementById('assignLocalSearch')?.value || '').trim().toLowerCase();
      let visibleMentors = 0;

      // Filter pool unassigned
      const poolCol = getUnassignedCol();
      if (poolCol) {
        poolCol.querySelectorAll('[data-assign-card]').forEach(function (card) {
          const cardHaystack = card.getAttribute('data-card-search') || '';
          card.style.display = (!q || cardHaystack.includes(q)) ? '' : 'none';
        });
      }

      // Filter per grup divisi & kartu mentor
      board.querySelectorAll('[data-division-group]').forEach(function (group) {
        const groupKey = group.getAttribute('data-division-group') || '';
        if (divId && groupKey !== divId) {
          group.style.display = 'none';
          return;
        }

        let visibleInGroup = 0;
        group.querySelectorAll('[data-assign-col]').forEach(function (col) {
          const mentorHaystack = col.getAttribute('data-mentor-search') || '';
          const cards = Array.from(col.querySelectorAll('[data-assign-card]'));
          const mentorHit = Boolean(q && mentorHaystack.includes(q));
          let matchingCards = 0;

          cards.forEach(function (card) {
            const cardHaystack = card.getAttribute('data-card-search') || '';
            const visible = !q || mentorHit || cardHaystack.includes(q);
            card.style.display = visible ? '' : 'none';
            if (visible) matchingCards++;
          });

          const showCol = !q || mentorHit || matchingCards > 0;
          col.style.display = showCol ? '' : 'none';
          if (showCol) {
            visibleInGroup++;
            visibleMentors++;
          }
        });

        group.style.display = visibleInGroup > 0 ? '' : 'none';
      });

      const emptyBox = document.getElementById('assignFilterEmpty');
      if (emptyBox) emptyBox.style.display = visibleMentors === 0 ? '' : 'none';
    };

    function showUndoBar(message, undoPayload) {
      const toast = document.getElementById('assignUndoToast');
      const text = document.getElementById('assignUndoText');
      const btn = document.getElementById('assignUndoBtn');
      if (!toast || !text || !btn) return;

      clearTimeout(undoTimer);
      lastMove = undoPayload;
      text.textContent = message;
      toast.style.display = 'flex';

      btn.onclick = function () {
        if (!lastMove) return;
        const move = lastMove;
        lastMove = null;
        toast.style.display = 'none';
        clearTimeout(undoTimer);
        moveCardToColumn(move.card, move.fromCol, { isUndo: true });
      };

      undoTimer = setTimeout(function () {
        toast.style.display = 'none';
        lastMove = null;
      }, 6000);
    }

    function insertCardIntoList(card, targetList) {
      const emptyEl = targetList.querySelector('[data-assign-empty]');
      if (emptyEl) targetList.insertBefore(card, emptyEl);
      else targetList.appendChild(card);
    }

    function moveCardToColumn(card, targetCol, opts) {
      opts = opts || {};
      if (!card || !targetCol || !canDrag) return;
      if (card.classList.contains('is-saving')) return;
      const fromCol = card.closest('[data-assign-col]');
      if (!fromCol || fromCol === targetCol) return;

      const targetList = targetCol.querySelector('[data-assign-list]');
      const fromList = fromCol.querySelector('[data-assign-list]');
      if (!targetList || !fromList) return;

      const prevMentorId = fromCol.getAttribute('data-assign-col') || '';
      const newMentorId = targetCol.getAttribute('data-assign-col') || '';
      const prevNextSibling = card.nextElementSibling;
      const placementUrl = card.getAttribute('data-placement-url');
      if (!placementUrl) return;

      insertCardIntoList(card, targetList);
      card.setAttribute('data-current-mentor', newMentorId);
      card.classList.add('is-saving');
      updateColumnVisuals(fromCol);
      updateColumnVisuals(targetCol);
      syncBoardSummaries();

      fetch(placementUrl, {
        method: 'PATCH',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken,
          'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify({
          mentor_id: newMentorId === '' ? null : Number(newMentorId),
        }),
      })
        .then(function (res) {
          return res.json().catch(function () { return {}; }).then(function (payload) {
            if (!res.ok) {
              throw new Error(payload.message || 'Gagal memperbarui penempatan peserta.');
            }
            return payload;
          });
        })
        .then(function (payload) {
          card.classList.remove('is-saving');
          if (typeof window.clearPrismaNavCache === 'function') {
            window.clearPrismaNavCache();
          }
          const msg = payload.message || 'Penempatan berhasil disimpan.';
          if (opts.isUndo) {
            if (typeof showToast === 'function') showToast('Perpindahan dibatalkan.', 'ok');
          } else {
            showUndoBar(msg, { card: card, fromCol: fromCol, toCol: targetCol });
          }
        })
        .catch(function (err) {
          card.classList.remove('is-saving');
          if (prevNextSibling && prevNextSibling.parentNode === fromList) {
            fromList.insertBefore(card, prevNextSibling);
          } else {
            insertCardIntoList(card, fromList);
          }
          card.setAttribute('data-current-mentor', prevMentorId);
          updateColumnVisuals(fromCol);
          updateColumnVisuals(targetCol);
          syncBoardSummaries();
          if (typeof showToast === 'function') {
            showToast(err.message || 'Gagal menyimpan penempatan.', 'err');
          }
        });
    }

    if (canDrag) {
      // 1-klik "Keluarkan dari kelompok" langsung pada baris peserta
      window.unassignCardDirect = function (btn) {
        const card = btn.closest('[data-assign-card]');
        const unassignedCol = getUnassignedCol();
        if (!card || !unassignedCol) return;
        moveCardToColumn(card, unassignedCol);
      };

      // Modal Tambah Manual (khusus peserta aktif yang belum punya pembimbing)
      function updateManualAssignSubmitState() {
        const listEl = document.getElementById('manualAssignList');
        const submitBtn = document.getElementById('manualAssignSubmitBtn');
        const selectAllBtn = document.getElementById('manualAssignSelectAllBtn');
        if (!listEl || !submitBtn) return;

        const visibleChecks = Array.from(listEl.querySelectorAll('label[data-manual-row]'))
          .filter(function (row) { return row.style.display !== 'none'; })
          .map(function (row) { return row.querySelector('input[type="checkbox"]'); })
          .filter(Boolean);
        const checkedCount = listEl.querySelectorAll('input[type="checkbox"]:checked').length;

        submitBtn.disabled = checkedCount === 0;
        submitBtn.textContent = checkedCount > 0 ? ('Tambahkan ' + checkedCount + ' Peserta') : 'Tambahkan Peserta';

        if (selectAllBtn) {
          const allChecked = visibleChecks.length > 0 && visibleChecks.every(function (cb) { return cb.checked; });
          selectAllBtn.textContent = allChecked ? 'Batal Pilih' : 'Pilih Semua';
          selectAllBtn.disabled = visibleChecks.length === 0;
        }
      }

      window.openManualAssignModal = function (btn) {
        const mentorId = btn.getAttribute('data-mentor-id');
        const mentorName = btn.getAttribute('data-mentor-name') || 'Pembimbing';
        const mentorDiv = btn.getAttribute('data-mentor-division') || '';
        const unassignedCol = getUnassignedCol();
        const listEl = document.getElementById('manualAssignList');
        const titleEl = document.getElementById('manualAssignTitle');
        const subEl = document.getElementById('manualAssignSub');
        const idInput = document.getElementById('manualAssignMentorId');
        const searchEl = document.getElementById('manualAssignSearch');

        if (!mentorId || !unassignedCol || !listEl) return;

        const poolCards = Array.from(unassignedCol.querySelectorAll('[data-assign-card]'));
        if (idInput) idInput.value = mentorId;
        if (titleEl) titleEl.textContent = 'Tambah Peserta — ' + mentorName;
        if (subEl) subEl.textContent = 'Divisi ' + mentorDiv + ' · Hanya menampilkan peserta aktif yang belum memiliki pembimbing';
        if (searchEl) searchEl.value = '';

        listEl.innerHTML = '';
        if (!poolCards.length) {
          const empty = document.createElement('div');
          empty.className = 'db-assign__empty';
          empty.textContent = 'Semua peserta aktif saat ini sudah memiliki pembimbing.';
          listEl.appendChild(empty);
        } else {
          poolCards.forEach(function (card) {
            const iid = card.getAttribute('data-intern-id') || '';
            const name = card.getAttribute('data-intern-name') || '';
            const inst = card.getAttribute('data-intern-inst') || '';
            const photo = card.getAttribute('data-intern-photo') || '';
            const init = card.getAttribute('data-intern-initials') || '?';
            const search = card.getAttribute('data-card-search') || '';

            const label = document.createElement('label');
            label.className = 'db-assign-manual-row';
            label.setAttribute('data-manual-row', search);

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.value = iid;
            cb.addEventListener('change', updateManualAssignSubmitState);
            label.appendChild(cb);

            if (photo) {
              const img = document.createElement('img');
              img.src = photo;
              img.alt = name;
              img.className = 'db-assign__avatar';
              label.appendChild(img);
            } else {
              const av = document.createElement('span');
              av.className = 'ui-avatar db-assign__avatar-fallback';
              av.textContent = init;
              label.appendChild(av);
            }

            const info = document.createElement('span');
            info.className = 'db-assign__item-info';
            const strong = document.createElement('span');
            strong.className = 'db-assign__item-name';
            strong.textContent = name;
            const meta = document.createElement('span');
            meta.className = 'db-assign__item-meta';
            meta.textContent = inst;
            info.appendChild(strong);
            info.appendChild(meta);
            label.appendChild(info);

            listEl.appendChild(label);
          });
        }

        updateManualAssignSubmitState();
        openModal('modalAssignManual');
      };

      window.filterManualAssignList = function (q) {
        const needle = (q || '').trim().toLowerCase();
        const listEl = document.getElementById('manualAssignList');
        if (!listEl) return;
        listEl.querySelectorAll('[data-manual-row]').forEach(function (row) {
          const hit = !needle || (row.getAttribute('data-manual-row') || '').includes(needle);
          row.style.display = hit ? '' : 'none';
        });
        updateManualAssignSubmitState();
      };

      window.toggleManualAssignAll = function () {
        const listEl = document.getElementById('manualAssignList');
        if (!listEl) return;
        const visibleChecks = Array.from(listEl.querySelectorAll('label[data-manual-row]'))
          .filter(function (row) { return row.style.display !== 'none'; })
          .map(function (row) { return row.querySelector('input[type="checkbox"]'); })
          .filter(Boolean);
        const shouldCheck = !visibleChecks.every(function (cb) { return cb.checked; });
        visibleChecks.forEach(function (cb) { cb.checked = shouldCheck; });
        updateManualAssignSubmitState();
      };

      window.submitManualAssign = function (e) {
        e.preventDefault();
        const mentorId = document.getElementById('manualAssignMentorId')?.value || '';
        const listEl = document.getElementById('manualAssignList');
        const submitBtn = document.getElementById('manualAssignSubmitBtn');
        if (!mentorId || !listEl || !submitBtn) return;

        const selectedIds = Array.from(listEl.querySelectorAll('input[type="checkbox"]:checked'))
          .map(function (cb) { return Number(cb.value); })
          .filter(Boolean);
        if (!selectedIds.length) return;

        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        fetch(assignBulkUrl, {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({
            mentor_id: Number(mentorId),
            intern_ids: selectedIds,
            only_unassigned: true,
          }),
        })
          .then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (payload) {
              if (!res.ok) throw new Error(payload.message || 'Gagal menambahkan peserta.');
              return payload;
            });
          })
          .then(function (payload) {
            const unassignedCol = getUnassignedCol();
            const targetCol = board.querySelector('[data-assign-col="' + mentorId + '"]');
            const targetList = targetCol ? targetCol.querySelector('[data-assign-list]') : null;
            if (unassignedCol && targetCol && targetList) {
              const movedIds = Array.isArray(payload.assigned_ids) ? payload.assigned_ids : selectedIds;
              movedIds.forEach(function (id) {
                const card = unassignedCol.querySelector('[data-assign-card][data-intern-id="' + id + '"]');
                if (card) {
                  insertCardIntoList(card, targetList);
                  card.setAttribute('data-current-mentor', String(mentorId));
                }
              });
              updateColumnVisuals(unassignedCol);
              updateColumnVisuals(targetCol);
              syncBoardSummaries();
            }
            if (typeof window.clearPrismaNavCache === 'function') {
              window.clearPrismaNavCache();
            }
            closeModal('modalAssignManual');
            if (typeof showToast === 'function') {
              showToast(payload.message || 'Peserta berhasil ditambahkan.', 'ok');
            }
          })
          .catch(function (err) {
            updateManualAssignSubmitState();
            if (typeof showToast === 'function') {
              showToast(err.message || 'Gagal menambahkan peserta.', 'err');
            }
          });
      };

      // HTML5 Drag & Drop
      board.addEventListener('dragstart', function (e) {
        const card = e.target.closest('[data-assign-card]');
        if (!card) return;
        closeAssignQuickMove();
        draggedCard = card;
        card.classList.add('is-dragging');
        board.classList.add('is-dragging-active');
        if (e.dataTransfer) {
          e.dataTransfer.effectAllowed = 'move';
          e.dataTransfer.setData('text/plain', card.getAttribute('data-intern-id') || '');
        }
      }, { signal });

      board.addEventListener('dragend', function () {
        if (draggedCard) {
          draggedCard.classList.remove('is-dragging');
          draggedCard = null;
        }
        board.classList.remove('is-dragging-active');
        board.querySelectorAll('.is-drag-over').forEach(function (el) {
          el.classList.remove('is-drag-over');
        });
      }, { signal });

      board.addEventListener('dragover', function (e) {
        if (!draggedCard) return;
        const unassignStrip = e.target.closest('[data-assign-unassign-strip]');
        if (unassignStrip) {
          const originCol = draggedCard.closest('[data-assign-col]');
          if (originCol && originCol.getAttribute('data-assign-col') !== '') {
            e.preventDefault();
            if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';
            board.querySelectorAll('.is-drag-over').forEach(function (el) {
              if (el !== unassignStrip) el.classList.remove('is-drag-over');
            });
            unassignStrip.classList.add('is-drag-over');
          }
          return;
        }

        const col = e.target.closest('[data-assign-col]');
        if (!col) return;
        const originCol = draggedCard.closest('[data-assign-col]');
        if (col === originCol) return;
        e.preventDefault();
        if (e.dataTransfer) e.dataTransfer.dropEffect = 'move';

        board.querySelectorAll('.is-drag-over').forEach(function (el) {
          if (el !== col) el.classList.remove('is-drag-over');
        });
        col.classList.add('is-drag-over');
      }, { signal });

      board.addEventListener('dragleave', function (e) {
        const target = e.target.closest('[data-assign-col], [data-assign-unassign-strip]');
        if (!target) return;
        if (!target.contains(e.relatedTarget)) {
          target.classList.remove('is-drag-over');
        }
      }, { signal });

      board.addEventListener('drop', function (e) {
        if (!draggedCard) return;
        const unassignStrip = e.target.closest('[data-assign-unassign-strip]');
        const col = unassignStrip ? getUnassignedCol() : e.target.closest('[data-assign-col]');
        if (!col) return;
        e.preventDefault();
        if (unassignStrip) unassignStrip.classList.remove('is-drag-over');
        col.classList.remove('is-drag-over');
        board.classList.remove('is-dragging-active');
        const card = draggedCard;
        draggedCard = null;
        card.classList.remove('is-dragging');
        moveCardToColumn(card, col);
      }, { signal });

      // Quick-Move Popover 1-klik (untuk rotasi & mobile, tanpa nested select)
      window.openAssignQuickMove = function (btn) {
        const card = btn.closest('[data-assign-card]');
        const pop = document.getElementById('assignQuickMovePopover');
        const list = document.getElementById('assignQuickMoveList');
        const title = document.getElementById('assignQuickMoveTitle');
        const link = document.getElementById('assignQuickMoveDetailLink');
        const unassignBtn = document.getElementById('assignQuickMoveUnassignBtn');
        if (!card || !pop || !list) return;

        quickMoveCard = card;
        const currentMentor = card.getAttribute('data-current-mentor') || '';
        if (title) title.textContent = card.getAttribute('data-intern-name') || 'Pindahkan Peserta';
        const nameLink = card.querySelector('a.db-assign__item-name');
        if (link && nameLink) link.href = nameLink.getAttribute('href');
        if (unassignBtn) unassignBtn.style.display = currentMentor !== '' ? '' : 'none';

        list.querySelectorAll('[data-quick-target]').forEach(function (optBtn) {
          const isCurrent = optBtn.getAttribute('data-quick-target') === currentMentor;
          optBtn.classList.toggle('is-current', isCurrent);
          optBtn.disabled = isCurrent;
        });

        pop.style.display = 'block';
        const rect = btn.getBoundingClientRect();
        const popW = pop.offsetWidth || 292;
        const popH = pop.offsetHeight || 260;
        const left = Math.max(12, Math.min(window.innerWidth - popW - 12, rect.right - popW));
        const top = (rect.bottom + popH + 10 > window.innerHeight)
          ? Math.max(12, rect.top - popH - 6)
          : rect.bottom + 6;
        pop.style.left = left + 'px';
        pop.style.top = top + 'px';
      };

      window.closeAssignQuickMove = function () {
        const pop = document.getElementById('assignQuickMovePopover');
        if (pop) pop.style.display = 'none';
        quickMoveCard = null;
      };

      window.selectAssignQuickMove = function (targetId) {
        if (!quickMoveCard) return;
        const targetCol = board.querySelector('[data-assign-col="' + targetId + '"]');
        const card = quickMoveCard;
        closeAssignQuickMove();
        if (targetCol) {
          moveCardToColumn(card, targetCol);
        }
      };

      document.addEventListener('click', function (e) {
        const pop = document.getElementById('assignQuickMovePopover');
        if (!pop || pop.style.display === 'none') return;
        if (!pop.contains(e.target) && !e.target.closest('.db-assign__move-btn')) {
          closeAssignQuickMove();
        }
      }, { signal });

      document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAssignQuickMove();
      }, { signal });

      document.addEventListener('scroll', function (e) {
        const pop = document.getElementById('assignQuickMovePopover');
        if (!pop || pop.style.display === 'none') return;
        if (e.target && e.target.closest && e.target.closest('#assignQuickMovePopover')) return;
        closeAssignQuickMove();
      }, { capture: true, signal });

      window.addEventListener('resize', function () {
        closeAssignQuickMove();
      }, { signal });
    }
  })();
</script>
