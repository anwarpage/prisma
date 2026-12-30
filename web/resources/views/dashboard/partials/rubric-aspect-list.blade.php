{{-- Daftar Rubrik Aspek Reusable (Aspek Peserta, Aspek Pembimbing, & Kurikulum Saya) --}}
@php
  $activeItems = $aspects->where('is_active', true)->values();
  $inactiveItems = $aspects->where('is_active', false)->values();
  $activeCount = $activeItems->count();
  $limitReached = isset($maxActive) && $maxActive !== null && $activeCount >= $maxActive;
  $itemNoun = $itemNoun ?? 'Aspek';
  $countChipText = (isset($maxActive) && $maxActive !== null)
      ? ($activeCount . ' / ' . $maxActive . ' aktif')
      : ($activeCount . ' aktif');
  $countChipTone = $limitReached ? 'ui-chip--orange' : 'ui-chip--accent';
@endphp

<div class="db-card">
  <div class="db-card__head">
    <div style="min-width:0;">
      <h2 class="db-card__title">{{ $title }}</h2>
      <div class="db-card__sub">{{ $subtitle }}</div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;flex-shrink:0;">
      <div class="db-settings-save-pill" data-rubric-save-pill="{{ $scope }}" data-state="idle" role="status" aria-live="polite" hidden>
        <span class="db-settings-save-pill__dot" aria-hidden="true"></span>
        <span data-rubric-save-text>Urutan tersimpan</span>
      </div>

      <span class="ui-chip {{ $countChipTone }}">{{ $countChipText }}</span>

      <button
        type="button"
        class="db-btn db-btn--primary db-btn--sm"
        @disabled($limitReached)
        @if ($limitReached) title="Batas maksimal {{ $maxActive }} aspek aktif telah tercapai" @endif
        onclick="openAddAspectModal({{ Js::from($scope) }}, {{ Js::from($addTitle) }}, {{ Js::from($addSubtitle) }}, {{ Js::from($placeholder) }})"
      >
        <x-ui.icon name="plus" size="14" />
        <span>Tambah {{ $itemNoun }}</span>
      </button>
    </div>
  </div>

  @if ($activeItems->isEmpty())
    <div class="db-empty" style="display:grid;justify-items:center;gap:10px;padding:32px 20px;">
      <div>Belum ada {{ strtolower($itemNoun) }} aktif pada rubrik ini.</div>
      @unless ($limitReached)
        <button
          type="button"
          class="db-btn db-btn--primary db-btn--sm"
          onclick="openAddAspectModal({{ Js::from($scope) }}, {{ Js::from($addTitle) }}, {{ Js::from($addSubtitle) }}, {{ Js::from($placeholder) }})"
        >
          <x-ui.icon name="plus" size="14" />
          <span>Tambah {{ $itemNoun }} Pertama</span>
        </button>
      @endunless
    </div>
  @else
    <div
      class="db-rubric-list"
      data-rubric-sortable="{{ $scope }}"
      data-reorder-url="{{ route('dashboard.evaluation-aspects.reorder') }}"
      role="list"
    >
      @foreach ($activeItems as $asp)
        <div
          class="db-rubric-row"
          data-aspect-id="{{ $asp->id }}"
          draggable="{{ $activeCount > 1 ? 'true' : 'false' }}"
          role="listitem"
        >
          <div class="db-rubric-row__main">
            @if ($activeCount > 1)
              <button
                type="button"
                class="db-rubric-drag"
                data-rubric-handle
                aria-label="Seret untuk mengubah urutan {{ $asp->name }}"
                title="Seret untuk mengubah urutan"
              >
                <x-ui.icon name="grip-vertical" size="15" />
              </button>
            @endif

            <span class="db-rubric-num" data-rubric-num>{{ $loop->iteration }}</span>

            <div class="db-rubric-info">
              <div class="db-rubric-name">{{ $asp->name }}</div>
            </div>

            <div class="db-rubric-actions">
              @if ($activeCount > 1)
                <div class="db-rubric-arrows" aria-label="Pindahkan urutan">
                  <button
                    type="button"
                    class="db-rubric-move"
                    data-rubric-move="up"
                    onclick="moveRubricAspect(this, -1)"
                    aria-label="Naikkan urutan {{ $asp->name }}"
                    title="Pindah ke atas"
                    @disabled($loop->first)
                  >
                    <x-ui.icon name="chevron-up" size="14" />
                  </button>
                  <button
                    type="button"
                    class="db-rubric-move"
                    data-rubric-move="down"
                    onclick="moveRubricAspect(this, 1)"
                    aria-label="Turunkan urutan {{ $asp->name }}"
                    title="Pindah ke bawah"
                    @disabled($loop->last)
                  >
                    <x-ui.icon name="chevron-down" size="14" />
                  </button>
                </div>
              @endif

              <x-db.action-menu :compact="true" :aria-label="'Aksi ' . strtolower($itemNoun) . ' ' . $asp->name" width="248px">
                <x-db.action-item
                  type="button"
                  icon="pencil"
                  label="Ubah Nama"
                  description="Edit teks tanpa mengubah urutan"
                  :onclick="'closeAllActionMenus(); toggleRubricEditRow(' . $asp->id . ')'"
                />
                <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="is_active" value="0">
                  <x-db.action-item
                    type="submit"
                    icon="ban"
                    :label="'Nonaktifkan ' . $itemNoun"
                    description="Sembunyikan dari formulir evaluasi baru"
                  />
                </form>
                <x-db.action-divider />
                <form action="{{ route('dashboard.evaluation-aspects.destroy', $asp) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus ' . strtolower($itemNoun) . ' "' . $asp->name . '"? Riwayat evaluasi yang sudah tersimpan tetap utuh.') }}, true)">
                  @csrf
                  @method('DELETE')
                  <x-db.action-item
                    type="submit"
                    icon="trash-2"
                    :label="'Hapus ' . $itemNoun"
                    description="Riwayat nilai lama tetap tersimpan utuh"
                    :danger="true"
                  />
                </form>
              </x-db.action-menu>
            </div>
          </div>

          <form
            action="{{ route('dashboard.evaluation-aspects.update', $asp) }}"
            method="POST"
            id="rubricEditForm-{{ $asp->id }}"
            class="db-rubric-edit"
            data-rubric-edit-form
            hidden
          >
            @csrf
            @method('PATCH')
            <input
              type="text"
              name="name"
              value="{{ $asp->name }}"
              required
              minlength="3"
              maxlength="160"
              class="db-input"
              style="height:34px;font-size:13px;"
              aria-label="Ubah nama {{ strtolower($itemNoun) }}"
              onkeydown="if(event.key==='Escape'){toggleRubricEditRow({{ $asp->id }}, false);}"
            >
            <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
              <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan</button>
              <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="toggleRubricEditRow({{ $asp->id }}, false)">Batal</button>
            </div>
          </form>
        </div>
      @endforeach
    </div>

    @if ($activeCount > 1)
      <div class="db-rubric-foot">
        <x-ui.icon name="grip-vertical" size="13" />
        <span>Tarik pegangan di kiri atau gunakan tombol panah untuk mengubah urutan tampil pada formulir evaluasi.</span>
      </div>
    @endif
  @endif
</div>

@if ($inactiveItems->isNotEmpty())
  <details class="db-rubric-inactive">
    <summary class="db-rubric-inactive__summary">
      <span>{{ $itemNoun }} Nonaktif ({{ $inactiveItems->count() }}) — disembunyikan dari formulir baru</span>
      <x-ui.icon name="chevron-down" size="15" class="db-rubric-inactive__chev" />
    </summary>
    <div class="db-rubric-list db-rubric-list--inactive">
      @foreach ($inactiveItems as $asp)
        <div class="db-rubric-row db-rubric-row--inactive">
          <div class="db-rubric-row__main">
            <span class="db-rubric-num db-rubric-num--muted">–</span>
            <div class="db-rubric-info">
              <div class="db-rubric-name">{{ $asp->name }}</div>
            </div>
            <div class="db-rubric-actions">
              <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST">
                @csrf
                @method('PATCH')
                <input type="hidden" name="is_active" value="1">
                <button
                  type="submit"
                  class="db-btn db-btn--sm"
                  @disabled($limitReached)
                  @if ($limitReached) title="Batas maksimal {{ $maxActive }} aspek aktif telah tercapai" @endif
                >
                  Aktifkan
                </button>
              </form>
              <form action="{{ route('dashboard.evaluation-aspects.destroy', $asp) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus permanen "' . $asp->name . '"? Riwayat evaluasi lama tetap utuh.') }}, true)">
                @csrf
                @method('DELETE')
                <button type="submit" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);">Hapus</button>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  </details>
@endif
