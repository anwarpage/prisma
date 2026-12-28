@extends('marketing.layout')
@section('title', 'Tentang PRISMA: mengapa BPS Kabupaten Banjar membuatnya')
@section('description', 'Latar belakang PRISMA: empat masalah pencatatan magang di BPS Kabupaten Banjar, cara PRISMA menjawabnya, dan apa yang sengaja tidak dikerjakan.')
@section('close', 'Lihat PRISMA bekerja dengan akun Anda')

@section('content')
  <section class="hero hero--split" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text grid hero__grid">
      <div class="hero__text span-5">
        <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Tentang PRISMA</p>
        <h1 id="hero-h">Satu rekam untuk tiap peserta magang BPS</h1>
        <p class="hero__lead">BPS Kabupaten Banjar menerima mahasiswa dan siswa magang dari 2 jalur setiap tahun. PRISMA menyatukan biodata, surat, proyek, dan evaluasi mereka yang dulu tercecer di obrolan, lembar kerja, dan folder.</p>
        <div class="btn-row"><x-marketing.auth-cta /><a class="btn btn--secondary" href="{{ route('fitur') }}">Lihat fitur PRISMA</a></div>
      </div>
      <div class="hero__art il-frame span-6 start-7">@include('marketing.il.scatter')</div>
    </div></div>
  </section>

  <section class="section" id="masalah" aria-labelledby="masalah-h">
    <div class="wrap">
      <div class="section-head"><h2 id="masalah-h">Empat masalah yang PRISMA jawab</h2></div>
      <div class="grid fill" style="grid-auto-rows: 1fr">
        <article class="problem span-6"><span class="num">01</span><h3>Arsip surat tercecer</h3><p>Surat pengantar, surat balasan, dan sertifikat tersimpan di obrolan dan komputer yang berbeda. Saat pegawai mutasi, riwayatnya sulit dilacak.</p><p class="problem__fix">Berkas PDF terikat ke rekam peserta.</p></article>
        <article class="problem span-6"><span class="num">02</span><h3>Nama kampus tidak seragam</h3><p>"ULM", "Unlam", dan "Univ. Lambung Mangkurat" dihitung sebagai tiga kampus, sehingga rekap kerja sama per kampus menjadi kotor.</p><p class="problem__fix">Kampus dan jurusan dipilih dari master data baku.</p></article>
        <article class="problem span-6"><span class="num">03</span><h3>Kuota sulit dihitung</h3><p>Lembar kerja tidak bisa menjawab berapa kursi kosong di suatu fungsi pada rentang tanggal tertentu tanpa dihitung tangan.</p><p class="problem__fix">Kuota dihitung dari irisan tanggal magang.</p></article>
        <article class="problem span-6"><span class="num">04</span><h3>Evaluasi lewat obrolan pribadi</h3><p>Peserta sungkan mengkritik pembimbing secara langsung, nilainya tidak berbentuk rubrik, dan Kepala BPS tidak melihat apa pun.</p><p class="problem__fix">Evaluasi bulanan &amp; <em>Zero-Trust Blind Review</em> eksklusif Kepala BPS.</p></article>
      </div>
    </div>
  </section>

  <section class="section" id="alur" aria-labelledby="alur-h">
    <div class="wrap">
      <div class="grid split-fill">
        <div class="span-5 stack-5">
          <h2 id="alur-h">Dua jalur magang di BPS Banjar</h2>
          <p><b>Jalur Kampus.</b> Kampus atau sekolah mengirim surat pengantar. Penerimaan bergantung pada kuota fungsi dan mentor pada rentang tanggal yang diminta.</p>
          <p><b>Maganghub Kemnaker.</b> Program magang terstruktur dengan seleksi CV dan wawancara oleh pengelola magang.</p>
          <p><a class="link" href="{{ route('panduan') }}">Baca panduan pemakaian</a></p>
        </div>
        <div class="il-frame span-6 start-7">@include('marketing.il.flow')</div>
      </div>
    </div>
  </section>

  <section class="section" id="batasan" aria-labelledby="batasan-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="batasan-h">Lingkup PRISMA saat ini</h2>
        <p>PRISMA adalah sistem internal. Lingkupnya sengaja dijaga sempit agar pencatatan magang benar lebih dulu.</p></div>
        <a class="link" href="{{ route('panduan') }}#peran">Baca panduan dan aturan</a>
      </div>
      <div class="grid">
        <ul class="rows span-6">
          <li><span class="rows__name">Rekam peserta aktif dan alumni</span><p>Biodata, jalur, periode, mentor, dan status.</p></li>
          <li><span class="rows__name">Arsip surat dan CV</span><p>PDF tersimpan di rekam peserta, dibuka sesuai peran.</p></li>
          <li><span class="rows__name">Master kampus dan jurusan</span><p>Nama baku dengan alias, dipilih dari daftar.</p></li>
          <li><span class="rows__name">Kuota kantor &amp; divisi dinamis</span><p>Dihitung dari irisan tanggal magang dengan daftar divisi yang dapat dikelola Admin Administrasi.</p></li>
          <li><span class="rows__name">Evaluasi &amp; Zero-Trust Blind Review</span><p>Evaluasi bulanan terstruktur dan umpan balik tersegel eksklusif bagi Kepala BPS selama masa magang.</p></li>
        </ul>
        <ul class="rows span-6">
          <li><span class="rows__name">Bukan portal pendaftaran publik</span><p>Akun peserta dibuat oleh Admin Administrasi setelah berkas diperiksa.</p></li>
          <li><span class="rows__name">Data diisi tangan</span><p>PRISMA menyimpan PDF sebagai arsip privat, tanpa membaca isinya otomatis.</p></li>
          <li><span class="rows__name">Bukan presensi harian</span><p>Kehadiran tetap memakai sistem presensi BPS; PRISMA mencatat logbook kegiatan harian.</p></li>
          <li><span class="rows__name">Bukan sistem keuangan</span><p>Uang saku dan honorarium tidak dikelola di sini.</p></li>
          <li><span class="rows__name">Pembimbing ditetapkan manual</span><p>Penempatan divisi dan pembimbing diputuskan Admin Administrasi BPS.</p></li>
        </ul>
      </div>
    </div>
  </section>
@endsection
