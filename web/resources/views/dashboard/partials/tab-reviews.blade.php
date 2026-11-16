<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Evaluasi Dua Arah (Blind Review)</h1>
      <p>Ulasan antara peserta dan pembimbing baru terbuka setelah kedua belah pihak mengirimkan penilaian.</p>
    </div>

    <form action="{{ route('dashboard') }}" method="GET" style="display:flex;align-items:center;gap:8px;">
      <input type="hidden" name="tab" value="reviews">
      <select name="filter_sentiment" onchange="this.form.submit()" class="db-select" style="width:168px;height:32px;font-size:12px;">
        <option value="">Semua Sentimen</option>
        <option value="POSITIVE" {{ request('filter_sentiment') === 'POSITIVE' ? 'selected' : '' }}>Positif</option>
        <option value="NEUTRAL" {{ request('filter_sentiment') === 'NEUTRAL' ? 'selected' : '' }}>Netral</option>
        <option value="NEGATIVE" {{ request('filter_sentiment') === 'NEGATIVE' ? 'selected' : '' }}>Perlu Perhatian</option>
      </select>
    </form>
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
        <div class="db-card" data-searchable-row="{{ $rev->intern?->user?->name }} {{ $rev->mentor?->user?->name }} {{ $rev->ai_sentiment }}">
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

              @if ($rev->ai_sentiment)
                <span class="ui-chip {{ $rev->ai_sentiment === 'POSITIVE' ? 'ui-chip--ok' : ($rev->ai_sentiment === 'NEGATIVE' ? 'ui-chip--warn' : '') }}">
                  {{ $rev->ai_sentiment }}
                </span>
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
                  Skor {{ $rev->rating_overall }} / 10
                </div>
              </div>

              <p style="margin:0;font-size:13px;line-height:1.55;color:var(--u-ink);">
                "{{ $rev->comment_text }}"
              </p>

              @if (!empty($rev->ai_keywords))
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                  @foreach ($rev->ai_keywords as $kw)
                    <span class="ui-chip" style="font-size:11px;">#{{ $kw }}</span>
                  @endforeach
                </div>
              @endif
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
                  @foreach ($mySupervisedInterns as $sup)
                    <option value="{{ $sup->id }}">{{ $sup->user->name }} ({{ $sup->institution?->canonical_name }})</option>
                  @endforeach
                </select>
              </div>
            @endif

            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:8px;">
              <div class="db-field">
                <label class="db-label">{{ $user->isIntern() ? 'Bimbingan' : 'Disiplin' }}</label>
                <select name="score_1" required class="db-select">
                  @for ($i = 10; $i >= 1; $i--)
                    <option value="{{ $i }}">{{ $i }} / 10</option>
                  @endfor
                </select>
              </div>
              <div class="db-field">
                <label class="db-label">{{ $user->isIntern() ? 'Arahan' : 'Komunikasi' }}</label>
                <select name="score_2" required class="db-select">
                  @for ($i = 10; $i >= 1; $i--)
                    <option value="{{ $i }}">{{ $i }} / 10</option>
                  @endfor
                </select>
              </div>
              <div class="db-field">
                <label class="db-label">{{ $user->isIntern() ? 'Fasilitas' : 'Kualitas Proyek' }}</label>
                <select name="score_3" required class="db-select">
                  @for ($i = 10; $i >= 1; $i--)
                    <option value="{{ $i }}">{{ $i }} / 10</option>
                  @endfor
                </select>
              </div>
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
