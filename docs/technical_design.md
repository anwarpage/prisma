# Technical Design Document (TDD)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 2.0 (Living Document — *Arsitektur 5 Peran + Dual-Hat Pembimbing, Master Divisi Dinamis, Kebijakan Siklus Hidup Akun, & Zero-Trust Blind Review*)  

Dokumen ini merinci arsitektur sistem secara teknis, struktur direktori *monorepo*, spesifikasi *pipeline Data Science / AI* di FastAPI, kontrak API (*API Specification*), mekanisme keamanan *Server-Side RBAC (`PrismaAuthorization`, `UserManagementPolicy`, & Eloquent Scopes)*, serta konfigurasi lingkungan pengembangan lokal (**PHP 8.4+ Standalone + PostgreSQL 16 + DBeaver**) dan *deployment* produksi (**Docker Compose**).

---

## 1. System Architecture Diagram

PRISMA menggunakan pola **Hybrid Service Architecture (PHP Laravel + Python FastAPI)**. Saat pengembangan lokal, sistem berjalan ringan melalui **PHP Standalone (`php artisan serve`) + PostgreSQL (DBeaver)**, sedangkan pada server internal BPS Kabupaten Banjar seluruh komponen dapat dijalankan di dalam satu jaringan terisolasi (`prisma-net`) via Docker Compose maupun *native server*:

```mermaid
flowchart LR
    subgraph Client ["Jaringan Lokal / Browser Pengguna"]
        Browser["Web Browser (Kepala BPS, Mentor, Anak Magang)"]
    end

    subgraph DevTools ["Database Manager (Local / Remote Admin)"]
        DBeaver["DBeaver GUI\n(Database Inspector & ERD)"]
    end

    subgraph ServerHost ["Lingkungan Eksekusi (PHP Standalone Local Dev / Docker Server BPS)"]
        direction TB
        LaravelApp["PHP Laravel 12 Fullstack App\n(Blade + Tailwind 4 + Alpine.js + RBAC Gates/Policies)\nPort: 80 / 8000"]
        FastAPI["Python FastAPI Service\n(AI / NLP / Resume & Entity Engine)\nPort: 8001 (Internal)"]
        Postgres[("PostgreSQL 16 Database\nPort: 5432 (Internal)")]
        Storage[["Protected Storage Disk:\nstorage/app/private/pdfs\n(Brankas PDF Surat & CV)"]]

        LaravelApp -->|"Eloquent ORM (pdo_pgsql)"| Postgres
        LaravelApp -->|"Laravel Http Client (JSON/Multipart)"| FastAPI
        LaravelApp -->|"Laravel Storage Facade"| Storage
    end

    Browser -->|"HTTP / HTTPS"| LaravelApp
    DBeaver -.->|"TCP Port 5432 (Admin Only)"| Postgres
```

---

## 2. Daftar Lengkap Tech Stack (Full Tech Stack Inventory)

Tabel ini adalah acuan terpusat untuk seluruh teknologi, *framework*, dan *perkakas* yang digunakan dalam proyek **PRISMA**:

| Layer / Kategori | Teknologi / Library | Fungsi & Peran di PRISMA |
| :--- | :--- | :--- |
| **Public SaaS Landing UI** | **PHP 8.4+**, **Laravel 12**, **Blade**, **Tailwind CSS 4**, **Vite 7** | *Framework* untuk membangun **Public SaaS Landing Page** (`/`, `/tentang`, `/fitur`, `/panduan`) sebelum halaman Login. |
| **Multi-Role Internal Dashboard UI** | **Laravel Blade + Tailwind CSS 4 + Alpine.js 3** | Panel manajemen internal & *Executive Oversight Dashboard* untuk **5 Peran + Dual-Hat** (`SUPER_ADMIN`, `KEPALA_BPS`, `ADMIN`, `MENTOR`, `INTERN`) — mencakup tabel CRUD, filter, *upload* arsip PDF, *Blind Review*, Master Divisi Dinamis, Manajemen Akun & *Audit Log*. |
| **Styling & Design System** | **Tailwind CSS 4**, **Vite 7**, **Lucide / SVG Icons** | Sistem desain antarmuka modern yang dikustomisasi dengan palet warna resmi BPS (`#005596`, `#6CBE45`, `#F7941E`). |
| **Data Visualization** | **Blade + Chart.js / SVG Visuals** | Menampilkan grafik statistik sebaran kampus/jurusan, kuota aktif (irisan tanggal), dan ringkasan evaluasi di *Executive Dashboard*. |
| **Core Web Backend, Auth, & RBAC** | **Laravel Session Guard (Email + `sso_id` ready)**, **`PrismaAuthorization` (6 Gates)**, **`UserManagementPolicy`**, **GovernanceAuditor**, **Break-Glass CLI** | Menangani operasi CRUD bisnis utama, autentikasi berbasis **Email** (`last_login_at`, *session revocation*), *Server-Side RBAC 5 Peran*, Dual-Hat Mentorship, *Offboarding / Smart Hard Delete*, dan *Zero-Trust Blind Review*. |
| **Database, ORM, & DBMS** | **PostgreSQL 16**, **Laravel Eloquent ORM & Migrations** (`bigint id`), **DBeaver** | Penyimpanan relasional utama (menggunakan `id()` integer standar, bukan UUID; *Single Source of Truth* untuk master kampus/jurusan), serta **DBeaver** sebagai GUI pengelolaan. |
| **AI & DS Microservice (Opsional / Deferred)** | **Python 3.11+**, **FastAPI**, **RapidFuzz**, **PyMuPDF**, **Scikit-Learn** | *(Fitur Opsional / Menunggu Persetujuan — TODO Audit #5)* Layanan tambahan untuk analitik/rekomendasi apabila disetujui untuk diimplementasikan pada tahap lanjut. |
| **Local Dev & Deployment** | **PHP & Composer Standalone** (Local Dev), **Docker & Docker Compose** (Server BPS) | **PHP Standalone (`php artisan serve`)** untuk pengembangan lokal yang ringan tanpa paket server tambahan, dan **Docker Compose** untuk kemudahan *deployment* di server internal BPS. |

---

## 3. Struktur Folder Repository (`D:\prisma`)

Seluruh kode sumber aplikasi web Laravel, layanan AI Python, dan dokumentasi disimpan dalam satu repositori terpadu (*Monorepo*) agar mudah dikelola di GitHub dan mudah di-*deploy* ke server BPS:

```text
D:\prisma\
├── docs\                               # Seluruh dokumen rekayasa perangkat lunak & diagram
│   ├── prd.md                          # Product Requirements Document (+ Justifikasi Fitur)
│   ├── srs.md                          # Software Requirements Specification
│   ├── adr.md                          # Architecture Decision Records (+ Argumen Laravel & PostgreSQL)
│   ├── brand_guidelines.md             # Palet Warna BPS, Font, dan Aturan Visual
│   ├── analysis_design.md              # ERD, User Flow, RBAC Matrix (Mermaid Diagrams)
│   ├── technical_design.md             # Dokumen Arsitektur Teknis & AI Pipeline ini
│   ├── implementation_plan.md          # Roadmap Sprint Mingguan s.d. 29 Januari
│   └── diagrams\                       # (Opsional) Export gambar .png/.svg untuk laporan cetak
│
├── web\                                # Aplikasi Utama PHP Laravel 12
│   ├── app\
│   │   ├── Console\Commands\           # Break-Glass CLI (GrantSuperAdminCommand: prisma:grant-superadmin)
│   │   ├── Http\
│   │   │   ├── Controllers\            # Auth, Dashboard, Account, Division, Intern, Mentor, Logbook, Project, Evaluation, Archive
│   │   │   └── Middleware\             # EnsureUserIsActive, WorkflowGate, Security Headers
│   │   ├── Models\                     # User (5 role + Dual-Hat + lifecycle), Division, MentorProfile, InternProfile, DailyLogbook, InternProject, MonthlyEvaluation, MentorFeedback, InternshipLetter, GovernanceAuditLog, ActivityLog
│   │   ├── Policies\                   # UserManagementPolicy (hirarki kelola akun, rotasi, Smart Hard Delete)
│   │   ├── Services\                   # GovernanceAuditor, DashboardTodoService, InternshipService, FastApiAiService
│   │   └── Support\                    # PrismaAuthorization (12 Gates), DashboardNavigation
│   ├── database\
│   │   ├── migrations\                 # Skema PostgreSQL (termasuk divisions, governance_audit_logs, lifecycle columns pada users)
│   │   └── seeders\                    # DatabaseSeeder (5 akun demo organik per role, master divisi, kampus/jurusan, data uji)
│   ├── public\
│   │   └── assets\logos\               # Logo Resmi BPS & PRISMA
│   ├── resources\
│   │   ├── views\
│   │   │   ├── auth\                   # Login (dengan 5 akun uji organik saat APP_ENV=local)
│   │   │   ├── dashboard\              # Multi-Role Dashboard (Blade + Tailwind 4 + Alpine.js)
│   │   │   ├── marketing\              # Public SaaS Landing Page (home, tentang, fitur, panduan)
│   │   │   └── pdf\                    # Template cetak PDF (Logbook Bulanan)
│   │   └── css\app.css                 # Konfigurasi Tailwind CSS 4
│   ├── routes\
│   │   └── web.php                     # Rute Publik, Dashboard, CRUD Terproteksi, & Unduhan PDF Terproteksi
│   ├── storage\
│   │   └── app\private\                # Brankas Penyimpanan PDF Surat, CV, & Foto Terproteksi (di-ignore Git)
│   ├── tests\                          # PHPUnit 11.5 (RoleHierarchyAndLifecycleTest, PrismaDashboardAndRbacTest, InternWorkflowTest, dll.)
│   ├── .env.example                    # Template konfigurasi DB_CONNECTION=pgsql
│   ├── composer.json
│   └── package.json
│
├── ai-service\                         # [OPSIONAL / DEFERRED — TODO Audit #5] Microservice AI (Python FastAPI)
│   ├── app\
│   │   ├── main.py                     # Entrypoint FastAPI (Jika fitur opsional diaktifkan; membaca master kampus dari DB, bukan JSON statis)
│   │   ├── routers\
│   │   └── core\
│   ├── requirements.txt
│   └── Dockerfile
│
├── docker-compose.yml                  # Orkestrasi Laravel + FastAPI + PostgreSQL untuk Server BPS
├── .gitignore
└── README.md
```

---

## 4. Desain Pipeline Data Science & AI *(OPSIONAL / MENUNGGU PERSETUJUAN — TODO Audit #5)*

> [!NOTE]
> [!CAUTION]
> ### PERINGATAN KERAS UNTUK AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> Pipeline 4.2 (*Smart Entity Normalization*) dan Pipeline 4.3 (*Resume Screening & Mentor Matching*) **DIBEKUKAN / DILARANG DIKERJAKAN PADA MVP**.
> Unggah dokumen (surat pengajuan / CV) murni disimpan sebagai arsip PDF di *storage*. Seluruh input profil mahasiswa dan pemilihan kampus/jurusan/divisi dilakukan **secara manual** dari tabel master PostgreSQL (`institutions`, `majors`, `divisions`) tanpa auto-extract.
> 
> **SATU-SATUNYA pipeline AI/Data Science yang diimplementasikan pada FastAPI adalah Pipeline 4.1: Two-Way Review Sentiment & Keyword Analytics.**

### 4.1 Pipeline Utama AI (Wajib Dieksekusi): *Two-Way Review Sentiment & Keyword Analytics*
* **Tujuan:** Memberikan analisis sentimen otomatis dan ringkasan kata kunci kepuasan/keluhan kepada pimpinan BPS (`KEPALA_BPS`) pada modul evaluasi dua arah.
* **Tahapan Algoritma:**
  1. Menerima teks komentar ulasan (`comment_text`), nilai rating (`rating_overall`), dan arah ulasan (`direction`).
  2. Melakukan *text cleaning* (pembersihan karakter khusus, tokenisasi, stopword removal Bahasa Indonesia).
  3. Mengklasifikasikan polaritas ulasan menggunakan model NLP Bahasa Indonesia (*IndoBERT* ringan, *InSet Lexicon*, atau *VADER-ID*) menjadi `POSITIVE`, `NEUTRAL`, atau `NEGATIVE` beserta confidence score.
  4. Ekstraksi *keywords* utama (n-gram / TF-IDF) yang paling sering muncul (misal: *"bimbingan jelas"*, *"fasilitas wifi"*, *"ilmu bermanfaat"*, *"kurang koordinasi"*).
  5. Mengembalikan hasil analisis ke Laravel untuk disimpan di kolom `ai_sentiment` dan `ai_keywords` pada tabel `reviews`.

---

### 4.2 Pipeline Ditunda / Dibekukan: *Smart Entity Normalization*
* **Status:** 🚫 **[DIBEKUKAN / JANGAN DIEKSEKUSI PADA MVP]**
* **Deskripsi:** Deteksi *fuzzy matching* nama kampus/jurusan via `RapidFuzz`. Pada MVP, fitur ini digantikan 100% oleh input manual memilih dari *dropdown* master data di database PostgreSQL.

### 4.3 Pipeline Ditunda / Dibekukan: *Resume Screening & Mentor Matching*
* **Status:** 🚫 **[DIBEKUKAN / JANGAN DIEKSEKUSI PADA MVP]**
* **Deskripsi:** Ekstraksi otomatis teks PDF CV dan rekomendasi penempatan via TF-IDF/Cosine. Pada MVP, seleksi dan penempatan mentor dilakukan secara manual oleh Admin/Mentor BPS.

---

## 5. Kontrak API Internal (PHP Laravel $\leftrightarrow$ Python FastAPI)

Aplikasi utama Laravel memanggil *microservice* FastAPI menggunakan `Illuminate\Support\Facades\Http::timeout(5)` dengan mekanisme *try-catch graceful fallback* (apabila FastAPI tidak aktif, Laravel tetap menyimpan ulasan tanpa menggagalkan transaksi user):

### 5.1 Endpoint Aktif (Wajib Diimplementasikan)

#### `POST /api/v1/analyze-review`
* **Deskripsi:** Menganalisis sentimen dan kata kunci dari teks ulasan evaluasi dua arah.
* **Request Body:**
  ```json
  {
    "comment_text": "Pembimbing sangat ramah, bimbingan jelas, dan fasilitas kantor sangat memadai.",
    "rating_overall": 5,
    "direction": "INTERN_TO_MENTOR"
  }
  ```
* **Response Body (`200 OK`):**
  ```json
  {
    "sentiment": "POSITIVE",
    "confidence_score": 0.94,
    "keywords": ["pembimbing ramah", "bimbingan jelas", "fasilitas memadai"]
  }
  ```

---

### 5.2 Endpoint yang Dibekukan (JANGAN DIEKSEKUSI PADA MVP)

> [!CAUTION]
> Endpoint `/api/v1/normalize-entity` dan `/api/v1/screen-resume` di bawah ini **DIBEKUKAN / JANGAN DIEKSEKUSI**. Jangan membuat routing, controller, atau logika pemanggilannya di aplikasi.

* `POST /api/v1/normalize-entity` — **[DIBEKUKAN / JANGAN DIEKSEKUSI]**
* `POST /api/v1/screen-resume` — **[DIBEKUKAN / JANGAN DIEKSEKUSI]**

---

## 6. Implementasi Keamanan RBAC 5 Peran & Zero-Trust Blind Review

PRISMA memisahkan otorisasi terpusat ke dalam 3 lapisan di sisi server (`web/app/Support/PrismaAuthorization.php`, `web/app/Policies/UserManagementPolicy.php`, dan Eloquent Scopes pada model):

1. **Capability Gates (`PrismaAuthorization`, 6 Gates aktif):**
   * `users.manage-leadership` $\rightarrow$ khusus `SUPER_ADMIN` (buat/rotasi akun `KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`).
   * `users.manage-operational`, `divisions.manage`, `settings.manage-policy`, `interns.manage`, `mentors.manage` $\rightarrow$ `ADMIN` dan `SUPER_ADMIN` (`KEPALA_BPS` selalu ditolak `403`).
   * Otorisasi lingkup bimbingan (`canMentor()`, `supervisesIntern()`) dan privasi *Blind Review* (`isKepalaBps()`, `MentorFeedback::scopeAccessibleTo()`) ditegakkan langsung pada model & controller.

2. **Account Lifecycle Policy (`UserManagementPolicy`) & Audit (`GovernanceAuditor`):**
   * `SUPER_ADMIN` mengelola `KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`, `MENTOR`, dan `INTERN` (termasuk rotasi jabatan).
   * `ADMIN` hanya boleh mengelola `MENTOR` dan `INTERN`.
   * **Last Super Admin Guard:** Mencegah *self-demote*, penonaktifan, atau penghapusan `SUPER_ADMIN` aktif terakhir. Pemulihan darurat dilakukan via `php artisan prisma:grant-superadmin <email>`.
   * **Smart Hard Delete (`User::canBeHardDeleted()`):** Diizinkan hanya bila `last_login_at === null` dan seluruh relasi data (logbook, proyek, evaluasi, feedback, riwayat bimbingan, surat, log aktivitas/audit) berjumlah `0`. Akun aktif/historis wajib melalui **Offboarding** (`is_active = false`, `deactivated_at`, `deactivated_by`, `deactivation_reason`, + pencabutan sesi).

3. **Zero-Trust Blind Review Scope (`web/app/Models/MentorFeedback.php`):**

```php
<?php
// Pola Keamanan Query Aktual pada web/app/Models/MentorFeedback.php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class MentorFeedback extends Model
{
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        // 1. EKSKLUSIF Kepala BPS -> Melihat SEMUA Blind Review (tersegel maupun terbuka)
        if ($user->isKepalaBps()) {
            return $query;
        }

        // 2. Pembimbing (MENTOR murni atau Dual-Hat ADMIN/SUPER_ADMIN) -> HANYA umpan balik
        //    terhadap dirinya sendiri (tetap tersegel di layer isUnlockedFor sampai peserta selesai)
        if ($user->canMentor() && $user->mentorProfile) {
            return $query->where('mentor_id', $user->mentorProfile->id);
        }

        // 3. Peserta Magang -> HANYA umpan balik yang ditulisnya sendiri
        if ($user->isIntern() && $user->internProfile) {
            return $query->where('intern_id', $user->internProfile->id);
        }

        // 4. ADMIN / SUPER_ADMIN non-pembimbing (atau pembimbing lain) -> ZERO ACCESS
        return $query->whereRaw('1 = 0');
    }

    public function isUnlockedFor(User $user): bool
    {
        if ($user->isKepalaBps()) {
            return true;
        }

        if ($user->isIntern()) {
            return $this->intern_id === $user->internProfile?->id;
        }

        if ($user->canMentor() && $this->mentor_id === $user->mentorProfile?->id) {
            return $this->isUnsealedForMentor(); // Terbuka hanya setelah masa magang selesai
        }

        return false;
    }
}
```

Selain itu, `ActivityLog::scopeVisibleTo()` turut menyaring event `mentor_feedback_submitted` agar tidak bocor ke aliran aktivitas `ADMIN` maupun `SUPER_ADMIN` yang bukan penerima sah.
