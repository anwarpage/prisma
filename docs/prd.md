# Product Requirements Document (PRD)
**Nama Produk:** PRISMA (*Pengelolaan Riwayat, Informasi, dan Sistem Manajemen Magang Adaptif*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 2.0 (Living Document — *Penyelarasan Hirarki 5 Peran + Dual-Hat Pembimbing, Master Divisi Dinamis, Kebijakan Siklus Hidup Akun, & Zero-Trust Blind Review*)  
**Status:** Terimplementasi (Production-Ready RBAC)  

---

## 1. Product Context

### 1.1 Background
Badan Pusat Statistik (BPS) Kabupaten Banjar secara rutin menerima mahasiswa dan siswa magang sebagai bagian dari fungsi layanan publik dan pembinaan kompetensi statistik/teknologi di daerah. Peserta magang berasal dari dua jalur utama:
1. **Jalur Mandiri (Program Kampus/Sekolah):** Pengajuan langsung melalui surat pengantar institusi pendidikan yang penerimaannya didasarkan pada ketersediaan kapasitas/kuota ruangan dan pembimbing.
2. **Jalur Maganghub Kemnaker:** Program magang terstruktur yang melibatkan proses seleksi berkas (*resume/CV*) serta wawancara (*interview*).

Seiring bertambahnya jumlah peserta dari berbagai periode, BPS Kabupaten Banjar membutuhkan sistem terpusat untuk mengelola siklus hidup (*lifecycle*) data magang secara tertib, terstruktur, dan cerdas.

### 1.2 Problem Statement & Mengapa Cara Konvensional (WhatsApp / Excel / Folder Manual) Gagal?
Berdasarkan hasil observasi dan diskusi dengan pembimbing lapangan di BPS Kabupaten Banjar, terdapat 4 permasalahan utama yang tidak bisa diselesaikan hanya dengan menggunakan aplikasi percakapan (WhatsApp) atau pencatatan *spreadsheet* manual:

1. **Fragmentasi Riwayat & Hilangnya Jejak Arsip Surat-Menyurat:**
   * **Masalah:** Data peserta magang (biodata, NIM, lama magang, hasil proyek) serta dokumen administratif (surat pengantar kampus, surat balasan, sertifikat) tercecer di *chat* WhatsApp staf atau folder lokal komputer yang berbeda-beda. Saat pegawai mutasi atau berganti tahun, riwayat siapa yang pernah magang dan surat aslinya sulit dilacak kembali.
2. **Anomali Data saat Entri & Pengelompokan (*Grouping*) Institusi:**
   * **Masalah:** Penulisan nama universitas dan jurusan pada pencatatan manual sering kali tidak standar (misal: *"ULM"*, *"Univ. Lambung Mangkurat"*, *"TI"*, *"Teknik Informatika"*). Akibatnya, fungsi `Group By` atau rekapitulasi kerja sama per kampus/jurusan menjadi rusak dan menghasilkan duplikasi data kotor.
3. **Beban Seleksi Berkas & Penempatan Mentor yang Dinamis:**
   * **Masalah:** Pada jalur yang membutuhkan seleksi (seperti Maganghub Kemnaker) maupun pembagian pembimbing lapangan di BPS Kabupaten, pengelompokan divisi/fungsi penempatan magang bersifat fleksibel (tidak selalu kaku mengikuti Jabatan Fungsional PNS), dan staf Bagian Administrasi sering merangkap sebagai pembimbing peserta Magang Mandiri. Belum ada sistem terstruktur untuk memetakan beban kuota kantor, kuota pembimbing, dan divisi magang dinamis.
4. **Keterbatasan Evaluasi via WhatsApp Pribadi (Bias Psikologis, Tidak Terstruktur, & *Blind Spot* Pimpinan):**
   * **Masalah:** Menyampaikan evaluasi akhir magang hanya melalui *chat* WhatsApp pribadi antara anak magang dan mentor menimbulkan 4 kelemahan fatal bagi instansi:
     1. *Hilangnya Tata Kelola Institusional (Zero Visibility bagi Kepala BPS):* Kepala BPS (`KEPALA_BPS`) sama sekali tidak bisa memantau kualitas pembimbingan di kantornya karena percakapan terkunci di HP pribadi masing-masing pegawai.
     2. *Bias Sungkan & Ketidakjujuran (Psychological Barrier):* Anak magang cenderung sungkan memberikan kritik/masukan jujur jika harus mengirim pesan WhatsApp langsung ke nomor pribadi mentornya. Formulir terstruktur dengan rubrik resmi dan opsi umpan balik terstandar memberikan ruang yang jauh lebih profesional dan objektif.
     3. *Tidak Bisa Diukur & Dianalisis (Unquantifiable):* Obrolan WhatsApp tidak memiliki skor rubrik terstandar (kedisiplinan, kualitas proyek, komunikasi) dan tidak bisa diolah secara statistik dari tahun ke tahun.
     4. *Rawan Tenggelam & Terhapus:* Riwayat evaluasi di WhatsApp mudah tertumpuk *chat* harian atau hilang saat ganti perangkat, sehingga BPS tidak punya rekam jejak (*track record*) apakah seorang alumni magang berkinerja baik atau buruk.

---

## 2. Goals & Success Criteria

### 2.1 Product Goals
* **Sentralisasi Administrasi & Arsip Magang:** Membangun satu *source of truth* untuk seluruh riwayat peserta magang, dokumen surat-menyurat/CV, dan repositori proyek akhir magang di BPS Kabupaten Banjar.
* **Standarisasi Pengelompokan Data (Master Data Kampus & Jurusan):** Mencegah duplikasi/anomali data peserta dengan master data universitas dan jurusan terpusat di database PostgreSQL.
* **Tata Kelola Evaluasi Berjenjang & Terukur:** Menggantikan umpan balik informal (WhatsApp) menjadi sistem *review* dua arah berbasis rubrik dengan kontrol akses berbasis peran (*Role-Based Access Control*) yang ketat.
* **Analitik Cerdas Evaluasi Layanan (AI Sentiment Analysis):** Menganalisis sentimen ulasan timbal balik secara otomatis untuk memberikan wawasan mutu pembimbingan magang kepada pimpinan BPS.

### 2.2 Success Criteria (Metrics)
| Metrik Keberhasilan | Target Ukuran |
| :--- | :--- |
| **Akurasi Pengelompokan Kampus & Jurusan** | 100% data peserta terpetakan ke entitas Universitas & Jurusan yang baku tanpa duplikasi nama akibat salah ketik (*typo*/singkatan). |
| **Efisiensi Entri & Pencarian Arsip** | Waktu pencarian riwayat peserta dan surat pengantar/balasan berkurang hingga `< 30 detik` per pencarian. |
| **Kelengkapan Evaluasi Akhir Magang** | Minimal 90% peserta magang dan mentor menyelesaikan *review* dua arah terstruktur sebelum surat selesai magang/sertifikat diterbitkan. |
| **Adopsi Sistem Internal** | Digunakan secara aktif oleh Staf Pengelola/Mentor dan Kepala BPS Kabupaten Banjar pada periode berjalan. |

---

## 3. Users & Use Cases

Sistem PRISMA menerapkan **5 peran utama berbasis *Separation of Duties*** dilengkapi fitur **Rangkap Pembimbing (*Dual-Hat Mentorship*)** serta **Kebijakan Siklus Hidup Akun** (rotasi/mutasi pegawai BPS, *offboarding* non-destruktif, dan *Smart Hard Delete* khusus akun kosong/salah input):

### 3.1 Hirarki Pengguna (5 User Roles + Dual-Hat)
1. **`SUPER_ADMIN` (Pengelola Sistem / Admin TI — Prakom):** Administrator teknis/tata kelola sistem (umumnya Pranata Komputer / IPDS). Mengelola akun struktural (`KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`), rotasi jabatan, *Audit Log* tata kelola, *Break-Glass CLI*, menjadi *fallback* operasional, dan dapat mengaktifkan mode **Dual-Hat Pembimbing** (`is_mentor_active`). Tidak memiliki akses ke *Blind Review* milik pembimbing lain (*Zero-Trust*).
2. **`KEPALA_BPS` (Kepala BPS — Pimpinan / Executive Oversight):** Pimpinan tertinggi BPS Kabupaten Banjar dengan akses **murni *Read-Only Oversight*** atas seluruh data kantor (peserta, pembimbing, divisi, logbook, proyek, arsip surat, evaluasi bulanan, dan *Audit Log*) serta **hak eksklusif melihat seluruh *Blind Review* (termasuk yang masih tersegel)**. Tidak melakukan mutasi operasional dan tidak dapat menjadi Dual-Hat Pembimbing untuk mencegah konflik kepentingan.
3. **`ADMIN` (Admin Administrasi — Bagian Umum):** Pengelola operasional harian magang. Mendaftarkan peserta & pembimbing, menetapkan/memindahkan pembimbing, mengelola **Master Divisi Dinamis**, mengatur kuota kantor global & aspek penilaian standar, mengelola arsip surat kantor, serta mengelola siklus hidup akun `MENTOR` & `INTERN`. Dapat mengaktifkan mode **Dual-Hat Pembimbing** (umumnya membimbing peserta Magang Mandiri) dengan pemisah tampilan `Semua Kantor` vs `Bimbingan Saya`. Tidak dapat mengubah akun struktural dan tidak dapat melihat *Blind Review* milik pembimbing lain.
4. **`MENTOR` (Pembimbing BPS):** Pegawai BPS pembimbing lapangan murni (tanpa kewenangan administrasi kantor). Aksesnya terisolasi secara ketat hanya pada peserta bimbingannya sendiri (aktif maupun alumni).
5. **`INTERN` (Peserta Magang):** Mahasiswa/siswa magang aktif maupun alumni. Setelah tanggal selesai (`end_date`) terlewati, akun otomatis beralih menjadi mode **Alumni (*Read-Only*)** dengan riwayat tetap terjaga.

### 3.2 Core Use Cases per Role
| Role | Use Cases Utama |
| :--- | :--- |
| **`SUPER_ADMIN` (Admin TI / Prakom)** | • Menambah akun struktural (`KEPALA_BPS`, `ADMIN`, `SUPER_ADMIN`), melakukan rotasi jabatan & pergantian Kepala BPS (dengan banner masa transisi), serta memantau *Governance Audit Log*.<br>• Menjalankan *offboarding* (penonaktifan + pencabutan sesi seketika) atau *Smart Hard Delete* untuk akun kosong yang belum pernah login dan tanpa relasi data.<br>• Menjadi *fallback* operasional penuh dan opsional menjadi **Dual-Hat Pembimbing**.<br>• Terlindungi oleh *Last Super Admin Guard* dan pemulihan darurat CLI (`php artisan prisma:grant-superadmin`). |
| **`KEPALA_BPS` (Pimpinan)** | • Memantau *Executive Dashboard* (tren peserta, sebaran kampus/jurusan, kuota kantor, kinerja pembimbingan) secara murni *Read-Only*.<br>• Membaca **seluruh *Blind Review* (umpan balik peserta ke pembimbing)** baik yang masih tersegel selama masa magang maupun setelah selesai secara eksklusif.<br>• Melihat direktori peserta, logbook, proyek, arsip surat (preview/unduh), dan *Audit Log* tata kelola tanpa tombol mutasi. |
| **`ADMIN` (Bagian Umum)** | • Mencatat peserta magang (Jalur Mandiri & Maganghub Kemnaker), mengelola arsip PDF surat pengantar/balasan & CV, serta menetapkan/memindahkan pembimbing.<br>• Mengelola **Master Divisi Dinamis** (tambah/ubah/nonaktifkan/hapus divisi kosong tanpa mengikat Jabatan Fungsional PNS), kuota kantor global, dan 8 aspek penilaian standar.<br>• Mengelola akun `MENTOR` dan `INTERN` (reset sandi, nonaktifkan setelah bimbingan dipindahkan, atau hapus bersih akun salah input yang masih kosong).<br>• Jika aktif sebagai **Dual-Hat Pembimbing**, dapat memverifikasi logbook, meninjau proyek, dan menilai peserta bimbingannya sendiri. |
| **`MENTOR` (Pembimbing BPS)** | • Melengkapi profil pembimbing (divisi penempatan & kuota) tanpa kewajiban mengisi Jabatan Fungsional PNS.<br>• Memverifikasi logbook harian, meninjau proyek akhir & *milestone*, serta mengisi evaluasi bulanan **hanya untuk peserta bimbingannya sendiri**.<br>• Mengelola aspek penilaian kurikulum pribadi (maksimal 5 aspek) dan membaca umpan balik peserta terhadap dirinya setelah masa magang selesai (*unsealed*). |
| **`INTERN` (Peserta Magang)** | • Melengkapi biodata awal (NIM, kampus, jurusan, periode) dan mengunggah CV.<br>• Mengisi logbook harian, mendokumentasikan proyek akhir & *milestone* (Jalur Mandiri), serta mengunduh surat resmi miliknya.<br>• Mengirimkan *Blind Review* (umpan balik terstruktur) untuk pembimbingnya; isi umpan balik tetap tersegel bagi pembimbing selama magang masih berjalan dan dapat dilihat eksklusif oleh Kepala BPS. |

---

## 4. Scope & Non-Goals

Agar pengerjaan proyek tetap terfokus dan selesai tepat waktu sebelum masa magang berakhir (29 Januari), batasan ruang lingkup ditetapkan sebagai berikut:

### 4.1 In-Scope (Apa yang Dikerjakan pada MVP)
* **Public SaaS-Style Landing Page:** Halaman depan publik (tanpa login) yang menyajikan informasi **About PRISMA**, **Fitur Unggulan**, **Panduan Alur Magang (*How to Use* untuk Jalur Mandiri & Maganghub Kemnaker)**, serta **FAQ** sebelum masuk ke halaman Login.
* **Sistem Manajemen Internal (Manual CRUD):** Pengelolaan data riwayat peserta magang aktif maupun alumni (biodata, NIM, durasi/lama magang, jalur masuk, dan proyek akhir) yang diisi secara manual oleh Admin/Mentor melalui form terstruktur.
* **Manajemen Arsip Berkas Magang:** Penyimpanan file PDF surat pengajuan/pengantar magang dan berkas CV pendaftar sebagai arsip terpusat (tanpa ekstraksi data otomatis).
* **Pengelompokan Kampus & Jurusan Terpusat:** Pengelompokan peserta berdasarkan master data Universitas dan Jurusan baku di database PostgreSQL melalui *dropdown* pilihan terstandar.
* **Modul Evaluasi Dua Arah Berprivasi (Blind Review):** Sistem *review* dua arah antara Anak Magang $\leftrightarrow$ Mentor dengan isolasi privasi antar-mentor serta akses penuh bagi Kepala BPS.
* **Fitur AI/ML Utama yang Dieksekusi (Review Sentiment Analytics):** Layanan Python FastAPI untuk menganalisis sentimen ulasan timbal balik (`Positif`, `Netral`, `Negatif`) dan ekstraksi kata kunci evaluasi untuk Executive Dashboard.

### 4.2 Non-Goals / Out-of-Scope (Apa yang TIDAK Dikerjakan pada MVP)
* **Ekstraksi Otomatis Dokumen PDF (Surat & CV):** Sistem TIDAK melakukan pengisian data otomatis (*auto-fill*) dari dokumen PDF yang diunggah. Seluruh data diisi manual oleh staf/mentor.
* **AI Smart Entity Normalization (Fuzzy Matching Kampus/Jurusan):** DITUNDA / DIBEKUKAN. Standardisasi dilakukan langsung melalui pemilihan master data yang sudah ada di database.
* **AI Resume Screening & Auto Mentor Matching:** DITUNDA / DIBEKUKAN. Penyeleksian berkas dan penetapan mentor dilakukan secara manual oleh Admin/Mentor.
* **Bukan Portal Pendaftaran Akun Publik Bebas:** Akun anak magang dibuat oleh Admin/Mentor setelah berkas diverifikasi secara manual.
* **Bukan Sistem Presensi/Absensi Harian Biometrik:** Tidak menggantikan mesin *fingerprint* atau presensi internal harian BPS.
* **Bukan Sistem Penggajian/Keuangan:** Tidak mengelola uang saku atau honorarium.
* **Bukan Generator Infografis Publikasi BPS:** Masalah infografis statistik umum BPS di luar lingkup PRISMA.

---

## 5. Product Features & Justifikasi Kritis ("Mengapa Fitur Ini Harus Ada?")

Bagian ini menjawab pertanyaan kritis (*Devil's Advocate*) mengapa setiap fitur di PRISMA mutlak dibutuhkan dibandingkan cara manual (Excel, Google Form, atau WhatsApp).

### 5.1 Fitur Utama MVP (Wajib Dieksekusi)

| ID | Nama Fitur | Deskripsi Capability | Mengapa Fitur Ini Harus Ada? (Counter-Argument Solusi Manual) |
| :--- | :--- | :--- | :--- |
| **F-01** | **Manajemen Biodata, Kuota, & Riwayat Peserta (Input Manual)** | Pencatatan lengkap profil peserta (Nama, NIM, Kampus, Jurusan, Jalur Masuk, Tanggal Mulai & Selesai, Durasi, Status Aktif/Selesai) secara manual oleh `ADMIN`/`SUPER_ADMIN`, serta kalkulasi sisa kuota aktif berdasarkan irisan rentang tanggal (`start_date <= B AND end_date >= A` untuk status `PENDING`/`ACTIVE`). Status `COMPLETED` (Alumni) mengunci akses tulis peserta secara otomatis setelah masa magang berakhir. | **Kenapa tidak pakai Excel saja?**<br>Excel pasif dan tidak bisa menghitung kuota *real-time* berdasarkan irisan tanggal aktif (`start_date` s.d. `end_date`) per mentor/kantor secara otomatis, serta tidak terhubung langsung dengan hak akses login peserta dan arsip PDF. |
| **F-02** | **Repositori Arsip Berkas (Surat & CV) & Portofolio Proyek** | Penyimpanan terpusat untuk berkas PDF Surat Pengajuan Magang dan CV pelamar (arsip dokumen aman di `storage/app/private` tanpa auto-extract), serta pendataan judul, *milestone*, deskripsi, dan tautan Proyek Magang yang dihasilkan peserta. | **Kenapa tidak simpan di Google Drive / Folder PC?**<br>Di Google Drive, file surat terpisah dari metadata peserta dan hasil proyeknya. Di PRISMA, Biodata + File Berkas + Proyek terikat dalam 1 relasi data utuh dengan kontrol akses berbasis peran. |
| **F-03** | **Grouping Kampus/Jurusan & Master Divisi Dinamis (PostgreSQL)** | Pengelompokan peserta berdasarkan master Universitas/Jurusan baku serta **Master Divisi Dinamis (`divisions`)** yang dapat ditambah, diubah, dinonaktifkan, atau dihapus (jika kosong) oleh `ADMIN`/`SUPER_ADMIN` tanpa mengikat Jabatan Fungsional PNS. | **Kenapa pakai Master Data Terpusat & Divisi Dinamis?**<br>Menjaga konsistensi pengelompokan kampus, jurusan, dan divisi penempatan magang secara deterministik dan fleksibel mengikuti kebutuhan riil BPS Kabupaten. |
| **F-04** | **Zero-Trust Blind Review & Evaluasi Bulanan Terstruktur** | Evaluasi bulanan dari pembimbing ke peserta bimbingannya dan umpan balik akhir (*Blind Review*) dari peserta ke pembimbingnya. Selama masa magang berjalan, umpan balik peserta **tersegel** dan **hanya dapat dilihat oleh `KEPALA_BPS`**; `ADMIN` dan `SUPER_ADMIN` diblokir total dari *Blind Review* pembimbing lain. Setelah peserta selesai/alumni, umpan balik terbuka untuk pembimbing yang bersangkutan dan `KEPALA_BPS`. | **Kenapa pakai sistem Zero-Trust Blind Review & bukan WhatsApp?**<br>1. **WhatsApp tidak terlihat oleh Kepala BPS.**<br>2. **Mencegah Bias Balas Dendam (*Retaliation Bias*):** Peserta bisa menilai jujur tanpa khawatir dibaca pembimbing atau staf administrasi sebelum magang selesai.<br>3. **Anti Konflik Kepentingan:** `KEPALA_BPS` murni *read-only oversight* dan tidak merangkap pembimbing.<br>4. **Rekapitulasi Kuantitatif:** Skor rubrik terstandar (aspek global + aspek kurikulum mentor) untuk evaluasi layanan publik BPS. |
| **F-05** | **Review Sentiment Analytics (Fitur AI/ML Roadmap)** | Layanan Python FastAPI yang menganalisis sentimen teks ulasan timbal balik (`Positif`, `Netral`, `Negatif`) dan mengekstrak *keywords* sentimen secara otomatis saat *review* dikirimkan. | **Kenapa butuh Sentiment Analysis AI?**<br>Kepala BPS tidak sempat membaca ratusan paragraf ulasan satu per satu. AI merangkum polaritas kepuasan magang secara obyektif dan memetakan kata kunci keluhan/apresiasi secara langsung di dashboard. |
| **F-06** | **Executive Oversight Dashboard, Tata Kelola Akun, & Audit Log** | Dasbor eksekutif *read-only* bagi `KEPALA_BPS` (sebaran kampus/jurusan, kuota kantor, *Blind Review*) serta konsol tata kelola akun bagi `SUPER_ADMIN` & `ADMIN` (rotasi Kepala BPS, Dual-Hat toggle, *Offboarding* dengan alasan & pencabutan sesi, *Smart Hard Delete* akun kosong, dan `governance_audit_logs`). | **Kenapa butuh Tata Kelola Siklus Hidup Akun?**<br>Pegawai dan Kepala BPS rutin mengalami mutasi/rotasi. Akun historis tidak boleh dihapus sembarangan agar riwayat magang & surat tidak rusak, sementara akun salah input yang masih kosong tetap bisa dibersihkan secara aman. |
| **F-07** | **Public SaaS Landing Page & Panduan Alur Magang** | Halaman muka publik modern dengan menu *Beranda, Tentang, Fitur, Panduan (Alur Jalur Mandiri vs Maganghub, Matriks 5 Peran)*, dan *FAQ* sebelum pengguna masuk ke portal Login. | **Kenapa tidak langsung halaman form Login kosong saja?**<br>Memberikan transparansi alur birokrasi magang di BPS Kabupaten Banjar kepada publik dan peserta baru, sekaligus mengangkat citra profesional instansi. |

---

### 5.2 Fitur Ditunda / Dibekukan

> [!CAUTION]
> ### PERINGATAN KERAS UNTUK SEMUA AI AGENT & DEVELOPER: JANGAN DIEKSEKUSI!
> Fitur-fitur dalam tabel di bawah ini **DIBEKUKAN / DILARANG DIKERJAKAN** pada fase MVP.  
> 1. **Dilarang membuat pipeline ekstraksi otomatis dokumen (PDF parser/OCR/auto-fill)** untuk form pengajuan maupun CV. Admin/Mentor menginput data secara **MANUAL** via UI Filament.  
> 2. **Dilarang membuat AI Smart Entity Normalization** untuk nama kampus/jurusan. Cukup gunakan relasi master data baku di PostgreSQL dengan input *select/dropdown*.  
> 3. **Dilarang membuat algoritma AI Resume Screening & Auto Mentor Matching**. Penempatan mentor dan seleksi peserta dilakukan secara manual oleh Admin/Mentor.  
> 4. **SATU-SATUNYA fitur AI/Data Science yang boleh dikerjakan di FastAPI hanyalah Sentiment Analysis untuk review dua arah (F-05).**

| ID | Nama Fitur yang Ditunda | Deskripsi yang Dibekukan | Alasan Penundaan & Status |
| :--- | :--- | :--- | :--- |
| **HOLD-01** | **Smart Entity Normalization (AI Fuzzy Normalization Kampus & Jurusan)** | Ekstraksi teks otomatis dari surat/input bebas lalu mencocokkan kemiripan (*fuzzy matching* via RapidFuzz/NLP) ke master kampus/jurusan. | **STATUS: JANGAN DIEKSEKUSI.** Rentan kesalahan parsing dan menambah kompleksitas yang tidak perlu pada MVP. Solusi MVP cukup dropdown master data di PostgreSQL. |
| **HOLD-02** | **Dual-Track Screening & Mentor Matching (AI/DS CV Parsing & Recommendation)** | Ekstraksi teks CV pelamar (PyMuPDF), pembobotan kata kunci TF-IDF/Cosine Similarity, dan rekomendasi penempatan mentor secara otomatis oleh FastAPI. | **STATUS: JANGAN DIEKSEKUSI.** Format CV sangat bervariasi dan seleksi berkas magang di kantor BPS cukup dilakukan secara manual oleh staf pembimbing. |

---

## 6. Minimum Viable Product (MVP) & Status Implementasi

Rilis aplikasi web inti PRISMA (Laravel 12 + Blade + Tailwind CSS 4 + Alpine.js + PostgreSQL 16) telah mengimplementasikan komponen berikut:
1. **Public SaaS Landing Page & Autentikasi 5 Peran + Dual-Hat (Login via Email):** Halaman depan informatif (`/`, `/tentang`, `/fitur`, `/panduan`) dan Dashboard Internal Multi-Role berbasis **Blade + Tailwind CSS 4 + Alpine.js** untuk `SUPER_ADMIN` (Admin TI / Prakom), `KEPALA_BPS` (Pimpinan Read-Only), `ADMIN` (Bagian Administrasi), `MENTOR` (Pembimbing BPS), dan `INTERN` (Peserta Magang).
2. **CRUD Manual Data Peserta, Logbook, Proyek, Master Divisi Dinamis, & Arsip PDF:** Pencatatan biodata secara **MANUAL** (tanpa ekstraksi PDF otomatis), penghitungan kuota berbasis irisan jadwal aktif, pengelolaan divisi dinamis (`divisions`), serta penyimpanan arsip surat & CV di `storage/app/private`.
3. **Tata Kelola Siklus Hidup Akun & Audit Log:** Rotasi jabatan/Kepala BPS, Dual-Hat Mentorship, *Offboarding* dengan alasan & pencabutan sesi, *Smart Hard Delete* khusus akun kosong, *Last Super Admin Guard*, dan `php artisan prisma:grant-superadmin`.
4. **Sistem Zero-Trust Blind Review & Evaluasi Bulanan:** Evaluasi bulanan berjenjang oleh pembimbing + umpan balik peserta yang tersegel selama masa magang dan **eksklusif terlihat oleh `KEPALA_BPS`** sebelum terbuka bagi pembimbing terkait saat peserta selesai.
5. **SATU-SATUNYA Fitur AI/ML pada Roadmap:** *Microservice* Python FastAPI khusus untuk **Review Sentiment Analytics (F-05)** untuk klasifikasi sentimen ulasan dan ekstraksi *keywords* pada Executive Dashboard.
6. **FITUR AI YANG DILARANG DIEKSEKUSI:** Seluruh komponen ekstraksi otomatis PDF, *Smart Entity Normalization AI*, dan *AI Resume Screening / Mentor Matching* **TIDAK BOLEH** dibuat kodenya.

---

## 7. Constraints, Assumptions & Risks

### 7.1 Constraints (Batasan)
* **Batas Waktu (*Timeline*):** Pengembangan, pengujian, dan *deployment* harus selesai sebelum masa magang berakhir pada **29 Januari**.
* **Sumber Daya Pengembang:** Dikerjakan secara berpasangan (*Pair Engineering*) oleh 2 mahasiswa magang (`M. Kaspul Anwar` & `Achmad Fauzil Adhiem`) sehingga arsitektur dibuat *modular* antara Backend/AI (Laravel Core & Python FastAPI) dan Frontend/UI (Laravel Blade, Livewire/Filament, & Tailwind CSS).
* **Infrastruktur Pengembangan & Server:** Pengembangan lokal menggunakan **PHP & Composer Standalone + PostgreSQL + DBeaver** (agar ringan di perangkat pengembang), sedangkan *deployment* ke server internal BPS Kabupaten Banjar mendukung kontainerisasi **Docker Compose** maupun instalasi *native* PHP/PostgreSQL.

### 7.2 Assumptions (Asumsi)
* Staf/Mentor BPS bersedia memberikan *feedback* berkala setiap 1–2 minggu sekali (*Agile Sprint Review*) untuk menyempurnakan detail form dan kriteria evaluasi.
* Server BPS Kabupaten Banjar mendukung eksekusi *Docker Compose* atau lingkungan standar PHP 8.2+ & PostgreSQL (untuk menjalankan aplikasi web Laravel, *microservice* Python FastAPI, dan basis data PostgreSQL).

### 7.3 Risks & Mitigation (Risiko & Mitigasi)
| Risiko | Dampak | Strategi Mitigasi |
| :--- | :--- | :--- |
| **Kebutuhan (*Requirement*) berubah di tengah jalan** | Tinggi | Menerapkan iterasi *Agile* dengan prototipe mingguan agar perubahan terdeteksi sejak dini. |
| **Format surat/CV yang diunggah sangat beragam atau berupa hasil *scan* buram** | Sedang | Menyediakan *fallback* (cadangan) form konfirmasi manual di UI setelah AI melakukan ekstraksi awal, sehingga Admin tetap bisa mengoreksi sebelum disimpan. |
| **Keterbatasan spesifikasi server kantor untuk model AI berukuran besar** | Sedang | Menggunakan model *lightweight* (seperti *TF-IDF*, *RapidFuzz*, atau *Sentence-Transformers* ringan berbasis CPU) di FastAPI yang tidak membutuhkan GPU khusus. |
