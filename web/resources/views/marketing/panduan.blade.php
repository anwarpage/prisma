@extends('marketing.layout')
@section('title', 'Panduan PRISMA: cara memakai untuk peserta, mentor, dan Kepala BPS')
@section('description', 'Tutorial singkat PRISMA: alur magang dari pengajuan sampai evaluasi, lalu langkah pemakaian untuk peserta magang, mentor, dan Kepala BPS Kabupaten Banjar.')
@section('close', 'Mulai langkah pertama di PRISMA')

@section('content')
<div class="flow">
  <section class="wrap" aria-labelledby="hero-h">
    <div class="page-head">
      <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Panduan</p>
      <h1 id="hero-h">Cara memakai PRISMA</h1>
      <p>Tutorial singkat untuk tiga peran. Pilih peran Anda, lalu ikuti langkahnya dari atas ke bawah.</p>
      <nav class="jump" aria-label="Lompat ke bagian">
        <a href="#alur">Alur magang</a>
        <a href="#peserta">Peserta magang</a>
        <a href="#mentor">Mentor</a>
        <a href="#kepala">Kepala BPS</a>
      </nav>
    </div>
  </section>

  <section class="wrap" id="alur" aria-labelledby="alur-h">
    <div class="grid guide-role">
      <div class="span-5 guide-role__head">
        <h2 id="alur-h">Alur magang dari pengajuan sampai selesai</h2>
        <p>PRISMA bukan tempat mendaftar. Pengajuan tetap lewat surat pengantar kampus atau portal Maganghub Kemnaker. PRISMA dipakai setelah Anda diterima.</p>
        <div class="note"><b>Belum punya akun?</b><span>Akun peserta dibuat oleh mentor. Hubungi mentor atau pengelola magang BPS Kabupaten Banjar.</span></div>
      </div>
      <div class="il-frame span-6 start-7">@include('marketing.il.flow')</div>
    </div>
  </section>

  <section class="wrap" id="peserta" aria-labelledby="peserta-h">
    <div class="grid guide-role">
      <div class="span-5 guide-role__head">
        <span class="role-tag role-tag--orange">Peserta magang</span>
        <h2 id="peserta-h">Panduan untuk peserta magang</h2>
        <p>Lima langkah, sekitar 10 menit pada hari pertama.</p>
        <div class="il-frame il-frame--orange" style="width:100%">@include('marketing.il.role-peserta')</div>
      </div>
      <ol class="steps span-6 start-7">
        <li><h3>Masuk dengan akun dari mentor</h3><p>Buka halaman Masuk, isi email dan kata sandi awal yang diberikan mentor Anda.</p></li>
        <li><h3>Ganti kata sandi dan periksa biodata</h3><p>Buka menu Profil. Ganti kata sandi awal (paling sedikit 6 karakter), lalu periksa nama, NIM, kampus, jurusan, dan periode magang Anda. Jika ada yang keliru, minta mentor memperbaikinya.</p></li>
        <li><h3>Unggah proyek magang</h3><p>Di menu Proyek, isi judul, deskripsi, dan tautan hasil kerja Anda. Anda bisa memperbaruinya selama magang berjalan.</p></li>
        <li><h3>Isi evaluasi mentor</h3><p>Di menu Evaluasi, beri skor 1 sampai 5 untuk bimbingan, arahan, dan fasilitas, lalu tulis ulasan paling sedikit 10 karakter. Penilaian mentor untuk Anda terbuka setelah Anda dan mentor sama-sama mengirim.</p></li>
        <li><h3>Unduh berkas Anda</h3><p>Surat pengantar dan CV Anda bisa dilihat dan diunduh dari menu Arsip.</p></li>
      </ol>
    </div>
  </section>

  <section class="wrap" id="mentor" aria-labelledby="mentor-h">
    <div class="grid guide-role">
      <div class="span-5 guide-role__head">
        <span class="role-tag role-tag--green">Mentor</span>
        <h2 id="mentor-h">Panduan untuk mentor</h2>
        <p>Mentor mencatat peserta baru dan mendampingi bimbingannya sampai evaluasi.</p>
        <div class="il-frame il-frame--green" style="width:100%">@include('marketing.il.role-mentor')</div>
      </div>
      <ol class="steps span-6 start-7">
        <li><h3>Cek kuota pada rentang tanggal</h3><p>Di Ringkasan, isi tanggal mulai dan selesai yang diminta. PRISMA menampilkan kursi terisi tiap mentor pada rentang itu.</p></li>
        <li><h3>Unggah surat pengantar</h3><p>Di menu Arsip, isi nomor surat, kampus, dan tanggal surat, lalu unggah PDF paling besar 5 MB.</p></li>
        <li><h3>Pastikan kampus dan jurusan ada di master</h3><p>Jika kampus atau jurusan belum ada, tambahkan sekali di menu Kampus dan jurusan beserta aliasnya.</p></li>
        <li><h3>Tambah peserta</h3><p>Di menu Peserta, isi nama, email, NIM atau NISN, kampus, jurusan, jalur, mentor, dan periode. Akun peserta dibuat saat data disimpan. Sampaikan email dan kata sandi awal kepada peserta.</p></li>
        <li><h3>Perbarui status peserta</h3><p>Ubah status menjadi aktif saat magang dimulai, dan selesai atau batal saat berakhir.</p></li>
        <li><h3>Nilai peserta bimbingan</h3><p>Di menu Evaluasi, beri skor disiplin, komunikasi, dan kualitas proyek. Anda hanya bisa menilai dan melihat evaluasi peserta bimbingan sendiri.</p></li>
      </ol>
    </div>
  </section>

  <section class="wrap" id="kepala" aria-labelledby="kepala-h">
    <div class="grid guide-role">
      <div class="span-5 guide-role__head">
        <span class="role-tag">Kepala BPS</span>
        <h2 id="kepala-h">Panduan untuk Kepala BPS</h2>
        <p>Kepala BPS memantau, tidak ikut menilai.</p>
        <div class="il-frame" style="width:100%">@include('marketing.il.role-kepala')</div>
      </div>
      <ol class="steps span-6 start-7">
        <li><h3>Baca ringkasan</h3><p>Ringkasan menampilkan jumlah peserta, sebaran kampus dan jurusan, serta kuota kantor pada rentang tanggal yang dipilih.</p></li>
        <li><h3>Kelola mentor</h3><p>Di menu Mentor, tambah mentor dengan NIP, fungsi, dan kuota 1 sampai 20 kursi, lalu tetapkan peserta ke mentor.</p></li>
        <li><h3>Pantau semua evaluasi</h3><p>Menu Evaluasi menampilkan ulasan dari kedua arah untuk semua pasangan. Saring menurut sentimen positif, netral, atau negatif.</p></li>
      </ol>
    </div>
  </section>

  <section class="wrap" aria-labelledby="lanjut-h">
    <div class="note" style="border-color: var(--bps-blue); background: #eef5fb">
      <b id="lanjut-h">Butuh aturan lengkapnya?</b>
      <span>Hak akses tiap peran, aturan kuota, dan pertanyaan umum ada di <a class="link" href="{{ route('docs') }}">Dokumentasi</a></span>
    </div>
  </section>
</div>
@endsection
