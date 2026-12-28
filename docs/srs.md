# Software Requirements Specification (SRS)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 2.0 (Living Document — *Penyelarasan RBAC 5 Peran + Dual-Hat Pembimbing, Master Divisi Dinamis, Siklus Hidup Akun, & Zero-Trust Blind Review*)  
**Arsitektur Utama:** PHP 8.4+ / Laravel 12 (Blade + Tailwind CSS 4 + Alpine.js + Vite 7) + PostgreSQL 16 + Python FastAPI (AI Sentiment Roadmap)  

---

## 1. Functional Requirements (FR)

Kebutuhan fungsional dikelompokkan berdasarkan modul utama sistem:

### 1.1 Halaman Publik (SaaS Landing Page), Autentikasi, & Manajemen Peran (RBAC 5 Peran + Lifecycle)
* **FR-PUB-01:** Sistem harus menyediakan **Public SaaS Landing Page** berbasis **Blade + Tailwind CSS** yang dapat diakses tanpa login pada rute utama (`/`), `/tentang`, `/fitur`, dan `/panduan` (alias `/docs`), memuat informasi layanan, panduan 5 peran, alur Jalur Mandiri vs Maganghub Kemnaker, FAQ, dan tombol menuju Login (`/login`) atau Dashboard.
* **FR-AUTH-01:** Sistem harus menyediakan halaman autentikasi (Login/Logout) menggunakan kredensial **Email** organik (dengan kesiapan kolom `sso_id` untuk integrasi SSO BPS di masa depan) dan *password*, mencatat waktu login terakhir (`last_login_at`), serta memblokir akun berstatus `is_active = false`.
* **FR-AUTH-02:** Sistem harus membedakan hak akses ke dalam **5 peran berbasis *Separation of Duties*** pada Dashboard Internal (`PrismaAuthorization` & `UserManagementPolicy`):
  1. `SUPER_ADMIN` (Pengelola Sistem / Admin TI — Prakom): Tata kelola akun struktural, rotasi jabatan, *Audit Log*, *fallback* operasional, dan opsional **Dual-Hat Pembimbing** (`is_mentor_active`).
  2. `KEPALA_BPS` (Kepala BPS — Pimpinan): **Murni *Read-Only Oversight*** lintas kantor dan **visibilitas eksklusif *Blind Review* tersegel**; dilarang melakukan mutasi operasional maupun merangkap pembimbing.
  3. `ADMIN` (Admin Administrasi — Bagian Umum): Operasional harian magang (peserta, pembimbing, divisi dinamis, kuota global, aspek penilaian standar, arsip surat, akun `MENTOR`/`INTERN`) dan opsional **Dual-Hat Pembimbing**.
  4. `MENTOR` (Pembimbing BPS): Pembimbing lapangan murni yang terisolasi hanya pada peserta bimbingannya sendiri.
  5. `INTERN` (Peserta Magang — 1 akun untuk 1 periode magang; otomatis *Read-Only* sebagai Alumni setelah `end_date`).
* **FR-AUTH-03 (Hirarki Manajemen Akun & Siklus Hidup):**
  * Tidak ada registrasi publik bebas. Pembuatan dan pengelolaan akun `INTERN` dan `MENTOR` hanya boleh dilakukan oleh `ADMIN` atau `SUPER_ADMIN`.
  * Pembuatan, rotasi jabatan, penonaktifan, dan penghapusan akun struktural (`KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`) **hanya** boleh dilakukan oleh `SUPER_ADMIN`, dengan proteksi **Last Super Admin Guard** (minimal 1 `SUPER_ADMIN` aktif wajib tersisa) dan *Break-Glass CLI* (`php artisan prisma:grant-superadmin`).
  * **Offboarding Non-Destruktif:** Pegawai mutasi/pensiun dinonaktifkan (`is_active = false`, mencatat `deactivated_at`, `deactivated_by`, `deactivation_reason`, dan mencabut seluruh sesi aktif). Penonaktifan pembimbing ditolak selama masih memiliki peserta bimbingan aktif.
  * **Smart Hard Delete:** Penghapusan permanen akun hanya diizinkan jika akun belum pernah login (`last_login_at IS NULL`) **dan** tidak memiliki satu pun rekam relasi (logbook, proyek, evaluasi, feedback, riwayat bimbingan, surat, maupun log aktivitas/audit).
  * Seluruh aksi tata kelola akun dan divisi wajib tercatat di tabel **`governance_audit_logs`**.

### 1.2 Manajemen Biodata, Riwayat, & Pengelompokan Magang
* **FR-DATA-01:** Sistem harus dapat menyimpan, menampilkan, mengubah, dan menghapus (CRUD) data peserta magang secara manual yang mencakup: Nama Lengkap, NIM/NISN, Asal Universitas/Institusi, Jurusan/Program Studi, Jalur Masuk (`Kampus Mandiri` atau `Maganghub Kemnaker`), Tanggal Mulai, Tanggal Selesai, Lama Magang (terhitung otomatis dalam hari/bulan), Mentor Pembimbing, dan Judul/Deskripsi Proyek Magang.
* **FR-DATA-02:** Sistem harus menyediakan fitur pengelompokan (*grouping*) dan penyaringan (*filtering*) daftar peserta berdasarkan **Universitas**, **Jurusan**, **Tahun/Periode**, **Jalur Masuk**, dan **Mentor Pembimbing**.
* **FR-DATA-03 (Perhitungan Kuota Irisan Tanggal):** Sistem harus menghitung kapasitas tampung magang yang terpakai pada rentang tanggal $[A, B]$ sebagai jumlah peserta dengan `status IN ('PENDING', 'ACTIVE')` yang jadwalnya beririsan (`start_date <= B AND end_date >= A`).
* **FR-DATA-04 (Penyelesaian Magang Berdasarkan Jadwal & Surat):** Status magang peserta berubah menjadi `COMPLETED` ketika masa magang telah selesai sesuai jadwal (`end_date`) dan terikat pada data/ID surat pengajuan (`letter_id`) serta kelengkapan administrasi terkait.

* **FR-DATA-05 (Master Divisi Dinamis):** `ADMIN` dan `SUPER_ADMIN` harus dapat menambah, mengubah nama/kode, menonaktifkan/mengaktifkan, dan menghapus (jika belum dipakai pembimbing) daftar divisi penempatan magang pada tabel `divisions`. Jabatan Fungsional PNS (`position`) tidak wajib diisi pada profil pembimbing.

### 1.3 Manajemen Arsip Surat & Projek
* **FR-ARCH-01:** Sistem harus mengizinkan `ADMIN` (dan `SUPER_ADMIN` sebagai *fallback*) mengunggah file **Surat Pengajuan/Pengantar Magang** (format PDF) dan mengaitkannya dengan satu atau lebih peserta magang (data peserta diinput manual tanpa ekstraksi otomatis dari PDF). `KEPALA_BPS` memiliki akses *read-only* (preview/unduh).
* **FR-ARCH-02:** Sistem harus menyimpan metadata surat (Nomor Surat, Tanggal Surat, Asal Instansi, File Path) agar mudah dicari kembali sebagai arsip digital.
* **FR-ARCH-03:** Sistem harus mengizinkan `INTERN` (aktif, Jalur Mandiri) mendokumentasikan **Proyek Akhir Magang & Milestone** (Judul Projek, Deskripsi Singkat, Tautan Repositori/Hasil, atau File Laporan), serta pembimbing terkait meninjau dan menyetujuinya.

### 1.4 Sistem Evaluasi Bulanan & Zero-Trust Blind Review
* **FR-REV-01:** Sistem harus menyediakan formulir **Evaluasi Bulanan** terstruktur dari pembimbing (`MENTOR` atau Dual-Hat `ADMIN`/`SUPER_ADMIN`) kepada `INTERN` bimbingannya berdasarkan 8 aspek standar global (dikelola `ADMIN`/`SUPER_ADMIN`) dan hingga 5 aspek kurikulum pribadi milik pembimbing.
* **FR-REV-02:** Sistem harus menyediakan formulir **Umpan Balik Akhir / Blind Review (`MentorFeedback`)** dari `INTERN` kepada pembimbingnya (skor rubrik + ulasan teks), dengan batas 1 umpan balik per peserta.
* **FR-REV-03 (Isolasi Privasi Pembimbing):** Pembimbing murni (`MENTOR`) **hanya boleh** melihat dan mengelola evaluasi bulanan peserta bimbingannya sendiri serta membaca umpan balik peserta terhadap dirinya setelah peserta selesai (*unsealed*). Sistem wajib menolak akses lintas pembimbing (`403 Forbidden`).
* **FR-REV-04 (Zero-Trust Blind Review Sealing):** Umpan balik peserta kepada pembimbing (`MentorFeedback`) **tersegel selama masa magang berjalan** dan **tidak dapat dilihat oleh `MENTOR`, `ADMIN`, maupun `SUPER_ADMIN`**. Setelah peserta menyelesaikan masa magang (*unsealed*), umpan balik hanya terbuka bagi pembimbing yang dinilai (termasuk Dual-Hat yang bersangkutan) dan `KEPALA_BPS`; `ADMIN` atau `SUPER_ADMIN` lain tetap diblokir total, termasuk pada aliran `ActivityLog`.
* **FR-REV-05 (Visibilitas Eksklusif Kepala BPS):** Pengguna dengan peran `KEPALA_BPS` adalah **satu-satunya peran** yang dapat membaca seluruh *Blind Review* (baik yang masih tersegel maupun sudah terbuka) dari seluruh pasangan peserta–pembimbing secara *read-only*.
* **FR-REV-06 (Anti Double-Submit & 1 Akun 1 Periode):** Sistem wajib mencegah duplikasi *review* melalui validasi *idempotency* dan aturan keunikan database.

### 1.5 Layanan Cerdas AI / Data Science

> [!CAUTION]
> ### PERINGATAN KERAS UNTUK AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> Fitur ekstraksi PDF otomatis (surat & CV), *Smart Entity Normalization*, dan *Resume Screening / Auto Mentor Matching* **DIBEKUKAN / DILARANG DIKERJAKAN** pada MVP. Input biodata, pemilihan institusi/jurusan, dan penugasan mentor dilakukan manual 100%.  
> **SATU-SATUNYA fitur AI/Data Science yang dieksekusi pada iterasi ini adalah Analisis Sentimen Ulasan Dua Arah (FR-AI-01).**

* **FR-AI-01 (Review Sentiment & Keyword Analytics — FITUR AI AKTIF):** Mengklasifikasikan sentimen (`Positif`, `Netral`, `Negatif`) pada ulasan teks evaluasi dua arah dan mengekstrak kata kunci kepuasan/keluhan menggunakan layanan Python FastAPI untuk visualisasi di dasbor eksekutif pimpinan.
* **FR-AI-HOLD-01 (Smart Entity Normalization — DIBEKUKAN / JANGAN DIEKSEKUSI):** *Fuzzy matching* teks kampus/jurusan dibekukan; sistem menggunakan *dropdown* master data baku di PostgreSQL.
* **FR-AI-HOLD-02 (Resume Screening & Mentor Recommendation — DIBEKUKAN / JANGAN DIEKSEKUSI):** Ekstraksi teks CV dan rekomendasi penempatan dibekukan; seleksi dan penempatan mentor dilakukan secara manual.

---

## 2. Non-Functional Requirements (NFR)

| Kategori | ID | Spesifikasi Kebutuhan |
| :--- | :--- | :--- |
| **Performance** | **NFR-PERF-01** | Waktu respons halaman web (*page load* & operasi CRUD standar) tidak boleh melebihi **2 detik** pada jaringan lokal (LAN) kantor BPS. |
| **Performance** | **NFR-PERF-02** | Waktu pemrosesan *endpoint* AI (ekstraksi PDF CV & perhitungan skor rekomendasi) tidak boleh melebihi **5–8 detik** per dokumen pada eksekusi CPU. |
| **Reliability** | **NFR-REL-01** | Apabila *microservice* AI (FastAPI) sedang tidak aktif/*down*, aplikasi utama (**PHP Laravel**) **harus tetap berjalan normal** (*graceful degradation*) sehingga staf tetap bisa menginput data secara manual. |
| **Usability** | **NFR-USA-01** | Antarmuka pengguna (UI) harus responsif (nyaman diakses melalui PC Desktop maupun Laptop/Tablet pimpinan) dan menggunakan bahasa Indonesia yang jelas sesuai terminologi BPS. |
| **Maintainability** | **NFR-MNT-01** | Sistem dikembangkan menggunakan **PHP Laravel** (standar ekosistem web di lingkungan BPS) dengan lingkungan lokal **PHP & Composer Standalone + PostgreSQL (DBeaver)**, serta dilengkapi konfigurasi **Docker Compose** agar mudah di-*deploy* dan dipelihara secara berkelanjutan oleh tim IPDS BPS Kabupaten Banjar setelah masa magang berakhir. |

---

## 3. Data Requirements

### 3.1 Entitas Data Utama
1. **`users`**: Menyimpan kredensial, peran 5 tingkat, Dual-Hat, dan jejak siklus hidup (`id`, `name`, `email`, `sso_id`, `password`, `role` [`SUPER_ADMIN`/`KEPALA_BPS`/`ADMIN`/`MENTOR`/`INTERN`], `is_active`, `is_mentor_active`, `last_login_at`, `deactivated_at`, `deactivated_by`, `deactivation_reason`, `created_at`).
2. **`divisions` (Master Divisi Dinamis)**: Menyimpan daftar divisi penempatan magang yang dapat dikelola secara dinamis (`id`, `code`, `name`, `description`, `is_active`, `sort_order`).
3. **`mentor_profiles`**: Profil pembimbing BPS untuk `MENTOR` maupun Dual-Hat `ADMIN`/`SUPER_ADMIN` (`id`, `user_id`, `nip`, `division_id`, `bps_division`, `max_quota`, `expertise_tags`).
4. **`institutions` & `majors` (Master Data Baku)**: Menyimpan daftar standar nama Universitas/Sekolah dan Jurusan beserta *alias*-nya.
5. **`intern_profiles`, `daily_logbooks`, `intern_projects`, `project_milestones`**: Menyimpan detail peserta (`user_id`, `nim_nisn`, `institution_id`, `major_id`, `admission_track`, `start_date`, `end_date`, `mentor_id`, `status`), logbook harian, serta proyek akhir & *milestone*.
6. **`internship_letters` (Arsip Surat)**: Menyimpan dokumen surat resmi (`id`, `letter_number`, `institution_id`, `file_path`, `letter_date`, relasi ke peserta).
7. **`monthly_evaluations`, `evaluation_aspects`, `mentor_feedbacks`**: Menyimpan aspek penilaian global & kurikulum, evaluasi bulanan pembimbing $\rightarrow$ peserta, serta *Blind Review* peserta $\rightarrow$ pembimbing.
8. **`governance_audit_logs` & `activity_logs`**: Menyimpan jejak audit permanen atas mutasi akun/peran/divisi dan log aktivitas operasional (dengan isolasi *Blind Review*).

### 3.2 Format, Validasi, & Batas Dataset
* **Format Dokumen Arsip & CV:** Wajib berformat `.pdf` dengan ukuran maksimal **5 MB** per file.
* **Format Impor Massal (Opsional):** Mendukung `.xlsx` atau `.csv` untuk impor data peserta dari Maganghub Kemnaker.
* **Validasi Tanggal:** `end_date` wajib lebih besar dari `start_date`.
* **Validasi Entitas:** Nama universitas dan jurusan tidak disimpan sebagai *free-text* liar tanpa melalui proses pencocokan ke tabel *Master Data* (`institutions` & `majors`).

---

## 4. Interface & Integration Requirements

### 4.1 User Interface (UI)
* Dibangun menggunakan **PHP 8.4+ / Laravel 12 + Blade + Tailwind CSS 4 + Alpine.js 3 + Vite 7** mengacu pada `docs/brand_guidelines.md`.
* Menyediakan **1 Public Marketing View** dan **5 Protected Role Views** (dengan toggle `Semua Kantor` / `Bimbingan Saya` bagi `ADMIN` & `SUPER_ADMIN` yang berstatus Dual-Hat):
  1. **Public SaaS Landing View (Tanpa Login):** Halaman informasi modern (`/`, `/tentang`, `/fitur`, `/panduan`) yang menjelaskan alur Jalur Mandiri vs Maganghub Kemnaker, 5 peran, kuota, dan FAQ.
  2. **System Governance View (`SUPER_ADMIN` — Admin TI / Prakom):** Ringkasan kantor, manajemen akun lintas 5 peran (termasuk rotasi `KEPALA_BPS`/`ADMIN`), *Governance Audit Log*, pengaturan global, dan *fallback* operasional.
  3. **Executive Oversight View (`KEPALA_BPS` — Pimpinan):** Dasbor murni *Read-Only*, sebaran kampus/jurusan, kuota kantor, pemantauan seluruh logbook/proyek/evaluasi, dan akses eksklusif *Blind Review* tersegel.
  4. **Operations View (`ADMIN` — Bagian Administrasi):** Pengelolaan peserta, pembimbing, Master Divisi Dinamis, kuota kantor global, aspek penilaian standar, brankas arsip surat PDF, dan akun `MENTOR`/`INTERN`.
  5. **Mentor Workspace View (`MENTOR` — Pembimbing BPS):** Fokus pada bimbingan pribadi (verifikasi logbook, tinjauan proyek, evaluasi bulanan, aspek kurikulum pribadi).
  6. **Intern Portal View (`INTERN` — Peserta Magang):** Profil & progres magang, logbook harian, proyek akhir, unduhan berkas pribadi, dan *Blind Review* mentor (otomatis *Read-Only* saat Alumni).

### 4.2 API & Internal Microservice Integration
* **Komunikasi Laravel $\leftrightarrow$ PostgreSQL:** Menggunakan **Laravel Eloquent ORM & Query Builder** melalui driver `pdo_pgsql` (dikelola dan diinspeksi menggunakan **DBeaver** pada saat pengembangan).
* **Komunikasi Laravel $\leftrightarrow$ FastAPI (AI Service):** Menggunakan `Illuminate\Support\Facades\Http::timeout(5)` (HTTP REST Client bawaan Laravel):
  * `POST /api/v1/analyze-review` $\rightarrow$ Menerima teks ulasan dan rating, mengembalikan label sentimen (`POSITIF`/`NETRAL`/`NEGATIF`) dan kata kunci utama.
  * *(Catatan: Endpoint `/api/v1/normalize-entity` dan `/api/v1/screen-resume` dibekukan/dilarang dieksekusi pada MVP).*

---

## 5. Security & Privacy Requirements

* **SEC-01 (Centralized Gates, Policies & Zero-Trust Blind Review):** Seluruh otorisasi wajib ditegakkan di sisi Server melalui `PrismaAuthorization` (6 Gates) + `UserManagementPolicy`, serta Eloquent Query Scopes (`MentorFeedback::scopeAccessibleTo`, `MonthlyEvaluation::scopeAccessibleTo`, `DailyLogbook::scopeVisibleTo`, `ActivityLog::scopeVisibleTo`). `KEPALA_BPS` ditolak `403` pada seluruh rute mutasi operasional, dan `ADMIN`/`SUPER_ADMIN` diblokir total dari *Blind Review* milik pembimbing lain.
* **SEC-02 (Account Lifecycle, Session Revocation & Break-Glass):** Kata sandi di-*hash* dengan `Bcrypt`/`Argon2`, login dilindungi *Rate Limiting* dan *CSRF Protection*, akun nonaktif langsung ditolak dan sesinya dicabut (*session revocation*), `SUPER_ADMIN` aktif terakhir dilindungi dari *self-demote/deactivate/delete*, dan pemulihan darurat hanya dapat dilakukan lewat CLI server (`php artisan prisma:grant-superadmin`).
* **SEC-03 (Protected Document Storage):** File PDF surat pengantar dan CV wajib disimpan di dalam *private disk* Laravel (`storage/app/private/`), **bukan** di folder `public/`. Pengunduhan file wajib melewati *Protected Controller Route* yang memverifikasi sesi dan otorisasi pengguna.
* **SEC-04 (Internal Service Isolation):** Port milik PostgreSQL dan FastAPI hanya diekspos di dalam jaringan lokal/internal (`docker network` atau `127.0.0.1` pada server BPS), sehingga dari luar hanya port aplikasi web utama (**Laravel**) yang dapat diakses oleh pengguna.

---

## 6. Acceptance & Traceability Matrix

Tabel berikut memetakan bagaimana setiap kebutuhan utama diverifikasi melalui *automated test suite* PHPUnit (`RoleHierarchyAndLifecycleTest`, `PrismaDashboardAndRbacTest`, `InternWorkflowTest`, dll.) dan pengujian bersama pihak BPS (*User Acceptance Testing / UAT*):

| ID Requirement | Fitur Terkait (PRD) | Kriteria Penerimaan (Acceptance Criteria) | Metode Verifikasi |
| :--- | :--- | :--- | :--- |
| **FR-AUTH-02 & FR-AUTH-03** | F-06 | 1. `KEPALA_BPS` dapat membaca seluruh halaman kantor namun menerima `403` pada seluruh aksi mutasi.<br>2. `ADMIN` dapat mengelola `MENTOR`/`INTERN` & divisi, tetapi ditolak mengelola `KEPALA_BPS`/`ADMIN`/`SUPER_ADMIN`.<br>3. `SUPER_ADMIN` dapat merotasi `KEPALA_BPS`, tercatat di `governance_audit_logs`, dan terlindungi *Last Super Admin Guard*.<br>4. *Smart Hard Delete* sukses pada akun kosong dan ditolak pada akun yang sudah login/memiliki relasi. | *PHPUnit Feature Tests & UAT* |
| **FR-DATA-01 s.d. FR-DATA-05** | F-01, F-02, F-03 | `ADMIN`/`SUPER_ADMIN` berhasil mengelola Master Divisi Dinamis, menginput biodata peserta, memilih kampus/jurusan baku, menghitung kuota irisan tanggal, dan mengunggah PDF surat ke *private storage*. | *Functional & Feature Tests* |
| **FR-REV-01 s.d. FR-REV-06** | F-04 | 1. Pembimbing hanya dapat melihat/menilai bimbingannya sendiri (Mentor B ditolak mengakses data Mentor A).<br>2. Umpan balik peserta aktif (`MentorFeedback`) tersegel bagi Mentor, `ADMIN`, dan `SUPER_ADMIN`, serta terbuka **eksklusif** bagi `KEPALA_BPS`.<br>3. Setelah selesai/alumni, umpan balik terbuka untuk pembimbing yang dinilai dan `KEPALA_BPS`, tetap terblokir untuk `ADMIN` lain. | *Role-Based Security Testing (PHPUnit)* |
| **FR-AI-01 & NFR-REL-01** | F-05 | Saat layanan FastAPI diaktifkan, ulasan dianalisis sentimennya (`< 2 detik`); saat FastAPI tidak aktif, aplikasi utama Laravel tetap berjalan normal (*graceful degradation*). | *Integration & Fault Tolerance Test* |
