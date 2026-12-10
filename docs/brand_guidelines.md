# Brand Guidelines & Design System
**Nama Sistem:** PRISMA (*by BPS Kabupaten Banjar*)  
**Instansi:** Badan Pusat Statistik (BPS) Kabupaten Banjar  
**Versi Dokumen:** 1.1 (Living Document — *Diperbarui untuk Struktur PHP Laravel + Blade/Livewire/Filament + Tailwind CSS*)  

Dokumen ini menjadi acuan tunggal (*Single Source of Truth*) untuk identitas visual, palet warna, tipografi, logo, dan komponen antarmuka (UI) pada aplikasi **PRISMA**. Seluruh halaman wajib mematuhi panduan ini agar tampilan website konsisten dan selaras dengan identitas resmi **Badan Pusat Statistik (BPS)**.

---

## 1. Filosofi Desain & Identitas Visual
PRISMA dirancang dengan gaya **"Modern Government Enterprise"**—memadukan kewibawaan warna resmi logo Badan Pusat Statistik (Biru, Hijau, dan Oranye) dengan tata letak *dashboard* minimalis, bersih, dan kaya akan keterbacaan data (*high data readability*).

* **Tiga Pilar Warna BPS:**
  1. **Biru BPS (*Statistical Blue*):** Melambangkan kepercayaan, profesionalisme, teknologi (IPDS), dan integritas data. Digunakan sebagai **Warna Utama (Primary)**.
  2. **Hijau BPS (*Growth Green*):** Melambangkan pertumbuhan, pembaruan, dan keberhasilan pembinaan talenta magang. Digunakan sebagai **Warna Sekunder / Status Sukses**.
  3. **Oranye BPS (*Energy Orange*):** Melambangkan semangat pelayanan publik, inovasi, dan sorotan penting (*highlight*). Digunakan sebagai **Warna Aksen (Accent / Call-to-Action)**.

---

## 2. Palet Warna (Color Palette)

Berikut adalah kode warna (HEX & Tailwind CSS Token) yang wajib didefinisikan di dalam konfigurasi tema (`tailwind.config.js` dan `resources/css/app.css` pada project Laravel):

### 2.1 Brand Colors (Identitas BPS)
| Peran Warna | Nama Token | Kode HEX | Penggunaan Utama di UI PRISMA |
| :--- | :--- | :--- | :--- |
| **Primary (Biru BPS)** | `bps-blue` / `primary` | `#005596` | *Sidebar* aktif, tombol utama (*Primary Button*), *header* halaman, ikon utama. |
| **Primary Dark (Navy BPS)** | `bps-navy` | `#003366` | *Hover state* tombol utama, latar belakang *Sidebar* gelap, teks judul utama. |
| **Primary Light (Sky BPS)** | `bps-sky` | `#0093DD` | Latar belakang *badge* informasi, *link* aktif, grafik statistik sekunder. |
| **Secondary (Hijau BPS)** | `bps-green` / `secondary` | `#6CBE45` | Indikator status *"Magang Aktif / Selesai"*, lencana jalur Kampus, grafik pertumbuhan. |
| **Accent (Oranye BPS)** | `bps-orange` / `accent` | `#F7941E` | Lencana fitur **AI/ML Recommendation**, jalur *Maganghub Kemnaker*, notifikasi penting. |

### 2.2 Neutral & Surface Colors (Background & Teks)
Agar mata pengguna tidak lelah saat melihat tabel data peserta dan dokumen surat, gunakan dominasi warna netral terang (*clean slate*):

| Nama Token | Kode HEX | Penggunaan Utama |
| :--- | :--- | :--- |
| **Background App** | `#F8FAFC` (`slate-50`) | Warna latar belakang utama halaman *dashboard* (di luar kartu/tabel). |
| **Surface / Card** | `#FFFFFF` (`white`) | Latar belakang kartu statistik, tabel peserta, dan *modal/dialog* form. |
| **Text Primary** | `#0F172A` (`slate-900`) | Warna teks utama (judul, nama peserta, isi tabel). |
| **Text Secondary / Muted** | `#475569` (`slate-600`) | Warna teks pendukung (NIM, label tanggal, *caption*). |
| **Border / Divider** | `#E2E8F0` (`slate-200`) | Garis pembatas tabel, *border* kartu, dan *input field*. |

### 2.3 Semantic / Status Colors
| Status | Kode HEX | Konteks di PRISMA |
| :--- | :--- | :--- |
| **Success** | `#16A34A` (`green-600`) | Sentimen *Review* Positif, Surat Lengkap, Skor Kecocokan CV Tinggi (`>= 80%`). |
| **Warning** | `#D97706` (`amber-600`) | Kuota Magang Hampir Penuh, Anomali Nama Kampus Terdeteksi (Butuh Konfirmasi). |
| **Danger / Error** | `#DC2626` (`red-600`) | Sentimen *Review* Negatif, Kuota Penuh, Gagal Unggah Berkas. |

---

## 3. Tipografi (Typography)

PRISMA menerapkan sistem **2 font** bergaya **Modern Gov + Modern SaaS** yang bersih, berwibawa, dan jernih pada tampilan data maupun angka statistik:

* **Primary Font (Heading, UI, Body, & Angka KPI/Statistik):** **`Public Sans`** (via Google Fonts, bobot `400`, `500`, `600`, `700` + italic `400`).
  * *Alasan:* Dikembangkan langsung oleh U.S. Web Design System (USWDS) untuk layanan publik dan data negara—netral, kredibel, dan bebas kesan template generik.
  * *Aturan Heading:* Bobot `600` dengan *tight tracking* (`-0.028em` di dashboard, `-0.03em` hingga `-0.035em` di halaman publik & login).
  * *Aturan Angka Statistik & KPI:* Memakai **`Public Sans`** dengan `font-variant-numeric: tabular-nums` agar angka enak dipandang dan sejajar vertikal di tabel maupun grafik.
* **Monospace Font (Khusus Kode & Identitas Teknis):** **`JetBrains Mono`** (bobot `400`, `500`, `600`).
  * *Alasan:* Digunakan secara selektif untuk **NIM, NIP, Nomor Surat, nomor telepon, kata sandi sementara, dan kode divisi/ekstensi file** agar karakter `0` vs `O` dan `1` vs `l` mudah dibedakan.

### Skala Ukuran Teks (Type Scale)
* **Page Title (H1):** `21px–25px` di dashboard (`clamp(21px, 1vw + 17px, 25px)`), `font-semibold` (`600`), *tracking* `-0.028em`, warna `bps-navy`
* **Section Title (H2):** `18px`, `font-semibold` (`600`), warna `bps-navy`
* **Card Title (H3):** `15px–16px`, `font-semibold` (`600`)
* **Body / Table Text:** `14px`–`16px`, `font-normal` (`400`), warna `slate-700` / `slate-900`
* **Badge / Caption:** `12px`–`13px`, `font-medium` (`500`)

---

## 4. Logo & Aset Visual

Di dalam aplikasi PRISMA, terdapat kombinasi identitas **BPS Kabupaten Banjar** dan identitas produk **PRISMA**:
1. **Header / Pojok Kiri Atas Sidebar:**
   * Menampilkan **Logo Resmi BPS** berdampingan dengan teks:
     * Baris 1 (Tebal): **PRISMA**
     * Baris 2 (Kecil/Muted): *BPS Kabupaten Banjar*
2. **Format Penyimpanan Logo:**
   * Gunakan format `.svg` atau `.png` transparan beresolusi tinggi agar tidak pecah di layar beresolusi besar.

---

## 5. Dimana Menyimpan Data Desain Ini di Dalam Project?

Agar seluruh halaman website otomatis konsisten (tanpa harus menghafal kode warna `#005596` berulang-ulang di setiap halaman), berikut adalah tempat penyimpanannya di struktur project `D:\prisma`:

```text
D:\prisma\
├── docs\
│   ├── brand_guidelines.md       <-- 1. Dokumen panduan ini (sebagai acuan dokumentasi)
│   └── diagrams\                 <--    Folder penyimpanan file gambar diagram jika ada (.png/.svg)
│
└── web\ (Folder Project Utama PHP Laravel)
    ├── public\
    │   └── assets\
    │       ├── logos\
    │       │   ├── logo-bps.svg          <-- 2. File fisik Logo BPS Resmi
    │       │   ├── logo-prisma.svg       <--    File fisik Logo PRISMA
    │       │   └── favicon.ico
    │       └── images\
    │           └── bg-login-bps.webp     <--    Foto Kantor BPS Kab. Banjar untuk halaman Login
    │
    ├── resources\
    │   ├── views\
    │   │   ├── layouts\
    │   │   │   ├── guest.blade.php       <-- 3. Layout Public SaaS Landing Page & Login (Load Font Public Sans + JetBrains Mono)
    │   │   │   └── app.blade.php         <--    Layout Dashboard Multi-Role
    │   │   └── components\               <--    Komponen Blade reusable (Button, Badge, StatCard BPS)
    │   └── css\
    │       └── app.css                   <-- 4. Tempat direktif Tailwind & CSS Variables (--primary: #005596, dll)
    │
    ├── app\
    │   └── Support\
    │       └── BpsTheme.php              <-- 5. Konstanta warna untuk Grafik/Chart (Chart.js / ApexCharts) & Panel
    │
    └── tailwind.config.js                <-- 6. Tempat mendaftarkan class `bg-bps-blue`, `text-bps-orange`
```

### Contoh Cara Pakai di Kode Blade Nanti (`tailwind.config.js`):
Saat Anda mendaftarkan palet warna di `tailwind.config.js`, Anda cukup menulis class standar di file `.blade.php` seperti:
* `<button class="bg-bps-blue hover:bg-bps-navy text-white">` (Otomatis biru resmi BPS!)
* `<span class="bg-bps-orange/10 text-bps-orange">` (Otomatis untuk label AI/Maganghub!)
* `<span class="bg-bps-green/10 text-bps-green">` (Otomatis untuk label Jalur Kampus / Aktif!)
