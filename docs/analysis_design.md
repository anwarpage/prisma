# System Analysis & Design Document
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.2 (Living Document — *Penyesuaian Flowchart Entri Berkas Manual & Pembekuan AI Non-Sentimen*)  

Dokumen ini menjabarkan pemodelan analisis sistem, alur kerja pengguna (*User Flow*), matriks kontrol akses, diagram alur proses bisnis (*Activity/Sequence Flow*), serta rancangan basis data (*Entity Relationship Diagram / ERD*) menggunakan standar *Diagram-as-Code* (Mermaid) yang otomatis ter-render di GitHub dan editor Markdown.

---

## 1. Analisis Aktor & Matriks Hak Akses (RBAC Matrix)

Sistem PRISMA memiliki 3 aktor utama dengan batasan visibilitas data yang dirancang khusus untuk lingkungan birokrasi BPS Kabupaten Banjar:

| Modul / Fitur | `INTERN` (Anak Magang) | `MENTOR` (Admin / Pembimbing BPS) | `SUPER_ADMIN` (Kepala BPS) |
| :--- | :---: | :---: | :---: |
| **Login & Profil Pribadi** | ✅ (Miliknya sendiri) | ✅ (Miliknya sendiri) | ✅ (Semua akun) |
| **Input & Edit Data Peserta Magang (Manual)** | ✏️ (Melengkapi profil & projek sendiri) | ✅ (CRUD penuh semua peserta; Input Manual) | 👁️ (View / Oversight) |
| **Unggah & Arsip Dokumen (Surat & CV)** | 👁️ (Unduh surat miliknya) | ✅ (Unggah & Kelola Arsip Berkas; Input Data Manual) | 👁️ (Lihat & Unduh semua berkas) |
| **AI Normalisasi & Resume Screening** | ❌ | 🚫 *(DIBEKUKAN / JANGAN DIEKSEKUSI)* | 🚫 *(DIBEKUKAN / JANGAN DIEKSEKUSI)* |
| **Memberi Review ke Anak Magang** | ❌ | ✅ (**Hanya anak bimbingannya sendiri, maks 1x**) | ❌ |
| **Memberi Review ke Mentor** | ✅ (**Hanya ke mentornya sendiri, maks 1x**) | ❌ | ❌ |
| **Melihat Hasil Review Dua Arah (Blind Review)** | 🔒 **Hanya pasangan dirinya $\leftrightarrow$ mentornya, DAN baru terbuka setelah KEDUA PIHAK selesai mengisi** | 🔒 **Hanya pasangan dirinya $\leftrightarrow$ anak bimbingannya (terbuka setelah kedua pihak mengisi; Mentor lain terblokir)** | 🔓 **Bisa melihat SEMUA review kapan saja tanpa terkunci Blind Review** |
| **AI Sentiment Analytics Review (FastAPI)** | ❌ (Hanya kirim teks ulasan) | 📊 (Otomatis teranalisis) | 📊 (Lihat grafik & ringkasan sentimen ulasan) |
| **Executive Analytics & Dashboard** | ❌ | 📊 (Statistik Kuota Irisan Tanggal & Kampus) | ✅ (Full Executive Dashboard di Filament) |

---

## 2. User Flow & Business Process Diagrams

### 2.1 Alur Penerimaan & Pencatatan Peserta (Dual-Track: Kampus Mandiri vs Maganghub)

> [!CAUTION]
> ### PERINGATAN KERAS UNTUK AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> **Fitur ekstraksi otomatis dokumen PDF (auto-fill), AI Smart Entity Normalization, dan AI Resume Screening / Mentor Matching DIBEKUKAN / DILARANG DIKERJAKAN pada fase MVP.**
> Unggah dokumen (surat pengantar / CV) murni berfungsi sebagai **penyimpanan arsip berkas**. Seluruh data pendaftaran (biodata peserta, pemilihan nama universitas & jurusan dari master data, tanggal pelaksanaan, serta penugasan mentor pembimbing) diinput secara **100% MANUAL** oleh Admin/Mentor via formulir Filament.
>
> **Satu-satunya fitur AI/ML yang dieksekusi adalah Analisis Sentimen Ulasan Dua Arah (lihat Bagian 2.2).**

Diagram berikut menjelaskan alur operasional pencatatan peserta magang yang sebenarnya pada MVP:

```mermaid
flowchart TD
    Start(["Berkas Magang Masuk ke BPS Kab. Banjar"]) --> Track{"Jalur Masuk Peserta?"}

    %% Jalur Mandiri Kampus
    Track -->|"1. Jalur Mandiri (Kampus/Sekolah)"| CheckQuota["Admin Cek Dashboard Kapasitas & Kuota Aktif di PRISMA"]
    CheckQuota --> QuotaAvail{"Kapasitas Tersedia?"}
    QuotaAvail -->|"Tidak"| Reject["Tolak / Tawarkan Periode Bulan Lain"]
    QuotaAvail -->|"Ya"| ManualReviewMandiri["Admin Review Berkas Surat Pengajuan secara Manual"]
    ManualReviewMandiri --> FormEntry["Admin Buka Form Entri Peserta di Filament"]

    %% Jalur Maganghub Kemnaker
    Track -->|"2. Jalur Maganghub Kemnaker"| ManualScreen["Admin/Mentor Seleksi CV & Wawancara secara Manual"]
    ManualScreen --> PassCheck{"Lulus Seleksi?"}
    PassCheck -->|"Tidak"| RejectKemnaker["Tidak Diterima di Batch Ini"]
    PassCheck -->|"Ya"| FormEntry

    %% Entri Manual & Penugasan Mentor (Tanpa Ekstraksi/AI Auto-fill)
    FormEntry --> UploadDocs["Admin Unggah Berkas PDF (Surat Pengajuan / CV) sebagai Arsip"]
    UploadDocs --> FillBiodata["Admin Input Biodata Manual & Pilih Kampus/Jurusan dari Master Dropdown"]
    FillBiodata --> AssignMentorManual["Admin Tetapkan Mentor Pembimbing secara Manual & Buat Akun Peserta"]
    AssignMentorManual --> Active(["Status Peserta: ACTIVE (Masa Magang Berjalan)"])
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

> [!WARNING]
> **CATATAN PENGINGAT (TODO — Bug Audit #7: Desain Ulang ERD Manual):**  
> Skema ERD di bawah ini adalah draf referensi yang **masih menunggu perancangan ulang manual oleh MKA** sebelum eksekusi migrasi penuh (khususnya terkait pemisahan atau penyatuan atribut proyek akhir `projects` vs `intern_profiles`).  
> Namun, beberapa ketetapan arsitektur hasil audit **wajib diterapkan** saat membuat ERD/migrasi nanti:
> 1. **Primary Key (`id`):** Gunakan **`bigint` auto-increment biasa (`id()` bawaan Laravel)** di seluruh tabel, **bukan UUID**, agar ringan dan mudah diinspeksi di DBeaver.
> 2. **Autentikasi Login:** Cukup menggunakan **`email`** dan `password` pada tabel `users`.
> 3. **1 Akun = 1 Periode Magang:** Relasi `users` ke `intern_profiles` adalah `1-to-1` (`UNIQUE(user_id)`).
> 4. **Anti Double-Submit Review:** Tabel `reviews` **wajib** memiliki *composite unique constraint* **`UNIQUE(intern_id, direction)`** agar 1 anak magang dan 1 mentor hanya bisa mengirim masing-masing 1 penilaian per periode magang.
> 5. **Single Source of Truth Kampus/Jurusan:** Master data `institutions` dan `majors` hanya disimpan di PostgreSQL (tidak menggunakan file `master_entities.json` terpisah).

Berikut adalah rancangan skema relasional basis data PostgreSQL untuk PRISMA:

```mermaid
erDiagram
    USERS ||--o| MENTOR_PROFILES : "has (if role=MENTOR)"
    USERS ||--o| INTERN_PROFILES : "has (1 account = 1 internship period)"
    INSTITUTIONS ||--o{ INTERN_PROFILES : "originates from"
    INSTITUTIONS ||--o{ INTERNSHIP_LETTERS : "sends"
    MAJORS ||--o{ INTERN_PROFILES : "studies in"
    INTERNSHIP_LETTERS ||--o{ INTERN_PROFILES : "covers (1 letter to N interns)"
    MENTOR_PROFILES ||--o{ INTERN_PROFILES : "supervises"
    INTERN_PROFILES ||--o{ REVIEWS : "involved in"
    MENTOR_PROFILES ||--o{ REVIEWS : "involved in"

    USERS {
        bigint id PK "Auto-increment id()"
        string name
        string email UK "Kredensial utama login"
        string password
        enum role "SUPER_ADMIN | MENTOR | INTERN"
        boolean is_active
        timestamp created_at
    }

    INSTITUTIONS {
        bigint id PK
        string canonical_name UK "Contoh: Universitas Lambung Mangkurat"
        jsonb aliases "Opsional untuk pencarian/alias"
        enum type "UNIVERSITAS | POLITEKNIK | SMK | SEKOLAH_TINGGI"
    }

    MAJORS {
        bigint id PK
        string canonical_name UK "Contoh: Teknik Informatika"
        jsonb aliases "Opsional untuk pencarian/alias"
        string category "IT | STATISTIKA | EKONOMI | SOSIAL | ADMINISTRASI"
    }

    MENTOR_PROFILES {
        bigint id PK
        bigint user_id FK, UK
        string nip UK
        string bps_division "IPDS | SOSIAL | PRODUKSI | DISTRIBUSI | NERACA | UMUM"
        int max_quota "Kapasitas bimbingan maksimal"
        jsonb expertise_tags "Contoh: ['Python', 'Web', 'Statistika Sosial']"
    }

    INTERNSHIP_LETTERS {
        bigint id PK
        string letter_number "Nomor surat pengantar kampus"
        bigint institution_id FK
        date letter_date
        string file_path "Path PDF surat di storage terproteksi"
        string notes
        timestamp uploaded_at
    }

    INTERN_PROFILES {
        bigint id PK
        bigint user_id FK, UK "1 akun untuk 1 periode magang"
        string nim_nisn
        bigint institution_id FK
        bigint major_id FK
        bigint letter_id FK "Acuan jadwal/administrasi surat pengajuan"
        bigint mentor_id FK
        enum admission_track "KAMPUS_MANDIRI | MAGANGHUB_KEMNAKER"
        date start_date
        date end_date "Penentu status COMPLETED sesuai jadwal"
        int duration_days
        string cv_file_path
        float ai_match_score "Nullable (Fitur Opsional)"
        string project_title "TODO Bug #7: Konfirmasi saat desain ERD manual"
        text project_description
        string project_url_or_file
        enum status "PENDING | ACTIVE | COMPLETED | CANCELLED"
    }

    REVIEWS {
        bigint id PK
        bigint intern_id FK "UNIQUE(intern_id, direction)"
        bigint mentor_id FK
        enum direction "MENTOR_TO_INTERN | INTERN_TO_MENTOR (Composite UK)"
        int rating_overall "Skala 1 - 5"
        jsonb rubric_scores "Skor detail: disiplin, komunikasi, hasil kerja/bimbingan"
        text comment_text
        enum ai_sentiment "Nullable (Fitur Opsional)"
        jsonb ai_keywords "Nullable (Fitur Opsional)"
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
   * Tombol `+ Tambah Peserta (Jalur Kampus / Maganghub)` dengan form entri manual (pilihan master kampus & jurusan).
   * Filter & *Group By* Universitas, Jurusan, Status, dan Tahun.
3. **Brankas Arsip Dokumen (Surat & CV):** Daftar seluruh file PDF Surat Pengajuan dan CV pelamar yang tersimpan aman sebagai arsip.
4. **Evaluasi Anak Bimbingan Saya (Privat):** Daftar anak magang yang dibimbing langsung oleh mentor tersebut untuk diberi nilai dan melihat *feedback* balik dari mereka (dengan klasifikasi sentimen otomatis).

### 4.3 Tampilan `INTERN` (Anak Magang)
1. **Profil & Status Magang Saya:** Informasi periode magang, sisa hari magang, nama mentor pembimbing, dan unduhan surat resmi.
2. **Dokumentasi Proyek Magang:** Formulir untuk mengisi judul proyek akhir, deskripsi manfaat bagi BPS, dan mengunggah file laporan/tautan aplikasi.
3. **Evaluasi Dua Arah:** Formulir penilaian & kesan-pesan untuk Mentor pembimbing, serta panel untuk membaca *review*/nilai dari Mentor.
