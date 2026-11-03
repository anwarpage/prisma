# Architecture Decision Records (ADR)
**Nama Sistem:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.0 (Living Document)  

Dokumen ini mencatat keputusan-keputusan arsitektur dan produk paling krusial (*key decisions*) dalam pengembangan sistem **PRISMA**. Setiap catatan menjelaskan konteks masalah, opsi yang dipertimbangkan, keputusan yang diambil, serta konsekuensinya.

---

## Ringkasan Keputusan (ADR Index)

| ID | Judul Keputusan | Status | Tanggal |
| :--- | :--- | :--- | :--- |
| **ADR-001** | Pivot Produk dari *Auto-EDA* (AMATI) ke Sistem Manajemen Magang Cerdas (PRISMA) | Accepted | November 2026 |
| **ADR-002** | Batasan Sistem sebagai Manajemen Internal (*Non-Public Registration Portal*) | Accepted | November 2026 |
| **ADR-003** | Arsitektur Hibrida: Next.js (Fullstack Web) + Python FastAPI (AI/DS Microservice) | Accepted | November 2026 |
| **ADR-004** | Pemilihan Algoritma *Lightweight NLP/ML* Berbasis CPU dibanding *Heavy LLM* | Accepted | November 2026 |
| **ADR-005** | Isolasi Privasi *Review* Dua Arah di Level Server (*Server-Side RBAC*) | Accepted | November 2026 |
| **ADR-006** | Kontainerisasi Penuh Menggunakan Docker & Docker Compose pada Server BPS | Accepted | November 2026 |

---

## Detail Keputusan Arsitektur

### ADR-001: Pivot Produk dari *Auto-EDA* (AMATI) ke Sistem Manajemen Magang Cerdas (PRISMA)
* **Konteks:** Ide awal proyek magang adalah membangun **AMATI** (*Automated Metadata-Aware Analytics for Tabular Insights*) yang berfokus pada *Auto-EDA* dan pemodelan otomatis. Namun, hasil diskusi mendalam dengan mentor BPS Kabupaten Banjar mengungkap bahwa masalah utama di kantor bukanlah eksplorasi data mentah, melainkan: (1) kesulitan menyajikan infografis publikasi, dan (2) kesulitan mengelola riwayat administrasi peserta magang, surat-menyurat, serta evaluasi layanan publik magang.
* **Opsi yang Dipertimbangkan:**
  1. Memaksakan AMATI agar bisa men-generate desain infografis otomatis.
  2. Beralih (*pivot*) membangun Sistem Pengelolaan Magang Terpadu yang disisipi kapabilitas *Data Science / AI* (**PRISMA**).
* **Keputusan:** Memilih **Opsi 2 (PRISMA)**.
* **Alasan & Konsekuensi:**
  * (+) Menyelesaikan *pain point* nyata (pengelolaan riwayat, arsip surat, pengelompokan kampus/jurusan, dan seleksi/evaluasi magang) yang pasti digunakan secara berkelanjutan oleh BPS Kabupaten Banjar.
  * (+) Risiko teknis jauh lebih terukur dalam sisa waktu magang hingga 29 Januari dibandingkan membuat generator desain grafis otomatis.

---

### ADR-002: Batasan Sistem sebagai Manajemen Internal (*Non-Public Registration Portal*)
* **Konteks:** Peserta magang di BPS Kabupaten Banjar berasal dari 2 jalur: pengajuan mandiri lewat surat kampus dan program nasional **Maganghub Kemnaker**.
* **Opsi yang Dipertimbangkan:**
  1. Membangun portal pendaftaran publik terbuka (mahasiswa daftar akun sendiri dari luar).
  2. Membangun sistem manajemen internal (pendaftaran awal tetap lewat surat kampus / Maganghub Kemnaker, lalu data dan berkas dikelola di dalam PRISMA).
* **Keputusan:** Memilih **Opsi 2 (Sistem Manajemen Internal)**.
* **Alasan & Konsekuensi:**
  * (+) Sesuai arahan langsung pembimbing BPS agar fokus pada fungsi manajemen riwayat, arsip surat, dan evaluasi.
  * (+) Tidak tumpang tindih (*redundant*) dengan portal resmi Maganghub Kemnaker.
  * (+) Lebih aman dari *spam* pendaftar bodong karena pembuatan akun dikontrol oleh Admin/Mentor BPS.

---

### ADR-003: Arsitektur Hibrida: Next.js (Fullstack Web) + Python FastAPI (AI/DS Microservice)
* **Konteks:** Aplikasi membutuhkan antarmuka web manajemen (CRUD, autentikasi berjenjang, unggah berkas) sekaligus pemrosesan *Data Science* (normalisasi entitas kampus/jurusan, ekstraksi PDF *resume*, dan analisis sentimen *review*).
* **Opsi yang Dipertimbangkan:**
  1. Monolitik penuh di JavaScript/TypeScript (Next.js saja, semua fungsi AI dipaksakan di Node.js).
  2. Monolitik penuh di Python (Django/FastAPI + React terpisah untuk semua CRUD).
  3. **Arsitektur Hibrida:** **Next.js (App Router)** menangani UI dan CRUD bisnis utama langsung ke PostgreSQL, sedangkan **Python FastAPI** berdiri sebagai *microservice* khusus untuk tugas *Data Science & AI*.
* **Keputusan:** Memilih **Opsi 3 (Arsitektur Hibrida Next.js + FastAPI)**.
* **Alasan & Konsekuensi:**
  * (+) Pengembangan web dan dashboard menjadi sangat cepat karena memanfaatkan keahlian utama pengembang di ekosistem Next.js.
  * (+) Ekosistem *Data Science* terbaik (Scikit-Learn, Pandas, RapidFuzz, PyMuPDF, Sastrawi/IndoNLP) tetap berjalan secara *native* di Python melalui FastAPI.
  * (+) *Graceful Degradation*: Jika servis AI sedang dimatikan atau diperbarui, web utama Next.js tetap bisa berjalan normal untuk operasional CRUD manual.

---

### ADR-004: Pemilihan Algoritma *Lightweight NLP/ML* Berbasis CPU dibanding *Heavy LLM*
* **Konteks:** PRISMA memiliki 3 titik strategis *Data Science*: (1) *Smart Entity Normalization* untuk mengatasi anomali ketikan nama kampus/jurusan, (2) *Resume Scorer & Mentor Matching*, dan (3) *Review Sentiment Analytics*. Aplikasi akan dijalankan di server internal BPS Kabupaten Banjar.
* **Opsi yang Dipertimbangkan:**
  1. Menjalankan *Large Language Model* (LLM) lokal berukuran besar (seperti Llama-3 8B) di server BPS.
  2. Menggunakan API LLM berbayar eksternal (OpenAI / Gemini API) secara terus-menerus.
  3. Menggunakan pipeline **Lightweight NLP & Machine Learning berbasis CPU** (*Fuzzy String Matching / RapidFuzz*, *TF-IDF + Cosine Similarity*, *Rule-based/Lexicon & Lightweight Classifier*).
* **Keputusan:** Memilih **Opsi 3 (Lightweight NLP/ML Berbasis CPU)** sebagai mesin utama, dengan opsi *fallback* API ringan bila diperlukan.
* **Alasan & Konsekuensi:**
  * (+) Tidak membebani RAM/CPU server BPS dan tidak membutuhkan kartu grafis (GPU) mahal.
  * (+) Bebas biaya langganan bulanan (*zero ongoing API cost*) setelah peserta magang lulus dan menyerahkan sistem ke BPS.
  * (+) Waktu respons sangat cepat (`< 2-5 detik`) dan hasilnya deterministik/terukur secara ilmiah untuk laporan proyek magang.

---

### ADR-005: Isolasi Privasi *Review* Dua Arah di Level Server (*Server-Side RBAC*)
* **Konteks:** Mentor dan Anak Magang harus bisa saling memberikan evaluasi (*two-way review*). Mentor **dilarang** melihat *review* milik mentor lain, sedangkan Kepala BPS (`SUPER_ADMIN`) bisa melihat semuanya.
* **Keputusan:** Menerapkan pemfilteran hak akses secara ketat di **Server-Side Query** (bukan sekadar menyembunyikan tombol di tampilan UI).
* **Alasan & Konsekuensi:**
  * (+) Menjamin privasi penilaian antar-pegawai/mentor di lingkungan kantor BPS.
  * (+) Setiap *request* API/Server Action otomatis memverifikasi sesi `user.id` dan `user.role` sebelum mengeksekusi query ke database PostgreSQL.

---

### ADR-006: Kontainerisasi Penuh Menggunakan Docker & Docker Compose
* **Konteks:** Sistem terdiri dari 3 komponen (Next.js App, FastAPI AI Service, dan PostgreSQL Database) yang harus di-*deploy* ke server kantor BPS Kabupaten Banjar.
* **Keputusan:** Membungkus seluruh layanan menggunakan `Docker` dan mengorkestrasinya dengan satu file `docker-compose.yml`.
* **Alasan & Konsekuensi:**
  * (+) Menghindari masalah *"jalan di laptop saya, tapi error di server kantor"* (*dependency hell* antara versi Node.js dan Python).
  * (+) Memudahkan tim IT/IPDS BPS Kabupaten Banjar untuk menyalakan, mematikan, atau memindahkan sistem hanya dengan satu perintah (`docker compose up -d --build`).
