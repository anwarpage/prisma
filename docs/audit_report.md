# Laporan Audit PRISMA — Desain, Arsitektur, Fitur, dan AI

**Tanggal:** 15 November 2026
**Yang diaudit:** semua dokumen di `docs/` (PRD, SRS, TDD, Analysis Design, ADR, Implementation Plan), kode di `web/` dan `ai-service/`.
**Sifat laporan:** hanya membaca. Tidak ada kode atau dokumen lain yang diubah.

---

## Ringkasan 1 menit

- **Arsitektur inti sudah benar** dan tidak perlu diganti: satu aplikasi Laravel + PostgreSQL, akun dibuat admin, kampus/jurusan lewat dropdown, hak akses dicek di server.
- **Ada 2 lubang keamanan serius di kode**: siapa pun bisa masuk sebagai Kepala BPS tanpa kata sandi (temuan 1 dan 2). Ini harus hilang sebelum demo ke mentor.
- **Fitur AI saat ini dipaksakan.** Label sentimen hanya mengulang angka rating, dan "model"-nya adalah daftar 18 kata. Rekomendasi: tetap satu fitur AI, tetapi ubah pertanyaannya (lihat bagian "Audit Fitur AI").
- **Dokumen saling bertentangan** soal ruang lingkup AI. *Definition of Done* masih mewajibkan fitur yang sudah dibekukan, jadi proyek tidak akan pernah bisa dinyatakan selesai.
- **Kode sudah menyimpang dari dokumen**: dokumen mengunci FilamentPHP, tetapi dashboard dibangun manual dengan Blade.

---

## Apa yang dilakukan repo ini

PRISMA adalah sistem internal BPS Kabupaten Banjar untuk mencatat peserta magang, menyimpan surat dan CV (PDF), dan menjalankan penilaian dua arah antara peserta dan pembimbing. Kepala BPS melihat semuanya lewat dashboard. Ada layanan Python kecil yang seharusnya memberi label sentimen pada ulasan.

**Beban yang saya asumsikan:** satu kantor kabupaten, sekitar 10–40 peserta per tahun, 6–10 pembimbing, 1 kepala. Artinya sekitar 20–80 ulasan per tahun dan hampir tidak pernah ada dua orang menulis data yang sama bersamaan. Angka ini tebakan saya dari isi dokumen. **Tolong cek ke mentor**, karena seluruh penilaian soal AI bergantung padanya.

---

## Temuan

### Harus diperbaiki

**1. Siapa pun bisa login sebagai Kepala BPS tanpa kata sandi** (`web/app/Http/Controllers/AuthController.php:57-79`, `web/routes/web.php:11`)
- **Ini apa:** Tombol "Masuk dengan SSO BPS" di halaman login. SSO artinya login lewat sistem akun pusat.
- **Masalah:** Tidak ada SSO sungguhan di baliknya. Rute ini menerima email lalu langsung meloginkan akun itu. Jika email dikosongkan, yang masuk adalah akun Kepala BPS. Controller juga mengambil daftar nama, email, dan peran semua akun aktif (`AuthController.php:20-23`); pengujian menunjukkan daftar itu tidak ditampilkan di halaman, jadi ini kode mati, bukan kebocoran.
- **Perbaikan:** Hapus rute `/auth/sso-bps`, method `ssoBps`, dan query `$ssoAccounts`. SSO tidak ada di PRD atau SRS, jadi tidak ada yang hilang.
- **Jika dibiarkan:** Semua aturan privasi review tidak ada artinya. Satu permintaan POST cukup untuk membaca semua penilaian dan semua CV.

**2. Peserta magang bisa berubah menjadi akun siapa saja** (`AuthController.php:84-96`, `routes/web.php:16`)
- **Ini apa:** Fitur "ganti akun" untuk memudahkan demo.
- **Masalah:** Hanya butuh sudah login. Peserta magang mengirim `target_email=kepala.banjar@bps.go.id` dan langsung menjadi Super Admin.
- **Perbaikan:** Hapus rute dan method `switchAccount`, serta `$demoAccounts` di `DashboardController.php:124-133`. Untuk demo, login biasa dengan akun seeder sudah cukup.
- **Jika dibiarkan:** Sama seperti temuan 1, tetapi dari dalam.

**3. Label "AI" yang tersimpan sebenarnya dikarang dari rating** (`web/app/Http/Controllers/DashboardController.php:472-476`, `ai-service/app/main.py:40-48`)
- **Ini apa:** Saat ulasan dikirim, sistem menyimpan `ai_sentiment` dan `ai_keywords`.
- **Masalah:** Laravel tidak pernah memanggil layanan Python. Sentimen dihitung dari rata-rata skor, dan kata kuncinya teks tetap ("bimbingan terarah", "koordinasi baik") yang tidak ada di ulasan. Layanan Python sendiri juga salah: rating 4 ke atas selalu "POSITIVE" apa pun isi teksnya, dan "tidak buruk" dihitung negatif dua kali karena hanya mencocokkan potongan kata.
- **Perbaikan:** Simpan `ai_sentiment = null` saat ulasan dibuat. Isi nanti oleh model sungguhan (lihat bagian AI). Hapus kata kunci karangan.
- **Jika dibiarkan:** Dashboard Kepala BPS menampilkan data palsu dengan label "AI". Penguji laporan magang akan melihat tidak ada ML di dalamnya.

**4. Ulasan yang masih terkunci tetap bocor ke pembimbing** (`web/resources/views/dashboard/partials/tab-reviews.blade.php:48-52`, `DashboardController.php:114-122`)
- **Ini apa:** Blind review: isi ulasan lawan baru terbuka setelah kedua pihak mengisi.
- **Masalah:** Label sentimen ditampilkan di luar pengecekan kunci. Pembimbing melihat kartu "Terkunci (1/2)" dengan label "NEGATIVE" di sebelahnya. Statistik di tab ringkasan (rata-rata rating, jumlah positif/negatif, kata kunci) juga menghitung ulasan yang masih terkunci. Karena sentimen sama dengan rating, pembimbing tahu nilainya sebelum menulis penilaiannya sendiri.
- **Perbaikan:** Pindahkan chip sentimen ke dalam blok `@if ($canReadContent)`. Untuk statistik non-Super Admin, saring `$visibleReviews` dengan `isUnlockedFor` lebih dulu.
- **Jika dibiarkan:** Tujuan utama blind review (mencegah balas dendam nilai) gagal.

**5. Menghapus pembimbing ikut menghapus semua riwayat penilaiannya** (`DashboardController.php:267-278`, `web/database/migrations/0001_01_01_000003_create_prisma_core_tables.php:29,50,71-72`)
- **Ini apa:** Tombol hapus akun pembimbing.
- **Masalah:** Akun dihapus, lalu `cascadeOnDelete` menghapus profil pembimbing dan semua baris `reviews` miliknya. Hal yang sama terjadi jika akun peserta dihapus: profil, proyek, dan ulasannya hilang.
- **Perbaikan:** Jangan hapus, nonaktifkan: `$mentor->user->update(['is_active' => false])`. Kolom `is_active` sudah ada. Ganti `cascadeOnDelete` di `reviews` dan `intern_profiles.user_id` menjadi `restrictOnDelete`.
- **Jika dibiarkan:** Pegawai mutasi, akunnya dihapus, dan arsip evaluasi bertahun-tahun hilang. Padahal masalah nomor 1 di PRD adalah "riwayat hilang saat pegawai mutasi".

**6. Semua akun baru memakai kata sandi "password", dan login tidak dibatasi** (`DashboardController.php:185,512`, `routes/web.php:10`)
- **Ini apa:** Akun peserta dan pembimbing dibuat oleh admin.
- **Masalah:** Kata sandinya selalu `password` dan tidak pernah dipaksa diganti. Rute login tidak punya pembatas percobaan, padahal SRS SEC-02 mewajibkannya. Email peserta mudah ditebak.
- **Perbaikan:** Buat kata sandi acak dengan `Str::password(12)` dan tampilkan sekali ke admin. Tambahkan `->middleware('throttle:5,1')` pada rute POST `/login`.
- **Jika dibiarkan:** Siapa pun yang tahu email pembimbing bisa masuk dan membaca ulasan tentang dirinya atau orang lain.

**7. Setiap pembimbing adalah admin penuh** (`DashboardController.php:212-231`, `397-423`; `docs/analysis_design.md:17-18`; `docs/srs.md:20`)
- **Ini apa:** Dokumen menggabungkan dua pekerjaan dalam satu peran `MENTOR`: staf pengelola administrasi dan pembimbing lapangan.
- **Masalah:** Pembimbing B bisa memindahkan peserta milik Pembimbing A ke dirinya sendiri (`updateInternStatus`), lalu mengisi penilaian resmi untuk peserta itu. Ia juga bisa mengubah proyek dan membaca CV semua peserta. Sebaliknya, hanya Kepala BPS yang bisa membuat akun pembimbing, padahal kepala kantor tidak akan mengerjakan tugas operator.
- **Perbaikan:** Tambah satu kolom boolean `is_admin` di `users`. Pembimbing biasa hanya mengelola peserta bimbingannya sendiri. Staf pengelola (dan kepala) yang punya `is_admin` mengelola semuanya. Tidak perlu peran keempat atau paket izin.
- **Jika dibiarkan:** Aturan "pembimbing tidak boleh melihat milik pembimbing lain" hanya berlaku untuk membaca review, tidak untuk mengubah data.

### Sebaiknya diperbaiki

**8. Dokumen saling bertentangan soal ruang lingkup AI**
- **Ini apa:** PRD v1.3 membekukan normalisasi kampus dan penyaringan CV. Dokumen lain belum mengikuti.
- **Masalah:** Yang masih mewajibkan fitur beku: `implementation_plan.md:59` (milestone M-4), `:158-159` (rencana uji), `:172` (Definition of Done), `:16` (tugas MKA); `srs.md:59` (NFR-PERF-02 soal ekstraksi CV); `prd.md:157-158` (risiko ekstraksi AI). `technical_design.md:54` menyebut layanan AI "Opsional/Deferred" sementara bagian 4.1 menyebutnya "Wajib". `srs.md:73` memakai nama kolom `reviewer_role` dan `sentiment_label`, sedangkan ERD memakai `direction` dan `ai_sentiment`. TODO #5 di ADR-009 (FastAPI atau PHP) masih terbuka.
- **Perbaikan:** Hapus baris-baris itu. Jadikan PRD satu-satunya sumber ruang lingkup dan buat dokumen lain merujuk ke sana. Tutup TODO #5 dengan keputusan di bagian AI di bawah.
- **Jika dibiarkan:** Definition of Done tidak pernah bisa dipenuhi. Agen AI atau rekan yang membaca M-4 akan membangun fitur yang dilarang.

**9. Dokumen mengunci Filament, kode membangun dashboard manual** (`docs/adr.md` ADR-009; `DashboardController.php` 550 baris; `resources/views/dashboard/` ±2.970 baris; `web/app/Providers/Filament/AdminPanelProvider.php`)
- **Ini apa:** Filament adalah paket yang membuat tabel, form, dan filter admin secara otomatis.
- **Masalah:** Sekarang ada dua dashboard. Yang dipakai adalah Blade manual di `/dashboard`. Panel Filament di `/admin` punya pintu login sendiri, lima menu yang semuanya menuju `/admin`, dan nol halaman data. Dashboard manual juga belum punya ubah/hapus peserta, ubah surat, dan pembagian halaman, yang diminta FR-DATA-01.
- **Perbaikan:** Pilih satu sekarang. Saran saya: pertahankan dashboard manual karena sudah jalan dan sudah ada tesnya, hapus paket Filament dan `AdminPanelProvider`, lalu perbarui ADR-009. Harganya: setiap form CRUD yang tersisa ditulis tangan. Jika lebih suka Filament, berhenti menambah Blade manual hari ini.
- **Jika dibiarkan:** Dua tempat untuk hal yang sama, dan tim IPDS mewarisi keduanya.

**10. Blind review bisa terkunci selamanya** (`web/app/Models/Review.php:69-84`, `docs/srs.md:37`)
- **Ini apa:** Ulasan terbuka hanya jika jumlah ulasan untuk peserta itu sudah dua.
- **Masalah:** Jika satu pihak tidak pernah mengisi, pihak lain tidak pernah bisa membaca. Airbnb, yang jadi acuan dokumen, membuka otomatis setelah 14 hari. Selain itu hitungan hanya melihat `intern_id`: jika pembimbing diganti di tengah jalan, ulasan untuk pembimbing lama dan ulasan dari pembimbing baru dihitung sebagai pasangan.
- **Perbaikan:** Tambah satu syarat di `isUnlockedFor`: terbuka juga jika `end_date` peserta sudah lewat 14 hari. Larang ganti pembimbing setelah ada ulasan.
- **Jika dibiarkan:** Peserta yang rajin mengisi tidak pernah menerima penilaiannya.

**11. Blind review tidak menyelesaikan "rasa sungkan" yang jadi alasan fiturnya** (`docs/prd.md:30`, `:106`)
- **Ini apa:** PRD berkata peserta sungkan mengkritik pembimbing secara langsung.
- **Masalah:** Seorang pembimbing punya paling banyak 3–4 peserta. Setelah terbuka, ia membaca kritik lengkap dengan nama penulisnya. Kepala BPS juga membaca semuanya dengan nama. Peserta tahu ini, jadi tetap menulis yang aman.
- **Perbaikan:** Tulis jujur di PRD bahwa blind review hanya mencegah balas dendam nilai. Jika kejujuran memang tujuannya, pembimbing cukup melihat skor rubrik, dan teks ulasan peserta hanya dibaca Kepala BPS. Itu satu syarat tambahan di `isUnlockedFor`.
- **Jika dibiarkan:** Ulasan peserta hampir semuanya bintang 5 dan pujian. Ini juga yang membuat analisis sentimen biasa tidak berguna.

**12. Status dan lama magang disimpan padahal bisa dihitung** (migrasi `:59,65`; `docs/srs.md:26`; `DashboardController.php:190`)
- **Ini apa:** Kolom `duration_days` dan `status`.
- **Masalah:** Dokumen berkata status menjadi `COMPLETED` otomatis saat `end_date` lewat, tetapi tidak ada kode yang melakukannya. Peserta yang selesai bulan lalu tetap tampil "ACTIVE". `duration_days` diisi sekali dan tidak dihitung ulang.
- **Perbaikan:** Hapus kolom `duration_days` dan ganti dengan accessor satu baris di model. Tampilkan "Selesai" jika `end_date` sudah lewat. Simpan `status` hanya untuk hal yang memang keputusan manusia: `PENDING` dan `CANCELLED`.
- **Jika dibiarkan:** Daftar peserta dan grafik kepala menampilkan orang yang sudah pulang sebagai aktif.

**13. Kuota per pembimbing tidak pernah dicek** (`DashboardController.php:156-210`, `:50-52`)
- **Ini apa:** Setiap pembimbing punya `max_quota`.
- **Masalah:** Saat menambah peserta, sistem tidak membandingkan dengan kuota. Pembimbing berkuota 3 bisa menerima 10 peserta. Dashboard hanya menghitung total kantor. Rumus irisan tanggal juga menghitung dua peserta yang bergantian (satu selesai tanggal 5, satu mulai tanggal 10) sebagai dua kursi.
- **Perbaikan:** Di `storeIntern`, hitung `overlappingQuota` untuk pembimbing itu pada rentang tanggal peserta baru, dan tolak jika sudah penuh. Hitungan ganda untuk peserta bergantian boleh dibiarkan karena meleset ke arah aman. Catat sebagai `shortcut:` di kode.
- **Jika dibiarkan:** Fitur kuota, alasan utama "kenapa bukan Excel" di PRD, tidak mencegah apa pun.

**14. Tes yang ada justru memastikan lubang keamanan tetap terbuka** (`web/tests/Feature/PrismaDashboardAndRbacTest.php:30-45`)
- **Ini apa:** Tes otomatis untuk hak akses.
- **Masalah:** Satu tes memeriksa bahwa login SSO tanpa kata sandi berhasil. Tidak ada tes untuk: pembimbing B mengubah peserta pembimbing A, dan kebocoran sentimen ulasan terkunci.
- **Perbaikan:** Hapus tes SSO bersama temuan 1. Tambah dua tes: pembimbing lain mendapat 403 saat mengubah peserta orang, dan halaman review pembimbing tidak memuat teks sentimen dari ulasan terkunci.
- **Jika dibiarkan:** Lubang yang sama bisa kembali tanpa ada yang tahu.

**15. Laravel menunggu layanan AI saat pengguna menekan "Kirim"** (`docs/technical_design.md:155`, `docs/srs.md:97,121`)
- **Ini apa:** Rancangan memanggil FastAPI di tengah permintaan, dengan batas 5 detik dan try-catch.
- **Masalah:** Kriteria terima meminta di bawah 2 detik, batas waktunya 5 detik. Model IndoBERT pada CPU butuh waktu muat. Jika layanan mati, label ulasan itu kosong selamanya karena tidak ada yang mencoba ulang.
- **Perbaikan:** Simpan ulasan tanpa label. Buat satu perintah terjadwal (`reviews:analyze`, tiap 5 menit) yang memproses baris dengan `ai_sentiment` kosong. Coba-ulang dan "tetap jalan saat AI mati" didapat gratis, dan kelas `FastApiAiService` tidak perlu ada.
- **Jika dibiarkan:** Tombol kirim terasa lambat dan sebagian ulasan tidak pernah dianalisis.

**16. Kolom untuk fitur yang sudah dibekukan** (migrasi `:14,22,33,44,61`; migrasi users `sso_id`)
- **Ini apa:** `aliases` (dua tabel), `expertise_tags`, `ai_match_score`, `sso_id`, `uploaded_at`.
- **Masalah:** Semuanya disiapkan untuk normalisasi AI, pencocokan pembimbing, dan SSO, yang tidak dikerjakan. `uploaded_at` sama dengan `created_at`. `sso_id` bahkan diisi angka acak (`DashboardController.php:514`).
- **Perbaikan:** Hapus dari migrasi, model, seeder, dan form. Migrasi belum dipakai di produksi, jadi cukup diedit langsung.
- **Jika dibiarkan:** Form admin punya isian yang tidak dipakai apa pun, dan pewaris sistem menebak-nebak gunanya.

**17. Halaman depan "SaaS publik" untuk sistem yang hanya bisa dibuka di jaringan kantor** (`docs/prd.md:109`, `docs/srs.md:108`; `web/public/assets/` 36 MB, 1.606 berkas)
- **Ini apa:** Landing page dengan Hero, Fitur, FAQ, ditujukan untuk publik.
- **Masalah:** SEC-04 dan rencana deploy menaruh sistem di server internal. Publik tidak bisa membukanya. Folder aset berisi komponen globe, harga langganan, efek shader, dan lain-lain yang tidak masuk akal untuk sistem magang. Ada tiga salinan `bps.avif`.
- **Perbaikan:** Satu halaman statis berisi alur magang dan tombol login sudah cukup. Cari komponen yang benar-benar dipanggil `welcome.blade.php` dan `login.blade.php`, hapus sisanya. Simpan satu `bps.avif`.
- **Jika dibiarkan:** Repositori berat, dan waktu yang tersisa habis untuk halaman yang hampir tidak dilihat orang.

**18. Surat Maganghub dipaksa punya kampus pengirim** (migrasi `:40`, `web/database/seeders/DatabaseSeeder.php:188-197`)
- **Ini apa:** Setiap surat wajib terhubung ke satu institusi pendidikan.
- **Masalah:** Surat penempatan Maganghub datang dari Kemnaker, bukan kampus. Seeder sendiri terpaksa mencatat surat Kemnaker sebagai milik Poliban.
- **Perbaikan:** Buat `institution_id` pada surat boleh kosong.
- **Jika dibiarkan:** Rekap "surat per kampus" salah untuk seluruh jalur Maganghub.

**19. Cara deploy belum diputuskan, dan jadwal sudah lewat** (`docs/adr.md` ADR-006, `docs/implementation_plan.md:55-56`)
- **Ini apa:** Rencananya PHP standalone untuk pengembangan lokal, lalu Docker Compose atau instalasi langsung di server BPS.
- **Masalah:** `docker-compose.yml` dan `Dockerfile` belum ada. Tidak ada yang tahu server BPS mendukung apa. Model DL butuh sekitar 1–2 GB disk dan 1 GB RAM. M-0 dan M-1 dijadwalkan awal November dan masih berstatus proses. Tersisa sekitar 10 minggu.
- **Perbaikan:** Tanya IPDS minggu ini: server apa, ada Docker atau tidak, berapa RAM. Pilih satu cara deploy dan hapus yang lain dari dokumen. Coba deploy versi kosong sebelum Desember.
- **Jika dibiarkan:** Masalah server baru ketahuan di minggu terakhir Januari.

### Boleh nanti

**20. Satu akun hanya untuk satu periode magang** (`docs/analysis_design.md:116`)
- **Ini apa:** `UNIQUE(user_id)` pada `intern_profiles`.
- **Masalah:** Siswa SMK yang kembali magang saat kuliah butuh email kedua, dan riwayatnya terpecah dua.
- **Perbaikan:** Biarkan. Tulis sebagai batasan yang diketahui di PRD.
- **Jika dibiarkan:** Kasus langka, cukup dicatat tangan.

---

## Audit Fitur AI: pas atau dipaksakan?

### Jawaban singkat

**Dipaksakan, dalam bentuknya sekarang.** Tetapi bisa dibuat masuk akal dengan mengubah satu hal: apa yang ditanyakan ke model.

### Mengapa sekarang dipaksakan

1. **Volumenya terlalu kecil.** PRD beralasan "Kepala BPS tidak sempat membaca ratusan paragraf". Dengan 10–40 peserta setahun, ulasannya 20–80 buah, masing-masing dua atau tiga kalimat. Itu sepuluh menit membaca, setahun sekali.
2. **Labelnya tidak memberi informasi baru.** Setiap ulasan sudah punya rating 1–5. "Positif/Netral/Negatif" adalah rating yang dibulatkan. Kode yang ada bahkan menghitungnya langsung dari rating.
3. **Belum ada ML di dalamnya.** Daftar 18 kata bukan machine learning, apalagi deep learning. Jika proyek wajib memuat ML/DL, bagian ini tidak akan lolos pemeriksaan.
4. **Layanan terpisah tanpa alasan.** Untuk daftar kata, FastAPI hanyalah 20 baris yang bisa ditulis di PHP. Layanan Python baru masuk akal jika menjalankan model yang memang hanya ada di Python.

### Keputusan membekukan fitur lain: sudah benar

| Fitur beku | Mengapa benar dibekukan |
| :--- | :--- |
| Normalisasi nama kampus/jurusan | Dropdown sudah mencegah salah ketik. Tidak ada teks bebas yang perlu dinormalkan. |
| Penyaringan CV otomatis | Tidak ada data berlabel untuk melatih. Menilai orang dengan mesin di instansi pemerintah berisiko bias dan sulit dipertanggungjawabkan. |
| Pencocokan pembimbing otomatis | Hanya ada 6 fungsi. Manusia memutuskan ini dalam sepuluh detik. |
| Ekstraksi otomatis surat PDF | Sekitar 30 surat setahun. Hasil pindai buram membuat koreksi lebih lama daripada mengetik. |

Ide lain yang saya timbang dan tolak: pencarian semantik arsip proyek (puluhan baris, pencarian kata biasa cukup), peramalan jumlah peserta (data terlalu sedikit), ringkasan oleh LLM (mengirim penilaian pegawai ke layanan luar adalah masalah privasi, dan menjalankannya lokal terlalu berat untuk server kantor).

**Kesimpulan jujur:** PRISMA pada dasarnya sistem arsip dan formulir. Tidak ada fitur AI yang benar-benar mendesak bagi BPS. Jika kewajiban ML/DL bisa ditawar, pilihan paling sederhana adalah menghapus `ai-service/` seluruhnya.

### Jika ML/DL memang wajib: satu fitur, pertanyaan yang berbeda

Tetap pada ulasan, karena hanya di situ ada teks. Tetapi jangan tanya "ulasan ini positif atau negatif?", karena rating sudah menjawabnya. Tanyakan hal yang **tidak** bisa dijawab rating:

**"Apakah isi teks ini bertentangan dengan rating yang diberikan?"**

Ini menjawab masalah nyata di PRD, yaitu rasa sungkan (temuan 11). Peserta memberi bintang 5 karena tidak enak hati, lalu menulis "tapi wifi sering mati dan arahan kadang berubah-ubah". Rata-rata rating menyembunyikan keluhan itu. Model yang membaca teks saja bisa menandainya.

Rancangannya:

1. **Model membaca teks saja.** Rating tidak boleh masuk ke model. Baris `rating >= 4 → POSITIVE` di `main.py:40` harus dihapus, karena justru menghilangkan satu-satunya informasi yang berguna.
2. **Pakai model bahasa Indonesia yang sudah dilatih (IndoBERT), bukan melatih dari nol.** Data sendiri terlalu sedikit. Ambil model sentimen Indonesia dari Hugging Face yang dilatih pada dataset publik seperti SmSA (bagian dari IndoNLU). Ini deep learning sungguhan dan berjalan di CPU untuk kalimat pendek.
3. **Keluaran utama untuk Kepala BPS: tanda "Perlu dibaca".** Muncul bila rating 4–5 tetapi teks dinilai negatif, atau sebaliknya. Dari 60 ulasan, kepala cukup membuka 5 yang ditandai.
4. **Pisahkan per kalimat.** Ulasan campuran ("bimbingan bagus, tapi wifi lambat") dipecah per kalimat lalu dinilai satu-satu. Kalimat negatif itulah yang ditampilkan sebagai kutipan. Ini menggantikan "ekstraksi kata kunci", yang pada volume sekecil ini hanya menghasilkan derau.
5. **Evaluasi adalah bagian ML yang sebenarnya.** Kumpulkan 150–300 kalimat ulasan magang (dari arsip Google Form lama, alumni, atau ditulis bersama mentor), beri label oleh dua orang. Bandingkan tiga pendekatan: daftar kata (kode sekarang), TF-IDF + Logistic Regression, dan IndoBERT. Laporkan akurasi, F1, dan confusion matrix. Perbandingan inilah yang bisa dipertahankan di depan penguji.

### Batasan yang harus ditulis di dokumen

- Dataset publik berisi ulasan aplikasi dan hotel, bukan ulasan magang. Akurasinya pada teks BPS akan lebih rendah. Itulah gunanya langkah 5.
- Bahasa campuran Banjar dan bahasa gaul akan sering salah dibaca.
- Hasilnya alat bantu baca, bukan nilai kinerja pegawai. Jangan tampilkan "skor sentimen pembimbing" sebagai peringkat.
- Label ulasan yang masih terkunci tidak boleh terlihat pihak lawan (temuan 4).

### Dampak ke arsitektur

- `ai-service/` tetap ada dan jadi sah, karena kini menjalankan model PyTorch yang tidak ada padanannya di PHP. Tutup TODO #5 di ADR-009 dengan alasan ini.
- Tetap satu endpoint. Tidak perlu folder `routers/` dan `core/` untuk satu fungsi.
- Dipanggil dari perintah terjadwal, bukan saat pengguna menekan kirim (temuan 15).
- Ganti nama kolom `ai_keywords` menjadi tempat kalimat yang ditandai. Hapus `confidence_score` palsu (0.85/0.80/0.70 yang ditulis tangan).

---

## Yang sudah benar dan tidak perlu diganti

| Keputusan | Mengapa tetap |
| :--- | :--- |
| Laravel satu aplikasi, tanpa React (ADR-007) | Cocok untuk form dan tabel, dan bisa dirawat IPDS. |
| PostgreSQL (ADR-008) | Sudah jalan. Alasan "siap pgvector dan AI" di ADR bersifat spekulatif dan sebaiknya dihapus, tetapi pilihannya sendiri tidak salah. |
| Sistem internal, akun dibuat admin (ADR-002) | Tidak bertabrakan dengan portal Maganghub dan bebas pendaftar palsu. |
| Kampus/jurusan lewat dropdown master data | Menyelesaikan masalah nama ganda tanpa AI. |
| Hak akses dicek di server lewat scope dan policy (ADR-005) | Pola yang benar. Kekurangannya di cakupan (temuan 4 dan 7), bukan di polanya. |
| ID angka biasa, login dengan email | Sederhana dan cukup. |
| Monorepo `web/`, `ai-service/`, `docs/` (ADR-010) | Wajar selama layanan Python memang ada. |
| Kunci unik `(intern_id, direction)` pada review | Mencegah kirim ganda di tingkat database. |

---

## Urutan pengerjaan yang disarankan

1. Temuan 1, 2, 6 — hapus pintu belakang. Setengah hari.
2. Temuan 8, 9 — rapikan dokumen dan putuskan Filament atau Blade. Satu hari.
3. Temuan 19 — tanya IPDS soal server. Satu percakapan.
4. Temuan 4, 5, 7, 14 — privasi dan data. Dua sampai tiga hari.
5. Bagian AI — mulai kumpulkan dan beri label kalimat ulasan sekarang, karena ini yang paling lama.
6. Sisanya.

---

**Putusan:** Fondasi sehat, tetapi belum boleh didemokan. Perbaiki dulu temuan 1 dan 2, lalu selaraskan dokumen (temuan 8).

**Ramping:** sekitar −200 baris kode (SSO, ganti akun, panel Filament), −1 dependensi (`filament/filament`; `livewire/livewire` juga bila landing page tidak memakainya), dan sebagian besar dari 36 MB aset.

**Tidak diperiksa:**
- Aplikasi dan tes tidak saya jalankan. Semua temuan berasal dari membaca kode.
- `dashboard/index.blade.php` (1.405 baris), `modals.blade.php`, `welcome.blade.php`, `login.blade.php`, dan `brand_guidelines.md` tidak dibaca penuh. Aset mana yang benar-benar dipakai belum saya petakan.
- Jumlah peserta per tahun adalah asumsi saya, bukan angka dari BPS.
- Nama model dan dataset (IndoBERT, SmSA/IndoNLU) saya sebut dari ingatan. Cek ketersediaan dan lisensinya di Hugging Face sebelum dipakai.
- Spesifikasi server BPS tidak diketahui.
