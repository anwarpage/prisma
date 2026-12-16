@php
  $hasInternFilter = request()->filled('filter_institution') || request()->filled('filter_track');
@endphp

<div style="display:grid;gap:16px;">
  <div class="db-page-head">
    <div>
      <h1>Data Peserta Magang</h1>
      @if ($user->isMentor())
        <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">Hanya menampilkan peserta yang sedang atau pernah Anda bimbing.</div>
      @endif
    </div>
    @if ($user->isSuperAdmin())
      <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
        <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
        <span>Daftarkan Peserta</span>
      </button>
    @endif
  </div>

  <!-- Single-Row Filter & Search Toolbar -->
  <div class="db-toolbar">
    <div class="db-toolbar__group">
      <nav aria-label="Kelompok peserta" class="db-seg-nav">
        @foreach (['active' => 'Aktif', 'alumni' => 'Alumni', 'all' => 'Semua'] as $grp => $grpLabel)
          <a
            href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $grp] + request()->only(['filter_institution', 'filter_track'])) }}"
            class="{{ $internGroup === $grp ? 'is-active' : '' }}"
            @if ($internGroup === $grp) aria-current="page" @endif
          >{{ $grpLabel }}</a>
        @endforeach
      </nav>

      <form action="{{ route('dashboard') }}" method="GET" style="display:contents;">
        <input type="hidden" name="tab" value="interns">
        <input type="hidden" name="filter_group" value="{{ $internGroup }}">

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
        @if ($hasInternFilter)
          <a href="{{ route('dashboard', ['tab' => 'interns', 'filter_group' => $internGroup]) }}" class="db-btn db-btn--ghost db-btn--sm">Reset</a>
        @endif
      </span>
    </div>

    <label class="db-local-search" aria-label="Saring peserta magang">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" data-tab-search="interns" placeholder="Cari nama, kampus, NIM..." autocomplete="off">
    </label>
  </div>

  <!-- People List Table -->
  <div class="db-card" data-prisma-swap="body">
    <div class="db-table-wrap">
      <table class="db-table db-table--fixed">
        <colgroup>
          <col style="width:23%;">
          <col style="width:23%;">
          <col style="width:16%;">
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
            @endphp
            <tr
              class="db-row-link"
              onclick="if(!event.target.closest('a,button,img')){const a=this.querySelector('a[href]');if(a)a.click();}"
              data-searchable-row="{{ $intern->user->name }} {{ $intern->nim_nisn }} {{ $intern->phone }} {{ $intern->institution?->canonical_name }} {{ $intern->major?->canonical_name }} {{ $intern->mentor?->bps_division }}"
            >
              <td>
                <div style="display:flex;align-items:flex-start;gap:10px;min-width:0;">
                  @if ($intern->photo_url)
                    <img src="{{ $intern->photo_url }}" alt="{{ $intern->user->name }}" onclick="event.stopPropagation();openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="width:34px;height:34px;border-radius:8px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                  @else
                    <span class="ui-avatar" style="width:34px;height:34px;font-size:12px;border-radius:8px;flex-shrink:0;">{{ $internInitials }}</span>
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
</div>
