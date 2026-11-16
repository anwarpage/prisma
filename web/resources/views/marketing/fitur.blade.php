@extends('marketing.layout')
@section('title', 'Fitur PRISMA: peserta, kuota, arsip, dan evaluasi magang')
@section('description', 'Enam fitur PRISMA untuk BPS Kabupaten Banjar: rekam peserta, master kampus, kuota irisan tanggal, arsip PDF, evaluasi dua arah, dan dasbor Kepala BPS.')
@section('close', 'Coba fitur PRISMA dengan akun Anda')

@section('content')
  <section class="hero hero--split" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text grid hero__grid">
      <div class="hero__text span-5">
        <p class="hero__kicker"><span class="tri" aria-hidden="true"><i></i><i></i><i></i></span>Fitur PRISMA</p>
        <h1 id="hero-h">Enam fitur untuk mengelola magang BPS</h1>
        <p class="hero__lead">Dari mencatat peserta sampai membaca hasil evaluasi, setiap fitur menggantikan satu pekerjaan yang dulu dikerjakan di lembar kerja atau obrolan.</p>
        <div class="btn-row"><a class="btn btn--primary" href="{{ route('login') }}">Masuk</a><a class="btn btn--secondary" href="{{ route('panduan') }}">Baca panduan pemakaian</a></div>
      </div>
      <div class="hero__art il-frame il-frame--navy span-6 start-7">@include('marketing.il.app')</div>
    </div></div>
  </section>

  <section class="section" id="peserta" aria-labelledby="peserta-h">
    <div class="wrap">
      <div class="section-head"><h2 id="peserta-h">Rekam peserta dan master kampus</h2></div>
      <div class="grid fill">
        <article class="card card--open span-6">
          <h3>Biodata dan riwayat peserta</h3>
          <p>Nama, NIM, kampus, jurusan, jalur, periode, mentor, dan status tercatat di satu rekam, untuk peserta aktif maupun alumni.</p>
          <div class="il-frame">@include('marketing.il.record')</div>
        </article>
        <article class="card card--open span-6">
          <h3>Master kampus dan jurusan</h3>
          <p>Kampus dan jurusan dipilih dari daftar baku beserta aliasnya, sehingga rekap per kampus tidak terpecah oleh salah ketik.</p>
          <div class="il-frame il-frame--green">@include('marketing.il.master')</div>
        </article>
      </div>
    </div>
  </section>

  <section class="section" id="kuota" aria-labelledby="kuota-h">
    <div class="wrap">
      <div class="grid split-fill">
        <div class="span-5 stack-5">
          <h2 id="kuota-h">Kuota dari irisan tanggal magang</h2>
          <p>Setiap mentor punya kuota 1 sampai 20 kursi. PRISMA menghitung peserta yang masa magangnya beririsan dengan rentang tanggal yang Anda cek, per fungsi: IPDS, Sosial, Produksi, Distribusi, Neraca, dan Umum.</p>
          <p>Peserta berstatus menunggu dan aktif ikut dihitung. Peserta selesai atau batal tidak.</p>
        </div>
        <div class="il-frame il-frame--green span-6 start-7">@include('marketing.il.gantt')</div>
      </div>
    </div>
  </section>

  <section class="section" id="arsip" aria-labelledby="arsip-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="arsip-h">Arsip surat dan CV dalam PDF</h2>
        <p>Surat pengantar, surat balasan, dan CV disimpan sebagai PDF, paling besar 5 MB per berkas. Peserta hanya bisa membuka berkas miliknya sendiri.</p></div>
      </div>
      <div class="il-frame wide-frame" style="--il-w: 860px">@include('marketing.il.files')</div>
    </div>
  </section>

  <section class="section ground-inverse" id="evaluasi" aria-labelledby="evaluasi-h">
    <div class="wrap">
      <div class="grid split-fill">
        <div class="span-5 stack-5">
          <h2 id="evaluasi-h">Evaluasi dua arah yang saling terkunci</h2>
          <p>Mentor menilai disiplin, komunikasi, dan kualitas proyek peserta. Peserta menilai bimbingan, arahan, dan fasilitas dari mentor. Masing-masing memberi skor 1 sampai 5 dan satu ulasan tertulis.</p>
          <p>Isi ulasan pasangan baru terbuka setelah keduanya mengirim. Mentor tidak bisa melihat ulasan milik mentor lain.</p>
        </div>
        <div class="il-frame il-frame--navy span-6 start-7">@include('marketing.il.review')</div>
      </div>
    </div>
  </section>

  <section class="section" id="dasbor" aria-labelledby="dasbor-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="dasbor-h">Dasbor ringkas untuk Kepala BPS</h2>
        <p>Jumlah peserta per kampus, kuota kantor, dan sentimen evaluasi yang diturunkan dari rata-rata skor rubrik.</p></div>
      </div>
      <div class="il-frame wide-frame">@include('marketing.il.dash')</div>
    </div>
  </section>
@endsection
