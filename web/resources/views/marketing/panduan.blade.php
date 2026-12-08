@extends('marketing.layout')
@section('title', 'Panduan PRISMA: alur, cara pakai, aturan, dan pertanyaan umum')
@section('description', 'Panduan lengkap PRISMA BPS Kabupaten Banjar: alur magang, langkah pemakaian untuk peserta, mentor, dan Kepala BPS, hak akses, aturan kuota, evaluasi dua arah, serta pertanyaan umum.')
@section('close', 'Sudah paham alur dan aturannya? Masuk ke PRISMA')

@section('content')
<div class="flow">
  <section class="wrap" aria-labelledby="hero-h">
    <div class="page-head">
      <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Panduan</p>
      <h1 id="hero-h">Panduan PRISMA</h1>
      <p>Alur pemakaian untuk peserta, mentor, dan Kepala BPS beserta aturan hak akses, perhitungan kuota, arsip berkas, dan evaluasi dua arah.</p>
    </div>
  </section>

  <section class="wrap">
    <div class="grid docs">
      <nav class="docs__toc span-3" aria-label="Daftar isi">
        <b>Cara pakai</b>
        <a href="#alur">Alur magang</a>
        <a href="#peserta">Peserta magang</a>
        <a href="#mentor">Mentor</a>
        <a href="#kepala">Kepala BPS</a>
        <b>Aturan sistem</b>
        <a href="#peran">Peran dan hak akses</a>
        <a href="#jalur">Jalur dan status</a>
        <a href="#kuota">Aturan kuota</a>
        <a href="#arsip">Arsip berkas</a>
        <a href="#evaluasi">Evaluasi dua arah</a>
        <a href="#faq">Pertanyaan umum</a>
        <a href="#bantuan">Bantuan</a>
      </nav>

      <div class="docs__body span-8 start-5">
        <section id="alur" aria-labelledby="alur-h">
          <h2 id="alur-h">Alur magang dari pengajuan sampai selesai</h2>
          <p>PRISMA bukan tempat mendaftar. Pengajuan tetap lewat surat pengantar kampus atau portal Maganghub Kemnaker. PRISMA dipakai setelah Anda diterima.</p>
          <div class="note"><b>Belum punya akun?</b><span>Akun peserta dibuat oleh mentor. Hubungi mentor atau pengelola magang BPS Kabupaten Banjar.</span></div>
          <div class="il-frame">@include('marketing.il.flow')</div>
        </section>

        <section id="peserta" aria-labelledby="peserta-h">
          <div><span class="role-tag role-tag--orange">Peserta magang</span></div>
          <h2 id="peserta-h">Panduan untuk peserta magang</h2>
          <p>Lima langkah utama, sekitar 10 menit pada hari pertama magang.</p>
          <ol class="steps">
            <li><h3>Masuk dengan akun dari mentor</h3><p>Buka halaman Masuk, isi email dan kata sandi awal yang diberikan mentor Anda.</p></li>
            <li><h3>Ganti kata sandi dan periksa biodata</h3><p>Buka menu Profil. Ganti kata sandi awal (paling sedikit 6 karakter), lalu periksa nama, NIM, kampus, jurusan, dan periode magang Anda. Jika ada yang keliru, minta mentor memperbaikinya.</p></li>
            <li><h3>Unggah proyek magang</h3><p>Di menu Proyek, isi judul, deskripsi, dan tautan hasil kerja Anda. Anda bisa memperbaruinya selama magang berjalan.</p></li>
            <li><h3>Isi evaluasi mentor</h3><p>Di menu Evaluasi, beri skor 1 sampai 5 untuk bimbingan, arahan, dan fasilitas, lalu tulis ulasan paling sedikit 10 karakter. Penilaian mentor untuk Anda terbuka setelah Anda dan mentor sama-sama mengirim.</p></li>
            <li><h3>Unduh berkas Anda</h3><p>Surat pengantar dan CV Anda bisa dilihat dan diunduh dari menu Arsip.</p></li>
          </ol>
          <div class="il-frame il-frame--orange">@include('marketing.il.role-peserta')</div>
        </section>

        <section id="mentor" aria-labelledby="mentor-h">
          <div><span class="role-tag role-tag--green">Mentor</span></div>
          <h2 id="mentor-h">Panduan untuk mentor</h2>
          <p>Mentor mencatat peserta baru dan mendampingi bimbingannya sampai tahap evaluasi selesai.</p>
          <ol class="steps">
            <li><h3>Cek kuota pada rentang tanggal</h3><p>Di Ringkasan, isi tanggal mulai dan selesai yang diminta. PRISMA menampilkan kursi terisi tiap mentor pada rentang itu.</p></li>
            <li><h3>Unggah surat pengantar</h3><p>Di menu Arsip, isi nomor surat, kampus, dan tanggal surat, lalu unggah PDF paling besar 5 MB.</p></li>
            <li><h3>Pastikan kampus dan jurusan ada di master</h3><p>Jika kampus atau jurusan belum ada, tambahkan sekali di menu Kampus dan jurusan beserta aliasnya.</p></li>
            <li><h3>Tambah peserta</h3><p>Di menu Peserta, isi nama, email, NIM atau NISN, kampus, jurusan, jalur, mentor, dan periode. Akun peserta dibuat saat data disimpan. Sampaikan email dan kata sandi awal kepada peserta.</p></li>
            <li><h3>Perbarui status peserta</h3><p>Ubah status menjadi aktif saat magang dimulai, dan selesai atau batal saat berakhir.</p></li>
            <li><h3>Nilai peserta bimbingan</h3><p>Di menu Evaluasi, beri skor disiplin, komunikasi, dan kualitas proyek. Anda hanya bisa menilai dan melihat evaluasi peserta bimbingan sendiri.</p></li>
          </ol>
          <div class="il-frame il-frame--green">@include('marketing.il.role-mentor')</div>
        </section>

        <section id="kepala" aria-labelledby="kepala-h">
          <div><span class="role-tag">Kepala BPS</span></div>
          <h2 id="kepala-h">Panduan untuk Kepala BPS</h2>
          <p>Kepala BPS memantau kuota, mentor, dan seluruh hasil evaluasi tanpa ikut menilai.</p>
          <ol class="steps">
            <li><h3>Baca ringkasan</h3><p>Ringkasan menampilkan jumlah peserta, sebaran kampus dan jurusan, serta kuota kantor pada rentang tanggal yang dipilih.</p></li>
            <li><h3>Kelola mentor</h3><p>Di menu Mentor, tambah mentor dengan NIP, fungsi, dan kuota 1 sampai 20 kursi, lalu tetapkan peserta ke mentor.</p></li>
            <li><h3>Pantau semua evaluasi</h3><p>Menu Evaluasi menampilkan ulasan dari kedua arah untuk semua pasangan. Saring menurut sentimen positif, netral, atau negatif.</p></li>
          </ol>
          <div class="il-frame">@include('marketing.il.role-kepala')</div>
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
          <p><code>tanggal mulai &le; akhir rentang</code> dan <code>tanggal selesai &ge; awal rentang</code></p>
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
