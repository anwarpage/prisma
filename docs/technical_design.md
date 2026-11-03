# Technical Design Document (TDD)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.0 (Living Document)  

Dokumen ini merinci arsitektur sistem secara teknis, struktur direktori *monorepo*, spesifikasi *pipeline Data Science / AI* di FastAPI, kontrak API (*API Specification*), mekanisme keamanan *Server-Side RBAC*, serta konfigurasi *deployment* menggunakan Docker.

---

## 1. System Architecture Diagram

PRISMA menggunakan pola **Containerized Hybrid Microservice Architecture**. Seluruh komponen berjalan di dalam satu jaringan terisolasi (`prisma-net`) pada server internal BPS Kabupaten Banjar:

```mermaid
flowchart LR
    subgraph Client ["Jaringan Lokal / Browser Pengguna"]
        Browser["Web Browser (Kepala BPS, Mentor, Anak Magang)"]
    end

    subgraph DockerHost ["Server Internal BPS Kab. Banjar (Docker Compose)"]
        direction TB
        NextApp["Next.js 15 Fullstack App\n(UI + Server Actions + Auth.js)\nPort: 3000"]
        FastAPI["Python FastAPI Service\n(AI / NLP / Resume & Entity Engine)\nPort: 8000 (Internal)"]
        Postgres[("PostgreSQL 16 Database\nPort: 5432 (Internal)")]
        Storage[["Docker Volume:\n/app/storage/pdfs\n(Protected PDF Archive)"]]

        NextApp -->|"Prisma ORM (TCP)"| Postgres
        NextApp -->|"REST API (HTTP JSON/Multipart)"| FastAPI
        NextApp -->|"Read/Write Stream"| Storage
    end

    Browser -->|"HTTP / HTTPS"| NextApp
```

---

## 2. Struktur Folder Repository (`D:\prisma`)

Seluruh kode sumber, layanan AI, dan dokumentasi disimpan dalam satu repositori terpadu (*Monorepo*) agar mudah dikelola di GitHub dan mudah di-*deploy* ke server BPS:

```text
D:\prisma\
├── docs\                               # Seluruh dokumen rekayasa perangkat lunak & diagram
│   ├── prd.md                          # Product Requirements Document (+ Justifikasi Fitur)
│   ├── srs.md                          # Software Requirements Specification
│   ├── adr.md                          # Architecture Decision Records
│   ├── brand_guidelines.md             # Palet Warna BPS, Font, dan Aturan Visual
│   ├── analysis_design.md              # ERD, User Flow, RBAC Matrix (Mermaid Diagrams)
│   ├── technical_design.md             # Dokumen Arsitektur Teknis & AI Pipeline ini
│   ├── implementation_plan.md          # Roadmap Sprint Mingguan s.d. 29 Januari
│   └── diagrams\                       # (Opsional) Export gambar .png/.svg untuk laporan cetak
│
├── web\                                # Aplikasi Utama Next.js (TypeScript)
│   ├── prisma\
│   │   ├── schema.prisma               # Skema Database PostgreSQL
│   │   └── seed.ts                     # Data awal (Akun Kepala BPS, Kamus Kampus Kalimantan Selatan)
│   ├── public\
│   │   └── assets\logos\               # Logo BPS & PRISMA
│   ├── src\
│   │   ├── app\                        # Next.js App Router (Dashboard, Peserta, Arsip, Review)
│   │   ├── components\                 # UI Components (shadcn/ui dengan tema Biru/Hijau/Oranye BPS)
│   │   ├── lib\                        # Auth configuration, Prisma client, AI API client
│   │   └── actions\                    # Server Actions (CRUD dengan proteksi RBAC ketat)
│   └── Dockerfile
│
├── ai-service\                         # Microservice Data Science & AI (Python FastAPI)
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
├── storage\                            # Volume lokal untuk menyimpan PDF Surat & CV (di-ignore Git)
├── docker-compose.yml                  # Orkestrasi Next.js + FastAPI + PostgreSQL
├── .gitignore
└── README.md
```

---

## 3. Desain Pipeline Data Science & AI (FastAPI Engine)

Bagian ini merupakan nilai jual akademik dan teknis utama proyek magang kamu sebagai *Data Scientist / AI Engineer*:

### 3.1 Pipeline 1: *Smart Entity Normalization* (Anti-Anomali Kampus & Jurusan)
* **Tujuan:** Mencegah duplikasi nama kampus/jurusan akibat ketikan bebas atau impor Excel (misal: `"ULM"`, `"Univ. Lambung Mangkurat"`, `"Universitas Lambung Mangkurat Banjarbaru"`).
* **Tahapan Algoritma:**
  1. **Text Preprocessing:** Mengubah teks ke huruf kecil (*case folding*), menghapus tanda baca, dan mengekspansi singkatan umum (`"univ"` $\rightarrow$ `"universitas"`, `"poltek"` $\rightarrow$ `"politeknik"`, `"tek."` $\rightarrow$ `"teknik"`).
  2. **Exact Alias Lookup:** Mencocokkan string ke array `aliases` pada kamus master (kompleksitas $O(1)$).
  3. **Hybrid Fuzzy Matching (`RapidFuzz`):** Jika tidak ditemukan di alias eksak, hitung kombinasi skor **Levenshtein Token Set Ratio** dan **Jaro-Winkler Similarity** terhadap seluruh `canonical_name`.
  4. **Thresholding Decision:**
     * Skor $\ge 85\%$: Otomatis dipetakan ke entitas baku (`AUTO_MAPPED`).
     * Skor $60\% - 84\%$: Ditandai sebagai `SUGGESTED` di UI Admin (*"Apakah maksud Anda: Universitas Lambung Mangkurat?"*).
     * Skor $< 60\%$: Ditawarkan untuk ditambahkan sebagai entitas kampus/jurusan baru.

### 3.2 Pipeline 2: *Resume Screening & Content-Based Mentor Matching*
* **Tujuan:** Menyaring berkas PDF CV (jalur Maganghub Kemnaker) dan merekomendasikan fungsi/mentor BPS yang paling cocok.
* **Tahapan Algoritma:**
  1. **PDF Text Extraction:** Menggunakan `PyMuPDF (fitz)` untuk mengekstrak teks bersih dari CV PDF dalam waktu `< 1 detik`.
  2. **Skill & Keyword Extraction:** Mencocokkan isi CV terhadap taksonomi keahlian BPS (Statistika, Analisis Data, Python/R, Web Development, Desain Grafis/Infografis, Administrasi/Kearsipan, Ekonomi/Neraca).
  3. **Vectorization & Cosine Similarity:**
     * Profil keahlian pelamar direpresentasikan sebagai vektor $\vec{u}$ dan profil kebutuhan tiap Fungsi/Mentor BPS sebagai vektor $\vec{v}$ menggunakan pembobotan **TF-IDF**.
     * Skor kecocokan dihitung dengan rumus *Cosine Similarity*:
       $$\text{Similarity}(\vec{u}, \vec{v}) = \frac{\vec{u} \cdot \vec{v}}{\|\vec{u}\| \|\vec{v}\|}$$
  4. **Quota-Aware Ranking:** Mengurutkan rekomendasi mentor berdasarkan gabungan skor kemiripan tertinggi dan ketersediaan kuota bimbingan (`current_active_interns < max_quota`).

### 3.3 Pipeline 3: *Two-Way Review Sentiment & Keyword Analytics*
* **Tujuan:** Memberikan ringkasan cepat kepada Kepala BPS mengenai kepuasan anak magang dan evaluasi mentor.
* **Tahapan Algoritma:**
  1. Menggabungkan skor kuantitatif rubrik (skala 1–5) dengan analisis leksikon bahasa Indonesia (*InSet Lexicon / IndoNLP* + *TF-IDF Bigram Extraction*) pada kolom komentar teks.
  2. Menghasilkan label `POSITIVE`, `NEUTRAL`, atau `NEGATIVE` beserta kata kunci yang paling sering muncul (misal: *"bimbingan jelas"*, *"fasilitas wifi"*, *"ilmu bermanfaat"*).

---

## 4. Kontrak API Internal (Next.js $\leftrightarrow$ FastAPI)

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
    "extracted_skills": ["Python", "Next.js", "PostgreSQL", "Analisis Data"],
    "overall_fit_score": 88.5,
    "recommended_divisions": [
      { "division": "IPDS", "match_score": 92.0, "reason": "Kuat di Web Dev & Python" },
      { "division": "Statistik Sosial", "match_score": 74.0, "reason": "Memiliki dasar olah data" }
    ]
  }
  ```

---

## 5. Implementasi Keamanan Privasi Review Dua Arah (Kode Pola RBAC)

Untuk menjamin syarat mutlak dari mentor BPS bahwa **Mentor tidak boleh melihat review milik Mentor lain**, sedangkan **Kepala BPS bisa melihat semua**, setiap pemanggilan data *review* di Next.js wajib melewati fungsi *Server Guard* berikut:

```typescript
// Pola Keamanan Query di Server Action Next.js (src/actions/review-actions.ts)
export async function getReviewsForCurrentUser(sessionUser: SessionUser) {
  // 1. Jika Kepala BPS (SUPER_ADMIN) -> Bisa melihat SEMUA review tanpa filter pembatas
  if (sessionUser.role === "SUPER_ADMIN") {
    return await prisma.review.findMany({
      include: { intern: true, mentor: true },
      orderBy: { createdAt: "desc" },
    });
  }

  // 2. Jika Mentor BPS (MENTOR) -> HANYA boleh melihat review yang mentorId-nya adalah dirinya sendiri
  if (sessionUser.role === "MENTOR") {
    return await prisma.review.findMany({
      where: { mentor: { userId: sessionUser.id } },
      include: { intern: true },
      orderBy: { createdAt: "desc" },
    });
  }

  // 3. Jika Anak Magang (INTERN) -> HANYA boleh melihat review yang internId-nya adalah dirinya sendiri
  if (sessionUser.role === "INTERN") {
    return await prisma.review.findMany({
      where: { intern: { userId: sessionUser.id } },
      include: { mentor: true },
      orderBy: { createdAt: "desc" },
    });
  }

  throw new Error("Unauthorized Access");
}
```
Dengan pola di atas, meskipun seorang Mentor mencoba memanipulasi URL di *browser*, database tetap hanya akan mengembalikan data bimbingannya sendiri.
