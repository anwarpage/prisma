{{-- Dua jalur masuk, satu alur magang --}}
<div class="il-flow {{ $class ?? '' }}" role="img" aria-label="Jalur Kampus masuk lewat surat pengantar dan cek kuota; Maganghub Kemnaker lewat CV, seleksi, dan wawancara. Keduanya lalu dicatat mentor, menjalani magang dan proyek, lalu evaluasi dua arah.">
  <div class="il-flow__lanes" aria-hidden="true">
    <div class="il-lane" style="--c:var(--bps-green)"><b>Jalur Kampus</b>
      <div class="il-node"><i>1</i><b>Surat pengantar</b><small>Dari kampus atau sekolah</small></div>
      <div class="il-node"><i>2</i><b>Cek kuota fungsi</b><small>Irisan tanggal magang</small></div>
    </div>
    <div class="il-lane" style="--c:var(--bps-orange)"><b>Maganghub Kemnaker</b>
      <div class="il-node"><i>1</i><b>Berkas CV</b><small>Dari portal Maganghub</small></div>
      <div class="il-node"><i>2</i><b>Seleksi &amp; wawancara</b><small>Oleh pengelola magang</small></div>
    </div>
  </div>
  <svg class="il-flow__join" viewBox="0 0 100 34" preserveAspectRatio="none" aria-hidden="true"><path d="M25 0 C25 20 50 12 50 34 M75 0 C75 20 50 12 50 34" fill="none" stroke="currentColor" stroke-width="1.5" vector-effect="non-scaling-stroke"/></svg>
  <div class="il-flow__main" aria-hidden="true">
    <div class="il-node"><i>3</i><b>Mentor mencatat peserta dan membuat akun</b><small>Biodata, kampus baku, berkas PDF, mentor pembimbing</small></div>
    <div class="il-node"><i>4</i><b>Magang berjalan</b><small>Peserta melengkapi biodata dan mengunggah proyek</small></div>
    <div class="il-node" style="--c:var(--bps-navy)"><i>5</i><b>Evaluasi dua arah, lalu selesai</b><small>Terbuka setelah mentor dan peserta sama-sama mengirim</small></div>
  </div>
</div>
