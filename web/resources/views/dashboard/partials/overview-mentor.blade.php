{{-- Pembimbing BPS (Mentor) — Coaching-Focused Overview --}}

@if ($user->needsOnboarding())
  @include('dashboard.partials.mentor-onboarding-form')
@endif

<!-- 1. 4 Metric Cards (Separate Surface Cards + Info Popovers) -->
@if ($showOverviewKpis)
<section class="db-metrics" aria-label="Ringkasan pembimbingan">
  <div class="db-metric">
    <div class="db-metric__label">
      <span>Bimbingan Aktif</span>
      <button type="button" class="db-info-tip" aria-label="Info Bimbingan Aktif" data-tip="Jumlah peserta yang sedang aktif Anda bimbing hari ini.">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $activeNow->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Total Bimbingan</span>
      <button type="button" class="db-info-tip" aria-label="Info Total Bimbingan" data-tip="Gabungan {{ $activeNow->count() }} bimbingan aktif dan {{ $alumniCount }} alumni.">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $summaryInterns->count() }}</div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Indeks Peserta</span>
      <button type="button" class="db-info-tip" aria-label="Info Indeks Peserta" data-tip="Rata-rata evaluasi bulanan Anda ke peserta bimbingan ({{ $scores['MENTOR_TO_INTERN']['n'] }} penilaian, skala SB=4 s.d. K=1).">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 4{{ $scores['MENTOR_TO_INTERN']['grade'] ? ' · ' . $scores['MENTOR_TO_INTERN']['grade'] : '' }}</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['MENTOR_TO_INTERN']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['MENTOR_TO_INTERN']['avg']) }}%;"></span></div>
  </div>

  <div class="db-metric">
    <div class="db-metric__label">
      <span>Indeks Pembimbing</span>
      <button type="button" class="db-info-tip" aria-label="Info Indeks Pembimbing" data-tip="Rata-rata umpan balik akhir peserta yang sudah terbuka setelah magang selesai ({{ $scores['INTERN_TO_MENTOR']['n'] }} ulasan).">
        <x-ui.icon name="info" size="14" />
      </button>
    </div>
    <div class="db-metric__val">{{ $fmtScore($scores['INTERN_TO_MENTOR']['avg']) }} <small>/ 4{{ $scores['INTERN_TO_MENTOR']['grade'] ? ' · ' . $scores['INTERN_TO_MENTOR']['grade'] : '' }}</small></div>
    <div class="db-bar db-metric__bar {{ $scoreTone($scores['INTERN_TO_MENTOR']['avg']) }}" aria-hidden="true"><span style="width:{{ $scorePct($scores['INTERN_TO_MENTOR']['avg']) }}%;"></span></div>
  </div>
</section>
@endif

<!-- 2. Kalender Jadwal Bimbingan -->
@if ($showOverviewCalendar)
@include('dashboard.partials.overview-calendar', [
    'calTitle' => 'Kalender Jadwal Bimbingan',
    'calIsMentor' => true,
])
@endif

{{-- 3. Daftar Peserta Bimbingan (+ Perlu Ditindaklanjuti bila toggle aktif) --}}
<div class="{{ $showOverviewTodos ? 'db-bento-main' : '' }}">
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Peserta Bimbingan Saya</h2>
        <div class="db-card__sub">Fungsi {{ $user->mentorProfile?->division_name ?? 'BPS' }} · {{ $summaryInterns->count() }} peserta</div>
      </div>
      @if ($user->mentorProfile)
        <a href="{{ route('dashboard.mentors.show', $user->mentorProfile) }}" class="db-btn db-btn--sm">Profil &amp; Riwayat Bimbingan</a>
      @endif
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
                $miEvalSum = $evaluationSummaries->get($mi->id);
                $miNextDue = $miEvalSum['next_due'] ?? null;
              @endphp
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                    @if ($mi->photo_url)
                      <img src="{{ $mi->photo_url }}" alt="{{ $mi->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" style="width:36px;height:40px;border-radius:8px;object-fit:cover;object-position:50% 18%;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                    @else
                      <span class="ui-avatar" style="width:34px;height:34px;font-size:12px;border-radius:8px;flex-shrink:0;">{{ $miInitials }}</span>
                    @endif
                    <div style="min-width:0;">
                      <a href="{{ route('dashboard.interns.show', $mi) }}" style="font-weight:600;color:var(--p-accent);text-decoration:none;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;">{{ $mi->user->name }}</a>
                      <div style="font-size:12px;color:var(--u-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $mi->institution?->canonical_name ?? '-' }}</div>
                    </div>
                  </div>
                </td>
                <td style="width:96px;">
                  <div style="font-size:11.5px;font-weight:500;font-variant-numeric:tabular-nums;color:var(--u-muted);margin-bottom:4px;">{{ $miPct }}%</div>
                  <div class="db-bar {{ $mi->stage === 'active' ? 'db-bar--ok' : '' }}"><span style="width:{{ $miPct }}%;"></span></div>
                </td>
                <td>
                  <span class="ui-chip {{ $miTone }}">{{ \App\Models\InternProfile::STAGES[$mi->stage] ?? $mi->status }}</span>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <a href="{{ route('dashboard.interns.show', $mi) }}" class="db-btn db-btn--sm">Detail</a>
                  @if ($miNextDue)
                    <a href="{{ route('dashboard.interns.show', ['intern' => $mi, 'section' => 'evaluations', 'period' => $miNextDue['period_number']]) }}" class="db-btn db-btn--primary db-btn--sm">Nilai {{ $miNextDue['label'] }}</a>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  @if ($showOverviewTodos)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Perlu Ditindaklanjuti</h2>
        <div class="db-card__sub">Prioritas pembimbingan Anda</div>
      </div>
      <div style="display:flex;align-items:center;gap:6px;">
        <span class="ui-chip {{ $todos->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">{{ $todos->isEmpty() ? 'Beres' : $todos->count() . ' hal' }}</span>
        <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'todos']) }}" class="db-btn db-btn--ghost db-btn--sm"><span>Semua</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
      </div>
    </div>
    <div>
      @forelse ($todos as $todo)
        <div class="db-todo-row">
          <span class="db-todo-row__text">
            <span class="db-todo-row__dot" aria-hidden="true"></span>
            <span>{{ $todo['text'] }}</span>
          </span>
          @if ($todo['tab'])
            <button type="button" class="db-btn db-btn--ghost db-btn--sm" onclick="switchTab('{{ $todo['tab'] }}', '{{ $todo['label'] }}')">Buka</button>
          @endif
        </div>
      @empty
        <div style="padding:20px;font-size:13px;color:var(--u-muted);">Tidak ada yang perlu ditindaklanjuti saat ini.</div>
      @endforelse
    </div>
  </div>
  @endif
</div>

{{-- 4. Ringkasan Evaluasi & Aktivitas Bimbingan (disembunyikan sementara via toggle) --}}
@if ($showOverviewTrackAndScores || $showOverviewActivities)
<div class="{{ ($showOverviewTrackAndScores && $showOverviewActivities) ? 'db-grid-2' : '' }}" style="{{ ($showOverviewTrackAndScores && $showOverviewActivities) ? '' : 'display:grid;gap:20px;' }}">
  @if ($showOverviewTrackAndScores)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Indeks Evaluasi</h2>
        <div class="db-card__sub">Skala SB (4) · B (3) · C (2) · K (1)</div>
      </div>
      <span style="font-size:12px;color:var(--u-muted);font-variant-numeric:tabular-nums;">{{ $totalUnlockedEvaluations }} evaluasi</span>
    </div>
    <div class="db-card__body" style="display:grid;gap:14px;">
      @foreach ($scores as $group)
        <div style="display:grid;gap:7px;">
          <div style="display:flex;justify-content:space-between;font-size:12.5px;font-weight:600;">
            <span>{{ $group['label'] }}</span>
            <span style="font-variant-numeric:tabular-nums;">{{ $fmtScore($group['avg']) }} / 4.00{{ $group['grade'] ? ' · ' . $group['grade'] : '' }}</span>
          </div>
          @forelse ($group['aspects'] as $aspect => $avg)
            <div>
              <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:3px;color:var(--u-muted);">
                <span>{{ $aspect }}</span>
                <span style="font-variant-numeric:tabular-nums;">{{ \App\Support\EvaluationScale::gradeFromAverage($avg) }} ({{ number_format($avg, 2) }})</span>
              </div>
              <div class="db-bar {{ $scoreTone($avg) }}"><span style="width:{{ $scorePct($avg) }}%;"></span></div>
            </div>
          @empty
            <div style="font-size:12px;color:var(--u-faint);">Belum ada skor yang terbuka.</div>
          @endforelse
        </div>
      @endforeach
    </div>
  </div>
  @endif

  @if ($showOverviewActivities)
  <div class="db-card">
    <div class="db-card__head">
      <div>
        <h2 class="db-card__title">Aktivitas Terbaru</h2>
        <div class="db-card__sub">Pembaruan dari peserta bimbingan Anda</div>
      </div>
      <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--ghost db-btn--sm"><span>Lihat Semua</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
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
  @endif
</div>
@endif
