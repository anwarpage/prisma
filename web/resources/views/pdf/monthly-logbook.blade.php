<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Logbook Bulanan — {{ $intern->user?->name }} ({{ $monthLabel }})</title>
  <style>
    @page { margin: 18mm 16mm 18mm 16mm; }
    * { box-sizing: border-box; }
    body {
      font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
      font-size: 10.5px;
      color: #1e293b;
      line-height: 1.45;
      margin: 0;
    }
    .header {
      border-bottom: 2px solid #0f4c81;
      padding-bottom: 10px;
      margin-bottom: 14px;
    }
    .header-title {
      font-size: 13px;
      font-weight: 700;
      color: #0f4c81;
      text-transform: uppercase;
      letter-spacing: 0.4px;
    }
    .header-sub {
      font-size: 10px;
      color: #475569;
      margin-top: 2px;
    }
    .doc-title {
      text-align: center;
      font-size: 12.5px;
      font-weight: 700;
      text-transform: uppercase;
      margin: 12px 0 4px;
      color: #0f172a;
    }
    .doc-period {
      text-align: center;
      font-size: 10.5px;
      color: #475569;
      margin-bottom: 14px;
    }
    .meta-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 12px;
      background: #f8fafc;
      border: 1px solid #cbd5e1;
    }
    .meta-table td {
      padding: 5px 8px;
      vertical-align: top;
      font-size: 10px;
    }
    .meta-label {
      width: 18%;
      color: #64748b;
      font-weight: 600;
    }
    .meta-val {
      width: 32%;
      color: #0f172a;
    }
    .summary-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
    }
    .summary-table td {
      border: 1px solid #cbd5e1;
      padding: 6px 8px;
      text-align: center;
      background: #ffffff;
    }
    .sum-label {
      display: block;
      font-size: 8.5px;
      color: #64748b;
      text-transform: uppercase;
    }
    .sum-val {
      display: block;
      font-size: 12px;
      font-weight: 700;
      color: #0f172a;
      margin-top: 2px;
    }
    table.log-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 18px;
    }
    table.log-table th {
      background: #0f4c81;
      color: #ffffff;
      font-size: 9.5px;
      font-weight: 700;
      text-align: left;
      padding: 7px 6px;
      border: 1px solid #0f4c81;
    }
    table.log-table td {
      border: 1px solid #cbd5e1;
      padding: 6px;
      vertical-align: top;
      font-size: 9.5px;
    }
    table.log-table tr:nth-child(even) td {
      background: #f8fafc;
    }
    .badge {
      display: inline-block;
      padding: 2px 6px;
      border-radius: 3px;
      font-size: 8.5px;
      font-weight: 700;
    }
    .badge-ok { background: #dcfce7; color: #166534; }
    .badge-warn { background: #fef3c7; color: #92400e; }
    .badge-danger { background: #fee2e2; color: #991b1b; }
    .badge-sky { background: #e0f2fe; color: #075985; }
    .muted { color: #64748b; font-size: 8.5px; }
    .sign-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 18px;
      page-break-inside: avoid;
    }
    .sign-table td {
      width: 50%;
      text-align: center;
      vertical-align: top;
      padding: 4px 12px;
      font-size: 10px;
    }
    .sign-space { height: 56px; }
    .sign-name {
      font-weight: 700;
      text-decoration: underline;
    }
    .footer-note {
      margin-top: 16px;
      font-size: 8.5px;
      color: #64748b;
      border-top: 1px solid #e2e8f0;
      padding-top: 6px;
    }
  </style>
</head>
<body>
  @php
    $pdfId = $pdfIdentity ?? \App\Models\AppSetting::pdfIdentity();
  @endphp
  <div class="header">
    <div class="header-title">{{ $pdfId['office_name'] }}</div>
    <div class="header-sub">{{ $pdfId['office_subtitle'] }}</div>
    @if (! empty($pdfId['office_address']))
      <div class="header-sub" style="font-size:9px;color:#64748b;">{{ $pdfId['office_address'] }}</div>
    @endif
  </div>

  <div class="doc-title">Laporan Logbook Harian Magang</div>
  <div class="doc-period">Periode Bulan: <strong>{{ $monthLabel }}</strong></div>

  <table class="meta-table">
    <tr>
      <td class="meta-label">Nama Peserta</td>
      <td class="meta-val"><strong>{{ $intern->user?->name ?? '-' }}</strong></td>
      <td class="meta-label">Pembimbing BPS</td>
      <td class="meta-val">{{ $intern->mentor?->user?->name ?? 'Belum ditetapkan' }}</td>
    </tr>
    <tr>
      <td class="meta-label">NIM / NISN</td>
      <td class="meta-val">{{ $intern->nim_nisn ?: '-' }}</td>
      <td class="meta-label">Fungsi / Tim Kerja</td>
      <td class="meta-val">{{ $intern->mentor ? $intern->mentor->division_name : '-' }}</td>
    </tr>
    <tr>
      <td class="meta-label">Institusi / Jurusan</td>
      <td class="meta-val">{{ $intern->institution?->canonical_name ?? '-' }}{{ $intern->major ? ' — ' . $intern->major->canonical_name : '' }}</td>
      <td class="meta-label">Periode Magang</td>
      <td class="meta-val">{{ $intern->start_date?->format('d M Y') ?? '-' }} s.d. {{ $intern->end_date?->format('d M Y') ?? '-' }}</td>
    </tr>
  </table>

  <table class="summary-table">
    <tr>
      <td><span class="sum-label">Total Catatan</span><span class="sum-val">{{ $summary['total'] }} hari</span></td>
      <td><span class="sum-label">Hadir</span><span class="sum-val">{{ $summary['hadir'] }}</span></td>
      @if (($summary['dinas_luar'] ?? 0) > 0)
        <td><span class="sum-label">Dinas Luar / WFH</span><span class="sum-val">{{ $summary['dinas_luar'] }}</span></td>
      @endif
      <td><span class="sum-label">Izin / Sakit</span><span class="sum-val">{{ $summary['izin'] + $summary['sakit'] }}</span></td>
      <td><span class="sum-label">Disetujui Pembimbing</span><span class="sum-val">{{ $summary['approved'] }} / {{ $summary['total'] }}</span></td>
    </tr>
  </table>

  <table class="log-table">
    <thead>
      <tr>
        <th style="width:5%;text-align:center;">No</th>
        <th style="width:15%;">Tanggal</th>
        <th style="width:15%;">Kehadiran</th>
        <th style="width:47%;">Uraian Kegiatan &amp; Luaran</th>
        <th style="width:18%;">Status Verifikasi</th>
      </tr>
    </thead>
    <tbody>
      @forelse ($entries as $idx => $entry)
        @php
          $attBadge = match ($entry->attendance_status) {
              'HADIR' => 'badge-ok',
              'DINAS_LUAR' => 'badge-sky',
              'IZIN' => 'badge-warn',
              default => 'badge-danger',
          };
          $appBadge = match ($entry->approval_status) {
              'APPROVED' => 'badge-ok',
              'REVISION' => 'badge-danger',
              default => 'badge-warn',
          };
        @endphp
        <tr>
          <td style="text-align:center;">{{ $idx + 1 }}</td>
          <td>
            <strong>{{ $entry->log_date->format('d/m/Y') }}</strong><br>
            <span class="muted">{{ $entry->log_date->locale('id')->translatedFormat('l') }}</span>
          </td>
          <td>
            <span class="badge {{ $attBadge }}">{{ $entry->attendance_label }}</span>
            @if ($entry->check_in_time)
              <div class="muted" style="margin-top:3px;">{{ $entry->check_in_time }}{{ $entry->check_out_time ? ' – ' . $entry->check_out_time : '' }}</div>
            @endif
          </td>
          <td>
            <strong>{{ $entry->activity_title }}</strong>
            <div style="margin-top:2px;">{{ $entry->activity_description }}</div>
            @if ($entry->output_result)
              <div class="muted" style="margin-top:3px;"><strong>Luaran:</strong> {{ $entry->output_result }}</div>
            @endif
            @if ($entry->photo_path)
              <div class="muted" style="margin-top:2px;"><em>Lampiran: Foto dokumentasi tersimpan di PRISMA</em></div>
            @endif
          </td>
          <td>
            <span class="badge {{ $appBadge }}">{{ $entry->approval_label }}</span>
            @if ($entry->is_late_submission)
              <div class="muted" style="margin-top:2px;"><em>{{ $entry->late_label }}</em></div>
            @endif
            @if ($entry->reviewed_at)
              <div class="muted" style="margin-top:3px;">{{ $entry->reviewed_at->format('d/m/Y') }}</div>
            @endif
            @if ($entry->mentor_note)
              <div class="muted" style="margin-top:2px;">Catatan: {{ $entry->mentor_note }}</div>
            @endif
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="5" style="text-align:center;padding:18px;color:#64748b;">
            Belum ada catatan logbook harian pada bulan {{ $monthLabel }}.
          </td>
        </tr>
      @endforelse
    </tbody>
  </table>

  <table class="sign-table">
    <tr>
      <td>
        <div>Mengetahui,</div>
        <div><strong>Pembimbing {{ $pdfId['office_name'] }}</strong></div>
        <div class="sign-space"></div>
        <div class="sign-name">{{ $intern->mentor?->user?->name ?? '........................................' }}</div>
        @if ($intern->mentor?->nip)
          <div class="muted">NIP. {{ $intern->mentor->nip }}</div>
        @endif
      </td>
      <td>
        <div>{{ $pdfId['pdf_city'] }}, {{ now()->locale('id')->translatedFormat('d F Y') }}</div>
        <div><strong>Peserta Magang</strong></div>
        <div class="sign-space"></div>
        <div class="sign-name">{{ $intern->user?->name ?? '........................................' }}</div>
        @if ($intern->nim_nisn)
          <div class="muted">NIM/NISN. {{ $intern->nim_nisn }}</div>
        @endif
      </td>
    </tr>
  </table>

  <div class="footer-note">
    {{ rtrim($pdfId['pdf_footer_note'], '.') }} pada {{ $printedAt }} WITA.
  </div>
</body>
</html>
