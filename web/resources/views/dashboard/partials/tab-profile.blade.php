@php
  $isInternProfile = $user->isIntern() && $user->internProfile;
  $intern = $isInternProfile ? $user->internProfile : null;
  $mentorOfIntern = $intern?->mentor;
  $mentorInitials = $mentorOfIntern
      ? collect(explode(' ', $mentorOfIntern->user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('')
      : 'P';
  $mentorWa = $mentorOfIntern?->user?->phone
      ? 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/\D+/', '', $mentorOfIntern->user->phone))
      : null;

  $profileChecklist = [];
  $profileFilledCount = 0;
  $profileMissingLabels = [];
  if ($intern) {
      $profileChecklist = [
          ['label' => 'No. WhatsApp', 'done' => filled($intern->phone)],
          ['label' => 'Jenis Kelamin', 'done' => filled($intern->gender)],
          ['label' => 'Tempat & Tgl Lahir', 'done' => filled($intern->birth_place) && $intern->birth_date !== null],
          ['label' => 'Alamat Domisili', 'done' => filled($intern->address)],
          ['label' => 'Kontak Darurat', 'done' => filled($intern->emergency_contact_name) && filled($intern->emergency_contact_phone)],
          ['label' => 'Berkas CV PDF', 'done' => filled($intern->cv_file_path)],
          ['label' => 'Foto Profil', 'done' => filled($intern->photo_path)],
      ];
      $profileFilledCount = collect($profileChecklist)->where('done', true)->count();
      $profileMissingLabels = collect($profileChecklist)->where('done', false)->pluck('label')->values()->all();
  }
  $profileChecklistTotal = count($profileChecklist);
  $profilePct = $profileChecklistTotal > 0 ? (int) round(($profileFilledCount / $profileChecklistTotal) * 100) : 100;
@endphp

<div style="display:grid;gap:20px;">
  <div class="db-page-head">
    <div>
      <h1>Akun Saya</h1>
      <div style="font-size:13px;color:var(--u-muted);margin-top:2px;">
        @if ($isInternProfile)
          Kelola seluruh data diri, kontak darurat, berkas CV, informasi penempatan, serta keamanan akun Anda di satu tempat.
        @elseif ($user->canMentor())
          Kelola identitas dinas yang ditampilkan kepada peserta bimbingan serta keamanan akun Anda.
        @else
          Kelola informasi profil dan keamanan akun PRISMA Anda.
        @endif
      </div>
    </div>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
      @if ($user->canMentor() && $user->mentorProfile)
        <a href="{{ route('dashboard.mentors.show', $user->mentorProfile) }}" class="db-btn db-btn--sm">
          <x-ui.icon name="id-card" size="15" />
          <span>Halaman Profil Pembimbing</span>
        </a>
      @endif
      <x-db.role-tags :user="$user" size="md" />
    </div>
  </div>

  <!-- Profile Hero Summary Card -->
  <div class="db-card">
    <div class="db-profile-hero">
      <div class="db-profile-hero__who">
        <div class="db-profile-avatar-wrap">
          @if ($myPhoto)
            <img id="profileHeroAvatarImg" src="{{ $myPhoto }}" alt="Foto {{ $user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar">
          @else
            <img id="profileHeroAvatarImg" src="" alt="Foto {{ $user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" title="Klik untuk memperbesar" style="display:none;">
            <span id="profileHeroAvatarFallback" class="ui-avatar" style="width:100%;height:100%;font-size:24px;border-radius:0;">{{ $initials }}</span>
          @endif
        </div>

        <div style="min-width:0;display:grid;gap:5px;">
          <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
            <h2 style="margin:0;font-size:19px;font-weight:700;color:var(--p-heading);letter-spacing:-0.015em;">{{ $user->name }}</h2>
            @if ($intern)
              <span class="ui-chip {{ $intern->stage === 'active' ? 'ui-chip--green' : 'ui-chip--sky' }}">
                <span class="ui-dot"></span>{{ \App\Models\InternProfile::STAGES[$intern->stage] }}
              </span>
              <span class="ui-chip {{ $intern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'ui-chip--orange' : 'ui-chip--green' }}">
                {{ $intern->track_label }}
              </span>
            @endif
          </div>

          <div style="font-size:13px;color:var(--p-body);">
            @if ($intern)
              {{ $intern->institution?->canonical_name ?? 'Institusi belum diisi' }}
              @if ($intern->major)
                · {{ $intern->major->canonical_name }}
              @endif
            @elseif ($user->canMentor())
              {{ $user->mentorProfile->division_name }}
            @else
              {{ $user->email }}
            @endif
          </div>

          <div style="display:flex;flex-wrap:wrap;gap:6px 14px;font-size:12px;color:var(--u-muted);">
            <span>{{ $user->email }}</span>
            @if ($intern)
              <span style="font-family:var(--font-mono);">NIM/NISN: {{ $intern->nim_nisn ?: '-' }}</span>
              @if ($intern->start_date && $intern->end_date)
                <span style="font-variant-numeric:tabular-nums;">Periode: {{ $intern->start_date->format('d M Y') }} – {{ $intern->end_date->format('d M Y') }}</span>
              @endif
            @elseif ($user->canMentor())
              <span style="font-family:var(--font-mono);">NIP: {{ $user->mentorProfile->nip ?: '-' }}</span>
            @endif
          </div>
        </div>
      </div>

      @if ($intern)
        <div class="db-profile-completeness">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:12px;">
            <span style="font-weight:600;color:var(--p-heading);">Kelengkapan Profil</span>
            <span style="font-weight:700;font-variant-numeric:tabular-nums;color:{{ $profilePct === 100 ? 'var(--bps-green)' : 'var(--p-accent)' }};">{{ $profilePct }}%</span>
          </div>
          <div class="db-bar {{ $profilePct === 100 ? 'db-bar--ok' : '' }}" style="height:6px;">
            <span style="width:{{ $profilePct }}%;"></span>
          </div>
          <div style="font-size:11.5px;color:var(--u-muted);line-height:1.4;">
            @if (empty($profileMissingLabels))
              Seluruh biodata utama dan CV sudah lengkap.
            @else
              Belum lengkap: {{ implode(', ', array_slice($profileMissingLabels, 0, 3)) }}{{ count($profileMissingLabels) > 3 ? ' (+' . (count($profileMissingLabels) - 3) . ' lainnya)' : '' }}.
            @endif
          </div>
        </div>
      @endif
    </div>
  </div>

  <!-- Main Two-Column Layout -->
  <div class="db-profile-layout">
    <!-- Left Column: Form Biodata & Dokumen CV Lengkap -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">{{ $isInternProfile ? 'Biodata, Akademik & Berkas CV' : 'Data Diri' }}</h2>
          <div class="db-card__sub">
            @if ($isInternProfile)
              Seluruh data diri yang dilihat pembimbing dan Bagian Umum BPS Kabupaten Banjar
            @elseif ($user->canMentor())
              Identitas dan kontak dinas yang tampil ke peserta bimbingan Anda
            @else
              Identitas dan kontak akun Anda di PRISMA
            @endif
          </div>
        </div>
      </div>

      <div class="db-card__body">
        <form action="{{ route('dashboard.profile.update') }}" method="POST" enctype="multipart/form-data" style="display:grid;gap:20px;">
          @csrf

          <!-- Seksi Foto & Identitas Utama -->
          <div class="db-profile-section">
            <div class="db-profile-section__head">
              <span class="db-profile-section__title">Identitas &amp; Foto Profil</span>
              <span class="db-profile-section__sub">Format JPG, PNG, WebP, atau AVIF (maks. 2MB)</span>
            </div>

            <div class="db-grid-2">
              <div class="db-field">
                <label class="db-label" for="profileName">{{ $user->isIntern() ? 'Nama Lengkap' : 'Nama Lengkap & Gelar' }}</label>
                <input id="profileName" type="text" name="name" value="{{ old('name', $user->name) }}" required @disabled($isLockedIntern) class="db-input">
              </div>

              <div class="db-field">
                <label class="db-label" for="profilePhoto">Ganti Foto Profil (Opsional)</label>
                <input id="profilePhoto" type="file" name="photo_file" accept="image/*" onchange="previewProfileAvatar(this)" @disabled($isLockedIntern) class="db-input" style="padding-top:5px;font-size:12px;">
              </div>
            </div>

            @if ($isInternProfile)
              <div class="db-grid-3">
                <div class="db-field">
                  <label class="db-label" for="profilePhone">No. WhatsApp / Telepon</label>
                  <input id="profilePhone" type="tel" name="phone" value="{{ old('phone', $intern->phone) }}" placeholder="0812-xxxx-xxxx" @disabled($isLockedIntern) class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="profileGender">Jenis Kelamin</label>
                  <select id="profileGender" name="gender" @disabled($isLockedIntern) class="db-select">
                    <option value="">-- Pilih --</option>
                    <option value="L" @selected(old('gender', $intern->gender) === 'L')>Laki-laki (L)</option>
                    <option value="P" @selected(old('gender', $intern->gender) === 'P')>Perempuan (P)</option>
                  </select>
                </div>
                <div class="db-field">
                  <label class="db-label" for="profileSemester">Semester / Kelas</label>
                  <input id="profileSemester" type="number" name="semester" min="1" max="14" value="{{ old('semester', $intern->semester) }}" placeholder="Contoh: 6" @disabled($isLockedIntern) class="db-input">
                </div>
              </div>

              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="profileBirthPlace">Tempat Lahir</label>
                  <input id="profileBirthPlace" type="text" name="birth_place" maxlength="100" value="{{ old('birth_place', $intern->birth_place) }}" placeholder="Contoh: Martapura" @disabled($isLockedIntern) class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="profileBirthDate">Tanggal Lahir</label>
                  <input id="profileBirthDate" type="date" name="birth_date" value="{{ old('birth_date', $intern->birth_date?->toDateString()) }}" @disabled($isLockedIntern) class="db-input">
                </div>
              </div>

              <div class="db-field">
                <label class="db-label" for="profileAddress">Alamat Domisili</label>
                <input id="profileAddress" type="text" name="address" maxlength="255" value="{{ old('address', $intern->address) }}" placeholder="Alamat tempat tinggal selama magang..." @disabled($isLockedIntern) class="db-input">
              </div>
            @else
              <div class="{{ $user->canMentor() ? 'db-grid-2' : '' }}">
                <div class="db-field">
                  <label class="db-label" for="profilePhone">No. WhatsApp / Telepon</label>
                  <input id="profilePhone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="0812-xxxx-xxxx" class="db-input">
                </div>
                @if ($user->canMentor())
                  <div class="db-field">
                    <label class="db-label" for="profilePosition">Jabatan (Opsional)</label>
                    <input id="profilePosition" type="text" name="position" maxlength="120" value="{{ old('position', $user->mentorProfile->position) }}" placeholder="Contoh: Statistisi Ahli Muda" class="db-input">
                  </div>
                @endif
              </div>

              @if ($user->canMentor())
                <div class="db-grid-2">
                  <div class="db-field">
                    <label class="db-label" for="profileLastEdu">Pendidikan Terakhir (Opsional)</label>
                    <input id="profileLastEdu" type="text" name="last_education" maxlength="150" value="{{ old('last_education', $user->mentorProfile->last_education) }}" placeholder="Contoh: D4 Komputasi Statistik — Polstat STIS" class="db-input">
                  </div>
                  <div class="db-field">
                    <label class="db-label" for="profileExpertise">Bidang Keahlian (pisahkan koma)</label>
                    <input id="profileExpertise" type="text" name="expertise_raw" maxlength="255" value="{{ old('expertise_raw', implode(', ', $user->mentorProfile->expertise_tags ?? [])) }}" placeholder="Contoh: Statistika Sosial, Susenas" class="db-input">
                  </div>
                </div>

                <dl class="db-profile-readonly">
                  <div>
                    <dt>NIP</dt>
                    <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $user->mentorProfile->nip ?: 'Belum diisi' }}</dd>
                  </div>
                  <div>
                    <dt>Divisi / Fungsi Penempatan</dt>
                    <dd>
                      {{ $user->mentorProfile->division_name }}
                      <div style="font-size:11px;color:var(--u-muted);font-weight:400;margin-top:2px;">Perubahan divisi diatur oleh Admin Administrasi saat rolling pegawai.</div>
                    </dd>
                  </div>
                </dl>
              @endif
            @endif
          </div>

          @if ($isInternProfile)
            <!-- Seksi Data Akademik & Dosen Pembimbing -->
            <div class="db-profile-section">
              <div class="db-profile-section__head">
                <span class="db-profile-section__title">Informasi Akademik</span>
                <span class="db-profile-section__sub">Institusi, prodi, dan periode ditetapkan sesuai pendaftaran</span>
              </div>

              <dl class="db-profile-readonly">
                <div>
                  <dt>NIM / NISN</dt>
                  <dd style="font-family:var(--font-mono);font-size:12.5px;">{{ $intern->nim_nisn ?: '-' }}</dd>
                </div>
                <div>
                  <dt>Jalur Program</dt>
                  <dd>{{ $intern->track_label }}</dd>
                </div>
                <div>
                  <dt>Kampus / Sekolah</dt>
                  <dd>{{ $intern->institution?->canonical_name ?? '-' }}</dd>
                </div>
                <div>
                  <dt>Program Studi / Jurusan</dt>
                  <dd>{{ $intern->major?->canonical_name ?? '-' }}</dd>
                </div>
              </dl>

              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="profileSupName">Dosen / Guru Pembimbing</label>
                  <input id="profileSupName" type="text" name="supervisor_name" maxlength="120" value="{{ old('supervisor_name', $intern->supervisor_name) }}" placeholder="Nama dosen/guru dari kampus/sekolah" @disabled($isLockedIntern) class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="profileSupContact">Kontak Dosen / Guru (WA / Email)</label>
                  <input id="profileSupContact" type="text" name="supervisor_contact" maxlength="120" value="{{ old('supervisor_contact', $intern->supervisor_contact) }}" placeholder="0813-xxxx-xxxx atau email" @disabled($isLockedIntern) class="db-input">
                </div>
              </div>
            </div>

            <!-- Seksi Kontak Darurat -->
            <div class="db-profile-section">
              <div class="db-profile-section__head">
                <span class="db-profile-section__title">Kontak Darurat</span>
                <span class="db-profile-section__sub">Orang tua atau wali yang dapat dihubungi dalam keadaan darurat</span>
              </div>

              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="profileEmgName">Nama &amp; Hubungan (Orang Tua / Wali)</label>
                  <input id="profileEmgName" type="text" name="emergency_contact_name" maxlength="120" value="{{ old('emergency_contact_name', $intern->emergency_contact_name) }}" placeholder="Contoh: Budi (Ayah)" @disabled($isLockedIntern) class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="profileEmgPhone">No. HP Kontak Darurat</label>
                  <input id="profileEmgPhone" type="tel" name="emergency_contact_phone" maxlength="32" value="{{ old('emergency_contact_phone', $intern->emergency_contact_phone) }}" placeholder="0812-xxxx-xxxx" @disabled($isLockedIntern) class="db-input">
                </div>
              </div>
            </div>

            <!-- Seksi Berkas CV PDF -->
            <div class="db-profile-section">
              <div class="db-profile-section__head">
                <span class="db-profile-section__title">Berkas Curriculum Vitae (CV)</span>
                <span class="db-profile-section__sub">Format PDF, ukuran maksimal 5MB</span>
              </div>

              <div class="db-profile-cv-box">
                <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                  <x-ui.icon name="file-pdf-box" size="22" style="color:{{ $intern->cv_file_path ? '#dc2626' : 'var(--u-faint)' }};flex-shrink:0;" />
                  <div style="min-width:0;">
                    <div style="font-size:13px;font-weight:600;color:var(--p-heading);">
                      {{ $intern->cv_file_path ? 'Berkas CV PDF Tersimpan' : 'Belum Ada CV Diunggah' }}
                    </div>
                    <div style="font-size:12px;color:var(--u-muted);">
                      {{ $intern->cv_file_path ? 'Anda dapat melihat pratinjau, mengunduh, atau mengganti berkas CV terbaru di bawah.' : 'Unggah CV PDF terbaru Anda agar profil administrasi lengkap.' }}
                    </div>
                  </div>
                </div>

                @if ($intern->cv_file_path)
                  <div style="display:flex;flex-wrap:wrap;gap:6px;">
                    <button
                      type="button"
                      onclick="openPdfPreview({{ Js::from(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $intern->id])) }}, {{ Js::from('CV — ' . $user->name) }}, {{ Js::from(route('dashboard.archives.download', ['type' => 'cv', 'id' => $intern->id])) }})"
                      class="db-btn db-btn--sm"
                    >Preview CV</button>
                    <a href="{{ route('dashboard.archives.download', ['type' => 'cv', 'id' => $intern->id]) }}" data-no-pjax class="db-btn db-btn--ghost db-btn--sm">Unduh</a>
                  </div>
                @endif
              </div>

              @unless ($isLockedIntern)
                <div class="db-field">
                  <label class="db-label" for="profileCvFile">{{ $intern->cv_file_path ? 'Ganti Berkas CV PDF (Opsional)' : 'Unggah Berkas CV PDF' }}</label>
                  <input id="profileCvFile" type="file" name="cv_file" accept=".pdf,application/pdf" class="db-input" style="padding-top:5px;font-size:12px;">
                </div>
              @endunless
            </div>
          @endif

          @unless ($isLockedIntern)
            <div style="display:flex;justify-content:flex-end;padding-top:6px;border-top:1px solid var(--u-line-soft);">
              <button type="submit" class="db-btn db-btn--primary">Simpan Data Diri</button>
            </div>
          @endunless
        </form>
      </div>
    </div>

    <!-- Right Column: Penempatan & Dokumen (Intern) + Keamanan Akun (Email & Kata Sandi) -->
    <div style="display:grid;gap:20px;align-content:start;">
      @if ($isInternProfile)
        <!-- Ringkasan Penempatan & Pembimbing BPS -->
        <div class="db-card">
          <div class="db-card__head">
            <div>
              <h2 class="db-card__title">Penempatan &amp; Arsip Surat</h2>
              <div class="db-card__sub">Pembimbing fungsi BPS dan surat resmi magang</div>
            </div>
            <button type="button" onclick="switchTab('archives', 'Arsip Surat')" class="db-btn db-btn--ghost db-btn--sm">Arsip Surat</button>
          </div>
          <div class="db-card__body" style="display:grid;gap:16px;">
            <div>
              <div class="db-profile-section__title" style="margin-bottom:8px;">Pembimbing BPS Aktif</div>
              @if ($mentorOfIntern)
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
                  <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                    @if ($mentorOfIntern->user?->photo_url)
                      <img src="{{ $mentorOfIntern->user->photo_url }}" alt="{{ $mentorOfIntern->user->name }}" onclick="openPhotoLightbox(this.src, this.alt)" style="width:42px;height:42px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);cursor:zoom-in;flex-shrink:0;">
                    @else
                      <span class="ui-avatar" style="width:42px;height:42px;font-size:14px;border-radius:10px;flex-shrink:0;">{{ $mentorInitials }}</span>
                    @endif
                    <div style="min-width:0;">
                      <div style="font-size:13.5px;font-weight:600;color:var(--p-heading);">{{ $mentorOfIntern->user->name }}</div>
                      <div style="font-size:12px;color:var(--u-muted);">{{ $mentorOfIntern->division_name }}</div>
                    </div>
                  </div>
                  <div style="display:flex;gap:6px;flex-shrink:0;">
                    <a href="{{ route('dashboard.mentors.show', $mentorOfIntern) }}" class="db-btn db-btn--sm">Detail</a>
                    @if ($mentorWa)
                      <a href="{{ $mentorWa }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--primary db-btn--sm">WA</a>
                    @endif
                  </div>
                </div>
              @else
                <div style="font-size:12.5px;color:var(--u-muted);padding:10px 12px;border-radius:9px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
                  Pembimbing belum ditetapkan oleh pengelola magang BPS.
                </div>
              @endif
            </div>

            <div style="border-top:1px solid var(--u-line-soft);padding-top:14px;">
              <div class="db-profile-section__title" style="margin-bottom:8px;">Surat Resmi Terarsip ({{ $intern->letters->count() }})</div>
              @if ($intern->letters->isNotEmpty())
                <div style="display:grid;gap:8px;">
                  @foreach ($intern->letters as $l)
                    @php $lLabel = \App\Models\InternshipLetter::TYPES[$l->type] ?? $l->type; @endphp
                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;padding:9px 11px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
                      <div style="min-width:0;">
                        <div style="font-size:12.5px;font-weight:600;color:var(--p-heading);">{{ $lLabel }}</div>
                        <div style="font-size:11.5px;color:var(--u-muted);font-family:var(--font-mono);">{{ $l->letter_number }}</div>
                      </div>
                      <div style="display:flex;gap:6px;">
                        @if ($l->hasLocalFile())
                          <button
                            type="button"
                            onclick="openPdfPreview({{ Js::from(route('dashboard.archives.preview', ['type' => 'letter', 'id' => $l->id])) }}, {{ Js::from($lLabel . ' — ' . $l->letter_number) }}, {{ Js::from(route('dashboard.archives.download', ['type' => 'letter', 'id' => $l->id])) }})"
                            class="db-btn db-btn--sm"
                          >Preview</button>
                        @endif
                        @if ($l->hasExternalUrl())
                          <a href="{{ $l->external_url }}" target="_blank" rel="noopener noreferrer" class="db-btn db-btn--sm">Drive</a>
                        @endif
                      </div>
                    </div>
                  @endforeach
                </div>
              @else
                <div style="font-size:12.5px;color:var(--u-muted);">Belum ada arsip surat terkait akun Anda.</div>
              @endif
            </div>

            @if ($intern->mentorHistories->count() > 1)
              <div style="border-top:1px solid var(--u-line-soft);padding-top:14px;">
                <div class="db-profile-section__title" style="margin-bottom:8px;">Riwayat Pembimbing</div>
                <div style="display:grid;gap:6px;">
                  @foreach ($intern->mentorHistories as $mh)
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;padding:7px 10px;border-radius:8px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
                      <div>
                        <strong style="color:var(--p-heading);">{{ $mh->mentor?->user?->name ?? 'Pembimbing' }}</strong>
                        <div style="font-size:11px;color:var(--u-muted);">
                          {{ $mh->mentor?->division_name ?? '-' }} · {{ $mh->assigned_at?->format('d M Y') ?? '-' }}{{ $mh->unassigned_at ? ' s.d. ' . $mh->unassigned_at->format('d M Y') : '' }}
                        </div>
                      </div>
                      <span class="ui-chip {{ $mh->unassigned_at ? '' : 'ui-chip--green' }}" style="font-size:10.5px;">{{ $mh->unassigned_at ? 'Sebelumnya' : 'Aktif' }}</span>
                    </div>
                  @endforeach
                </div>
              </div>
            @endif
          </div>
        </div>
      @endif

      <!-- Keamanan Akun: Email & Kata Sandi -->
      <div class="db-card">
        <div class="db-card__head">
          <div>
            <h2 class="db-card__title">Email &amp; Kata Sandi</h2>
            <div class="db-card__sub">
              @if ($user->must_change_password)
                Anda masih menggunakan kata sandi default. Wajib masukkan kata sandi baru minimal 8 karakter.
              @else
                Email dipakai untuk masuk. Setiap perubahan di sini wajib dikonfirmasi dengan kata sandi saat ini.
              @endif
            </div>
          </div>
        </div>
        <div class="db-card__body">
          @if ($isLockedIntern && ! $user->must_change_password)
            <div style="font-size:13px;color:var(--u-muted);line-height:1.55;">Akun alumni dalam mode baca (arsip). Email dan kata sandi tidak dapat diubah lagi.</div>
          @else
            <form action="{{ route('dashboard.credentials.update') }}" method="POST" style="display:grid;gap:14px;">
              @csrf
              <div class="db-field">
                <label class="db-label" for="credEmail">Alamat Email</label>
                <input id="credEmail" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email" class="db-input">
              </div>
              <div class="db-field">
                <label class="db-label" for="pwCurrent">Kata Sandi Saat Ini</label>
                <input id="pwCurrent" type="password" name="current_password" required autocomplete="current-password" class="db-input">
              </div>
              <div class="db-grid-2">
                <div class="db-field">
                  <label class="db-label" for="pwNew">Kata Sandi Baru {{ $user->must_change_password ? '(wajib)' : '(opsional)' }}</label>
                  <input id="pwNew" type="password" name="new_password" minlength="8" @required($user->must_change_password) autocomplete="new-password" class="db-input">
                </div>
                <div class="db-field">
                  <label class="db-label" for="pwConfirm">Ulangi Kata Sandi Baru</label>
                  <input id="pwConfirm" type="password" name="new_password_confirmation" minlength="8" @required($user->must_change_password) autocomplete="new-password" class="db-input">
                </div>
              </div>
              <div style="display:flex;justify-content:flex-end;padding-top:4px;">
                <button type="submit" class="db-btn db-btn--primary">Simpan Email &amp; Kata Sandi</button>
              </div>
            </form>
          @endif
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  window.previewProfileAvatar = function (input) {
    const file = input && input.files && input.files[0];
    if (!file || !file.type.startsWith('image/')) return;
    const img = document.getElementById('profileHeroAvatarImg');
    const fallback = document.getElementById('profileHeroAvatarFallback');
    if (!img) return;
    if (img.dataset.objectUrl) {
      URL.revokeObjectURL(img.dataset.objectUrl);
    }
    const url = URL.createObjectURL(file);
    img.src = url;
    img.dataset.objectUrl = url;
    img.style.display = 'block';
    if (fallback) fallback.style.display = 'none';
  };
</script>
