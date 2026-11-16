{{-- Ilustrasi footer: kantor BPS Kabupaten Banjar. SVG murni, dekoratif (aria-hidden).
     Warna hanya dari docs/brand_guidelines.md: #005596 #003366 #0093DD #6CBE45 #F7941E, netral #F8FAFC #FFFFFF #0F172A #475569 #E2E8F0,
     merah bendera #DC2626; rona lain adalah warna yang sama dengan opacity. --}}
<div class="foot-scene" aria-hidden="true">
  {{-- $tall (halaman login): bingkai potret, langit di atas adegan diisi matahari, pegunungan, awan, dan burung --}}
  <svg viewBox="{{ isset($tall) ? '330 -480 780 900' : '0 0 1440 420' }}" preserveAspectRatio="xMidYMax slice" focusable="false">
    <defs>
      <g id="fs-cloud" fill="#fff"><rect y="14" width="96" height="22" rx="11"/><circle cx="30" cy="16" r="16"/><circle cx="56" cy="12" r="20"/></g>
      <g id="fs-win"><rect width="30" height="34" fill="#fff"/><rect width="30" height="34" fill="#0093dd" opacity=".32"/><path d="M15 0v34M0 17h30" stroke="#fff" stroke-width="2"/></g>
      <g id="fs-tree"><rect x="-3" y="-34" width="6" height="34" rx="2" fill="#475569"/><g fill="#6cbe45"><circle cy="-52" r="26"/><circle cx="-16" cy="-40" r="16"/><circle cx="15" cy="-42" r="18"/></g><circle cx="10" cy="-44" r="17" fill="#003366" opacity=".14"/><circle cx="-6" cy="-60" r="13" fill="#fff" opacity=".22"/></g>
      <g id="fs-palm"><path d="M0 0C-2-30 3-60 0-88" stroke="#475569" stroke-width="5" fill="none" stroke-linecap="round"/><g fill="none" stroke="#6cbe45" stroke-width="5" stroke-linecap="round"><path d="M0-88C-14-104-34-100-44-84"/><path d="M0-88C14-104 34-100 44-84"/><path d="M0-88C-10-112-26-116-36-110"/><path d="M0-88C10-112 26-116 36-110"/><path d="M0-88C0-106 2-116 0-122"/></g></g>
    </defs>

    @isset($tall)
      <circle cx="905" cy="-70" r="118" fill="#f7941e" opacity=".16"/><circle cx="905" cy="-70" r="82" fill="#f7941e" opacity=".3"/>
      <g fill="#0093dd">
        <path d="M300 250C380 150 450 40 540 40S660 170 740 170 850 -20 950 -20 1090 130 1140 250V420H300Z" opacity=".1"/>
        <path d="M300 280C400 240 470 150 560 150S690 250 790 250 930 120 1010 120 1100 220 1140 280V420H300Z" opacity=".1"/>
      </g>
      <use href="#fs-cloud" transform="translate(420 -300) scale(1.1)"/>
      <use href="#fs-cloud" transform="translate(700 -390) scale(.7)"/>
      <use href="#fs-cloud" transform="translate(560 -130) scale(.9)"/>
      <use href="#fs-cloud" transform="translate(930 -230) scale(.75)"/>
      <path d="M470 -40q9 -9 18 0q9 -9 18 0M530 -72q7 -7 14 0q7 -7 14 0M612 -30q6 -6 12 0q6 -6 12 0" fill="none" stroke="#003366" stroke-width="2.5" stroke-linecap="round" opacity=".45"/>
    @endisset

    {{-- langit dan perbukitan --}}
    <use href="#fs-cloud" transform="translate(210 70)"/>
    <use href="#fs-cloud" transform="translate(940 44) scale(.8)"/>
    <use href="#fs-cloud" transform="translate(1250 130) scale(.6)"/>
    <g class="fs-l" style="--i:0" fill="#0093dd">
      <path d="M0 290C180 220 360 236 540 284S860 214 1080 262 1330 226 1440 268V420H0Z" opacity=".1"/>
      <path d="M0 316C240 270 420 292 620 312S1000 268 1200 300 1380 296 1440 306V420H0Z" opacity=".12"/>
    </g>

    {{-- pepohonan belakang dan halaman --}}
    <g class="fs-l" style="--i:1">
      <use href="#fs-tree" transform="translate(330 332) scale(1.15)"/><use href="#fs-tree" transform="translate(1100 332) scale(1.2)"/>
      <use href="#fs-palm" transform="translate(396 332) scale(1.05)"/><use href="#fs-palm" transform="translate(1040 332)"/>
      <use href="#fs-tree" transform="translate(120 332) scale(.8)"/><use href="#fs-tree" transform="translate(1380 332) scale(.85)"/>
      <rect y="328" width="1440" height="92" fill="#6cbe45"/>
    </g>

    {{-- gedung kantor --}}
    <g class="fs-l" style="--i:2">
      <rect x="440" y="252" width="80" height="78" fill="#f8fafc"/><rect x="920" y="252" width="80" height="78" fill="#e2e8f0"/>
      <rect x="434" y="244" width="92" height="10" rx="2" fill="#005596"/><rect x="914" y="244" width="92" height="10" rx="2" fill="#005596"/>
      <use href="#fs-win" x="465" y="272"/><use href="#fs-win" x="945" y="272"/>
      <rect x="520" y="190" width="270" height="140" fill="#fff"/><rect x="790" y="190" width="130" height="140" fill="#f8fafc"/>
      <path d="M500 192 540 158H900L940 192Z" fill="#005596"/>
      <rect x="506" y="190" width="428" height="8" fill="#003366"/>
      <rect x="520" y="258" width="400" height="4" fill="#e2e8f0"/>
      <use href="#fs-win" x="532" y="210"/><use href="#fs-win" x="570" y="210"/><use href="#fs-win" x="608" y="210"/>
      <use href="#fs-win" x="532" y="276"/><use href="#fs-win" x="570" y="276"/><use href="#fs-win" x="608" y="276"/>
      <use href="#fs-win" x="802" y="210"/><use href="#fs-win" x="840" y="210"/><use href="#fs-win" x="878" y="210"/>
      <use href="#fs-win" x="802" y="276"/><use href="#fs-win" x="840" y="276"/><use href="#fs-win" x="878" y="276"/>
      {{-- menara tengah: logo dan nama instansi --}}
      <rect x="650" y="138" width="140" height="192" fill="#fff"/><rect x="644" y="130" width="152" height="10" rx="2" fill="#005596"/>
      <image href="{{ asset('bps.avif') }}" x="696" y="150" width="48" height="48"/>
      <text x="720" y="216" text-anchor="middle" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="9.5" font-weight="700" fill="#003366">BADAN PUSAT STATISTIK</text>
      <text x="720" y="229" text-anchor="middle" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="8" font-weight="600" fill="#005596" letter-spacing=".6">KABUPATEN BANJAR</text>
      {{-- pintu masuk --}}
      <rect x="682" y="272" width="76" height="58" fill="#003366"/><path d="M688 278h26v52h-26zM726 278h26v52h-26z" fill="#005596"/>
      <rect x="636" y="258" width="168" height="9" rx="2" fill="#005596"/><rect x="636" y="267" width="168" height="2.5" fill="#f7941e"/>
      <rect x="648" y="269" width="7" height="61" fill="#e2e8f0"/><rect x="785" y="269" width="7" height="61" fill="#e2e8f0"/>
      <rect x="432" y="324" width="576" height="6" fill="#003366"/>
      <rect x="664" y="328" width="112" height="5" fill="#f8fafc"/><rect x="656" y="333" width="128" height="5" fill="#e2e8f0"/>
      <path d="M690 338h60l24 28h-108z" fill="#f8fafc"/>
    </g>

    {{-- halaman depan: semak, tiang bendera, papan nama --}}
    <g class="fs-l" style="--i:3">
      <g fill="#6cbe45"><ellipse cx="548" cy="332" rx="26" ry="10"/><ellipse cx="596" cy="333" rx="20" ry="8"/><ellipse cx="846" cy="333" rx="22" ry="8"/><ellipse cx="894" cy="332" rx="26" ry="10"/></g>
      <g fill="#003366" opacity=".14"><ellipse cx="548" cy="334" rx="26" ry="8"/><ellipse cx="596" cy="335" rx="20" ry="6"/><ellipse cx="846" cy="335" rx="22" ry="6"/><ellipse cx="894" cy="334" rx="26" ry="8"/></g>
      <rect x="617" y="346" width="14" height="5" rx="1" fill="#475569"/><rect x="622.5" y="120" width="3" height="228" fill="#475569"/>
      <g class="fs-flag"><rect x="626" y="122" width="40" height="13" fill="#dc2626"/><rect x="626" y="135" width="40" height="13" fill="#fff" stroke="#e2e8f0" stroke-width=".6"/></g>
      <rect x="826" y="350" width="136" height="6" rx="1" fill="#003366"/><rect x="832" y="328" width="124" height="22" rx="2" fill="#fff" stroke="#e2e8f0"/>
      <text x="894" y="342.5" text-anchor="middle" font-family="'Plus Jakarta Sans',system-ui,sans-serif" font-size="8" font-weight="700" fill="#003366">BPS KABUPATEN BANJAR</text>
      <use href="#fs-tree" transform="translate(236 352) scale(1.3)"/><use href="#fs-tree" transform="translate(1210 352) scale(1.35)"/>
    </g>

    {{-- trotoar, jalan, dan mobil yang datang lalu parkir --}}
    <g class="fs-l" style="--i:4">
      <rect y="364" width="1440" height="11" fill="#f8fafc"/>
      <rect y="375" width="1440" height="45" fill="#e2e8f0"/><rect y="374" width="1440" height="1.5" fill="#475569" opacity=".25"/>
      <path d="M0 399H1440" stroke="#fff" stroke-width="3" stroke-dasharray="36 30"/>
      <g transform="translate(0 392)"><g class="fs-car">
        <path d="M2-8Q2-18 12-18H20L28-30Q30-32 34-32H52Q56-32 59-29L66-18 78-16Q84-15 84-8V-6H2Z" fill="#005596"/>
        <path d="M24-19 30-28H41V-19ZM44-28H52L59-19H44Z" fill="#fff" opacity=".85"/>
        <rect x="79" y="-14" width="5" height="4" rx="1" fill="#f7941e"/>
        <circle cx="20" cy="-5" r="7" fill="#0f172a"/><circle cx="66" cy="-5" r="7" fill="#0f172a"/><circle cx="20" cy="-5" r="3" fill="#e2e8f0"/><circle cx="66" cy="-5" r="3" fill="#e2e8f0"/>
      </g></g>
    </g>
  </svg>
</div>
