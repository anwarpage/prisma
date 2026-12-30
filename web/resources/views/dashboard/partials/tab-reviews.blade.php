@php
  use App\Models\EvaluationAspect;
  use App\Models\MentorFeedback;
  use App\Support\EvaluationScale;

  $inputOrder = EvaluationScale::INPUT_ORDER;
  $activeCurriculumCount = $activeCurriculumAspectsCount ?? $myCurriculumAspects->where('is_active', true)->count();
  $activeGlobalCount = $activeGlobalAspectsCount ?? $globalAspects->where('is_active', true)->count();
  $activeMentorFbCount = $activeMentorFeedbackAspectsCount ?? ($mentorFeedbackAspects ?? collect())->where('is_active', true)->count();
  $feedbackNavCount = $visibleMentorFeedbackCount ?? $visibleMentorFeedbacks->count();
  $isDualHat = $user->isDualHatMentor();
  $isMineScope = $user->isMentor() || ($isDualHat && ($dualHatScope ?? 'all') === 'mine');
  $scopeQuery = $isDualHat ? ['scope' => 'mine'] : [];
  $isMentorRubric = ($reviewRubric ?? 'intern') === 'mentor';

  $navGroups = [];
  if (! $user->isIntern()) {
      if ($user->canViewAllOfficeData()) {
          $officeItems = [
              [
                  'label' => 'Evaluasi Bulanan',
                  'icon' => 'clipboard-check',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'evaluations']),
                  'active' => $reviewView === 'evaluations',
              ],
              [
                  'label' => 'Belum Dinilai',
                  'icon' => 'clock',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'pending']),
                  'active' => $reviewView === 'pending',
                  'count' => ($officePendingCount ?? 0) > 0 ? $officePendingCount : null,
              ],
          ];
          if ($user->isKepalaBps()) {
              $officeItems[] = [
                  'label' => 'Umpan Balik',
                  'icon' => 'message-square',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks']),
                  'active' => $reviewView === 'feedbacks',
                  'count' => $feedbackNavCount,
              ];
          }
          $navGroups[] = [
              'label' => $isDualHat ? 'Pemantauan Kantor' : 'Pemantauan',
              'items' => $officeItems,
          ];
      }

      if ($user->canMentor()) {
          $mentorItems = [
              [
                  'label' => 'Perlu Dinilai',
                  'icon' => 'clock',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'queue'] + $scopeQuery),
                  'active' => $reviewView === 'queue',
                  'count' => $mentorDueQueue->count() > 0 ? $mentorDueQueue->count() : null,
              ],
              [
                  'label' => 'Riwayat Evaluasi',
                  'icon' => 'history',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'history'] + $scopeQuery),
                  'active' => $reviewView === 'history',
              ],
              [
                  'label' => 'Umpan Balik',
                  'icon' => 'message-square',
                  'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks'] + $scopeQuery),
                  'active' => $reviewView === 'feedbacks',
                  'count' => $feedbackNavCount,
              ],
          ];

          $curriculumNavItem = [
              'label' => 'Kurikulum Saya',
              'icon' => 'book-open',
              'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum'] + $scopeQuery),
              'active' => $reviewView === 'curriculum',
              'count' => $activeCurriculumCount . '/' . EvaluationAspect::MAX_MENTOR_CURRICULUM,
          ];

          if ($isDualHat) {
              $mentorItems[] = $curriculumNavItem;
              $navGroups[] = [
                  'label' => 'Bimbingan Saya',
                  'items' => $mentorItems,
              ];
          } else {
              $navGroups[] = [
                  'label' => 'Penilaian',
                  'items' => $mentorItems,
              ];
              $navGroups[] = [
                  'label' => 'Pengaturan',
                  'items' => [$curriculumNavItem],
              ];
          }
      }

      if ($user->isOperationalManager()) {
          $navGroups[] = [
              'label' => 'Rubrik Penilaian',
              'items' => [
                  [
                      'label' => 'Aspek Peserta',
                      'icon' => 'list-checks',
                      'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'intern']),
                      'active' => $reviewView === 'aspects' && ! $isMentorRubric,
                      'count' => $activeGlobalCount,
                  ],
                  [
                      'label' => 'Aspek Pembimbing',
                      'icon' => 'user-check',
                      'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'mentor']),
                      'active' => $reviewView === 'aspects' && $isMentorRubric,
                      'count' => $activeMentorFbCount,
                  ],
              ],
          ];
      }
  } else {
      $internTabs = [
          ['label' => 'Evaluasi Bulanan', 'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'monthly']), 'active' => $reviewView === 'monthly'],
          ['label' => 'Evaluasi Pembimbing', 'href' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']), 'active' => $reviewView === 'feedback', 'dot' => (bool) ($myFeedbackState['can'] ?? false)],
      ];
  }
@endphp

<div class="{{ $user->isIntern() ? '' : 'db-settings-wrap' }}" style="{{ $user->isIntern() ? 'display:grid;gap:18px;' : '' }}">
  <div class="db-page-head" style="{{ $user->isIntern() ? '' : 'margin:0;' }}">
    <div>
      <h1>Evaluasi Magang</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($user->isIntern())
          Pantau hasil evaluasi bulanan dan kirimkan evaluasi akhir pembimbing secara rahasia.
        @elseif ($isDualHat)
          Pemantauan evaluasi lintas kantor, bimbingan pribadi, serta pengelolaan rubrik penilaian.
        @elseif ($user->isOperationalManager())
          Pantau ketepatan evaluasi bulanan seluruh kantor dan atur rubrik penilaian peserta maupun pembimbing.
        @elseif ($user->isKepalaBps())
          Pemantauan mutu evaluasi bulanan serta umpan balik akhir peserta terhadap pembimbing.
        @else
          Kelola antrean penilaian bulanan, umpan balik peserta, dan capaian kurikulum bimbingan Anda.
        @endif
      </div>
    </div>

    @unless ($isLockedIntern)
      @php $reviewsAnalyticsOn = (bool) (($widgetPrefs ?? $user->widgetPreferences())['reviews.analytics'] ?? false); @endphp
      <button
        type="button"
        class="db-analytics-btn {{ $reviewsAnalyticsOn ? 'is-active' : '' }}"
        data-analytics-toggle-btn="reviews"
        aria-pressed="{{ $reviewsAnalyticsOn ? 'true' : 'false' }}"
        title="Tampilkan atau sembunyikan ringkasan grafik evaluasi"
        onclick="togglePageAnalytics('reviews', this)"
      >
        <x-ui.icon name="bar-chart-2" size="15" />
        <span>Analitik</span>
      </button>
    @endunless
  </div>

  @if ($user->isIntern())
    <!-- Peserta: Horizontal Underline Tabs (mencegah 3 kolom bersarang pada split periode bulanan) -->
    <div class="db-page-tabs-bar">
      <nav aria-label="Tampilan evaluasi" class="db-detail-tabs">
        @foreach ($internTabs as $rt)
          <a
            href="{{ $rt['href'] }}"
            class="{{ ! empty($rt['active']) ? 'is-active' : '' }}"
            @if (! empty($rt['active'])) aria-current="page" @endif
          >
            <span>{{ $rt['label'] }}</span>
            @if (! empty($rt['dot']))
              <span class="db-detail-tabs__dot" aria-label="Terbuka untuk diisi"></span>
            @endif
          </a>
        @endforeach
      </nav>
    </div>

    <div data-prisma-swap="body" style="display:grid;gap:18px;">
      @include('dashboard.partials.analytics-reviews')

      {{-- PESERTA: EVALUASI BULANAN SAYA --}}
      @if ($reviewView === 'monthly')
        @php
          $meIntern = $user->internProfile;
          $requestedP = request()->integer('period');
          $activeSlot = $requestedP > 0 ? $myPeriods->firstWhere('period_number', $requestedP) : null;
          if ($activeSlot === null) {
              $activeSlot = $myPeriods->last(fn ($p) => $p['status'] === 'COMPLETED') ?? $myPeriods->first();
          }
        @endphp

        @if (! $meIntern || $myPeriods->isEmpty())
          <div class="db-card"><div class="db-empty">Jadwal evaluasi bulanan belum tersedia.</div></div>
        @else
          <div class="db-eval-split">
            <div class="db-card">
              <div class="db-card__head">
                <div>
                  <h2 class="db-card__title">Periode Bulanan Saya</h2>
                  <div class="db-card__sub">Masuk {{ $meIntern->start_date->format('d M Y') }}</div>
                </div>
              </div>
              <div class="db-card__body" style="padding:12px;">
                <div class="db-period-list">
                  @foreach ($myPeriods as $p)
                    @php
                      $isAct = $activeSlot && $activeSlot['period_number'] === $p['period_number'];
                      $pBadge = match ($p['status']) {
                          'COMPLETED' => [EvaluationScale::labelOf($p['evaluation']->grade_summary), EvaluationScale::toneOf($p['evaluation']->grade_summary)],
                          'OVERDUE', 'OPEN' => ['Menunggu', 'ui-chip--warn'],
                          default => ['Mendatang', ''],
                      };
                    @endphp
                    <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'monthly', 'period' => $p['period_number']]) }}" class="db-period-item {{ $isAct ? 'is-active' : '' }}">
                      <div>
                        <div class="db-period-item__title">{{ $p['label'] }}</div>
                        <div class="db-period-item__dates">{{ $p['period_start']->format('d M') }} – {{ $p['period_end']->format('d M Y') }}</div>
                      </div>
                      <span class="ui-chip {{ $pBadge[1] }}" style="font-size:11px;">{{ $pBadge[0] }}</span>
                    </a>
                  @endforeach
                </div>
              </div>
            </div>

            <div>
              @if ($activeSlot)
                @include('dashboard.partials.evaluation-questionnaire', [
                    'intern' => $meIntern,
                    'slot' => $activeSlot,
                    'canSubmit' => false,
                    'globalAspects' => collect(),
                    'curriculumAspects' => collect(),
                ])
              @endif
            </div>
          </div>
        @endif

      {{-- PESERTA: EVALUASI AKHIR PEMBIMBING --}}
      @elseif ($reviewView === 'feedback')
        @php
          $meIntern = $user->internProfile;
          $myFb = $meIntern?->mentorFeedback;
          $activeFeedbackAspects = ($mentorFeedbackAspects ?? collect())->where('is_active', true)->values();
        @endphp
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Evaluasi Akhir Pembimbing</h2>
              <div class="db-card__sub">Diisi 1 kali menjelang akhir masa magang (mulai H-{{ MentorFeedback::OPEN_DAYS_BEFORE_END }} sebelum selesai).</div>
            </div>
            @if ($myFb)
              <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Sudah Dikirim</span>
            @elseif ($myFeedbackState && $myFeedbackState['can'])
              <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Terbuka</span>
            @else
              <span class="ui-chip">Belum Dibuka</span>
            @endif
          </div>

          <div class="db-card__body" style="display:grid;gap:16px;">
            <div class="db-eval-trust-banner" role="note">
              <x-ui.icon name="shield-check" size="18" />
              <div>
                <strong>Penilaian Rahasia &amp; Tersegel (Zero-Trust):</strong> Pembimbing tidak dapat membaca isi maupun predikat evaluasi ini selama masa magang Anda berlangsung. Ulasan baru terbuka setelah tanggal selesai magang ({{ $meIntern?->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}).
              </div>
            </div>

            @if ($myFb)
              @php
                $fbLowCount = EvaluationScale::attentionCount(collect($myFb->scores ?? [])->pluck('grade'), $myFb->grade_summary);
              @endphp
              <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;font-size:12.5px;color:var(--u-muted);">
                <span>Pembimbing: <strong style="color:var(--p-heading);">{{ $myFb->mentor?->user?->name ?? '-' }}</strong> · Dikirim {{ $myFb->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                  <span class="ui-chip {{ EvaluationScale::toneOf($myFb->grade_summary) }}">
                    {{ EvaluationScale::labelOf($myFb->grade_summary) }}
                  </span>
                  @if ($fbLowCount > 0)
                    <span class="ui-chip ui-chip--orange" style="font-size:11px;">{{ $fbLowCount }} aspek perlu perhatian</span>
                  @endif
                </div>
              </div>
              <div class="db-eval-table-wrap">
                <table class="db-eval-table">
                  <thead>
                    <tr>
                      <th>Aspek Pembimbingan</th>
                      <th style="width:160px;text-align:right;">Predikat</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach (($myFb->scores ?? []) as $sc)
                      <tr>
                        <td>{{ $sc['label'] ?? $sc['key'] }}</td>
                        <td style="text-align:right;">
                          <span class="ui-chip {{ EvaluationScale::toneOf($sc['grade'] ?? null) }}">
                            {{ EvaluationScale::labelOf($sc['grade'] ?? null) }}
                          </span>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              <div class="db-eval-comment-box">
                <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">Ulasan Anda</div>
                <p style="margin:0;font-size:13.5px;line-height:1.6;color:var(--u-ink);white-space:pre-line;">{{ $myFb->comment_text }}</p>
              </div>
            @elseif ($myFeedbackState && $myFeedbackState['can'])
              <form action="{{ route('dashboard.evaluations.feedback.store') }}" method="POST" style="display:grid;gap:16px;">
                @csrf
                <div class="db-field">
                  <label class="db-label">Pembimbing yang Dinilai</label>
                  <input type="text" disabled value="{{ $meIntern?->mentor?->user?->name ?? '-' }} ({{ $meIntern?->mentor?->division_name ?? '-' }})" class="db-input" style="background:var(--u-fill);">
                </div>

                @include('dashboard.partials.scale-calibration-guide')

                <div class="db-rating-section">
                  <div class="db-rating-section__head">
                    <span>Aspek Pembimbingan</span>
                    <span style="font-weight:400;color:var(--u-muted);">Pilih predikat yang paling sesuai</span>
                  </div>
                  @foreach ($activeFeedbackAspects as $aspect)
                    @php $picked = old('grades.' . $aspect->id); @endphp
                    <div class="db-rating-row">
                      <div class="db-rating-row__label">{{ $loop->iteration }}. {{ $aspect->name }}</div>
                      <div class="db-rating-pills" role="radiogroup" aria-label="{{ $aspect->name }}">
                        @foreach ($inputOrder as $g)
                          <label class="db-rating-pill" data-grade="{{ $g }}">
                            <input type="radio" name="grades[{{ $aspect->id }}]" value="{{ $g }}" @checked($picked === $g) required>
                            <span>{{ EvaluationScale::labelOf($g) }}</span>
                          </label>
                        @endforeach
                      </div>
                    </div>
                  @endforeach
                </div>

                <div class="db-eval-comment-box">
                  <label class="db-label" for="mentorFeedbackComment" style="color:var(--p-heading);">Ulasan &amp; Masukan untuk Pembimbing</label>
                  <textarea
                    id="mentorFeedbackComment"
                    name="comment_text"
                    rows="4"
                    required
                    minlength="10"
                    maxlength="1500"
                    placeholder="Tuliskan pengalaman bimbingan, hal yang sudah baik, dan saran peningkatan (minimal 10 karakter)..."
                    class="db-textarea"
                    style="background:var(--p-surface);"
                  >{{ old('comment_text') }}</textarea>
                </div>

                <div style="display:flex;justify-content:flex-end;">
                  <button type="submit" class="db-btn db-btn--primary">Kirim Evaluasi Akhir Pembimbing</button>
                </div>
              </form>
            @else
              <div style="padding:18px;border-radius:10px;background:var(--u-fill);font-size:13px;color:var(--u-muted);line-height:1.6;">
                {{ $myFeedbackState['reason'] ?? 'Evaluasi akhir pembimbing belum tersedia.' }}
              </div>
            @endif
          </div>
        </div>
      @endif
    </div>
  @else
    <!-- Staf, Pimpinan, & Pembimbing: Adaptasi Layout Pengaturan (.db-settings-shell) -->
    <div class="db-settings-shell db-settings-shell--compact">
      <aside class="db-settings-nav" aria-label="Kategori evaluasi magang">
        @foreach ($navGroups as $group)
          <div class="db-settings-nav__group">
            <div class="db-settings-nav__label">{{ $group['label'] }}</div>
            @foreach ($group['items'] as $navItem)
              <a
                href="{{ $navItem['href'] }}"
                class="db-settings-nav__item {{ ! empty($navItem['active']) ? 'is-active' : '' }}"
                @if (! empty($navItem['active'])) aria-current="page" @endif
              >
                <x-ui.icon :name="$navItem['icon']" size="16" />
                <span>{{ $navItem['label'] }}</span>
                @if (array_key_exists('count', $navItem) && $navItem['count'] !== null)
                  <span class="db-settings-nav__count">{{ $navItem['count'] }}</span>
                @endif
              </a>
            @endforeach
          </div>
        @endforeach
      </aside>

      <div class="db-settings-panel" data-prisma-swap="body">
        @include('dashboard.partials.analytics-reviews')

        {{-- ================================================================= --}}
        {{-- SUPER ADMIN & ADMIN: RUBRIK PENILAIAN (PESERTA / PEMBIMBING)      --}}
        {{-- ================================================================= --}}
        @if ($user->isOperationalManager() && $reviewView === 'aspects')
          @include('dashboard.partials.rubric-aspect-list', [
              'aspects' => $isMentorRubric ? ($mentorFeedbackAspects ?? collect()) : $globalAspects,
              'scope' => $isMentorRubric ? EvaluationAspect::SCOPE_MENTOR_FEEDBACK : EvaluationAspect::SCOPE_GLOBAL,
              'title' => $isMentorRubric ? 'Aspek Evaluasi Pembimbing (Akhir Periode)' : 'Aspek Evaluasi Peserta (Bulanan)',
              'subtitle' => $isMentorRubric
                  ? 'Metrik penilaian dari peserta ke pembimbing pada akhir masa magang. Isi ulasan peserta tetap tersegel Zero-Trust.'
                  : 'Aspek aktif tampil pada formulir Evaluasi Bulanan seluruh pembimbing. Riwayat penilaian lama tetap utuh.',
              'addTitle' => $isMentorRubric ? 'Tambah Aspek Evaluasi Pembimbing' : 'Tambah Aspek Evaluasi Peserta',
              'addSubtitle' => $isMentorRubric
                  ? 'Aspek baru otomatis muncul di urutan terakhir formulir evaluasi akhir pembimbing.'
                  : 'Aspek baru otomatis muncul di urutan terakhir formulir evaluasi bulanan peserta.',
              'placeholder' => $isMentorRubric
                  ? 'Contoh: Ketepatan waktu & konsistensi bimbingan'
                  : 'Contoh: Etika kerja & kepatuhan SOP',
              'maxActive' => null,
              'itemNoun' => 'Aspek',
          ])

        {{-- ================================================================= --}}
        {{-- MENTOR: CAPAIAN KURIKULUM SAYA (MAKSIMAL 5 AKTIF)                 --}}
        {{-- ================================================================= --}}
        @elseif ($user->canMentor() && $reviewView === 'curriculum')
          @include('dashboard.partials.rubric-aspect-list', [
              'aspects' => $myCurriculumAspects,
              'scope' => EvaluationAspect::SCOPE_CURRICULUM,
              'title' => 'Kurikulum Saya',
              'subtitle' => 'Kompetensi khusus fungsi ' . ($user->mentorProfile?->division_name ?? 'Anda') . '. Maksimal ' . EvaluationAspect::MAX_MENTOR_CURRICULUM . ' aspek aktif.',
              'addTitle' => 'Tambah Capaian Kurikulum',
              'addSubtitle' => 'Slot tersedia: ' . max(0, EvaluationAspect::MAX_MENTOR_CURRICULUM - $activeCurriculumCount) . ' dari ' . EvaluationAspect::MAX_MENTOR_CURRICULUM . ' aspek aktif.',
              'placeholder' => 'Contoh: Pengolahan data survei lapangan',
              'maxActive' => EvaluationAspect::MAX_MENTOR_CURRICULUM,
              'itemNoun' => 'Kurikulum',
          ])

        {{-- ================================================================= --}}
        {{-- KANTOR: PERIODE BELUM DINILAI LINTAS KANTOR                       --}}
        {{-- ================================================================= --}}
        @elseif ($user->canViewAllOfficeData() && $reviewView === 'pending')
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Periode Belum Dinilai (Seluruh Kantor)</h2>
                <div class="db-card__sub">Evaluasi bulanan yang sudah jatuh tempo atau melewati tenggat di seluruh pembimbing</div>
              </div>
              <div class="db-reviews-head-tools">
                @if (($officePendingQueue ?? collect())->isNotEmpty())
                  <label class="db-local-search" aria-label="Saring periode belum dinilai">
                    <x-ui.icon name="search" size="15" />
                    <input type="search" data-tab-search="reviews" placeholder="Cari peserta / pembimbing..." autocomplete="off">
                  </label>
                @endif
                <span class="ui-chip {{ ($officePendingQueue ?? collect())->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">
                  {{ ($officePendingQueue ?? collect())->isEmpty() ? 'Semua beres' : $officePendingQueue->count() . ' periode' }}
                </span>
              </div>
            </div>

            @if (($officePendingQueue ?? collect())->isEmpty())
              <div class="db-empty">Tidak ada evaluasi bulanan yang tertunda di seluruh kantor saat ini.</div>
            @else
              <div class="db-table-wrap">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Peserta</th>
                      <th>Pembimbing</th>
                      <th>Periode</th>
                      <th>Status</th>
                      <th style="text-align:right;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($officePendingQueue as $item)
                      @php
                        $pi = $item['intern'];
                        $ps = $item['slot'];
                        $pDetailUrl = route('dashboard.interns.show', ['intern' => $pi, 'section' => 'evaluations', 'period' => $ps['period_number']]);
                      @endphp
                      <tr class="db-row-link" data-searchable-row="{{ $pi->user?->name }} {{ $pi->institution?->canonical_name }} {{ $pi->mentor?->user?->name }} {{ $pi->mentor?->division_name }}" onclick="if(!event.target.closest('a,button')){window.location.href={{ Js::from($pDetailUrl) }};}">
                        <td>
                          <a href="{{ $pDetailUrl }}" class="db-row-name">{{ $pi->user?->name ?? 'Peserta' }}</a>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $pi->institution?->canonical_name ?? '-' }}</div>
                        </td>
                        <td>
                          <div style="font-weight:500;color:var(--p-heading);">{{ $pi->mentor?->user?->name ?? 'Belum ditetapkan' }}</div>
                          @if ($pi->mentor?->division_name)
                            <div style="font-size:12px;color:var(--u-muted);">{{ $pi->mentor->division_name }}</div>
                          @endif
                        </td>
                        <td style="font-variant-numeric:tabular-nums;">
                          <div style="font-weight:500;">{{ $ps['label'] }}</div>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $ps['period_start']->format('d M') }} – {{ $ps['period_end']->format('d M Y') }}</div>
                        </td>
                        <td>
                          <span class="ui-chip {{ $ps['status'] === 'OVERDUE' ? 'ui-chip--danger' : 'ui-chip--warn' }}">
                            <span class="ui-dot"></span>{{ $ps['status'] === 'OVERDUE' ? 'Terlambat' : 'Belum Diisi' }}
                          </span>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                          <a href="{{ $pDetailUrl }}" class="db-btn db-btn--sm">Detail</a>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>

        {{-- ================================================================= --}}
        {{-- MENTOR: ANTREAN EVALUASI BULANAN YANG PERLU DINILAI               --}}
        {{-- ================================================================= --}}
        @elseif ($user->canMentor() && $reviewView === 'queue')
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Periode Menunggu Penilaian</h2>
                <div class="db-card__sub">Siklus bulanan peserta bimbingan yang sudah terbuka atau melewati tenggat</div>
              </div>
              <div class="db-reviews-head-tools">
                @if ($mentorDueQueue->isNotEmpty() || $mySupervisedInterns->isNotEmpty())
                  <label class="db-local-search" aria-label="Saring peserta bimbingan">
                    <x-ui.icon name="search" size="15" />
                    <input type="search" data-tab-search="reviews" placeholder="Cari peserta..." autocomplete="off">
                  </label>
                @endif
                <span class="ui-chip {{ $mentorDueQueue->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">
                  {{ $mentorDueQueue->isEmpty() ? 'Semua beres' : $mentorDueQueue->count() . ' periode' }}
                </span>
              </div>
            </div>

            @if ($mentorDueQueue->isEmpty())
              <div class="db-empty">Tidak ada evaluasi bulanan yang tertunda untuk peserta bimbingan Anda saat ini.</div>
            @else
              <div class="db-table-wrap">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Peserta</th>
                      <th>Periode</th>
                      <th>Status</th>
                      <th style="text-align:right;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($mentorDueQueue as $item)
                      @php
                        $qi = $item['intern'];
                        $qs = $item['slot'];
                        $qUrl = route('dashboard.interns.show', ['intern' => $qi, 'section' => 'evaluations', 'period' => $qs['period_number'], 'from' => 'queue']);
                      @endphp
                      <tr data-searchable-row="{{ $qi->user->name }} {{ $qi->institution?->canonical_name }}">
                        <td>
                          <a href="{{ $qUrl }}" class="db-row-name">{{ $qi->user->name }}</a>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $qi->institution?->canonical_name ?? '-' }}</div>
                        </td>
                        <td style="font-variant-numeric:tabular-nums;">
                          <div style="font-weight:500;">{{ $qs['label'] }}</div>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $qs['period_start']->format('d M') }} – {{ $qs['period_end']->format('d M Y') }}</div>
                        </td>
                        <td>
                          <span class="ui-chip {{ $qs['status'] === 'OVERDUE' ? 'ui-chip--danger' : 'ui-chip--warn' }}">
                            <span class="ui-dot"></span>{{ $qs['status'] === 'OVERDUE' ? 'Terlambat' : 'Belum Diisi' }}
                          </span>
                        </td>
                        <td style="text-align:right;">
                          <a href="{{ $qUrl }}" class="db-btn db-btn--primary db-btn--sm">Nilai Sekarang</a>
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
                <h2 class="db-card__title">Progres Peserta Bimbingan</h2>
                <div class="db-card__sub">Klik baris peserta untuk melihat rincian evaluasi setiap periode</div>
              </div>
            </div>
            <div class="db-table-wrap">
              <table class="db-table">
                <thead>
                  <tr>
                    <th>Peserta</th>
                    <th>Periode Magang</th>
                    <th>Progres</th>
                    <th>Predikat</th>
                    <th style="text-align:right;">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($mySupervisedInterns as $si)
                    @php
                      $sum = $evaluationSummaries->get($si->id);
                      $avg = $sum['avg'] ?? null;
                      $g = $avg !== null ? EvaluationScale::gradeFromAverage($avg) : null;
                      $isFormerHere = (int) $si->mentor_id !== (int) $user->mentorProfile?->id;
                      $siUrl = route('dashboard.interns.show', ['intern' => $si, 'section' => 'evaluations']);
                    @endphp
                    <tr class="db-row-link" data-searchable-row="{{ $si->user->name }} {{ $si->institution?->canonical_name }}" onclick="if(!event.target.closest('a,button')){window.location.href={{ Js::from($siUrl) }};}">
                      <td>
                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                          <a href="{{ $siUrl }}" class="db-row-name">{{ $si->user->name }}</a>
                          @if ($isFormerHere)
                            <span class="ui-chip" style="font-size:10.5px;">Mantan Bimbingan</span>
                          @elseif (! $si->is_current)
                            <span class="ui-chip ui-chip--sky" style="font-size:10.5px;">Alumni</span>
                          @endif
                        </div>
                        <div style="font-size:12px;color:var(--u-muted);">{{ $si->institution?->canonical_name ?? '-' }}</div>
                      </td>
                      <td style="font-variant-numeric:tabular-nums;font-size:12.5px;color:var(--u-muted);">
                        {{ $si->start_date?->format('d M Y') ?? '-' }} – {{ $si->end_date?->format('d M Y') ?? '-' }}
                      </td>
                      <td style="font-variant-numeric:tabular-nums;">
                        <strong>{{ $sum['completed'] ?? 0 }}</strong> / {{ $sum['total'] ?? 0 }} bulan
                        @if (! $isFormerHere && ($sum['overdue'] ?? 0) > 0)
                          <span class="ui-chip ui-chip--danger" style="font-size:11px;margin-left:6px;">{{ $sum['overdue'] }} terlambat</span>
                        @endif
                      </td>
                      <td>
                        @if ($g !== null)
                          <span class="ui-chip {{ EvaluationScale::toneOf($g) }}">{{ EvaluationScale::labelOf($g) }}</span>
                        @else
                          <span style="color:var(--u-faint);font-size:12.5px;">Belum dinilai</span>
                        @endif
                      </td>
                      <td style="text-align:right;">
                        <a href="{{ $siUrl }}" class="db-btn db-btn--sm">Detail</a>
                      </td>
                    </tr>
                  @empty
                    <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--u-muted);">Belum ada peserta di bawah bimbingan Anda.</td></tr>
                  @endforelse
                </tbody>
              </table>
            </div>
          </div>

        {{-- ================================================================= --}}
        {{-- DAFTAR EVALUASI BULANAN (RINGKAS & SCANNABLE)                     --}}
        {{-- ================================================================= --}}
        @elseif (($user->canViewAllOfficeData() && $reviewView === 'evaluations') || ($user->canMentor() && $reviewView === 'history'))
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">{{ $reviewView === 'history' ? 'Riwayat Evaluasi Bimbingan' : 'Evaluasi Bulanan' }}</h2>
                <div class="db-card__sub">Klik baris peserta untuk melihat rincian tiap aspek dan komentar pembimbing</div>
              </div>
              @if ($visibleMonthlyEvaluations->isNotEmpty())
                <label class="db-local-search" aria-label="Saring evaluasi bulanan">
                  <x-ui.icon name="search" size="15" />
                  <input type="search" data-tab-search="reviews" placeholder="Cari peserta atau pembimbing..." autocomplete="off">
                </label>
              @endif
            </div>

            @if ($visibleMonthlyEvaluations->isEmpty())
              <div class="db-empty">Belum ada evaluasi bulanan yang tercatat pada cakupan akun Anda.</div>
            @else
              <div class="db-table-wrap">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Peserta</th>
                      <th>Periode</th>
                      @unless ($isMineScope)
                        <th>Pembimbing</th>
                      @endunless
                      <th>Predikat</th>
                      <th style="text-align:right;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($visibleMonthlyEvaluations as $ev)
                      @php
                        $evUrl = route('dashboard.interns.show', ['intern' => $ev->intern_id, 'section' => 'evaluations', 'period' => $ev->period_number]);
                        $evLowCount = EvaluationScale::attentionCount($ev->scores->pluck('grade'), $ev->grade_summary);
                      @endphp
                      <tr class="db-row-link" data-searchable-row="{{ $ev->intern?->user?->name }} {{ $ev->intern?->institution?->canonical_name }} {{ $ev->mentor?->user?->name }} {{ $ev->mentor?->division_name }}" onclick="if(!event.target.closest('a,button')){window.location.href={{ Js::from($evUrl) }};}">
                        <td>
                          <a href="{{ $evUrl }}" class="db-row-name">{{ $ev->intern?->user?->name ?? 'Peserta' }}</a>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $ev->intern?->institution?->canonical_name ?? '-' }}</div>
                        </td>
                        <td style="font-variant-numeric:tabular-nums;">
                          <div style="font-weight:500;">Bulan {{ $ev->period_number }}</div>
                          <div style="font-size:12px;color:var(--u-muted);">{{ $ev->period_start->format('d M') }} – {{ $ev->period_end->format('d M Y') }}</div>
                        </td>
                        @unless ($isMineScope)
                          <td>
                            <div style="font-weight:500;color:var(--p-heading);">{{ $ev->mentor?->user?->name ?? '-' }}</div>
                            <div style="font-size:12px;color:var(--u-muted);">{{ $ev->mentor?->division_name ?? '-' }}</div>
                          </td>
                        @endunless
                        <td>
                          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                            <span class="ui-chip {{ EvaluationScale::toneOf($ev->grade_summary) }}">
                              {{ EvaluationScale::labelOf($ev->grade_summary) }}
                            </span>
                            @if ($evLowCount > 0)
                              <span class="ui-chip ui-chip--orange" style="font-size:10.5px;" title="Terdapat aspek dengan predikat Kurang atau Sangat Kurang">
                                {{ $evLowCount }} perlu perhatian
                              </span>
                            @endif
                          </div>
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                          <a href="{{ $evUrl }}" class="db-btn db-btn--sm">Detail</a>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>

              @if ($visibleMonthlyEvaluations instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $visibleMonthlyEvaluations->total() > 0)
                @include('dashboard.partials.pager', ['paginator' => $visibleMonthlyEvaluations])
              @endif
            @endif
          </div>

        {{-- ================================================================= --}}
        {{-- UMPAN BALIK AKHIR PEMBIMBING (RINGKAS & ZERO-TRUST)               --}}
        {{-- ================================================================= --}}
        @elseif (($user->isKepalaBps() || $user->canMentor()) && $reviewView === 'feedbacks')
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Umpan Balik Akhir Pembimbing</h2>
                <div class="db-card__sub">Ulasan peserta pada akhir masa magang — tersegel bagi pembimbing hingga magang berakhir</div>
              </div>
              @if ($visibleMentorFeedbacks->isNotEmpty())
                <label class="db-local-search" aria-label="Saring umpan balik">
                  <x-ui.icon name="search" size="15" />
                  <input type="search" data-tab-search="reviews" placeholder="Cari peserta atau pembimbing..." autocomplete="off">
                </label>
              @endif
            </div>

            @if ($visibleMentorFeedbacks->isEmpty())
              <div class="db-empty">Belum ada umpan balik akhir dari peserta.</div>
            @else
              <div class="db-table-wrap">
                <table class="db-table">
                  <thead>
                    <tr>
                      <th>Peserta</th>
                      @unless ($isMineScope)
                        <th>Pembimbing</th>
                      @endunless
                      <th>Dikirim</th>
                      <th>Hasil</th>
                      <th style="text-align:right;">Aksi</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($visibleMentorFeedbacks as $fb)
                      @php
                        $unlocked = $fb->isUnlockedFor($user);
                        $stillSealedForMentor = (bool) ($fb->intern?->is_current);
                        $fbUrl = route('dashboard.interns.show', ['intern' => $fb->intern_id, 'section' => 'feedback']);
                      @endphp
                      <tr
                        class="{{ $unlocked ? 'db-row-link' : '' }}"
                        data-searchable-row="{{ $fb->intern?->user?->name }} {{ $fb->intern?->institution?->canonical_name }} {{ $fb->mentor?->user?->name }} {{ $fb->mentor?->division_name }}"
                        @if ($unlocked) onclick="if(!event.target.closest('a,button')){window.location.href={{ Js::from($fbUrl) }};}" @endif
                      >
                        <td>
                          @if ($unlocked)
                            <a href="{{ $fbUrl }}" class="db-row-name">{{ $fb->intern?->user?->name ?? 'Peserta' }}</a>
                          @else
                            <div style="font-weight:600;color:var(--p-heading);">{{ $fb->intern?->user?->name ?? 'Peserta' }}</div>
                          @endif
                          <div style="font-size:12px;color:var(--u-muted);">{{ $fb->intern?->institution?->canonical_name ?? '-' }}</div>
                        </td>
                        @unless ($isMineScope)
                          <td>
                            <div style="font-weight:500;color:var(--p-heading);">{{ $fb->mentor?->user?->name ?? '-' }}</div>
                            <div style="font-size:12px;color:var(--u-muted);">{{ $fb->mentor?->division_name ?? '-' }}</div>
                          </td>
                        @endunless
                        <td style="font-size:12.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;white-space:nowrap;">
                          {{ $fb->submitted_at->locale('id')->translatedFormat('d M Y') }}
                        </td>
                        <td>
                          @if ($unlocked)
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                              <span class="ui-chip {{ EvaluationScale::toneOf($fb->grade_summary) }}">
                                {{ EvaluationScale::labelOf($fb->grade_summary) }}
                              </span>
                              @if ($user->isKepalaBps() && $stillSealedForMentor)
                                <span class="ui-chip ui-chip--warn" style="font-size:11px;" title="Pembimbing baru dapat membaca setelah peserta menyelesaikan magang">
                                  Tersegel bagi pembimbing
                                </span>
                              @endif
                            </div>
                          @else
                            <span class="ui-chip ui-chip--warn">
                              <span class="ui-dot"></span>Tersegel s.d. {{ $fb->intern?->end_date?->locale('id')->translatedFormat('d M Y') ?? 'selesai' }}
                            </span>
                          @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;">
                          @if ($unlocked)
                            <a href="{{ $fbUrl }}" class="db-btn db-btn--sm">Detail</a>
                          @else
                            <span style="font-size:12px;color:var(--u-faint);">Tersegel</span>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>
        @endif
      </div>
    </div>
  @endif
</div>
