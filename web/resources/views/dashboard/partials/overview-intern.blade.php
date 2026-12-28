{{-- Peserta Magang (Intern) — Focused Personal Workspace --}}

@if ($me)
  @if ($user->needsOnboarding())
    @php
      $completedStepsCount = collect($steps)->where('state', 'done')->count();
      $totalStepsCount = count($steps);
    @endphp
    <div class="db-bento-main">
      <div>
        @include('dashboard.partials.onboarding-form')
      </div>
      <aside class="db-card" aria-label="Tahapan perjalanan magang Anda">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Tahapan Magang Anda</h2>
            <div class="db-card__sub">{{ $completedStepsCount }} dari {{ $totalStepsCount }} tahap selesai</div>
          </div>
          <span class="ui-chip ui-chip--sky">{{ $totalStepsCount > 0 ? round(($completedStepsCount / $totalStepsCount) * 100) : 0 }}%</span>
        </div>
        <div class="db-card__body">
          <ol class="db-timeline" aria-label="Alur tahapan magang Anda">
            @foreach ($steps as $n => $step)
              <li class="db-timeline__item" data-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                <span class="db-timeline__dot" aria-hidden="true">
                  @if ($step['state'] === 'done')
                    <x-ui.icon name="check" size="12" />
                  @else
                    {{ $n + 1 }}
                  @endif
                </span>
                <div class="db-timeline__content">
                  <div class="db-timeline__head">
                    <span class="db-timeline__title">{{ $step['title'] }}</span>
                    <span class="db-timeline__badge">{{ $step['badge'] }}</span>
                  </div>
                  <p class="db-timeline__desc">{{ $step['desc'] }}</p>
                </div>
              </li>
            @endforeach
          </ol>
        </div>
      </aside>
    </div>
  @else
    @php
      $hasDates = (bool) ($me->start_date && $me->end_date);
      $totalDays = $hasDates ? max(1, $days($me->start_date, $me->end_date) + 1) : 0;
      $dayNo = $hasDates ? max(0, min($totalDays, $days($me->start_date, $today) + 1)) : 0;
      $daysLeft = $hasDates ? max(0, min($totalDays, $days($today, $me->end_date))) : 0;
      $progPct = $totalDays > 0 ? (int) round(($dayNo / $totalDays) * 100) : 0;
      $mentor = $me->mentor;
      $mentorInitials = $mentor ? collect(explode(' ', $mentor->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') : 'P';
      $mentorWa = $mentor?->user?->phone ? 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D+/', '', $mentor->user->phone)) : null;
      $completedStepsCount = collect($steps)->where('state', 'done')->count();
      $totalStepsCount = count($steps);
      $stepsPct = $totalStepsCount > 0 ? (int) round(($completedStepsCount / $totalStepsCount) * 100) : 0;
    @endphp

    <!-- 1. Kartu Hero Progres Masa Magang -->
    <section class="db-journey" id="internJourneyCard" aria-label="Ringkasan progres magang Anda">
      <div class="db-journey__hero">
        <div style="min-width:0;">
          <div class="db-journey__title-row">
            <span class="ui-chip {{ $me->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky' }}">
              <span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$me->stage] }}
            </span>
            <span class="ui-chip {{ $me->admission_track === 'MAGANGHUB_KEMNAKER' ? 'ui-chip--orange' : 'ui-chip--green' }}">
              {{ $me->track_label }}
            </span>
          </div>

          <div class="db-journey__headline">
            @if ($hasDates)
              Hari ke-{{ $dayNo }} <small>dari {{ $totalDays }} hari ({{ $progPct }}%)</small>
            @else
              Periode belum ditetapkan
            @endif
          </div>

          <div class="db-bar {{ $me->stage === 'alumni' ? 'db-bar--ok' : '' }}" style="margin-top:10px;height:8px;" role="progressbar" aria-label="Progres magang" aria-valuemin="0" aria-valuemax="{{ max(1, $totalDays) }}" aria-valuenow="{{ $dayNo }}">
            <span style="width:{{ $progPct }}%;"></span>
          </div>

          <div class="db-journey__dates">
            <span>Mulai {{ $me->start_date?->format('d M Y') ?? '-' }}</span>
            <span>Berakhir {{ $me->end_date?->format('d M Y') ?? '-' }}</span>
          </div>
        </div>

        <div class="db-journey__kpis">
          <div class="db-journey__kpi">
            <span>Sisa Waktu</span>
            <strong>{{ $daysLeft }} <small>hari</small></strong>
          </div>
          <div class="db-journey__kpi">
            <span>Indeks Evaluasi</span>
            <strong>{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 4{{ $scores['MENTOR_TO_INTERN']['grade'] ? ' · ' . $scores['MENTOR_TO_INTERN']['grade'] : '' }}</small></strong>
          </div>
        </div>
      </div>
    </section>

    {{-- 2. Bento Utama: Kiri (Penempatan & Dokumen + Pembimbing BPS) | Kanan (Vertical Timeline Tahapan Magang) --}}
    <div class="db-bento-main">
      <div style="display:grid;gap:20px;align-content:start;">
        @if ($showOverviewTodos)
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Tugas &amp; Prioritas Saya</h2>
              <div class="db-card__sub">Hal yang perlu Anda selesaikan selama magang</div>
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

        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Penempatan &amp; Dokumen Saya</h2>
              <div class="db-card__sub">{{ $me->institution?->canonical_name }} · {{ $me->major?->canonical_name }}</div>
            </div>
            <button type="button" onclick="switchTab('profile', 'Akun Saya')" class="db-btn db-btn--sm">Kelola di Akun Saya</button>
          </div>
          <div class="db-card__body" style="display:grid;gap:14px;">
            <dl class="db-kv">
              <div>
                <dt>NIM / NISN</dt>
                <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $me->nim_nisn ?: '-' }}</dd>
              </div>
              <div>
                <dt>Periode Magang</dt>
                <dd style="font-variant-numeric:tabular-nums;">{{ $me->start_date?->format('d M Y') ?? '-' }} – {{ $me->end_date?->format('d M Y') ?? '-' }}</dd>
              </div>
              <div>
                <dt>Jalur Masuk</dt>
                <dd style="margin-top:2px;">
                  <span class="ui-chip {{ $me->admission_track === 'MAGANGHUB_KEMNAKER' ? 'ui-chip--orange' : 'ui-chip--green' }}">
                    <span class="ui-dot"></span>{{ $me->track_label }}
                  </span>
                </dd>
              </div>
              <div>
                <dt>Semester</dt>
                <dd>{{ $me->semester ? 'Semester ' . $me->semester : '-' }}</dd>
              </div>
            </dl>

            <div style="border-top:1px solid var(--u-line-soft);padding-top:12px;display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              @if ($me->cv_file_path)
                <button
                  type="button"
                  onclick="openPdfPreview({{ Js::from(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $me->id])) }}, {{ Js::from('CV — ' . $user->name) }}, {{ Js::from(route('dashboard.archives.download', ['type' => 'cv', 'id' => $me->id])) }})"
                  class="db-btn db-btn--sm"
                >Preview CV PDF</button>
              @endif
              @foreach ($me->letters as $l)
                @php $lTypeLabel = \App\Models\InternshipLetter::TYPES[$l->type] ?? $l->type; @endphp
                @if ($l->hasLocalFile())
                  <button
                    type="button"
                    onclick="openPdfPreview({{ Js::from(route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id])) }}, {{ Js::from($lTypeLabel) }}, {{ Js::from(route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id])) }})"
                    class="db-btn db-btn--sm"
                  >{{ $lTypeLabel }}</button>
                @elseif ($l->hasExternalUrl())
                  <a href="{{ $l->external_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm"><span>{{ $lTypeLabel }} (Drive)</span><x-ui.icon name="external-link" size="14" /></a>
                @endif
              @endforeach
              @if (! $me->cv_file_path && $me->letters->isEmpty())
                <span style="font-size:12.5px;color:var(--u-faint);">Belum ada dokumen yang diunggah.</span>
              @endif
            </div>
          </div>
        </div>

        <!-- Pembimbing BPS -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Pembimbing BPS</h2>
              <div class="db-card__sub">{{ $mentor ? 'Fungsi ' . $mentor->bps_division : 'Penempatan pembimbing' }}</div>
            </div>
            @if ($mentor)
              <button type="button" onclick="openMentorDetailModal({{ Js::from($mentor->detailPayload()) }})" class="db-btn db-btn--sm">Profil</button>
            @endif
          </div>
          <div class="db-card__body">
            @if ($mentor)
              <div style="display:grid;gap:14px;">
                <div style="display:flex;align-items:center;gap:12px;">
                  @if ($mentor->user?->photo_url)
                    <img src="{{ $mentor->user->photo_url }}" alt="{{ $mentor->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" style="width:48px;height:48px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                  @else
                    <span class="ui-avatar" style="width:48px;height:48px;font-size:15px;border-radius:10px;flex-shrink:0;">{{ $mentorInitials }}</span>
                  @endif
                  <div style="min-width:0;">
                    <div style="font-size:14.5px;font-weight:600;color:var(--u-ink);">{{ $mentor->user->name }}</div>
                    <div style="font-size:12.5px;color:var(--u-muted);margin-top:2px;">{{ $mentor->position ?: 'Pembimbing Fungsi ' . $mentor->bps_division }}</div>
                  </div>
                </div>

                <dl class="db-kv" style="border-top:1px solid var(--u-line-soft);padding-top:12px;">
                  <div>
                    <dt>NIP</dt>
                    <dd style="font-family:var(--font-mono);font-size:12px;">{{ $mentor->nip ?: '-' }}</dd>
                  </div>
                  <div>
                    <dt>WhatsApp</dt>
                    <dd style="font-family:var(--font-mono);font-size:12px;">{{ $mentor->user?->phone ?: 'Belum diisi' }}</dd>
                  </div>
                  <div style="grid-column:1/-1;">
                    <dt>Pendidikan Terakhir</dt>
                    <dd>{{ $mentor->last_education ?: 'Belum diisi' }}</dd>
                  </div>
                </dl>

                @if ($mentorWa)
                  <div>
                    <a href="{{ $mentorWa }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--primary db-btn--sm">Chat WhatsApp</a>
                  </div>
                @endif
              </div>
            @else
              <div style="font-size:13px;color:var(--u-muted);">Pembimbing belum ditetapkan oleh pengelola magang BPS.</div>
            @endif
          </div>
        </div>
      </div>

      <div style="display:grid;gap:20px;align-content:start;">
        <!-- Kartu Kanan: Vertical Timeline Tahapan & Progres Magang -->
        <aside class="db-card" id="internTimelineCard" aria-label="Tahapan dan progres magang Anda">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Tahapan Magang Anda</h2>
              <div class="db-card__sub">{{ $completedStepsCount }} dari {{ $totalStepsCount }} tahap terpenuhi</div>
            </div>
            <span class="ui-chip {{ $completedStepsCount >= $totalStepsCount ? 'ui-chip--ok' : 'ui-chip--sky' }}" style="font-variant-numeric:tabular-nums;">{{ $stepsPct }}%</span>
          </div>
          <div class="db-card__body">
            <ol class="db-timeline" aria-label="Alur tahapan magang Anda">
              @foreach ($steps as $n => $step)
                <li class="db-timeline__item" data-state="{{ $step['state'] }}" @if ($step['state'] === 'current') aria-current="step" @endif>
                  <span class="db-timeline__dot" aria-hidden="true">
                    @if ($step['state'] === 'done')
                      <x-ui.icon name="check" size="12" />
                    @else
                      {{ $n + 1 }}
                    @endif
                  </span>
                  <div class="db-timeline__content">
                    <div class="db-timeline__head">
                      <span class="db-timeline__title">{{ $step['title'] }}</span>
                      <span class="db-timeline__badge">{{ $step['badge'] }}</span>
                    </div>
                    <p class="db-timeline__desc">{{ $step['desc'] }}</p>
                    @if (! empty($step['action']))
                      <button
                        type="button"
                        class="db-timeline__cta"
                        onclick="switchTab({{ Js::from($step['action'][0]) }}, {{ Js::from($step['action'][1]) }})"
                      >
                        <span>{{ $step['action'][2] }}</span>
                        <x-ui.icon name="arrow-right" size="12" />
                      </button>
                    @endif
                  </div>
                </li>
              @endforeach
            </ol>
          </div>
        </aside>

        @if ($showOverviewActivities)
        <!-- Jejak Aktivitas Saya -->
        <div class="db-card">
          <div class="db-card__head">
            <h2 class="db-card__title">Jejak Aktivitas Saya</h2>
            <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'history']) }}" class="db-btn db-btn--ghost db-btn--sm"><span>Semua</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
          </div>
          <div>
            @forelse ($feed->take(5) as [$feedAt, $feedText])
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
    </div>

    {{-- 3. Ringkasan Evaluasi Bulanan & Umpan Balik (disembunyikan sementara via toggle) --}}
    @if ($showOverviewTrackAndScores)
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Indeks Evaluasi per Aspek</h2>
          <div class="db-card__sub">Hasil evaluasi bulanan pembimbing langsung tampil secara transparan (skala SB/B/C/K)</div>
        </div>
        <span style="font-size:12px;color:var(--u-muted);font-variant-numeric:tabular-nums;">{{ $totalUnlockedEvaluations }} evaluasi</span>
      </div>
      <div class="db-card__body">
        <div class="db-grid-2">
          @foreach ($scores as $group)
            <div style="display:grid;gap:7px;align-content:start;">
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
                <div style="font-size:12px;color:var(--u-faint);">Belum ada evaluasi yang tercatat.</div>
              @endforelse
            </div>
          @endforeach
        </div>
      </div>
    </div>
    @endif
  @endif
@else
  <div class="db-card"><div class="db-card__body" style="color:var(--u-muted);">Data penempatan magang Anda belum dibuat oleh admin.</div></div>
@endif
