# Software Requirements Specification (SRS)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.2 (Living Document — *Diperbarui untuk Arsitektur PHP Laravel + Python FastAPI + PostgreSQL*)  
**Arsitektur Utama:** PHP Laravel 11/12 (Frontend SaaS & Core Web Backend) + Python FastAPI (AI/ML Microservice) + PostgreSQL 16 (DBeaver) + Laragon 6 / Docker  

---

## 1. Functional Requirements (FR)

Kebutuhan fungsional dikelompokkan berdasarkan modul utama sistem:

### 1.1 Halaman Publik (SaaS Landing Page), Autentikasi, & Manajemen Peran (RBAC)
* **FR-PUB-01:** Sistem harus menyediakan **Public SaaS Landing Page** berbasis **Blade + Livewire** yang dapat diakses tanpa login pada rute utama (`/`), memuat navigasi: *Beranda (Hero)*, *Tentang PRISMA (About)*, *Fitur Unggulan*, *Alur Penggunaan (How to Use: Jalur Mandiri vs Maganghub Kemnaker)*, *FAQ*, dan tombol menuju halaman Login (`/login`).
* **FR-AUTH-01:** Sistem harus menyediakan halaman autentikasi (Login/Logout) menggunakan kredensial **Email** dan *password* (tanpa *join* ke NIP/NIM untuk kesederhanaan dan performa).
* **FR-AUTH-02:** Sistem harus membedakan hak akses ke dalam 3 hirarki peran pada Dashboard berbasis **FilamentPHP**:
  1. `INTERN` (Anak Magang — 1 akun berlaku untuk 1 periode magang)
  2. `MENTOR` (Admin / Pembimbing BPS)
  3. `SUPER_ADMIN` (Kepala BPS)
* **FR-AUTH-03:** Sistem harus membatasi pembuatan akun `INTERN` dan `MENTOR` hanya oleh pengguna berlevel `MENTOR` (Admin Pengelola) atau `SUPER_ADMIN` (tidak ada registrasi publik bebas).

### 1.2 Manajemen Biodata, Riwayat, & Pengelompokan Magang
* **FR-DATA-01:** Sistem harus dapat menyimpan, menampilkan, mengubah, dan menghapus (CRUD) data peserta magang secara manual yang mencakup: Nama Lengkap, NIM/NISN, Asal Universitas/Institusi, Jurusan/Program Studi, Jalur Masuk (`Kampus Mandiri` atau `Maganghub Kemnaker`), Tanggal Mulai, Tanggal Selesai, Lama Magang (terhitung otomatis dalam hari/bulan), Mentor Pembimbing, dan Judul/Deskripsi Proyek Magang.
* **FR-DATA-02:** Sistem harus menyediakan fitur pengelompokan (*grouping*) dan penyaringan (*filtering*) daftar peserta berdasarkan **Universitas**, **Jurusan**, **Tahun/Periode**, **Jalur Masuk**, dan **Mentor Pembimbing**.
* **FR-DATA-03 (Perhitungan Kuota Irisan Tanggal):** Sistem harus menghitung kapasitas tampung magang yang terpakai pada rentang tanggal $[A, B]$ sebagai jumlah peserta dengan `status IN ('PENDING', 'ACTIVE')` yang jadwalnya beririsan (`start_date <= B AND end_date >= A`).
* **FR-DATA-04 (Penyelesaian Magang Berdasarkan Jadwal & Surat):** Status magang peserta berubah menjadi `COMPLETED` ketika masa magang telah selesai sesuai jadwal (`end_date`) dan terikat pada data/ID surat pengajuan (`letter_id`) serta kelengkapan administrasi terkait.

### 1.3 Manajemen Arsip Surat & Projek
* **FR-ARCH-01:** Sistem harus mengizinkan Admin (`MENTOR`) mengunggah file **Surat Pengajuan/Pengantar Magang** (format PDF) dan mengaitkannya dengan satu atau lebih peserta magang dalam satu pengajuan (data peserta diinput manual tanpa wajib ekstraksi otomatis dari PDF).
* **FR-ARCH-02:** Sistem harus menyimpan metadata surat (Nomor Surat, Tanggal Surat, Asal Instansi, File Path) agar mudah dicari kembali sebagai arsip digital.
* **FR-ARCH-03:** Sistem harus mengizinkan `INTERN` maupun `MENTOR` mendokumentasikan **Proyek Akhir Magang** (Judul Projek, Deskripsi Singkat, Tautan Repositori/Hasil, atau File Laporan).

### 1.4 Sistem Evaluasi & Blind Review Dua Arah (*Two-Way Blind Review*)
* **FR-REV-01:** Sistem harus menyediakan formulir penilaian terstruktur dari `MENTOR` kepada `INTERN` bimbingannya (mencakup skor rubrik kuantitatif: kedisiplinan, inisiatif, kualitas hasil proyek, serta ulasan teks).
* **FR-REV-02:** Sistem harus menyediakan formulir penilaian/umpan balik dari `INTERN` kepada `MENTOR` pembimbingnya (mencakup rating kualitas pembimbingan, kejelasan arahan, fasilitas pendukung, serta ulasan teks).
* **FR-REV-03 (Isolasi Privasi Mentor):** Pengguna dengan peran `MENTOR` **hanya boleh** melihat dan mengelola *review* dua arah yang melibatkan dirinya dan anak magang bimbingannya sendiri. Sistem wajib menolak akses `MENTOR` terhadap *review* milik mentor lain.
* **FR-REV-04 (Blind Review ala Airbnb/Upwork):** Baik `INTERN` maupun `MENTOR` **hanya boleh membaca isi penilaian dari pasangannya setelah kedua belah pihak sama-sama mengirimkan review (`both_submitted`)**. Sebelum kedua pihak mengisi, isi *review* lawan bicara disembunyikan untuk mencegah bias balas dendam (*retaliation bias*).
* **FR-REV-05 (Visibilitas Kepala BPS):** Pengguna dengan peran `SUPER_ADMIN` harus dapat melihat seluruh rekaman *review* dua arah dari semua mentor dan semua anak magang kapan saja tanpa batasan *blind review*.
* **FR-REV-06 (Anti Double-Submit & 1 Akun 1 Periode):** Sistem wajib mencegah duplikasi *review* saat tombol diklik berkali-kali melalui validasi *idempotency* dan aturan database `UNIQUE (intern_id, direction)`.

### 1.5 Layanan Cerdas AI / Data Science *(OPSIONAL / MENUNGGU PERSETUJUAN)*
> **Catatan Status (Deferred / Optional):** Seluruh fitur ekstraksi PDF otomatis dan AI/ML di bawah ini berstatus **Opsional (Tahap Lanjut)**. Sistem utama PRISMA berjalan 100% menggunakan input manual dan master data PostgreSQL. Implementasi modul ini memerlukan pertimbangan dan persetujuan lebih lanjut agar tidak terjadi *over-engineering*.
* **FR-AI-01 (Smart Entity Normalization — Opsional):** Mendeteksi kemiripan teks (*fuzzy matching*) terhadap tabel master di PostgreSQL (tanpa file JSON terpisah).
* **FR-AI-02 (Resume/CV Screening & Mentor Recommendation — Opsional):** Mengekstrak teks dari CV (PDF) dan menghitung skor rekomendasi penempatan.
* **FR-AI-03 (Review Sentiment & Summary Analytics — Opsional):** Mengklasifikasikan sentimen (`Positif`, `Netral`, `Negatif`) pada ulasan teks.

---

## 2. Non-Functional Requirements (NFR)

| Kategori | ID | Spesifikasi Kebutuhan |
| :--- | :--- | :--- |
| **Performance** | **NFR-PERF-01** | Waktu respons halaman web (*page load* & operasi CRUD standar) tidak boleh melebihi **2 detik** pada jaringan lokal (LAN) kantor BPS. |
| **Performance** | **NFR-PERF-02** | Waktu pemrosesan *endpoint* AI (ekstraksi PDF CV & perhitungan skor rekomendasi) tidak boleh melebihi **5–8 detik** per dokumen pada eksekusi CPU. |
| **Reliability** | **NFR-REL-01** | Apabila *microservice* AI (FastAPI) sedang tidak aktif/*down*, aplikasi utama (**PHP Laravel**) **harus tetap berjalan normal** (*graceful degradation*) sehingga staf tetap bisa menginput data secara manual. |
| **Usability** | **NFR-USA-01** | Antarmuka pengguna (UI) harus responsif (nyaman diakses melalui PC Desktop maupun Laptop/Tablet pimpinan) dan menggunakan bahasa Indonesia yang jelas sesuai terminologi BPS. |
| **Maintainability** | **NFR-MNT-01** | Sistem dikembangkan menggunakan **PHP Laravel** (standar ekosistem web di lingkungan BPS) dengan lingkungan lokal **Laragon 6 + PostgreSQL (DBeaver)**, serta dilengkapi konfigurasi **Docker Compose** agar mudah di-*deploy* dan dipelihara secara berkelanjutan oleh tim IPDS BPS Kabupaten Banjar setelah masa magang berakhir. |

---

## 3. Data Requirements

### 3.1 Entitas Data Utama
1. **`users`**: Menyimpan kredensial dan role (`id`, `name`, `email`, `password_hash`, `role`, `created_at`).
2. **`institutions` & `majors` (Master Data Baku)**: Menyimpan daftar standar nama Universitas/Sekolah dan Jurusan beserta daftar *alias*/singkatan anomalinya untuk referensi normalisasi AI.
3. **`intern_profiles`**: Menyimpan detail anak magang (`user_id`, `nim`, `institution_id`, `major_id`, `admission_track` [MANDIRI/MAGANGHUB], `start_date`, `end_date`, `mentor_id`, `project_title`, `project_url`, `status`).
4. **`internship_letters` (Arsip Surat)**: Menyimpan dokumen surat (`id`, `letter_number`, `sender_institution_id`, `file_path`, `upload_date`, relasi ke peserta).
5. **`reviews` (Evaluasi Dua Arah)**: Menyimpan evaluasi (`id`, `intern_id`, `mentor_id`, `reviewer_role` [INTERN/MENTOR], `rating_score`, `rubric_json`, `comment_text`, `sentiment_label`, `created_at`).

### 3.2 Format, Validasi, & Batas Dataset
* **Format Dokumen Arsip & CV:** Wajib berformat `.pdf` dengan ukuran maksimal **5 MB** per file.
* **Format Impor Massal (Opsional):** Mendukung `.xlsx` atau `.csv` untuk impor data peserta dari Maganghub Kemnaker.
* **Validasi Tanggal:** `end_date` wajib lebih besar dari `start_date`.
* **Validasi Entitas:** Nama universitas dan jurusan tidak disimpan sebagai *free-text* liar tanpa melalui proses pencocokan ke tabel *Master Data* (`institutions` & `majors`).

---

## 4. Interface & Integration Requirements

### 4.1 User Interface (UI)
* Dibangun menggunakan **PHP Laravel 11/12** dengan pemisahan UI yang tegas:
  * **Public SaaS Landing Page:** Menggunakan **Blade + Livewire 3 + Tailwind CSS**.
  * **Dashboard Internal Multi-Role (`SUPER_ADMIN`, `MENTOR`, `INTERN`):** Menggunakan **FilamentPHP v3** mengacu pada `docs/brand_guidelines.md`.
* Menyediakan **1 Public Marketing View** dan **3 Protected Dashboard Views** sesuai role:
  1. **Public SaaS Landing View (Tanpa Login):** Halaman informasi modern bergaya SaaS dengan menu *About*, *Features*, *How to Use* (panduan visual alur magang di BPS Kabupaten Banjar), dan *FAQ*.
  2. **Executive View (Kepala BPS):** Grafik analitik interaktif (Chart.js / ApexCharts), tabel rekapitulasi per kampus/jurusan, dan panel *monitoring* seluruh *review* dua arah.
  3. **Workspace View (Mentor/Admin):** Tabel manajemen peserta, form unggah surat, panel *AI Resume Screening*, dan form evaluasi bimbingan.
  4. **Portal View (Anak Magang):** Kartu profil, form dokumentasi projek, dan form *review* mentor.

### 4.2 API & Internal Microservice Integration
* **Komunikasi Laravel $\leftrightarrow$ PostgreSQL:** Menggunakan **Laravel Eloquent ORM & Query Builder** melalui driver `pdo_pgsql` (dikelola dan diinspeksi menggunakan **DBeaver** pada saat pengembangan).
* **Komunikasi Laravel $\leftrightarrow$ FastAPI (AI Service):** Menggunakan `Illuminate\Support\Facades\Http` (HTTP REST Client bawaan Laravel dengan `JSON` / `Multipart-Form-Data` untuk unggah PDF):
  * `POST /api/v1/normalize-entity` $\rightarrow$ Menerima teks input kampus/jurusan mentah, mengembalikan entitas standar beserta skor kemiripannya (*confidence score*).
  * `POST /api/v1/screen-resume` $\rightarrow$ Menerima file PDF CV, mengembalikan hasil ekstraksi *skill*, skor kecocokan, dan rekomendasi bidang/mentor.
  * `POST /api/v1/analyze-review` $\rightarrow$ Menerima teks ulasan, mengembalikan label sentimen dan kata kunci utama.

---

## 5. Security & Privacy Requirements

* **SEC-01 (Strict Row-Level Privacy on Reviews):** Pengecekan hak akses pembacaan data *review* **wajib dilakukan di sisi Server melalui Laravel Policies (`ReviewPolicy`) & Eloquent Query Scopes**, bukan sekadar disembunyikan di tampilan Blade/UI. Query database untuk role `MENTOR` wajib menyertakan klausa filter `WHERE mentor_id = current_mentor_profile_id`.
* **SEC-02 (Password, CSRF, & Session Security):** Kata sandi wajib di-*hash* menggunakan algoritma bawaan Laravel (`Bcrypt` atau `Argon2`). Seluruh form wajib dilindungi *CSRF Protection* (`@csrf`), *Rate Limiting* login aktif, dan sesi dikelola menggunakan *Encrypted HTTP-Only Session Cookie* Laravel.
* **SEC-03 (Protected Document Storage):** File PDF surat pengantar dan CV wajib disimpan di dalam *private disk* Laravel (`storage/app/private/pdfs/`), **bukan** di folder `public/` yang bisa diakses sembarangan lewat URL langsung tanpa autentikasi. Pengunduhan file wajib melewati *Protected Controller Route* (`Storage::disk('private')->download(...)`) yang memverifikasi sesi dan *Policy* pengguna.
* **SEC-04 (Internal Service Isolation):** Port milik PostgreSQL dan FastAPI hanya diekspos di dalam jaringan lokal/internal (`docker network` atau `127.0.0.1` pada server BPS), sehingga dari luar hanya port aplikasi web utama (**Laravel**) yang dapat diakses oleh pengguna.

---

## 6. Acceptance & Traceability Matrix

Tabel berikut memetakan bagaimana setiap kebutuhan utama diverifikasi saat pengujian bersama mentor BPS (*User Acceptance Testing / UAT*):

| ID Requirement | Fitur Terkait (PRD) | Kriteria Penerimaan (Acceptance Criteria) | Metode Verifikasi |
| :--- | :--- | :--- | :--- |
| **FR-DATA-01 & FR-ARCH-01** | F-01, F-02 | Admin berhasil menginput biodata peserta, NIM, lama magang, projek, dan mengunggah PDF surat pengajuan, serta data tampil di daftar riwayat. | *Demo & Functional Testing* |
| **FR-DATA-02 & FR-AI-01** | F-03 | Saat diuji dengan input nama kampus yang berbeda penulisan (misal: *"ULM"* dan *"Universitas Lambung Mangkurat"*), sistem mendeteksi kemiripan dan mengelompokkannya ke dalam 1 grup universitas yang sama. | *Data Input Test* |
| **FR-REV-01 s.d. FR-REV-06** | F-05 | 1. Anak magang & Mentor A bisa saling memberi dan melihat *review*.<br>2. Mentor B login dan **terbukti tidak bisa** melihat *review* Mentor A.<br>3. Kepala BPS login dan **terbukti bisa** melihat *review* Mentor A dan Mentor B. | *Role-Based Security Testing* |
| **FR-AI-02** | F-04 | Saat diunggah sampel CV PDF pendaftar Maganghub, sistem menampilkan ringkasan keahlian dan rekomendasi penempatan dalam waktu `< 8 detik`. | *Integration Testing* |
| **NFR-REL-01** | MVP | Saat container FastAPI dimatikan paksa, Admin tetap bisa menyimpan biodata dan surat secara manual tanpa terjadi *crash* pada web. | *Fault Tolerance Test* |
