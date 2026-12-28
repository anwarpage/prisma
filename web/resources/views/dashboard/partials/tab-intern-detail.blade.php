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
@endphp

<div style="display:grid;gap:20px;">
  @if (! empty($isFormerMentor))
    <div class="db-banner db-banner--info" role="status">
      <span><strong>Riwayat Bimbingan (Mode Baca):</strong> Peserta ini pernah Anda bimbing dan saat ini tercatat di bawah pembimbing lain. Anda tetap dapat melihat riwayat profil, logbook, proyek, dan evaluasi secara baca-saja.</span>
    </div>
  @endif

  <!-- Top Return & Action Strip -->
  <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
    <a href="{{ $backUrl }}" class="db-btn db-btn--sm">
      <x-ui.icon name="chevron-left" size="14" />
      <span>{{ $user->isIntern() ? 'Kembali ke Ringkasan' : 'Kembali ke Data Peserta' }}</span>
    </a>

    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
      @if ($diWa || $di->user?->email)
        <x-db.action-menu label="Hubungi" :aria-label="'Hubungi ' . $di->user->name" width="244px">
          @if ($diWa)
            <x-db.action-item
              :href="$diWa"
              :external="true"
              icon="message-circle"
              label="Chat WhatsApp"
              :description="$di->phone"
            />
          @endif
          @if ($di->user?->email)
            <x-db.action-item
              :href="'mailto:' . $di->user->email"
              icon="mail"
              label="Kirim Email"
              :description="$di->user->email"
            />
          @endif
        </x-db.action-menu>
      @endif
      @if ($canSubmitEvaluation && $detailEvalSummary['next_due'])
        <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'evaluations', 'period' => $detailEvalSummary['next_due']['period_number']]) }}" class="db-btn db-btn--primary db-btn--sm">
          Nilai {{ $detailEvalSummary['next_due']['label'] }}
        </a>
      @endif
    </div>
  </div>

  <!-- Profile Hero Card -->
  <div class="db-card db-detail-card">
    <div class="db-detail-hero">
      <div class="db-detail-hero__who">
        @if ($di->photo_url)
          <button
            type="button"
            class="db-detail-photo"
            onclick="const img=this.querySelector('img');if(img)openPhotoLightbox(img.src,img.alt)"
            title="Klik untuk memperbesar foto"
            aria-label="Perbesar foto {{ $di->user->name }}"
          >
            <img src="{{ $di->photo_url }}" alt="{{ $di->user->name }}">
            <span class="db-detail-photo__zoom" aria-hidden="true">
              <x-ui.icon name="search" size="13" />
            </span>
          </button>
        @else
          <div class="db-detail-photo db-detail-photo--empty" aria-hidden="true">
            <span class="db-detail-photo__fallback">{{ $diInitials }}</span>
          </div>
        @endif

        <div class="db-detail-identity">
          <div class="db-detail-identity__top">
            <h1 class="db-detail-identity__name">{{ $di->user->name }}</h1>
            <span class="ui-chip {{ $diStageTone }}"><span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$di->stage] }}</span>
          </div>

          <div class="db-detail-identity__org">
            {{ $di->institution?->canonical_name ?? 'Institusi belum diisi' }}@if ($di->major)<span class="db-detail-identity__sep">·</span><span>{{ $di->major->canonical_name }}</span>@endif
          </div>

          <dl class="db-detail-meta-grid">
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
                {{ $di->mentor?->user?->name ?? 'Belum ditetapkan' }}
                @if ($di->mentor)
                  <span style="color:var(--u-muted);font-weight:400;">({{ $di->mentor->division_name }})</span>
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
          </dl>
        </div>
      </div>

      @if ($canViewEvaluations)
        <div class="db-detail-hero__kpis" aria-label="Ringkasan evaluasi peserta">
          <div class="db-detail-kpi">
            <span>Indeks Evaluasi</span>
            <strong>
              @if ($diAvg !== null)
                {{ number_format($diAvg, 2) }} <small>({{ $diGrade }})</small>
              @else
                –
              @endif
            </strong>
          </div>
          <div class="db-detail-kpi">
            <span>Evaluasi Bulanan</span>
            <strong>{{ $detailEvalSummary['completed'] }}<small>/{{ $detailEvalSummary['total'] }} bln</small></strong>
          </div>
          @if ($canViewFeedback)
            <div class="db-detail-kpi">
              <span>Umpan Balik</span>
              <strong>{{ $di->mentorFeedback ? 'Terkirim' : 'Belum' }}</strong>
            </div>
          @endif
        </div>
      @endif
    </div>

    <!-- Underline Section Tabs -->
    <div class="db-detail-tabs-wrap">
      <nav aria-label="Bagian detail peserta" class="db-detail-tabs">
        <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'profile']) }}" class="{{ $detailSection === 'profile' ? 'is-active' : '' }}" @if ($detailSection === 'profile') aria-current="page" @endif>
          <span>Profil &amp; Berkas</span>
        </a>
        <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'logbooks']) }}" class="{{ $detailSection === 'logbooks' ? 'is-active' : '' }}" @if ($detailSection === 'logbooks') aria-current="page" @endif>
          <span>Absen &amp; Logbook</span>
          <span class="db-detail-tabs__count">{{ $detailLogbookTotalCount ?? 0 }}</span>
        </a>
        @if ($canViewEvaluations)
          <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'evaluations']) }}" class="{{ $detailSection === 'evaluations' ? 'is-active' : '' }}" @if ($detailSection === 'evaluations') aria-current="page" @endif>
            <span>Evaluasi Bulanan</span>
            <span class="db-detail-tabs__count">{{ $detailEvalSummary['completed'] }}/{{ $detailEvalSummary['total'] }}</span>
          </a>
        @endif
        @if ($di->has_project)
          <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'projects']) }}" class="{{ $detailSection === 'projects' ? 'is-active' : '' }}" @if ($detailSection === 'projects') aria-current="page" @endif>
            <span>Proyek Akhir</span>
            <span class="db-detail-tabs__count">{{ $di->projects->count() }}</span>
          </a>
        @endif
        @if ($canViewFeedback)
          <a href="{{ route('dashboard.interns.show', ['intern' => $di, 'section' => 'feedback']) }}" class="{{ $detailSection === 'feedback' ? 'is-active' : '' }}" @if ($detailSection === 'feedback') aria-current="page" @endif>
            <span>Umpan Balik Pembimbing</span>
          </a>
        @endif
      </nav>

      @if (! $canViewEvaluations)
        <span style="font-size:12px;color:var(--u-muted);padding:10px 0;">Data evaluasi hanya dapat diakses oleh Super Admin, pembimbing terkait, dan peserta bersangkutan.</span>
      @endif
    </div>
  </div>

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
        <!-- Dokumen Arsip -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Berkas &amp; Arsip Surat</h2>
              <div class="db-card__sub">CV dan surat terkait periode magang ini</div>
            </div>
          </div>
          <div class="db-card__body" style="display:flex;flex-wrap:wrap;gap:8px;">
            @if ($di->cv_file_path)
              <button
                type="button"
                onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'cv', 'id' => $di->id]) }}', 'CV — {{ addslashes($di->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $di->id]) }}')"
                class="db-btn db-btn--sm"
              >
                <x-ui.icon name="file-pdf-box" size="16" style="color:#dc2626;" />
                <span>Preview CV PDF</span>
              </button>
            @endif
            @foreach ($di->letters as $l)
              @php $lLabel = \App\Models\InternshipLetter::TYPES[$l->type] ?? 'Surat'; @endphp
              @if ($l->hasLocalFile())
                <button
                  type="button"
                  onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id]) }}', '{{ $lLabel }} — {{ addslashes($di->user->name) }}', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id]) }}')"
                  class="db-btn db-btn--sm"
                >
                  <x-ui.icon name="file-pdf-box" size="16" style="color:#dc2626;" />
                  <span>{{ $lLabel }} ({{ $l->letter_number }})</span>
                </button>
              @endif
              @if ($l->hasExternalUrl())
                <a href="{{ $l->external_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">
                  <span style="display:inline-flex;align-items:center;gap:5px;"><span>{{ $lLabel }} Drive ({{ $l->letter_number }})</span><x-ui.icon name="external-link" size="14" /></span>
                </a>
              @endif
            @endforeach
            @if (! $di->cv_file_path && $di->letters->isEmpty())
              <span style="font-size:13px;color:var(--u-muted);">Belum ada berkas yang diarsipkan.</span>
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

    <!-- Modal Edit Biodata (khusus Super Admin & Pembimbing; peserta mengelola di Akun Saya) -->
    @if (! $user->isIntern() && $canEditIntern)
      <div id="modalEditInternBiodata" class="db-modal" onclick="if(event.target===this)closeModal('modalEditInternBiodata')">
        <div class="db-modal__panel" style="max-width:680px;">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Edit Biodata Peserta</h2>
              <div class="db-card__sub">Pembaruan tersimpan langsung ke profil {{ $di->user->name }}</div>
            </div>
            <button type="button" class="db-icon-btn" onclick="closeModal('modalEditInternBiodata')" aria-label="Tutup">
              <x-ui.icon name="x" size="16" />
            </button>
          </div>
          <div class="db-card__body">
            <form action="{{ route('dashboard.interns.metadata', $di) }}" method="POST" enctype="multipart/form-data" style="display:grid;gap:12px;">
              @csrf
              @method('PATCH')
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

              <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
                <button type="button" class="db-btn" onclick="closeModal('modalEditInternBiodata')">Batal</button>
                <button type="submit" class="db-btn db-btn--primary">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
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
