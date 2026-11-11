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
| **Public SaaS Landing UI** | **PHP 8.2+**, **Laravel 11/12**, **Blade**, **Livewire 3 (`wire:navigate`)**, **Alpine.js** | *Framework* untuk membangun **Public SaaS Landing Page** (*Hero, About, Features, How to Use, FAQ*) sebelum halaman Login. |
| **Admin & Multi-Role Dashboard UI** | **FilamentPHP v3** | Panel manajemen internal & *Executive Dashboard* untuk 3 *Role* (`SUPER_ADMIN`, `MENTOR`, `INTERN`) — mencakup tabel CRUD, filter, *upload* arsip PDF, form *Blind Review*, dan *Chart Widgets*. |
| **Styling & Design System** | **Tailwind CSS**, **Vite**, **Heroicons / Lucide Icons** | Sistem desain antarmuka modern yang dikustomisasi dengan palet warna resmi BPS (`#005596`, `#6CBE45`, `#F7941E`). |
| **Data Visualization** | **Filament Chart Widgets** (Chart.js / ApexCharts) | Menampilkan grafik statistik sebaran kampus/jurusan, kuota aktif (irisan tanggal), dan statistik *review* di *Executive Dashboard* Kepala BPS. |
| **Core Web Backend & Auth** | **Laravel Session Guard (Email Login)**, **Laravel Gates & Policies**, **Bcrypt / Argon2**, **CSRF Middleware** | Menangani operasi CRUD bisnis utama, autentikasi berbasis **Email**, serta *Server-Side RBAC & Blind Review Guard*. |
| **Database, ORM, & DBMS** | **PostgreSQL 16**, **Laravel Eloquent ORM & Migrations** (`bigint id`), **DBeaver** | Penyimpanan relasional utama (menggunakan `id()` integer standar, bukan UUID; *Single Source of Truth* untuk master kampus/jurusan), serta **DBeaver** sebagai GUI pengelolaan. |
| **AI & DS Microservice (Opsional / Deferred)** | **Python 3.11+**, **FastAPI**, **RapidFuzz**, **PyMuPDF**, **Scikit-Learn** | *(Fitur Opsional / Menunggu Persetujuan — TODO Audit #5)* Layanan tambahan untuk analitik/rekomendasi apabila disetujui untuk diimplementasikan pada tahap lanjut. |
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
> **CATATAN KEPUTUSAN ARSITEKTUR (Deferred / Optional Feature):**  
> Sesuai evaluasi *lazy senior engineering* (`/ponytail`), fitur ekstraksi PDF otomatis untuk mengisi form mahasiswa dan *microservice* AI FastAPI di bawah ini **diposisikan sebagai fitur opsional (tahap lanjut)** dan **tidak wajib dipakai dalam waktu dekat**.  
> - **Untuk MVP & Operasional Inti:** Input data mahasiswa, surat, dan pemilihan kampus/jurusan dilakukan **secara manual** menggunakan master tabel PostgreSQL (`institutions` & `majors`) di FilamentPHP. File `master_entities.json` statis **dihapus** agar tidak terjadi *split-brain data*.  
> - **Pertimbangan Best Practice (Untuk bahan keputusan MKA terkait Bug Audit #5):**  
>   1. **Jika hanya butuh fitur jalan cepat di produksi BPS:** Gunakan fungsi bawaan PHP/PostgreSQL langsung di dalam Laravel (misal: `SELECT ... WHERE canonical_name ILIKE '%...'` atau Filament `Select::make('institution_id')->searchable()->createOptionForm(...)`). Anda menghemat 1 container Docker penuh dan 0 risiko gagal jaringan antar-servis.  
>   2. **Jika tetap butuh unsur Python/Data Science untuk syarat nilai akademis laporan magang MKA:** Baru aktifkan `ai-service` FastAPI khusus untuk 1 fitur analitik yang paling berdampak (misal: *Review Sentiment & Keyword Analytics* atau *Mentor Matching*), dengan mengambil referensi data langsung dari PostgreSQL.

### 4.1 Pipeline 1 (Opsional): *Smart Entity Normalization* (Anti-Anomali Kampus & Jurusan)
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
