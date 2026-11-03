# Product Requirements Document (PRD)
**Nama Produk:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.0 (Living Document — *Subject to Iterative Feedback*)  
**Status:** Draft Awal  

---

## 1. Product Context

### 1.1 Background
Badan Pusat Statistik (BPS) Kabupaten Banjar secara rutin menerima mahasiswa dan siswa magang sebagai bagian dari fungsi layanan publik dan pembinaan kompetensi statistik/teknologi di daerah. Peserta magang berasal dari dua jalur utama:
1. **Jalur Mandiri (Program Kampus/Sekolah):** Pengajuan langsung melalui surat pengantar institusi pendidikan yang penerimaannya didasarkan pada ketersediaan kapasitas/kuota ruangan dan pembimbing.
2. **Jalur Maganghub Kemnaker:** Program magang terstruktur yang melibatkan proses seleksi berkas (*resume/CV*) serta wawancara (*interview*).

Seiring bertambahnya jumlah peserta dari berbagai periode, BPS Kabupaten Banjar membutuhkan sistem terpusat untuk mengelola siklus hidup (*lifecycle*) data magang secara tertib, terstruktur, dan cerdas.

### 1.2 Problem Statement
Berdasarkan hasil observasi dan diskusi dengan pembimbing lapangan di BPS Kabupaten Banjar, terdapat beberapa permasalahan utama dalam pengelolaan program magang saat ini:
1. **Fragmentasi Riwayat & Arsip Surat-Menyurat:** Data peserta magang (biodata, NIM, periode magang, hasil proyek) serta dokumen administratif (surat pengantar kampus, surat balasan, sertifikat) belum terintegrasi dalam satu repositori khusus, sehingga sulit dilacak kembali di masa mendatang.
2. **Anomali Data saat Entri & Pengelompokan (*Grouping*):** Penulisan nama universitas dan jurusan sering kali tidak standar (misal: *"ULM"*, *"Univ. Lambung Mangkurat"*, *"TI"*, *"Teknik Informatika"*), sehingga menyulitkan staf saat harus mengelompokkan dan merekapitulasi data berdasarkan asal institusi maupun program studi.
3. **Beban Seleksi & Penempatan Mentor:** Pada jalur yang membutuhkan seleksi (seperti Maganghub Kemnaker) maupun pembagian pembimbing lapangan, belum ada alat bantu berbasis data untuk mencocokkan profil keahlian peserta dengan beban kuota mentor dan bidang kerja (Fungsi IPDS, Sosial, Produksi, Distribusi, Neraca, Umum).
4. **Ketiadaan Kanal Evaluasi Dua Arah yang Berprivasi:** Belum tersedia mekanisme evaluasi timbal balik (*two-way review*) yang terjaga privasinya antara anak magang dan mentor pembimbingnya, yang sekaligus dapat dipantau secara menyeluruh oleh Kepala BPS.

---

## 2. Goals & Success Criteria

### 2.1 Product Goals
* **Sentralisasi Administrasi & Arsip Magang:** Membangun satu *source of truth* untuk seluruh riwayat peserta magang, dokumen surat-menyurat, dan repositori proyek akhir magang di BPS Kabupaten Banjar.
* **Standarisasi Data Otomatis (Zero-Anomaly Grouping):** Menghilangkan duplikasi/anomali penulisan nama universitas dan jurusan menggunakan pendekatan *Data Science / Natural Language Processing (NLP)*.
* **Otomasi Seleksi & Rekomendasi Penempatan:** Membantu staf/mentor menyaring berkas (khusus jalur seleksi) dan merekomendasikan penempatan mentor berdasarkan kesesuaian *skill* serta kapasitas kuota.
* **Transparansi Evaluasi Berjenjang:** Menyediakan sistem *review* dua arah dengan kontrol akses berbasis peran (*Role-Based Access Control*) yang ketat.

### 2.2 Success Criteria (Metrics)
| Metrik Keberhasilan | Target Ukuran |
| :--- | :--- |
| **Akurasi Pengelompokan Kampus & Jurusan** | 100% data peserta terpetakan ke entitas Universitas & Jurusan yang baku tanpa duplikasi nama akibat salah ketik (*typo*/singkatan). |
| **Efisiensi Entri & Pencarian Arsip** | Waktu pencarian riwayat peserta dan surat pengantar/balasan berkurang hingga `< 30 detik` per pencarian. |
| **Kelengkapan Evaluasi Akhir Magang** | Minimal 90% peserta magang dan mentor menyelesaikan *review* dua arah sebelum surat selesai magang/sertifikat diterbitkan. |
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
| **User (Anak Magang)** | • Melengkapi dan memperbarui biodata diri (NIM, kampus, jurusan, periode magang).<br>• Mengunggah dokumentasi/tautan **Proyek Magang** yang dikerjakan.<br>• Mengunduh dokumen resmi (misal: surat balasan/sertifikat).<br>• Memberikan *review* (penilaian & ulasan) kepada Mentor pembimbingnya sendiri.<br>• Melihat *review*/umpan balik yang diberikan oleh Mentor pembimbingnya sendiri. |
| **Admin (Mentor BPS)** | • Menginput/mengimpor data peserta magang (Jalur Kampus maupun Jalur Maganghub Kemnaker) dan mengunggah arsip **Surat Pengantar Magang**.<br>• Menggunakan fitur AI/ML untuk ekstraksi dokumen, penyaringan *resume* (jalur Maganghub), dan rekomendasi penempatan.<br>• Melihat daftar peserta yang dikelompokkan berdasarkan Universitas dan Jurusan.<br>• Memberikan *review*/penilaian kinerja kepada **anak magang bimbingannya sendiri**.<br>• Melihat *review* yang diberikan oleh **anak magang bimbingannya sendiri** *(tidak dapat melihat review milik mentor lain)*. |
| **Super Admin (Kepala BPS)** | • Melihat *Executive Dashboard* (tren jumlah peserta, sebaran universitas/jurusan, kapasitas kuota kantor).<br>• Memantau **seluruh *review* dua arah** dari semua pasangan Anak Magang dan Mentor tanpa terkecuali.<br>• Melihat ringkasan analitik/sentimen evaluasi pelaksanaan magang di BPS Kabupaten Banjar.<br>• Mengelola hak akses akun Admin/Mentor. |

---

## 4. Scope & Non-Goals

Agar pengerjaan proyek tetap terfokus dan selesai tepat waktu sebelum masa magang berakhir (29 Januari), batasan ruang lingkup ditetapkan sebagai berikut:

### 4.1 In-Scope (Apa yang Dikerjakan)
* **Sistem Manajemen Internal:** Pengelolaan data riwayat peserta magang aktif maupun alumni (biodata, NIM, durasi/lama magang, jalur masuk, dan proyek akhir).
* **Manajemen Arsip Surat Magang:** Penyimpanan file PDF surat pengajuan/pengantar magang dan dokumen terkait.
* **Pengelompokan & Normalisasi Cerdas:** Fitur pengelompokan otomatis berdasarkan Universitas dan Jurusan dengan pembersihan anomali teks.
* **Modul Evaluasi 360-Derajat Berprivasi:** Sistem *review* dua arah antara Anak Magang $\leftrightarrow$ Mentor dengan isolasi privasi antar-mentor serta akses penuh bagi Kepala BPS.
* **Modul AI Pendukung Keputusan:** *Resume screening/scoring* untuk seleksi berkas (Maganghub) & rekomendasi pencocokan bidang/mentor, serta ringkasan sentimen *review*.

### 4.2 Non-Goals / Out-of-Scope (Apa yang TIDAK Dikerjakan)
* **Bukan Portal Pendaftaran Publik Terbuka:** Sistem ini **bukan** website lowongan magang tempat masyarakat umum mendaftar secara bebas dari luar (pendaftaran awal tetap melalui mekanisme surat kampus atau portal resmi Maganghub Kemnaker). Akun anak magang dibuat/didistribusikan setelah mereka terdaftar di BPS.
* **Bukan Sistem Presensi/Absensi Harian Biometrik:** Tidak menggantikan mesin *fingerprint* atau aplikasi presensi harian internal pegawai BPS.
* **Bukan Sistem Penggajian/Keuangan:** Tidak mengelola pencairan uang saku (jika ada dari Kemnaker).
* **Bukan Generator Infografis Publikasi BPS:** Masalah publikasi infografis statistik umum BPS berada di luar ruang lingkup PRISMA.

---

## 5. Product Features

| ID | Nama Fitur | Deskripsi Capability |
| :--- | :--- | :--- |
| **F-01** | **Manajemen Biodata & Riwayat Peserta** | Pencatatan lengkap profil peserta (Nama, NIM/NISN, Universitas, Jurusan, Jalur Masuk: Mandiri/Maganghub, Tanggal Mulai & Selesai, Durasi, Status Aktif/Selesai). |
| **F-02** | **Repositori Arsip Surat & Proyek** | Penyimpanan terpusat untuk PDF Surat Pengajuan Magang dari kampus serta pendataan judul/deskripsi/tautan Proyek Magang yang dihasilkan peserta. |
| **F-03** | **Smart Grouping & Normalisasi Entitas (AI/DS)** | Pengelompokan peserta berdasarkan Universitas dan Jurusan yang dilengkapi *pipeline Fuzzy Matching / NLP Normalization* untuk mencegah anomali penulisan nama kampus/jurusan saat *entry* data. |
| **F-04** | **Dual-Track Screening & Mentor Matching (AI/DS)** | Fitur bantu seleksi berkas (*CV/Resume parsing & scoring*) khusus pendaftar jalur Maganghub Kemnaker serta rekomendasi penempatan Mentor/Fungsi BPS berdasarkan kecocokan keahlian dan sisa kuota kapasitas. |
| **F-05** | **Private Two-Way Review System** | Evaluasi dua arah (Mentor menilai Anak Magang, Anak Magang menilai Mentor) dengan matriks visibilitas ketat: terisolasi per pasangan bimbingan, namun terbuka penuh bagi Kepala BPS. |
| **F-06** | **Executive Dashboard & Review Analytics** | Visualisasi rekapitulasi jumlah magang per kampus/jurusan, kapasitas tampung saat ini, serta ringkasan sentimen ulasan magang untuk Kepala BPS. |

---

## 6. Minimum Viable Product (MVP)

Untuk rilis iterasi pertama (MVP) yang wajib siap diujicobakan bersama mentor BPS:
1. **Autentikasi & Hirarki 3 Role:** Login dan pembagian hak akses untuk `Anak Magang`, `Admin (Mentor)`, dan `Super Admin (Kepala BPS)`.
2. **CRUD Data Peserta, Proyek, & Upload Surat Pengajuan:** Fungsionalitas penuh untuk mencatat biodata, NIM, lama magang, proyek, dan mengunggah file PDF surat pengajuan.
3. **Pengelompokan Universitas & Jurusan + Normalisasi Dasar:** Tampilan direktori/statistik yang mengelompokkan peserta berdasarkan kampus dan jurusan dengan validasi anti-anomali.
4. **Sistem Review Dua Arah Berprivasi:** Form penilaian dan ulasan timbal balik dengan aturan privasi (*mentor tidak bisa melihat review mentor lain; Kepala BPS bisa melihat semua*).
5. **Satu Fitur Core AI/ML Terintegrasi:** Minimal satu *endpoint* layanan AI di FastAPI berjalan penuh pada MVP (prioritas: *Smart Entity Normalization + Resume/Skill Scorer*).

---

## 7. Constraints, Assumptions & Risks

### 7.1 Constraints (Batasan)
* **Batas Waktu (*Timeline*):** Pengembangan, pengujian, dan *deployment* harus selesai sebelum masa magang berakhir pada **29 Januari**.
* **Sumber Daya Pengembang:** Dikerjakan oleh 1 orang *Software / AI Engineer* (peserta magang) sehingga arsitektur harus *modular* dan mudah dipelihara (*maintainable*).
* **Infrastruktur Server:** Aplikasi akan di-*deploy* pada server internal BPS Kabupaten Banjar (menggunakan kontainerisasi Docker).

### 7.2 Assumptions (Asumsi)
* Staf/Mentor BPS bersedia memberikan *feedback* berkala setiap 1–2 minggu sekali (*Agile Sprint Review*) untuk menyempurnakan detail form dan kriteria evaluasi.
* Server BPS Kabupaten Banjar mendukung eksekusi *Docker Compose* (untuk menjalankan Next.js, FastAPI, dan PostgreSQL).

### 7.3 Risks & Mitigation (Risiko & Mitigasi)
| Risiko | Dampak | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Kebutuhan (*Requirement*) berubah di tengah jalan** | Tinggi | Menerapkan iterasi *Agile* dengan prototipe mingguan agar perubahan terdeteksi sejak dini. |
| **Format surat/CV yang diunggah sangat beragam atau berupa hasil *scan* buram** | Sedang | Menyediakan *fallback* (cadangan) form konfirmasi manual di UI setelah AI melakukan ekstraksi awal, sehingga Admin tetap bisa mengoreksi sebelum disimpan. |
| **Keterbatasan spesifikasi server kantor untuk model AI berukuran besar** | Sedang | Menggunakan model *lightweight* (seperti *TF-IDF*, *RapidFuzz*, atau *Sentence-Transformers* ringan Berbasis CPU) di FastAPI yang tidak membutuhkan GPU khusus. |
