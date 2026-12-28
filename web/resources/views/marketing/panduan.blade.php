@extends('marketing.layout')
@section('title', 'Panduan PRISMA: alur, cara pakai, aturan, dan pertanyaan umum')
@section('description', 'Panduan lengkap PRISMA BPS Kabupaten Banjar: alur magang, langkah pemakaian untuk 5 peran (Peserta, Pembimbing, Admin Administrasi, Kepala BPS, Super Admin), hak akses, aturan kuota, arsip, dan Zero-Trust Blind Review.')
@section('close', 'Sudah paham alur dan aturannya? Masuk ke PRISMA')

@section('content')
<div class="flow">
  <section class="wrap" aria-labelledby="hero-h">
    <div class="page-head">
      <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Panduan</p>
      <h1 id="hero-h">Panduan PRISMA</h1>
      <p>Alur pemakaian untuk 5 peran di PRISMA (Peserta, Pembimbing, Admin Administrasi, Kepala BPS, dan Super Admin) beserta matriks hak akses, divisi dinamis, arsip berkas, dan <em>Zero-Trust Blind Review</em>.</p>
    </div>
  </section>

  <section class="wrap">
    <div class="grid docs">
      <nav class="docs__toc span-3" aria-label="Daftar isi">
        <b>Cara pakai</b>
        <a href="#alur">Alur magang</a>
        <a href="#peserta">Peserta magang</a>
        <a href="#mentor">Pembimbing BPS</a>
        <a href="#admin">Admin Administrasi</a>
        <a href="#kepala">Kepala BPS</a>
        <a href="#superadmin">Super Admin (TI)</a>
        <b>Aturan sistem</b>
        <a href="#peran">Peran dan hak akses</a>
        <a href="#jalur">Jalur dan status</a>
        <a href="#kuota">Aturan kuota &amp; divisi</a>
        <a href="#arsip">Arsip berkas</a>
        <a href="#evaluasi">Evaluasi &amp; Blind Review</a>
        <a href="#faq">Pertanyaan umum</a>
        <a href="#bantuan">Bantuan</a>
      </nav>

      <div class="docs__body span-8 start-5">
        <section id="alur" aria-labelledby="alur-h">
          <h2 id="alur-h">Alur magang dari pengajuan sampai selesai</h2>
          <p>PRISMA bukan tempat mendaftar. Pengajuan tetap lewat surat pengantar kampus atau portal Maganghub Kemnaker. PRISMA dipakai setelah Anda diterima.</p>
          <div class="note"><b>Belum punya akun?</b><span>Akun peserta dan pembimbing dibuat oleh Admin Administrasi (Bagian Umum) atau Super Admin. Hubungi pengelola magang BPS Kabupaten Banjar.</span></div>
          <div class="il-frame">@include('marketing.il.flow')</div>
        </section>

        <section id="peserta" aria-labelledby="peserta-h">
          <div><span class="role-tag role-tag--orange">Peserta magang</span></div>
          <h2 id="peserta-h">Panduan untuk peserta magang</h2>
          <p>Lima langkah utama, sekitar 10 menit pada hari pertama magang.</p>
          <ol class="steps">
            <li><h3>Masuk dengan akun dari Admin Administrasi</h3><p>Buka halaman Masuk, isi email dan kata sandi awal yang diberikan Admin Administrasi BPS Kabupaten Banjar.</p></li>
            <li><h3>Lengkapi biodata dan ganti kata sandi</h3><p>Buka menu Profil. Ganti kata sandi awal, lalu lengkapi/periksa nama, NIM, kampus, jurusan, CV, dan periode magang Anda.</p></li>
            <li><h3>Isi logbook harian dan proyek magang</h3><p>Catat kegiatan harian di menu Logbook. Khusus Jalur Kampus Mandiri, unggah judul, deskripsi, <em>milestone</em>, dan tautan Proyek Akhir Anda.</p></li>
            <li><h3>Kirim umpan balik pembimbing (Blind Review)</h3><p>Di menu Evaluasi, kirim penilaian dan ulasan untuk pembimbing Anda. Selama magang masih aktif, ulasan Anda tersegel bagi pembimbing dan hanya dapat dibaca oleh Kepala BPS.</p></li>
            <li><h3>Unduh berkas dan akses riwayat Alumni</h3><p>Surat pengantar dan CV Anda tersedia di menu Arsip. Setelah tanggal selesai berakhir, akun otomatis beralih menjadi mode Alumni (<em>read-only</em>).</p></li>
          </ol>
          <div class="il-frame il-frame--orange">@include('marketing.il.role-peserta')</div>
        </section>

        <section id="mentor" aria-labelledby="mentor-h">
          <div><span class="role-tag role-tag--green">Pembimbing BPS</span></div>
          <h2 id="mentor-h">Panduan untuk Pembimbing BPS</h2>
          <p>Pembimbing (baik peran <code>MENTOR</code> murni maupun <code>ADMIN</code>/<code>SUPER_ADMIN</code> berstatus <em>Dual-Hat</em>) fokus mendampingi peserta bimbingannya sendiri secara terisolasi.</p>
          <ol class="steps">
            <li><h3>Lengkapi profil pembimbing</h3><p>Pilih divisi penempatan magang dan kapasitas kuota kursi (Jabatan Fungsional PNS tidak wajib diisi).</p></li>
            <li><h3>Verifikasi logbook &amp; tinjau proyek</h3><p>Di menu Logbook dan Proyek, setujui atau minta revisi catatan harian serta <em>milestone</em> proyek peserta bimbingan Anda.</p></li>
            <li><h3>Atur aspek kurikulum &amp; isi evaluasi bulanan</h3><p>Kelola hingga 5 aspek penilaian kurikulum pribadi (melengkapi 8 aspek standar kantor) dan berikan evaluasi bulanan kepada peserta bimbingan Anda.</p></li>
            <li><h3>Baca umpan balik setelah peserta selesai</h3><p>Umpan balik peserta terhadap Anda otomatis terbuka setelah masa magang peserta berakhir. Anda tidak dapat melihat data maupun umpan balik milik pembimbing lain.</p></li>
          </ol>
          <div class="il-frame il-frame--green">@include('marketing.il.role-mentor')</div>
        </section>

        <section id="admin" aria-labelledby="admin-h">
          <div><span class="role-tag role-tag--green">Admin Administrasi</span></div>
          <h2 id="admin-h">Panduan untuk Admin Administrasi (Bagian Umum)</h2>
          <p>Admin Administrasi mengelola seluruh operasional harian magang dan dapat mengaktifkan mode <em>Dual-Hat Pembimbing</em> untuk ikut membimbing peserta (misalnya Magang Mandiri).</p>
          <ol class="steps">
            <li><h3>Kelola Master Divisi, Kuota Kantor &amp; Aspek Standar</h3><p>Atur daftar divisi penempatan secara dinamis, kuota kantor global, serta 8 aspek penilaian standar.</p></li>
            <li><h3>Unggah arsip surat &amp; daftarkan peserta</h3><p>Catat surat pengantar PDF di Arsip, pastikan kampus/jurusan tersedia di master, lalu buat akun peserta dan tetapkan pembimbingnya.</p></li>
            <li><h3>Kelola akun pembimbing &amp; peserta</h3><p>Lakukan reset sandi, pemindahan pembimbing, penonaktifan (<em>offboarding</em>), atau penghapusan bersih akun salah input yang belum pernah login dan belum memiliki data.</p></li>
          </ol>
        </section>

        <section id="kepala" aria-labelledby="kepala-h">
          <div><span class="role-tag">Kepala BPS</span></div>
          <h2 id="kepala-h">Panduan untuk Kepala BPS (Read-Only Oversight)</h2>
          <p>Kepala BPS memiliki akses pengawasan menyeluruh bersifat <strong>murni <em>read-only</em></strong> tanpa melakukan mutasi operasional dan tidak merangkap pembimbing.</p>
          <ol class="steps">
            <li><h3>Pantau ringkasan eksekutif &amp; seluruh modul</h3><p>Lihat jumlah peserta, sebaran kampus/jurusan, kuota kantor, logbook, proyek, arsip surat (preview/unduh), dan evaluasi bulanan lintas divisi.</p></li>
            <li><h3>Akses eksklusif Blind Review tersegel</h3><p>Kepala BPS adalah satu-satunya peran yang dapat membaca seluruh umpan balik peserta kepada pembimbing bahkan saat masa magang masih aktif.</p></li>
            <li><h3>Pantau Audit Log tata kelola</h3><p>Meninjau jejak perubahan akun, rotasi jabatan, dan perubahan master divisi pada <em>Governance Audit Log</em>.</p></li>
          </ol>
          <div class="il-frame">@include('marketing.il.role-kepala')</div>
        </section>

        <section id="superadmin" aria-labelledby="superadmin-h">
          <div><span class="role-tag">Super Admin (Admin TI / Prakom)</span></div>
          <h2 id="superadmin-h">Panduan untuk Super Admin (Pengelola Sistem)</h2>
          <p>Super Admin memegang kendali tata kelola akun struktural, rotasi jabatan, dan <em>fallback</em> operasional (tetap tanpa akses ke <em>Blind Review</em> pembimbing lain).</p>
          <ol class="steps">
            <li><h3>Kelola akun struktural &amp; rotasi Kepala BPS</h3><p>Buat akun <code>KEPALA_BPS</code>, <code>ADMIN</code>, atau <code>SUPER_ADMIN</code> baru saat pergantian pejabat/mutasi, lalu nonaktifkan akun lama dengan alasan tercatat.</p></li>
            <li><h3>Aktifkan/nonaktifkan Dual-Hat &amp; pantau Audit Log</h3><p>Atur status rangkap pembimbing bagi staf Administrasi/Prakom dan pantau seluruh catatan <em>Governance Audit Log</em>.</p></li>
          </ol>
        </section>

        <section id="peran" aria-labelledby="peran-h">
          <h2 id="peran-h">Peran dan hak akses (5 Peran + Dual-Hat)</h2>
          <p>PRISMA menerapkan <em>Separation of Duties</em> ke dalam 5 peran. <code>ADMIN</code> dan <code>SUPER_ADMIN</code> juga dapat mengaktifkan status <em>Dual-Hat</em> untuk merangkap pembimbing.</p>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Tabel hak akses per peran">
            <table class="table">
              <thead><tr><th scope="col">Kegiatan</th><th scope="col">Peserta</th><th scope="col">Pembimbing</th><th scope="col">Admin Umum</th><th scope="col">Kepala BPS</th><th scope="col">Super Admin</th></tr></thead>
              <tbody>
                <tr><th scope="row">Melihat ringkasan &amp; kuota kantor</th><td>Pribadi</td><td>Bimbingannya</td><td class="yes">Semua</td><td class="yes">Semua (RO)</td><td class="yes">Semua</td></tr>
                <tr><th scope="row">Kelola peserta, penempatan &amp; arsip surat</th><td class="no">Tidak</td><td>Bimbingannya (RO)</td><td class="yes">Ya</td><td>Read-only</td><td class="yes">Fallback</td></tr>
                <tr><th scope="row">Kelola divisi dinamis, kuota global &amp; aspek standar</th><td class="no">Tidak</td><td class="no">Tidak</td><td class="yes">Ya</td><td>Read-only</td><td class="yes">Fallback</td></tr>
                <tr><th scope="row">Verifikasi logbook, proyek &amp; evaluasi bulanan</th><td>Isi sendiri</td><td>Bimbingannya</td><td>Jika Dual-Hat</td><td>Read-only</td><td>Jika Dual-Hat</td></tr>
                <tr><th scope="row">Kelola akun Pembimbing &amp; Peserta</th><td class="no">Tidak</td><td class="no">Tidak</td><td class="yes">Ya</td><td>Read-only</td><td class="yes">Fallback</td></tr>
                <tr><th scope="row">Kelola akun Kepala BPS, Admin &amp; Super Admin</th><td class="no">Tidak</td><td class="no">Tidak</td><td class="no">Tidak</td><td class="no">Tidak</td><td class="yes">Eksklusif</td></tr>
                <tr><th scope="row">Melihat Blind Review tersegel (aktif)</th><td>Milik sendiri</td><td class="no">Tersegel</td><td class="no">Diblokir</td><td class="yes">Eksklusif</td><td class="no">Diblokir</td></tr>
                <tr><th scope="row">Melihat Audit Log tata kelola</th><td class="no">Tidak</td><td class="no">Tidak</td><td class="no">Tidak</td><td>Read-only</td><td class="yes">Ya</td></tr>
              </tbody>
            </table>
          </div>
        </section>

        <section id="jalur" aria-labelledby="jalur-h">
          <h2 id="jalur-h">Jalur dan status magang</h2>
          <h3>Dua jalur masuk</h3>
          <ul>
            <li><b>Jalur Kampus.</b> Pengajuan lewat surat pengantar kampus atau sekolah. Diterima jika kuota fungsi dan mentor tersedia pada tanggal yang diminta.</li>
            <li><b>Maganghub Kemnaker.</b> Program magang terstruktur dengan seleksi CV dan wawancara.</li>
          </ul>
          <h3>Empat status peserta</h3>
          <ul>
            <li><b>Menunggu.</b> Sudah dicatat, magang belum dimulai. Ikut dihitung dalam kuota.</li>
            <li><b>Aktif.</b> Sedang magang. Ikut dihitung dalam kuota.</li>
            <li><b>Selesai.</b> Masa magang berakhir. Rekamnya tetap tersimpan sebagai alumni.</li>
            <li><b>Batal.</b> Tidak jadi magang. Tidak dihitung dalam kuota.</li>
          </ul>
        </section>

        <section id="kuota" aria-labelledby="kuota-h">
          <h2 id="kuota-h">Aturan kuota &amp; Master Divisi Dinamis</h2>
          <p>Admin Administrasi (dan Super Admin) mengelola kuota kantor global serta <strong>Master Divisi Dinamis</strong> penempatan magang (bawaan: IPDS, Sosial, Produksi, Distribusi, Neraca, dan Umum, dapat ditambah atau diubah tanpa mengikat Jabatan Fungsional PNS). Setiap pembimbing memiliki kuota kursi bimbingan sendiri.</p>
          <p>Seorang peserta menempati satu kursi pada rentang tanggal yang dicek jika statusnya menunggu atau aktif dan masa magangnya beririsan dengan rentang itu:</p>
          <p><code>tanggal mulai &le; akhir rentang</code> dan <code>tanggal selesai &ge; awal rentang</code></p>
          <div class="il-frame il-frame--green">@include('marketing.il.gantt')</div>
        </section>

        <section id="arsip" aria-labelledby="arsip-h">
          <h2 id="arsip-h">Arsip berkas</h2>
          <ul>
            <li>Berkas yang diterima hanya PDF, paling besar 5 MB per berkas, disimpan di penyimpanan privat terproteksi.</li>
            <li>Surat pengantar dicatat oleh Admin Administrasi dengan nomor surat, kampus, dan tanggal surat. Satu surat bisa menaungi beberapa peserta.</li>
            <li>CV diunggah oleh Admin Administrasi atau dilengkapi peserta saat <em>onboarding</em>.</li>
            <li>PRISMA tidak membaca isi PDF secara otomatis; data peserta diisi manual agar akurat.</li>
            <li>Peserta hanya bisa membuka surat pengantar dan CV miliknya sendiri; pembimbing hanya mengakses berkas bimbingannya; Admin Administrasi, Super Admin, dan Kepala BPS (<em>read-only</em>) dapat mengakses arsip kantor.</li>
          </ul>
        </section>

        <section id="evaluasi" aria-labelledby="evaluasi-h">
          <h2 id="evaluasi-h">Evaluasi bulanan &amp; Zero-Trust Blind Review</h2>
          <ul>
            <li>Pembimbing mengisi evaluasi bulanan untuk peserta bimbingannya menggunakan 8 aspek standar kantor ditambah hingga 5 aspek kurikulum pribadi.</li>
            <li>Peserta mengirimkan umpan balik (<em>Blind Review</em>) bagi pembimbingnya satu kali per periode magang.</li>
            <li>Selama masa magang masih aktif, isi <em>Blind Review</em> <strong>tersegel</strong> bagi pembimbing dan <strong>diblokir total</strong> bagi Admin Administrasi maupun Super Admin.</li>
            <li><strong>Kepala BPS</strong> adalah satu-satunya peran yang dapat membaca seluruh <em>Blind Review</em> (baik tersegel maupun terbuka) untuk pengawasan mutu pembimbingan yang objektif.</li>
            <li>Setelah peserta selesai (Alumni), umpan balik terbuka hanya bagi pembimbing yang dinilai dan Kepala BPS.</li>
          </ul>
          <div class="il-frame il-frame--orange">@include('marketing.il.review')</div>
        </section>

        <section id="faq" aria-labelledby="faq-h">
          <h2 id="faq-h">Pertanyaan umum</h2>
          <div class="faq">
            <div class="faq__item"><h3>Apakah saya bisa mendaftar magang lewat PRISMA?</h3><p>Tidak. Pengajuan tetap lewat surat pengantar kampus atau portal Maganghub Kemnaker. PRISMA dipakai setelah Anda diterima.</p></div>
            <div class="faq__item"><h3>Bagaimana cara mendapat akun?</h3><p>Akun peserta dan pembimbing dibuat oleh Admin Administrasi (Bagian Umum) atau Super Admin. Akun Kepala BPS dan Admin Administrasi dikelola khusus oleh Super Admin (Admin TI / Prakom). Tidak ada pendaftaran akun mandiri.</p></div>
            <div class="faq__item"><h3>Bagaimana jika pegawai atau Kepala BPS mutasi/berganti?</h3><p>Super Admin membuat akun pejabat baru dan menonaktifkan (<em>offboarding</em>) akun lama agar seluruh riwayat magang, evaluasi, dan arsip tetap utuh. Penghapusan permanen (<em>Smart Hard Delete</em>) hanya diizinkan untuk akun salah input yang belum pernah login dan tanpa relasi data.</p></div>
            <div class="faq__item"><h3>Saya lupa kata sandi. Apa yang harus dilakukan?</h3><p>Hubungi Admin Administrasi atau Super Admin BPS Kabupaten Banjar untuk reset sandi. Setelah masuk, ganti kata sandi di menu Profil.</p></div>
            <div class="faq__item"><h3>Apakah pembimbing atau Admin bisa membaca ulasan saya sebelum magang selesai?</h3><p>Tidak. Isi <em>Blind Review</em> Anda tersegel bagi pembimbing selama masa magang berjalan dan diblokir bagi Admin/Super Admin. Hanya Kepala BPS yang dapat melihatnya untuk pengawasan objektif.</p></div>
            <div class="faq__item"><h3>Siapa yang bisa melihat surat dan CV saya?</h3><p>Anda sendiri, pembimbing Anda, Admin Administrasi, Super Admin, dan Kepala BPS (<em>read-only</em>). Peserta lain dan pembimbing lain tidak bisa membukanya.</p></div>
            <div class="faq__item"><h3>Nama kampus atau divisi saya belum ada di daftar. Bagaimana?</h3><p>Admin Administrasi (atau Super Admin) dapat menambahkannya ke master kampus/jurusan maupun Master Divisi Dinamis.</p></div>
            <div class="faq__item"><h3>Apakah PRISMA mencatat presensi harian?</h3><p>Tidak. Kehadiran tetap memakai sistem presensi BPS. PRISMA mencatat logbook kegiatan harian dan tidak mengelola uang saku.</p></div>
            <div class="faq__item"><h3>Apa yang terjadi pada data saya setelah magang selesai?</h3><p>Akun Anda otomatis beralih ke mode Alumni (<em>read-only</em>) sehingga riwayat magang, logbook, proyek, dan arsip tetap tersimpan aman.</p></div>
          </div>
        </section>

        <section id="bantuan" aria-labelledby="bantuan-h">
          <h2 id="bantuan-h">Bantuan</h2>
          <p>Untuk kendala akun peserta/pembimbing atau data yang keliru, hubungi Admin Administrasi (Bagian Umum). Untuk kendala teknis atau akun struktural, hubungi Super Admin (Admin TI / Prakom) BPS Kabupaten Banjar.</p>
        </section>
      </div>
    </div>
  </section>
</div>
@endsection
