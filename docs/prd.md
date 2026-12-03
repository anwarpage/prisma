# Product Requirements Document (PRD)
**Nama Produk:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.3 (Living Document — *Pemisahan Fitur AI Dibekukan, Alur Entri Berkas Manual MVP, & Penetapan Sentimen Analisis*)  
**Status:** Disetujui untuk Eksekusi  

---

## 1. Product Context

### 1.1 Background
Badan Pusat Statistik (BPS) Kabupaten Banjar secara rutin menerima mahasiswa dan siswa magang sebagai bagian dari fungsi layanan publik dan pembinaan kompetensi statistik/teknologi di daerah. Peserta magang berasal dari dua jalur utama:
1. **Jalur Mandiri (Program Kampus/Sekolah):** Pengajuan langsung melalui surat pengantar institusi pendidikan yang penerimaannya didasarkan pada ketersediaan kapasitas/kuota ruangan dan pembimbing.
2. **Jalur Maganghub Kemnaker:** Program magang terstruktur yang melibatkan proses seleksi berkas (*resume/CV*) serta wawancara (*interview*).

Seiring bertambahnya jumlah peserta dari berbagai periode, BPS Kabupaten Banjar membutuhkan sistem terpusat untuk mengelola siklus hidup (*lifecycle*) data magang secara tertib, terstruktur, dan cerdas.

### 1.2 Problem Statement & Mengapa Cara Konvensional (WhatsApp / Excel / Folder Manual) Gagal?
Berdasarkan hasil observasi dan diskusi dengan pembimbing lapangan di BPS Kabupaten Banjar, terdapat 4 permasalahan utama yang tidak bisa diselesaikan hanya dengan menggunakan aplikasi percakapan (WhatsApp) atau pencatatan *spreadsheet* manual:

1. **Fragmentasi Riwayat & Hilangnya Jejak Arsip Surat-Menyurat:**
   * **Masalah:** Data peserta magang (biodata, NIM, lama magang, hasil proyek) serta dokumen administratif (surat pengantar kampus, surat balasan, sertifikat) tercecer di *chat* WhatsApp staf atau folder lokal komputer yang berbeda-beda. Saat pegawai mutasi atau berganti tahun, riwayat siapa yang pernah magang dan surat aslinya sulit dilacak kembali.
2. **Anomali Data saat Entri & Pengelompokan (*Grouping*) Institusi:**
   * **Masalah:** Penulisan nama universitas dan jurusan pada pencatatan manual sering kali tidak standar (misal: *"ULM"*, *"Univ. Lambung Mangkurat"*, *"TI"*, *"Teknik Informatika"*). Akibatnya, fungsi `Group By` atau rekapitulasi kerja sama per kampus/jurusan menjadi rusak dan menghasilkan duplikasi data kotor.
3. **Beban Seleksi Berkas & Penempatan Mentor yang Subjektif:**
   * **Masalah:** Pada jalur yang membutuhkan seleksi (seperti Maganghub Kemnaker) maupun pembagian pembimbing lapangan, belum ada alat bantu berbasis data untuk mencocokkan profil keahlian peserta dengan beban kuota mentor dan bidang kerja (Fungsi IPDS, Sosial, Produksi, Distribusi, Neraca, Umum).
4. **Keterbatasan Evaluasi via WhatsApp Pribadi (Bias Psikologis, Tidak Terstruktur, & *Blind Spot* Pimpinan):**
   * **Masalah:** Menyampaikan evaluasi akhir magang hanya melalui *chat* WhatsApp pribadi antara anak magang dan mentor menimbulkan 4 kelemahan fatal bagi instansi:
     1. *Hilangnya Tata Kelola Institusional (Zero Visibility bagi Kepala BPS):* Kepala BPS (Super Admin) sama sekali tidak bisa memantau kualitas pembimbingan di kantornya karena percakapan terkunci di HP pribadi masing-masing pegawai.
     2. *Bias Sungkan & Ketidakjujuran (Psychological Barrier):* Anak magang cenderung sungkan memberikan kritik/masukan jujur jika harus mengirim pesan WhatsApp langsung ke nomor pribadi mentornya. Formulir terstruktur dengan rubrik resmi dan opsi umpan balik terstandar memberikan ruang yang jauh lebih profesional dan objektif.
     3. *Tidak Bisa Diukur & Dianalisis (Unquantifiable):* Obrolan WhatsApp tidak memiliki skor rubrik terstandar (kedisiplinan, kualitas proyek, komunikasi) dan tidak bisa diolah secara statistik dari tahun ke tahun.
     4. *Rawan Tenggelam & Terhapus:* Riwayat evaluasi di WhatsApp mudah tertumpuk *chat* harian atau hilang saat ganti perangkat, sehingga BPS tidak punya rekam jejak (*track record*) apakah seorang alumni magang berkinerja baik atau buruk.

---

## 2. Goals & Success Criteria

### 2.1 Product Goals
* **Sentralisasi Administrasi & Arsip Magang:** Membangun satu *source of truth* untuk seluruh riwayat peserta magang, dokumen surat-menyurat/CV, dan repositori proyek akhir magang di BPS Kabupaten Banjar.
* **Standarisasi Pengelompokan Data (Master Data Kampus & Jurusan):** Mencegah duplikasi/anomali data peserta dengan master data universitas dan jurusan terpusat di database PostgreSQL.
* **Tata Kelola Evaluasi Berjenjang & Terukur:** Menggantikan umpan balik informal (WhatsApp) menjadi sistem *review* dua arah berbasis rubrik dengan kontrol akses berbasis peran (*Role-Based Access Control*) yang ketat.
* **Analitik Cerdas Evaluasi Layanan (AI Sentiment Analysis):** Menganalisis sentimen ulasan timbal balik secara otomatis untuk memberikan wawasan mutu pembimbingan magang kepada pimpinan BPS.

### 2.2 Success Criteria (Metrics)
| Metrik Keberhasilan | Target Ukuran |
| :--- | :--- |
| **Akurasi Pengelompokan Kampus & Jurusan** | 100% data peserta terpetakan ke entitas Universitas & Jurusan yang baku tanpa duplikasi nama akibat salah ketik (*typo*/singkatan). |
| **Efisiensi Entri & Pencarian Arsip** | Waktu pencarian riwayat peserta dan surat pengantar/balasan berkurang hingga `< 30 detik` per pencarian. |
| **Kelengkapan Evaluasi Akhir Magang** | Minimal 90% peserta magang dan mentor menyelesaikan *review* dua arah terstruktur sebelum surat selesai magang/sertifikat diterbitkan. |
| **Adopsi Sistem Internal** | Digunakan secara aktif oleh Staf Pengelola/Mentor dan Kepala BPS Kabupaten Banjar pada periode berjalan. |

---

## 3. Users & Use Cases

Sistem PRISMA menerapkan hirarki pengguna (*Role Hierarchy*) sebanyak 3 tingkatan utama:

### 3.1 Hirarki Pengguna (User Roles)
1. **User (Anak Magang):** Mahasiswa/siswa yang sedang atau telah melaksanakan magang di BPS Kabupaten Banjar.
2. **Admin (Mentor / Staf Pembimbing BPS):** Pegawai BPS yang ditunjuk sebagai pembimbing lapangan atau pengelola administrasi magang.
3. **Super Admin (Kepala BPS):** Pimpinan tertinggi di BPS Kabupaten Banjar yang memiliki hak akses pemantauan menyeluruh (*executive oversight*).

### 3.2 Core Use Cases per Role
| Role | Use Cases Utama |
| :--- | :--- |
| **User (Anak Magang)** | • Melengkapi dan memperbarui biodata diri (NIM, kampus, jurusan, periode magang).<br>• Mengunggah dokumentasi/tautan **Proyek Magang** yang dikerjakan.<br>• Mengunduh dokumen resmi (misal: surat balasan/sertifikat).<br>• Memberikan *review* terstruktur (penilaian rubrik & ulasan) kepada Mentor pembimbingnya sendiri.<br>• Melihat *review*/umpan balik resmi yang diberikan oleh Mentor pembimbingnya sendiri. |
| **Admin (Mentor BPS)** | • Menginput data peserta magang secara manual (Jalur Kampus maupun Jalur Maganghub Kemnaker) dan mengunggah arsip **Surat Pengantar Magang / Berkas CV**.<br>• Memilih master institusi/jurusan dan menetapkan mentor pembimbing secara manual.<br>• Melihat daftar peserta yang dikelompokkan berdasarkan Universitas dan Jurusan.<br>• Memberikan *review*/penilaian kinerja kepada **anak magang bimbingannya sendiri**.<br>• Melihat *review* yang diberikan oleh **anak magang bimbingannya sendiri** *(tidak dapat melihat review milik mentor lain)*. |
| **Super Admin (Kepala BPS)** | • Melihat *Executive Dashboard* (tren jumlah peserta, sebaran universitas/jurusan, kapasitas kuota kantor).<br>• Memantau **seluruh *review* dua arah** dari semua pasangan Anak Magang dan Mentor tanpa terkecuali.<br>• Melihat ringkasan analitik/sentimen evaluasi pelaksanaan magang di BPS Kabupaten Banjar.<br>• Mengelola hak akses akun Admin/Mentor. |

---

## 4. Scope & Non-Goals

Agar pengerjaan proyek tetap terfokus dan selesai tepat waktu sebelum masa magang berakhir (29 Januari), batasan ruang lingkup ditetapkan sebagai berikut:

### 4.1 In-Scope (Apa yang Dikerjakan pada MVP)
* **Public SaaS-Style Landing Page:** Halaman depan publik (tanpa login) yang menyajikan informasi **About PRISMA**, **Fitur Unggulan**, **Panduan Alur Magang (*How to Use* untuk Jalur Mandiri & Maganghub Kemnaker)**, serta **FAQ** sebelum masuk ke halaman Login.
* **Sistem Manajemen Internal (Manual CRUD):** Pengelolaan data riwayat peserta magang aktif maupun alumni (biodata, NIM, durasi/lama magang, jalur masuk, dan proyek akhir) yang diisi secara manual oleh Admin/Mentor melalui form terstruktur.
* **Manajemen Arsip Berkas Magang:** Penyimpanan file PDF surat pengajuan/pengantar magang dan berkas CV pendaftar sebagai arsip terpusat (tanpa ekstraksi data otomatis).
* **Pengelompokan Kampus & Jurusan Terpusat:** Pengelompokan peserta berdasarkan master data Universitas dan Jurusan baku di database PostgreSQL melalui *dropdown* pilihan terstandar.
* **Modul Evaluasi Dua Arah Berprivasi (Blind Review):** Sistem *review* dua arah antara Anak Magang $\leftrightarrow$ Mentor dengan isolasi privasi antar-mentor serta akses penuh bagi Kepala BPS.
* **Fitur AI/ML Utama yang Dieksekusi (Review Sentiment Analytics):** Layanan Python FastAPI untuk menganalisis sentimen ulasan timbal balik (`Positif`, `Netral`, `Negatif`) dan ekstraksi kata kunci evaluasi untuk Executive Dashboard.

### 4.2 Non-Goals / Out-of-Scope (Apa yang TIDAK Dikerjakan pada MVP)
* **Ekstraksi Otomatis Dokumen PDF (Surat & CV):** Sistem TIDAK melakukan pengisian data otomatis (*auto-fill*) dari dokumen PDF yang diunggah. Seluruh data diisi manual oleh staf/mentor.
* **AI Smart Entity Normalization (Fuzzy Matching Kampus/Jurusan):** DITUNDA / DIBEKUKAN. Standardisasi dilakukan langsung melalui pemilihan master data yang sudah ada di database.
* **AI Resume Screening & Auto Mentor Matching:** DITUNDA / DIBEKUKAN. Penyeleksian berkas dan penetapan mentor dilakukan secara manual oleh Admin/Mentor.
* **Bukan Portal Pendaftaran Akun Publik Bebas:** Akun anak magang dibuat oleh Admin/Mentor setelah berkas diverifikasi secara manual.
* **Bukan Sistem Presensi/Absensi Harian Biometrik:** Tidak menggantikan mesin *fingerprint* atau presensi internal harian BPS.
* **Bukan Sistem Penggajian/Keuangan:** Tidak mengelola uang saku atau honorarium.
* **Bukan Generator Infografis Publikasi BPS:** Masalah infografis statistik umum BPS di luar lingkup PRISMA.

---

## 5. Product Features & Justifikasi Kritis ("Mengapa Fitur Ini Harus Ada?")

Bagian ini menjawab pertanyaan kritis (*Devil's Advocate*) mengapa setiap fitur di PRISMA mutlak dibutuhkan dibandingkan cara manual (Excel, Google Form, atau WhatsApp).

### 5.1 Fitur Utama MVP (Wajib Dieksekusi)

| ID | Nama Fitur | Deskripsi Capability | Mengapa Fitur Ini Harus Ada? (Counter-Argument Solusi Manual) |
| :--- | :--- | :--- | :--- |
| **F-01** | **Manajemen Biodata, Kuota, & Riwayat Peserta (Input Manual)** | Pencatatan lengkap profil peserta (Nama, NIM, Kampus, Jurusan, Jalur Masuk, Tanggal Mulai & Selesai, Durasi, Status Aktif/Selesai) secara manual via form Filament, serta kalkulasi sisa kuota aktif berdasarkan irisan rentang tanggal (`start_date <= B AND end_date >= A` untuk status `PENDING`/`ACTIVE`). Status `COMPLETED` ditentukan otomatis/sesuai jadwal berakhirnya masa magang pada surat pengajuan. | **Kenapa tidak pakai Excel saja?**<br>Excel pasif dan tidak bisa menghitung kuota *real-time* berdasarkan irisan tanggal aktif (`start_date` s.d. `end_date`) per mentor/ruangan secara otomatis, serta tidak terhubung langsung dengan hak akses login peserta dan arsip PDF. |
| **F-02** | **Repositori Arsip Berkas (Surat & CV) & Portofolio Proyek** | Penyimpanan terpusat untuk berkas PDF Surat Pengajuan Magang dan CV pelamar (arsip dokumen aman tanpa auto-extract), serta pendataan judul, deskripsi, dan tautan Proyek Magang yang dihasilkan peserta. | **Kenapa tidak simpan di Google Drive / Folder PC?**<br>Di Google Drive, file surat terpisah dari metadata peserta dan hasil proyeknya. Di PRISMA, Biodata + File Berkas + Proyek terikat dalam 1 relasi data utuh. |
| **F-03** | **Grouping Kampus & Jurusan (Master Data Terpusat PostgreSQL)** | Pengelompokan peserta berdasarkan master Universitas dan Jurusan baku melalui *dropdown selection* di database PostgreSQL. Mencegah anomali ketikan langsung saat entri data tanpa ketergantungan model NLP di awal. | **Kenapa pakai Master Data Terpusat?**<br>Menjaga konsistensi pengelompokan kampus dan jurusan di database utama secara deterministik, cepat, dan anti-salah ketik tanpa butuh komputasi rumit. |
| **F-04** | **Private Two-Way Blind Review System (Evaluasi 2 Arah)** | Evaluasi dua arah (Mentor menilai Anak Magang, Anak Magang menilai Mentor) dengan sistem **Blind Review** (isi *review* pasangan baru terbuka setelah kedua belah pihak sama-sama mengirimkan penilaian) dan terbuka penuh bagi Kepala BPS. | **Kenapa pakai sistem Blind Review & bukan WhatsApp?**<br>1. **WhatsApp tidak terlihat oleh Kepala BPS.**<br>2. **Mencegah Bias Balas Dendam (*Retaliation Bias*):** Peserta dan mentor tidak bisa saling mengintip nilai sebelum mengisi.<br>3. **Anti-Spam:** Dibatasi 1 *review* per arah per periode magang (`UNIQUE(intern_id, direction)`).<br>4. **Rekapitulasi Kuantitatif:** Skor rubrik terstandar untuk evaluasi tahunan layanan publik BPS. |
| **F-05** | **Review Sentiment Analytics (Satu-satunya Fitur AI/ML yang Dieksekusi)** | Layanan Python FastAPI yang menganalisis sentimen teks ulasan timbal balik (`Positif`, `Netral`, `Negatif`) dan mengekstrak *keywords* sentimen secara otomatis saat *review* dikirimkan. | **Kenapa butuh Sentiment Analysis AI?**<br>Kepala BPS tidak sempat membaca ratusan paragraf ulasan satu per satu. AI merangkum polaritas kepuasan magang secara obyektif dan memetakan kata kunci keluhan/apresiasi secara langsung di dashboard. |
| **F-06** | **Executive Dashboard & Review Analytics** | Visualisasi rekapitulasi jumlah magang per kampus/jurusan, kapasitas tampung saat ini, serta ringkasan grafik agregat sentimen ulasan magang untuk pimpinan BPS. | **Kenapa Kepala BPS butuh Dashboard khusus?**<br>Pimpinan memerlukan ringkasan eksekutif (*bird's-eye view*) untuk mengambil kebijakan penerimaan kerja sama kampus dan mengevaluasi kualitas bimbingan pegawai. |
| **F-07** | **Public SaaS Landing Page & Panduan Alur Magang** | Halaman muka publik modern dengan menu *Hero, About, Features, How to Use (Alur Jalur Mandiri vs Maganghub)*, *Role Preview*, dan *FAQ* sebelum pengguna masuk ke portal Login. | **Kenapa tidak langsung halaman form Login kosong saja?**<br>Memberikan transparansi alur birokrasi magang di BPS Kabupaten Banjar kepada publik dan peserta baru, sekaligus mengangkat citra profesional instansi. |

---

### 5.2 Fitur Ditunda / Dibekukan

> [!CAUTION]
> ### PERINGATAN KERAS UNTUK SEMUA AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> Fitur-fitur dalam tabel di bawah ini **DIBEKUKAN / DILARANG DIKERJAKAN** pada fase MVP.  
> 1. **Dilarang membuat pipeline ekstraksi otomatis dokumen (PDF parser/OCR/auto-fill)** untuk form pengajuan maupun CV. Admin/Mentor menginput data secara **MANUAL** via UI Filament.  
> 2. **Dilarang membuat AI Smart Entity Normalization** untuk nama kampus/jurusan. Cukup gunakan relasi master data baku di PostgreSQL dengan input *select/dropdown*.  
> 3. **Dilarang membuat algoritma AI Resume Screening & Auto Mentor Matching**. Penempatan mentor dan seleksi peserta dilakukan secara manual oleh Admin/Mentor.  
> 4. **SATU-SATUNYA fitur AI/Data Science yang boleh dikerjakan di FastAPI hanyalah Sentiment Analysis untuk review dua arah (F-05).**

| ID | Nama Fitur yang Ditunda | Deskripsi yang Dibekukan | Alasan Penundaan & Status |
| :--- | :--- | :--- | :--- |
| **HOLD-01** | **Smart Entity Normalization (AI Fuzzy Normalization Kampus & Jurusan)** | Ekstraksi teks otomatis dari surat/input bebas lalu mencocokkan kemiripan (*fuzzy matching* via RapidFuzz/NLP) ke master kampus/jurusan. | **STATUS: JANGAN DIEKSEKUSI.** Rentan kesalahan parsing dan menambah kompleksitas yang tidak perlu pada MVP. Solusi MVP cukup dropdown master data di PostgreSQL. |
| **HOLD-02** | **Dual-Track Screening & Mentor Matching (AI/DS CV Parsing & Recommendation)** | Ekstraksi teks CV pelamar (PyMuPDF), pembobotan kata kunci TF-IDF/Cosine Similarity, dan rekomendasi penempatan mentor secara otomatis oleh FastAPI. | **STATUS: JANGAN DIEKSEKUSI.** Format CV sangat bervariasi dan seleksi berkas magang di kantor BPS cukup dilakukan secara manual oleh staf pembimbing. |

---

## 6. Minimum Viable Product (MVP)

Untuk rilis iterasi pertama (MVP) yang wajib siap diujicobakan bersama mentor BPS:
1. **Public SaaS Landing Page (Blade + Livewire) & Autentikasi 3 Role (Login via Email):** Halaman depan informatif (*About, How to Use, Features*) menggunakan Blade + Livewire, sedangkan Dashboard Admin/Internal menggunakan **FilamentPHP** untuk `Anak Magang`, `Admin (Mentor)`, dan `Super Admin (Kepala BPS)`.
2. **CRUD Manual Data Peserta, Proyek, & Upload Berkas (Surat & CV):** Fungsionalitas penuh untuk mencatat biodata secara **MANUAL** melalui form (tanpa ekstraksi PDF otomatis), menghitung kuota berdasarkan irisan jadwal aktif, dan mengunggah berkas PDF surat pengajuan serta CV sebagai arsip.
3. **Pengelompokan Universitas & Jurusan via Master Data Baku:** Tampilan direktori/statistik yang mengelompokkan peserta berdasarkan tabel master data kampus dan jurusan baku di PostgreSQL (dipilih manual via *dropdown*).
4. **Sistem Blind Review Dua Arah Berprivasi:** Form penilaian dan ulasan timbal balik (1 akun = 1 periode magang, anti *double-submit* dengan `UNIQUE(intern_id, direction)`), di mana hasil *review* pasangan baru terbuka setelah kedua pihak sama-sama mengisi (*Blind Review* ala Airbnb/Upwork), dan Kepala BPS bisa melihat semua.
5. **SATU-SATUNYA Fitur AI/ML yang Dieksekusi:** *Microservice* Python FastAPI khusus untuk **Review Sentiment Analytics (F-05)** yang mengklasifikasikan polaritas sentimen ulasan teks dan mengekstrak *keywords* untuk visualisasi di Executive Dashboard.
6. **FITUR AI YANG DILARANG DIEKSEKUSI:** Seluruh komponen ekstraksi otomatis PDF, *Smart Entity Normalization AI*, dan *AI Resume Screening / Mentor Matching* **TIDAK BOLEH** dibuat kodenya pada iterasi ini.

---

## 7. Constraints, Assumptions & Risks

### 7.1 Constraints (Batasan)
* **Batas Waktu (*Timeline*):** Pengembangan, pengujian, dan *deployment* harus selesai sebelum masa magang berakhir pada **29 Januari**.
* **Sumber Daya Pengembang:** Dikerjakan secara berpasangan (*Pair Engineering*) oleh 2 mahasiswa magang (`M. Kaspul Anwar` & `Achmad Fauzil Adhiem`) sehingga arsitektur dibuat *modular* antara Backend/AI (Laravel Core & Python FastAPI) dan Frontend/UI (Laravel Blade, Livewire/Filament, & Tailwind CSS).
* **Infrastruktur Pengembangan & Server:** Pengembangan lokal menggunakan **PHP & Composer Standalone + PostgreSQL + DBeaver** (agar ringan di perangkat pengembang), sedangkan *deployment* ke server internal BPS Kabupaten Banjar mendukung kontainerisasi **Docker Compose** maupun instalasi *native* PHP/PostgreSQL.

### 7.2 Assumptions (Asumsi)
* Staf/Mentor BPS bersedia memberikan *feedback* berkala setiap 1–2 minggu sekali (*Agile Sprint Review*) untuk menyempurnakan detail form dan kriteria evaluasi.
* Server BPS Kabupaten Banjar mendukung eksekusi *Docker Compose* atau lingkungan standar PHP 8.2+ & PostgreSQL (untuk menjalankan aplikasi web Laravel, *microservice* Python FastAPI, dan basis data PostgreSQL).

### 7.3 Risks & Mitigation (Risiko & Mitigasi)
| Risiko | Dampak | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Kebutuhan (*Requirement*) berubah di tengah jalan** | Tinggi | Menerapkan iterasi *Agile* dengan prototipe mingguan agar perubahan terdeteksi sejak dini. |
| **Format surat/CV yang diunggah sangat beragam atau berupa hasil *scan* buram** | Sedang | Menyediakan *fallback* (cadangan) form konfirmasi manual di UI setelah AI melakukan ekstraksi awal, sehingga Admin tetap bisa mengoreksi sebelum disimpan. |
| **Keterbatasan spesifikasi server kantor untuk model AI berukuran besar** | Sedang | Menggunakan model *lightweight* (seperti *TF-IDF*, *RapidFuzz*, atau *Sentence-Transformers* ringan berbasis CPU) di FastAPI yang tidak membutuhkan GPU khusus. |
