{{-- Pembimbing BPS (Mentor) — Flat, Coaching-Focused Overview --}}

@if ($user->needsOnboarding())
  @include('dashboard.partials.mentor-onboarding-form')
@endif

<!-- 1. Unified 4-Column Metric Strip -->
<section class="db-stat-strip" aria-label="Ringkasan pembimbingan">
  <div class="db-stat">
    <div class="db-stat__label">Bimbingan Aktif</div>
    <div class="db-stat__val">{{ $activeNow->count() }}</div>
    <div class="db-stat__meta">{{ $upcomingCount }} akan datang · {{ $inactiveCount }} alumni</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">
      <span>Sisa Kuota Saya</span>
      <span class="ui-chip {{ $quotaLeft > 0 ? 'ui-chip--green' : 'ui-chip--orange' }}">{{ $quotaLeft > 0 ? 'Tersedia' : 'Penuh' }}</span>
    </div>
    <div class="db-stat__val">{{ $quotaLeft }} <small>/ {{ $quotaMax }} kursi</small></div>
    <div class="db-bar {{ $quotaLeft === 0 ? 'db-bar--orange' : 'db-bar--green' }}" aria-hidden="true"><span style="width:{{ $quotaPct }}%;"></span></div>
    <div class="db-stat__meta">{{ $current->count() }} terisi ({{ $quotaPct }}%)</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">Perlu Tindakan</div>
    <div class="db-stat__val" @if ($todos->isNotEmpty()) style="color:var(--db-orange-ink);" @endif>{{ $todos->count() }}</div>
    <div class="db-stat__meta">{{ $todos->isEmpty() ? 'Semua evaluasi & proyek beres' : 'Evaluasi / persetujuan proyek' }}</div>
  </div>

  <div class="db-stat">
    <div class="db-stat__label">Skor Bimbingan Saya</div>
    <div class="db-stat__val">{{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} <small>/ 10</small></div>
    <div class="db-stat__meta">Skor peserta {{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} · {{ $unlockedReviews->count() }} ulasan</div>
  </div>
</section>

<!-- 2. Daftar Peserta Bimbingan (Clean Table) + Perlu Ditindaklanjuti -->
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
                $miPct = $mi->stage === 'alumni' ? 100 : ($mi->stage === 'running' ? round(($miDone / $miTotal) * 100) : 0);
                $miTone = match ($mi->stage) {
                    'running' => 'ui-chip--green',
                    'alumni' => 'ui-chip--sky',
                    default => 'ui-chip--orange',
                };
                $miInitials = collect(explode(' ', $mi->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                $needsMentorReview = in_array($mi->stage, ['running', 'alumni'], true) && ! $mi->reviews->contains('direction', 'MENTOR_TO_INTERN');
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
                  <div class="db-bar {{ $mi->stage === 'running' ? 'db-bar--ok' : '' }}"><span style="width:{{ $miPct }}%;"></span></div>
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
        <div style="padding:18px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
</div>

<!-- 3. Kalender Jadwal Bimbingan -->
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Bimbingan',
    'calSub' => 'Jadwal peserta di bawah pembimbingan Anda.',
])

<!-- 4. Evaluasi, Institusi & Aktivitas -->
<div class="db-grid-3">
  <div class="db-card">
    <div class="db-card__head">
      <h2 class="db-card__title">Skor Evaluasi</h2>
      <span style="font-size:12px;color:var(--u-faint);font-family:var(--font-mono);">{{ $unlockedReviews->count() }} ulasan</span>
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
      <h2 class="db-card__title">Asal Institusi &amp; Jalur</h2>
      <span style="font-size:12px;color:var(--u-faint);font-family:var(--font-mono);">{{ $summaryInterns->count() }} peserta</span>
    </div>
    <div class="db-card__body" style="display:grid;gap:14px;">
      <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:10px;padding-bottom:12px;border-bottom:1px solid var(--u-line-soft);">
        <div>
          <div style="font-size:11.5px;color:var(--u-faint);display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-green);display:inline-block;"></i>Magang Mandiri</div>
          <div style="font-size:18px;font-weight:700;font-family:var(--font-mono);color:var(--p-heading);margin-top:2px;">{{ $kampusCount }} <small style="font-size:11.5px;font-weight:400;color:var(--u-faint);">({{ $kampusPct }}%)</small></div>
        </div>
        <div>
          <div style="font-size:11.5px;color:var(--u-faint);display:inline-flex;align-items:center;gap:6px;"><i style="width:7px;height:7px;border-radius:2px;background:var(--bps-orange);display:inline-block;"></i>Pemagangan Nasional</div>
          <div style="font-size:18px;font-weight:700;font-family:var(--font-mono);color:var(--p-heading);margin-top:2px;">{{ $kemnakerCount }} <small style="font-size:11.5px;font-weight:400;color:var(--u-faint);">({{ $kemnakerPct }}%)</small></div>
        </div>
      </div>

      @php $instDist = $distributions['Asal Institusi'][1]; @endphp
      <div style="display:grid;gap:10px;">
        @forelse ($instDist->take(5) as $distName => $distCount)
          <div style="min-width:0;">
            <div style="display:flex;align-items:baseline;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:10px;min-width:0;">
              <span style="min-width:0;flex:1;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $distName }}">{{ $distName }}</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);flex-shrink:0;">{{ $distCount }}</span>
            </div>
            <div class="db-bar db-bar--sky"><span style="width:{{ round($distCount / max(1, $instDist->max()) * 100) }}%;"></span></div>
          </div>
        @empty
          <div style="font-size:13px;color:var(--u-muted);">Belum ada data institusi.</div>
        @endforelse
      </div>
    </div>
  </div>

  <div class="db-card">
    <div class="db-card__head">
      <h2 class="db-card__title">Aktivitas Terbaru</h2>
    </div>
    <div>
      @forelse ($feed->take(6) as [$feedAt, $feedText])
        <div class="db-feed__row">
          <span>{{ $feedText }}</span>
          <time datetime="{{ $feedAt->toIso8601String() }}" title="{{ $feedAt->format('d M Y H:i') }}" class="db-feed__time">{{ $feedAt->diffForHumans() }}</time>
        </div>
      @empty
        <div style="padding:18px;font-size:13px;color:var(--u-muted);">Belum ada aktivitas.</div>
      @endforelse
    </div>
  </div>
</div>
