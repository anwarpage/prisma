<?php

namespace Database\Seeders;

use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\ProjectHistory;
use App\Models\ProjectMilestone;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder portofolio Proyek Akhir realistis BPS Kabupaten Banjar untuk evaluasi UI/UX & demo produk.
 *
 * Terpisah dari DatabaseSeeder agar automated test tetap cepat & deterministik.
 * Jalankan: php artisan db:seed --class=RealisticProjectShowcaseSeeder
 * Idempoten: aman dijalankan berulang kali tanpa menduplikasi proyek.
 */
class RealisticProjectShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('local')->makeDirectory('private/pdfs');

        $allInterns = InternProfile::with(['user', 'mentor.user', 'mentor.division', 'institution'])
            ->orderByDesc('status')
            ->orderBy('id')
            ->get();

        if ($allInterns->isEmpty()) {
            $this->command?->warn('Tidak ada data peserta magang. Jalankan DatabaseSeeder terlebih dahulu.');

            return;
        }

        $byName = $allInterns->keyBy(fn (InternProfile $i) => mb_strtolower(trim((string) $i->user?->name)));
        $fallbackPool = $allInterns->values();
        $fallbackCursor = 0;

        $pickIntern = function (string $preferredName) use ($byName, $fallbackPool, &$fallbackCursor): InternProfile {
            $key = mb_strtolower(trim($preferredName));
            if ($byName->has($key)) {
                return $byName->get($key);
            }
            $picked = $fallbackPool[$fallbackCursor % $fallbackPool->count()];
            $fallbackCursor++;

            return $picked;
        };

        // Gabungkan 2 entri PRISMA terpisah peninggalan seed lama agar tidak duplikat di halaman pertama
        InternProject::whereIn('title', [
            'PRISMA — Arsitektur Backend PostgreSQL, RBAC Policy & AI Sentiment Engine',
            'PRISMA — Design System BPS, Public SaaS Landing Page & Multi-Role Dashboard UI',
        ])->delete();

        $specs = [
            [
                'title' => 'PRISMA — Platform Manajemen & Evaluasi Magang BPS Kabupaten Banjar',
                'category' => 'APLIKASI_WEB',
                'description' => "Membangun sistem informasi manajemen magang terpadu untuk menggantikan pencatatan manual berbasis spreadsheet dan pesan chat di BPS Kabupaten Banjar.\n\nRuang lingkup mencakup pendaftaran peserta, penempatan pembimbing berbasis kanban drag-and-drop, absensi dan logbook harian dengan cetak rekap PDF resmi, evaluasi bulanan berbasis snapshot aspek kurikulum, umpan balik pembimbing model blind-review, arsip dokumen hybrid (PDF lokal & Google Drive), hingga portofolio proyek akhir individu maupun tim.\n\nDampak operasional: memangkas waktu rekapitulasi administrasi magang bulanan dari 2 hari menjadi kurang dari 15 menit serta menjaga jejak audit lintas angkatan peserta.",
                'tech_stack' => ['Laravel 12', 'PostgreSQL', 'Blade', 'JavaScript', 'CSS Design Tokens', 'DomPDF'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/prisma-platform'],
                    ['label' => 'Live Demo', 'url' => 'https://prisma.banjarkab.bps.go.id'],
                    ['label' => 'Desain Figma', 'url' => 'https://www.figma.com/file/bps6303/PRISMA-Design-System'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtu.be/prisma-bps-banjar-demo'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-user-guide-prisma.pdf',
                    'name' => 'User-Guide-PRISMA-BPS-Banjar-v2.pdf',
                    'lines' => [
                        'PANDUAN PENGGUNA - PRISMA BPS KABUPATEN BANJAR (v2.0)',
                        '1. Pengenalan Peran: Super Admin, Admin, Kepala BPS, Pembimbing, Peserta',
                        '2. Alur Onboarding Peserta, Pengisian Absen & Logbook Harian',
                        '3. Penempatan Pembimbing via Kanban & Evaluasi Bulanan',
                        '4. Dokumentasi Proyek Akhir Individu/Tim & Verifikasi Penghapusan',
                    ],
                ],
                'members' => [
                    ['name' => 'M. Kaspul Anwar', 'role' => 'Backend & Arsitektur', 'is_lead' => true],
                    ['name' => 'Achmad Fauzil Adhiem', 'role' => 'Frontend & UI/UX', 'is_lead' => false],
                    ['name' => 'Ahmad Fikri Haikal', 'role' => 'QA & Dokumentasi', 'is_lead' => false],
                ],
                'created_at' => '2026-10-12 09:15:00',
                'updated_at' => '2026-12-28 15:40:00',
                'notes' => [
                    [
                        'date' => '2026-12-27',
                        'by' => 'mentor',
                        'title' => 'Review final halaman Proyek Akhir & mekanisme penghapusan aman',
                        'description' => 'Tampilan daftar proyek sudah selaras dengan Data Peserta dan Data Mentor. Penambahan verifikasi judul proyek gaya GitHub pada Zona Berbahaya membantu mencegah penghapusan tidak sengaja oleh peserta.',
                    ],
                    [
                        'date' => '2026-12-18',
                        'by' => 'lead',
                        'title' => 'Penyempurnaan ekspor PDF logbook bulanan sesuai kop surat BPS Banjar',
                        'description' => 'Menyesuaikan margin tanda tangan pembimbing, menambahkan ringkasan jumlah hadir/izin/dinas luar, serta memastikan hasil cetak rapi di kertas A4.',
                    ],
                    [
                        'date' => '2026-11-29',
                        'by' => 'member',
                        'title' => 'Audit konsistensi komponen modal, tabel, dan mode gelap',
                        'description' => 'Seluruh modal form distandarkan menggunakan backdrop statis agar pengguna tidak kehilangan isian ketika klik area luar secara tidak sengaja.',
                    ],
                    [
                        'date' => '2026-10-20',
                        'by' => 'mentor',
                        'title' => 'Kick-off arsitektur basis data & pemisahan hak akses 5 peran',
                        'description' => 'Disepakati penggunaan isolasi data berbasis pembimbing dan penyimpanan snapshot nilai evaluasi bulanan agar perubahan kurikulum tidak mengubah nilai historis.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek "PRISMA — Platform Manajemen & Evaluasi Magang BPS Kabupaten Banjar" ditambahkan', 'note' => 'Aplikasi Web / Mobile · 4 tautan + PDF · Tim 3 orang', 'at' => '2026-10-12 09:15:00'],
                    ['type' => 'NOTE_ADDED', 'title' => 'Catatan diskusi ditambahkan: Kick-off arsitektur basis data & pemisahan hak akses 5 peran', 'note' => null, 'at' => '2026-10-20 14:10:00'],
                    ['type' => 'UPDATED', 'title' => 'Lampiran User Guide PDF diperbarui ke v2.0', 'note' => 'Menambahkan bab Dokumentasi Proyek Akhir & Keamanan Akun 2FA', 'at' => '2026-12-22 11:05:00'],
                    ['type' => 'UPDATED', 'title' => 'Detail proyek diperbarui', 'note' => 'Penambahan tautan Demo YouTube & penyelarasan peran tim', 'at' => '2026-12-28 15:40:00'],
                ],
            ],
            [
                'title' => 'Sistem Inventarisasi & Peminjaman Perangkat CAPI Survei Lapangan',
                'category' => 'APLIKASI_WEB',
                'description' => "Aplikasi web internal untuk melacak ketersediaan tablet Android, powerbank, dan perlengkapan survei CAPI (Computer-Assisted Personal Interviewing) yang dipinjamkan kepada mitra statistik lapangan BPS Kabupaten Banjar.\n\nFitur utama meliputi pemindaian QR aset perangkat, pencatatan kondisi barang saat serah-terima dan pengembalian, pengingat otomatis jatuh tempo pengembalian per kegiatan survei (Susenas, Sakernas, SE2026), serta berita acara peminjaman siap cetak.\n\nDengan pencatatan terpusat, tim IPDS dan Fungsi Produksi dapat memantau stok perangkat siap pakai secara real-time sebelum pelatihan petugas dimulai.",
                'tech_stack' => ['Laravel', 'MySQL', 'Tailwind CSS', 'QR Scanner', 'Alpine.js'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/capi-asset-tracker'],
                    ['label' => 'Live Demo', 'url' => 'https://capi-demo.banjarkab.bps.go.id'],
                    ['label' => 'Desain Figma', 'url' => 'https://www.figma.com/file/bps6303/CAPI-Inventory-UI'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-panduan-capi.pdf',
                    'name' => 'Panduan-Inventaris-CAPI-BPS-Banjar.pdf',
                    'lines' => [
                        'PANDUAN OPERASIONAL - INVENTARIS PERANGKAT CAPI BPS BANJAR',
                        '1. Registrasi Aset Tablet & Cetak Label QR Code',
                        '2. Pencatatan Peminjaman & Berita Acara Serah Terima Mitra',
                        '3. Checklist Kondisi Fisik Pengembalian & Laporan Perangkat Rusak',
                    ],
                ],
                'members' => [
                    ['name' => 'M. Kaspul Anwar', 'role' => 'Backend Developer', 'is_lead' => true],
                    ['name' => 'Dewi Nadhira Rahmawati', 'role' => 'Frontend Developer', 'is_lead' => false],
                    ['name' => 'Intan Humaira', 'role' => 'Database & API', 'is_lead' => false],
                    ['name' => 'Arif Hermawan', 'role' => 'QA & SOP Lapangan', 'is_lead' => false],
                ],
                'created_at' => '2026-11-02 10:00:00',
                'updated_at' => '2026-12-27 14:20:00',
                'notes' => [
                    [
                        'date' => '2026-12-24',
                        'by' => 'mentor',
                        'title' => 'Uji coba pemindaian QR pada 15 unit tablet inventaris kantor',
                        'description' => 'Proses check-out dan check-in berjalan rata-rata 18 detik per unit. Disarankan menambahkan kolom nomor seri baterai cadangan pada formulir berita acara.',
                    ],
                    [
                        'date' => '2026-12-10',
                        'by' => 'lead',
                        'title' => 'Integrasi daftar kegiatan survei dan batas pengembalian otomatis',
                        'description' => 'Setiap batch peminjaman kini terhubung ke jadwal survei sehingga operator langsung melihat daftar perangkat yang melewati tenggat.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Aplikasi Web / Mobile · Tim 4 orang', 'at' => '2026-11-02 10:00:00'],
                    ['type' => 'UPDATED', 'title' => 'User Guide & hasil uji lapangan ditambahkan', 'note' => 'Uji QR 15 unit perangkat', 'at' => '2026-12-27 14:20:00'],
                ],
            ],
            [
                'title' => 'Dashboard Monitoring Kerangka Sampel Area (KSA) Padi 20 Kecamatan',
                'category' => 'DASHBOARD_BI',
                'description' => "Dashboard interaktif untuk memantau progres amatan bulanan fase tumbuh padi (vegetatif awal, vegetatif akhir, generatif, panen, persiapan lahan, dan puso) di 20 kecamatan Kabupaten Banjar.\n\nData mentah hasil amatan bulanan dibersihkan menggunakan skrip Python sebelum dimuat ke visualisasi interaktif dengan filter kecamatan, subround, dan perbandingan tren tahun sebelumnya (YoY).\n\nMembantu Fungsi Statistik Produksi mengidentifikasi wilayah kecamatan dengan keterlambatan amatan lebih cepat dan menyiapkan bahan paparan rapat koordinasi Dinas Pertanian.",
                'tech_stack' => ['Looker Studio', 'Python', 'Pandas', 'Google Sheets API', 'GeoJSON'],
                'links' => [
                    ['label' => 'Live Demo', 'url' => 'https://lookerstudio.google.com/reporting/ksa-padi-banjar-2026'],
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/ksa-padi-etl-pipeline'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/file/d/ksa-banjar-guide-2026/view'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-dashboard-ksa.pdf',
                    'name' => 'Panduan-Dashboard-KSA-Padi-Banjar.pdf',
                    'lines' => [
                        'PANDUAN PEMBARUAN DATA - DASHBOARD KSA PADI KAB. BANJAR',
                        '1. Format File Ekspor Bulanan dari Aplikasi KSA Pusat',
                        '2. Menjalankan Skrip Pembersihan & Agregasi per Kecamatan (20 Kec.)',
                        '3. Interpretasi Grafik Fase Tumbuh Padi & Peta Sebaran Panen',
                    ],
                ],
                'members' => [
                    ['name' => 'Putri Maulida Kusuma', 'role' => 'Data Visualization', 'is_lead' => true],
                    ['name' => 'Arif Hermawan', 'role' => 'Data Pipeline & ETL', 'is_lead' => false],
                ],
                'created_at' => '2026-10-28 08:45:00',
                'updated_at' => '2026-12-26 16:15:00',
                'notes' => [
                    [
                        'date' => '2026-12-22',
                        'by' => 'mentor',
                        'title' => 'Penyelarasan kode 3 digit kecamatan BPS dan palet warna fase tumbuh',
                        'description' => 'Urutan kode kecamatan 010–200 sudah sesuai standar MFD BPS. Warna fase panen dan puso dibuat kontras agar mudah dibaca saat proyeksi rapat.',
                    ],
                    [
                        'date' => '2026-12-03',
                        'by' => 'lead',
                        'title' => 'Pembuatan skrip agregasi otomatis untuk subround I–III',
                        'description' => 'Waktu pembaruan data bulanan berkurang dari 3 jam pengolahan manual menjadi 5 menit menjalankan pipeline Python.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Dashboard & Visualisasi · Tim 2 orang', 'at' => '2026-10-28 08:45:00'],
                    ['type' => 'UPDATED', 'title' => 'Pembaruan data Desember 2026 & panduan PDF', 'note' => null, 'at' => '2026-12-26 16:15:00'],
                ],
            ],
            [
                'title' => 'Otomasi Validasi & Pembersihan Anomali Microdata Susenas 2026',
                'category' => 'OTOMASI_SCRIPT',
                'description' => "Kumpulan skrip CLI berbasis Python untuk menjalankan 34 aturan validasi konsistensi antarblok pada microdata Survei Sosial Ekonomi Nasional (Susenas) sebelum pengiriman ke BPS Provinsi Kalimantan Selatan.\n\nSkrip otomatis mendeteksi nilai ekstrem pengeluaran rumah tangga, ketidaksesuaian umur dengan jenjang pendidikan, duplikasi nomor urut sampel (NUS), serta menghasilkan laporan pengecekan berformat Excel dengan sorotan warna per baris anomali.\n\nMengurangi risiko kesalahan entri berulang dan mempercepat tahapan pemeriksaan kualitas data oleh pengawas lapangan.",
                'tech_stack' => ['Python', 'Pandas', 'OpenPyXL', 'Pytest', 'CLI'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/susenas-rule-validator'],
                    ['label' => 'Dokumentasi', 'url' => 'https://docs.google.com/document/d/susenas-validation-rules-6303'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-validator-susenas.pdf',
                    'name' => 'Manual-CLI-Validator-Susenas-6303.pdf',
                    'lines' => [
                        'MANUAL PENGGUNAAN - VALIDATOR MICRODATA SUSENAS 6303',
                        '1. Instalasi Lingkungan Python & Dependensi Offline',
                        '2. Daftar 34 Rule Validasi Konsistensi Blok Keterangan & Pengeluaran',
                        '3. Membaca Laporan Anomali Excel & Prosedur Konfirmasi PCL/PML',
                    ],
                ],
                'members' => [
                    ['name' => 'Intan Humaira', 'role' => 'Python Engineer', 'is_lead' => true],
                    ['name' => 'Rizal Zulkarnain', 'role' => 'Rule Validasi Statistik', 'is_lead' => false],
                ],
                'created_at' => '2026-11-05 11:20:00',
                'updated_at' => '2026-12-25 13:50:00',
                'notes' => [
                    [
                        'date' => '2026-12-20',
                        'by' => 'mentor',
                        'title' => 'Validasi 34 rule menggunakan sampel data simulasi 450 rumah tangga',
                        'description' => 'Seluruh kasus anomali umur-pendidikan dan outlier konsumsi pangan berhasil tertangkap tanpa false positive. Tambahkan flag ekspor ringkasan per kecamatan.',
                    ],
                    [
                        'date' => '2026-12-06',
                        'by' => 'lead',
                        'title' => 'Penambahan unit test untuk setiap rule validasi',
                        'description' => 'Total 42 skenario uji otomatis dibuat menggunakan Pytest agar pembaruan aturan di tahun berikutnya tetap aman.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Otomasi & Script · Tim 2 orang (Lintas Divisi)', 'at' => '2026-11-05 11:20:00'],
                    ['type' => 'UPDATED', 'title' => 'Penambahan 8 rule pengeluaran non-makanan & manual PDF', 'note' => null, 'at' => '2026-12-25 13:50:00'],
                ],
            ],
            [
                'title' => 'Analisis Spasial Tren Kemiskinan & Akses Layanan Dasar Kab. Banjar 2021–2026',
                'category' => 'ANALISIS_DATA',
                'description' => "Kajian kuantitatif perkembangan garis kemiskinan, persentase penduduk miskin (P0), indeks kedalaman (P1), dan indeks keparahan kemiskinan (P2) Kabupaten Banjar periode 2021–2026 beserta korelasinya terhadap akses air minum layak dan sanitasi.\n\nPengolahan data dilakukan menggunakan R dan Python dengan pendekatan regresi panel sederhana dan pemetaan klaster kecamatan menggunakan QGIS untuk mengidentifikasi kantong kerentanan sosial.\n\nHasil analisis disusun sebagai bahan pendukung paparan indikator makro sosial BPS Kabupaten Banjar kepada Bappedalitbang.",
                'tech_stack' => ['R Studio', 'Python', 'QGIS', 'SPSS', 'Excel'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/analisis-kemiskinan-2021-2026'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/drive/folders/analisis-kemiskinan-banjar'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-analisis-kemiskinan.pdf',
                    'name' => 'Laporan-Analisis-Kemiskinan-Banjar-2026.pdf',
                    'lines' => [
                        'LAPORAN ANALISIS - TREN KEMISKINAN KABUPATEN BANJAR 2021-2026',
                        '1. Metodologi Penghitungan Indikator P0, P1, P2 & Garis Kemiskinan',
                        '2. Analisis Komparatif Antar Kabupaten/Kota di Kalimantan Selatan',
                        '3. Pemetaan Klaster Akses Layanan Dasar & Rekomendasi Kebijakan',
                    ],
                ],
                'members' => [
                    ['name' => 'Nadia Putri Azzahra', 'role' => 'Data Analyst', 'is_lead' => true],
                ],
                'created_at' => '2026-10-18 09:30:00',
                'updated_at' => '2026-12-24 11:10:00',
                'notes' => [
                    [
                        'date' => '2026-12-19',
                        'by' => 'mentor',
                        'title' => 'Verifikasi angka resmi publikasi BRS & konsistensi desimal tabel',
                        'description' => 'Seluruh angka P0–P2 telah diverifikasi ulang terhadap Berita Resmi Statistik (BRS) BPS Kalimantan Selatan dan siap dijadikan lampiran presentasi.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Analisis & Olah Data · Individu', 'at' => '2026-10-18 09:30:00'],
                    ['type' => 'UPDATED', 'title' => 'Laporan final PDF dan notebook R diunggah', 'note' => null, 'at' => '2026-12-24 11:10:00'],
                ],
            ],
            [
                'title' => 'Seri Infografis Publikasi "Kabupaten Banjar Dalam Angka 2026"',
                'category' => 'DESAIN_INFOGRAFIS',
                'description' => "Perancangan 18 set infografis tematik bergaya editorial modern untuk mendampingi rilis publikasi tahunan Kabupaten Banjar Dalam Angka 2026 pada kanal website resmi dan media sosial BPS Kabupaten Banjar.\n\nTopik meliputi profil kependudukan 20 kecamatan, pertumbuhan ekonomi & PDRB, produksi padi dan hortikultura, tingkat pengangguran terbuka, serta indeks pembangunan manusia. Seluruh templat disusun menggunakan sistem komponen Figma agar mudah diperbarui untuk edisi 2027.\n\nDilengkapi panduan tipografi, hierarki warna standar identitas BPS, serta format ekspor siap pakai untuk Instagram Carousel, X, dan banner portal.",
                'tech_stack' => ['Figma', 'Adobe Illustrator', 'Canva Pro', 'Datawrapper'],
                'links' => [
                    ['label' => 'Desain Figma', 'url' => 'https://www.figma.com/file/bps6303/Infografis-DDA-Banjar-2026'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/drive/folders/aset-infografis-dda-2026'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtu.be/showcase-dda-banjar-2026'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-brand-kit-dda.pdf',
                    'name' => 'Brand-Kit-Infografis-DDA-Banjar-2026.pdf',
                    'lines' => [
                        'BRAND KIT & KATALOG INFOGRAFIS - BANJAR DALAM ANGKA 2026',
                        '1. Sistem Grid 1080x1350 & Palet Warna Identitas Resmi BPS',
                        '2. Panduan Penulisan Judul Factual & Sitasi Sumber Data',
                        '3. Daftar 18 Templat Modular Siap Pakai untuk Tim Diseminasi',
                    ],
                ],
                'members' => [
                    ['name' => 'Kartika Fitriani', 'role' => 'Visual Designer', 'is_lead' => true],
                    ['name' => 'Tania Utami', 'role' => 'Copywriting & Verifikasi Data', 'is_lead' => false],
                ],
                'created_at' => '2026-11-08 13:00:00',
                'updated_at' => '2026-12-23 15:25:00',
                'notes' => [
                    [
                        'date' => '2026-12-17',
                        'by' => 'mentor',
                        'title' => 'Penyesuaian kontras teks catatan kaki sumber data BPS',
                        'description' => 'Ukuran font sitasi sumber data dinaikkan menjadi minimal 18px pada kanvas 1080px agar tetap terbaca nyaman di layar ponsel.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Desain & Infografis · Tim 2 orang', 'at' => '2026-11-08 13:00:00'],
                    ['type' => 'UPDATED', 'title' => '18 set infografis final & Brand Kit PDF ditambahkan', 'note' => null, 'at' => '2026-12-23 15:25:00'],
                ],
            ],
            [
                'title' => 'Portal Antrean & Buku Tamu Digital Pelayanan Statistik Terpadu (PST)',
                'category' => 'APLIKASI_WEB',
                'description' => "Aplikasi web antrean kunjungan dan buku tamu digital untuk Ruang Pelayanan Statistik Terpadu (PST) BPS Kabupaten Banjar yang melayani permintaan data mahasiswa, peneliti, OPD, dan masyarakat umum.\n\nPengunjung dapat mengisi formulir kebutuhan data melalui tablet lobi atau pindai QR dari ponsel pribadi, memilih jenis layanan (konsultasi statistik, permintaan data mikro, rekomendasi kegiatan statistik), dan langsung menerima nomor antrean beserta ringkasan kepuasan layanan pasca-konsultasi.\n\nData kunjungan otomatis teragregasi menjadi laporan bulanan evaluasi Indeks Kepuasan Masyarakat (IKM).",
                'tech_stack' => ['Laravel', 'PostgreSQL', 'Livewire', 'Tailwind CSS'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/pst-digital-queue'],
                    ['label' => 'Live Demo', 'url' => 'https://pst-demo.banjarkab.bps.go.id'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtu.be/pst-digital-banjar-walkthrough'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-panduan-pst.pdf',
                    'name' => 'Panduan-Operator-PST-Digital-Banjar.pdf',
                    'lines' => [
                        'PANDUAN OPERATOR - PORTAL ANTREAN & BUKU TAMU PST BPS BANJAR',
                        '1. Alur Registrasi Tamu Mandiri (Tablet Lobi & QR Ponsel)',
                        '2. Panel Petugas Layanan: Panggil Antrean & Catat Output Data',
                        '3. Ekspor Rekap Kunjungan Bulanan & Laporan Survei IKM',
                    ],
                ],
                'members' => [
                    ['name' => 'Dewi Nadhira Rahmawati', 'role' => 'Fullstack Developer', 'is_lead' => true],
                    ['name' => 'Ilham Firdaus', 'role' => 'UI/UX & Integrasi QR', 'is_lead' => false],
                ],
                'created_at' => '2026-11-01 09:00:00',
                'updated_at' => '2026-12-22 10:30:00',
                'notes' => [
                    [
                        'date' => '2026-12-16',
                        'by' => 'mentor',
                        'title' => 'Simulasi layanan di loket PST bersama petugas front-office',
                        'description' => 'Formulir kunjungan disederhanakan menjadi 5 kolom wajib agar pengunjung tidak perlu antre lama saat mengisi buku tamu.',
                    ],
                    [
                        'date' => '2026-11-28',
                        'by' => 'lead',
                        'title' => 'Penambahan ekspor rekap bulanan ke format Excel untuk laporan PST',
                        'description' => 'Rekap jumlah pengunjung per kategori instansi dan jenis layanan kini dapat diunduh sekali klik oleh petugas.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Aplikasi Web / Mobile · Tim 2 orang', 'at' => '2026-11-01 09:00:00'],
                    ['type' => 'UPDATED', 'title' => 'Simulasi front-office & pembaruan panduan operator', 'note' => null, 'at' => '2026-12-22 10:30:00'],
                ],
            ],
            [
                'title' => 'Dashboard Pemantauan Fluktuasi Harga Komoditas Strategis Pasar Martapura',
                'category' => 'DASHBOARD_BI',
                'description' => "Visualisasi mingguan pergerakan harga 22 komoditas pangan strategis (beras lokal Siam Unus, cabai rawit, bawang merah, daging ayam ras, telur, minyak goreng) hasil pencatatan Survei Harga Konsumen di Pasar Batuah Martapura.\n\nDilengkapi indikator perubahan harga mingguan (WoW), perbandingan musiman menjelang hari besar keagamaan, serta penandaan otomatis komoditas pemicu andil inflasi tertinggi.\n\nMendukung tim Statistik Distribusi menyusun ringkasan cepat bagi Tim Pengendalian Inflasi Daerah (TPID) Kabupaten Banjar.",
                'tech_stack' => ['Power BI', 'Python', 'Excel Power Query', 'DAX'],
                'links' => [
                    ['label' => 'Live Demo', 'url' => 'https://app.powerbi.com/view?r=harga-martapura-bps6303'],
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/shk-price-monitor'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-dashboard-harga.pdf',
                    'name' => 'Manual-Dashboard-Harga-Pasar-Martapura.pdf',
                    'lines' => [
                        'MANUAL PENGGUNA - DASHBOARD HARGA KOMODITAS PASAR MARTAPURA',
                        '1. Struktur Tabel Pencatatan Mingguan 22 Komoditas Strategis',
                        '2. Refresh Otomatis Power Query & Perhitungan Perubahan WoW/MoM',
                        '3. Cetak Ringkasan 1 Halaman untuk Rapat Mingguan TPID Kab. Banjar',
                    ],
                ],
                'members' => [
                    ['name' => 'Salsabila Humaira', 'role' => 'Analisis Harga', 'is_lead' => true],
                    ['name' => 'Irfan Firmansyah', 'role' => 'BI Developer', 'is_lead' => false],
                ],
                'created_at' => '2026-10-25 10:15:00',
                'updated_at' => '2026-12-21 14:45:00',
                'notes' => [
                    [
                        'date' => '2026-12-15',
                        'by' => 'mentor',
                        'title' => 'Tambahkan klasifikasi beras lokal khas Banjar (Siam Unus & Karang Dukuh)',
                        'description' => 'Pemisahan varietas beras lokal membuat pembacaan tren harga pasar Martapura jauh lebih representatif saat rapat TPID.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Dashboard & Visualisasi · Tim 2 orang', 'at' => '2026-10-25 10:15:00'],
                    ['type' => 'UPDATED', 'title' => 'Pemisahan varietas beras lokal & manual PDF', 'note' => null, 'at' => '2026-12-21 14:45:00'],
                ],
            ],
            [
                'title' => 'Kajian Pertumbuhan Ekonomi Sektoral & Daya Saing UMKM Martapura 2026',
                'category' => 'KAJIAN_LAPORAN',
                'description' => "Naskah kajian ekonomi daerah yang menganalisis pergeseran struktur PDRB Kabupaten Banjar menurut 17 lapangan usaha periode 2021–2025 serta profil ketahanan UMKM kerajinan batu permata, kuliner, dan perdagangan eceran di koridor Martapura–Gambut.\n\nMenggunakan metode Location Quotient (LQ) dan Shift-Share untuk memetakan sektor basis unggulan daerah, dilengkapi wawancara terstruktur dengan pelaku usaha kecil dan kompilasi data sekunder instansi daerah.\n\nKajian disusun sebagai referensi pelengkap penyusunan publikasi PDRB Menurut Lapangan Usaha Kabupaten Banjar.",
                'tech_stack' => ['Excel', 'SPSS', 'QGIS', 'LaTeX'],
                'links' => [
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/file/d/kajian-umkm-martapura-2026/view'],
                    ['label' => 'Dokumentasi', 'url' => 'https://drive.google.com/drive/folders/lampiran-tabel-lq-shiftshare'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-kajian-umkm.pdf',
                    'name' => 'Kajian-Ekonomi-UMKM-Martapura-2026.pdf',
                    'lines' => [
                        'KAJIAN EKONOMI DAERAH - SEKTOR UNGGULAN & UMKM MARTAPURA 2026',
                        '1. Struktur & Laju Pertumbuhan 17 Lapangan Usaha PDRB Kab. Banjar',
                        '2. Hasil Pemetaan Location Quotient (LQ) & Analisis Shift-Share',
                        '3. Profil Ketahanan UMKM Kerajinan & Perdagangan Pasca-2025',
                    ],
                ],
                'members' => [
                    ['name' => 'Irfan Rifai', 'role' => 'Peneliti & Penyusun Kajian', 'is_lead' => true],
                ],
                'created_at' => '2026-11-04 11:00:00',
                'updated_at' => '2026-12-20 16:00:00',
                'notes' => [
                    [
                        'date' => '2026-12-14',
                        'by' => 'mentor',
                        'title' => 'Pengecekan ulang angka PDRB ADHK 2010 dan tabel lampiran LQ',
                        'description' => 'Hasil perhitungan LQ sektor perdagangan dan pertanian sudah konsisten dengan rilis resmi Neraca Wilayah.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Kajian & Publikasi · Individu', 'at' => '2026-11-04 11:00:00'],
                    ['type' => 'UPDATED', 'title' => 'Finalisasi naskah kajian PDF', 'note' => null, 'at' => '2026-12-20 16:00:00'],
                ],
            ],
            [
                'title' => 'Peta Tematik Sebaran Potensi Desa & Sentra Perikanan Kec. Karang Intan',
                'category' => 'ANALISIS_DATA',
                'description' => "Pemetaan spasial berbasis data Potensi Desa (Podes) untuk memvisualisasikan sebaran fasilitas pendidikan, layanan kesehatan, jaringan irigasi, serta klaster budidaya perikanan air tawar di 26 desa Kecamatan Karang Intan.\n\nData tabular Podes digabungkan dengan peta poligon wilayah kerja statistik (Wilkerstat) BPS menggunakan QGIS, lalu diekspor menjadi peta interaktif berbasis web (Leaflet) dan atlas tematik resolusi cetak A3.\n\nMempermudah tim Fungsi Statistik Produksi dan mitra pemerintah kecamatan memahami sebaran komoditas perikanan lokal secara visual.",
                'tech_stack' => ['QGIS', 'Leaflet.js', 'GeoJSON', 'Python', 'Excel'],
                'links' => [
                    ['label' => 'Live Demo', 'url' => 'https://gis-demo.banjarkab.bps.go.id/karang-intan-podes'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/drive/folders/shapefile-podes-karang-intan'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-atlas-karang-intan.pdf',
                    'name' => 'Atlas-Tematik-Podes-Karang-Intan-2026.pdf',
                    'lines' => [
                        'ATLAS TEMATIK POTENSI DESA - KECAMATAN KARANG INTAN 2026',
                        '1. Peta Batas Wilayah 26 Desa Berbasis Peta Wilkerstat BPS',
                        '2. Sebaran Sentra Budidaya Perikanan Air Tawar & Irigasi',
                        '3. Peta Aksesibilitas Fasilitas Pendidikan & Kesehatan Desa',
                    ],
                ],
                'members' => [
                    ['name' => 'Shinta Noor', 'role' => 'GIS & Pemetaan', 'is_lead' => true],
                    ['name' => 'Rina Mawaddah', 'role' => 'Pengolahan Data Podes', 'is_lead' => false],
                ],
                'created_at' => '2026-11-10 08:30:00',
                'updated_at' => '2026-12-19 15:10:00',
                'notes' => [
                    [
                        'date' => '2026-12-12',
                        'by' => 'mentor',
                        'title' => 'Sinkronisasi kode desa MFD 2026 dan legenda skala peta',
                        'description' => 'Pastikan 2 desa pemekaran sudah menggunakan kode MFD terbaru dan arah utara + skala bar tampil konsisten pada seluruh lembar atlas.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Analisis & Olah Data · Tim 2 orang', 'at' => '2026-11-10 08:30:00'],
                    ['type' => 'UPDATED', 'title' => 'Atlas PDF A3 & peta web interaktif diunggah', 'note' => null, 'at' => '2026-12-19 15:10:00'],
                ],
            ],
            [
                'title' => 'Skrip Konversi Otomatis Tabel Excel Publikasi ke Format Web Statis BPS',
                'category' => 'OTOMASI_SCRIPT',
                'description' => "Utilitas otomatisasi berbasis Python untuk mengonversi puluhan sheet tabel Excel publikasi (Kabupaten Banjar Dalam Angka & Kecamatan Dalam Angka) menjadi struktur HTML/CSV bersih yang siap diunggah ke portal web statis BPS.\n\nSkrip menangani penggabungan header bertingkat (merged cells), standarisasi pemisah ribuan/desimal Indonesia, normalisasi tanda baca khusus statistik (—, ..., NA), serta validasi jumlah baris dan total kolom otomatis.\n\nMenghemat waktu persiapan unggah tabel statis website dari beberapa hari kerja menjadi beberapa menit untuk 100+ tabel.",
                'tech_stack' => ['Python', 'OpenPyXL', 'Jinja2', 'CSV'],
                'links' => [
                    ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/excel-to-webstatis-cli'],
                    ['label' => 'Demo YouTube', 'url' => 'https://youtu.be/demo-konversi-tabel-bps6303'],
                ],
                'pdf' => null,
                'members' => [
                    ['name' => 'Ilham Firdaus', 'role' => 'Automation Developer', 'is_lead' => true],
                ],
                'created_at' => '2026-11-14 10:40:00',
                'updated_at' => '2026-12-18 11:30:00',
                'notes' => [
                    [
                        'date' => '2026-12-11',
                        'by' => 'lead',
                        'title' => 'Penanganan tabel dengan header 3 tingkat dan catatan kaki otomatis',
                        'description' => 'Berhasil menguji konversi 112 sheet dari draf Kecamatan Martapura Dalam Angka tanpa kesalahan struktur kolom.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Otomasi & Script · Individu', 'at' => '2026-11-14 10:40:00'],
                ],
            ],
            [
                'title' => 'Kit Media Edukasi "Kenal Sensus Ekonomi 2026" untuk Media Sosial',
                'category' => 'DESAIN_INFOGRAFIS',
                'description' => "Paket aset komunikasi publik untuk meningkatkan pemahaman pelaku usaha dan masyarakat Kabupaten Banjar terhadap pelaksanaan Sensus Ekonomi 2026 (SE2026).\n\nBerisi 12 templat carousel Instagram, 6 poster cetak sosialisasi untuk kantor kecamatan/desa, video pendek motion bumper berdurasi 30 detik, serta panduan bahasa ramah publik yang menjelaskan kerahasiaan data responden sesuai UU Statistik.",
                'tech_stack' => ['Figma', 'Canva', 'CapCut', 'Adobe Illustrator'],
                'links' => [
                    ['label' => 'Desain Figma', 'url' => 'https://www.figma.com/file/bps6303/SE2026-Social-Media-Kit'],
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/drive/folders/se2026-media-kit-banjar'],
                ],
                'pdf' => null,
                'members' => [
                    ['name' => 'Tania Utami', 'role' => 'Desainer Konten', 'is_lead' => true],
                ],
                'created_at' => '2026-11-18 14:00:00',
                'updated_at' => '2026-12-17 09:45:00',
                'notes' => [],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Desain & Infografis · Individu', 'at' => '2026-11-18 14:00:00'],
                ],
            ],
            [
                'title' => 'Standarisasi Template Rekonsiliasi PDRB Pengeluaran Triwulanan',
                'category' => 'LAINNYA',
                'description' => "Penyusunan workbook Excel terstandar dengan formula dinamis dan macro validasi ringan untuk mempercepat proses rekonsiliasi komponen PDRB Pengeluaran (konsumsi rumah tangga, LNPRT, pemerintah, PMTB, dan net ekspor) antar-triwulan.\n\nWorkbook dilengkapi sheet pengecekan selisih (discrepancy check), kunci proteksi formula agar tidak tertimpa saat pengisian, serta ringkasan otomatis grafik kontribusi komponen pengeluaran untuk bahan evaluasi Fungsi Neraca Wilayah.",
                'tech_stack' => ['Microsoft Excel', 'VBA Macro', 'Power Query'],
                'links' => [
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/drive/folders/template-rekonsiliasi-pdrb-6303'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-sop-pdrb.pdf',
                    'name' => 'SOP-Rekonsiliasi-PDRB-Triwulanan.pdf',
                    'lines' => [
                        'SOP PENGGUNAAN - TEMPLATE REKONSILIASI PDRB PENGELUARAN',
                        '1. Pengisian Data Dasar 7 Komponen Pengeluaran per Triwulan',
                        '2. Membaca Indikator Discrepancy Check & Proteksi Formula',
                        '3. Prosedur Arsip Versi & Changelog Penyesuaian Angka Sementara',
                    ],
                ],
                'members' => [
                    ['name' => 'Achmad Fauzil Adhiem', 'role' => 'Penyusun Template & SOP', 'is_lead' => true],
                ],
                'created_at' => '2026-11-12 09:15:00',
                'updated_at' => '2026-12-16 14:05:00',
                'notes' => [
                    [
                        'date' => '2026-12-10',
                        'by' => 'mentor',
                        'title' => 'Uji rekonsiliasi data Triwulan I–III bersama tim Neraca',
                        'description' => 'Pengecekan selisih berjalan mulus dan proteksi sel formula sangat membantu menghindari kesalahan ubah rumus.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Lainnya · Individu', 'at' => '2026-11-12 09:15:00'],
                ],
            ],
            [
                'title' => 'Ringkasan Eksekutif Indeks Pembangunan Manusia (IPM) Kabupaten Banjar 2026',
                'category' => 'KAJIAN_LAPORAN',
                'description' => "Penyusunan booklet ringkasan eksekutif setebal 16 halaman yang membedah tiga dimensi utama pembentuk IPM Kabupaten Banjar tahun 2026: Umur Harapan Hidup saat lahir (UHH), Harapan Lama Sekolah & Rata-rata Lama Sekolah (HLS/RLS), serta Pengeluaran Riil per Kapita yang Disesuaikan.\n\nDisajikan dengan bahasa ringkas, grafik tren 5 tahun, dan perbandingan posisi Kabupaten Banjar di antara 13 kabupaten/kota se-Kalimantan Selatan untuk kebutuhan audiensi pimpinan daerah.",
                'tech_stack' => ['Excel', 'Canva', 'R Studio'],
                'links' => [
                    ['label' => 'User Guide Drive', 'url' => 'https://drive.google.com/file/d/booklet-ipm-banjar-2026/view'],
                ],
                'pdf' => [
                    'path' => 'private/pdfs/showcase-ipm-banjar.pdf',
                    'name' => 'Ringkasan-Eksekutif-IPM-Banjar-2026.pdf',
                    'lines' => [
                        'RINGKASAN EKSEKUTIF - INDEKS PEMBANGUNAN MANUSIA KAB. BANJAR 2026',
                        '1. Tren Capaian IPM 2022-2026 & Status Kategori Pembangunan Manusia',
                        '2. Analisis Dimensi Kesehatan (UHH), Pendidikan (HLS/RLS) & Daya Beli',
                        '3. Posisi Komparatif 13 Kabupaten/Kota di Kalimantan Selatan',
                    ],
                ],
                'members' => [
                    ['name' => 'Rizal Zulkarnain', 'role' => 'Penulis & Analis', 'is_lead' => true],
                ],
                'created_at' => '2026-11-16 10:00:00',
                'updated_at' => '2026-12-15 16:30:00',
                'notes' => [
                    [
                        'date' => '2026-12-12',
                        'by' => 'mentor',
                        'title' => 'Finalisasi tata letak booklet & verifikasi angka rilis resmi IPM',
                        'description' => 'Narasi singkat tiap dimensi sudah mudah dipahami pembaca non-teknis dan konsisten dengan rilis BRS Desember 2026.',
                    ],
                ],
                'histories' => [
                    ['type' => 'CREATED', 'title' => 'Proyek ditambahkan', 'note' => 'Kajian & Publikasi · Individu', 'at' => '2026-11-16 10:00:00'],
                ],
            ],
        ];

        DB::transaction(function () use ($specs, $pickIntern): void {
            foreach ($specs as $spec) {
                $resolvedMembers = [];
                $seenIds = [];
                foreach ($spec['members'] as $idx => $mSpec) {
                    $intern = $pickIntern($mSpec['name']);
                    if (isset($seenIds[$intern->id])) {
                        continue;
                    }
                    $seenIds[$intern->id] = true;
                    $resolvedMembers[] = [
                        'intern' => $intern,
                        'role' => $mSpec['role'],
                        'is_lead' => (bool) ($mSpec['is_lead'] ?? ($idx === 0)),
                        'sort_order' => $idx + 1,
                    ];
                }

                $lead = $resolvedMembers[0]['intern'];
                $docPath = null;
                $docName = null;

                if (! empty($spec['pdf'])) {
                    $docPath = $spec['pdf']['path'];
                    $docName = $spec['pdf']['name'];
                    Storage::disk('local')->put($docPath, self::buildMultiLinePdf($spec['pdf']['lines']));
                }

                $project = InternProject::updateOrCreate(
                    ['title' => $spec['title']],
                    [
                        'intern_id' => $lead->id,
                        'category' => $spec['category'],
                        'description' => $spec['description'],
                        'tech_stack' => $spec['tech_stack'],
                        'links' => $spec['links'],
                        'repo_url' => $spec['links'][0]['url'] ?? null,
                        'demo_url' => $spec['links'][1]['url'] ?? null,
                        'document_path' => $docPath,
                        'document_name' => $docName,
                        'status' => 'PUBLISHED',
                    ]
                );

                // Set timestamps eksplisit agar urutan halaman 1–2 rapi dan realistis
                $project->timestamps = false;
                $project->created_at = Carbon::parse($spec['created_at']);
                $project->updated_at = Carbon::parse($spec['updated_at']);
                $project->save();

                // Sinkronkan anggota & peran
                $syncData = [];
                foreach ($resolvedMembers as $rm) {
                    $syncData[$rm['intern']->id] = [
                        'role_name' => $rm['role'],
                        'is_lead' => $rm['is_lead'],
                        'sort_order' => $rm['sort_order'],
                    ];
                }
                $project->members()->sync($syncData);

                // Reset & isi ulang catatan diskusi realistis
                $project->milestones()->delete();
                $mentorUserId = $lead->mentor?->user_id;
                $secondMemberUserId = $resolvedMembers[1]['intern']->user_id ?? $lead->user_id;

                foreach ($spec['notes'] as $nIdx => $n) {
                    $creatorId = match ($n['by']) {
                        'mentor' => $mentorUserId ?? $lead->user_id,
                        'member' => $secondMemberUserId,
                        default => $lead->user_id,
                    };
                    ProjectMilestone::create([
                        'project_id' => $project->id,
                        'title' => $n['title'],
                        'description' => $n['description'],
                        'note_date' => $n['date'],
                        'target_date' => $n['date'],
                        'status' => 'DONE',
                        'progress_percent' => 100,
                        'completed_at' => Carbon::parse($n['date'].' 15:00:00'),
                        'sort_order' => $nIdx + 1,
                        'created_by' => $creatorId,
                    ]);
                }

                // Reset & isi ulang riwayat aktivitas
                $project->histories()->delete();
                foreach ($spec['histories'] as $h) {
                    ProjectHistory::create([
                        'project_id' => $project->id,
                        'actor_id' => $lead->user_id,
                        'event_type' => $h['type'],
                        'title' => $h['title'],
                        'note' => $h['note'],
                        'created_at' => Carbon::parse($h['at']),
                    ]);
                }
            }
        });

        $this->command?->info('Berhasil menyiapkan '.count($specs).' proyek akhir realistis BPS Kabupaten Banjar.');
    }

    /**
     * Membangun berkas PDF valid multi-baris untuk pratinjau & unduh User Guide lokal.
     *
     * @param  list<string>  $lines
     */
    private static function buildMultiLinePdf(array $lines): string
    {
        $escape = static fn (string $text): string => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);

        $ops = ['BT'];
        foreach ($lines as $idx => $line) {
            $safe = $escape($line);
            if ($idx === 0) {
                $ops[] = "/F1 14 Tf 52 730 Td ({$safe}) Tj";
            } elseif ($idx === 1) {
                $ops[] = "/F1 10.5 Tf 0 -30 Td ({$safe}) Tj";
            } else {
                $ops[] = "0 -20 Td ({$safe}) Tj";
            }
        }
        $ops[] = '0 -32 Td (Badan Pusat Statistik Kabupaten Banjar - Portofolio Proyek Akhir PRISMA) Tj';
        $ops[] = 'ET';

        $stream = implode(' ', $ops);
        $len = strlen($stream);

        return "%PDF-1.4\n"
            ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
            ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
            ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n"
            ."4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n"
            ."5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
            ."trailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF";
    }
}
