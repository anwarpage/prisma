# System Analysis & Design Document
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.1 (Living Document — *Diperbarui untuk Arsitektur PHP Laravel + Python FastAPI + PostgreSQL*)  

Dokumen ini menjabarkan pemodelan analisis sistem, alur kerja pengguna (*User Flow*), matriks kontrol akses, diagram alur proses bisnis (*Activity/Sequence Flow*), serta rancangan basis data (*Entity Relationship Diagram / ERD*) menggunakan standar *Diagram-as-Code* (Mermaid) yang otomatis ter-render di GitHub dan editor Markdown.

---

## 1. Analisis Aktor & Matriks Hak Akses (RBAC Matrix)

Sistem PRISMA memiliki 3 aktor utama dengan batasan visibilitas data yang dirancang khusus untuk lingkungan birokrasi BPS Kabupaten Banjar:

| Modul / Fitur | `INTERN` (Anak Magang) | `MENTOR` (Admin / Pembimbing BPS) | `SUPER_ADMIN` (Kepala BPS) |
| :--- | :---: | :---: | :---: |
| **Login & Profil Pribadi** | ✅ (Miliknya sendiri) | ✅ (Miliknya sendiri) | ✅ (Semua akun) |
| **Input & Edit Data Peserta Magang** | ✏️ (Melengkapi profil & projek sendiri) | ✅ (CRUD penuh semua peserta) | 👁️ (View / Oversight) |
| **Unggah & Arsip Surat Pengajuan (PDF)** | 👁️ (Unduh surat miliknya) | ✅ (Unggah & Kelola Arsip Surat) | 👁️ (Lihat & Unduh semua surat) |
| **AI Normalisasi Kampus & Jurusan** | Otomatis saat pilih kampus/jurusan | ✅ (Konfirmasi & kelola kamus baku) | 👁️ (Lihat hasil pengelompokan) |
| **AI Resume Screening & Mentor Matching** | ❌ (Tidak punya akses) | ✅ (Jalankan screening & penempatan) | 👁️ (Lihat statistik kecocokan) |
| **Memberi Review ke Anak Magang** | ❌ | ✅ (**Hanya anak bimbingannya sendiri**) | ❌ |
| **Memberi Review ke Mentor** | ✅ (**Hanya ke mentornya sendiri**) | ❌ | ❌ |
| **Melihat Hasil Review Dua Arah** | 🔒 **Hanya pasangan dirinya $\leftrightarrow$ mentornya** | 🔒 **Hanya pasangan dirinya $\leftrightarrow$ anak bimbingannya** *(Mentor lain terblokir)* | 🔓 **Bisa melihat SEMUA review dari seluruh Mentor & Anak Magang** |
| **Executive Analytics & Sentiment** | ❌ | 📊 (Statistik Kuota & Kampus) | ✅ (Full Executive & Sentiment Dashboard) |

---

## 2. User Flow & Business Process Diagrams

### 2.1 Alur Penerimaan & Pencatatan Peserta (Dual-Track: Kampus Mandiri vs Maganghub)
Diagram berikut menjelaskan bagaimana peserta dari dua jalur masuk yang berbeda dicatat ke dalam sistem PRISMA oleh Admin/Mentor BPS:

```mermaid
flowchart TD
    Start(["Berkas Magang Masuk ke BPS Kab. Banjar"]) --> Track{"Jalur Masuk Peserta?"}

    %% Jalur Mandiri Kampus
    Track -->|"1. Jalur Mandiri (Kampus/Sekolah)"| CheckQuota["Admin Cek Dashboard Kapasitas & Kuota Aktif di PRISMA"]
    CheckQuota --> QuotaAvail{"Kapasitas Tersedia?"}
    QuotaAvail -->|"Tidak"| Reject["Tolak / Tawarkan Periode Bulan Lain"]
    QuotaAvail -->|"Ya"| UploadLetter["Admin Unggah PDF Surat Pengajuan Kampus & Input Biodata"]

    %% Jalur Maganghub Kemnaker
    Track -->|"2. Jalur Maganghub Kemnaker"| UploadCV["Admin Unggah Berkas CV (PDF) / Data Pelamar ke PRISMA"]
    UploadCV --> AIScreen["FastAPI Engine: Ekstraksi Skill & Hitung Skor Kecocokan (TF-IDF / Cosine)"]
    AIScreen --> Interview["Seleksi Berkas & Wawancara Singkat"]
    Interview --> PassCheck{"Lulus Seleksi?"}
    PassCheck -->|"Tidak"| RejectKemnaker["Tidak Diterima di Batch Ini"]
    PassCheck -->|"Ya"| UploadLetter

    %% Normalisasi & Penempatan
    UploadLetter --> AINorm["FastAPI Engine: Smart Entity Normalization (Cek Anomali Nama Kampus & Jurusan)"]
    AINorm --> AIMatch["FastAPI Engine: Rekomendasi Penempatan Fungsi/Tim & Mentor Pembimbing"]
    AIMatch --> AssignMentor["Admin Menetapkan Mentor & Membuat Akun Peserta (INTERN)"]
    AssignMentor --> Active(["Status Peserta: ACTIVE (Masa Magang Berjalan)"])
```

---

### 2.2 Alur Evaluasi Dua Arah Berprivasi (*Two-Way Review Sequence*)
Diagram urutan (*Sequence Diagram*) ini menunjukkan bagaimana sistem melindungi privasi evaluasi antar-mentor sekaligus membuka visibilitas penuh kepada Kepala BPS:

```mermaid
sequenceDiagram
    autonumber
    actor Intern as Anak Magang (INTERN)
    actor MentorA as Mentor A (Pembimbingnya)
    actor MentorB as Mentor B (Mentor Lain)
    actor Kepala as Kepala BPS (SUPER_ADMIN)
    participant Web as Laravel Server (Auth & Policy Guard)
    participant AI as FastAPI (Sentiment Engine)
    participant DB as PostgreSQL (via Eloquent ORM)

    Note over Intern, MentorA: Akhir Masa Magang (Pengisian Projek & Evaluasi)
    Intern->>Web: Unggah Link/Laporan Proyek Akhir Magang
    Web->>DB: Update project_title & project_url

    Intern->>Web: Kirim Review & Rating untuk Mentor A
    Web->>AI: POST /api/v1/analyze-review (Klasifikasi Sentimen Ulasan)
    AI-->>Web: Return { sentiment: "POSITIVE", keywords: [...] }
    Web->>DB: Simpan Review (reviewer: INTERN, mentor_id: MentorA)

    MentorA->>Web: Kirim Review & Rubrik Nilai untuk Anak Magang
    Web->>DB: Simpan Review (reviewer: MENTOR, intern_id: Intern)

    Note over Intern, DB: Pengecekan Privasi Silang (Strict Server-Side RBAC)
    MentorA->>Web: Request Lihat Review Bimbingannya
    Web->>DB: SELECT * FROM reviews WHERE mentor_id = MentorA.id
    DB-->>MentorA: Tampilkan Review (Intern <-> Mentor A)

    MentorB->>Web: Coba Akses Review milik Mentor A
    Web-->>MentorB: 403 Forbidden / Filter Query Kosong (Ditolak Server!)

    Kepala->>Web: Buka Executive Monitoring Review
    Web->>DB: SELECT * FROM reviews (Tanpa Filter Pembatas Mentor)
    DB-->>Kepala: Tampilkan Seluruh Review (Mentor A, Mentor B, dst) + Grafik Sentimen
```

---

## 3. Entity Relationship Diagram (ERD)

Berikut adalah rancangan skema relasional basis data PostgreSQL untuk PRISMA yang mendukung:
1. Satu **Surat Pengajuan Kampus** dapat menaungi **banyak Anak Magang** sekaligus (misal: 1 surat dari kampus berisi 3 mahasiswa).
2. Normalisasi **Universitas (`institutions`)** dan **Jurusan (`majors`)** menggunakan tabel master + daftar alias (`aliases`) agar bebas dari anomali ketikan.
3. Relasi **Review Dua Arah (`reviews`)** yang mengikat pasangan `intern_id` dan `mentor_id`.

```mermaid
erDiagram
    USERS ||--o| MENTOR_PROFILES : "has (if role=MENTOR)"
    USERS ||--o| INTERN_PROFILES : "has (if role=INTERN)"
    INSTITUTIONS ||--o{ INTERN_PROFILES : "originates from"
    INSTITUTIONS ||--o{ INTERNSHIP_LETTERS : "sends"
    MAJORS ||--o{ INTERN_PROFILES : "studies in"
    INTERNSHIP_LETTERS ||--o{ INTERN_PROFILES : "covers (1 letter to N interns)"
    MENTOR_PROFILES ||--o{ INTERN_PROFILES : "supervises"
    INTERN_PROFILES ||--o{ REVIEWS : "involved in"
    MENTOR_PROFILES ||--o{ REVIEWS : "involved in"

    USERS {
        uuid id PK
        string name
        string email UK
        string password_hash
        enum role "SUPER_ADMIN | MENTOR | INTERN"
        boolean is_active
        timestamp created_at
    }

    INSTITUTIONS {
        uuid id PK
        string canonical_name UK "Contoh: Universitas Lambung Mangkurat"
        jsonb aliases "Contoh: ['ULM', 'UNLAM', 'Univ Lambung Mangkurat']"
        enum type "UNIVERSITAS | POLITEKNIK | SMK | SEKOLAH_TINGGI"
    }

    MAJORS {
        uuid id PK
        string canonical_name UK "Contoh: Teknik Informatika"
        jsonb aliases "Contoh: ['TI', 'Informatika', 'Ilmu Komputer']"
        string category "IT | STATISTIKA | EKONOMI | SOSIAL | ADMINISTRASI"
    }

    MENTOR_PROFILES {
        uuid id PK
        uuid user_id FK
        string nip UK
        string bps_division "IPDS | SOSIAL | PRODUKSI | DISTRIBUSI | NERACA | UMUM"
        int max_quota "Kapasitas bimbingan maksimal"
        jsonb expertise_tags "Contoh: ['Python', 'Web', 'Statistika Sosial']"
    }

    INTERNSHIP_LETTERS {
        uuid id PK
        string letter_number "Nomor surat pengantar kampus"
        uuid institution_id FK
        date letter_date
        string file_path "Path PDF surat di storage terproteksi"
        string notes
        timestamp uploaded_at
    }

    INTERN_PROFILES {
        uuid id PK
        uuid user_id FK
        string nim_nisn
        uuid institution_id FK
        uuid major_id FK
        uuid letter_id FK "Nullable untuk Maganghub jika belum ada surat kampus"
        uuid mentor_id FK
        enum admission_track "KAMPUS_MANDIRI | MAGANGHUB_KEMNAKER"
        date start_date
        date end_date
        int duration_days
        string cv_file_path
        float ai_match_score "Skor kecocokan dari FastAPI (0-100)"
        string project_title
        text project_description
        string project_url_or_file
        enum status "PENDING | ACTIVE | COMPLETED | CANCELLED"
    }

    REVIEWS {
        uuid id PK
        uuid intern_id FK
        uuid mentor_id FK
        enum direction "MENTOR_TO_INTERN | INTERN_TO_MENTOR"
        int rating_overall "Skala 1 - 5"
        jsonb rubric_scores "Skor detail: disiplin, komunikasi, hasil kerja/bimbingan"
        text comment_text
        enum ai_sentiment "POSITIVE | NEUTRAL | NEGATIVE"
        jsonb ai_keywords
        timestamp created_at
    }
```

---

## 4. Struktur Navigasi & Wireframe Konseptual (Sitemap per Role)

Untuk memastikan antarmuka (UI) tetap ringkas dan tidak membingungkan pengguna, menu navigasi *Sidebar* beradaptasi secara otomatis berdasarkan role yang sedang login:

### 4.1 Tampilan `SUPER_ADMIN` (Kepala BPS)
1. **Dashboard Eksekutif:** Kartu KPI (Total Magang Aktif, Sisa Kuota Kantor, Total Kampus Mitra, Rata-rata Rating Evaluasi) + Grafik Sebaran per Universitas & Jurusan.
2. **Monitoring Evaluasi 2 Arah (God-View):** Tabel seluruh *review* antara semua Mentor dan Anak Magang, dilengkapi filter sentimen (`Positif`, `Netral`, `Negatif`) dan pencarian per nama mentor.
3. **Direktori Peserta & Arsip Proyek:** Daftar riwayat seluruh anak magang lintas tahun beserta tautan proyek dan arsip suratnya.
4. **Manajemen Mentor & Kuota:** Pengaturan daftar pegawai pembimbing (Mentor) dan kapasitas kuota per fungsi.

### 4.2 Tampilan `MENTOR` (Admin / Pembimbing BPS)
1. **Ringkasan & Kapasitas Kuota:** Statistik singkat jumlah anak bimbingan aktif dan sisa kuota kantor.
2. **Manajemen Peserta Magang:**
   * Tombol `+ Tambah Peserta (Jalur Kampus / Maganghub)` dengan fitur *Auto-Normalize* Kampus/Jurusan.
   * Filter & *Group By* Universitas, Jurusan, Status, dan Tahun.
3. **AI Screening & Rekomendasi Penempatan:** Panel unggah CV PDF untuk melihat skor kecocokan keahlian dan rekomendasi pembagian mentor.
4. **Brankas Arsip Surat Magang:** Daftar seluruh PDF Surat Pengajuan dari kampus yang mudah dicari berdasarkan nomor surat atau asal universitas.
5. **Evaluasi Anak Bimbingan Saya (Privat):** Daftar anak magang yang dibimbing langsung oleh mentor tersebut untuk diberi nilai dan melihat *feedback* balik dari mereka.

### 4.3 Tampilan `INTERN` (Anak Magang)
1. **Profil & Status Magang Saya:** Informasi periode magang, sisa hari magang, nama mentor pembimbing, dan unduhan surat resmi.
2. **Dokumentasi Proyek Magang:** Formulir untuk mengisi judul proyek akhir, deskripsi manfaat bagi BPS, dan mengunggah file laporan/tautan aplikasi.
3. **Evaluasi Dua Arah:** Formulir penilaian & kesan-pesan untuk Mentor pembimbing, serta panel untuk membaca *review*/nilai dari Mentor.
