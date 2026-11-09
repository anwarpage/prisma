# PRISMA — BPS Kabupaten Banjar
**Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif**

PRISMA adalah sistem informasi manajemen internal dan analitik cerdas berbasis web yang dirancang khusus untuk **Badan Pusat Statistik (BPS) Kabupaten Banjar** guna mengelola siklus hidup peserta magang (Jalur Mandiri Kampus & Jalur Maganghub Kemnaker), pengarsipan surat pengajuan, pengelompokan institusi bebas anomali, rekomendasi penempatan berbasis AI, serta evaluasi dua arah berprivasi.

---

## 📚 Daftar Dokumen Perencanaan & Rekayasa Perangkat Lunak (`docs/`)

Seluruh dokumen spesifikasi dan rancangan arsitektur proyek ini dikelola dengan pendekatan *Docs-as-Code* di dalam folder [`docs/`](./docs):

| No | Dokumen | Deskripsi Isi |
| :-: | :--- | :--- |
| 1 | [**Product Requirements Document (`prd.md`)**](./docs/prd.md) | Konteks masalah, tujuan produk, studi kasus 3 *role*, *scope*, daftar fitur beserta **justifikasi kritis mengapa setiap fitur harus ada**. |
| 2 | [**Software Requirements Specification (`srs.md`)**](./docs/srs.md) | Spesifikasi kebutuhan fungsional (FR), non-fungsional (NFR), struktur data, kontrak integrasi API, keamanan RBAC, dan matriks verifikasi UAT. |
| 3 | [**Architecture Decision Records (`adr.md`)**](./docs/adr.md) | Catatan keputusan arsitektur krusial (alasan *pivot* dari AMATI ke PRISMA, migrasi dari Next.js ke arsitektur hibrida PHP Laravel + FastAPI, pemilihan PostgreSQL + DBeaver, Laragon 6, dll). |
| 4 | [**Brand Guidelines & Design System (`brand_guidelines.md`)**](./docs/brand_guidelines.md) | Panduan identitas visual resmi berstandar BPS (Palet warna Biru `#005596`, Hijau `#6CBE45`, Oranye `#F7941E`, tipografi, logo, dan struktur penyimpanan aset di Laravel). |
| 5 | [**System Analysis & Design (`analysis_design.md`)**](./docs/analysis_design.md) | Matriks hak akses (RBAC), diagram alur bisnis (*User Flow*), *Sequence Diagram* privasi *review* dua arah, serta *Entity Relationship Diagram (ERD)*. |
| 6 | [**Technical Design Document (`technical_design.md`)**](./docs/technical_design.md) | Arsitektur sistem, struktur folder *monorepo* (`web/` Laravel & `ai-service/` FastAPI), detail algoritma *Data Science / NLP*, kontrak JSON API, dan kode pola keamanan *Laravel Policy*. |
| 7 | [**Implementation Plan (`implementation_plan.md`)**](./docs/implementation_plan.md) | Peta jalan pengembangan (*Agile Sprint Roadmap*) dari Fase 0 hingga *deployment* sebelum akhir masa magang (29 Januari). |

---

## 🛠️ Tech Stack Utama
> Daftar rincian lengkap seluruh *library*, *package*, dan fungsinya dapat dilihat pada [**Bab 2 Technical Design Document (`docs/technical_design.md`)**](./docs/technical_design.md#2-daftar-lengkap-tech-stack-full-tech-stack-inventory).

* **Frontend, SaaS Landing Page & Core Web Backend:** PHP 8.2+, Laravel 11/12 (Blade, Livewire 3 / FilamentPHP, Alpine.js, Tailwind CSS, Chart.js / ApexCharts, Laravel Session Auth & Gates/Policies, Eloquent ORM)
* **AI & Data Science Microservice:** Python 3.11+, FastAPI, Scikit-Learn (TF-IDF & Cosine Similarity), RapidFuzz (Entity Normalization), PyMuPDF (`fitz`), IndoNLP/Lexicon
* **Database & Database Manager:** PostgreSQL 16 + DBeaver (Database GUI Manager)
* **Local Development & Deployment Infrastructure:** Laragon 6 (Local Dev Environment Windows) & Docker / Docker Compose (Deployment Server Internal BPS Kabupaten Banjar)
