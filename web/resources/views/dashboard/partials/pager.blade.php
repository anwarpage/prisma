@if ($paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0)
  @php
    $cur = $paginator->currentPage();
    $last = $paginator->lastPage();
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
  <nav aria-label="Navigasi halaman" style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:12px 16px;border-top:1px solid var(--u-line-soft);background:var(--u-fill);font-size:12.5px;color:var(--u-muted);">
    <span style="font-variant-numeric:tabular-nums;">
      Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} data
    </span>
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
