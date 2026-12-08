{{-- Pembimbing BPS (Mentor) — Coaching-Focused Overview --}}

@if ($user->needsOnboarding())
  @include('dashboard.partials.mentor-onboarding-form')
@endif

<!-- 1. 4 Metric Cards (Separate Surface Cards + Info Popovers) -->
<section class="db-metrics" aria-label="Ringkasan pembimbingan">
  <div class="db-metric">
    <div class="db-metric__label">
      <span>Bimbingan Aktif</span>
      <button type="button" class="db-info-tip" aria-label="Info Bimbingan Aktif" data-tip="Jumlah peserta yang sedang aktif Anda bimbing hari ini.">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $activeNow->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Total Bimbingan</span>
      <button type="button" class="db-info-tip" aria-label="Info Total Bimbingan" data-tip="Gabungan {{ $activeNow->count() }} bimbingan aktif dan {{ $alumniCount }} alumni.">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Skor Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Skor Peserta" data-tip="Rata-rata penilaian Anda ke peserta bimbingan ({{ $scores['MENTOR_TO_INTERN']['n'] }} ulasan terbuka, skala 1–10).">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 10</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['MENTOR_TO_INTERN']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['MENTOR_TO_INTERN']['avg']) }}%;"></span></div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Skor Pembimbing</span>
      <button type="button" class="db-info-tip" aria-label="Info Skor Pembimbing" data-tip="Rata-rata penilaian peserta terhadap pembimbingan Anda ({{ $scores['INTERN_TO_MENTOR']['n'] }} ulasan terbuka, skala 1–10).">
        <svg class="ic ic-svg ic-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} <small>/ 10</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['INTERN_TO_MENTOR']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['INTERN_TO_MENTOR']['avg']) }}%;"></span></div>
  </div>
</section>

<!-- 2. Kalender Jadwal Bimbingan -->
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Bimbingan',
    'calIsMentor' => true,
])

<!-- 3. Daftar Peserta Bimbingan + Perlu Ditindaklanjuti -->
<div class="db-bento-main">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Peserta Bimbingan Saya</h2>
        <div class="db-card__sub">Fungsi {{ $user->mentorProfile?->bps_division ?? 'BPS' }} · {{ $summaryInterns->count() }} peserta</div>
      </div>
    </div>

    @if ($summaryInterns->isEmpty())
      <div class="db-empty">Belum ada peserta magang di bawah pembimbingan Anda saat ini.</div>
    @else
      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th>Peserta</th>
              <th>Progres</th>
              <th>Status</th>
              <th style="text-align:right;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($summaryInterns as $mi)
              @php
                $miTotal = ($mi->start_date && $mi->end_date) ? max(1, $days($mi->start_date, $mi->end_date) + 1) : 1;
                $miDone = ($mi->start_date && $mi->end_date) ? max(0, min($miTotal, $days($mi->start_date, $today) + 1)) : 0;
                $miPct = $mi->stage === 'alumni' ? 100 : round(($miDone / $miTotal) * 100);
                $miTone = $mi->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky';
                $miInitials = collect(explode(' ', $mi->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                $needsMentorReview = ! $mi->reviews->contains('direction', 'MENTOR_TO_INTERN');
              @endphp
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                    @if ($mi->photo_url)
                      <img src="{{ $mi->photo_url }}" alt="{{ $mi->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" style="width:34px;height:34px;border-radius:8px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                    @else
                      <span class="ui-avatar" style="width:34px;height:34px;font-size:12px;border-radius:8px;flex-shrink:0;">{{ $miInitials }}</span>
                    @endif
                    <div style="min-width:0;">
                      <div style="font-weight:600;color:var(--u-ink);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $mi->user->name }}</div>
                      <div style="font-size:12px;color:var(--u-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $mi->institution?->canonical_name ?? '-' }}</div>
                    </div>
                  </div>
                </td>
                <td style="width:96px;">
                  <div style="font-size:11.5px;font-family:var(--font-mono);color:var(--u-muted);margin-bottom:4px;">{{ $miPct }}%</div>
                  <div class="db-bar {{ $mi->stage === 'active' ? 'db-bar--ok' : '' }}"><span style="width:{{ $miPct }}%;"></span></div>
                </td>
                <td>
                  <span class="ui-chip {{ $miTone }}">{{ \App\Models\InternProfile::STAGES[$mi->stage] ?? $mi->status }}</span>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <button type="button" class="db-btn db-btn--sm" onclick="openInternDetailModal({{ Js::from($mi->detailPayload('overview', true)) }})">Biodata</button>
                  @if ($needsMentorReview)
                    <button type="button" class="db-btn db-btn--primary db-btn--sm" onclick="switchTab('reviews', 'Evaluasi')">Nilai</button>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
        <div class="db-card__sub">Prioritas pembimbingan Anda</div>
      </div>
      <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
    </div>
    <div>
      @forelse ($todos as $todo)
        <div class="db-todo-row">
          <span class="db-todo-row__text">
            <span class="db-todo-row__dot" aria-hidden="true"></span>
            <span>{{ $todo['text'] }}</span>
          </span>
          @if ($todo['tab'])
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka &rarr;</button>
          @endif
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
</div>

<!-- 4. Ringkasan Evaluasi & Aktivitas Bimbingan -->
<div class="db-grid-2">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Skor Evaluasi</h2>
        <div class="db-card__sub">Skala 1–10 dari evaluasi yang sudah terbuka</div>
      </div>
      <span style="font-size:12px;color:var(--u-muted);font-family:var(--font-mono);">{{ $unlockedReviews->count() }} ulasan</span>
    </div>
    <div class="db-card__body" style="display:grid;gap:14px;">
      @foreach ($scores as $group)
        <div style="display:grid;gap:7px;">
          <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:600;">
            <span>{{ $group['label'] }}</span>
            <span style="font-family:var(--font-mono);">{{ $fmtScore($group['avg']) }} / 10</span>
          </div>
          @forelse ($group['aspects'] as $aspect => $avg)
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;color:var(--u-muted);">
                <span style="text-transform:capitalize;">{{ str_replace('_', ' ', $aspect) }}</span>
                <span style="font-family:var(--font-mono);">{{ number_format($avg, 1) }}</span>
              </div>
              <div class="db-bar"><span style="width:{{ round($avg * 10) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:12px;color:var(--u-faint);">Belum ada skor yang terbuka.</div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Aktivitas Terbaru</h2>
        <div class="db-card__sub">Pembaruan dari peserta bimbingan Anda</div>
      </div>
    </div>
    <div>
      @forelse ($feed->take(6) as [$feedAt, $feedText])
        <div class="db-feed__row">
          <span>{{ $feedText }}</span>
          <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" class="db-feed__time">{{ $feedAt->diffForHumans() }}</time>
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
      @endforelse
    </div>
  </div>
</div>
