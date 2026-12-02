{{-- Peserta Magang (Intern) — Flat, Clear Personal Workspace --}}

@if ($me)
  <!-- 1. Alur Perjalanan Magang -->
  <ol class="db-flow" aria-label="Alur magang Anda">
    @foreach ($steps as $n => [$stepTitle, $stepNote, $stepState])
      <li class="db-flow__step" data-state="{{ $stepState }}" @if ($stepState === 'current') aria-current="step" @endif>
        <span class="db-flow__dot" aria-hidden="true">{{ $stepState === 'done' ? '✓' : $n + 1 }}</span>
        <span><b>{{ $stepTitle }}</b><small>{{ $stepNote }}</small></span>
      </li>
    @endforeach
  </ol>

  @if ($me->status === 'PENDING')
    @include('dashboard.partials.onboarding-form')
  @else
    @php
      $totalDays = max(1, $days($me->start_date, $me->end_date) + 1);
      $dayNo = max(0, min($totalDays, $days($me->start_date, $today) + 1));
      $daysLeft = max(0, min($totalDays, $days($today, $me->end_date)));
      $progPct = (int) round(($dayNo / $totalDays) * 100);
      $mentor = $me->mentor;
      $mentorInitials = $mentor ? collect(explode(' ', $mentor->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') : 'P';
      $mentorWa = $mentor?->user?->phone ? 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D+/', '', $mentor->user->phone)) : null;
    @endphp

    <!-- 2. Unified 4-Column Personal Progress Strip -->
    <section class="db-stat-strip" aria-label="Ringkasan progres magang">
      <div class="db-stat">
        <div class="db-stat__label">Hari Berjalan</div>
        <div class="db-stat__val">{{ $dayNo }} <small>/ {{ $totalDays }} hari</small></div>
        <div class="db-bar {{ $me->stage === 'alumni' ? 'db-bar--ok' : '' }}" role="progressbar" aria-label="Progres magang" aria-valuemin="0" aria-valuemax="{{ $totalDays }}" aria-valuenow="{{ $dayNo }}"><span style="width:{{ $progPct }}%;"></span></div>
        <div class="db-stat__meta">{{ $progPct }}% selesai</div>
      </div>

      <div class="db-stat">
        <div class="db-stat__label">Sisa Waktu</div>
        <div class="db-stat__val">{{ $daysLeft }} <small>hari</small></div>
        <div class="db-stat__meta">Berakhir {{ $me->end_date->format('d M Y') }}</div>
      </div>

      <div class="db-stat">
        <div class="db-stat__label">Skor Saya</div>
        <div class="db-stat__val">{{ $fmtScore($scores['MENTOR_TO_INTERN']['avg']) }} <small>/ 10</small></div>
        <div class="db-stat__meta">{{ $scores['MENTOR_TO_INTERN']['n'] ? 'Dari pembimbing Anda' : 'Terbuka setelah evaluasi dua arah' }}</div>
      </div>

      <div class="db-stat">
        <div class="db-stat__label">Status Penempatan</div>
        <div style="margin-top:4px;display:flex;flex-wrap:wrap;gap:6px;">
          <span class="ui-chip {{ $me->stage === 'running' ? 'ui-chip--green' : ($me->stage === 'alumni' ? 'ui-chip--sky' : 'ui-chip--orange') }}">
            <span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$me->stage] }}
          </span>
        </div>
        <div class="db-stat__meta">{{ $me->track_label }}</div>
      </div>
    </section>

    <!-- 3. Bento Utama: Kiri (Tugas + Penempatan & Dokumen), Kanan (Pembimbing BPS + Aktivitas) -->
    <div class="db-bento-main">
      <div style="display:grid;gap:20px;">
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Tugas &amp; Prioritas Saya</h2>
              <div class="db-card__sub">Hal yang perlu Anda selesaikan selama magang</div>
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

        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Penempatan &amp; Dokumen Saya</h2>
              <div class="db-card__sub">{{ $me->institution?->canonical_name }} · {{ $me->major?->canonical_name }}</div>
            </div>
            <button type="button" onclick="openInternDetailModal({{ Js::from($me->detailPayload('overview', ! $me->is_locked)) }})" class="db-btn db-btn--sm">Biodata Saya</button>
          </div>
          <div class="db-card__body" style="display:grid;gap:14px;">
            <dl class="db-kv">
              <div>
                <dt>NIM / NISN</dt>
                <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $me->nim_nisn ?: '-' }}</dd>
              </div>
              <div>
                <dt>Periode Magang</dt>
                <dd style="font-variant-numeric:tabular-nums;">{{ $me->start_date->format('d M Y') }} – {{ $me->end_date->format('d M Y') }}</dd>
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
                  onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'cv', 'id' => $me->id]) }}', 'CV — {{ $user->name }}', '{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $me->id]) }}')"
                  class="db-btn db-btn--sm"
                >Preview CV PDF</button>
              @endif
              @foreach ($me->letters as $l)
                <button
                  type="button"
                  onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) }}', '{{ \App\Models\InternshipLetter::TYPES[$l->type] }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) }}')"
                  class="db-btn db-btn--sm"
                >{{ \App\Models\InternshipLetter::TYPES[$l->type] }}</button>
              @endforeach
              @if (! $me->cv_file_path && $me->letters->isEmpty())
                <span style="font-size:12.5px;color:var(--u-faint);">Belum ada dokumen yang diunggah.</span>
              @endif
            </div>
          </div>
        </div>
      </div>

      <div style="display:grid;gap:20px;">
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

        <!-- Jejak Aktivitas Saya -->
        <div class="db-card">
          <div class="db-card__head">
            <h2 class="db-card__title">Jejak Aktivitas Saya</h2>
          </div>
          <div>
            @forelse ($feed->take(5) as [$feedAt, $feedText])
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
    </div>

    <!-- 4. Skor Evaluasi Dua Arah -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Skor Evaluasi per Aspek</h2>
          <div class="db-card__sub">Terbuka setelah Anda dan pembimbing sama-sama mengirim evaluasi</div>
        </div>
        <span style="font-size:12px;color:var(--u-faint);font-family:var(--font-mono);">{{ $unlockedReviews->count() }} evaluasi</span>
      </div>
      <div class="db-card__body">
        <div class="db-grid-2">
          @foreach ($scores as $group)
            <div style="display:grid;gap:7px;align-content:start;">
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
    </div>

    <!-- 5. Kalender Jadwal Magang -->
    @include('dashboard.partials.overview-calendar', [
        'calTitle' => 'Kalender Jadwal Magang Saya',
        'calSub' => 'Rentang waktu penempatan Anda di BPS Kabupaten Banjar.',
    ])
  @endif
@else
  <div class="db-card"><div class="db-card__body" style="color:var(--u-muted);">Data penempatan magang Anda belum dibuat oleh admin.</div></div>
@endif
