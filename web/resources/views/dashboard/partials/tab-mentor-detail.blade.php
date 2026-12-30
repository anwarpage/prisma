{{-- Halaman Detail Mentor Dedicated (Reusable Profile Hero): Profil & Keahlian, Peserta Aktif, Riwayat & Alumni, Umpan Balik Zero-Trust --}}
@php
  use App\Support\EvaluationScale;

  $dm = $detailMentor;
  $dmUser = $dm->user;
  $dmInitials = collect(explode(' ', $dmUser->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  $dmWa = $dmUser->phone ? 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D+/', '', $dmUser->phone)) : null;

  $backUrl = $user->canViewAllOfficeData()
      ? route('dashboard', ['tab' => 'mentors'])
      : route('dashboard', ['tab' => 'overview']);
  $backLabel = $user->canViewAllOfficeData() ? 'Kembali ke Data Mentor' : 'Kembali ke Ringkasan';

  $mentorKpis = [];
  if ($canViewInternGroups) {
      $mentorKpis[] = [
          'label' => 'Bimbingan Aktif',
          'value' => (string) $detailMentorActiveInterns->count(),
          'suffix' => 'peserta',
      ];
      $mentorKpis[] = [
          'label' => 'Alumni & Riwayat',
          'value' => (string) $detailMentorAlumniEntries->count(),
          'suffix' => 'orang',
      ];
  }
  if ($canViewMentorFeedback) {
      $fbGrade = $detailMentorFeedbackAvg !== null ? EvaluationScale::gradeFromAverage($detailMentorFeedbackAvg) : null;
      $mentorKpis[] = [
          'label' => 'Predikat Pembimbing',
          'value' => EvaluationScale::labelOf($fbGrade),
      ];
  }

  $mentorTabs = [
      [
          'label' => 'Profil & Keahlian',
          'href' => route('dashboard.mentors.show', ['mentor' => $dm, 'section' => 'profile']),
          'active' => $detailMentorSection === 'profile',
      ],
  ];
  if ($canViewInternGroups) {
      $mentorTabs[] = [
          'label' => 'Peserta Aktif',
          'href' => route('dashboard.mentors.show', ['mentor' => $dm, 'section' => 'active_interns']),
          'active' => $detailMentorSection === 'active_interns',
          'count' => $detailMentorActiveInterns->count(),
      ];
      $mentorTabs[] = [
          'label' => 'Riwayat & Alumni',
          'href' => route('dashboard.mentors.show', ['mentor' => $dm, 'section' => 'alumni']),
          'active' => $detailMentorSection === 'alumni',
          'count' => $detailMentorAlumniEntries->count(),
      ];
  }
  if ($canViewMentorFeedback) {
      $mentorTabs[] = [
          'label' => 'Umpan Balik Peserta',
          'href' => route('dashboard.mentors.show', ['mentor' => $dm, 'section' => 'feedback']),
          'active' => $detailMentorSection === 'feedback',
          'count' => $detailMentorFeedbacks->count(),
      ];
  }

  $today = today();
@endphp

<div style="display:grid;gap:20px;">
  @if (! $dmUser->is_active)
    <div class="db-banner db-banner--warn" role="status">
      <span><strong>Akun Pembimbing Nonaktif (Arsip):</strong> Akun pegawai ini sudah dinonaktifkan{{ $dmUser->deactivation_reason ? ' (' . $dmUser->deactivation_reason . ')' : '' }}. Seluruh riwayat bimbingan tetap tersimpan utuh.</span>
    </div>
  @endif

  <!-- Top Return & Action Strip (Reusable Component) -->
  <x-db.detail-header
    :back-url="$backUrl"
    :back-label="$backLabel"
    :contact-name="$dmUser->name"
    :whatsapp-url="$dmWa"
    :phone="$dmUser->phone"
    :email="$dmUser->email"
  >
    @if ($isSelfMentor)
      <a href="{{ route('dashboard', ['tab' => 'profile']) }}" class="db-btn db-btn--sm">
        Kelola di Akun Saya
      </a>
    @endif
    @if ($canManageMentor && $dmUser->is_active)
      <a href="{{ route('dashboard', ['tab' => 'mentors', 'view' => 'grouping']) }}" class="db-btn db-btn--primary db-btn--sm">
        <x-ui.icon name="users" size="14" />
        <span>Atur Pengelompokan</span>
      </a>
    @endif
  </x-db.detail-header>

  <!-- Profile Hero Card (Reusable Component) -->
  <x-db.profile-hero
    :name="$dmUser->name"
    :photo-url="$dmUser->photo_url"
    :initials="$dmInitials"
    :kpis="$mentorKpis"
    kpis-label="Ringkasan pembimbingan"
    :tabs="$mentorTabs"
    tabs-label="Bagian detail pembimbing"
  >
    <x-slot:badges>
      <span class="ui-chip ui-chip--sky">{{ $dm->division_name }}</span>
      @if ($dmUser->isDualHatMentor())
        <span class="ui-chip ui-chip--accent">{{ $dmUser->shortRoleLabel() }}</span>
      @endif
      @if (! $dmUser->is_active)
        <span class="ui-chip ui-chip--warn">Nonaktif</span>
      @endif
    </x-slot:badges>

    <x-slot:subtitle>
      {{ $dm->position ?: 'Pembimbing Fungsi ' . $dm->division_name }}@if ($dm->last_education)<span class="db-detail-identity__sep">·</span><span>{{ $dm->last_education }}</span>@endif
    </x-slot:subtitle>

    <x-slot:meta>
      <div>
        <dt>NIP</dt>
        <dd style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
          <span style="font-family:var(--font-mono);">{{ $dm->nip ?: 'Belum diisi' }}</span>
          @if ($dm->nip)
            <button type="button" class="db-btn db-btn--sm" style="height:22px;padding:0 7px;font-size:11px;" data-copy="{{ $dm->nip }}" onclick="copyCredential(this)">Salin</button>
          @endif
        </dd>
      </div>
      <div>
        <dt>Divisi / Fungsi Penempatan</dt>
        <dd>{{ $dm->division_name }}</dd>
      </div>
      <div>
        <dt>Email Dinas</dt>
        <dd style="word-break:break-word;">{{ $dmUser->email }}</dd>
      </div>
      <div>
        <dt>No. WhatsApp</dt>
        <dd style="font-family:var(--font-mono);">{{ $dmUser->phone ?: 'Belum diisi' }}</dd>
      </div>
    </x-slot:meta>

    @if (! $canViewMentorFeedback && $user->canViewAllOfficeData())
      <x-slot:tabNote>
        <span style="font-size:12px;color:var(--u-muted);padding:10px 0;">Umpan balik peserta bersifat Zero-Trust (hanya dapat diakses Kepala BPS dan pembimbing terkait).</span>
      </x-slot:tabNote>
    @endif
  </x-db.profile-hero>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
    <!-- SECTION 1: PROFIL & KEAHLIAN -->
    @if ($detailMentorSection === 'profile')
      <div class="db-detail-profile-grid">
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Identitas Dinas &amp; Keahlian</h2>
              <div class="db-card__sub">Informasi kepegawaian, kontak dinas, dan kompetensi pembimbingan</div>
            </div>
            @if ($isSelfMentor)
              <a href="{{ route('dashboard', ['tab' => 'profile']) }}" class="db-btn db-btn--sm">Edit Profil</a>
            @endif
          </div>
          <div class="db-card__body" style="display:grid;gap:20px;">
            <div class="db-detail-bio-group">
              <div class="db-detail-bio-group__label">Kepegawaian &amp; Penempatan</div>
              <dl class="db-kv">
                <div>
                  <dt>NIP</dt>
                  <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $dm->nip ?: '-' }}</dd>
                </div>
                <div>
                  <dt>Divisi / Fungsi</dt>
                  <dd>{{ $dm->division_name }}</dd>
                </div>
                <div>
                  <dt>Jabatan</dt>
                  <dd>{{ $dm->position ?: '-' }}</dd>
                </div>
                <div>
                  <dt>Pendidikan Terakhir</dt>
                  <dd>{{ $dm->last_education ?: '-' }}</dd>
                </div>
              </dl>
            </div>

            <div class="db-detail-bio-group">
              <div class="db-detail-bio-group__label">Kontak Resmi</div>
              <dl class="db-kv">
                <div>
                  <dt>Email Dinas</dt>
                  <dd style="word-break:break-word;">{{ $dmUser->email }}</dd>
                </div>
                <div>
                  <dt>No. WhatsApp / Telepon</dt>
                  <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $dmUser->phone ?: '-' }}</dd>
                </div>
              </dl>
            </div>

            <div class="db-detail-bio-group">
              <div class="db-detail-bio-group__label">Bidang Keahlian</div>
              @if (! empty($dm->expertise_tags))
                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                  @foreach ($dm->expertise_tags as $tag)
                    <span class="ui-chip">{{ $tag }}</span>
                  @endforeach
                </div>
              @else
                <div style="font-size:13px;color:var(--u-muted);">Belum ada bidang keahlian yang ditambahkan.</div>
              @endif
            </div>
          </div>
        </div>

        <div style="display:grid;gap:16px;align-content:start;">
          <!-- Aspek Kurikulum Pribadi Pembimbing -->
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Aspek Kurikulum Pembimbing</h2>
                <div class="db-card__sub">Kriteria penilaian tambahan khusus peserta bimbingan ini</div>
              </div>
              @if ($isSelfMentor)
                <a href="{{ route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum']) }}" class="db-btn db-btn--sm">Kelola</a>
              @endif
            </div>
            <div class="db-card__body">
              @if ($dm->curriculumAspects->isNotEmpty())
                <div style="display:grid;gap:8px;">
                  @foreach ($dm->curriculumAspects as $asp)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;">
                      <div>
                        <div style="font-weight:500;color:var(--p-heading);">{{ $asp->name }}</div>
                        @if ($asp->description)
                          <div style="font-size:11.5px;color:var(--u-muted);margin-top:2px;">{{ $asp->description }}</div>
                        @endif
                      </div>
                      <span class="ui-chip {{ $asp->is_active ? 'ui-chip--ok' : '' }}" style="font-size:11px;">{{ $asp->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                  @endforeach
                </div>
              @else
                <div style="font-size:13px;color:var(--u-muted);">Belum menetapkan aspek kurikulum pribadi (menggunakan 8 aspek standar kantor).</div>
              @endif
            </div>
          </div>

          <!-- Pengelolaan Penempatan Divisi & Akun (khusus ADMIN & SUPER_ADMIN) -->
          @if ($canManageMentor)
            <div class="db-card">
              <div class="db-card__head">
                <div>
                  <h2 class="db-card__title">Penempatan Divisi &amp; Tata Kelola</h2>
                  <div class="db-card__sub">Atur ulang divisi penempatan saat rolling pegawai</div>
                </div>
                <a href="{{ route('dashboard', ['tab' => 'settings', 'section' => 'office']) }}" class="db-btn db-btn--ghost db-btn--sm">Master Divisi</a>
              </div>
              <div class="db-card__body" style="display:grid;gap:14px;">
                <form action="{{ route('dashboard.mentors.division', $dm) }}" method="POST" style="display:grid;gap:12px;">
                  @csrf
                  @method('PATCH')
                  <input type="hidden" name="redirect_to" value="mentor-detail">
                  <div class="db-field">
                    <label class="db-label" for="mentorDetailDivSelect">Divisi / Fungsi Penempatan</label>
                    <select id="mentorDetailDivSelect" name="division_id" class="db-select">
                      <option value="">-- Belum ditetapkan --</option>
                      @foreach (($activeDivisions ?? collect()) as $div)
                        <option value="{{ $div->id }}" @selected((int) $dm->division_id === (int) $div->id)>{{ $div->name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                    <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan Divisi</button>
                    <a href="{{ route('dashboard', ['tab' => 'users', 'user_role' => $dmUser->role]) }}" class="db-btn db-btn--ghost db-btn--sm">Kelola Akun &amp; Offboarding</a>
                  </div>
                </form>

                @if ($canDeleteMentor)
                  <div style="border-top:1px solid var(--u-line-soft);padding-top:12px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <div style="font-size:12px;color:var(--u-muted);">Akun belum pernah dipakai dan tanpa riwayat.</div>
                    <form action="{{ route('dashboard.mentors.destroy', $dm) }}" method="POST" onsubmit="return openConfirmModal(this, 'Hapus permanen akun pembimbing ini? Hanya untuk akun salah input tanpa riwayat.', true)">
                      @csrf
                      @method('DELETE')
                      <input type="hidden" name="redirect_tab" value="mentors">
                      <button type="submit" class="db-btn db-btn--danger db-btn--sm">Hapus Akun Kosong</button>
                    </form>
                  </div>
                @endif
              </div>
            </div>
          @endif
        </div>
      </div>
    @endif

    <!-- SECTION 2: PESERTA AKTIF -->
    @if ($detailMentorSection === 'active_interns' && $canViewInternGroups)
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Peserta Bimbingan Aktif ({{ $detailMentorActiveInterns->count() }})</h2>
            <div class="db-card__sub">Peserta magang yang sedang berjalan di bawah bimbingan {{ $dmUser->name }}</div>
          </div>
          @if ($canManageMentor)
            <a href="{{ route('dashboard', ['tab' => 'mentors', 'view' => 'grouping']) }}" class="db-btn db-btn--primary db-btn--sm">
              <x-ui.icon name="users" size="14" />
              <span>Atur Pengelompokan</span>
            </a>
          @endif
        </div>

        @if ($detailMentorActiveInterns->isEmpty())
          <div class="db-empty">Belum ada peserta aktif yang sedang dibimbing saat ini.</div>
        @else
          <div class="db-table-wrap">
            <table class="db-table">
              <thead>
                <tr>
                  <th>Peserta</th>
                  <th>Institusi &amp; Jurusan</th>
                  <th>Periode</th>
                  <th style="width:130px;">Progres</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($detailMentorActiveInterns as $mi)
                  @php
                    $miInitials = collect(explode(' ', $mi->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                    $hasDates = (bool) ($mi->start_date && $mi->end_date);
                    $totalDays = $hasDates ? max(1, (int) $mi->start_date->diffInDays($mi->end_date) + 1) : 1;
                    $doneDays = $hasDates ? max(0, min($totalDays, (int) $mi->start_date->diffInDays($today, false) + 1)) : 0;
                    $pct = $hasDates ? (int) round(($doneDays / $totalDays) * 100) : 0;
                  @endphp
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                        @if ($mi->photo_url)
                          <img src="{{ $mi->photo_url }}" alt="{{ $mi->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" class="db-avatar-portrait">
                        @else
                          <span class="ui-avatar db-avatar-portrait-fallback">{{ $miInitials }}</span>
                        @endif
                        <div style="min-width:0;">
                          <a href="{{ route('dashboard.interns.show', $mi) }}" class="db-row-name">{{ $mi->user->name }}</a>
                          <div style="font-size:11.5px;color:var(--u-muted);font-family:var(--font-mono);">{{ $mi->nim_nisn ?: '-' }}</div>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div style="font-size:13px;color:var(--p-body);">{{ $mi->institution?->canonical_name ?? '-' }}</div>
                      <div style="font-size:12px;color:var(--u-muted);">{{ $mi->major?->canonical_name ?? '' }}</div>
                    </td>
                    <td style="font-size:12.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;white-space:nowrap;">
                      {{ $mi->start_date?->format('d M Y') ?? '-' }} – {{ $mi->end_date?->format('d M Y') ?? '-' }}
                    </td>
                    <td>
                      <div style="font-size:11.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;margin-bottom:4px;">{{ $pct }}%</div>
                      <div class="db-bar db-bar--ok"><span style="width:{{ $pct }}%;"></span></div>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                      <div style="display:inline-flex;align-items:center;gap:6px;">
                        <a href="{{ route('dashboard.interns.show', $mi) }}" class="db-btn db-btn--sm">Detail</a>
                        @if ($canManageMentor)
                          <form action="{{ route('dashboard.mentors.placement', $mi) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Keluarkan ' . $mi->user->name . ' dari bimbingan ' . $dmUser->name . '?') }})">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="mentor_id" value="">
                            <input type="hidden" name="redirect_to" value="mentor-detail">
                            <input type="hidden" name="redirect_mentor_id" value="{{ $dm->id }}">
                            <button type="submit" class="db-btn db-btn--ghost db-btn--sm" style="color:var(--db-danger);">Lepas</button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    @endif

    <!-- SECTION 3: RIWAYAT & ALUMNI BIMBINGAN -->
    @if ($detailMentorSection === 'alumni' && $canViewInternGroups)
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Riwayat &amp; Alumni Bimbingan ({{ $detailMentorAlumniEntries->count() }})</h2>
            <div class="db-card__sub">Arsip peserta alumni dan mantan bimbingan yang pernah dibimbing oleh {{ $dmUser->name }}</div>
          </div>
        </div>

        @if ($detailMentorAlumniEntries->isEmpty())
          <div class="db-empty">Belum ada riwayat alumni atau mantan bimbingan pada pembimbing ini.</div>
        @else
          <div class="db-table-wrap">
            <table class="db-table">
              <thead>
                <tr>
                  <th>Peserta</th>
                  <th>Institusi &amp; Program</th>
                  <th>Periode Magang</th>
                  <th>Keterangan</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($detailMentorAlumniEntries as $entry)
                  @php
                    $ai = $entry['intern'];
                    $ah = $entry['history'];
                    $aiInitials = collect(explode(' ', $ai->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
                  @endphp
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                        @if ($ai->photo_url)
                          <img src="{{ $ai->photo_url }}" alt="{{ $ai->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" class="db-avatar-portrait">
                        @else
                          <span class="ui-avatar db-avatar-portrait-fallback">{{ $aiInitials }}</span>
                        @endif
                        <div style="min-width:0;">
                          <a href="{{ route('dashboard.interns.show', $ai) }}" class="db-row-name">{{ $ai->user->name }}</a>
                          <div style="font-size:11.5px;color:var(--u-muted);font-family:var(--font-mono);">{{ $ai->nim_nisn ?: '-' }}</div>
                        </div>
                      </div>
                    </td>
                    <td>
                      <div style="font-size:13px;color:var(--p-body);">{{ $ai->institution?->canonical_name ?? '-' }}</div>
                      <div style="font-size:12px;color:var(--u-muted);">{{ $ai->track_label }}</div>
                    </td>
                    <td style="font-size:12.5px;color:var(--u-muted);font-variant-numeric:tabular-nums;white-space:nowrap;">
                      <div>{{ $ai->start_date?->format('d M Y') ?? '-' }} – {{ $ai->end_date?->format('d M Y') ?? '-' }}</div>
                      @if ($ah)
                        <div style="font-size:11px;margin-top:2px;">
                          Dibimbing: {{ $ah->assigned_at?->format('d M Y') ?? '-' }}{{ $ah->unassigned_at ? ' – ' . $ah->unassigned_at->format('d M Y') : '' }}
                        </div>
                      @endif
                    </td>
                    <td>
                      <span class="ui-chip {{ $entry['relation_tone'] }}">{{ $entry['relation_label'] }}</span>
                    </td>
                    <td style="text-align:right;white-space:nowrap;">
                      <a href="{{ route('dashboard.interns.show', $ai) }}" class="db-btn db-btn--sm">Detail</a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      </div>
    @endif

    <!-- SECTION 4: UMPAN BALIK PESERTA (ZERO-TRUST BLIND REVIEW) -->
    @if ($detailMentorSection === 'feedback' && $canViewMentorFeedback)
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Umpan Balik Peserta ({{ $detailMentorFeedbacks->count() }})</h2>
            <div class="db-card__sub">
              @if ($user->isKepalaBps())
                Pemantauan eksklusif Kepala BPS (menampilkan ulasan tersegel maupun terbuka untuk {{ $dmUser->name }}).
              @else
                Evaluasi akhir dari peserta bimbingan Anda. Ulasan peserta aktif tetap tersegel hingga masa magangnya selesai.
              @endif
            </div>
          </div>
          @if ($detailMentorFeedbackAvg !== null)
            @php $avgGrade = EvaluationScale::gradeFromAverage($detailMentorFeedbackAvg); @endphp
            <span class="ui-chip {{ EvaluationScale::toneOf($avgGrade) }}">
              Rata-rata: {{ EvaluationScale::labelOf($avgGrade) }}
            </span>
          @endif
        </div>

        <div class="db-card__body" style="display:grid;gap:14px;">
          @forelse ($detailMentorFeedbacks as $fb)
            @php $unlocked = $fb->isUnlockedFor($user); @endphp
            <div style="padding:14px 16px;border-radius:10px;border:1px solid var(--u-line-soft);background:var(--u-fill);display:grid;gap:10px;">
              <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                <div>
                  <strong style="font-size:13.5px;color:var(--p-heading);">{{ $fb->intern?->user?->name ?? 'Peserta' }}</strong>
                  <div style="font-size:12px;color:var(--u-muted);">
                    {{ $fb->intern?->institution?->canonical_name ?? '-' }} · Dikirim {{ $fb->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') }}
                  </div>
                </div>
                @if ($unlocked)
                  <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                    <span class="ui-chip {{ EvaluationScale::toneOf($fb->grade_summary) }}">
                      {{ EvaluationScale::labelOf($fb->grade_summary) }}
                    </span>
                    @if ($user->isKepalaBps() && $fb->intern?->is_current)
                      <span class="ui-chip ui-chip--warn" style="font-size:11px;">Tersegel bagi pembimbing</span>
                    @endif
                  </div>
                @else
                  <span class="ui-chip ui-chip--warn"><span class="ui-dot"></span>Tersegel hingga magang selesai</span>
                @endif
              </div>

              @if ($unlocked)
                @if (! empty($fb->scores))
                  <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    @foreach ($fb->scores as $sc)
                      <span class="ui-chip {{ EvaluationScale::toneOf($sc['grade'] ?? null) }}" style="font-size:11px;">
                        {{ $sc['label'] ?? $sc['key'] }}: <strong>{{ EvaluationScale::labelOf($sc['grade'] ?? null) }}</strong>
                      </span>
                    @endforeach
                  </div>
                @endif
                @if ($fb->comment_text)
                  <div style="font-size:13px;line-height:1.55;color:var(--u-ink);padding:10px 12px;border-radius:8px;background:var(--p-surface);border:1px solid var(--u-line-soft);white-space:pre-line;">{{ $fb->comment_text }}</div>
                @endif
              @else
                <div style="font-size:12.5px;color:var(--u-muted);">
                  Isi penilaian dan komentar peserta ini baru akan terbuka secara otomatis setelah masa magangnya selesai ({{ $fb->intern?->end_date?->format('d M Y') ?? '-' }}).
                </div>
              @endif
            </div>
          @empty
            <div class="db-empty">Belum ada umpan balik peserta yang masuk untuk pembimbing ini.</div>
          @endforelse
        </div>
      </div>
    @endif
  </div>
</div>
