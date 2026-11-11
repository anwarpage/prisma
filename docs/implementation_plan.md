# Implementation Plan & Execution Roadmap
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.1 (Living Document — *Diperbarui untuk Stack PHP Laravel + Python FastAPI + PostgreSQL/DBeaver + Laragon 6*)  
**Target Penyelesaian:** Sebelum 29 Januari (Akhir Masa Magang)  
**Metodologi Eksekusi:** *Hybrid Agile-Iterative* (Dokumentasi Terstruktur + *Sprint Feedback* bersama Mentor BPS)  

---

## 0. Struktur Tim Pengembang, Role, & Pembagian Tanggung Jawab (PIC)

Proyek PRISMA dikerjakan secara berpasangan (*Pair Engineering*) oleh 2 mahasiswa magang. Agar tidak terjadi tumpang tindih pekerjaan (*merge conflict*) dan setiap anggota memiliki pertanggungjawaban individu yang kuat saat ujian/laporan akhir magang, pembagian peran (*Person In Charge / PIC*) ditetapkan sebagai berikut:

| Kode PIC | Nama Lengkap & NIM | Fokus Peran Utama (*Primary Role*) | Tanggung Jawab Utama (*Jobdesk*) |
| :---: | :--- | :--- | :--- |
| **MKA** | **M. Kaspul Anwar**<br>*(NIM: 230104040212)* | **Lead AI/Data Science Engineer & Backend Architect** | • Arsitektur sistem, skema database PostgreSQL (Laravel Migrations & Eloquent ORM via DBeaver), & keamanan *Server-Side RBAC* (`Laravel Policies & Gates`).<br>• Pengembangan *Microservice* **Python FastAPI** (*Smart Entity Normalization*, *AI Resume Screening & Mentor Matching*, *Review Sentiment Analytics*).<br>• Integrasi API antara PHP Laravel $\leftrightarrow$ FastAPI (`FastApiAiService`) serta kontainerisasi Docker. |
| **AFA** | **Achmad Fauzil Adhiem**<br>*(NIM: 230104040210)* | **Lead Frontend/UI Engineer & Core Web Feature Developer** | • Implementasi *Design System* & tema warna resmi BPS (`brand_guidelines.md`) di Laravel (Blade + Livewire 3 / FilamentPHP + Tailwind CSS).<br>• Pembangunan **Public SaaS Landing Page** (*Hero, About, Features, How to Use, FAQ*) sebelum halaman Login.<br>• Pengembangan antarmuka dan alur kerja **Manajemen Peserta, Brankas Arsip Surat PDF, Grouping Kampus/Jurusan, & UI Review 2 Arah**.<br>• Pembuatan visualisasi grafik pada *Executive Dashboard* Kepala BPS & pengujian *User Acceptance Testing (UAT)*. |
| **ALL** | **Kolaborasi Bersama (MKA & AFA)** | **Product Alignment, Testing, & Deployment** | • Diskusi *feedback* berkala (*Sprint Review*) dengan Mentor BPS Kabupaten Banjar.<br>• Pengujian integrasi (*End-to-End Testing*), *deployment* ke server BPS, dan penyusunan dokumentasi laporan. |

> **Catatan Fleksibilitas:** Pembagian di atas bersifat saling mendukung (*cross-functional*). Keduanya menggunakan lingkungan lokal **Laragon 6 + PostgreSQL + DBeaver** dan memahami alur *fullstack* Laravel maupun integrasi AI sehingga dapat saling mem-*backup* pada setiap fase.

---

## 1. Development Phases (Urutan Pembangunan)

Pembangunan sistem dibagi menjadi **6 Fase Berurutan** yang menggabungkan fondasi rekayasa perangkat lunak dan iterasi *feedback* dari pembimbing BPS:

```mermaid
flowchart LR
    P0["Phase 0\nAlignment & Docs"] --> P1["Phase 1\nFoundation, DB & Auth"]
    P1 --> P2["Phase 2\nCore CRUD, Arsip Surat\n& Grouping"]
    P2 --> P3["Phase 3\nSistem Review 2 Arah\n& RBAC Privasi"]
    P3 --> P4["Phase 4\nFastAPI AI/DS Engine\n& Integrasi"]
    P4 --> P5["Phase 5\nExecutive Dashboard,\nDocker & Handover"]
```

1. **Phase 0 — Requirement Alignment & Architecture Design:** Penyusunan dokumen teknis (`prd.md`, `srs.md`, `adr.md`, `brand_guidelines.md`, `analysis_design.md`, `technical_design.md`, `implementation_plan.md`), setup GitHub, dan validasi awal dengan mentor BPS.
2. **Phase 1 — Foundation, Database Schema, & Multi-Role Auth:** Inisialisasi *monorepo* PHP Laravel (via Laragon 6) & FastAPI, pembuatan migrasi PostgreSQL (diinspeksi via DBeaver), konfigurasi tema warna BPS di Tailwind, dan autentikasi 3 hirarki (`SUPER_ADMIN`, `MENTOR`, `INTERN`).
3. **Phase 2 — Core Internship Management, PDF Letter Archive, & Grouping:** Pembangunan fitur utama pencatatan biodata, proyek akhir, indikator kuota, unggah arsip surat pengajuan (PDF di *private storage* Laravel), serta pengelompokan berdasarkan universitas dan jurusan.
4. **Phase 3 — Private Two-Way Review System:** Pembangunan modul evaluasi timbal balik antara Anak Magang dan Mentor dengan isolasi privasi ketat di sisi server (`ReviewPolicy` & Eloquent Scope) serta akses pantau penuh bagi Kepala BPS.
5. **Phase 4 — AI / Data Science Engine & Integration:** Pembangunan dan pengintegrasian 3 *pipeline* cerdas di Python FastAPI (Normalisasi Entitas Kampus/Jurusan, *Resume Scorer & Mentor Matching* jalur Maganghub, serta Analisis Sentimen *Review*).
6. **Phase 5 — Executive Analytics, Docker Deployment, & Handover:** Penyelesaian *Executive Dashboard* Kepala BPS, pengujian menyeluruh (UAT), pembungkusan dengan Docker Compose, dan *deployment* ke server internal BPS Kabupaten Banjar.

---

## 2. Milestones & Phase Progress Tracker (Target Setiap Tahap)

Setiap fase memiliki satu titik pencapaian (*Milestone*) konkret yang dapat didemokan langsung kepada Mentor di BPS Kabupaten Banjar.

> **Keterangan Status Pelacakan (*Tracking Legend*):**  
> ✅ `Done` (Selesai) | 🔄 `In Progress` (Sedang Dikerjakan) | ⏳ `Pending` (Belum Dimulai) | ❌ `Blocked / Cancelled` (Tertunda/Batal)

| Status | ID Milestone | Nama Milestone | Fase Terkait | Target Waktu | Deliverable / Wujud Hasil yang Didemokan ke Mentor BPS |
| :---: | :---: | :--- | :---: | :---: | :--- |
| 🔄 | **M-0** | **Blueprint & Design Freeze** | Phase 0 | Minggu 1 Nov | Seluruh 7 dokumen rekayasa perangkat lunak siap di GitHub dan disetujui arahnya oleh Mentor BPS. |
| ⏳ | **M-1** | **SaaS Landing Page, Auth & Role Skeleton Ready** | Phase 1 | Minggu 3 Nov | Website memiliki *Public SaaS Landing Page* (*About, How to Use, Features*) dan halaman Login untuk 3 *Role* (`Kepala BPS`, `Mentor`, `Anak Magang`) dengan menu *Sidebar* berbeda. |
| ⏳ | **M-2** | **Core Admin & Archive MVP** | Phase 2 | Minggu 2 Des | Staf/Mentor BPS sudah bisa menginput biodata peserta, menyimpan PDF Surat Pengajuan, mendata proyek magang, dan melihat *grouping* per kampus/jurusan. |
| ⏳ | **M-3** | **Two-Way Review Complete** | Phase 3 | Minggu 4 Des | Fitur *review* dua arah berjalan penuh dengan bukti keamanan bahwa Mentor A tidak bisa mengintip *review* Mentor B, dan Kepala BPS bisa melihat semuanya. |
| ⏳ | **M-4** | **AI-Powered Smart System** | Phase 4 | Minggu 2 Jan | Microservice FastAPI aktif menstandarisasi ketikan kampus anomali (*"ULM"* $\rightarrow$ *"Universitas Lambung Mangkurat"*), menyaring PDF CV Maganghub, dan memberi label sentimen *review*. |
| ⏳ | **M-5** | **Production Release on BPS Server** | Phase 5 | Minggu 4 Jan *(Sebelum 29 Jan)* | Sistem PRISMA berjalan stabil di dalam kontainer Docker pada server BPS Kabupaten Banjar dan telah melalui uji terima (UAT). |

---

## 3. Tasks / Work Breakdown Structure (WBS, Penugasan PIC, & Status Tracking)

Berikut adalah rincian pekerjaan (*Work Breakdown Structure*) beserta pembagian **PIC** (`MKA` = M. Kaspul Anwar, `AFA` = Achmad Fauzil Adhiem, `ALL` = Bersama) dan pelacakan progresnya:

### Phase 0: Perencanaan & Validasi `[Progress: 2/3]`
| Status | Task ID | Nama Pekerjaan (Task Description) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ✅ | **T-0.1** | Penyusunan dokumen PRD, SRS, ADR, Brand Guidelines, Analysis, Technical, & Implementation Plan | Folder `docs/*.md` | **ALL** |
| ✅ | **T-0.2** | Setup repositori GitHub, cabang kerja (`main`, `dev`), dan standar `.gitignore` | GitHub Repository | **MKA** |
| 🔄 | **T-0.3** | Diskusi validasi *prototype*/dokumen awal bersama Mentor BPS Kabupaten Banjar | Catatan *Feedback* Mentor | **ALL** |

### Phase 1: Foundation, Database, & Autentikasi `[Progress: 0/6]`
> [!IMPORTANT]
> **Pengingat Sebelum Eksekusi `T-1.2` (TODO Audit #7):**  
> Sebelum menulis file migrasi di `T-1.2`, **MKA** akan memfinalisasi desain ERD manual terlebih dahulu (termasuk menggunakan **`id()` integer biasa bukan UUID**, login hanya via **Email**, `UNIQUE(user_id)` pada `intern_profiles` untuk 1 akun = 1 periode magang, dan `UNIQUE(intern_id, direction)` pada `reviews`).

| Status | Task ID | Nama Pekerjaan (Task Description) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ⏳ | **T-1.1** | Inisialisasi project PHP Laravel 11/12 + **FilamentPHP v3** (untuk Dashboard) & **Blade + Livewire** (untuk Landing Page) di folder `web/` serta konfigurasi Tailwind warna BPS | `web/tailwind.config.js`, `app/Providers/Filament/*` | **AFA** |
| ⏳ | **T-1.2** | Finalisasi ERD Manual (**TODO Bug #7**) & migrasi skema database PostgreSQL menggunakan `id()` integer standar (verifikasi di DBeaver) | `web/database/migrations/*`, `web/app/Models/*` | **MKA** |
| ⏳ | **T-1.3** | Pembuatan *Database Seeder* (Akun Kepala BPS, Mentor, Peserta Dummy, & Master Kampus/Jurusan Kalsel di PostgreSQL) | `web/database/seeders/DatabaseSeeder.php` | **MKA** |
| ⏳ | **T-1.4** | Implementasi autentikasi **Email** Laravel & *Role-Based Access* pada Panel Filament (`SUPER_ADMIN`, `MENTOR`, `INTERN`) | `web/app/Models/User.php`, Filament Panel Access | **MKA** |
| ⏳ | **T-1.5** | Konfigurasi Panel **FilamentPHP** (Tema BPS, Navigasi dinamis per role) | `web/app/Providers/Filament/AdminPanelProvider.php` | **AFA** |
| ⏳ | **T-1.6** | Pembangunan **Public SaaS Landing Page** berbasis **Blade + Livewire** (*Navbar Publik, Hero, About, Features, How to Use Dual-Track, & FAQ*) | `web/resources/views/marketing/welcome.blade.php` | **AFA** |

### Phase 2: Manajemen Peserta (Manual), Arsip Surat, & Pengelompokan `[Progress: 0/6]`
| Status | Task ID | Nama Pekerjaan (Task Description) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ⏳ | **T-2.1** | Eloquent Service untuk CRUD Manual Peserta Magang, perhitungan kuota irisan tanggal (`start_date <= B AND end_date >= A` untuk `PENDING`/`ACTIVE`), dan status `COMPLETED` berdasarkan berakhirnya jadwal & ID surat pengajuan | `web/app/Services/InternshipService.php` | **MKA** |
| ⏳ | **T-2.2** | Filament Resource Tabel Peserta Magang, Form Input Manual (Jalur Kampus vs Maganghub), & Detail Peserta | `web/app/Filament/Resources/InternProfileResource.php` | **AFA** |
| ⏳ | **T-2.3** | Modul Upload & Penyimpanan Terproteksi **Surat Pengajuan Magang (PDF)** di `storage/app/private/pdfs` beserta relasi 1 surat ke $N$ peserta | `web/app/Http/Controllers/LetterArchiveController.php` | **MKA** |
| ⏳ | **T-2.4** | Filament Resource **Brankas Arsip Surat** (Pencarian nomor surat, preview/unduh PDF terproteksi, filter instansi) | `web/app/Filament/Resources/InternshipLetterResource.php` | **AFA** |
| ⏳ | **T-2.5** | Modul **Repositori Proyek Magang** di Filament (Input judul projek, deskripsi, link/file laporan oleh Intern/Mentor) | Filament Resource / RelationManager | **AFA** |
| ⏳ | **T-2.6** | Halaman **Direktori & Pengelompokan (*Grouping*)** peserta berdasarkan Master Universitas dan Jurusan di PostgreSQL | Filament Grouping & Filters | **AFA** |

### Phase 3: Sistem Blind Review Dua Arah Berprivasi `[Progress: 0/4]`
| Status | Task ID | Nama Pekerjaan (Task Description) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ⏳ | **T-3.1** | Implementasi `ReviewPolicy` (**Blind Review ala Airbnb/Upwork**: isi review lawan baru terbuka setelah kedua pihak mengisi), Eloquent `scopeVisibleTo`, dan proteksi anti *double-submit* (`UNIQUE(intern_id, direction)`) | `web/app/Policies/ReviewPolicy.php`, `Models/Review.php` | **MKA** |
| ⏳ | **T-3.2** | Form Penilaian Mentor $\rightarrow$ Anak Magang di Filament (Rubrik skor kedisiplinan, komunikasi, hasil projek) | `web/app/Filament/Resources/ReviewResource.php` | **AFA** |
| ⏳ | **T-3.3** | Form Umpan Balik Anak Magang $\rightarrow$ Mentor & tampilan kartu hasil evaluasi timbal balik (terkunci jika lawan bicara belum mengisi) | `web/app/Filament/Resources/ReviewResource.php` | **AFA** |
| ⏳ | **T-3.4** | Halaman *God-View Monitoring Review* khusus untuk `SUPER_ADMIN` (Kepala BPS bisa melihat semua tanpa terkunci *Blind Review*) | Filament View / Widget | **AFA** |

### Phase 4: Modul AI / Data Science *(OPSIONAL / MENUNGGU PERSETUJUAN — TODO Audit #1 & #5)* `[Progress: 0/5]`
> [!WARNING]
> **CATATAN PENUNDAAN (Deferred / Optional Phase — Bug Audit #1 & #5):**  
> Sesuai keputusan penyederhanaan produk, ekstraksi PDF otomatis untuk pengisian data mahasiswa dan layanan *microservice* FastAPI di bawah ini **bersifat opsional** dan **tidak dikerjakan dalam waktu dekat** tanpa pertimbangan serta persetujuan lebih lanjut. Sistem utama pada Phase 1–3 wajib berjalan penuh dengan input manual dan database PostgreSQL.

| Status | Task ID | Nama Pekerjaan (Task Description — *Opsional*) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ⏸️ | **T-4.1** | *(Opsional)* Inisialisasi layanan Python FastAPI di folder `ai-service/` (membaca master kampus langsung dari DB PostgreSQL, **tanpa** `master_entities.json`) | `ai-service/app/main.py` | **MKA** |
| ⏸️ | **T-4.2** | *(Opsional)* Pipeline 1: *Smart Entity Normalization* (`RapidFuzz` terhadap tabel `institutions` & `majors`) | `ai-service/app/core/fuzzy_matcher.py` | **MKA** |
| ⏸️ | **T-4.3** | *(Opsional)* Pipeline 2: *PDF CV Parser & Mentor Recommender* | `ai-service/app/core/tfidf_matcher.py` | **MKA** |
| ⏸️ | **T-4.4** | *(Opsional)* Pipeline 3: *Two-Way Review Sentiment & Keyword Extractor* | `ai-service/app/routers/review_analyzer.py` | **MKA** |
| ⏸️ | **T-4.5** | *(Opsional)* Integrasi Laravel dengan *endpoint* AI melalui `FastApiAiService` | `web/app/Services/FastApiAiService.php` | **MKA & AFA** |

### Phase 5: Executive Dashboard, Docker, & Deployment `[Progress: 0/4]`
| Status | Task ID | Nama Pekerjaan (Task Description) | Output / Komponen | PIC |
| :---: | :---: | :--- | :--- | :---: |
| ⏳ | **T-5.1** | Pembangunan **Executive Dashboard Kepala BPS** (Kartu KPI, Grafik Tren Kampus/Jurusan, & Grafik Sentimen) | `web/resources/views/dashboard/executive/index.blade.php` | **AFA** |
| ⏳ | **T-5.2** | Pembuatan `Dockerfile` (Laravel Web & FastAPI AI) serta orkestrasi `docker-compose.yml` + volume persisten | `docker-compose.yml` | **MKA** |
| ⏳ | **T-5.3** | Pengujian *End-to-End*, *Role Security Testing*, dan *User Acceptance Testing (UAT)* bersama Mentor BPS | Dokumen Hasil UAT | **ALL** |
| ⏳ | **T-5.4** | *Deployment* ke server internal BPS Kabupaten Banjar & serah terima buku panduan penggunaan | Sistem Live di Server BPS | **ALL** |

---

## 4. Dependencies (Ketergantungan Antar-Pekerjaan)

Agar pekerjaan **M. Kaspul Anwar (`MKA`)** dan **Achmad Fauzil Adhiem (`AFA`)** tidak saling menunggu (*blocking*), berikut adalah aturan ketergantungan (*critical path*) yang harus dipatuhi:

| Pekerjaan yang Menunggu (*Dependent Task*) | Harus Selesai Lebih Dulu (*Prerequisite Task*) | Alasan Teknis & Solusi Paralel |
| :--- | :--- | :--- |
| **T-1.5 & T-2.2** (Pembuatan UI Tabel & Form oleh `AFA`) | **T-1.2 & T-1.3** (Migrasi Laravel & Seeder oleh `MKA`) | UI membutuhkan kepastian nama kolom & relasi Eloquent. **Prioritas minggu pertama:** `MKA` menyelesaikan *migrations*, *Models*, dan `DatabaseSeeder.php` di 3 hari pertama (serta memverifikasi tabelnya di DBeaver) agar `AFA` bisa langsung memakai data *dummy*. |
| **T-2.6** (Halaman Grouping Kampus/Jurusan oleh `AFA`) | **T-1.2** (Tabel `institutions` & `majors`) | Pengelompokan membutuhkan relasi *Foreign Key* Eloquent ke tabel master kampus dan jurusan. |
| **T-3.2 & T-3.3** (UI Form Review 2 Arah oleh `AFA`) | **T-3.1** (`ReviewPolicy` & `scopeVisibleTo` oleh `MKA`) | Form evaluasi membutuhkan aturan siapa yang berhak menilai siapa berdasarkan relasi `mentor_id` dan `intern_id`. |
| **T-4.5** (Integrasi UI AI Screening & Normalisasi) | **T-4.2 & T-4.3** (Endpoint FastAPI selesai dibuat `MKA`) | Sambil menunggu `MKA` menyelesaikan algoritma di FastAPI, `AFA` dapat membangun UI menggunakan *mock JSON response* pada `FastApiAiService.php` sesuai kontrak di `technical_design.md`. |
| **T-5.4** (Deployment ke Server BPS) | **T-5.2 & T-5.3** (Docker Compose & UAT) | Kontainerisasi dan migrasi database harus diuji berjalan lancar di laptop lokal sebelum dipasang di server kantor BPS. |

---

## 5. Testing & Validation Plan (Rencana Pengujian & Verifikasi)

Setiap modul yang selesai dibangun oleh `MKA` dan `AFA` wajib melewati 4 lapis pengujian berikut sebelum diserahkan ke BPS:

1. **Functional & CRUD Verification (Laravel + PostgreSQL/DBeaver):**
   * Memastikan input biodata peserta, perhitungan otomatis lama magang, dokumentasi proyek akhir, dan unggah PDF surat pengajuan berjalan tanpa *error* serta tersimpan utuh di PostgreSQL (diverifikasi melalui DBeaver).
2. **Role-Based Privacy & Security Testing (Uji Isolasi Review 2 Arah via Laravel Policy):**
   * Pengujian silang menggunakan 4 akun berbeda (`Anak Magang`, `Mentor A`, `Mentor B`, dan `Kepala BPS`):
     * Memastikan `Mentor A` dan `Anak Magang` bimbingannya dapat saling memberi dan melihat *review*.
     * Memastikan `Mentor B` **gagal/ditolak (`403 Forbidden`)** saat mencoba melihat *review* milik `Mentor A`.
     * Memastikan `Kepala BPS` dapat melihat **seluruh** *review* dari `Mentor A` maupun `Mentor B`.
3. **AI / Data Science Accuracy & Latency Testing:**
   * Menguji *endpoint* normalisasi dengan ≥ 20 variasi ketikan anomali nama kampus/jurusan (singkatan, salah ketik, huruf besar/kecil) dan memastikan terpetakan ke 1 entitas baku yang sama.
   * Menguji unggah sampel PDF CV pendaftar Maganghub dan memastikan skor rekomendasi keluar dalam waktu `< 5–8 detik` di CPU.
   * Menguji skenario *Fault Tolerance* (mematikan servis FastAPI) dan memastikan aplikasi utama **Laravel** tetap bisa menyimpan data secara manual tanpa *crash*.
4. **User Acceptance Testing (UAT) bersama Mentor BPS:**
   * Mendemokan langsung alur kerja di hadapan pembimbing lapangan BPS Kabupaten Banjar dan mencatat persetujuan pada matriks penerimaan (`srs.md` Bab 6).

---

## 6. Definition of Done (DoD — Kapan Proyek/MVP Dianggap Selesai?)

Proyek magang **PRISMA** dinyatakan **100% Selesai (Done)** dan siap diserahterimakan kepada BPS Kabupaten Banjar serta diujikan sebagai laporan akhir magang apabila memenuhi seluruh kriteria berikut:

- [ ] **Seluruh Fitur MVP Berfungsi Penuh:** Manajemen biodata & riwayat peserta, arsip PDF surat pengajuan, pendataan proyek magang, pengelompokan per universitas/jurusan, serta sistem *review* dua arah berprivasi berjalan tanpa *bug* kritis.
- [ ] **Hirarki 3 User Terbukti Aman:** Kontrol akses untuk `INTERN` (Anak Magang), `MENTOR` (Admin BPS), dan `SUPER_ADMIN` (Kepala BPS) berfungsi sesuai matriks privasi.
- [ ] **Modul AI/Data Science Terintegrasi Nyata:** Layanan Python FastAPI berhasil menormalisasi anomali nama kampus/jurusan, memberikan rekomendasi/skor seleksi CV, dan menampilkan sentimen *review* di dashboard.
- [ ] **Konsistensi Identitas Visual BPS:** Seluruh halaman aplikasi telah menerapkan palet warna resmi BPS dan tipografi sesuai `docs/brand_guidelines.md`.
- [ ] **Ter-deploy dengan Docker di Server BPS:** Aplikasi (`web`, `ai-service`, dan `postgres`) berjalan stabil menggunakan `docker compose up -d` pada lingkungan server BPS Kabupaten Banjar.
- [ ] **Dokumentasi Lengkap:** Seluruh dokumen teknis di folder `docs/` telah diperbarui sesuai kondisi akhir aplikasi dan siap dilampirkan ke dalam laporan magang **M. Kaspul Anwar (230104040212)** dan **Achmad Fauzil Adhiem (230104040210)**.
