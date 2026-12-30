@php
  use App\Models\EvaluationAspect;
  use App\Models\MentorFeedback;
  use App\Support\EvaluationScale;

  $gradeCodes = EvaluationScale::GRADE_CODES;
  $activeCurriculumCount = $myCurriculumAspects->where('is_active', true)->count();
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <h1>Evaluasi Magang</h1>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($user->isKepalaBps())
        <nav aria-label="Tampilan evaluasi" class="db-seg-nav">
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'evaluations']) }}" class="{{ $reviewView === 'evaluations' ? 'is-active' : '' }}">Evaluasi Bulanan</a>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks']) }}" class="{{ $reviewView === 'feedbacks' ? 'is-active' : '' }}">Umpan Balik Pembimbing ({{ $visibleMentorFeedbacks->count() }})</a>
        </nav>
      @elseif ($user->isOperationalManager())
        <nav aria-label="Tampilan evaluasi" class="db-seg-nav">
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'evaluations']) }}" class="{{ $reviewView === 'evaluations' ? 'is-active' : '' }}">Evaluasi Bulanan</a>
          @if ($user->canMentor())
            <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'queue']) }}" class="{{ $reviewView === 'queue' ? 'is-active' : '' }}">Perlu Dinilai ({{ $mentorDueQueue->count() }})</a>
            <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum']) }}" class="{{ $reviewView === 'curriculum' ? 'is-active' : '' }}">Kurikulum Saya ({{ $activeCurriculumCount }}/{{ EvaluationAspect::MAX_MENTOR_CURRICULUM }})</a>
            <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks']) }}" class="{{ $reviewView === 'feedbacks' ? 'is-active' : '' }}">Umpan Balik Saya ({{ $visibleMentorFeedbacks->count() }})</a>
          @endif
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'aspects']) }}" class="{{ $reviewView === 'aspects' ? 'is-active' : '' }}">Aspek Standar ({{ $globalAspects->where('is_active', true)->count() }})</a>
        </nav>
      @elseif ($user->isMentor())
        <nav aria-label="Tampilan evaluasi" class="db-seg-nav">
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'queue']) }}" class="{{ $reviewView === 'queue' ? 'is-active' : '' }}">Perlu Dinilai ({{ $mentorDueQueue->count() }})</a>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'history']) }}" class="{{ $reviewView === 'history' ? 'is-active' : '' }}">Riwayat</a>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum']) }}" class="{{ $reviewView === 'curriculum' ? 'is-active' : '' }}">Capaian Kurikulum ({{ $activeCurriculumCount }}/{{ EvaluationAspect::MAX_MENTOR_CURRICULUM }})</a>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks']) }}" class="{{ $reviewView === 'feedbacks' ? 'is-active' : '' }}">Umpan Balik ({{ $visibleMentorFeedbacks->count() }})</a>
        </nav>
      @else
        <nav aria-label="Tampilan evaluasi" class="db-seg-nav">
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'monthly']) }}" class="{{ $reviewView === 'monthly' ? 'is-active' : '' }}">Evaluasi Bulanan Saya</a>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']) }}" class="{{ $reviewView === 'feedback' ? 'is-active' : '' }}">Evaluasi Akhir Pembimbing</a>
        </nav>
      @endif

      <span data-prisma-swap="toolbar-extra" style="display:contents;">
        @if (! $user->isIntern() && in_array($reviewView, ['evaluations', 'history', 'feedbacks', 'queue'], true))
          <label class="db-local-search" aria-label="Saring evaluasi">
            <x-ui.icon name="search" size="16" />
            <input type="search" data-tab-search="reviews" placeholder="Saring nama peserta atau pembimbing..." autocomplete="off">
          </label>
        @endif
      </span>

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
  </div>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
    @include('dashboard.partials.analytics-reviews')
  {{-- ===================================================================== --}}
  {{-- SUPER ADMIN: KELOLA ASPEK PENILAIAN STANDAR (DEFAULT 8 ASPEK)         --}}
  {{-- ===================================================================== --}}
  @if ($user->isOperationalManager() && $reviewView === 'aspects')
    <div class="db-grid-split">
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Aspek Penilaian Standar (Global)</h2>
            <div class="db-card__sub">Aspek aktif otomatis muncul di setiap formulir Evaluasi Bulanan seluruh pembimbing. Perubahan tidak mengubah histori nilai lama.</div>
          </div>
          <span class="ui-chip ui-chip--accent">{{ $globalAspects->where('is_active', true)->count() }} aktif</span>
        </div>

        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th style="width:74px;">Urut</th>
                <th>Nama Aspek Penilaian</th>
                <th style="width:110px;">Status</th>
                <th style="width:68px;text-align:right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($globalAspects as $asp)
                <tr>
                  <td colspan="2">
                    <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST" style="display:flex;align-items:center;gap:8px;">
                      @csrf
                      @method('PATCH')
                      <input type="number" name="sort_order" value="{{ $asp->sort_order }}" min="1" max="99" class="db-input" style="width:62px;height:30px;font-size:12px;text-align:center;" aria-label="Urutan">
                      <input type="text" name="name" value="{{ $asp->name }}" required minlength="3" maxlength="160" class="db-input" style="flex:1;height:30px;font-size:13px;" aria-label="Nama aspek">
                      <button type="submit" class="db-btn db-btn--sm">Simpan</button>
                    </form>
                  </td>
                  <td>
                    <span class="ui-chip {{ $asp->is_active ? 'ui-chip--ok' : '' }}">{{ $asp->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <x-db.action-menu :compact="true" :aria-label="'Aksi aspek ' . $asp->name" width="248px">
                      <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $asp->is_active ? '0' : '1' }}">
                        <x-db.action-item
                          type="submit"
                          :icon="$asp->is_active ? 'ban' : 'circle-check'"
                          :label="$asp->is_active ? 'Nonaktifkan Aspek' : 'Aktifkan Aspek'"
                          :description="$asp->is_active ? 'Sembunyikan dari formulir evaluasi baru' : 'Tampilkan kembali di formulir evaluasi'"
                        />
                      </form>
                      <x-db.action-divider />
                      <form action="{{ route('dashboard.evaluation-aspects.destroy', $asp) }}" method="POST" onsubmit="return openConfirmModal(this, 'Hapus aspek ini? Riwayat evaluasi bulanan yang sudah tersimpan tetap utuh.', true)">
                        @csrf
                        @method('DELETE')
                        <x-db.action-item
                          type="submit"
                          icon="trash-2"
                          label="Hapus Aspek"
                          description="Riwayat nilai lama tetap tersimpan utuh"
                          :danger="true"
                        />
                      </form>
                    </x-db.action-menu>
                  </td>
                </tr>
              @empty
                <tr><td colspan="4" style="text-align:center;padding:24px;color:var(--u-muted);">Belum ada aspek penilaian standar.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Tambah Aspek Standar</h2>
            <div class="db-card__sub">Berlaku untuk evaluasi bulanan berikutnya</div>
          </div>
        </div>
        <div class="db-card__body">
          <form action="{{ route('dashboard.evaluation-aspects.store') }}" method="POST" style="display:grid;gap:12px;">
            @csrf
            <input type="hidden" name="scope" value="GLOBAL">
            <div class="db-field">
              <label class="db-label">Nama Aspek Penilaian</label>
              <input type="text" name="name" required minlength="3" maxlength="160" placeholder="Contoh: Etika kerja & kepatuhan SOP" class="db-input">
            </div>
            <div class="db-field">
              <label class="db-label">Nomor Urut (Opsional)</label>
              <input type="number" name="sort_order" min="1" max="99" placeholder="{{ ($globalAspects->max('sort_order') ?? 0) + 1 }}" class="db-input">
            </div>
            <button type="submit" class="db-btn db-btn--primary" style="width:100%;">Tambah Aspek Standar</button>
          </form>
        </div>
      </div>
    </div>

  {{-- ===================================================================== --}}
  {{-- MENTOR: KELOLA CAPAIAN KURIKULUM (MAKSIMAL 5 AKTIF PER MENTOR)        --}}
  {{-- ===================================================================== --}}
  @elseif ($user->canMentor() && $reviewView === 'curriculum')
    <div class="db-grid-split">
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Capaian Kurikulum Pembimbing</h2>
            <div class="db-card__sub">Berlaku untuk seluruh peserta bimbingan {{ $user->mentorProfile?->division_name ?? 'Anda' }}. Maksimal {{ EvaluationAspect::MAX_MENTOR_CURRICULUM }} aspek aktif.</div>
          </div>
          <span class="ui-chip {{ $activeCurriculumCount >= EvaluationAspect::MAX_MENTOR_CURRICULUM ? 'ui-chip--orange' : 'ui-chip--accent' }}">
            {{ $activeCurriculumCount }} / {{ EvaluationAspect::MAX_MENTOR_CURRICULUM }} aktif
          </span>
        </div>

        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th style="width:74px;">Urut</th>
                <th>Nama Capaian Kurikulum</th>
                <th style="width:110px;">Status</th>
                <th style="width:68px;text-align:right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($myCurriculumAspects as $asp)
                <tr>
                  <td colspan="2">
                    <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST" style="display:flex;align-items:center;gap:8px;">
                      @csrf
                      @method('PATCH')
                      <input type="number" name="sort_order" value="{{ $asp->sort_order }}" min="1" max="99" class="db-input" style="width:62px;height:30px;font-size:12px;text-align:center;" aria-label="Urutan">
                      <input type="text" name="name" value="{{ $asp->name }}" required minlength="3" maxlength="160" class="db-input" style="flex:1;height:30px;font-size:13px;" aria-label="Nama capaian kurikulum">
                      <button type="submit" class="db-btn db-btn--sm">Simpan</button>
                    </form>
                  </td>
                  <td>
                    <span class="ui-chip {{ $asp->is_active ? 'ui-chip--ok' : '' }}">{{ $asp->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                  </td>
                  <td style="text-align:right;white-space:nowrap;">
                    <x-db.action-menu :compact="true" :aria-label="'Aksi kurikulum ' . $asp->name" width="248px">
                      <form action="{{ route('dashboard.evaluation-aspects.update', $asp) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="is_active" value="{{ $asp->is_active ? '0' : '1' }}">
                        <x-db.action-item
                          type="submit"
                          :icon="$asp->is_active ? 'ban' : 'circle-check'"
                          :label="$asp->is_active ? 'Nonaktifkan Aspek' : 'Aktifkan Aspek'"
                          :description="$asp->is_active ? 'Sembunyikan dari evaluasi berikutnya' : 'Tampilkan kembali di formulir evaluasi'"
                        />
                      </form>
                      <x-db.action-divider />
                      <form action="{{ route('dashboard.evaluation-aspects.destroy', $asp) }}" method="POST" onsubmit="return openConfirmModal(this, 'Hapus capaian kurikulum ini? Riwayat evaluasi bulanan lama tetap tersimpan utuh.', true)">
                        @csrf
                        @method('DELETE')
                        <x-db.action-item
                          type="submit"
                          icon="trash-2"
                          label="Hapus Kurikulum"
                          description="Riwayat evaluasi lama tetap utuh"
                          :danger="true"
                        />
                      </form>
                    </x-db.action-menu>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="4" style="text-align:center;padding:28px;color:var(--u-muted);">
                    Belum ada aspek Capaian Kurikulum. Tambahkan hingga {{ EvaluationAspect::MAX_MENTOR_CURRICULUM }} aspek kompetensi khusus fungsi Anda (contoh: Pelayanan Administrasi, Pengolahan Data Survei).
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Tambah Capaian Kurikulum</h2>
            <div class="db-card__sub">Slot tersedia: {{ max(0, EvaluationAspect::MAX_MENTOR_CURRICULUM - $activeCurriculumCount) }} dari {{ EvaluationAspect::MAX_MENTOR_CURRICULUM }}</div>
          </div>
        </div>
        <div class="db-card__body">
          @if ($activeCurriculumCount >= EvaluationAspect::MAX_MENTOR_CURRICULUM)
            <div style="padding:14px;border-radius:8px;background:var(--u-fill);font-size:13px;color:var(--u-muted);line-height:1.55;">
              Batas maksimal <strong>{{ EvaluationAspect::MAX_MENTOR_CURRICULUM }} aspek capaian kurikulum aktif</strong> telah tercapai. Nonaktifkan atau hapus salah satu aspek di samping bila ingin menggantinya.
            </div>
          @else
            <form action="{{ route('dashboard.evaluation-aspects.store') }}" method="POST" style="display:grid;gap:12px;">
              @csrf
              <input type="hidden" name="scope" value="CURRICULUM">
              <div class="db-field">
                <label class="db-label">Nama Capaian Kurikulum</label>
                <input type="text" name="name" required minlength="3" maxlength="160" placeholder="Contoh: Pelayanan Administrasi" class="db-input">
              </div>
              <div class="db-field">
                <label class="db-label">Nomor Urut (Opsional)</label>
                <input type="number" name="sort_order" min="1" max="99" placeholder="{{ ($myCurriculumAspects->max('sort_order') ?? 0) + 1 }}" class="db-input">
              </div>
              <button type="submit" class="db-btn db-btn--primary" style="width:100%;">Tambah Capaian Kurikulum</button>
            </form>
          @endif
        </div>
      </div>
    </div>

  {{-- ===================================================================== --}}
  {{-- MENTOR: ANTREAN EVALUASI BULANAN YANG PERLU DINILAI                   --}}
  {{-- ===================================================================== --}}
  @elseif ($user->canMentor() && $reviewView === 'queue')
    <div style="display:grid;gap:18px;">
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Periode Menunggu Penilaian</h2>
            <div class="db-card__sub">Siklus bulanan peserta bimbingan yang sudah terbuka (H-7 sebelum akhir bulan) atau melewati tenggat</div>
          </div>
          <span class="ui-chip {{ $mentorDueQueue->isEmpty() ? 'ui-chip--ok' : 'ui-chip--warn' }}">
            {{ $mentorDueQueue->isEmpty() ? 'Semua beres' : $mentorDueQueue->count() . ' periode' }}
          </span>
        </div>

        @if ($mentorDueQueue->isEmpty())
          <div class="db-empty">Tidak ada evaluasi bulanan yang tertunda untuk peserta bimbingan Anda saat ini.</div>
        @else
          <div class="db-table-wrap">
            <table class="db-table">
              <thead>
                <tr>
                  <th>Peserta</th>
                  <th>Jalur</th>
                  <th>Periode Evaluasi</th>
                  <th>Status</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($mentorDueQueue as $item)
                  @php
                    $qi = $item['intern'];
                    $qs = $item['slot'];
                  @endphp
                  <tr data-searchable-row="{{ $qi->user->name }} {{ $qi->institution?->canonical_name }}">
                    <td>
                      <a href="{{ route('dashboard.interns.show', ['intern' => $qi, 'section' => 'evaluations', 'period' => $qs['period_number']]) }}" style="font-weight:600;color:var(--p-accent);text-decoration:none;">
                        {{ $qi->user->name }}
                      </a>
                      <div style="font-size:12px;color:var(--u-muted);">{{ $qi->institution?->canonical_name ?? '-' }}</div>
                    </td>
                    <td>
                      <span class="ui-chip {{ $qi->admission_track === 'MAGANGHUB_KEMNAKER' ? 'ui-chip--orange' : 'ui-chip--green' }}" style="font-size:11px;">
                        {{ $qi->admission_track === 'MAGANGHUB_KEMNAKER' ? 'Pemagangan Nasional' : 'Magang Mandiri' }}
                      </span>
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
                      <a href="{{ route('dashboard.interns.show', ['intern' => $qi, 'section' => 'evaluations', 'period' => $qs['period_number']]) }}" class="db-btn db-btn--primary db-btn--sm">
                        Nilai Sekarang
                      </a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>

      <!-- Ringkasan Progres Semua Peserta Bimbingan -->
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Progres Evaluasi Seluruh Peserta Bimbingan</h2>
            <div class="db-card__sub">Klik nama peserta untuk membuka halaman detail beserta seluruh histori evaluasi bulanannya</div>
          </div>
          <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum']) }}" class="db-btn db-btn--sm">
            Atur Capaian Kurikulum ({{ $activeCurriculumCount }}/{{ EvaluationAspect::MAX_MENTOR_CURRICULUM }})
          </a>
        </div>
        <div class="db-table-wrap">
          <table class="db-table">
            <thead>
              <tr>
                <th>Peserta</th>
                <th>Periode Magang</th>
                <th>Evaluasi Bulanan</th>
                <th>Rata-rata</th>
                <th style="text-align:right;">Detail</th>
              </tr>
            </thead>
            <tbody>
              @forelse ($mySupervisedInterns as $si)
                @php
                  $sum = $evaluationSummaries->get($si->id);
                  $avg = $sum['avg'] ?? null;
                  $g = $avg !== null ? EvaluationScale::gradeFromAverage($avg) : null;
                @endphp
                <tr data-searchable-row="{{ $si->user->name }} {{ $si->institution?->canonical_name }}">
                  <td>
                    <a href="{{ route('dashboard.interns.show', ['intern' => $si, 'section' => 'evaluations']) }}" style="font-weight:600;color:var(--p-accent);text-decoration:none;">{{ $si->user->name }}</a>
                    <div style="font-size:12px;color:var(--u-muted);">{{ \App\Models\InternProfile::STAGES[$si->stage] }} · {{ $si->institution?->canonical_name ?? '-' }}</div>
                  </td>
                  <td style="font-variant-numeric:tabular-nums;font-size:12.5px;">
                    {{ $si->start_date?->format('d M Y') ?? '-' }} – {{ $si->end_date?->format('d M Y') ?? '-' }}
                  </td>
                  <td style="font-variant-numeric:tabular-nums;">
                    <strong>{{ $sum['completed'] ?? 0 }}</strong> / {{ $sum['total'] ?? 0 }} bulan
                    @if (($sum['overdue'] ?? 0) > 0)
                      <span class="ui-chip ui-chip--danger" style="font-size:11px;margin-left:6px;">{{ $sum['overdue'] }} terlambat</span>
                    @endif
                  </td>
                  <td>
                    @if ($avg !== null)
                      <span class="ui-chip {{ EvaluationScale::toneOf($g) }}">{{ $g }} · {{ number_format($avg, 2) }}/4.00</span>
                    @else
                      <span style="color:var(--u-faint);font-size:12.5px;">Belum ada</span>
                    @endif
                  </td>
                  <td style="text-align:right;">
                    <a href="{{ route('dashboard.interns.show', ['intern' => $si, 'section' => 'evaluations']) }}" class="db-btn db-btn--sm">Buka Histori</a>
                  </td>
                </tr>
              @empty
                <tr><td colspan="5" style="text-align:center;padding:24px;color:var(--u-muted);">Belum ada peserta di bawah bimbingan Anda.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>
    </div>

  {{-- ===================================================================== --}}
  {{-- SUPER ADMIN & MENTOR: FEED RIWAYAT EVALUASI BULANAN                   --}}
  {{-- ===================================================================== --}}
  @elseif (($user->canViewAllOfficeData() && $reviewView === 'evaluations') || ($user->isMentor() && $reviewView === 'history'))
    <div style="display:grid;gap:12px;">
      @forelse ($visibleMonthlyEvaluations as $ev)
        <div class="db-card" data-searchable-row="{{ $ev->intern?->user?->name }} {{ $ev->mentor?->user?->name }}">
          <div class="db-card__head">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              <span class="ui-chip ui-chip--accent">Bulan {{ $ev->period_number }}</span>
              <a href="{{ route('dashboard.interns.show', ['intern' => $ev->intern_id, 'section' => 'evaluations', 'period' => $ev->period_number]) }}" style="font-size:13.5px;font-weight:600;color:var(--p-accent);text-decoration:none;">
                {{ $ev->intern?->user?->name }}
              </a>
              <span style="font-size:12.5px;color:var(--u-muted);">
                · Dinilai {{ $ev->mentor?->user?->name }} ({{ $ev->mentor?->division_name ?? '-' }})
              </span>
            </div>

            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:12px;color:var(--u-muted);font-variant-numeric:tabular-nums;">
                {{ $ev->period_start->format('d M') }} – {{ $ev->period_end->format('d M Y') }}
              </span>
              <span class="ui-chip {{ EvaluationScale::toneOf($ev->grade_summary) }}">
                {{ $ev->grade_summary }} · {{ number_format($ev->score_avg, 2) }}/4.00
              </span>
            </div>
          </div>

          <div class="db-card__body" style="display:grid;gap:10px;">
            <div style="display:flex;flex-wrap:wrap;gap:6px;">
              @foreach ($ev->scores as $sc)
                <span class="ui-chip" style="font-size:11.5px;">
                  {{ $sc->aspect_name_snapshot }}: <strong>{{ $sc->grade }}</strong>
                </span>
              @endforeach
            </div>
            <p style="margin:0;font-size:13px;line-height:1.55;color:var(--u-ink);">"{{ $ev->comment_text }}"</p>
            <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:var(--u-muted);">
              <span>Disimpan {{ $ev->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
              <a href="{{ route('dashboard.interns.show', ['intern' => $ev->intern_id, 'section' => 'evaluations', 'period' => $ev->period_number]) }}" style="color:var(--p-accent);font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:3px;"><span>Lihat Detail Lengkap</span><x-ui.icon name="chevron-right" size="14" class="db-link-chev" /></a>
            </div>
          </div>
        </div>
      @empty
        <div class="db-card"><div class="db-empty">Belum ada evaluasi bulanan yang tercatat pada cakupan akun Anda.</div></div>
      @endforelse

      @if ($visibleMonthlyEvaluations instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $visibleMonthlyEvaluations->total() > 0)
        <div class="db-card" style="overflow:hidden;">
          @include('dashboard.partials.pager', ['paginator' => $visibleMonthlyEvaluations])
        </div>
      @endif
    </div>

  {{-- ===================================================================== --}}
  {{-- SUPER ADMIN & MENTOR: UMPAN BALIK AKHIR PEMBIMBING (INTERN -> MENTOR) --}}
  {{-- ===================================================================== --}}
  @elseif (($user->isKepalaBps() || $user->canMentor()) && $reviewView === 'feedbacks')
    <div style="display:grid;gap:12px;">
      @forelse ($visibleMentorFeedbacks as $fb)
        @php $unlocked = $fb->isUnlockedFor($user); @endphp
        <div class="db-card" data-searchable-row="{{ $fb->intern?->user?->name }} {{ $fb->mentor?->user?->name }}">
          <div class="db-card__head">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
              <span class="ui-chip">Peserta ke Pembimbing</span>
              <a href="{{ route('dashboard.interns.show', ['intern' => $fb->intern_id, 'section' => 'feedback']) }}" style="font-size:13.5px;font-weight:600;color:var(--p-accent);text-decoration:none;">
                {{ $fb->intern?->user?->name }}
              </a>
              <span style="font-size:12.5px;color:var(--u-muted);display:inline-flex;align-items:center;gap:5px;">
                <x-ui.icon name="arrow-right" size="12" />
                <span>{{ $fb->mentor?->user?->name }} ({{ $fb->mentor?->division_name ?? '-' }})</span>
              </span>
            </div>

            <div style="display:flex;align-items:center;gap:8px;">
              @if ($unlocked)
                <span class="ui-chip {{ EvaluationScale::toneOf($fb->grade_summary) }}">
                  {{ $fb->grade_summary }} · {{ number_format($fb->score_avg, 2) }}/4.00
                </span>
              @else
                <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Tersegel hingga magang selesai</span>
              @endif
            </div>
          </div>

          <div class="db-card__body" style="display:grid;gap:10px;">
            @if ($unlocked)
              <div style="display:flex;flex-wrap:wrap;gap:6px;">
                @foreach (($fb->scores ?? []) as $sc)
                  <span class="ui-chip" style="font-size:11.5px;">{{ $sc['label'] ?? $sc['key'] }}: <strong>{{ $sc['grade'] ?? '-' }}</strong></span>
                @endforeach
              </div>
              <p style="margin:0;font-size:13px;line-height:1.55;color:var(--u-ink);">"{{ $fb->comment_text }}"</p>
              <div style="font-size:11.5px;color:var(--u-muted);">Dikirim {{ $fb->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA</div>
            @else
              <div style="padding:12px;border-radius:8px;background:var(--u-fill);font-size:12.5px;color:var(--u-muted);">
                Ulasan akhir peserta disegel otomatis hingga periode magang selesai ({{ $fb->intern?->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}) untuk menjaga objektivitas penilaian.
              </div>
            @endif
          </div>
        </div>
      @empty
        <div class="db-card"><div class="db-empty">Belum ada umpan balik akhir dari peserta.</div></div>
      @endforelse
    </div>

  {{-- ===================================================================== --}}
  {{-- PESERTA: EVALUASI BULANAN SAYA (TRANSPARAN)                           --}}
  {{-- ===================================================================== --}}
  @elseif ($user->isIntern() && $reviewView === 'monthly')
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
                      'COMPLETED' => [$p['evaluation']->grade_summary, EvaluationScale::toneOf($p['evaluation']->grade_summary)],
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

  {{-- ===================================================================== --}}
  {{-- PESERTA: EVALUASI AKHIR PEMBIMBING (1x DI AKHIR MAGANG)               --}}
  {{-- ===================================================================== --}}
  @elseif ($user->isIntern() && $reviewView === 'feedback')
    @php
      $meIntern = $user->internProfile;
      $myFb = $meIntern?->mentorFeedback;
    @endphp
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Evaluasi Akhir Pembimbing</h2>
          <div class="db-card__sub">Diisi 1 kali menjelang akhir masa magang (mulai H-{{ MentorFeedback::OPEN_DAYS_BEFORE_END }} sebelum selesai). Pembimbing baru dapat membacanya setelah magang berakhir.</div>
        </div>
        @if ($myFb)
          <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Sudah Dikirim</span>
        @elseif ($myFeedbackState && $myFeedbackState['can'])
          <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Terbuka</span>
        @else
          <span class="ui-chip">Belum Dibuka</span>
        @endif
      </div>

      <div class="db-card__body" style="display:grid;gap:14px;">
        <div class="db-eval-legend">
          @foreach (EvaluationScale::GRADES as $code => $meta)
            <span><strong>{{ $code }}</strong> = {{ $meta['label'] }}</span>
          @endforeach
        </div>

        @if ($myFb)
          <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;font-size:12.5px;color:var(--u-muted);">
            <span>Pembimbing: <strong style="color:var(--p-heading);">{{ $myFb->mentor?->user?->name ?? '-' }}</strong> · Dikirim {{ $myFb->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
            <span class="ui-chip {{ EvaluationScale::toneOf($myFb->grade_summary) }}">
              {{ $myFb->grade_summary }} · {{ number_format($myFb->score_avg, 2) }}/4.00
            </span>
          </div>
          <div class="db-eval-table-wrap">
            <table class="db-eval-table">
              <thead>
                <tr>
                  <th>Aspek Pembimbingan</th>
                  <th style="width:140px;text-align:right;">Hasil</th>
                </tr>
              </thead>
              <tbody>
                @foreach (($myFb->scores ?? []) as $sc)
                  <tr>
                    <td>{{ $sc['label'] ?? $sc['key'] }}</td>
                    <td style="text-align:right;">
                      <span class="ui-chip {{ EvaluationScale::toneOf($sc['grade'] ?? null) }}">
                        {{ $sc['grade'] ?? '-' }} · {{ EvaluationScale::labelOf($sc['grade'] ?? null) }}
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
          <form action="{{ route('dashboard.evaluations.feedback.store') }}" method="POST" style="display:grid;gap:14px;">
            @csrf
            <div class="db-field">
              <label class="db-label">Pembimbing yang Dinilai</label>
              <input type="text" disabled value="{{ $meIntern?->mentor?->user?->name ?? '-' }} ({{ $meIntern?->mentor?->division_name ?? '-' }})" class="db-input" style="background:var(--u-fill);">
            </div>

            <div class="db-eval-table-wrap">
              <table class="db-eval-table">
                <thead>
                  <tr>
                    <th>Aspek Pembimbingan</th>
                    @foreach ($gradeCodes as $g)
                      <th class="db-eval-col-grade">{{ $g }}</th>
                    @endforeach
                  </tr>
                </thead>
                <tbody>
                  @foreach (MentorFeedback::ASPECTS as $key => $label)
                    @php $picked = old('grades.' . $key); @endphp
                    <tr>
                      <td>{{ $loop->iteration }}. {{ $label }}</td>
                      @foreach ($gradeCodes as $g)
                        <td class="db-eval-col-grade">
                          <label class="db-eval-radio" title="{{ EvaluationScale::labelOf($g) }}">
                            <input type="radio" name="grades[{{ $key }}]" value="{{ $g }}" @checked($picked === $g) required>
                            <span class="db-eval-radio__dot" aria-hidden="true"></span>
                          </label>
                        </td>
                      @endforeach
                    </tr>
                  @endforeach
                </tbody>
              </table>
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
</div>
