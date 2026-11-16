@extends('marketing.layout')
@section('title', 'Dokumentasi PRISMA: aturan, hak akses, dan pertanyaan umum')
@section('description', 'Dokumentasi PRISMA BPS Kabupaten Banjar: peran dan hak akses, jalur dan status magang, aturan kuota, arsip PDF, evaluasi dua arah, dan pertanyaan umum.')
@section('close', 'Sudah paham aturannya? Masuk ke PRISMA')

@section('content')
<div class="flow">
  <section class="wrap" aria-labelledby="hero-h">
    <div class="page-head">
      <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Dokumentasi</p>
      <h1 id="hero-h">Dokumentasi PRISMA</h1>
      <p>Aturan yang berlaku di dalam sistem: siapa boleh melihat apa, bagaimana kuota dihitung, dan kapan evaluasi terbuka.</p>
    </div>
  </section>

  <section class="wrap">
    <div class="grid docs">
      <nav class="docs__toc span-3" aria-label="Daftar isi">
        <b>Di halaman ini</b>
        <a href="#ringkasan">Ringkasan</a>
        <a href="#peran">Peran dan hak akses</a>
        <a href="#jalur">Jalur dan status</a>
        <a href="#kuota">Aturan kuota</a>
        <a href="#arsip">Arsip berkas</a>
        <a href="#evaluasi">Evaluasi dua arah</a>
        <a href="#faq">Pertanyaan umum</a>
        <a href="#bantuan">Bantuan</a>
      </nav>

      <div class="docs__body span-8 start-5">
        <section id="ringkasan" aria-labelledby="ringkasan-h">
          <h2 id="ringkasan-h">Ringkasan</h2>
          <p>PRISMA adalah sistem manajemen magang internal BPS Kabupaten Banjar. PRISMA mencatat peserta magang dari Jalur Kampus dan Maganghub Kemnaker, menyimpan surat dan CV mereka sebagai PDF, menghitung kuota tiap fungsi, dan menampung evaluasi dua arah antara mentor dan peserta.</p>
          <p>Baru pertama kali memakai? Mulai dari <a class="link" href="{{ route('panduan') }}">Panduan pemakaian</a></p>
        </section>

        <section id="peran" aria-labelledby="peran-h">
          <h2 id="peran-h">Peran dan hak akses</h2>
          <p>Setiap akun punya satu dari tiga peran. Peran menentukan menu dan data yang terlihat.</p>
          <div class="table-wrap" tabindex="0" role="region" aria-label="Tabel hak akses per peran">
            <table class="table">
              <thead><tr><th scope="col">Kegiatan</th><th scope="col">Peserta</th><th scope="col">Mentor</th><th scope="col">Kepala BPS</th></tr></thead>
              <tbody>
                <tr><th scope="row">Melihat ringkasan dan kuota</th><td class="yes">Ya</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Menambah peserta dan mengubah status</th><td class="no">Tidak</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Menambah kampus dan jurusan</th><td class="no">Tidak</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Mengunggah surat pengantar</th><td class="no">Tidak</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Membuka berkas PDF</th><td>Milik sendiri</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Mengisi proyek magang</th><td>Milik sendiri</td><td class="yes">Ya</td><td class="yes">Ya</td></tr>
                <tr><th scope="row">Mengirim evaluasi</th><td>Untuk mentornya</td><td>Untuk bimbingannya</td><td class="no">Tidak</td></tr>
                <tr><th scope="row">Melihat evaluasi</th><td>Pasangannya sendiri</td><td>Bimbingannya sendiri</td><td>Semua</td></tr>
                <tr><th scope="row">Menambah mentor dan menetapkan peserta</th><td class="no">Tidak</td><td class="no">Tidak</td><td class="yes">Ya</td></tr>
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
          <h2 id="kuota-h">Aturan kuota</h2>
          <p>Setiap mentor punya kuota 1 sampai 20 kursi, dan setiap mentor berada di satu fungsi: IPDS, Sosial, Produksi, Distribusi, Neraca, atau Umum.</p>
          <p>Seorang peserta menempati satu kursi pada rentang tanggal yang dicek jika statusnya menunggu atau aktif dan masa magangnya beririsan dengan rentang itu:</p>
          <p><code>tanggal mulai ≤ akhir rentang</code> dan <code>tanggal selesai ≥ awal rentang</code></p>
          <div class="il-frame il-frame--green">@include('marketing.il.gantt')</div>
        </section>

        <section id="arsip" aria-labelledby="arsip-h">
          <h2 id="arsip-h">Arsip berkas</h2>
          <ul>
            <li>Berkas yang diterima hanya PDF, paling besar 5 MB per berkas.</li>
            <li>Surat pengantar dicatat dengan nomor surat, kampus, dan tanggal surat. Satu surat bisa menaungi beberapa peserta.</li>
            <li>CV diunggah saat peserta ditambahkan.</li>
            <li>PRISMA tidak membaca isi PDF. Semua data peserta diisi tangan oleh mentor.</li>
            <li>Peserta hanya bisa membuka surat pengantar dan CV miliknya sendiri.</li>
          </ul>
        </section>

        <section id="evaluasi" aria-labelledby="evaluasi-h">
          <h2 id="evaluasi-h">Evaluasi dua arah</h2>
          <ul>
            <li>Mentor menilai peserta pada tiga rubrik: disiplin, komunikasi, dan kualitas proyek.</li>
            <li>Peserta menilai mentor pada tiga rubrik: bimbingan, arahan, dan fasilitas.</li>
            <li>Tiap rubrik diberi skor 1 sampai 5, disertai ulasan tertulis 10 sampai 1.500 karakter.</li>
            <li>Satu ulasan per arah untuk tiap peserta.</li>
            <li>Anda selalu bisa melihat ulasan yang Anda kirim. Ulasan pasangan terbuka setelah keduanya mengirim.</li>
            <li>Mentor tidak bisa melihat ulasan milik mentor lain. Kepala BPS melihat semuanya dan tidak ikut menilai.</li>
            <li>Sentimen diturunkan dari rata-rata tiga skor: 4 ke atas positif, 3 netral, di bawah 3 negatif.</li>
          </ul>
          <div class="il-frame il-frame--orange">@include('marketing.il.review')</div>
        </section>

        <section id="faq" aria-labelledby="faq-h">
          <h2 id="faq-h">Pertanyaan umum</h2>
          <div class="faq">
            <div class="faq__item"><h3>Apakah saya bisa mendaftar magang lewat PRISMA?</h3><p>Tidak. Pengajuan tetap lewat surat pengantar kampus atau portal Maganghub Kemnaker. PRISMA dipakai setelah Anda diterima.</p></div>
            <div class="faq__item"><h3>Bagaimana cara mendapat akun?</h3><p>Akun peserta dibuat mentor saat data Anda dicatat. Akun mentor dibuat Kepala BPS. Tidak ada pendaftaran akun mandiri.</p></div>
            <div class="faq__item"><h3>Saya lupa kata sandi. Apa yang harus dilakukan?</h3><p>Hubungi mentor atau pengelola magang BPS Kabupaten Banjar. Setelah masuk, ganti kata sandi di menu Profil.</p></div>
            <div class="faq__item"><h3>Apakah mentor bisa membaca ulasan saya sebelum menilai saya?</h3><p>Tidak. Isi ulasan Anda baru terbuka bagi mentor setelah mentor juga mengirim penilaiannya.</p></div>
            <div class="faq__item"><h3>Bisakah ulasan yang sudah dikirim diubah?</h3><p>Tidak. Tiap arah hanya menerima satu ulasan untuk tiap peserta, jadi periksa lagi sebelum mengirim.</p></div>
            <div class="faq__item"><h3>Siapa yang bisa melihat surat dan CV saya?</h3><p>Anda sendiri, para mentor, dan Kepala BPS. Peserta lain tidak bisa membukanya.</p></div>
            <div class="faq__item"><h3>Nama kampus saya tidak ada di daftar. Bagaimana?</h3><p>Mentor atau Kepala BPS bisa menambahkannya ke master kampus, lengkap dengan aliasnya.</p></div>
            <div class="faq__item"><h3>Apakah PRISMA mencatat presensi harian?</h3><p>Tidak. Kehadiran tetap memakai sistem presensi BPS. PRISMA juga tidak mengelola uang saku.</p></div>
            <div class="faq__item"><h3>Apa yang terjadi pada data saya setelah magang selesai?</h3><p>Status Anda menjadi selesai dan rekam Anda tersimpan sebagai riwayat alumni magang BPS Kabupaten Banjar.</p></div>
          </div>
        </section>

        <section id="bantuan" aria-labelledby="bantuan-h">
          <h2 id="bantuan-h">Bantuan</h2>
          <p>Untuk kendala akun atau data yang keliru, hubungi mentor Anda atau pengelola magang di kantor BPS Kabupaten Banjar.</p>
        </section>
      </div>
    </div>
  </section>
</div>
@endsection
