# Architecture Decision Records (ADR)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.4 (Living Document — *Penambahan ADR-011: Arsitektur RBAC 5 Peran, Dual-Hat Pembimbing, Master Divisi Dinamis, & Siklus Hidup Akun Production BPS*)  

Dokumen ini mencatat keputusan-keputusan arsitektur dan produk paling krusial (*key decisions*) dalam pengembangan sistem **PRISMA**. Setiap catatan menjelaskan konteks masalah, opsi yang dipertimbangkan, keputusan yang diambil, serta konsekuensinya.

---

## Ringkasan Keputusan (ADR Index)

| ID | Judul Keputusan | Status | Tanggal |
| :--- | :--- | :--- | :--- |
| **ADR-001** | Pivot Produk dari *Auto-EDA* (AMATI) ke Sistem Manajemen Magang Cerdas (PRISMA) | Accepted | November 2026 |
| **ADR-002** | Batasan Sistem sebagai Manajemen Internal (*Non-Public Registration Portal*) | Accepted | November 2026 |
| **ADR-003** | Arsitektur Hibrida: PHP Laravel (Fullstack Web) + Python FastAPI (AI/DS Microservice) | Accepted (Updated) | November 2026 |
| **ADR-004** | Pemilihan Algoritma *Lightweight NLP/ML* Berbasis CPU dibanding *Heavy LLM* | Accepted | November 2026 |
| **ADR-005** | Isolasi Privasi *Review* Dua Arah di Level Server (*Laravel Policies & Eloquent Scopes*) | Accepted (Updated) | November 2026 |
| **ADR-006** | Strategi Infrastruktur Ganda: PHP & PostgreSQL Standalone (Local Dev) & Docker Compose (Server BPS) | Accepted (Updated) | November 2026 |
| **ADR-007** | Migrasi *Core Web Stack* dari Next.js ke PHP Laravel (*Sustainability*, Keamanan RBAC, & Efisiensi) | Accepted | November 2026 |
| **ADR-008** | Standarisasi Basis Data PostgreSQL + DBeaver (Kesiapan AI/ML & Portabilitas Eloquent ORM) | Accepted | November 2026 |
| **ADR-009** | Penyederhanaan Pra-Implementasi (*Ponytail Audit*): Filament Dashboard + Blade Landing Page, Blind Review, & Deferral Modul AI | Accepted | November 2026 |
| **ADR-010** | Struktur Monorepo Terisolasi (`web/`, `ai-service/`, `docs/`) untuk Pemisahan Lingkungan Multi-Bahasa | Accepted | November 2026 |
| **ADR-011** | Arsitektur RBAC 5 Peran + *Dual-Hat* Pembimbing, Master Divisi Dinamis, & Siklus Hidup Akun Production BPS | Accepted | Desember 2026 |

---

## Detail Keputusan Arsitektur

### ADR-001: Pivot Produk dari *Auto-EDA* (AMATI) ke Sistem Manajemen Magang Cerdas (PRISMA)
* **Konteks:** Ide awal proyek magang adalah membangun **AMATI** (*Automated Metadata-Aware Analytics for Tabular Insights*) yang berfokus pada *Auto-EDA* dan pemodelan otomatis. Namun, hasil diskusi mendalam dengan mentor BPS Kabupaten Banjar mengungkap bahwa masalah utama di kantor bukanlah eksplorasi data mentah, melainkan: (1) kesulitan menyajikan infografis publikasi, dan (2) kesulitan mengelola riwayat administrasi peserta magang, surat-menyurat, serta evaluasi layanan publik magang.
* **Opsi yang Dipertimbangkan:**
  1. Memaksakan AMATI agar bisa men-generate desain infografis otomatis.
  2. Beralih (*pivot*) membangun Sistem Pengelolaan Magang Terpadu yang disisipi kapabilitas *Data Science / AI* (**PRISMA**).
* **Keputusan:** Memilih **Opsi 2 (PRISMA)**.
* **Alasan & Konsekuensi:**
  * (+) Menyelesaikan *pain point* nyata (pengelolaan riwayat, arsip surat, pengelompokan kampus/jurusan, dan seleksi/evaluasi magang) yang pasti digunakan secara berkelanjutan oleh BPS Kabupaten Banjar.
  * (+) Risiko teknis jauh lebih terukur dalam sisa waktu magang hingga 29 Januari dibandingkan membuat generator desain grafis otomatis.

---

### ADR-002: Batasan Sistem sebagai Manajemen Internal (*Non-Public Registration Portal*)
* **Konteks:** Peserta magang di BPS Kabupaten Banjar berasal dari 2 jalur: pengajuan mandiri lewat surat kampus dan program nasional **Maganghub Kemnaker**.
* **Opsi yang Dipertimbangkan:**
  1. Membangun portal pendaftaran publik terbuka (mahasiswa daftar akun sendiri dari luar).
  2. Membangun sistem manajemen internal (pendaftaran awal tetap lewat surat kampus / Maganghub Kemnaker, lalu data dan berkas dikelola di dalam PRISMA).
* **Keputusan:** Memilih **Opsi 2 (Sistem Manajemen Internal)**.
* **Alasan & Konsekuensi:**
  * (+) Sesuai arahan langsung pembimbing BPS agar fokus pada fungsi manajemen riwayat, arsip surat, dan evaluasi.
  * (+) Tidak tumpang tindih (*redundant*) dengan portal resmi Maganghub Kemnaker.
  * (+) Lebih aman dari *spam* pendaftar bodong karena pembuatan akun dikontrol oleh Admin/Mentor BPS.

---

### ADR-003: Arsitektur Hibrida: PHP Laravel (Fullstack Web) + Python FastAPI (AI/DS Microservice)
* **Konteks:** Aplikasi membutuhkan antarmuka web bergaya *SaaS Modern* dan manajemen internal yang aman (CRUD, autentikasi berjenjang 3 *role*, unggah berkas PDF terproteksi) sekaligus pemrosesan *Data Science* (normalisasi entitas kampus/jurusan, ekstraksi PDF *resume*, dan analisis sentimen *review*).
* **Opsi yang Dipertimbangkan:**
  1. Monolitik penuh di PHP/Laravel (semua fungsi NLP/ML dipaksakan di PHP tanpa Python).
  2. Monolitik penuh di Python (Django/FastAPI + SPA React terpisah untuk semua CRUD).
  3. **Arsitektur Hibrida:** **PHP Laravel (Blade + Livewire/Filament + Tailwind CSS)** menangani UI *SaaS Landing Page*, *Dashboard* Multi-Role, autentikasi, dan CRUD bisnis utama ke PostgreSQL, sedangkan **Python FastAPI** berdiri sebagai *microservice* khusus untuk tugas *Data Science & AI*.
* **Keputusan:** Memilih **Opsi 3 (Arsitektur Hibrida PHP Laravel + Python FastAPI)**.
* **Alasan & Konsekuensi:**
  * (+) Pengembangan web, *dashboard*, tabel interaktif, dan keamanan RBAC menjadi sangat cepat dan terstandar berkat fitur *batteries-included* di ekosistem Laravel.
  * (+) Ekosistem *Data Science* terbaik (`Scikit-Learn`, `Pandas`, `RapidFuzz`, `PyMuPDF`, `IndoNLP`) tetap berjalan secara *native* di Python melalui FastAPI dan dipanggil secara mulus oleh Laravel melalui `Illuminate\Support\Facades\Http`.
  * (+) *Graceful Degradation*: Jika servis AI sedang dimatikan atau diperbarui, web utama Laravel tetap berjalan 100% normal untuk operasional CRUD manual.

---

### ADR-004: Pemilihan Algoritma *Lightweight NLP/ML* Berbasis CPU dibanding *Heavy LLM*
* **Konteks:** PRISMA memiliki 3 titik strategis *Data Science*: (1) *Smart Entity Normalization* untuk mengatasi anomali ketikan nama kampus/jurusan, (2) *Resume Scorer & Mentor Matching*, dan (3) *Review Sentiment Analytics*. Aplikasi akan dijalankan di server internal BPS Kabupaten Banjar.
* **Opsi yang Dipertimbangkan:**
  1. Menjalankan *Large Language Model* (LLM) lokal berukuran besar (seperti Llama-3 8B) di server BPS.
  2. Menggunakan API LLM berbayar eksternal (OpenAI / Gemini API) secara terus-menerus.
  3. Menggunakan pipeline **Lightweight NLP & Machine Learning berbasis CPU** (*Fuzzy String Matching / RapidFuzz*, *TF-IDF + Cosine Similarity*, *Rule-based/Lexicon & Lightweight Classifier*).
* **Keputusan:** Memilih **Opsi 3 (Lightweight NLP/ML Berbasis CPU)** sebagai mesin utama, dengan opsi *fallback* API ringan bila diperlukan.
* **Alasan & Konsekuensi:**
  * (+) Tidak membebani RAM/CPU server BPS dan tidak membutuhkan kartu grafis (GPU) mahal.
  * (+) Bebas biaya langganan bulanan (*zero ongoing API cost*) setelah peserta magang lulus dan menyerahkan sistem ke BPS.
  * (+) Waktu respons sangat cepat (`< 2-5 detik`) dan hasilnya deterministik/terukur secara ilmiah untuk laporan proyek magang.

---

### ADR-005: Isolasi Privasi *Review* Dua Arah di Level Server (*Laravel Policies & Eloquent Scopes*)
* **Konteks:** Mentor dan Anak Magang harus bisa saling memberikan evaluasi (*two-way review*). Mentor **dilarang** melihat *review* milik mentor lain, sedangkan Kepala BPS (`SUPER_ADMIN`) bisa melihat semuanya.
* **Keputusan:** Menerapkan pemfilteran hak akses secara ketat di **Server-Side (Laravel Policy, Gate, & Eloquent Query Scope)**, bukan sekadar menyembunyikan tombol di tampilan UI.
* **Alasan & Konsekuensi:**
  * (+) Menjamin privasi penilaian antar-pegawai/mentor di lingkungan kantor BPS.
  * (+) Setiap *request* HTTP/Livewire otomatis memverifikasi sesi `auth()->user()->id` dan `auth()->user()->role` melalui `ReviewPolicy` sebelum mengeksekusi query Eloquent ke PostgreSQL.

---

### ADR-006: Strategi Infrastruktur Ganda: PHP & PostgreSQL Standalone (Local Dev) & Docker Compose (Server BPS)
* **Konteks:** Sistem terdiri dari 3 komponen (Laravel Web App, FastAPI AI Service, dan PostgreSQL Database). Selama pengembangan di laptop Windows, penggunaan Docker Desktop (WSL2) secara terus-menerus memakan RAM besar, namun saat *deployment* ke server kantor BPS dibutuhkan kemudahan instalasi lintas lingkungan.
* **Keputusan:** Menggunakan **PHP & Composer Standalone (`php artisan serve`) + Python `.venv` + PostgreSQL Native** saat pengembangan lokal (*Local Development*) di laptop, dan menyediakan **`docker-compose.yml`** (serta opsi *deployment native* PHP/Linux) untuk *deployment* produksi di server BPS Kabupaten Banjar.
* **Alasan & Konsekuensi:**
  * (+) *Zero Container Overhead* saat ngoding di laptop: PHP standalone + FastAPI + PostgreSQL hanya memakan total ~200–400 MB RAM di Windows, tanpa perlu paket server tambahan (Apache/MySQL).
  * (+) Fleksibilitas penuh saat *deployment* ke server BPS: Tim IPDS BPS dapat menjalankan sistem dengan satu perintah (`docker compose up -d --build`) atau langsung memasangnya di *web server* PHP internal BPS.

---

### ADR-007: Migrasi *Core Web Stack* dari Next.js ke PHP Laravel (*Sustainability*, Keamanan RBAC, & Efisiensi)
* **Konteks:** Pada rancangan awal (Versi 1.0), *stack* web utama direncanakan menggunakan **Next.js 15 (App Router) + Prisma ORM + Auth.js v5 + shadcn/ui**. Namun, sebelum penulisan kode dimulai, dilakukan evaluasi ulang secara menyeluruh (*architectural review*) dengan mempertimbangkan keberlanjutan sistem di lingkungan BPS, kematangan keamanan multi-role, beban `node_modules` di perangkat pengembang, serta kesesuaian karakteristik bisnis PRISMA.
* **Opsi yang Dipertimbangkan:**
  1. Tetap menggunakan **Next.js 15 (App Router) + Auth.js + Prisma ORM**.
  2. Menggunakan **PHP Laravel (Backend) + React (Frontend via Inertia.js + `shadcn/ui`)**.
  3. Bermigrasi penuh ke **PHP Laravel 11/12 Murni (Blade + Livewire 3 / FilamentPHP + Tailwind CSS + Eloquent ORM)** tanpa *framework* React untuk *Frontend SaaS Landing Page*, *Dashboard*, dan *Core Web Backend*.
* **Keputusan:** Memilih **Opsi 3 (Migrasi Penuh Aplikasi Web ke PHP Laravel Murni Tanpa React)**.
* **Argumen Teknis & Alasan Keputusan:**
  1. **Keberlanjutan Jangka Panjang (*Sustainability & Maintainability*) di Instansi BPS:**
     Di lingkungan Badan Pusat Statistik (baik BPS Pusat maupun fungsi IPDS Kabupaten/Kota), **PHP dan Laravel adalah standar de facto** pengembangan sistem informasi internal. Mewariskan sistem berbasis Laravel memastikan tim IT/IPDS BPS Kabupaten Banjar maupun mahasiswa magang angkatan berikutnya dapat langsung memelihara, mengembangkan, dan mengintegrasikan PRISMA ke infrastruktur BPS yang lebih luas tanpa hambatan bahasa pemrograman.
  2. **Keunggulan Keamanan Autentikasi & Multi-Role (`SUPER_ADMIN`, `MENTOR`, `INTERN`):**
     Berbeda dengan Next.js yang membutuhkan perakitan manual *library* pihak ketiga (`Auth.js` v5) dan rawan celah keamanan apabila pengembang lupa menyisipkan validasi sesi di setiap *Server Action*, Laravel memiliki sistem keamanan **bawaan pabrik (*batteries-included*)** yang telah teruji puluhan tahun: *Session-based Authentication* terenkripsi, proteksi *CSRF Token* otomatis, *Rate Limiting* anti *brute-force*, *Password Hashing* (`Bcrypt`/`Argon2`), serta manajemen otorisasi *Role-Based Access Control (RBAC)* terpusat melalui **Laravel Gates & Policies**.
  3. **Mengapa Laravel Murni (Opsi 3) Lebih Unggul daripada Laravel + React (Opsi 2) untuk PRISMA:**
     Meskipun Laravel + React (Opsi 2) memungkinkan penulisan komponen UI dengan React, pendekatan tersebut tetap membawa ketergantungan `node_modules` yang besar serta memaksa tim memelihara dua bahasa/ekosistem sekaligus (PHP di backend & TypeScript/React di frontend). Karena PRISMA adalah **Sistem Informasi Manajemen & Analitik Internal** (bukan aplikasi *real-time client-state* ekstrem seperti sistem ujian CBT), seluruh kebutuhan interaktivitas dan tampilan *SaaS Modern* sudah dapat dipenuhi 100% oleh **Laravel Blade + Alpine.js + Livewire 3 (`wire:navigate`) / FilamentPHP + Tailwind CSS** dengan kode hingga 50% lebih ringkas.
  4. **Kemampuan Membangun UI Bergaya *SaaS Modern* Tanpa Beban SPA React:**
     Tampilan visual modern ala SaaS ditentukan oleh sistem desain (**Tailwind CSS**), bukan oleh penggunaan React/Next.js. Baik *Public SaaS Landing Page* maupun *Dashboard* Multi-Role tetap memiliki estetika modern berstandar BPS dan perpindahan halaman instan tanpa *full-page reload*.
  5. **Efisiensi Ekstrem pada Penggunaan RAM & Kecepatan Kompilasi:**
     Server pengembangan Next.js (`next dev` + TypeScript Server + Prisma) menghabiskan **1,5 GB – 3,2 GB RAM** dan membebani CPU saat kompilasi rute. Sebaliknya, **Laravel Murni (PHP Standalone) + Python FastAPI** hanya memakan total **~200 – 400 MB RAM** (5x–8x lebih ringan) dengan waktu respons halaman `< 50 ms` di lingkungan lokal.

---

### ADR-008: Standarisasi Basis Data PostgreSQL + DBeaver (Kesiapan AI/ML & Portabilitas Eloquent ORM)
* **Konteks:** Pada pengembangan aplikasi PHP/Laravel di Windows, pengembang umumnya terbiasa menggunakan MySQL + phpMyAdmin/HeidiSQL. Muncul pertimbangan apakah basis data proyek sebaiknya memakai MySQL atau menstandarisasi **PostgreSQL** bersama aplikasi manajemen basis data **DBeaver**.
* **Opsi yang Dipertimbangkan:**
  1. Menggunakan MySQL + HeidiSQL/phpMyAdmin.
  2. Menggunakan **PostgreSQL 16** sebagai mesin basis data utama dan **DBeaver** sebagai *Database GUI Manager*, berdampingan dengan PHP & Composer standalone.
* **Keputusan:** Memilih **Opsi 2 (Tetap Menggunakan PostgreSQL + DBeaver)**.
* **Alasan & Konsekuensi:**
  * (+) **Dukungan Optimal untuk Data Science, AI, & JSONB:** PostgreSQL memiliki tipe data `JSONB` berkinerja tinggi (digunakan untuk menyimpan `aliases` kampus/jurusan, `expertise_tags` mentor, `rubric_scores`, dan `ai_keywords`) serta sangat kompatibel dengan ekosistem Python (`SQLAlchemy`, `Pandas`, `psycopg2`, hingga ekstensi masa depan seperti `pgvector`).
  * (+) **Kenyamanan Manajemen Data dengan DBeaver:** DBeaver memberikan antarmuka administrasi PostgreSQL, visualisasi ERD otomatis, serta fitur *export/import dump* `.sql` yang jauh lebih lengkap dibandingkan phpMyAdmin (yang tidak mendukung PostgreSQL) maupun HeidiSQL.
  * (+) **Portabilitas Penuh Saat *Deployment* ke Server BPS:** Berkat abstraksi **Laravel Migration & Eloquent ORM**, skema database PRISMA dapat dijalankan secara *native* di PostgreSQL server BPS (via Docker atau Linux package), namun tetap memiliki jaminan *fallback* instan: jika server tujuan di BPS hanya menyediakan MySQL/MariaDB, sistem dapat langsung berjalan hanya dengan mengubah konfigurasi `.env` (`DB_CONNECTION=mysql`) tanpa mengubah satu baris kode aplikasi pun.

---

### ADR-009: Penyederhanaan Pra-Implementasi (*Ponytail Audit*): Filament Dashboard + Blade Landing Page, Blind Review, & Deferral Modul AI
* **Konteks:** Sebelum inisialisasi kode pada Phase 1, dilakukan audit arsitektur menyeluruh (`/ponytail-audit`) dari sudut pandang *Senior Fullstack Engineer* untuk meminimalkan kompleksitas yang tidak perlu (*over-engineering*) dan menutup celah logika bisnis.
* **Keputusan yang Ditetapkan:**
  1. **Pemisahan UI Stack yang Tegas (Bug #4):**
     * **Public SaaS Landing Page** dibangun menggunakan **Laravel Blade + Livewire + Tailwind CSS**.
     * **Dashboard Internal Multi-Role (`SUPER_ADMIN`, `MENTOR`, `INTERN`)** dibangun menggunakan **FilamentPHP v3** agar tabel CRUD, filter, *upload* PDF, dan grafik eksekutif selesai cepat dan terstandar.
  2. **Penetapan Ruang Lingkup AI / Data Science untuk MVP:**
     * Input data mahasiswa, berkas surat/CV, dan pemilihan kampus/jurusan dilakukan **secara manual** dengan mengacu pada tabel master PostgreSQL (`institutions` & `majors`) di FilamentPHP tanpa ekstraksi otomatis berkas.
     * Fitur ekstraksi PDF otomatis, *Smart Entity Normalization* AI, dan *Resume Screening & Mentor Matching* AI **DIBEKUKAN / JANGAN DIEKSEKUSI PADA MVP**.
     * **SATU-SATUNYA fitur AI/Data Science yang dieksekusi di Python FastAPI adalah Analisis Sentimen Ulasan Dua Arah** (*Two-Way Review Sentiment & Keyword Analytics*).
  3. **Blind Review (Gaya Airbnb/Upwork) & Anti Double-Submit (Bug #2 & #3):**
     * 1 akun `INTERN` berlaku untuk 1 periode magang, dan tabel `reviews` dikunci dengan `UNIQUE(intern_id, direction)` untuk mencegah duplikasi saat tombol diklik berkali-kali.
     * Penilaian bersifat **Blind Review**: baik Mentor maupun Anak Magang hanya bisa melihat isi *review* pasangannya setelah **kedua belah pihak sama-sama mengirimkan penilaian** (kecuali `SUPER_ADMIN` yang bisa memantau kapan saja).
     * Status magang `COMPLETED` ditentukan berdasarkan berakhirnya jadwal masa magang (`end_date`) sesuai administrasi/ID surat pengajuan (`letter_id`).
  4. **Rumus Kuota Irisan Tanggal, Login Email, & Integer ID (Bug #6, #8, #9):**
     * Kuota terpakai pada rentang $[A, B]$ dihitung dari jumlah peserta berstatus `PENDING` atau `ACTIVE` yang memenuhi `start_date <= B AND end_date >= A`.
     * Autentikasi login cukup menggunakan **Email** dan *password*.
     * Seluruh tabel menggunakan **Integer ID standar (`id()` / `BIGSERIAL`)**, bukan UUID.
  5. **Catatan Tunda (Deferred Design Decisions):**
     * **TODO Bug #5 (Arsitektur FastAPI vs Native PHP):** Ditunda untuk dipertimbangkan lebih lanjut oleh `MKA`.
     * **TODO Bug #7 (Desain Final ERD):** Skema detail ERD (termasuk pemisahan/penyatuan tabel proyek) akan dirancang ulang secara manual oleh `MKA` sebelum migrasi final.

---

### ADR-010: Struktur Monorepo Terisolasi (`web/`, `ai-service/`, `docs/`) untuk Pemisahan Lingkungan Multi-Bahasa
* **Konteks:**
  Timbul pertimbangan apakah aplikasi web Laravel sebaiknya diletakkan langsung di *root directory* repositori atau dipisahkan ke dalam subfolder `web/` yang berdampingan dengan `docs/` dan servis AI.
* **Opsi yang Dipertimbangkan:**
  1. **Monolitik di Root Directory:** Seluruh file Laravel (`artisan`, `composer.json`, `app/`, `vendor/`, `node_modules/`) diletakkan langsung di *root*, sedangkan dokumen di `docs/`.
  2. **Monorepo Terisolasi per Domain (`web/`, `ai-service/`, `docs/`):** Memisahkan repositori ke dalam folder-folder terisolasi berdasarkan domain dan bahasa pemrograman: `web/` untuk aplikasi fullstack PHP Laravel, `ai-service/` untuk microservice Python FastAPI, dan `docs/` untuk dokumentasi pra-koding.
* **Keputusan:** Memilih **Opsi 2 (Monorepo Terisolasi per Domain)**.
* **Alasan & Konsekuensi:**
  * (+) **Mencegah Tabrakan Dependensi Antar-Bahasa:** Mencegah tercampurnya file konfigurasi, lockfile, dan dependensi PHP (`composer.json`, `composer.lock`, `.env` Laravel) dengan Python (`requirements.txt`, `venv`, `.env` FastAPI) di root direktori.
  * (+) **Isolasi Lingkungan Docker & CI/CD:** Memudahkan pembuatan `Dockerfile` mandiri di masing-masing subfolder (`./web/Dockerfile` dan `./ai-service/Dockerfile`) yang diorkestrasi oleh satu `docker-compose.yml` di *root*.
  * (+) **Kerapian Repositori & Pemisahan Tanggung Jawab (*Separation of Concerns*):** Folder `docs/` dan folder kode sumber terpisah tegas sehingga tim pengembang maupun agen AI memiliki konteks kerja yang jelas tanpa polusi berkas antar-servis.
  * (-) **Perpindahan Direktori Terminal:** Pengembang perlu melakukan `cd web` saat mengeksekusi perintah `php artisan` atau `composer`, dan `cd ai-service` saat menjalankan `uvicorn`. Hal ini dianggap sebagai *trade-off* minor demi kerapian dan stabilitas arsitektur.

---

### ADR-011: Arsitektur RBAC 5 Peran + *Dual-Hat* Pembimbing, Master Divisi Dinamis, & Siklus Hidup Akun Production BPS
* **Konteks:** Desain awal 3 peran (`SUPER_ADMIN`, `MENTOR`, `INTERN`) menyatukan tugas Eksekutif Kepala BPS, operasional harian Bagian Administrasi, dan tata kelola sistem TI ke dalam satu peran `SUPER_ADMIN`, sementara melabeli `MENTOR` sebagai "Admin" padahal tanpa kewenangan administratif. Selain itu, realitas BPS Kabupaten menunjukkan: (1) pegawai & Kepala BPS rutin mengalami mutasi/rotasi, (2) staf Bagian Administrasi sering merangkap sebagai pembimbing peserta Magang Mandiri, (3) pengelompokan divisi/fungsi magang perlu fleksibel tanpa mengikat Jabatan Fungsional PNS, dan (4) privasi *Blind Review* (umpan balik tersegel) harus dijaga ketat hanya untuk Kepala BPS.
* **Keputusan:**
  1. **5 Peran Akses Berbasis *Separation of Duties* (Laravel Gates & Policies):**
     * `SUPER_ADMIN` (**Pengelola Sistem / Admin TI — Prakom**): Kelola akun struktural (`KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`), rotasi jabatan, audit tata kelola, dan *fallback* operasional.
     * `KEPALA_BPS` (**Kepala BPS — Pimpinan**): Murni *Read-Only Oversight* seluruh data kantor + **pemilik akses eksklusif *Blind Review* tersegel** (`feedback.view-unsealed`).
     * `ADMIN` (**Admin Administrasi — Bagian Umum**): Operasional penuh pemagangan (peserta, pembimbing, master divisi, kuota kantor, aspek standar global, arsip surat), **tanpa akses** ke *Blind Review* tersegel maupun akun struktural (`KEPALA_BPS`, `SUPER_ADMIN`, `ADMIN` lain).
     * `MENTOR` (**Pembimbing BPS**): Fokus pembinaan peserta bimbingannya sendiri (logbook, proyek, kurikulum, evaluasi bulanan).
     * `INTERN` (**Peserta Magang**): Onboarding, absen/logbook, proyek akhir, surat pribadi, umpan balik akhir (otomatis *read-only* saat Alumni).
  2. **Dukungan *Dual-Hat* (`users.is_mentor_active` + `mentor_profiles`):** `ADMIN` dan `SUPER_ADMIN` dapat aktif merangkap sebagai Pembimbing untuk anak bimbingannya sendiri tanpa perlu 2 akun, disertai filter cakupan *"Semua Kantor"* vs *"Bimbingan Saya"*.
  3. **Master Divisi / Fungsi Dinamis (`divisions`):** Mengganti enum 6 divisi statis menjadi tabel master yang dapat ditambah, diubah, diarsipkan, atau dihapus aman oleh `ADMIN` dan `SUPER_ADMIN`; Jabatan Fungsional PNS tidak lagi menjadi field wajib.
  4. **Siklus Hidup Akun & Anti Lock-Out Production:**
     * *Smart Hard Delete* hanya diizinkan untuk akun salah input dengan 0 login dan 0 aktivitas/relasi data.
     * Pegawai mutasi/purna tugas/sertijab wajib di-*offboard* (`is_active = false`, simpan `deactivated_at`, `deactivated_by`, `deactivation_reason`, revoke sessions, dan wajib alihkan peserta aktif terlebih dahulu).
     * Proteksi *Last Super Admin Guard*, tabel permanen `governance_audit_logs`, serta *Break-Glass CLI* `php artisan prisma:grant-superadmin` untuk pemulihan darurat server BPS.
* **Alasan & Konsekuensi:**
  * (+) Selaras penuh dengan struktur birokrasi BPS Kabupaten, prinsip keamanan informasi SPBE, dan kesiapan deploy di domain resmi `*.bps.go.id` (termasuk kesiapan integrasi SSO BPS).
  * (+) Terverifikasi penuh melalui 56 test suite PHPUnit (1.215 assertions), termasuk uji isolasi *Zero-Trust Blind Review*, *read-only* Kepala BPS, *Dual-Hat*, dan *Break-Glass CLI*.
