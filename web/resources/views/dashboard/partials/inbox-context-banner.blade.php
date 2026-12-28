@php
  $fromInbox = (string) request()->query('from_inbox', '');
  $inboxBanners = [
      'ending_soon' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Peserta Segera Selesai Magang (≤ 7 Hari)',
          'desc' => 'Menampilkan peserta aktif yang masa magangnya segera berakhir. Pastikan evaluasi bulanan dan surat keterangan selesai telah disiapkan.',
          'reset_url' => route('dashboard', ['tab' => 'interns', 'filter_group' => 'active']),
      ],
      'incomplete' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Biodata Pendaftaran Belum Lengkap',
          'desc' => 'Menampilkan peserta aktif yang belum menyelesaikan pengisian biodata dan dokumen pendaftaran awal.',
          'reset_url' => route('dashboard', ['tab' => 'interns', 'filter_group' => 'active']),
      ],
      'unassigned' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Peserta Belum Memiliki Pembimbing',
          'desc' => 'Seret peserta dari panel "Belum Ada Pembimbing" di kiri ke kartu pembimbing tujuan di sebelah kanan.',
          'reset_url' => route('dashboard', ['tab' => 'mentors', 'view' => 'grouping']),
      ],
      'pending_logbooks' => [
          'tone' => 'info',
          'title' => 'Tindak Lanjut: Logbook Menunggu Verifikasi',
          'desc' => 'Daftar di bawah disaring khusus pada entri absen & logbook berstatus Menunggu Verifikasi.',
          'reset_url' => route('dashboard', ['tab' => 'logbooks']),
      ],
      'revision_logbooks' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Logbook Perlu Direvisi',
          'desc' => 'Daftar di bawah menampilkan entri logbook yang dikembalikan pembimbing. Periksa catatan pembimbing lalu perbarui entri terkait.',
          'reset_url' => route('dashboard', ['tab' => 'logbooks']),
      ],
      'today_logbook' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Absen & Logbook Hari Ini Belum Diisi',
          'desc' => 'Klik tombol "Isi Absen & Logbook Sekarang" pada kartu yang disorot di bawah untuk mencatat kehadiran hari ini.',
          'reset_url' => route('dashboard', ['tab' => 'logbooks']),
      ],
      'overdue_milestone' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Milestone Proyek Melewati Target Tanggal',
          'desc' => 'Menampilkan proyek akhir yang memiliki milestone belum selesai melewati tenggat target. Buka detail proyek untuk memperbarui progresnya.',
          'reset_url' => route('dashboard', ['tab' => 'projects']),
      ],
      'pending_project' => [
          'tone' => 'info',
          'title' => 'Tindak Lanjut: Proyek Menunggu Persetujuan',
          'desc' => 'Daftar di bawah disaring ke proyek berstatus Menunggu Review agar Anda dapat langsung meninjaunya.',
          'reset_url' => route('dashboard', ['tab' => 'projects']),
      ],
      'revision_project' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Proyek Akhir Perlu Direvisi',
          'desc' => 'Buka proyek yang disaring di bawah untuk membaca catatan pembimbing dan mengirim pembaruan revisi.',
          'reset_url' => route('dashboard', ['tab' => 'projects']),
      ],
      'missing_project' => [
          'tone' => 'info',
          'title' => 'Tindak Lanjut: Proyek Akhir Belum Ditambahkan',
          'desc' => 'Gunakan tombol "Tambah Proyek" atau lihat bagian Proyek Akhir pada profil peserta untuk menindaklanjuti.',
          'reset_url' => null,
      ],
      'due_evaluations' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Evaluasi Bulanan Menunggu Penilaian',
          'desc' => 'Pantau daftar evaluasi bulanan berikut dan ingatkan pembimbing terkait untuk menuntaskan periode yang jatuh tempo.',
          'reset_url' => route('dashboard', ['tab' => 'reviews', 'view' => 'evaluations']),
      ],
      'due_eval' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Evaluasi Bulanan Jatuh Tempo',
          'desc' => 'Formulir evaluasi periode terkait sudah diarahkan langsung di bawah. Lengkapi penilaian per aspek lalu simpan.',
          'reset_url' => null,
      ],
      'mentor_feedback' => [
          'tone' => 'info',
          'title' => 'Tindak Lanjut: Evaluasi Akhir Pembimbing Sudah Dibuka',
          'desc' => 'Silakan isi umpan balik objektif terhadap pembimbingan Anda pada formulir di bawah sebelum masa magang berakhir.',
          'reset_url' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']),
      ],
      'missing_penerimaan' => [
          'tone' => 'info',
          'title' => 'Tindak Lanjut: Dokumen Surat Penerimaan Magang',
          'desc' => 'Surat Penerimaan Magang dari BPS belum tersedia pada daftar dokumen Anda. Hubungi admin bila berkas resmi belum diunggah.',
          'reset_url' => route('dashboard', ['tab' => 'archives']),
      ],
      'quota' => [
          'tone' => 'warn',
          'title' => 'Tindak Lanjut: Kuota Kapasitas Magang Kantor Penuh',
          'desc' => 'Ubah batas kapasitas kursi aktif pada bagian Kuota Kapasitas Magang Kantor di bawah apabila ingin menambah kuota.',
          'reset_url' => route('dashboard', ['tab' => 'settings', 'section' => 'office']),
      ],
  ];

  $activeInboxBanner = $fromInbox !== '' ? ($inboxBanners[$fromInbox] ?? null) : null;
@endphp

@if ($activeInboxBanner)
  <div class="db-banner db-banner--{{ $activeInboxBanner['tone'] }} db-inbox-context" role="status" data-inbox-banner="{{ $fromInbox }}">
    <div style="display:flex;align-items:flex-start;gap:10px;min-width:0;flex:1;">
      <span style="flex-shrink:0;margin-top:2px;">
        <x-ui.icon :name="$activeInboxBanner['tone'] === 'warn' ? 'triangle-alert' : 'info'" size="16" />
      </span>
      <div style="display:grid;gap:2px;">
        <strong>{{ $activeInboxBanner['title'] }}</strong>
        <span style="font-size:12.5px;opacity:.92;">{{ $activeInboxBanner['desc'] }}</span>
      </div>
    </div>
    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
      <a href="{{ route('dashboard', ['tab' => 'activities', 'view' => 'todos']) }}" class="db-btn db-btn--ghost db-btn--sm">Kembali ke Inbox</a>
      @if (! empty($activeInboxBanner['reset_url']))
        <a href="{{ $activeInboxBanner['reset_url'] }}" class="db-btn db-btn--sm">Tampilkan Semua</a>
      @endif
    </div>
  </div>
@endif
