# Laporan Audit Kode & Hasil Pengujian PRISMA

**Tanggal:** 15 November 2026
**Lanjutan dari:** `docs/audit_report.md` (audit desain). Laporan ini berisi bukti dari pengujian yang benar-benar dijalankan.
**Sifat laporan:** tidak ada kode proyek yang diubah. Tes pembuktian ditulis di folder sementara, di luar repositori.

---

## Ringkasan 1 menit

| Yang dijalankan | Hasil |
| :--- | :--- |
| Tes bawaan proyek (`php artisan test`) | **8 dari 8 lulus** |
| Tes pembuktian audit, aplikasi web (28 tes) | **10 lulus, 18 gagal** |
| Uji ketepatan layanan AI (12 kalimat) | **5 dari 12 benar** |
| Uji validasi input layanan AI (6 kasus) | 3 ditolak dengan benar, 3 diterima padahal seharusnya ditolak |

Tes pembuktian ditulis untuk memeriksa perilaku yang **aman**. Jadi setiap tes yang gagal adalah satu bug yang terbukti, bukan dugaan.

Tes bawaan lulus semua karena tidak menguji jalur yang berbahaya. Satu di antaranya malah memastikan login tanpa kata sandi tetap berfungsi.

**Tiga hal paling serius yang terbukti:**
1. Satu permintaan kosong ke `/auth/sso-bps` membuat tamu menjadi Kepala BPS.
2. Pembimbing bisa mengambil peserta milik pembimbing lain, lalu mengisi nilai resminya.
3. Menghapus satu pembimbing menghapus 3 dari 7 ulasan di data contoh.

---

## Apa yang dilakukan repo ini

Aplikasi Laravel 12 (`web/`) untuk mencatat peserta magang BPS Kabupaten Banjar, menyimpan surat dan CV, dan menjalankan penilaian dua arah. Ada layanan Python FastAPI kecil (`ai-service/`) untuk memberi label sentimen pada ulasan.

**Beban yang saya asumsikan:** satu kantor, puluhan peserta per tahun, kurang dari 20 pengguna. Karena itu kecepatan dan pemakaian bersamaan tidak saya jadikan temuan.

## Cara pengujian

- **Lingkungan:** PHP 8.5.12, Laravel 12, Python 3.10.11, FastAPI 0.124.4. Basis data tes: SQLite di memori, sesuai `phpunit.xml`.
- **Aplikasi web:** 28 tes fitur yang login sebagai tiap peran dan mengirim permintaan HTTP sungguhan ke aplikasi, dengan data dari `DatabaseSeeder`.
- **Layanan AI:** 12 kalimat ulasan dikirim ke endpoint `/api/v1/analyze-review`, hasilnya dibandingkan dengan penilaian pembaca manusia.
- **Pembacaan kode:** semua controller, model, migrasi, rute, seeder, tes, dan bagian tampilan yang menampilkan data.

---

## Temuan

### Harus diperbaiki

**1. Tamu bisa masuk sebagai Kepala BPS tanpa kata sandi** (`app/Http/Controllers/AuthController.php:57-79`) — *terbukti, tes P01*
- **Ini apa:** Rute di balik tombol "Masuk dengan SSO BPS".
- **Masalah:** Tes mengirim POST kosong ke `/auth/sso-bps` tanpa login. Hasilnya sesi aktif dengan peran `SUPER_ADMIN`. Dengan mengisi `sso_email`, akun mana pun bisa dimasuki.
- **Perbaikan:** Hapus rute `login.sso`, method `ssoBps`, form di `resources/views/auth/login.blade.php:276`, dan tes `test_sso_bps_authenticates...`.
- **Jika dibiarkan:** Seluruh pembatasan hak akses bisa dilewati siapa pun yang bisa membuka halaman login.

**2. Peserta magang bisa menjadi Kepala BPS** (`AuthController.php:84-96`) — *terbukti, tes P02*
- **Ini apa:** Rute "ganti akun" untuk demo.
- **Masalah:** Tes login sebagai peserta, mengirim `target_email=kepala.banjar@bps.go.id`, dan perannya berubah menjadi `SUPER_ADMIN`.
- **Perbaikan:** Hapus rute `dashboard.switch-account` dan method `switchAccount`.
- **Jika dibiarkan:** Setiap pengguna bisa membaca semua ulasan dan semua CV.

**3. Pembimbing bisa mengambil peserta orang lain dan mengisi nilainya** (`app/Http/Controllers/DashboardController.php:212-231`, `:397-423`) — *terbukti, tes P08, P09, P10*
- **Ini apa:** Rute ubah status/pembimbing peserta dan rute ubah proyek.
- **Masalah:** Pembimbing Sosial memindahkan peserta milik pembimbing IPDS ke dirinya sendiri (P08), lalu mengirim penilaian resmi dengan skor 1 untuk peserta itu, dan penilaiannya tersimpan (P09). Pembimbing IPDS juga berhasil mengganti judul proyek peserta pembimbing Sosial (P10).
- **Perbaikan:** Di `updateInternStatus` dan `updateProject`, tolak pembimbing yang bukan pembimbing peserta itu: `abort_unless($user->isSuperAdmin() || $intern->mentor_id === $user->mentorProfile?->id, 403)`. Perubahan `mentor_id` hanya untuk Super Admin (atau admin, lihat temuan 7 di `audit_report.md`).
- **Jika dibiarkan:** Nilai resmi seorang peserta bisa ditulis orang yang tidak membimbingnya.

**4. Ulasan terkunci bocor ke pembimbing** (`resources/views/dashboard/partials/tab-reviews.blade.php:48-52`, `DashboardController.php:114-122`) — *terbukti, tes P15, P16*
- **Ini apa:** Blind review: isi ulasan lawan baru terbuka setelah kedua pihak mengisi.
- **Masalah:** Teks ulasan memang tersembunyi. Tetapi label `POSITIVE` tampil di kartu yang berstatus "Terkunci (1/2)" (P15). Tab ringkasan pembimbing juga menampilkan "1 positif" dan kata kunci "wifi kadang melambat" dari ulasan yang sama (P16).
- **Perbaikan:** Pindahkan chip sentimen ke dalam blok `@if ($canReadContent)`. Untuk statistik selain Super Admin, saring dulu dengan `isUnlockedFor`.
- **Jika dibiarkan:** Pembimbing tahu arah penilaian peserta sebelum menulis penilaiannya sendiri.

**5. Menghapus pembimbing menghapus riwayat ulasan** (`DashboardController.php:267-278`, migrasi `0001_01_01_000003:71-72`) — *terbukti, tes P20*
- **Ini apa:** Tombol hapus akun pembimbing.
- **Masalah:** Sebelum dihapus ada 7 ulasan. Setelah pembimbing IPDS dihapus tersisa 4. Ulasan dari peserta dan ulasan untuk peserta ikut hilang.
- **Perbaikan:** Ganti penghapusan dengan `$mentor->user->update(['is_active' => false])`. Ubah `cascadeOnDelete` pada `reviews` menjadi `restrictOnDelete`.
- **Jika dibiarkan:** Arsip evaluasi hilang setiap kali ada pegawai yang akunnya dibersihkan.

**6. Akun baru berkata sandi "password" dan login tidak dibatasi** (`DashboardController.php:185`, `:512`; `routes/web.php:10`) — *terbukti, tes P04, P05*
- **Ini apa:** Pembuatan akun oleh admin dan form login.
- **Masalah:** Peserta yang baru dibuat langsung bisa login dengan `password` (P05). Dua puluh percobaan kata sandi salah berturut-turut semuanya dijawab normal; tidak ada yang diblokir (P04).
- **Perbaikan:** `Hash::make(Str::password(12))` dan tampilkan sekali ke admin. Tambahkan `->middleware('throttle:5,1')` pada rute POST `/login`.
- **Jika dibiarkan:** Siapa pun yang tahu email seseorang bisa masuk ke akunnya.

**7. Akun yang dinonaktifkan tetap bisa dipakai** (`routes/web.php:14`) — *terbukti, tes P06*
- **Ini apa:** Kolom `is_active` pada pengguna.
- **Masalah:** `is_active` hanya dicek saat login. Pembimbing yang sedang login lalu dinonaktifkan tetap mendapat halaman dashboard (kode 200). Login juga memakai "ingat saya", jadi sesi bertahan lama.
- **Perbaikan:** Tambahkan satu pengecekan pada grup rute `auth`: jika `is_active` salah, logout dan arahkan ke `/login`.
- **Jika dibiarkan:** Menonaktifkan akun pegawai yang pindah tidak menghentikan aksesnya. Ini penting karena temuan 5 menyarankan menonaktifkan, bukan menghapus.

**8. Label sentimen salah di lebih dari separuh kasus** (`DashboardController.php:472-476`, `ai-service/app/main.py:32-57`) — *terbukti, tes P19 dan uji AI*
- **Ini apa:** Label `ai_sentiment` dan `ai_keywords` pada ulasan.
- **Masalah:** Di Laravel, ulasan "Sering terlambat, hasil kerja buruk, sulit diajak koordinasi" dengan skor 5 tersimpan sebagai `POSITIVE` dengan kata kunci "bimbingan terarah" yang tidak ada di teks (P19). Layanan Python, yang tidak pernah dipanggil Laravel, hanya benar 5 dari 12:

| Kasus | Rating | Seharusnya | Hasil | Benar |
| :-- | :-: | :-: | :-: | :-: |
| Jelas positif | 5 | POSITIVE | POSITIVE | ya |
| Jelas negatif | 1 | NEGATIVE | NEGATIVE | ya |
| Teks negatif, rating 5 | 5 | NEGATIVE | POSITIVE | tidak |
| Teks positif, rating 1 | 1 | POSITIVE | POSITIVE | ya |
| "tidak buruk, tidak sulit" | 3 | POSITIVE | NEGATIVE | tidak |
| "tidak ramah, tidak membantu" | 3 | NEGATIVE | POSITIVE | tidak |
| "kurang baik, kurang jelas" | 3 | NEGATIVE | POSITIVE | tidak |
| "bukan pengalaman terbaik" | 3 | NEGATIVE | POSITIVE | tidak |
| Campuran pujian dan keluhan | 3 | NEGATIVE | NEGATIVE | ya |
| Keluhan tanpa kata dari daftar | 3 | NEGATIVE | NEUTRAL | tidak |
| Bahasa gaul ("asik banget") | 3 | POSITIVE | NEUTRAL | tidak |
| Netral murni | 3 | NEUTRAL | NEUTRAL | ya |

  Kedua belas kalimat itu, bila dikirim dengan rating 5, semuanya menghasilkan `POSITIVE`. Angka keyakinan (0.85, 0.80, 0.70) ditulis tangan, bukan dihitung.
- **Perbaikan:** Simpan `ai_sentiment = null` saat ulasan dibuat, lalu ganti isi layanan dengan model yang membaca teks saja. Rancangannya ada di `audit_report.md`, bagian "Audit Fitur AI". Dua belas kalimat di atas bisa langsung jadi tes pertama model baru.
- **Jika dibiarkan:** Dashboard Kepala BPS menampilkan label yang salah dengan nama "AI".

**9. Tautan proyek menerima `javascript:`** (`DashboardController.php:406`, `resources/views/dashboard/partials/tab-projects.blade.php:50`) — *terbukti, tes P22*
- **Ini apa:** Isian "tautan proyek" yang ditampilkan sebagai tombol untuk pembimbing dan kepala.
- **Masalah:** Validasinya hanya "teks, maksimal 255 huruf". Peserta berhasil menyimpan `javascript:alert(document.cookie)`, dan nilai itu menjadi isi `href`. Jika pembimbing mengekliknya, skrip peserta bisa berjalan di browser pembimbing. Saya tidak menguji kliknya di browser.
- **Perbaikan:** Ganti aturan menjadi `['nullable', 'url:http,https', 'max:255']`.
- **Jika dibiarkan:** Peserta bisa mencoba menjalankan aksi atas nama pembimbing atau kepala.

### Sebaiknya diperbaiki

**10. Kuota pembimbing tidak ditegakkan** (`DashboardController.php:156-210`) — *terbukti, tes P21*
- **Ini apa:** Batas `max_quota` per pembimbing.
- **Masalah:** Pembimbing Produksi berkuota 3 menerima 6 peserta baru pada bulan yang sama tanpa penolakan atau peringatan.
- **Perbaikan:** Sebelum menyimpan, hitung `InternProfile::where('mentor_id', ...)->overlappingQuota($start, $end)->count()` dan tolak jika sudah mencapai `max_quota`.
- **Jika dibiarkan:** Angka "sisa kuota" di dashboard hanya hiasan.

**11. Penilaian bisa dikirim sebelum magang dimulai** (`DashboardController.php:425-491`) — *terbukti, tes P17*
- **Ini apa:** Form evaluasi akhir magang.
- **Masalah:** Pembimbing berhasil menilai peserta berstatus `PENDING` yang baru mulai bulan depan. Karena satu arah hanya boleh satu kali, slot penilaiannya langsung terpakai dan tidak bisa diperbaiki.
- **Perbaikan:** Terima ulasan hanya jika hari ini sudah dalam 14 hari terakhir sebelum `end_date` atau sesudahnya, dan status bukan `PENDING`/`CANCELLED`.
- **Jika dibiarkan:** Salah klik di awal magang mengunci penilaian akhir.

**12. Dashboard rusak karena parameter URL yang tidak divalidasi** (`DashboardController.php:39-40`, `app/Models/InternProfile.php:74`) — *terbukti, tes P27*
- **Ini apa:** Filter tanggal kuota `quota_start` dan `quota_end`.
- **Masalah:** `/dashboard?quota_end[]=1` menghasilkan galat 500 (`TypeError`). Teks sembarang seperti `quota_start=abc` lolos di SQLite (tes P26 lulus), tetapi PostgreSQL menolak tanggal tidak sah, jadi di produksi kemungkinan besar juga 500. Yang terakhir ini tidak saya jalankan di PostgreSQL.
- **Perbaikan:** Validasi keduanya: `$request->validate(['quota_start' => 'nullable|date', 'quota_end' => 'nullable|date'])`.
- **Jika dibiarkan:** Tautan yang salah ketik menampilkan halaman galat, dan dengan `APP_DEBUG=true` juga menampilkan isi kode.

**13. Tes berjalan di SQLite, produksi di PostgreSQL** (`phpunit.xml`)
- **Ini apa:** Basis data yang dipakai saat tes.
- **Masalah:** Temuan 12 menunjukkan keduanya berperilaku beda. Kolom `jsonb`, perbandingan tanggal, dan aturan kunci asing tidak pernah diuji di mesin yang sebenarnya dipakai.
- **Perbaikan:** Arahkan tes ke basis data PostgreSQL terpisah (`prisma_test`) lewat dua baris di `phpunit.xml`.
- **Jika dibiarkan:** Tes hijau tidak menjamin aplikasi jalan di server.

**14. Seeder mencampur data induk, akun demo, dan berkas, lalu menulis ke penyimpanan asli** (`database/seeders/DatabaseSeeder.php:20-46`, `:49-58`) — *terbukti, tes P28*
- **Ini apa:** Skrip pengisi data awal.
- **Masalah:** Ada tiga hal. Pertama, setiap kali tes jalan, 8 PDF contoh ditulis ke folder penyimpanan sungguhan. Kedua, jalurnya ganda: `storage/app/private/private/pdfs`, karena disk `local` sudah berakar di `private`. Ketiga, menjalankan seeder di server membuat akun Kepala BPS dan enam pembimbing dengan kata sandi `password`.
- **Perbaikan:** Pisahkan menjadi `MasterDataSeeder` (kampus, jurusan) dan `DemoSeeder` (akun, peserta, ulasan, PDF). Hanya yang pertama dijalankan di server. Simpan berkas ke `pdfs/`, bukan `private/pdfs`. Tambahkan `Storage::fake('local')` di `setUp` tes.
- **Jika dibiarkan:** Server produksi lahir dengan tujuh akun berkata sandi yang diketahui umum.

**15. Tes bawaan tidak menjaga hal yang berbahaya** (`tests/Feature/PrismaDashboardAndRbacTest.php`, `tests/Feature/ExampleTest.php`)
- **Ini apa:** Delapan tes yang ada.
- **Masalah:** Delapan lulus sementara 18 pembuktian gagal. `test_sso_bps_authenticates...` menjaga lubang di temuan 1 tetap terbuka. `ExampleTest` mewajibkan halaman `/admin/login` Filament tetap ada.
- **Perbaikan:** Setelah tiap perbaikan, pindahkan tes pembuktian yang sesuai ke `tests/Feature/`. Minimal: P01, P02, P08, P15, P20.
- **Jika dibiarkan:** Bug yang sama bisa kembali tanpa ada tes yang merah.

**16. Kode yang tidak dipakai**
- **Ini apa:** Kode yang dijalankan atau disimpan tetapi hasilnya tidak ke mana-mana.
- **Masalah:**
  - `AuthController.php:19-26` mengambil daftar semua akun untuk halaman login; tampilan tidak memakainya.
  - `DashboardController.php:124-133` mengambil `$demoAccounts`; tampilan tidak memakainya.
  - `app/Policies/ReviewPolicy.php` tidak pernah dipanggil; tampilan memanggil `isUnlockedFor` langsung.
  - `resources/views/welcome.blade.php` adalah halaman bawaan Laravel; rute `/` memakai `marketing.welcome`.
  - Panel Filament menambah 14 rute tanpa satu pun halaman data.
- **Perbaikan:** Hapus semuanya. Untuk Filament, lihat temuan 9 di `audit_report.md`.
- **Jika dibiarkan:** Pewaris sistem membaca dan merawat kode yang tidak berbuat apa-apa.

**17. Semua halaman memuat font dari Google** (`dashboard/index.blade.php`, `auth/login.blade.php`, `marketing/welcome.blade.php`)
- **Ini apa:** Tautan ke `fonts.googleapis.com` di kepala halaman.
- **Masalah:** Sistem direncanakan berjalan di jaringan internal kantor. Jika server atau komputer pengguna tidak punya internet, font gagal dimuat dan halaman menunggu dulu sebelum tampil.
- **Perbaikan:** Simpan berkas font di `public/` atau pakai font bawaan sistem.
- **Jika dibiarkan:** Tampilan berbeda antara laptop pengembang dan komputer kantor.

### Boleh nanti

**18. Peserta melihat angka seluruh kantor dan nama rekan satu surat** (`tab-overview.blade.php`, `tab-archives.blade.php`) — *terbukti, tes P13*
- **Ini apa:** Halaman dashboard peserta magang.
- **Masalah:** Peserta melihat "Sisa Kuota 15/20 kursi", total peserta, dan nama peserta lain yang tercantum di surat pengantar yang sama. Matriks hak akses di `analysis_design.md` menyatakan analitik tidak untuk peserta. NIM, email, dan data pembimbing lain tidak bocor.
- **Perbaikan:** Sembunyikan kartu statistik kantor untuk peran `INTERN`.
- **Jika dibiarkan:** Risikonya kecil; hanya tidak sesuai dokumen.

**19. Layanan AI menerima input yang tidak masuk akal** (`ai-service/app/main.py:12-15`)
- **Ini apa:** Pemeriksaan data masuk pada endpoint analisis.
- **Masalah:** Teks kosong diterima dan dijawab `NEUTRAL` dengan keyakinan 0.7. Teks 200.000 huruf diterima. `direction` berisi kata sembarang diterima. Rating di luar 1–5 dan permintaan tanpa isi ditolak dengan benar.
- **Perbaikan:** `comment_text: str = Field(min_length=1, max_length=1500)` dan `direction: Literal["MENTOR_TO_INTERN", "INTERN_TO_MENTOR"]`.
- **Jika dibiarkan:** Tidak berbahaya selama layanan hanya bisa diakses dari Laravel.

**20. Pengaturan contoh belum siap produksi** (`web/.env.example`)
- **Ini apa:** Templat pengaturan aplikasi.
- **Masalah:** `APP_DEBUG=true`, `APP_NAME=Laravel`, dan `APP_LOCALE=en`. Pesan galat form tampil dalam bahasa Inggris di antarmuka berbahasa Indonesia.
- **Perbaikan:** Setel `APP_LOCALE=id` dan tulis daftar periksa deploy: `APP_DEBUG=false`, `APP_ENV=production`.
- **Jika dibiarkan:** Halaman galat di server menampilkan isi kode dan pengaturan.

**21. Ganti kata sandi tanpa kata sandi lama** (`DashboardController.php:530-548`)
- **Ini apa:** Form profil.
- **Masalah:** Kata sandi baru cukup 6 huruf dan tidak meminta kata sandi lama. Orang yang memakai komputer yang ditinggal dalam keadaan login bisa mengambil alih akun.
- **Perbaikan:** Tambahkan aturan `current_password` dan naikkan minimum ke 8.
- **Jika dibiarkan:** Risiko kecil di kantor, tetapi murah diperbaiki.

---

## Yang lulus pengujian

Hal-hal ini diuji dan terbukti benar:

| Tes | Yang terbukti |
| :-- | :--- |
| P11 | Peserta ditolak (403) saat mencoba menambah peserta, pembimbing, surat, data induk, atau mengubah status. |
| P12 | Peserta ditolak saat mengunduh surat milik institusi lain. |
| P14 | Tamu diarahkan ke login dari semua rute yang dilindungi. |
| P18 | Kirim ulasan dua kali ditolak dengan pesan yang jelas; hanya satu yang tersimpan. |
| P23 | Berkas PHP yang diberi nama `.pdf` ditolak; isi berkas ikut diperiksa. |
| P24 | Tanggal selesai sebelum tanggal mulai ditolak. |
| P25 | Rumus irisan tanggal kuota benar di batas: hari yang sama dihitung, sehari di luar tidak. |
| P26 | Parameter URL sembarang berbentuk teks tidak merusak halaman (di SQLite). |
| P03 | Halaman login tidak menampilkan email akun kepada tamu. |
| P07 | Peserta ditolak di panel `/admin` (pada lingkungan tes). |

Dari pembacaan kode: tidak ada keluaran mentah `{!! !!}` di tampilan, semua form POST punya token CSRF, PDF disimpan di luar folder publik, dan nilai dari basis data yang masuk ke JavaScript inline sudah di-escape.

**Koreksi untuk laporan sebelumnya:** `audit_report.md` temuan 1 menyebut halaman login memuat daftar akun. Pengujian menunjukkan daftar itu diambil dari basis data tetapi tidak ditampilkan. Kalimatnya sudah saya perbaiki di sana.

---

## Cara mengulang pengujian

```bash
cd web
php artisan test                                   # tes bawaan: 8 lulus
php vendor/bin/phpunit --testdox <jalur>/AuditProbeTest.php   # 28 pembuktian
cd ../ai-service
python <jalur>/ai_probe.py D:/prisma/ai-service    # 12 kalimat + validasi
```

Berkas pembuktian ada di folder sementara dan bisa hilang saat komputer dinyalakan ulang:

- `C:\Users\mkasp\AppData\Local\Temp\claude\98c96f508d7b8bed\21f47f78-5e97-4959-a39c-768728b8fbe1\scratchpad\AuditProbeTest.php`
- `C:\Users\mkasp\AppData\Local\Temp\claude\98c96f508d7b8bed\21f47f78-5e97-4959-a39c-768728b8fbe1\scratchpad\ai_probe.py`

Keduanya sengaja tidak saya masukkan ke repositori, karena 18 tes merah akan membuat `php artisan test` gagal sebelum perbaikannya ada.

---

**Putusan:** Belum aman untuk didemokan atau dipasang. Perbaiki dulu temuan 1, 2, 3, dan 6; keempatnya adalah jalan masuk tanpa izin.

**Ramping:** sekitar −90 baris kode mati (SSO, ganti akun, dua query tak terpakai, `ReviewPolicy`, `welcome.blade.php` bawaan), di luar penghapusan Filament.

**Tidak diperiksa:**
- Tidak diuji di PostgreSQL; semua tes memakai SQLite.
- Tidak diuji di browser. Tampilan, JavaScript, dan klik tautan `javascript:` tidak dijalankan.
- Panel Filament pada lingkungan `local` tidak diuji; di sana Filament membuka akses untuk semua pengguna yang login.
- Kerentanan paket (`composer audit`, `npm audit`) tidak dijalankan, karena itu mengirim daftar dependensi proyek ke layanan luar.
- Halaman depan dan 36 MB aset di `public/assets` tidak diaudit.
- Uji AI hanya 12 kalimat buatan saya, cukup untuk menunjukkan pola kesalahan tetapi bukan ukuran akurasi.
