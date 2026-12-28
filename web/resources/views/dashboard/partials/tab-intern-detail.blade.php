{{-- Halaman Detail Peserta Dedicated: Biodata, Berkas, Histori Evaluasi Bulanan, Proyek Akhir, Umpan Balik --}}
@php
  use App\Support\EvaluationScale;

  $di = $detailIntern;
  $diInitials = collect(explode(' ', $di->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
  $diStageTone = $di->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky';
  $diWa = $di->phone ? 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D+/', '', $di->phone)) : null;
  $diAvg = $detailEvalSummary['avg'];
  $diGrade = $diAvg !== null ? EvaluationScale::gradeFromAverage($diAvg) : null;
  $periods = $detailEvalSummary['periods'];
  $backUrl = $user->isIntern() ? route('dashboard', ['tab' => 'overview']) : route('dashboard', ['tab' => 'interns']);

  $internKpis = [];
  if ($canViewEvaluations) {
      $internKpis[] = [
          'label' => 'Indeks Evaluasi',
          'value' => $diAvg !== null ? number_format($diAvg, 2) : '–',
          'suffix' => $diAvg !== null ? '(' . $diGrade . ')' : null,
      ];
      $internKpis[] = [
          'label' => 'Evaluasi Bulanan',
          'value' => (string) $detailEvalSummary['completed'],
          'suffix' => '/' . $detailEvalSummary['total'] . ' bln',
      ];
      if ($canViewFeedback) {
          $internKpis[] = [
              'label' => 'Umpan Balik',
              'value' => $di->mentorFeedback ? 'Terkirim' : 'Belum',
          ];
      }
  }

  $internTabs = [
      [
          'label' => 'Profil & Berkas',
          'href' => route('dashboard.interns.show', ['intern' => $di, 'section' => 'profile']),
          'active' => $detailSection === 'profile',
      ],
      [
          'label' => 'Absen & Logbook',
          'href' => route('dashboard.interns.show', ['intern' => $di, 'section' => 'logbooks']),
          'active' => $detailSection === 'logbooks',
          'count' => $detailLogbookTotalCount ?? 0,
      ],
  ];
  if ($canViewEvaluations) {
      $internTabs[] = [
          'label' => 'Evaluasi Bulanan',
          'href' => route('dashboard.interns.show', ['intern' => $di, 'section' => 'evaluations']),
          'active' => $detailSection === 'evaluations',
          'count' => $detailEvalSummary['completed'] . '/' . $detailEvalSummary['total'],
      ];
  }
  if ($di->has_project) {
      $internTabs[] = [
          'label' => 'Proyek Akhir',
          'href' => route('dashboard.interns.show', ['intern' => $di, 'section' => 'projects']),
          'active' => $detailSection === 'projects',
          'count' => $di->projects->count(),
      ];
  }
  if ($canViewFeedback) {
      $internTabs[] = [
          'label' => 'Umpan Balik Pembimbing',
          'href' => route('dashboard.interns.show', ['intern' => $di, 'section' => 'feedback']),
          'active' => $detailSection === 'feedback',
      ];
  }
  $canOpenMentorDetail = $di->mentor !== null && (
      $user->canViewAllOfficeData()
      || ($user->isMentor() && (int) $user->mentorProfile?->id === (int) $di->mentor_id)
      || ($user->isIntern() && (int) $user->internProfile?->id === (int) $di->id)
  );
@endphp

<div style="display:grid;gap:20px;">
  @if (! empty($isFormerMentor))
    <div class="db-banner db-banner--info" role="status">
      <span><strong>Riwayat Bimbingan (Mode Baca):</strong> Peserta ini pernah Anda bimbing dan saat ini tercatat di bawah pembimbing lain. Anda tetap dapat melihat riwayat profil, logbook, proyek, dan evaluasi secara baca-saja.</span>
    </div>
  @endif

  <!-- Top Return & Action Strip -->
  <x-db.detail-header
    :back-url="$backUrl"
    :back-label="$user->isIntern() ? 'Kembali ke Ringkasan' : 'Kembali ke Data Peserta'"
    :contact-name="$di->user->name"
    :whatsapp-url="$diWa"
    :phone="$di->phone"
    :email="$di->user?->email"
  >
    @if ($canSubmitEvaluation && $detailEvalSummary['next_due'])
      <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'evaluations', 'period' => $detailEvalSummary['next_due']['period_number']]) }}" class="db-btn db-btn--primary db-btn--sm">
        Nilai {{ $detailEvalSummary['next_due']['label'] }}
      </a>
    @endif
  </x-db.detail-header>

  <!-- Profile Hero Card (Reusable Component) -->
  <x-db.profile-hero
    :name="$di->user->name"
    :photo-url="$di->photo_url"
    :initials="$diInitials"
    :kpis="$internKpis"
    kpis-label="Ringkasan evaluasi peserta"
    :tabs="$internTabs"
    tabs-label="Bagian detail peserta"
  >
    <x-slot:badges>
      <span class="ui-chip {{ $diStageTone }}"><span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$di->stage] }}</span>
    </x-slot:badges>

    <x-slot:subtitle>
      {{ $di->institution?->canonical_name ?? 'Institusi belum diisi' }}@if ($di->major)<span class="db-detail-identity__sep">·</span><span>{{ $di->major->canonical_name }}</span>@endif
    </x-slot:subtitle>

    <x-slot:meta>
      <div>
        <dt>NIM / NISN</dt>
        <dd style="font-family:var(--font-mono);">{{ $di->nim_nisn ?: 'Belum diisi' }}</dd>
      </div>
      <div>
        <dt>Program</dt>
        <dd>{{ $di->track_label }}</dd>
      </div>
      <div>
        <dt>Pembimbing BPS</dt>
        <dd>
          @if ($di->mentor && $canOpenMentorDetail)
            <a href="{{ route('dashboard.mentors.show', $di->mentor) }}" style="color:var(--p-accent);text-decoration:none;font-weight:600;">{{ $di->mentor->user->name }}</a>
            <span style="color:var(--u-muted);font-weight:400;">({{ $di->mentor->division_name }})</span>
          @elseif ($di->mentor)
            {{ $di->mentor->user->name }}
            <span style="color:var(--u-muted);font-weight:400;">({{ $di->mentor->division_name }})</span>
          @else
            Belum ditetapkan
          @endif
        </dd>
      </div>
      <div>
        <dt>Periode Magang</dt>
        <dd style="font-variant-numeric:tabular-nums;">
          {{ $di->start_date?->format('d M Y') ?? '-' }} – {{ $di->end_date?->format('d M Y') ?? '-' }}
          @if ($di->duration_days)
            <span style="color:var(--u-muted);font-weight:400;">({{ $di->duration_days }} hari)</span>
          @endif
        </dd>
      </div>
    </x-slot:meta>

    @if (! $canViewEvaluations)
      <x-slot:tabNote>
        <span style="font-size:12px;color:var(--u-muted);padding:10px 0;">Data evaluasi hanya dapat diakses oleh Super Admin, pembimbing terkait, dan peserta bersangkutan.</span>
      </x-slot:tabNote>
    @endif
  </x-db.profile-hero>

  <div data-prisma-swap="body" style="display:grid;gap:20px;">
  <!-- SECTION 1: PROFIL & BERKAS -->
  @if ($detailSection === 'profile')
    <div class="db-detail-profile-grid">
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Biodata &amp; Kontak Peserta</h2>
            <div class="db-card__sub">Data diri, domisili, dan kontak darurat</div>
          </div>
          @if ($user->isIntern() && ! $isLockedIntern)
            <a href="{{ route('dashboard', ['tab' => 'profile']) }}" class="db-btn db-btn--sm">
              Kelola di Akun Saya
            </a>
          @elseif (! $user->isIntern() && $canEditIntern)
            <button type="button" class="db-btn db-btn--sm" onclick="openModal('modalEditInternBiodata')">
              Edit Biodata
            </button>
          @endif
        </div>
        <div class="db-card__body" style="display:grid;gap:20px;">
          <div class="db-detail-bio-group">
            <div class="db-detail-bio-group__label">Kontak</div>
            <dl class="db-kv">
              <div>
                <dt>Email Akun</dt>
                <dd style="word-break:break-word;">{{ $di->user->email }}</dd>
              </div>
              <div>
                <dt>No. WhatsApp / Telepon</dt>
                <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $di->phone ?: '-' }}</dd>
              </div>
            </dl>
          </div>

          <div class="db-detail-bio-group">
            <div class="db-detail-bio-group__label">Data Pribadi</div>
            <dl class="db-kv">
              <div>
                <dt>Jenis Kelamin</dt>
                <dd>{{ $di->gender === 'L' ? 'Laki-laki' : ($di->gender === 'P' ? 'Perempuan' : '-') }}</dd>
              </div>
              <div>
                <dt>Semester / Kelas</dt>
                <dd>{{ $di->semester ? 'Semester ' . $di->semester : '-' }}</dd>
              </div>
              <div>
                <dt>Tempat &amp; Tanggal Lahir</dt>
                <dd>
                  @php
                    $birthParts = array_filter([$di->birth_place, $di->birth_date?->locale('id')->translatedFormat('d F Y')]);
                  @endphp
                  {{ $birthParts ? implode(', ', $birthParts) : '-' }}
                </dd>
              </div>
              <div>
                <dt>Alamat Domisili</dt>
                <dd>{{ $di->address ?: '-' }}</dd>
              </div>
            </dl>
          </div>

          <div class="db-detail-bio-group">
            <div class="db-detail-bio-group__label">Akademik &amp; Kontak Darurat</div>
            <dl class="db-kv">
              <div>
                <dt>Kontak Darurat (Orang Tua / Wali)</dt>
                <dd>
                  {{ $di->emergency_contact_name ?: '-' }}
                  @if ($di->emergency_contact_phone)
                    <div style="font-family:var(--font-mono);font-size:12px;color:var(--u-muted);margin-top:2px;">{{ $di->emergency_contact_phone }}</div>
                  @endif
                </dd>
              </div>
              <div>
                <dt>Dosen / Guru Pembimbing</dt>
                <dd>
                  {{ $di->supervisor_name ?: '-' }}
                  @if ($di->supervisor_contact)
                    <div style="font-size:12px;color:var(--u-muted);word-break:break-word;margin-top:2px;">{{ $di->supervisor_contact }}</div>
                  @endif
                </dd>
              </div>
            </dl>
          </div>
        </div>
      </div>

      <div style="display:grid;gap:16px;">
        <!-- Dokumen Peserta -->
        @php
          $hasUnifiedCvDoc = $di->cv_file_path && $di->letters->contains(
              fn ($l) => $l->type === 'CV_RESUME' && $l->file_path === $di->cv_file_path
          );
          $internDocPreset = [
              'intern_id' => (int) $di->id,
              'intern_name' => (string) $di->user->name,
              'institution_id' => $di->institution_id ? (int) $di->institution_id : null,
              'redirect_to' => 'intern-detail',
              'redirect_intern_id' => (int) $di->id,
          ];
        @endphp
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Dokumen Peserta</h2>
              <div class="db-card__sub">Surat resmi, CV, dan berkas terkait periode magang ini</div>
            </div>
            @if (! empty($canUploadDocumentForIntern))
              <button type="button" class="db-btn db-btn--sm" onclick="openLetterFormModal(null, {{ Js::from($internDocPreset) }})">
                <x-ui.icon name="plus" size="14" />
                <span>Tambah Dokumen</span>
              </button>
            @endif
          </div>
          <div class="db-card__body">
            @if ($di->letters->isNotEmpty() || ($di->cv_file_path && ! $hasUnifiedCvDoc))
              <div class="db-intern-doc-list">
                @if ($di->cv_file_path && ! $hasUnifiedCvDoc)
                  <div class="db-intern-doc-row">
                    <div class="db-intern-doc-row__main">
                      <span class="db-doc-icon db-doc-icon--pdf" style="width:30px;height:30px;border-radius:8px;">
                        <x-ui.icon name="file-pdf-box" size="18" />
                      </span>
                      <div style="min-width:0;flex:1;">
                        <button
                          type="button"
                          class="db-doc-title-btn"
                          style="font-size:13px;"
                          onclick="openPdfPreview({{ Js::from(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $di->id])) }}, {{ Js::from('CV ' . $di->user->name) }}, {{ Js::from(route('dashboard.archives.download', ['type' => 'cv', 'id' => $di->id])) }})"
                        >CV {{ $di->user->name }}</button>
                        <div class="db-intern-doc-row__meta">
                          <span class="ui-chip ui-chip--green" style="font-size:10.5px;">Curriculum Vitae</span>
                          <span>PDF Lokal</span>
                        </div>
                      </div>
                    </div>
                    <a href="{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $di->id]) }}" class="db-btn db-btn--ghost db-btn--sm" title="Unduh CV">
                      <x-ui.icon name="download" size="14" />
                    </a>
                  </div>
                @endif

                @foreach ($di->letters as $l)
                  @php
                    $lHasFile = $l->hasLocalFile();
                    $lHasDrive = $l->hasExternalUrl();
                    $lPreview = $lHasFile ? route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) : null;
                    $lDownload = $lHasFile ? route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) : null;
                    $lDrive = $lHasDrive ? $l->external_url : null;
                    $lDate = $l->letter_date?->format('d M Y') ?? $l->uploaded_at?->format('d M Y') ?? '—';
                    $lCanManage = $l->canBeManagedBy($user);
                    $lTypeTone = \App\Models\InternshipLetter::typeTone($l->type);
                    $lEditPayload = [
                        'id' => $l->id,
                        'title' => $l->display_title,
                        'letter_number' => $l->letter_number,
                        'type' => $l->type,
                        'institution_id' => $l->institution_id,
                        'letter_date' => $l->letter_date?->toDateString(),
                        'notes' => $l->notes,
                        'has_file' => $lHasFile,
                        'external_url' => $l->external_url,
                        'storage_mode' => $l->storage_mode ?: \App\Models\InternshipLetter::resolveStorageMode($l->file_path, $l->external_url),
                        'intern_ids' => $l->interns->pluck('id')->values()->all(),
                        'intern_items' => $l->interns->map(fn ($int) => [
                            'id' => (int) $int->id,
                            'name' => (string) ($int->user?->name ?? 'Peserta'),
                            'institution_id' => $int->institution_id ? (int) $int->institution_id : null,
                        ])->values()->all(),
                        'update_url' => route('dashboard.letters.update', $l),
                        'redirect_to' => 'intern-detail',
                        'redirect_intern_id' => (int) $di->id,
                    ];
                    $lDetailPayload = [
                        'title' => $l->display_title,
                        'type_label' => $l->type_label,
                        'type_tone' => $lTypeTone,
                        'storage_label' => $l->storage_label,
                        'storage_tone' => $l->storage_tone,
                        'letter_number' => $l->letter_number,
                        'date_label' => $lDate,
                        'institution_name' => $l->institution?->canonical_name,
                        'uploader_name' => $l->uploader?->name,
                        'notes' => $l->notes,
                        'interns' => $l->interns->map(fn ($int) => [
                            'id' => (int) $int->id,
                            'name' => (string) ($int->user?->name ?? 'Peserta'),
                            'url' => ! $user->isIntern() ? route('dashboard.interns.show', $int) : null,
                        ])->values()->all(),
                        'preview_url' => $lPreview,
                        'download_url' => $lDownload,
                        'drive_url' => $lDrive,
                    ];
                  @endphp
                  <div class="db-intern-doc-row">
                    <div class="db-intern-doc-row__main">
                      <span class="db-doc-icon {{ $lHasFile ? 'db-doc-icon--pdf' : 'db-doc-icon--drive' }}" style="width:30px;height:30px;border-radius:8px;" title="{{ $l->storage_label }}">
                        @if ($lHasFile)
                          <x-ui.icon name="file-pdf-box" size="18" />
                        @else
                          <x-ui.icon name="link-2" size="15" />
                        @endif
                      </span>
                      <div style="min-width:0;flex:1;">
                        @if ($lPreview)
                          <button
                            type="button"
                            class="db-doc-title-btn"
                            style="font-size:13px;"
                            title="{{ $l->display_title }}"
                            onclick="openPdfPreview({{ Js::from($lPreview) }}, {{ Js::from($l->display_title) }}, {{ Js::from($lDownload) }})"
                          >{{ $l->display_title }}</button>
                        @elseif ($lDrive)
                          <a href="{{ $lDrive }}" target="_blank" rel="noopener noreferrer" class="db-doc-title-btn" style="font-size:13px;" title="{{ $l->display_title }}">{{ $l->display_title }}</a>
                        @else
                          <div class="db-doc-title-btn" style="font-size:13px;cursor:default;">{{ $l->display_title }}</div>
                        @endif
                        <div class="db-intern-doc-row__meta">
                          <span class="ui-chip {{ $lTypeTone }}" style="font-size:10.5px;">{{ $l->type_label }}</span>
                          <span style="font-variant-numeric:tabular-nums;">{{ $lDate }}</span>
                        </div>
                      </div>
                    </div>

                    <x-db.action-menu :compact="true" :aria-label="'Aksi dokumen ' . $l->display_title" width="240px">
                      <x-db.action-item
                        icon="info"
                        label="Detail Dokumen"
                        description="Lihat metadata dan peserta terkait"
                        onclick="openDocumentDetailModal({{ Js::from($lDetailPayload) }})"
                      />
                      @if ($lDownload)
                        <x-db.action-item
                          :href="$lDownload"
                          icon="download"
                          label="Unduh PDF"
                          description="Simpan berkas PDF lokal"
                        />
                      @endif
                      @if ($lDrive)
                        <x-db.action-item
                          :href="$lDrive"
                          :external="true"
                          icon="external-link"
                          label="Buka di Google Drive"
                          description="Buka tautan eksternal di tab baru"
                        />
                      @endif
                      @if ($lCanManage)
                        <x-db.action-divider />
                        <x-db.action-item
                          icon="square-pen"
                          label="Edit Dokumen"
                          description="Perbarui detail atau berkas"
                          onclick="openLetterFormModal({{ Js::from($lEditPayload) }})"
                        />
                        <form action="{{ route('dashboard.letters.destroy', $l) }}" method="POST" onsubmit="return openConfirmModal(this, {{ Js::from('Hapus dokumen "' . $l->display_title . '"?') }}, true)">
                          @csrf
                          @method('DELETE')
                          <input type="hidden" name="redirect_to" value="intern-detail">
                          <input type="hidden" name="redirect_intern_id" value="{{ $di->id }}">
                          <x-db.action-item
                            type="submit"
                            icon="trash-2"
                            label="Hapus Dokumen"
                            description="Hapus permanen dari daftar dokumen"
                            :danger="true"
                          />
                        </form>
                      @endif
                    </x-db.action-menu>
                  </div>
                @endforeach
              </div>
            @else
              <span style="font-size:13px;color:var(--u-muted);">Belum ada dokumen yang ditautkan pada peserta ini.</span>
            @endif
          </div>
        </div>

        <!-- Riwayat Pembimbing -->
        @if ($di->mentorHistories->isNotEmpty())
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Riwayat Pembimbing</h2>
                <div class="db-card__sub">Jejak penugasan pembimbing selama periode magang</div>
              </div>
            </div>
            <div class="db-card__body" style="display:grid;gap:8px;">
              @foreach ($di->mentorHistories as $mh)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);font-size:12.5px;">
                  <div>
                    <div style="font-weight:500;color:var(--p-heading);">{{ $mh->mentor?->user?->name ?? 'Pembimbing' }}</div>
                    <div style="font-size:11.5px;color:var(--u-muted);">
                      {{ $mh->mentor?->division_name ?? '-' }} · Mulai {{ $mh->assigned_at?->format('d M Y') ?? '-' }}
                      @if ($mh->unassigned_at)
                        s.d. {{ $mh->unassigned_at->format('d M Y') }}
                      @endif
                    </div>
                  </div>
                  <span class="ui-chip {{ $mh->unassigned_at ? '' : 'ui-chip--green' }}" style="font-size:11px;">
                    {{ $mh->unassigned_at ? 'Sebelumnya' : 'Aktif' }}
                  </span>
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <!-- Penempatan (khusus Super Admin) -->
        @if ($user->isOperationalManager())
          <div class="db-card">
            <div class="db-card__head">
              <div>
                <h2 class="db-card__title">Penempatan &amp; Status</h2>
                <div class="db-card__sub">Atur pembimbing fungsi dan status magang peserta</div>
              </div>
            </div>
            <div class="db-card__body">
              <form action="{{ route('dashboard.interns.status', $di) }}" method="POST" style="display:grid;gap:12px;">
                @csrf
                @method('PATCH')
                <input type="hidden" name="redirect_to" value="intern-detail">
                <div class="db-field">
                  <label class="db-label">Pembimbing BPS</label>
                  <select name="mentor_id" class="db-select">
                    <option value="">-- Belum Ditetapkan --</option>
                    @foreach ($mentors as $mOption)
                      <option value="{{ $mOption->id }}" @selected($di->mentor_id === $mOption->id)>
                        {{ $mOption->division_name }} · {{ $mOption->user->name }}
                      </option>
                    @endforeach
                  </select>
                </div>
                <div class="db-field">
                  <label class="db-label">Status Magang</label>
                  <select name="status" class="db-select">
                    <option value="ACTIVE" @selected(($di->is_current ? 'ACTIVE' : 'COMPLETED') === 'ACTIVE')>Aktif</option>
                    <option value="COMPLETED" @selected(($di->is_current ? 'ACTIVE' : 'COMPLETED') === 'COMPLETED')>Alumni / Selesai</option>
                  </select>
                </div>
                <div>
                  <button type="submit" class="db-btn db-btn--primary db-btn--sm">Simpan Penempatan</button>
                </div>
              </form>
            </div>
          </div>
        @endif
      </div>
    </div>

    <!-- Modal Edit Biodata (Reusable db.modal, static backdrop) -->
    @if (! $user->isIntern() && $canEditIntern)
      <x-db.modal
        id="modalEditInternBiodata"
        title="Edit Biodata Peserta"
        :subtitle="'Pembaruan tersimpan langsung ke profil ' . $di->user->name"
        size="lg"
        :dismissable="false"
        :form="true"
        :form-action="route('dashboard.interns.metadata', $di)"
        form-method="PATCH"
        form-enctype="multipart/form-data"
      >
        <input type="hidden" name="redirect_to" value="intern-detail">

        <div class="db-grid-3">
          <div class="db-field">
            <label class="db-label">No. WhatsApp / Telepon</label>
            <input type="tel" name="phone" value="{{ old('phone', $di->phone) }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Jenis Kelamin</label>
            <select name="gender" class="db-select">
              <option value="">-- Pilih --</option>
              <option value="L" @selected(old('gender', $di->gender) === 'L')>Laki-laki (L)</option>
              <option value="P" @selected(old('gender', $di->gender) === 'P')>Perempuan (P)</option>
            </select>
          </div>
          <div class="db-field">
            <label class="db-label">Semester / Kelas</label>
            <input type="number" name="semester" min="1" max="14" value="{{ old('semester', $di->semester) }}" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Tempat Lahir</label>
            <input type="text" name="birth_place" maxlength="100" value="{{ old('birth_place', $di->birth_place) }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Tanggal Lahir</label>
            <input type="date" name="birth_date" value="{{ old('birth_date', $di->birth_date?->toDateString()) }}" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Alamat Domisili</label>
            <input type="text" name="address" maxlength="255" value="{{ old('address', $di->address) }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Perbarui Foto Profil (Maks 2MB)</label>
            <input type="file" name="photo_file" accept="image/*" class="db-input" style="padding-top:5px;font-size:12px;">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Kontak Darurat (Orang Tua / Wali)</label>
            <input type="text" name="emergency_contact_name" maxlength="120" value="{{ old('emergency_contact_name', $di->emergency_contact_name) }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">No. Telepon Kontak Darurat</label>
            <input type="tel" name="emergency_contact_phone" maxlength="32" value="{{ old('emergency_contact_phone', $di->emergency_contact_phone) }}" class="db-input">
          </div>
        </div>

        <div class="db-grid-2">
          <div class="db-field">
            <label class="db-label">Dosen / Guru Pembimbing</label>
            <input type="text" name="supervisor_name" maxlength="120" value="{{ old('supervisor_name', $di->supervisor_name) }}" class="db-input">
          </div>
          <div class="db-field">
            <label class="db-label">Kontak Dosen / Guru Pembimbing</label>
            <input type="text" name="supervisor_contact" maxlength="120" value="{{ old('supervisor_contact', $di->supervisor_contact) }}" class="db-input">
          </div>
        </div>

        <div class="db-field">
          <label class="db-label">Ganti Berkas CV PDF (Opsional, Maks 5MB)</label>
          <input type="file" name="cv_file" accept=".pdf,application/pdf" class="db-input" style="padding-top:5px;font-size:12px;">
        </div>

        <x-slot:footer>
          <span class="db-modal__foot-meta">Tekan <strong>Batal</strong> atau <strong>×</strong> untuk menutup</span>
          <div class="db-modal__foot-actions">
            <button type="button" class="db-btn" onclick="closeModal('modalEditInternBiodata')">Batal</button>
            <button type="submit" class="db-btn db-btn--primary">Simpan Perubahan</button>
          </div>
        </x-slot:footer>
      </x-db.modal>
    @endif
  @endif

  <!-- SECTION 2: EVALUASI BULANAN (HISTORI & KUESIONER) -->
  @if ($detailSection === 'evaluations' && $canViewEvaluations)
    @if ($detailAspectAverages->isNotEmpty())
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Ringkasan Historis per Aspek</h2>
            <div class="db-card__sub">Rata-rata kumulatif dari {{ $detailEvalSummary['completed'] }} evaluasi bulanan yang telah tercatat</div>
          </div>
          @if ($diAvg !== null)
            <span class="ui-chip {{ EvaluationScale::toneOf($diGrade) }}">
              Rata-rata {{ number_format($diAvg, 2) }}/4.00 · {{ EvaluationScale::labelOf($diGrade) }}
            </span>
          @endif
        </div>
        <div class="db-card__body" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px 18px;">
          @foreach ($detailAspectAverages as $asp)
            @php $aspGrade = EvaluationScale::gradeFromAverage($asp['avg']); @endphp
            <div>
              <div style="display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:12px;margin-bottom:4px;">
                <span style="color:var(--u-ink);font-weight:500;">
                  {{ $asp['name'] }}
                  @if ($asp['scope'] === \App\Models\EvaluationAspect::SCOPE_CURRICULUM)
                    <span style="color:var(--p-accent);font-size:11px;">· Kurikulum</span>
                  @endif
                </span>
                <span style="font-variant-numeric:tabular-nums;color:var(--u-muted);white-space:nowrap;">
                  <strong>{{ $aspGrade }}</strong> ({{ number_format($asp['avg'], 1) }})
                </span>
              </div>
              <div class="db-bar {{ EvaluationScale::barToneOf($asp['avg']) }}"><span style="width:{{ EvaluationScale::percentOf($asp['avg']) }}%;"></span></div>
            </div>
          @endforeach
        </div>
      </div>
    @endif

    @if ($periods->isEmpty())
      <div class="db-card">
        <div class="db-empty">Periode tanggal mulai &amp; selesai magang peserta belum ditetapkan sehingga jadwal evaluasi bulanan belum tersedia.</div>
      </div>
    @else
      <div class="db-eval-split">
        <!-- Left: Daftar Siklus Bulanan Berbasis Tanggal Masuk -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Siklus Bulanan</h2>
              <div class="db-card__sub">Berbasis tgl masuk {{ $di->start_date->format('d M Y') }}</div>
            </div>
          </div>
          <div class="db-card__body" style="padding:12px;">
            <div class="db-period-list">
              @foreach ($periods as $p)
                @php
                  $isActiveSlot = $detailSelectedSlot && $detailSelectedSlot['period_number'] === $p['period_number'];
                  $pBadge = match ($p['status']) {
                      'COMPLETED' => [$p['evaluation']->grade_summary, EvaluationScale::toneOf($p['evaluation']->grade_summary)],
                      'OVERDUE' => ['Terlambat', 'ui-chip--danger'],
                      'OPEN' => ['Buka', 'ui-chip--warn'],
                      default => ['Mendatang', ''],
                  };
                @endphp
                <a
                  href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'evaluations', 'period' => $p['period_number']]) }}"
                  class="db-period-item {{ $isActiveSlot ? 'is-active' : '' }}"
                >
                  <div style="min-width:0;">
                    <div class="db-period-item__title">{{ $p['label'] }}</div>
                    <div class="db-period-item__dates">
                      {{ $p['period_start']->format('d M') }} – {{ $p['period_end']->format('d M Y') }}
                    </div>
                  </div>
                  <span class="ui-chip {{ $pBadge[1] }}" style="font-size:11px;">{{ $pBadge[0] }}</span>
                </a>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Right: Form Kuesioner / Laporan Periode Terpilih -->
        <div data-inbox-target="due_eval">
          @if ($detailSelectedSlot)
            @include('dashboard.partials.evaluation-questionnaire', [
                'intern' => $di,
                'slot' => $detailSelectedSlot,
                'canSubmit' => $canSubmitEvaluation,
                'globalAspects' => $activeGlobalAspects,
                'curriculumAspects' => $activeCurriculumAspects,
                'forceEdit' => request()->boolean('edit'),
            ])
          @endif
        </div>
      </div>
    @endif
  @endif

  <!-- SECTION 1B: ABSEN & LOGBOOK HARIAN -->
  @if ($detailSection === 'logbooks')
    @php
      $dlMonth = $detailLogbookMonth ?? now()->format('Y-m');
      [$dly, $dlm] = array_map('intval', explode('-', $dlMonth));
      $dlMonthLabel = \Carbon\Carbon::create($dly, $dlm, 1)->locale('id')->translatedFormat('F Y');
    @endphp
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Absen &amp; Logbook Harian · {{ $dlMonthLabel }}</h2>
          <div class="db-card__sub">Rekap kehadiran dan aktivitas harian {{ $di->user->name }}</div>
        </div>
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
          <form action="{{ route('dashboard.interns.show', $di) }}" method="GET" style="display:inline-flex;align-items:center;gap:6px;">
            <input type="hidden" name="section" value="logbooks">
            <input type="month" name="month" value="{{ $dlMonth }}" onchange="this.form.requestSubmit()" class="db-input" style="width:auto;height:32px;font-size:12px;">
          </form>
          <a href="{{ route('dashboard.logbooks.pdf', ['intern_id' => $di->id, 'month' => $dlMonth]) }}" data-no-pjax class="db-btn db-btn--primary db-btn--sm">
            Unduh PDF Bulanan
          </a>
        </div>
      </div>

      <div class="db-table-wrap">
        <table class="db-table">
          <thead>
            <tr>
              <th style="width:130px;">Tanggal</th>
              <th style="width:140px;">Kehadiran</th>
              <th>Uraian Kegiatan &amp; Luaran</th>
              <th style="width:140px;">Status</th>
              <th style="text-align:right;width:165px;">Aksi</th>
            </tr>
          </thead>
          <tbody>
            @forelse (($detailLogbooks ?? collect()) as $dl)
              @php $dlPayload = $dl->payload($user); @endphp
              <tr>
                <td style="font-variant-numeric:tabular-nums;white-space:nowrap;">
                  <div style="font-weight:600;">{{ $dl->log_date->format('d M Y') }}</div>
                  <div style="font-size:11.5px;color:var(--u-muted);">{{ $dl->log_date->locale('id')->translatedFormat('l') }}</div>
                </td>
                <td>
                  <span class="ui-chip {{ $dl->attendance_tone }}"><span class="ui-dot"></span>{{ $dl->attendance_label }}</span>
                  @if ($dl->check_in_time)
                    <div style="font-size:11.5px;color:var(--u-muted);margin-top:4px;font-family:var(--font-mono);">{{ $dl->check_in_time }}{{ $dl->check_out_time ? ' – ' . $dl->check_out_time : '' }}</div>
                  @endif
                </td>
                <td>
                  <button type="button" class="db-log-title-btn" onclick="openLogbookDetailModal({{ Js::from($dlPayload) }})">{{ $dl->activity_title }}</button>
                  <div class="db-log-clamp">{{ $dl->activity_description }}</div>
                  <div class="db-log-meta-row">
                    @if ($dl->output_result)
                      <span><strong>Luaran:</strong> {{ \Illuminate\Support\Str::limit($dl->output_result, 60) }}</span>
                    @endif
                    @if ($dl->photo_path)
                      <span class="db-log-pill"><x-ui.icon name="image" size="12" /><span>Foto</span></span>
                    @endif
                    @if ($dl->mentor_note)
                      <span class="db-log-pill {{ $dl->approval_status === 'REVISION' ? 'db-log-pill--rev' : '' }}">Ada catatan pembimbing</span>
                    @endif
                  </div>
                </td>
                <td>
                  <span class="ui-chip {{ $dl->approval_tone }}"><span class="ui-dot"></span>{{ $dl->approval_label }}</span>
                </td>
                <td style="text-align:right;white-space:nowrap;">
                  <div style="display:inline-flex;gap:6px;">
                    <button type="button" onclick="openLogbookDetailModal({{ Js::from($dlPayload) }})" class="db-btn db-btn--ghost db-btn--sm">Detail</button>
                    @if (! empty($isCurrentMentor))
                      @if ($dl->approval_status !== 'APPROVED')
                        <form action="{{ route('dashboard.logbooks.review', $dl) }}" method="POST" style="display:inline;">
                          @csrf
                          @method('PATCH')
                          <input type="hidden" name="approval_status" value="APPROVED">
                          <input type="hidden" name="redirect_to" value="intern-detail">
                          <button type="submit" class="db-btn db-btn--primary db-btn--sm">Setujui</button>
                        </form>
                      @endif
                      <button type="button" onclick="openLogbookReviewModal({{ Js::from($dlPayload) }})" class="db-btn db-btn--sm">Revisi</button>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" style="text-align:center;padding:30px;color:var(--u-muted);">
                  Belum ada entri absen &amp; logbook pada bulan {{ $dlMonthLabel }}.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  @endif

  <!-- SECTION 3: PROYEK AKHIR -->
  @if ($detailSection === 'projects' && $di->has_project)
    <div data-inbox-target="missing_project" style="display:grid;gap:12px;">
      @forelse ($di->projects as $proj)
        @php
          [$pLabel, $pTone] = match ($proj->status) {
              'APPROVED' => ['Disetujui', 'ui-chip--ok'],
              'REVISION' => ['Perlu Revisi', 'ui-chip--orange'],
              default => ['Menunggu Review', 'ui-chip--sky'],
          };
        @endphp
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">{{ $proj->title }}</h2>
              <div class="db-card__sub">{{ \App\Models\InternProject::CATEGORIES[$proj->category] ?? $proj->category }}</div>
            </div>
            <span class="ui-chip {{ $pTone }}"><span class="ui-dot"></span>{{ $pLabel }}</span>
          </div>
          <div class="db-card__body" style="display:grid;gap:10px;">
            <p style="margin:0;font-size:13.5px;line-height:1.6;color:var(--u-ink);">{{ $proj->description }}</p>
            @if (! empty($proj->tech_stack))
              <div style="display:flex;flex-wrap:wrap;gap:6px;">
                @foreach ($proj->tech_stack as $tech)
                  <span class="ui-chip" style="font-size:11px;">{{ $tech }}</span>
                @endforeach
              </div>
            @endif
            @php
              $projPayload = $proj->payload($user);
              $projMp = $projPayload['milestone_progress'];
            @endphp
            <div style="padding:10px 12px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);display:grid;gap:6px;">
              <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;font-size:12px;">
                <span style="color:var(--u-muted);">
                  Progres Milestone: <strong style="color:var(--p-heading);">{{ $projMp['done'] }}/{{ $projMp['total'] }}</strong> selesai ({{ $projMp['percent'] }}%) · {{ count($projPayload['histories']) }} riwayat
                </span>
                <button type="button" onclick="openProjectDetailModal({{ Js::from($projPayload) }})" class="db-btn db-btn--sm">
                  Kelola Milestone &amp; Riwayat
                </button>
              </div>
              <div class="db-bar {{ $projMp['percent'] === 100 && $projMp['total'] > 0 ? 'db-bar--ok' : '' }}"><span style="width:{{ $projMp['percent'] }}%;"></span></div>
            </div>

            <div style="display:flex;flex-wrap:wrap;gap:8px;">
              @if ($proj->repo_url)
                <a href="{{ $proj->repo_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Repositori</a>
              @endif
              @if ($proj->demo_url)
                <a href="{{ $proj->demo_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Demo</a>
              @endif
              @if ($proj->document_path)
                <button type="button" onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj->id]) }}', '{{ addslashes($proj->title) }}', '{{ route('dashboard.archives.download', ['type' => 'project', 'id' => $proj->id]) }}')" class="db-btn db-btn--sm">Laporan PDF</button>
              @endif
            </div>
            @if ($proj->reviewer_note)
              <div style="padding:10px 12px;border-radius:8px;background:var(--u-fill);font-size:12.5px;color:var(--u-muted);">
                <strong>Catatan Pembimbing:</strong> {{ $proj->reviewer_note }}
              </div>
            @endif
          </div>
        </div>
      @empty
        <div class="db-card"><div class="db-empty">Peserta belum menambahkan proyek akhir.</div></div>
      @endforelse
    </div>
  @endif

  <!-- SECTION 4: UMPAN BALIK PEMBIMBING (1x di akhir magang, Peserta -> Pembimbing) -->
  @if ($detailSection === 'feedback' && $canViewFeedback)
    @php
      $fb = $di->mentorFeedback;
    @endphp
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Evaluasi Akhir Pembimbing (Peserta ke Pembimbing)</h2>
          <div class="db-card__sub">Diisi satu kali oleh peserta menjelang akhir masa magang (mulai H-14 sebelum selesai)</div>
        </div>
        @if ($fb)
          <span class="ui-chip {{ $fb->isUnlockedFor($user) ? 'ui-chip--ok' : 'ui-chip--warn' }}">
            <span class="ui-dot"></span>{{ $fb->isUnlockedFor($user) ? 'Terbuka' : 'Tersegel hingga magang selesai' }}
          </span>
        @endif
      </div>
      <div class="db-card__body">
        @if (! $fb)
          <div class="db-empty">Peserta belum mengirimkan evaluasi akhir pembimbing.</div>
        @elseif ($fb->isUnlockedFor($user))
          <div style="display:grid;gap:14px;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12.5px;color:var(--u-muted);">
              <span>Untuk pembimbing <strong style="color:var(--p-heading);">{{ $fb->mentor?->user?->name ?? '-' }}</strong> · Dikirim {{ $fb->submitted_at->locale('id')->translatedFormat('d M Y, H:i') }} WITA</span>
              <span class="ui-chip {{ EvaluationScale::toneOf($fb->grade_summary) }}">
                {{ $fb->grade_summary }} · {{ number_format($fb->score_avg, 2) }}/4.00 ({{ EvaluationScale::labelOf($fb->grade_summary) }})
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
                  @foreach (($fb->scores ?? []) as $sc)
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
              <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);">Ulasan Peserta</div>
              <p style="margin:0;font-size:13.5px;line-height:1.6;color:var(--u-ink);white-space:pre-line;">{{ $fb->comment_text }}</p>
            </div>
          </div>
        @else
          <div style="padding:18px;border-radius:10px;background:var(--u-fill);font-size:13px;color:var(--u-muted);line-height:1.6;">
            Peserta sudah mengirimkan evaluasi akhir pembimbing, namun isinya disegel otomatis sampai masa magang peserta selesai ({{ $di->end_date?->locale('id')->translatedFormat('d F Y') ?? '-' }}) agar penilaian tetap objektif.
          </div>
        @endif
      </div>
    </div>
  @endif
  </div>
</div>
