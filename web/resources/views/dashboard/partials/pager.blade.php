@if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0)
  @php
    $cur = $paginator->currentPage();
    $last = $paginator->lastPage();
    $total = $paginator->total();
    $currentPerPage = (int) $paginator->perPage();
    $perPageOptions = $perPageOptions ?? \App\Http\Controllers\DashboardController::PER_PAGE_OPTIONS;
    if (! in_array($currentPerPage, $perPageOptions, true)) {
        $perPageOptions[] = $currentPerPage;
        sort($perPageOptions);
    }
    // Opsi A (First-Covering Tier): semua tier < total + 1 tier pertama yang >= total aktif; selebihnya disabled.
    $maxAllowedPerPage = \App\Http\Controllers\DashboardController::maxPerPageOptionForTotal($total, $perPageOptions);

    // Tampilkan halaman pertama, terakhir, dan cur ± 1 dengan elipsis jika lompat
    $pages = [];
    for ($p = 1; $p <= $last; $p++) {
        if ($p === 1 || $p === $last || abs($p - $cur) <= 1) {
            if ($pages !== [] && end($pages) !== $p - 1) {
                $pages[] = '…';
            }
            $pages[] = $p;
        }
    }
  @endphp
  <nav aria-label="Navigasi halaman" class="db-pager">
    <div class="db-pager__meta">
      <span style="font-variant-numeric:tabular-nums;">
        Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $total }} data
      </span>

      <div class="db-pager__size">
        <span>Tampilkan</span>
        <div class="db-pager__pills" role="group" aria-label="Jumlah data per halaman">
          @foreach ($perPageOptions as $opt)
            @php
              $optInt = (int) $opt;
              $isSelected = $currentPerPage === $optInt;
              $isDisabled = $optInt > $maxAllowedPerPage && ! $isSelected;
            @endphp
            <button
              type="button"
              class="db-pager__pill {{ $isSelected ? 'is-active' : '' }}"
              data-per-page="{{ $optInt }}"
              aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
              @if ($isDisabled)
                disabled
                aria-disabled="true"
                title="Tidak tersedia — total data hanya {{ $total }} (sudah tercakup di {{ $maxAllowedPerPage }})"
              @else
                title="Tampilkan {{ $optInt }} data per halaman"
                onclick="if(!this.classList.contains('is-active')){window.changeDashboardPerPage ? window.changeDashboardPerPage({{ $optInt }}) : (function(v){var u=new window.URL(window.location.href);u.searchParams.set('per_page',v);u.searchParams.delete('page');window.location.href=u.toString();})({{ $optInt }});}"
              @endif
            >{{ $optInt }}</button>
          @endforeach
        </div>
      </div>
    </div>

    @if ($paginator->hasPages())
      <div style="display:inline-flex;flex-wrap:wrap;align-items:center;gap:4px;">
        @if ($paginator->onFirstPage())
          <span class="db-btn db-btn--sm" style="opacity:0.45;pointer-events:none;"><x-ui.icon name="chevron-left" size="14" /><span>Sebelumnya</span></span>
        @else
          <a href="{{ $paginator->previousPageUrl() }}" class="db-btn db-btn--sm"><x-ui.icon name="chevron-left" size="14" /><span>Sebelumnya</span></a>
        @endif

        @foreach ($pages as $p)
          @if ($p === '…')
            <span style="padding:0 6px;color:var(--u-faint);">…</span>
          @elseif ($p === $cur)
            <span class="db-btn db-btn--sm db-btn--primary" aria-current="page" style="min-width:30px;justify-content:center;pointer-events:none;font-variant-numeric:tabular-nums;">{{ $p }}</span>
          @else
            <a href="{{ $paginator->url($p) }}" class="db-btn db-btn--sm" style="min-width:30px;justify-content:center;font-variant-numeric:tabular-nums;">{{ $p }}</a>
          @endif
        @endforeach

        @if ($paginator->hasMorePages())
          <a href="{{ $paginator->nextPageUrl() }}" class="db-btn db-btn--sm"><span>Berikutnya</span><x-ui.icon name="chevron-right" size="14" /></a>
        @else
          <span class="db-btn db-btn--sm" style="opacity:0.45;pointer-events:none;"><span>Berikutnya</span><x-ui.icon name="chevron-right" size="14" /></span>
        @endif
      </div>
    @endif
  </nav>
@endif
