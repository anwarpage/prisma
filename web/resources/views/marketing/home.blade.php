@extends('marketing.layout')
@section('title', 'PRISMA: Sistem magang internal BPS Kabupaten Banjar')
@section('description', 'PRISMA mencatat peserta magang Jalur Kampus dan Maganghub Kemnaker, arsip surat PDF, kuota per fungsi, dan evaluasi dua arah di BPS Kabupaten Banjar.')

@push('head')
<link rel="modulepreload" href="{{ asset('assets/moments/moments.js') }}">
<script>document.documentElement.classList.add('mo-js');setTimeout(()=>document.documentElement.classList.add('mo-safe'),2500)</script>
@endpush

@section('content')
  <section class="hero hero--centred" data-enter aria-labelledby="hero-h">
    <div class="wrap"><div class="hero-text">
      <div class="hero__c">
        <a class="proof-badge" href="#testimoni">
          <span class="proof-badge__avatars" aria-hidden="true">
            <img src="{{ asset('assets/avatars/intern-kaspul.jpg') }}" alt="" width="32" height="32">
            <img src="{{ asset('assets/avatars/intern-nadia.jpg') }}" alt="" width="32" height="32">
            <img src="{{ asset('assets/avatars/intern-fauzil.jpg') }}" alt="" width="32" height="32">
            <img src="{{ asset('assets/avatars/intern-rizky.jpg') }}" alt="" width="32" height="32">
          </span>
          <span class="proof-badge__text">
            <b>Puluhan mahasiswa &amp; siswa</b>
            <span>telah magang di BPS Kabupaten Banjar</span>
          </span>
        </a>
        <h1 id="hero-h">Sistem magang internal BPS Kabupaten Banjar</h1>
        <p class="hero__lead">Biodata peserta, arsip surat PDF, kuota 6 fungsi, dan evaluasi dua arah untuk Jalur Kampus dan Maganghub Kemnaker, dalam satu panel.</p>
        <div class="btn-row">
          <a class="btn btn--primary" href="{{ route('login') }}">Masuk</a>
          <a class="btn btn--secondary" href="{{ route('fitur') }}">Lihat fitur PRISMA</a>
        </div>
      </div>
      <div class="hero__window">
        <div class="ly-piece">@include('marketing.il.app')</div>
      </div>
    </div></div>
  </section>

  <section class="section" id="fitur" aria-labelledby="fitur-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="fitur-h">Tiga pekerjaan magang yang PRISMA rapikan</h2></div>
        <a class="link" href="{{ route('fitur') }}">Lihat semua fitur</a>
      </div>
      <div class="grid fill">
        <article class="card card--open span-4">
          <h3>Arsip surat dan CV</h3>
          <p>Surat pengantar, surat balasan, dan CV tersimpan sebagai PDF di rekam peserta.</p>
          <div class="il-frame">@include('marketing.il.files')</div>
        </article>
        <article class="card card--open span-4">
          <h3>Kuota per fungsi</h3>
          <p>Kursi kosong dihitung dari irisan tanggal mulai dan selesai tiap peserta.</p>
          <div class="il-frame il-frame--green">@include('marketing.il.gantt')</div>
        </article>
        <article class="card card--open span-4">
          <h3>Evaluasi dua arah</h3>
          <p>Mentor dan peserta saling menilai tanpa bisa mengintip nilai pasangannya.</p>
          <div class="il-frame il-frame--orange">@include('marketing.il.review')</div>
        </article>
      </div>
    </div>
  </section>

  <section id="statement" class="section mo-wh" data-moment="word-highlight" aria-labelledby="statement-title">
    <div class="wrap">
      <p class="mo-wh__kicker" id="statement-title">Evaluasi dua arah PRISMA</p>
      <p class="mo-wh__text" data-wh-text>Ulasan akhir magang lewat obrolan pribadi sering sungkan dan tidak terlihat pimpinan. PRISMA mengunci penilaian mentor dan peserta sampai keduanya selesai mengirim.</p>
      <div class="mo-wh__foot">
        <span>Satu ulasan per arah untuk tiap peserta</span>
        <span>Kepala BPS melihat semua ulasan</span>
      </div>
    </div>
  </section>

  <section class="section" id="alur" aria-labelledby="alur-h">
    <div class="wrap">
      <div class="grid split-fill">
        <div class="span-5 stack-5">
          <h2 id="alur-h">Dua jalur masuk, satu alur magang</h2>
          <p>Peserta Jalur Kampus datang dengan surat pengantar. Peserta Maganghub Kemnaker datang lewat seleksi CV dan wawancara. Setelah diterima, keduanya dicatat mentor dan menjalani alur yang sama sampai evaluasi.</p>
          <p><a class="link" href="{{ route('panduan') }}">Baca panduan pemakaian</a></p>
        </div>
        <div class="il-frame span-6 start-7">@include('marketing.il.flow')</div>
      </div>
    </div>
  </section>

  <section class="section" id="peran" aria-labelledby="peran-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="peran-h">Tiga peran, tiga tampilan PRISMA</h2></div>
        <a class="link" href="{{ route('panduan') }}#peran">Lihat hak akses tiap peran</a>
      </div>
      <div class="grid fill">
        <article class="card card--open span-4">
          <h3>Kepala BPS</h3>
          <p>Memantau jumlah peserta, sebaran kampus, kuota kantor, dan semua evaluasi.</p>
          <div class="il-frame">@include('marketing.il.role-kepala')</div>
        </article>
        <article class="card card--open span-4">
          <h3>Mentor</h3>
          <p>Mencatat peserta, mengunggah surat, dan menilai peserta bimbingannya sendiri.</p>
          <div class="il-frame il-frame--green">@include('marketing.il.role-mentor')</div>
        </article>
        <article class="card card--open span-4">
          <h3>Peserta magang</h3>
          <p>Melengkapi biodata, mengunggah proyek, dan menilai mentor pembimbingnya.</p>
          <div class="il-frame il-frame--orange">@include('marketing.il.role-peserta')</div>
        </article>
      </div>
    </div>
  </section>

  <section class="section" id="testimoni" aria-labelledby="testimoni-h">
    <div class="wrap">
      <div class="section-head section-head--row">
        <div><h2 id="testimoni-h">Apa kata mereka tentang magang di BPS Banjar</h2></div>
        <a class="link" href="{{ route('panduan') }}">Baca alur magang</a>
      </div>
      <div class="grid testi-grid">
        <figure class="testi-item span-6">
          <span class="il-badge il-badge--green">IPDS &middot; Jalur Kampus</span>
          <blockquote class="testi-item__quote">&ldquo;Arahan arsitektur database dan alur bisnis BPS jelas, diskusi sprint pun responsif.&rdquo;</blockquote>
          <div class="person testi-item__person">
            <img src="{{ asset('assets/avatars/intern-kaspul.jpg') }}" alt="M. Kaspul Anwar" width="44" height="44" loading="lazy">
            <div class="person__meta">
              <b>M. Kaspul Anwar</b>
              <span>Teknologi Informasi &middot; ULM</span>
            </div>
          </div>
        </figure>
        <figure class="testi-item span-6">
          <span class="il-badge il-badge--orange">Produksi &middot; Maganghub</span>
          <blockquote class="testi-item__quote">&ldquo;Magang di Fungsi Produksi terarah dan menambah wawasan statistik pertanian secara langsung.&rdquo;</blockquote>
          <div class="person testi-item__person">
            <img src="{{ asset('assets/avatars/intern-rizky.jpg') }}" alt="Muhammad Rizky Pratama" width="44" height="44" loading="lazy">
            <div class="person__meta">
              <b>Muhammad Rizky Pratama</b>
              <span>Teknik Informatika &middot; POLIBAN</span>
            </div>
          </div>
        </figure>
        <figure class="testi-item span-6">
          <span class="il-badge il-badge--green">IPDS &middot; Jalur Kampus</span>
          <blockquote class="testi-item__quote">&ldquo;Mentor suportif memberi masukan UI/UX standar visual BPS sampai proyek siap dipakai.&rdquo;</blockquote>
          <div class="person testi-item__person">
            <img src="{{ asset('assets/avatars/intern-fauzil.jpg') }}" alt="Achmad Fauzil Adhiem" width="44" height="44" loading="lazy">
            <div class="person__meta">
              <b>Achmad Fauzil Adhiem</b>
              <span>Teknologi Informasi &middot; ULM</span>
            </div>
          </div>
        </figure>
        <figure class="testi-item span-6">
          <span class="il-badge il-badge--blue">Sosial &middot; Jalur Kampus</span>
          <blockquote class="testi-item__quote">&ldquo;Bimbingan analisis Susenas membantu saya mengolah tabulasi indikator sosial daerah dengan akurat.&rdquo;</blockquote>
          <div class="person testi-item__person">
            <img src="{{ asset('assets/avatars/intern-nadia.jpg') }}" alt="Nadia Putri Azzahra" width="44" height="44" loading="lazy">
            <div class="person__meta">
              <b>Nadia Putri Azzahra</b>
              <span>Statistika &middot; ULM</span>
            </div>
          </div>
        </figure>
      </div>
    </div>
  </section>
@endsection

@push('scripts')
<script type="module">
  import { mount } from '{{ asset('assets/moments/moments.js') }}';
  import * as wordHighlight from '{{ asset('assets/moments/word-highlight/moment.js') }}';
  mount(document.querySelector('#statement'), wordHighlight);
</script>
@endpush
