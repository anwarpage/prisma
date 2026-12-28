# System Analysis & Design Document
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 2.0 (Living Document — *Pembaruan Matriks RBAC 5 Peran + Dual-Hat Pembimbing, Master Divisi Dinamis, & Kebijakan Siklus Hidup Akun Production BPS*)  

Dokumen ini menjabarkan pemodelan analisis sistem, alur kerja pengguna (*User Flow*), matriks kontrol akses, diagram alur proses bisnis (*Activity/Sequence Flow*), serta rancangan basis data (*Entity Relationship Diagram / ERD*) menggunakan standar *Diagram-as-Code* (Mermaid) yang otomatis ter-render di GitHub dan editor Markdown.

---

## 1. Analisis Aktor & Matriks Hak Akses (RBAC Matrix — 5 Peran + Dual-Hat)

Sistem PRISMA menerapkan **5 peran akses berbasis *Separation of Duties*** melalui Laravel Gates & Policies (`PrismaAuthorization` & `UserManagementPolicy`) ditambah dukungan **Rangkap Pembimbing (*Dual-Hat*)** bagi `ADMIN` dan `SUPER_ADMIN`:

| Modul / Fitur | `SUPER_ADMIN` (Admin TI / Prakom) | `KEPALA_BPS` (Pimpinan) | `ADMIN` (Bagian Umum) | `MENTOR` (Pembimbing) | `INTERN` (Peserta) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Profil Pribadi & Preferensi** | ✅ | ✅ | ✅ | ✅ | 🔹 *(terkunci saat Alumni)* |
| **Kelola Akun `KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN` & Rotasi** | ✅ *(+ Last Guard & CLI)* | ❌ | ❌ | ❌ | ❌ |
| **Kelola Akun `MENTOR` & `INTERN` (Reset, Nonaktif, Hapus Kosong)** | ✅ *(fallback)* | 👁️ *(read-only)* | ✅ | ❌ | ❌ |
| **Master Divisi Dinamis, Kuota Kantor & Aspek Standar** | ✅ *(fallback)* | 👁️ | ✅ | 👁️ | ❌ |
| **Kelola Peserta & Penempatan Mentor** | ✅ *(fallback)* | 👁️ | ✅ | 👁️🔹 *(bimbingan sendiri)* | 👁️🔹 |
| **Verifikasi Logbook, Review Proyek, Evaluasi Bulanan & Kurikulum** | 🤝 *(jika Dual-Hat)* | 👁️ *(read-only)* | 🤝 *(jika Dual-Hat)* | 🔹 *(bimbingan sendiri)* | 👁️🔹 *(isi logbook/proyek sendiri)* |
| **Arsip Surat & Dokumen Kantor** | ✅ *(fallback)* | 👁️ *(preview/unduh)* | ✅ | 👁️🔹 | 🔹 *(surat pribadi aktif)* |
| **Blind Review / Umpan Balik Mentor (Tersegel)** | ❌ *(Zero-Trust)* | **🔓 EKSKLUSIF** | ❌ *(Zero-Trust)* | ❌ | 👁️🔹 *(ulasan sendiri)* |
| **Umpan Balik Mentor (Terbuka / Alumni)** | 🤝 *(hanya utk dirinya)* | **🔓 Semua Mentor** | 🤝 *(hanya utk dirinya)* | 👁️🔹 *(hanya utk dirinya)* | 👁️🔹 |
| **Audit Log Tata Kelola Akun & Divisi** | ✅ | 👁️ | ❌ | ❌ | ❌ |

---

## 2. User Flow & Business Process Diagrams

### 2.1 Alur Penerimaan & Pencatatan Peserta (Dual-Track: Kampus Mandiri vs Maganghub)

> [!CAUTION]
> ### PERINGATAN KERAS UNTUK AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> **Fitur ekstraksi otomatis dokumen PDF (auto-fill), AI Smart Entity Normalization, dan AI Resume Screening / Mentor Matching DIBEKUKAN / DILARANG DIKERJAKAN pada fase MVP.**
> Unggah dokumen (surat pengantar / CV) murni berfungsi sebagai **penyimpanan arsip berkas**. Seluruh data pendaftaran (biodata peserta, pemilihan nama universitas & jurusan dari master data, divisi penempatan, tanggal pelaksanaan, serta penugasan mentor pembimbing) diinput secara **100% MANUAL** oleh `ADMIN` (Bagian Umum) atau `SUPER_ADMIN` (*fallback*) via formulir PRISMA.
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
    ManualReviewMandiri --> FormEntry["Admin Buka Form Entri Peserta di PRISMA"]

    %% Jalur Maganghub Kemnaker
    Track -->|"2. Jalur Maganghub Kemnaker"| ManualScreen["Admin/Pembimbing Seleksi CV & Wawancara secara Manual"]
    ManualScreen --> PassCheck{"Lulus Seleksi?"}
    PassCheck -->|"Tidak"| RejectKemnaker["Tidak Diterima di Batch Ini"]
    PassCheck -->|"Ya"| FormEntry

    %% Entri Manual & Penugasan Mentor (Tanpa Ekstraksi/AI Auto-fill)
    FormEntry --> UploadDocs["Admin Unggah Berkas PDF (Surat Pengajuan / CV) sebagai Arsip"]
    UploadDocs --> FillBiodata["Admin Input Biodata Manual & Pilih Kampus/Jurusan/Divisi dari Master Dropdown"]
    FillBiodata --> AssignMentorManual["Admin Tetapkan Pembimbing (MENTOR / Dual-Hat) secara Manual & Buat Akun Peserta"]
    AssignMentorManual --> Active(["Status Peserta: ACTIVE (Masa Magang Berjalan)"])
```

---

### 2.2 Alur Evaluasi & Zero-Trust Blind Review (*Sequence Diagram*)
Diagram urutan (*Sequence Diagram*) ini menunjukkan bagaimana sistem melindungi kerahasiaan *Blind Review* dari pembimbing lain maupun `ADMIN`/`SUPER_ADMIN` sekaligus memberikan akses pantau eksklusif kepada `KEPALA_BPS`:

```mermaid
sequenceDiagram
    autonumber
    actor Intern as Peserta Magang (INTERN)
    actor MentorA as Pembimbing A (MENTOR / Dual-Hat)
    actor Admin as Admin / Super Admin Lain
    actor Kepala as Kepala BPS (KEPALA_BPS)
    participant Web as Laravel Server (PrismaAuthorization & Scopes)
    participant DB as PostgreSQL (via Eloquent ORM)

    Note over Intern, MentorA: Masa Magang Aktif (Evaluasi Bulanan & Blind Review Tersegel)
    MentorA->>Web: Isi Evaluasi Bulanan untuk Peserta Bimbingannya
    Web->>DB: Simpan MonthlyEvaluation (mentor_id: MentorA)

    Intern->>Web: Kirim Umpan Balik Pembimbing (MentorFeedback)
    Web->>DB: Simpan MentorFeedback (status peserta: ACTIVE -> Tersegel)

    Note over Intern, DB: Pengecekan Privasi Zero-Trust di Server
    MentorA->>Web: Cek Umpan Balik selama Peserta Masih Aktif
    Web-->>MentorA: Tersegel (isUnlockedFor = false)

    Admin->>Web: Coba Akses Blind Review milik Mentor A (Detail / Tab / ActivityLog)
    Web-->>Admin: Diblokir Total (scopeVisibleTo -> kosong / hidden)

    Kepala->>Web: Buka Monitoring Blind Review (Read-Only)
    Web->>DB: SELECT * FROM mentor_feedbacks (Eksklusif KEPALA_BPS)
    DB-->>Kepala: Tampilkan Seluruh Blind Review (Tersegel & Terbuka)

    Note over Intern, MentorA: Setelah Masa Magang Selesai (Alumni / Unsealed)
    MentorA->>Web: Baca Umpan Balik Peserta Alumni
    Web-->>MentorA: Terbuka Khusus untuk Mentor A (Admin/Mentor lain tetap diblokir)
```

---

## 3. Entity Relationship Diagram (ERD — Skema Aktual v2.0)

Skema relasional PostgreSQL PRISMA v2.0 menerapkan kunci utama `bigint id()` auto-increment, autentikasi berbasis email (`sso_id` ready), 5 peran + Dual-Hat (`is_mentor_active`), Master Divisi Dinamis (`divisions`), kolom siklus hidup akun (`last_login_at`, `deactivated_at`, `deactivated_by`, `deactivation_reason`), dan `governance_audit_logs`:

```mermaid
erDiagram
    USERS ||--o| MENTOR_PROFILES : "has (MENTOR or Dual-Hat ADMIN/SUPER_ADMIN)"
    USERS ||--o| INTERN_PROFILES : "has (1 account = 1 internship period)"
    USERS ||--o{ GOVERNANCE_AUDIT_LOGS : "performs / subject of"
    DIVISIONS ||--o{ MENTOR_PROFILES : "groups"
    INSTITUTIONS ||--o{ INTERN_PROFILES : "originates from"
    INSTITUTIONS ||--o{ INTERNSHIP_LETTERS : "sends"
    MAJORS ||--o{ INTERN_PROFILES : "studies in"
    INTERNSHIP_LETTERS ||--o{ INTERN_PROFILES : "covers (1 letter to N interns)"
    MENTOR_PROFILES ||--o{ INTERN_PROFILES : "supervises"
    INTERN_PROFILES ||--o{ DAILY_LOGBOOKS : "writes"
    INTERN_PROFILES ||--o{ INTERN_PROJECTS : "submits"
    INTERN_PROFILES ||--o{ MONTHLY_EVALUATIONS : "evaluated in"
    MENTOR_PROFILES ||--o{ MONTHLY_EVALUATIONS : "evaluates"
    INTERN_PROFILES ||--o| MENTOR_FEEDBACKS : "submits Blind Review"
    MENTOR_PROFILES ||--o{ MENTOR_FEEDBACKS : "receives Blind Review"

    USERS {
        bigint id PK
        string name
        string email UK "Kredensial organik login"
        string sso_id UK "Nullable (siap BPS SSO)"
        string password
        string role "SUPER_ADMIN | KEPALA_BPS | ADMIN | MENTOR | INTERN"
        boolean is_active
        boolean is_mentor_active "Flag Dual-Hat untuk ADMIN & SUPER_ADMIN"
        timestamp last_login_at "Guard Smart Hard Delete"
        timestamp deactivated_at
        bigint deactivated_by FK
        text deactivation_reason
        timestamp created_at
    }

    DIVISIONS {
        bigint id PK
        string code UK "Contoh: IPDS, UMUM, SOSIAL"
        string name "Nama divisi dinamis"
        text description
        boolean is_active
        int sort_order
    }

    GOVERNANCE_AUDIT_LOGS {
        bigint id PK
        bigint actor_id FK
        string action "create_staff | change_role | toggle_mentor | deactivate | delete | division_*"
        string target_type
        bigint target_id
        string target_label
        text reason
        jsonb metadata
        timestamp created_at
    }

    MENTOR_PROFILES {
        bigint id PK
        bigint user_id FK, UK
        string nip UK
        bigint division_id FK "Relasi ke Master Divisi Dinamis"
        string bps_division "Snapshot nama divisi (max 120)"
        int max_quota "Kapasitas bimbingan maksimal"
        jsonb expertise_tags
    }

    INSTITUTIONS {
        bigint id PK
        string canonical_name UK
        jsonb aliases
        string type
    }

    MAJORS {
        bigint id PK
        string canonical_name UK
        jsonb aliases
        string category
    }

    INTERNSHIP_LETTERS {
        bigint id PK
        string letter_number
        bigint institution_id FK
        date letter_date
        string file_path "storage/app/private"
        string notes
    }

    INTERN_PROFILES {
        bigint id PK
        bigint user_id FK, UK
        string nim_nisn
        bigint institution_id FK
        bigint major_id FK
        bigint letter_id FK
        bigint mentor_id FK
        string admission_track "KAMPUS_MANDIRI | MAGANGHUB_KEMNAKER"
        date start_date
        date end_date
        string cv_file_path
        string status "PENDING | ACTIVE | COMPLETED | CANCELLED"
    }

    DAILY_LOGBOOKS {
        bigint id PK
        bigint intern_id FK
        date log_date
        string activity_title
        string status "PENDING | APPROVED | REVISION"
    }

    INTERN_PROJECTS {
        bigint id PK
        bigint intern_id FK
        string title
        string status
    }

    MONTHLY_EVALUATIONS {
        bigint id PK
        bigint intern_id FK
        bigint mentor_id FK
        int month_number
        jsonb scores
        text comment_text
    }

    MENTOR_FEEDBACKS {
        bigint id PK
        bigint intern_id FK, UK
        bigint mentor_id FK
        int rating_overall
        jsonb rubric_scores
        text comment_text
        timestamp created_at
    }
```

---

## 4. Struktur Navigasi & Sitemap per Role (5 Peran + Dual-Hat)

Menu navigasi *Sidebar* (`web/app/Support/DashboardNavigation.php`) beradaptasi secara otomatis berdasarkan peran dan status Dual-Hat pengguna yang sedang login:

### 4.1 `SUPER_ADMIN` (Pengelola Sistem / Admin TI — Prakom)
1. **Ringkasan** (dengan toggle `Semua Kantor` / `Bimbingan Saya` bila Dual-Hat aktif).
2. **Manajemen Akun & Audit Log:** Sub-tab `Akun Pengguna` (tambah `KEPALA_BPS`/`ADMIN`/`SUPER_ADMIN`, rotasi jabatan, banner masa transisi Kepala BPS, toggle Dual-Hat, *Offboarding*, *Smart Hard Delete*) & `Audit Log Tata Kelola`.
3. **Fallback Operasional:** Peserta Magang, Pembimbing & Divisi Dinamis, Logbook, Proyek Akhir, Arsip Surat, Evaluasi Bulanan *(tanpa Blind Review milik pembimbing lain)*, dan Pengaturan Kantor.

### 4.2 `KEPALA_BPS` (Kepala BPS — Pimpinan *Read-Only Oversight*)
1. **Ringkasan Eksekutif (Read-Only):** KPI peserta aktif, sisa kuota kantor, sebaran kampus/jurusan, dan ringkasan kualitas pembimbingan.
2. **Pemantauan Operasional (Read-Only):** Peserta Magang, Pembimbing & Divisi, Logbook, Proyek Akhir, Arsip Surat (preview/unduh), dan Evaluasi Bulanan (tanpa tombol mutasi).
3. **Blind Review Eksklusif:** Panel pantau seluruh umpan balik peserta $\rightarrow$ pembimbing (tersegel maupun terbuka).
4. **Pengawasan Akun & Audit Log (Read-Only):** Daftar akun dan jejak `governance_audit_logs`.

### 4.3 `ADMIN` (Admin Administrasi — Bagian Umum)
1. **Ringkasan** (dengan toggle `Semua Kantor` / `Bimbingan Saya` bila Dual-Hat aktif).
2. **Operasional Magang:** Peserta Magang (pendaftaran, penetapan/pemindahan pembimbing), Pembimbing & **Master Divisi Dinamis**, Arsip Surat & Dokumen, Pengaturan Kuota Kantor Global & 8 Aspek Penilaian Standar.
3. **Kelola Akun (`MENTOR` & `INTERN`):** Reset sandi, *Offboarding* (setelah bimbingan dipindahkan), dan *Smart Hard Delete* akun kosong.
4. **Mode Dual-Hat (Opsional):** Jika `is_mentor_active = true`, dapat memverifikasi logbook, meninjau proyek, dan mengisi evaluasi bulanan untuk peserta bimbingannya sendiri. *(Tetap diblokir dari Blind Review milik pembimbing lain).*

### 4.4 `MENTOR` (Pembimbing BPS)
1. **Ringkasan Bimbingan:** Fokus pada peserta bimbingan sendiri, antrean logbook, dan progres proyek.
2. **Operasional Bimbingan Terisolasi:** Peserta Bimbingan Saya, Verifikasi Logbook, Review Proyek & Milestone, Evaluasi Bulanan + Aspek Kurikulum Pribadi (maks. 5), serta Umpan Balik Peserta terhadap dirinya (terbuka setelah peserta selesai).

### 4.5 `INTERN` (Peserta Magang)
1. **Profil & Progres Magang Saya:** Periode, sisa hari, nama pembimbing, dan unduhan surat resmi (beralih ke mode **Alumni Read-Only** setelah `end_date`).
2. **Logbook Harian & Proyek Akhir:** Pengisian kegiatan harian, judul/tautan proyek akhir, serta *milestone* (khusus Jalur Mandiri).
3. **Umpan Balik Pembimbing (*Blind Review*):** Pengisian penilaian jujur untuk pembimbing; tersegel selama masa magang aktif dan hanya terbaca oleh `KEPALA_BPS` sampai peserta selesai.
