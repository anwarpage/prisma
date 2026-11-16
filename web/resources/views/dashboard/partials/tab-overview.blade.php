@php
  $totalInternsCount = max(1, $interns->count());
  $kampusCount = $interns->where('admission_track', 'KAMPUS_MANDIRI')->count();
  $kemnakerCount = $interns->where('admission_track', 'MAGANGHUB_KEMNAKER')->count();
  $kampusPct = round(($kampusCount / $totalInternsCount) * 100);
  $kemnakerPct = 100 - $kampusPct;

  $activeCount = $interns->where('status', 'ACTIVE')->count();
  $completedCount = $interns->where('status', 'COMPLETED')->count();
  $pendingCount = $interns->where('status', 'PENDING')->count();

  // Donut SVG math (r = 46, circumference = 289.03)
  $circ = 289.03;
  $kampusDash = round(($kampusPct / 100) * $circ, 2);
  $kemnakerDash = round($circ - $kampusDash, 2);
@endphp

<div style="display:grid;gap:20px;">
  <!-- Page Header -->
  <div class="db-page-head">
    <div>
      <h1>Ringkasan Operasional</h1>
      <p>
        @if ($user->isSuperAdmin())
          Visualisasi kapasitas 6 fungsi kerja BPS, proporsi jalur masuk, sebaran institusi, dan evaluasi magang.
        @elseif ($user->isMentor())
          Ringkasan kapasitas bimbingan Fungsi {{ $user->mentorProfile?->bps_division ?? 'BPS' }} dan progres mahasiswa.
        @else
          Status penempatan magang, berkas surat pengantar, proyek akhir, dan evaluasi pembimbing Anda.
        @endif
      </p>
    </div>

    @if ($user->isSuperAdmin() || $user->isMentor())
      <div style="display:flex;align-items:center;gap:8px;">
        <button type="button" onclick="openModal('modalAddIntern')" class="db-btn db-btn--primary">
          <span>+ Tambah Peserta</span>
        </button>
        <button type="button" onclick="openModal('modalAddLetter')" class="db-btn">
          <span>Unggah Surat PDF</span>
        </button>
      </div>
    @endif
  </div>

  <!-- 4 KPI Cards -->
  <div class="db-metrics">
    <div class="db-metric">
      <div class="db-metric__label">
        <span>Sisa Kuota Periode</span>
        <span class="ui-chip ui-chip--ok"><span class="ui-dot"></span>Tersedia</span>
      </div>
      <div class="db-metric__val">{{ $remainingQuota }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ {{ $totalMaxQuota }} kursi</span></div>
      <div class="db-metric__meta">{{ $overlappingActiveCount }} peserta aktif pada rentang tanggal</div>
    </div>

    <div class="db-metric">
      <div class="db-metric__label">
        <span>Total Peserta</span>
        <span class="ui-chip">{{ $activeCount }} aktif</span>
      </div>
      <div class="db-metric__val">{{ $interns->count() }}</div>
      <div class="db-metric__meta">{{ $completedCount }} selesai · {{ $pendingCount }} menunggu</div>
    </div>

    <div class="db-metric">
      <div class="db-metric__label">
        <span>Mitra Institusi</span>
        <span class="ui-chip">{{ $majors->count() }} jurusan</span>
      </div>
      <div class="db-metric__val">{{ $institutions->count() }}</div>
      <div class="db-metric__meta">{{ $letters->count() }} arsip surat pengantar PDF</div>
    </div>

    <div class="db-metric">
      <div class="db-metric__label">
        <span>Indeks Evaluasi</span>
        <span class="ui-chip ui-chip--accent">{{ $sentimentStats['positive'] }} positif</span>
      </div>
      <div class="db-metric__val">{{ number_format($sentimentStats['avg_rating'], 1) }} <span style="font-size:14px;font-weight:400;color:var(--u-muted);">/ 10</span></div>
      <div class="db-metric__meta">{{ $sentimentStats['total'] }} ulasan terekam (Skala 1–10)</div>
    </div>
  </div>

  @if ($user->isIntern() && $user->internProfile)
    @php $myIntern = $user->internProfile; @endphp
    <div class="db-card">
      <div class="db-card__head">
        <div style="display:flex;align-items:center;gap:12px;">
          @if ($myIntern->photo_url)
            <img src="{{ $myIntern->photo_url }}" alt="{{ $user->name }}" style="width:44px;height:44px;border-radius:10px;object-fit:cover;border:1px solid var(--u-line);">
          @else
            <span class="ui-avatar" style="width:44px;height:44px;font-size:15px;border-radius:10px;">{{ collect(explode(' ', $user->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}</span>
          @endif
          <div>
            <h2 class="db-card__title">Profil & Status Penempatan Magang Anda</h2>
            <div class="db-card__sub">{{ $myIntern->institution?->canonical_name }} · {{ $myIntern->major?->canonical_name }} {{ $myIntern->semester ? '· Semester ' . $myIntern->semester : '' }}</div>
          </div>
        </div>
        <div style="display:flex;align-items:center;gap:8px;">
          <button
            type="button"
            onclick="openInternDetailModal({{ Js::from([
              'id' => $myIntern->id,
              'name' => $user->name,
              'email' => $user->email,
              'nim_nisn' => $myIntern->nim_nisn,
              'photo_url' => $myIntern->photo_url,
              'institution' => $myIntern->institution?->canonical_name,
              'major' => $myIntern->major?->canonical_name,
              'admission_track' => $myIntern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'MagangHub Kemnaker' : 'Kampus / Mandiri',
              'mentor' => $myIntern->mentor?->user?->name ?? 'Belum ditetapkan',
              'division' => $myIntern->mentor?->bps_division ?? '-',
              'period' => ($myIntern->start_date?->format('d M Y') ?? '-') . ' – ' . ($myIntern->end_date?->format('d M Y') ?? '-'),
              'duration_days' => $myIntern->duration_days,
              'status' => $myIntern->status,
              'phone' => $myIntern->phone,
              'gender' => $myIntern->gender,
              'semester' => $myIntern->semester,
              'address' => $myIntern->address,
              'bio' => $myIntern->bio,
              'project_title' => $myIntern->project_title,
              'project_description' => $myIntern->project_description,
              'project_url' => $myIntern->project_url_or_file,
              'cv_preview_url' => $myIntern->cv_file_path ? route('dashboard.archives.preview', ['type' => 'cv', 'id' => $myIntern->id]) : null,
              'cv_download_url' => $myIntern->cv_file_path ? route('dashboard.archives.download', ['type' => 'cv', 'id' => $myIntern->id]) : null,
              'letter_preview_url' => $myIntern->letter_id ? route('dashboard.archives.preview', ['type' => 'letter', 'id' => $myIntern->letter_id]) : null,
              'letter_download_url' => $myIntern->letter_id ? route('dashboard.archives.download', ['type' => 'letter', 'id' => $myIntern->letter_id]) : null,
              'update_url' => route('dashboard.interns.metadata', $myIntern),
              'redirect_tab' => 'overview',
            ]) }})"
            class="db-btn db-btn--sm"
          >Detail & Edit Biodata</button>
          <span class="ui-chip {{ $myIntern->status === 'ACTIVE' ? 'ui-chip--ok' : ($myIntern->status === 'COMPLETED' ? 'ui-chip--accent' : 'ui-chip--warn') }}">
            <span class="ui-dot"></span>{{ $myIntern->status }}
          </span>
        </div>
      </div>
      <div class="db-card__body">
        <div class="db-metrics" style="grid-template-columns:repeat(4,minmax(0,1fr));">
          <div>
            <div style="font-size:12px;color:var(--u-muted);">Pembimbing BPS</div>
            <div style="font-size:14px;font-weight:500;margin-top:4px;">{{ $myIntern->mentor?->user?->name ?? 'Belum ditetapkan' }}</div>
            <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">Fungsi {{ $myIntern->mentor?->bps_division ?? '-' }}</div>
          </div>
          <div>
            <div style="font-size:12px;color:var(--u-muted);">Jalur Masuk</div>
            <div style="font-size:14px;font-weight:500;margin-top:4px;">{{ $myIntern->admission_track === 'MAGANGHUB_KEMNAKER' ? 'MagangHub Kemnaker' : 'Kampus / Mandiri' }}</div>
            <div style="font-size:12px;color:var(--u-muted);margin-top:2px;font-family:var(--font-mono);">NIM {{ $myIntern->nim_nisn }}</div>
          </div>
          <div>
            <div style="font-size:12px;color:var(--u-muted);">Periode Penempatan</div>
            <div style="font-size:14px;font-weight:500;margin-top:4px;font-variant-numeric:tabular-nums;">{{ $myIntern->start_date?->format('d M Y') }} – {{ $myIntern->end_date?->format('d M Y') }}</div>
            <div style="font-size:12px;color:var(--u-muted);margin-top:2px;">{{ $myIntern->duration_days }} hari kerja</div>
          </div>
          <div>
            <div style="font-size:12px;color:var(--u-muted);">Berkas & Proyek</div>
            <div style="font-size:14px;font-weight:500;margin-top:4px;">{{ $myIntern->project_title ?: 'Belum diisi' }}</div>
            <div style="margin-top:6px;display:flex;gap:6px;">
              @if ($myIntern->letter_id)
                <button
                  type="button"
                  onclick="openPdfPreview('{{ route('dashboard.archives.preview', ['type' => 'letter', 'id' => $myIntern->letter_id]) }}', 'Surat Pengantar Magang', '{{ route('dashboard.archives.download', ['type' => 'letter', 'id' => $myIntern->letter_id]) }}')"
                  class="db-btn db-btn--sm"
                >Preview Surat PDF</button>
              @endif
              <button type="button" onclick="switchTab('projects', 'Proyek Akhir')" class="db-btn db-btn--sm">Proyek</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  @endif

  <!-- ROW 1 DIAGRAMS: Okupansi 6 Fungsi BPS (Visual Column Chart) + Donut Proporsi Jalur Masuk -->
  <div class="db-grid-split">
    <!-- Diagram 1: Grafik Kapasitas & Okupansi 6 Fungsi BPS -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Diagram Okupansi Kuota per Fungsi BPS</h2>
          <div class="db-card__sub">Perbandingan kursi terisi vs kuota maksimal ({{ $quotaStart }} s.d. {{ $quotaEnd }})</div>
        </div>
        <form action="{{ route('dashboard') }}" method="GET" style="display:flex;align-items:center;gap:6px;">
          <input type="hidden" name="tab" value="overview">
          <input type="date" name="quota_start" value="{{ $quotaStart }}" class="db-input" style="width:128px;height:30px;font-size:12px;">
          <span style="font-size:12px;color:var(--u-muted);">–</span>
          <input type="date" name="quota_end" value="{{ $quotaEnd }}" class="db-input" style="width:128px;height:30px;font-size:12px;">
          <button type="submit" class="db-btn db-btn--sm">Hitung</button>
        </form>
      </div>

      <div class="db-card__body" style="display:grid;gap:18px;">
        <!-- Visual Vertical Bar Diagram -->
        <div style="display:grid;grid-template-columns:repeat({{ max(1, $mentors->count()) }}, minmax(0, 1fr));gap:12px;align-items:end;height:168px;padding:16px 12px 8px;border-radius:10px;background:var(--u-fill);border:1px solid var(--u-line-soft);">
          @foreach ($mentors as $m)
            @php
              $pct = $m->max_quota > 0 ? min(100, round(($m->active_interns_count / $m->max_quota) * 100)) : 0;
              $barColor = $pct >= 100 ? '#d97706' : 'var(--p-accent)';
            @endphp
            <div style="display:flex;flex-direction:column;align-items:center;gap:6px;height:100%;justify-content:flex-end;">
              <div style="font-family:var(--font-mono);font-size:11px;font-weight:600;color:var(--u-ink);font-variant-numeric:tabular-nums;">
                {{ $m->active_interns_count }}/{{ $m->max_quota }}
              </div>
              <div style="width:100%;max-width:44px;height:104px;border-radius:6px;background:var(--u-fill-2);display:flex;align-items:flex-end;overflow:hidden;border:1px solid var(--u-line);">
                <div style="width:100%;height:{{ max(8, $pct) }}%;background:{{ $barColor }};border-radius:4px 4px 0 0;transition:height 240ms var(--ease);"></div>
              </div>
              <div style="font-size:11px;font-weight:600;color:var(--u-ink);text-align:center;letter-spacing:0.02em;">
                {{ $m->bps_division }}
              </div>
            </div>
          @endforeach
        </div>

        <!-- Legend & Summary Row -->
        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;font-size:12px;color:var(--u-muted);">
          <div style="display:flex;align-items:center;gap:16px;">
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:var(--p-accent);display:inline-block;"></i>Kursi Terisi (Tersedia)</span>
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:#d97706;display:inline-block;"></i>Kapasitas Penuh</span>
            <span style="display:inline-flex;align-items:center;gap:6px;"><i style="width:10px;height:10px;border-radius:3px;background:var(--u-fill-2);border:1px solid var(--u-line);display:inline-block;"></i>Sisa Kuota</span>
          </div>
          <span style="font-family:var(--font-mono);font-variant-numeric:tabular-nums;">Total: {{ $overlappingActiveCount }} terisi dari {{ $totalMaxQuota }} kursi</span>
        </div>
      </div>
    </div>

    <!-- Diagram 2: Donut Chart Jalur Penerimaan & Status Peserta -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Diagram Proporsi Jalur & Status</h2>
          <div class="db-card__sub">Komposisi peserta berdasarkan jalur masuk</div>
        </div>
        <span class="ui-chip">{{ $interns->count() }} peserta</span>
      </div>

      <div class="db-card__body" style="display:grid;gap:18px;">
        <div style="display:flex;align-items:center;gap:20px;">
          <!-- SVG Donut Chart -->
          <div style="position:relative;width:120px;height:120px;flex-shrink:0;">
            <svg viewBox="0 0 120 120" width="120" height="120" style="transform:rotate(-90deg);">
              <circle cx="60" cy="60" r="46" fill="none" stroke="var(--u-fill-2)" stroke-width="14"/>
              <circle
                cx="60" cy="60" r="46"
                fill="none"
                stroke="#6cbe45"
                stroke-width="14"
                stroke-dasharray="{{ $circ }}"
                stroke-dashoffset="0"
              />
              <circle
                cx="60" cy="60" r="46"
                fill="none"
                style="stroke:var(--p-accent)"
                stroke-width="14"
                stroke-dasharray="{{ $kampusDash }} {{ $kemnakerDash }}"
                stroke-dashoffset="0"
              />
            </svg>
            <div style="position:absolute;inset:0;display:grid;place-items:center;text-align:center;">
              <div>
                <div style="font-size:18px;font-weight:600;line-height:1;font-variant-numeric:tabular-nums;">{{ $kampusPct }}%</div>
                <div style="font-size:10px;color:var(--u-muted);margin-top:2px;">Kampus</div>
              </div>
            </div>
          </div>

          <!-- Donut Legend -->
          <div style="flex:1;display:grid;gap:10px;">
            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12.5px;">
              <span style="display:inline-flex;align-items:center;gap:8px;">
                <i style="width:10px;height:10px;border-radius:50%;background:var(--p-accent);display:inline-block;"></i>
                <span>Kampus / Mandiri</span>
              </span>
              <strong style="font-family:var(--font-mono);">{{ $kampusCount }} ({{ $kampusPct }}%)</strong>
            </div>

            <div style="display:flex;align-items:center;justify-content:space-between;font-size:12.5px;">
              <span style="display:inline-flex;align-items:center;gap:8px;">
                <i style="width:10px;height:10px;border-radius:50%;background:#6cbe45;display:inline-block;"></i>
                <span>MagangHub Kemnaker</span>
              </span>
              <strong style="font-family:var(--font-mono);">{{ $kemnakerCount }} ({{ $kemnakerPct }}%)</strong>
            </div>

            <div style="border-top:1px solid var(--u-line);padding-top:8px;display:grid;grid-template-columns:repeat(3,1fr);gap:6px;text-align:center;">
              <div style="padding:6px;border-radius:7px;background:var(--u-fill);">
                <div style="font-size:14px;font-weight:600;color:#16a34a;font-family:var(--font-mono);">{{ $activeCount }}</div>
                <div style="font-size:10.5px;color:var(--u-muted);">Aktif</div>
              </div>
              <div style="padding:6px;border-radius:7px;background:var(--u-fill);">
                <div style="font-size:14px;font-weight:600;color:var(--p-accent);font-family:var(--font-mono);">{{ $completedCount }}</div>
                <div style="font-size:10.5px;color:var(--u-muted);">Selesai</div>
              </div>
              <div style="padding:6px;border-radius:7px;background:var(--u-fill);">
                <div style="font-size:14px;font-weight:600;color:#d97706;font-family:var(--font-mono);">{{ $pendingCount }}</div>
                <div style="font-size:10.5px;color:var(--u-muted);">Menunggu</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- ROW 2 DIAGRAMS: Sebaran Kampus Asal & Diagram Sentimen Evaluasi -->
  <div class="db-grid-2">
    <!-- Diagram 3: Sebaran Peserta per Institusi / Kampus -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Diagram Sebaran Asal Institusi</h2>
          <div class="db-card__sub">Distribusi peserta berdasarkan kampus dan sekolah mitra</div>
        </div>
      </div>
      <div class="db-card__body" style="display:grid;gap:12px;">
        @php $maxInstCount = max(1, (int) $institutions->max('interns_count')); @endphp
        @foreach ($institutions->take(5) as $inst)
          @php $instPct = round(($inst->interns_count / $maxInstCount) * 100); @endphp
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:12px;">
              <span style="font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $inst->canonical_name }}</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);flex-shrink:0;">{{ $inst->interns_count }} peserta</span>
            </div>
            <div class="db-bar"><span style="width:{{ max(6, $instPct) }}%;"></span></div>
          </div>
        @endforeach
      </div>
    </div>

    <!-- Diagram 4: Sentimen Evaluasi & Topik Dominan -->
    <div class="db-card">
      <div class="db-card__head">
        <div>
          <h2 class="db-card__title">Diagram Sentimen Evaluasi Dua Arah</h2>
          <div class="db-card__sub">Distribusi kepuasan ulasan pasca-magang</div>
        </div>
        <span class="ui-chip">{{ $sentimentStats['total'] }} ulasan</span>
      </div>
      <div class="db-card__body" style="display:grid;gap:14px;">
        @php
          $tot = max(1, $sentimentStats['total']);
          $posPct = round(($sentimentStats['positive'] / $tot) * 100);
          $neuPct = round(($sentimentStats['neutral'] / $tot) * 100);
          $negPct = round(($sentimentStats['negative'] / $tot) * 100);
        @endphp

        <div style="display:grid;gap:10px;">
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Positif</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['positive'] }} ({{ $posPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $posPct }}%;background:#16a34a;"></span></div>
          </div>

          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Netral</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['neutral'] }} ({{ $neuPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $neuPct }}%;background:#d97706;"></span></div>
          </div>

          <div>
            <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;">
              <span>Perlu Perhatian</span>
              <span style="font-family:var(--font-mono);color:var(--u-muted);">{{ $sentimentStats['negative'] }} ({{ $negPct }}%)</span>
            </div>
            <div class="db-bar"><span style="width:{{ $negPct }}%;background:#dc2626;"></span></div>
          </div>
        </div>

        <div style="border-top:1px solid var(--u-line);padding-top:12px;">
          <div style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--u-muted);margin-bottom:8px;">Topik Evaluasi Dominan</div>
          <div style="display:flex;flex-wrap:wrap;gap:6px;">
            @forelse ($sentimentStats['keywords'] as $kw => $cnt)
              <span class="ui-chip">{{ $kw }} · {{ $cnt }}</span>
            @empty
              <span style="font-size:12px;color:var(--u-muted);">Belum ada kata kunci terekam.</span>
            @endforelse
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
