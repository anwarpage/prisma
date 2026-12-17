# Technical Design Document (TDD)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.2 (Living Document — *Spesifikasi Endpoint Analisis Sentimen & Pembekuan Pipeline AI Non-Sentimen*)  

Dokumen ini merinci arsitektur sistem secara teknis, struktur direktori *monorepo*, spesifikasi *pipeline Data Science / AI* di FastAPI, kontrak API (*API Specification*), mekanisme keamanan *Server-Side RBAC (Laravel Policy & Eloquent Scopes)*, serta konfigurasi lingkungan pengembangan lokal (**PHP Standalone + PostgreSQL + DBeaver**) dan *deployment* produksi (**Docker Compose**).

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
        LaravelApp["PHP Laravel 11/12 Fullstack App\n(Blade + Livewire/Filament + Policy RBAC)\nPort: 80 / 8000"]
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
| **Public SaaS Landing UI** | **PHP 8.2+**, **Laravel 11/12**, **Blade**, **Livewire 3 (`wire:navigate`)**, **Alpine.js** | *Framework* untuk membangun **Public SaaS Landing Page** (*Hero, About, Features, How to Use, FAQ*) sebelum halaman Login. |
| **Admin & Multi-Role Dashboard UI** | **FilamentPHP v3** | Panel manajemen internal & *Executive Dashboard* untuk 3 *Role* (`SUPER_ADMIN`, `MENTOR`, `INTERN`) — mencakup tabel CRUD, filter, *upload* arsip PDF, form *Blind Review*, dan *Chart Widgets*. |
| **Styling & Design System** | **Tailwind CSS**, **Vite**, **Tabler Icons (Blade Icons)** | Sistem desain antarmuka modern yang dikustomisasi dengan palet warna resmi BPS (`#005596`, `#6CBE45`, `#F7941E`). |
| **Data Visualization** | **Filament Chart Widgets** (Chart.js / ApexCharts) | Menampilkan grafik statistik sebaran kampus/jurusan, kuota aktif (irisan tanggal), dan statistik *review* di *Executive Dashboard* Kepala BPS. |
| **Core Web Backend & Auth** | **Laravel Session Guard (Email Login)**, **Laravel Gates & Policies**, **Bcrypt / Argon2**, **CSRF Middleware** | Menangani operasi CRUD bisnis utama, autentikasi berbasis **Email**, serta *Server-Side RBAC & Blind Review Guard*. |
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
├── web\                                # Aplikasi Utama PHP Laravel 11/12
│   ├── app\
│   │   ├── Enums\                      # Enum Role (SuperAdmin, Mentor, Intern) & Status Magang
│   │   ├── Filament\                   # Panel Dashboard Internal Multi-Role (Resources, Widgets, Pages)
│   │   ├── Http\
│   │   │   ├── Controllers\            # Controller Landing Page & Unduhan PDF Terproteksi
│   │   │   └── Middleware\             # RoleMiddleware & Security Headers
│   │   ├── Livewire\                   # Komponen Interaktif khusus Public SaaS Landing Page
│   │   ├── Models\                     # Model Eloquent (User, Institution, Major, MentorProfile, InternProfile, InternshipLetter, Review)
│   │   ├── Policies\                   # Aturan Otorisasi & Blind Review (ReviewPolicy, InternProfilePolicy, LetterPolicy)
│   │   └── Services\
│   │       ├── InternshipService.php   # Logika perhitungan kuota irisan tanggal & penyelesaian sesuai jadwal surat
│   │       └── FastApiAiService.php    # (Opsional / Deferred) HTTP Client menuju Python FastAPI
│   ├── database\
│   │   ├── migrations\                 # Skema Tabel PostgreSQL (bigint id(), UNIQUE(intern_id, direction) pada reviews)
│   │   └── seeders\                    # DatabaseSeeder (Akun Kepala BPS, Mentor, & Master Kampus Kalsel di DB)
│   ├── public\
│   │   └── assets\logos\               # Logo Resmi BPS & PRISMA
│   ├── resources\
│   │   ├── views\
│   │   │   ├── marketing\              # Public SaaS Landing Page (Blade + Livewire: Hero, About, Features, How to Use, FAQ)
│   │   │   └── components\             # Komponen Blade Reusable bertema Biru/Hijau/Oranye BPS
│   │   └── css\app.css                 # Konfigurasi Tailwind CSS
│   ├── routes\
│   │   └── web.php                     # Definisi Rute Publik & Rute Unduhan PDF Terproteksi
│   ├── storage\
│   │   └── app\private\pdfs\           # Brankas Penyimpanan PDF Surat & CV Terproteksi (di-ignore Git)
│   ├── .env.example                    # Template konfigurasi DB_CONNECTION=pgsql
│   ├── composer.json
│   ├── tailwind.config.js
│   └── Dockerfile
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
> Unggah dokumen (surat pengajuan / CV) murni disimpan sebagai arsip PDF di *storage*. Seluruh input profil mahasiswa dan pemilihan kampus/jurusan dilakukan **secara manual** dari tabel master PostgreSQL (`institutions` & `majors`) di FilamentPHP tanpa auto-extract.
> 
> **SATU-SATUNYA pipeline AI/Data Science yang diimplementasikan pada FastAPI adalah Pipeline 4.1: Two-Way Review Sentiment & Keyword Analytics.**

### 4.1 Pipeline Utama AI (Wajib Dieksekusi): *Two-Way Review Sentiment & Keyword Analytics*
* **Tujuan:** Memberikan analisis sentimen otomatis dan ringkasan kata kunci kepuasan/keluhan kepada pimpinan BPS (`SUPER_ADMIN`) pada modul evaluasi dua arah.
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

## 6. Implementasi Keamanan Privasi Review Dua Arah (Kode Pola RBAC Laravel)

Untuk menjamin syarat mutlak dari mentor BPS bahwa **Mentor tidak boleh melihat review milik Mentor lain**, sedangkan **Kepala BPS bisa melihat semua**, pemanggilan data *review* di Laravel dikunci menggunakan kombinasi **Eloquent Local Scope (`scopeVisibleTo`)** pada model `Review` dan **`ReviewPolicy`**:

```php
<?php
// Pola Keamanan Query di Model Eloquent Laravel (web/app/Models/Review.php)
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    /**
     * Scope RBAC ketat untuk memfilter visibilitas Review Dua Arah di level Server.
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        // 1. Jika Kepala BPS (SUPER_ADMIN) -> Bisa melihat SEMUA review tanpa filter pembatas
        if ($user->role === 'SUPER_ADMIN') {
            return $query->with(['intern.user', 'mentor.user'])->latest();
        }

        // 2. Jika Mentor BPS (MENTOR) -> HANYA boleh melihat review yang melibatkan dirinya sendiri
        if ($user->role === 'MENTOR') {
            return $query->whereHas('mentor', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['intern.user'])->latest();
        }

        // 3. Jika Anak Magang (INTERN) -> HANYA boleh melihat review yang melibatkan dirinya sendiri
        if ($user->role === 'INTERN') {
            return $query->whereHas('intern', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['mentor.user'])->latest();
        }

        abort(403, 'Akses tidak sah.');
    }
}
```

Dan dilengkapi dengan proteksi otorisasi per baris pada `web/app/Policies/ReviewPolicy.php`:

```php
<?php
namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function view(User $user, Review $review): bool
    {
        if ($user->role === 'SUPER_ADMIN') {
            return true;
        }

        // Blind Review (Airbnb/Upwork style): Review dari lawan bicara hanya terbuka
        // setelah KEDUA pihak (INTERN & MENTOR) sama-sama sudah mengisi review pada periode tersebut.
        $bothSubmitted = Review::where('intern_id', $review->intern_id)->count() >= 2;

        return match ($user->role) {
            'MENTOR' => $review->mentor?->user_id === $user->id
                && ($review->direction === 'MENTOR_TO_INTERN' || $bothSubmitted),
            'INTERN' => $review->intern?->user_id === $user->id
                && ($review->direction === 'INTERN_TO_MENTOR' || $bothSubmitted),
            default  => false,
        };
    }
}
```
Dengan pola ganda (*Query Scope* + *Blind Review Policy* + `UNIQUE(intern_id, direction)`) di atas, mentor tidak bisa mengintip *review* mentor lain, pasangan bimbingan tidak bisa saling menyontek nilai sebelum sama-sama mengisi, dan tombol *submit* yang diklik berkali-kali tidak akan menduplikasi data.
