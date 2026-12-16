{{-- Jendela aplikasi: ringkasan dan tabel peserta --}}
<div class="il il-app" role="img" aria-label="Dasbor PRISMA: 12 peserta aktif, kuota 12 dari 18 kursi terisi, dan tabel peserta dengan jalur Kampus dan Maganghub">
  <div class="il-app__side" aria-hidden="true">
    <div class="il-app__brand"><img src="{{ asset('bps.avif') }}" alt=""><span><b>PRISMA</b><small>BPS Kab. Banjar</small></span></div>
    <span class="il-nav"><x-ui.icon name="squares-2x2" size="16" />Ringkasan</span>
    <span class="il-nav is-on"><x-ui.icon name="users" variant="solid" size="16" />Peserta<em>12</em></span>
    <span class="il-nav"><x-ui.icon name="academic-cap" size="16" />Kampus &amp; jurusan</span>
    <span class="il-nav"><x-ui.icon name="archive-box" size="16" />Arsip surat<em>31</em></span>
    <span class="il-nav"><x-ui.icon name="folder" size="16" />Proyek</span>
    <span class="il-nav"><x-ui.icon name="clipboard-document-check" size="16" />Evaluasi<em>3</em></span>
  </div>
  <div class="il-app__main" aria-hidden="true">
    <div class="il-app__top"><b>Peserta magang</b><span class="il-badge il-badge--plain">November 2026</span><span class="il-sp"></span><span class="il-search"><x-ui.icon name="magnifying-glass" size="16" />Cari nama atau NIM</span><span class="il-btn">Tambah peserta</span></div>
    <div class="il-stats">
      <div class="il-stat"><span>Peserta aktif</span><b>12<small>dari 2 jalur</small></b><span class="il-meter" style="--v:67"><i></i></span></div>
      <div class="il-stat"><span>Kuota terisi</span><b>12/18<small>kursi</small></b><span class="il-meter" style="--v:67;--c:var(--bps-green)"><i></i></span></div>
      <div class="il-stat"><span>Evaluasi terkunci</span><b>3<small>menunggu</small></b><span class="il-meter" style="--v:25;--c:var(--bps-orange)"><i></i></span></div>
    </div>
    <div class="il-table">
      <div class="il-tr"><span>Peserta</span><span>Kampus</span><span>Fungsi</span><span>Jalur</span><span>Periode</span><span>Status</span></div>
      <div class="il-tr"><span class="il-who"><i class="il-av">KA</i><span><b>Kaspul Anwar</b><small>2310817210012</small></span></span><span>Univ. Lambung Mangkurat</span><span>IPDS</span><span><i class="il-badge il-badge--green">Kampus</i></span><span class="mono">3 Nov – 29 Jan</span><span><i class="il-badge il-badge--blue">Aktif</i></span></div>
      <div class="il-tr"><span class="il-who"><i class="il-av il-av--green">FA</i><span><b>Fauzil Adhiem</b><small>2310817210027</small></span></span><span>Univ. Lambung Mangkurat</span><span>IPDS</span><span><i class="il-badge il-badge--green">Kampus</i></span><span class="mono">3 Nov – 29 Jan</span><span><i class="il-badge il-badge--blue">Aktif</i></span></div>
      <div class="il-tr"><span class="il-who"><i class="il-av il-av--orange">NP</i><span><b>Nadia Putri</b><small>2210313320045</small></span></span><span>Univ. Lambung Mangkurat</span><span>Sosial</span><span><i class="il-badge il-badge--orange">Maganghub</i></span><span class="mono">1 Okt – 31 Mar</span><span><i class="il-badge il-badge--blue">Aktif</i></span></div>
      <div class="il-tr"><span class="il-who"><i class="il-av il-av--sky">RP</i><span><b>Rizky Pratama</b><small>C030322081</small></span></span><span>Politeknik Negeri Banjarmasin</span><span>Produksi</span><span><i class="il-badge il-badge--green">Kampus</i></span><span class="mono">1 Des – 28 Feb</span><span><i class="il-badge il-badge--amber">Menunggu</i></span></div>
    </div>
  </div>
</div>
