@php
  // Evaluasi hanya setelah magang dimulai, dan satu kali per arah
  $started = fn ($i) => $i->start_date?->lte(today()) ?? false;
  $reviewable = $mySupervisedInterns->filter(fn ($i) => $started($i) && ! $i->reviews->contains('direction', 'MENTOR_TO_INTERN'))->values();
  $meIntern = $user->internProfile;
  [$canReview, $reviewBlocked] = match (true) {
      $user->isMentor() => [$reviewable->isNotEmpty(), 'Semua peserta bimbingan yang sudah mulai magang telah Anda evaluasi.'],
      $isLockedIntern => [false, 'Masa magang Anda telah selesai. Akun dalam mode baca (arsip) dan tidak dapat mengirim atau mengubah evaluasi.'],
      ! $meIntern || ! $started($meIntern) => [false, 'Evaluasi bisa diisi setelah magang Anda dimulai.'],
      ! $meIntern->mentor_id => [false, 'Pembimbing Anda belum ditetapkan.'],
      $meIntern->reviews->contains('direction', 'INTERN_TO_MENTOR') => [false, 'Anda sudah mengirim evaluasi untuk pembimbing Anda. Isinya terbuka setelah pembimbing juga mengisi.'],
      default => [true, ''],
  };
@endphp
<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Evaluasi Dua Arah (Blind Review)</h1>
    <label class="db-local-search" aria-label="Saring evaluasi">
      <svg class="ic ic-svg ic-16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
      <input type="search" data-tab-search="reviews" placeholder="Saring nama peserta atau pembimbing..." autocomplete="off">
    </label>
  </div>

  <div class="db-grid-split">
    <!-- Left: Visible Reviews Feed -->
    <div style="display:grid;gap:12px;">
      @forelse ($visibleReviews as $rev)
        @php
          $pairCount = (int) ($pairCounts[$rev->intern_id] ?? 0);
          $isAuthor = ($user->isIntern() && $rev->direction === 'INTERN_TO_MENTOR' && $user->internProfile?->id === $rev->intern_id)
              || ($user->isMentor() && $rev->direction === 'MENTOR_TO_INTERN' && $user->mentorProfile?->id === $rev->mentor_id);
          $canReadContent = $rev->isUnlockedFor($user, $pairCount) || $isAuthor;
        @endphp
        <div class="db-card" data-searchable-row="{{ $rev->intern?->user?->name }} {{ $rev->mentor?->user?->name }}">
          <div class="db-card__head">
            <div style="display:flex;align-items:center;gap:10px;">
              <span class="ui-chip">
                {{ $rev->direction === 'MENTOR_TO_INTERN' ? 'Pembimbing → Peserta' : 'Peserta → Pembimbing' }}
              </span>
              <span style="font-size:13px;font-weight:500;">
                {{ $rev->intern?->user?->name }}
                <span style="color:var(--u-muted);font-weight:400;">· Fungsi {{ $rev->mentor?->bps_division }}</span>
              </span>
            </div>

            <div style="display:flex;align-items:center;gap:8px;">
              @if ($pairCount >= 2)
                <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Terbuka (2/2)</span>
              @else
                <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Terkunci (1/2)</span>
              @endif

            </div>
          </div>

          <div class="db-card__body" style="display:grid;gap:12px;">
            @if ($canReadContent)
              <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                  @foreach (($rev->rubric_scores ?? []) as $k => $v)
                    <span class="ui-chip" style="text-transform:capitalize;">{{ str_replace('_', ' ', $k) }}: {{ $v }}/10</span>
                  @endforeach
                </div>
                <div style="font-family:var(--font-mono);font-size:13px;font-weight:600;">
                  Skor {{ $rev->score_overall }} / 10
                </div>
              </div>

              <p style="margin:0;font-size:13px;line-height:1.55;color:var(--u-ink);">
                "{{ $rev->comment_text }}"
              </p>

            @else
              <div style="padding:12px;border-radius:8px;background:var(--u-fill);font-size:12px;color:var(--u-muted);">
                Ulasan ini masih disegel oleh sistem Blind Review hingga kedua belah pihak menyelesaikan evaluasi.
              </div>
            @endif
          </div>
        </div>
      @empty
        <div class="db-card">
          <div class="db-card__body" style="text-align:center;padding:32px;color:var(--u-muted);">
            Belum ada evaluasi yang tercatat pada cakupan akun Anda.
          </div>
        </div>
      @endforelse
      @if ($visibleReviews instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $visibleReviews->total() > 0)
        <div class="db-card" style="overflow:hidden;">
          @include('dashboard.partials.pager', ['paginator' => $visibleReviews])
        </div>
      @endif
    </div>

    <!-- Right: Submit Review Form (for Intern or Mentor) -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Kirim Evaluasi Baru</h2>
          <div class="db-card__sub">1 akun hanya dapat mengirim 1 evaluasi per periode</div>
        </div>
      </div>
      <div class="db-card__body">
        @if ($user->isSuperAdmin())
          <div style="font-size:13px;color:var(--u-muted);line-height:1.55;">
            Sebagai <strong>Super Admin</strong>, Anda memiliki akses audit penuh terhadap seluruh evaluasi peserta dan pembimbing BPS tanpa pembatasan Blind Review.
          </div>
        @elseif (! $canReview)
          <div style="font-size:13px;color:var(--u-muted);line-height:1.55;">{{ $reviewBlocked }}</div>
        @else
          <form action="{{ route('dashboard.reviews.store') }}" method="POST" style="display:grid;gap:14px;">
            @csrf
            @if ($user->isIntern())
              <input type="hidden" name="intern_id" value="{{ $user->internProfile?->id }}">
              <div class="db-field">
                <label class="db-label">Pembimbing yang Dinilai</label>
                <input type="text" disabled value="{{ $user->internProfile?->mentor?->user?->name ?? 'Belum ditetapkan' }} (Fungsi {{ $user->internProfile?->mentor?->bps_division ?? '-' }})" class="db-input" style="background:var(--u-fill);">
              </div>
            @else
              <div class="db-field">
                <label class="db-label">Pilih Peserta Bimbingan Anda</label>
                <select name="intern_id" required class="db-select">
                  @foreach ($reviewable as $sup)
                    <option value="{{ $sup->id }}">{{ $sup->user->name }} ({{ $sup->institution?->canonical_name }})</option>
                  @endforeach
                </select>
              </div>
            @endif

            @php
              $rubricFields = $user->isIntern()
                  ? ['score_1' => 'Bimbingan', 'score_2' => 'Arahan', 'score_3' => 'Fasilitas']
                  : ['score_1' => 'Disiplin', 'score_2' => 'Komunikasi', 'score_3' => 'Kualitas Proyek'];
            @endphp
            <div style="display:grid;gap:12px;">
              @foreach ($rubricFields as $fieldName => $fieldLabel)
                <fieldset class="db-field" style="border:0;padding:0;margin:0;">
                  <legend class="db-label" style="margin-bottom:5px;">{{ $fieldLabel }} <span style="font-weight:400;color:var(--u-muted);">(skala 1–10)</span></legend>
                  <div class="db-score-scale">
                    @for ($i = 1; $i <= 10; $i++)
                      <label>
                        <input type="radio" name="{{ $fieldName }}" value="{{ $i }}" @checked((int) old($fieldName, 9) === $i) required>
                        <span>{{ $i }}</span>
                      </label>
                    @endfor
                  </div>
                </fieldset>
              @endforeach
            </div>

            <div class="db-field">
              <label class="db-label">Ulasan Evaluasi</label>
              <textarea
                name="comment_text"
                rows="4"
                required
                minlength="10"
                placeholder="Tuliskan evaluasi objektif minimal 10 karakter..."
                class="db-textarea"
              ></textarea>
            </div>

            <button type="submit" class="db-btn db-btn--primary" style="width:100%;">Kirim Evaluasi</button>
          </form>
        @endif
      </div>
    </div>
  </div>
</div>
