# Technical Design Document (TDD)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.1 (Living Document — *Arsitektur PHP Laravel + Python FastAPI + PostgreSQL/DBeaver + Laragon 6/Docker*)  

Dokumen ini merinci arsitektur sistem secara teknis, struktur direktori *monorepo*, spesifikasi *pipeline Data Science / AI* di FastAPI, kontrak API (*API Specification*), mekanisme keamanan *Server-Side RBAC (Laravel Policy & Eloquent Scopes)*, serta konfigurasi lingkungan pengembangan lokal (**Laragon 6 + DBeaver**) dan *deployment* produksi (**Docker Compose**).

---

## 1. System Architecture Diagram

PRISMA menggunakan pola **Hybrid Service Architecture (PHP Laravel + Python FastAPI)**. Saat pengembangan lokal di Windows, sistem berjalan ringan melalui **Laragon 6 + PostgreSQL (DBeaver)**, sedangkan pada server internal BPS Kabupaten Banjar seluruh komponen dapat dijalankan di dalam satu jaringan terisolasi (`prisma-net`) via Docker Compose maupun *native server*:

```mermaid
flowchart LR
    subgraph Client ["Jaringan Lokal / Browser Pengguna"]
        Browser["Web Browser (Kepala BPS, Mentor, Anak Magang)"]
    end

    subgraph DevTools ["Database Manager (Local / Remote Admin)"]
        DBeaver["DBeaver GUI\n(Database Inspector & ERD)"]
    end

    subgraph ServerHost ["Lingkungan Eksekusi (Laragon 6 Local Dev / Docker Server BPS)"]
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
| **Frontend & SaaS UI** | **PHP 8.2+**, **Laravel 11/12**, **Blade**, **Livewire 3 (`wire:navigate`) / FilamentPHP**, **Alpine.js** | *Framework* utama untuk membangun *Public SaaS Landing Page* serta *Multi-Role Dashboard* modern bergaya SPA tanpa beban kompilasi JS berat. |
| **Styling & Design System** | **Tailwind CSS**, **Vite**, **Heroicons / Lucide Icons** | Sistem desain antarmuka modern yang dikustomisasi dengan palet warna resmi BPS (`#005596`, `#6CBE45`, `#F7941E`). |
| **Data Visualization** | **Chart.js / ApexCharts** (atau *Filament Chart Widgets*) | Menampilkan grafik statistik sebaran kampus/jurusan, kuota aktif, dan tren sentimen di *Executive Dashboard* Kepala BPS. |
| **Core Web Backend & Auth** | **Laravel Session Guard**, **Laravel Gates & Policies**, **Bcrypt / Argon2**, **CSRF Middleware** | Menangani operasi CRUD bisnis utama, autentikasi sesi tahan banting, *rate-limiting* login, serta *Server-Side RBAC Guard* untuk isolasi privasi *review*. |
| **Database, ORM, & DBMS** | **PostgreSQL 16**, **Laravel Eloquent ORM & Migrations**, **DBeaver** | Penyimpanan relasional utama (7 tabel + tipe `JSONB`), migrasi skema lintas platform, serta **DBeaver** sebagai GUI pengelolaan & inspeksi tabel. |
| **AI & DS Microservice** | **Python 3.11+**, **FastAPI**, **Uvicorn**, **Pydantic** | Layanan *microservice* REST API berkinerja tinggi khusus untuk menjalankan algoritma *Data Science & NLP* (berjalan di port internal `8001`). |
| **Entity Normalization (AI)** | **RapidFuzz** (*Levenshtein & Jaro-Winkler*) | Mendeteksi dan menstandarisasi anomali penulisan nama Universitas & Jurusan secara *real-time* saat entri/impor data. |
| **Resume Screening (AI)** | **PyMuPDF (`fitz`)**, **Scikit-Learn** (*TF-IDF & Cosine Similarity*) | Mengekstrak teks PDF CV pendaftar Maganghub dan menghitung skor rekomendasi penempatan Mentor/Fungsi BPS berbasis CPU. |
| **Sentiment Analytics (AI)** | **IndoNLP / InSet Lexicon**, **Pandas / NumPy** | Mengklasifikasikan sentimen ulasan (*Positif/Netral/Negatif*) dan mengekstrak kata kunci dari *review* dua arah. |
| **Local Dev & Deployment** | **Laragon 6** (Local Dev Windows), **Docker & Docker Compose** (Server BPS) | **Laragon 6** untuk menjalankan PHP/Apache secara ultra-ringan di laptop pengembang, dan **Docker Compose** untuk kemudahan *deployment* di server internal BPS. |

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
│   │   ├── Http\
│   │   │   ├── Controllers\            # Controller Landing Page, Auth, & Unduhan PDF Terproteksi
│   │   │   └── Middleware\             # RoleMiddleware & Security Headers
│   │   ├── Livewire\                   # (Atau Filament\) Komponen UI Interaktif Dashboard Multi-Role
│   │   ├── Models\                     # Model Eloquent (User, Institution, Major, MentorProfile, InternProfile, InternshipLetter, Review)
│   │   ├── Policies\                   # Aturan Otorisasi Ketat (ReviewPolicy, InternProfilePolicy, LetterPolicy)
│   │   └── Services\
│   │       └── FastApiAiService.php    # HTTP Client Service menuju Python FastAPI (+ Graceful Fallback)
│   ├── database\
│   │   ├── migrations\                 # Skema Tabel PostgreSQL (7 tabel utama)
│   │   └── seeders\                    # DatabaseSeeder (Akun Kepala BPS, Mentor, & Kamus Kampus Kalsel)
│   ├── public\
│   │   └── assets\logos\               # Logo Resmi BPS & PRISMA
│   ├── resources\
│   │   ├── views\
│   │   │   ├── marketing\              # Public SaaS Landing Page (Hero, About, Features, How to Use, FAQ)
│   │   │   ├── auth\                   # Halaman Login Resmi BPS
│   │   │   ├── dashboard\              # Halaman Sistem Internal Terproteksi RBAC (Executive, Mentor, Intern)
│   │   │   └── components\             # Komponen Blade Reusable bertema Biru/Hijau/Oranye BPS
│   │   └── css\app.css                 # Konfigurasi Tailwind CSS
│   ├── routes\
│   │   └── web.php                     # Definisi Rute Publik & Rute Terproteksi Middleware Auth/Role
│   ├── storage\
│   │   └── app\private\pdfs\           # Brankas Penyimpanan PDF Surat & CV Terproteksi (di-ignore Git)
│   ├── .env.example                    # Template konfigurasi DB_CONNECTION=pgsql & AI_SERVICE_URL
│   ├── composer.json
│   ├── tailwind.config.js
│   └── Dockerfile
│
├── ai-service\                         # Microservice Data Science & AI (Python FastAPI - Port 8001)
│   ├── app\
│   │   ├── main.py                     # Entrypoint FastAPI
│   │   ├── routers\
│   │   │   ├── entity_normalizer.py    # Endpoint normalisasi nama Universitas & Jurusan
│   │   │   ├── resume_screener.py      # Endpoint ekstraksi PDF CV & Mentor Matching
│   │   │   └── review_analyzer.py      # Endpoint analisis sentimen review dua arah
│   │   ├── core\
│   │   │   ├── fuzzy_matcher.py        # Algoritma RapidFuzz + Token Sort/Set Ratio
│   │   │   ├── tfidf_matcher.py        # Algoritma Scikit-Learn TF-IDF & Cosine Similarity
│   │   │   └── pdf_parser.py           # Ekstraktor teks PDF menggunakan PyMuPDF (fitz)
│   │   └── data\
│   │       └── master_entities.json    # Kamus referensi kampus & jurusan + sinonimnya
│   ├── requirements.txt
│   └── Dockerfile
│
├── docker-compose.yml                  # Orkestrasi Laravel + FastAPI + PostgreSQL untuk Server BPS
├── .gitignore
└── README.md
```

---

## 4. Desain Pipeline Data Science & AI (FastAPI Engine)

Bagian ini merupakan nilai jual akademik dan teknis utama proyek magang kamu sebagai *Data Scientist / AI Engineer*:

### 4.1 Pipeline 1: *Smart Entity Normalization* (Anti-Anomali Kampus & Jurusan)
* **Tujuan:** Mencegah duplikasi nama kampus/jurusan akibat ketikan bebas atau impor Excel (misal: `"ULM"`, `"Univ. Lambung Mangkurat"`, `"Universitas Lambung Mangkurat Banjarbaru"`).
* **Tahapan Algoritma:**
  1. **Text Preprocessing:** Mengubah teks ke huruf kecil (*case folding*), menghapus tanda baca, dan mengekspansi singkatan umum (`"univ"` $\rightarrow$ `"universitas"`, `"poltek"` $\rightarrow$ `"politeknik"`, `"tek."` $\rightarrow$ `"teknik"`).
  2. **Exact Alias Lookup:** Mencocokkan string ke array `aliases` pada kamus master (kompleksitas $O(1)$).
  3. **Hybrid Fuzzy Matching (`RapidFuzz`):** Jika tidak ditemukan di alias eksak, hitung kombinasi skor **Levenshtein Token Set Ratio** dan **Jaro-Winkler Similarity** terhadap seluruh `canonical_name`.
  4. **Thresholding Decision:**
     * Skor $\ge 85\%$: Otomatis dipetakan ke entitas baku (`AUTO_MAPPED`).
     * Skor $60\% - 84\%$: Ditandai sebagai `SUGGESTED` di UI Admin (*"Apakah maksud Anda: Universitas Lambung Mangkurat?"*).
     * Skor $< 60\%$: Ditawarkan untuk ditambahkan sebagai entitas kampus/jurusan baru.

### 4.2 Pipeline 2: *Resume Screening & Content-Based Mentor Matching*
* **Tujuan:** Menyaring berkas PDF CV (jalur Maganghub Kemnaker) dan merekomendasikan fungsi/mentor BPS yang paling cocok.
* **Tahapan Algoritma:**
  1. **PDF Text Extraction:** Menggunakan `PyMuPDF (fitz)` untuk mengekstrak teks bersih dari CV PDF dalam waktu `< 1 detik`.
  2. **Skill & Keyword Extraction:** Mencocokkan isi CV terhadap taksonomi keahlian BPS (Statistika, Analisis Data, Python/R, Web Development, Desain Grafis/Infografis, Administrasi/Kearsipan, Ekonomi/Neraca).
  3. **Vectorization & Cosine Similarity:**
     * Profil keahlian pelamar direpresentasikan sebagai vektor $\vec{u}$ dan profil kebutuhan tiap Fungsi/Mentor BPS sebagai vektor $\vec{v}$ menggunakan pembobotan **TF-IDF**.
     * Skor kecocokan dihitung dengan rumus *Cosine Similarity*:
       $$\text{Similarity}(\vec{u}, \vec{v}) = \frac{\vec{u} \cdot \vec{v}}{\|\vec{u}\| \|\vec{v}\|}$$
  4. **Quota-Aware Ranking:** Mengurutkan rekomendasi mentor berdasarkan gabungan skor kemiripan tertinggi dan ketersediaan kuota bimbingan (`current_active_interns < max_quota`).

### 4.3 Pipeline 3: *Two-Way Review Sentiment & Keyword Analytics*
* **Tujuan:** Memberikan ringkasan cepat kepada Kepala BPS mengenai kepuasan anak magang dan evaluasi mentor.
* **Tahapan Algoritma:**
  1. Menggabungkan skor kuantitatif rubrik (skala 1–5) dengan analisis leksikon bahasa Indonesia (*InSet Lexicon / IndoNLP* + *TF-IDF Bigram Extraction*) pada kolom komentar teks.
  2. Menghasilkan label `POSITIVE`, `NEUTRAL`, atau `NEGATIVE` beserta kata kunci yang paling sering muncul (misal: *"bimbingan jelas"*, *"fasilitas wifi"*, *"ilmu bermanfaat"*).

---

## 5. Kontrak API Internal (PHP Laravel $\leftrightarrow$ Python FastAPI)

Aplikasi utama Laravel memanggil *microservice* FastAPI menggunakan `Illuminate\Support\Facades\Http::timeout(8)` dengan mekanisme *try-catch graceful fallback* (apabila FastAPI tidak aktif, Laravel tetap mengizinkan input manual):

### `POST /api/v1/normalize-entity`
* **Request Body:**
  ```json
  {
    "raw_institution": "Univ. Lambung Mangkurat Bjb",
    "raw_major": "S1 Tek. Informatika"
  }
  ```
* **Response Body (`200 OK`):**
  ```json
  {
    "institution": {
      "canonical_name": "Universitas Lambung Mangkurat",
      "confidence": 94.5,
      "status": "AUTO_MAPPED"
    },
    "major": {
      "canonical_name": "Teknik Informatika",
      "category": "IT",
      "confidence": 96.0,
      "status": "AUTO_MAPPED"
    }
  }
  ```

### `POST /api/v1/screen-resume`
* **Request:** `multipart/form-data` (`file`: CV.pdf, `major`: string)
* **Response Body (`200 OK`):**
  ```json
  {
    "extracted_skills": ["Python", "PHP Laravel", "PostgreSQL", "Analisis Data"],
    "overall_fit_score": 88.5,
    "recommended_divisions": [
      { "division": "IPDS", "match_score": 92.0, "reason": "Kuat di Web Dev (Laravel) & Python" },
      { "division": "Statistik Sosial", "match_score": 74.0, "reason": "Memiliki dasar olah data" }
    ]
  }
  ```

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
        return match ($user->role) {
            'SUPER_ADMIN' => true,
            'MENTOR'      => $review->mentor?->user_id === $user->id,
            'INTERN'      => $review->intern?->user_id === $user->id,
            default       => false,
        };
    }
}
```
Dengan pola ganda (*Query Scope* + *Policy*) di atas, meskipun seorang Mentor mencoba memanipulasi parameter ID di URL *browser*, Laravel otomatis mengembalikan `403 Forbidden` dan database PostgreSQL hanya akan mengembalikan data bimbingannya sendiri.
