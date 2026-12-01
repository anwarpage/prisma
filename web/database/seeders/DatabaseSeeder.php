<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // Ensure protected PDF directory has valid, readable PDF archives for inline preview & download
        Storage::disk('local')->makeDirectory('private/pdfs');
        $buildPdf = function (string $title, string $subtitle): string {
            $stream = "BT /F1 16 Tf 56 720 Td ({$title}) Tj /F1 11 Tf 0 -26 Td ({$subtitle}) Tj 0 -22 Td (Badan Pusat Statistik Kabupaten Banjar - Sistem PRISMA) Tj ET";
            $len = strlen($stream);
            return "%PDF-1.4\n"
                . "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
                . "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
                . "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n"
                . "4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n"
                . "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
                . "trailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF";
        };
        foreach ([
            'private/pdfs/surat-pengantar-ulm-2026.pdf' => ['Surat Pengantar Magang ULM', 'Nomor: B/1428/UN8.1.17/PK.01.06/2026 - Fakultas Teknik & FMIPA'],
            'private/pdfs/surat-pengantar-uniska-2026.pdf' => ['Surat Pengantar PKL UNISKA', 'Nomor: 412/FE-UNISKA/PKL/X/2026 - Fakultas Ekonomi'],
            'private/pdfs/surat-maganghub-kemnaker-batch4.pdf' => ['Surat Penempatan MagangHub Kemnaker RI', 'Nomor: MH-KEMNAKER/6303/X/2026/089 - Batch IV BPS Kab. Banjar'],
            'private/pdfs/surat-pengantar-smkn1-martapura.pdf' => ['Surat Pengantar Prakerin SMKN 1 Martapura', 'Nomor: 421.5/208/SMKN1-MTP/XI/2026 - Jurusan RPL'],
            'private/pdfs/cv-kaspul-anwar.pdf' => ['Curriculum Vitae - M. Kaspul Anwar', 'NIM 230104040212 - Teknologi Informasi ULM - Fungsi IPDS'],
            'private/pdfs/cv-fauzil-adhiem.pdf' => ['Curriculum Vitae - Achmad Fauzil Adhiem', 'NIM 230104040210 - Teknologi Informasi ULM - Fungsi IPDS'],
            'private/pdfs/cv-nadia-putri.pdf' => ['Curriculum Vitae - Nadia Putri Azzahra', 'NIM 2210817220014 - Statistika ULM - Fungsi Sosial'],
            'private/pdfs/cv-rizky-pratama.pdf' => ['Curriculum Vitae - Muhammad Rizky Pratama', 'NIM C030322045 - Teknik Informatika POLIBAN - Fungsi Produksi'],
        ] as $pdfPath => [$t, $sub]) {
            Storage::disk('local')->put($pdfPath, $buildPdf($t, $sub));
        }

        // 1. Super Admin (Kepala BPS Kabupaten Banjar)
        User::updateOrCreate(
            ['email' => 'kepala.banjar@bps.go.id'],
            [
                'name' => 'Dr. Ir. H. Ahmad Zaki, M.Si.',
                'password' => $password,
                'role' => 'SUPER_ADMIN',
                'sso_id' => 'BPS-6303-001',
                'photo_path' => 'assets/avatars/admin-zaki.jpg',
                'phone' => '0811-5001-6303',
                'is_active' => true,
            ]
        );

        // 2. Mentors (Admin / Pembimbing BPS)
        $mentorsData = [
            [
                'name' => 'Andi Pratama, S.ST., M.Kom.',
                'email' => 'andi.ipds@bps.go.id',
                'photo_path' => 'assets/avatars/mentor-andi.jpg',
                'phone' => '0812-5100-1001',
                'sso_id' => 'BPS-6303-101',
                'nip' => '199104122014101001',
                'bps_division' => 'IPDS',
                'position' => 'Pranata Komputer Ahli Muda',
                'last_education' => 'S2 Ilmu Komputer — Universitas Gadjah Mada',
                'max_quota' => 4,
                'expertise_tags' => ['Laravel', 'PostgreSQL', 'Data Science', 'Infrastruktur IT'],
            ],
            [
                'name' => 'Hj. Rina Wulandari, S.Si., M.E.',
                'email' => 'rina.sosial@bps.go.id',
                'photo_path' => 'assets/avatars/mentor-rina.jpg',
                'phone' => '0812-5100-1002',
                'sso_id' => 'BPS-6303-102',
                'nip' => '198807212011012004',
                'bps_division' => 'SOSIAL',
                'position' => 'Statistisi Ahli Muda',
                'last_education' => 'S2 Ilmu Ekonomi — Universitas Lambung Mangkurat',
                'max_quota' => 4,
                'expertise_tags' => ['Susenas', 'Statistika Sosial', 'Indeks Kemiskinan'],
            ],
            [
                'name' => 'Budi Santoso, S.ST.',
                'email' => 'budi.produksi@bps.go.id',
                'photo_path' => 'assets/avatars/mentor-budi.jpg',
                'phone' => '0813-5100-1003',
                'sso_id' => 'BPS-6303-103',
                'nip' => '199311052016021002',
                'bps_division' => 'PRODUKSI',
                'position' => 'Statistisi Ahli Pertama',
                'last_education' => 'D4 Statistika — Politeknik Statistika STIS',
                'max_quota' => 3,
                'expertise_tags' => ['Survei Pertanian', 'KSA Padi', 'GIS Pemetaan'],
            ],
            [
                'name' => 'Dewi Kartika, S.E.',
                'email' => 'dewi.distribusi@bps.go.id',
                'photo_path' => 'assets/avatars/mentor-dewi.jpg',
                'phone' => '0813-5100-1004',
                'sso_id' => 'BPS-6303-104',
                'nip' => '199502182018012003',
                'bps_division' => 'DISTRIBUSI',
                'position' => 'Statistisi Ahli Pertama',
                'last_education' => 'S1 Ilmu Ekonomi — Universitas Lambung Mangkurat',
                'max_quota' => 3,
                'expertise_tags' => ['IHK & Inflasi', 'Statistik Harga', 'Perdagangan'],
            ],
            [
                'name' => 'Hendra Wijaya, S.ST., M.Si.',
                'email' => 'hendra.neraca@bps.go.id',
                'photo_path' => null,
                'phone' => '0812-5100-1005',
                'sso_id' => 'BPS-6303-105',
                'nip' => '198909142012121001',
                'bps_division' => 'NERACA',
                'position' => 'Statistisi Ahli Muda',
                'last_education' => 'S2 Statistika — Institut Pertanian Bogor',
                'max_quota' => 3,
                'expertise_tags' => ['PDRB Kabupaten', 'Neraca Wilayah', 'Analisis Ekonomi'],
            ],
            [
                'name' => 'Siti Rahmawati, S.AP.',
                'email' => 'siti.umum@bps.go.id',
                'photo_path' => null,
                'phone' => '0812-5100-1006',
                'sso_id' => 'BPS-6303-106',
                'nip' => '199206302015032002',
                'bps_division' => 'UMUM',
                'position' => 'Analis Pengelolaan Keuangan APBN Ahli Pertama',
                'last_education' => 'S1 Administrasi Publik — Universitas Lambung Mangkurat',
                'max_quota' => 3,
                'expertise_tags' => ['Tata Usaha', 'Kearsipan Surat', 'Layanan Publik'],
            ],
        ];

        $mentors = [];
        foreach ($mentorsData as $m) {
            $u = User::updateOrCreate(
                ['email' => $m['email']],
                [
                    'name' => $m['name'],
                    'password' => $password,
                    'role' => 'MENTOR',
                    'sso_id' => $m['sso_id'],
                    'photo_path' => $m['photo_path'],
                    'phone' => $m['phone'],
                    'is_active' => true,
                ]
            );
            $mentors[$m['bps_division']] = MentorProfile::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'nip' => $m['nip'],
                    'bps_division' => $m['bps_division'],
                    'position' => $m['position'],
                    'last_education' => $m['last_education'],
                    'max_quota' => $m['max_quota'],
                    'expertise_tags' => $m['expertise_tags'],
                    'profile_completed_at' => now(),
                ]
            );
        }

        // 3. Master Institutions
        $institutionsData = [
            ['canonical_name' => 'Universitas Lambung Mangkurat', 'type' => 'UNIVERSITAS', 'aliases' => ['ULM', 'Unlam']],
            ['canonical_name' => 'Politeknik Negeri Banjarmasin', 'type' => 'POLITEKNIK', 'aliases' => ['POLIBAN', 'Poltek Banjarmasin']],
            ['canonical_name' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'type' => 'UNIVERSITAS', 'aliases' => ['UNISKA', 'Uniska Banjarmasin']],
            ['canonical_name' => 'UIN Antasari Banjarmasin', 'type' => 'UNIVERSITAS', 'aliases' => ['UIN Antasari', 'IAIN Antasari']],
            ['canonical_name' => 'SMK Negeri 1 Martapura', 'type' => 'SMK', 'aliases' => ['SMKN 1 Martapura']],
            ['canonical_name' => 'STMIK Banjarbaru', 'type' => 'SEKOLAH_TINGGI', 'aliases' => ['STMIK BJB']],
        ];
        $institutions = [];
        foreach ($institutionsData as $inst) {
            $institutions[$inst['canonical_name']] = Institution::updateOrCreate(
                ['canonical_name' => $inst['canonical_name']],
                ['type' => $inst['type'], 'aliases' => $inst['aliases']]
            );
        }

        // 4. Master Majors
        $majorsData = [
            ['canonical_name' => 'Teknologi Informasi', 'category' => 'IT', 'aliases' => ['TI', 'IT']],
            ['canonical_name' => 'Teknik Informatika', 'category' => 'IT', 'aliases' => ['IF', 'Informatika']],
            ['canonical_name' => 'Statistika', 'category' => 'STATISTIKA', 'aliases' => ['Stat', 'Ilmu Statistika']],
            ['canonical_name' => 'Sains Data', 'category' => 'STATISTIKA', 'aliases' => ['Data Science']],
            ['canonical_name' => 'Ilmu Ekonomi & Studi Pembangunan', 'category' => 'EKONOMI', 'aliases' => ['IESP', 'Ekonomi Pembangunan']],
            ['canonical_name' => 'Administrasi Publik', 'category' => 'ADMINISTRASI', 'aliases' => ['Admin Publik', 'AN']],
            ['canonical_name' => 'Rekayasa Perangkat Lunak', 'category' => 'IT', 'aliases' => ['RPL', 'Software Engineering']],
        ];
        $majors = [];
        foreach ($majorsData as $mj) {
            $majors[$mj['canonical_name']] = Major::updateOrCreate(
                ['canonical_name' => $mj['canonical_name']],
                ['category' => $mj['category'], 'aliases' => $mj['aliases']]
            );
        }

        // 5. Arsip Surat Pengajuan (Internship Letters)
        $letterUlm = InternshipLetter::updateOrCreate(
            ['letter_number' => 'B/1428/UN8.1.17/PK.01.06/2026'],
            [
                'institution_id' => $institutions['Universitas Lambung Mangkurat']->id,
                'letter_date' => '2026-09-25',
                'file_path' => 'private/pdfs/surat-pengantar-ulm-2026.pdf',
                'notes' => 'Surat Pengantar Magang Fakultas Teknik & FMIPA ULM (3 Mahasiswa)',
                'uploaded_at' => now()->subDays(30),
            ]
        );

        $letterKemnaker = InternshipLetter::updateOrCreate(
            ['letter_number' => 'MH-KEMNAKER/6303/X/2026/089'],
            [
                'institution_id' => $institutions['Politeknik Negeri Banjarmasin']->id,
                'letter_date' => '2026-08-10',
                'type' => 'PENERIMAAN',
                'file_path' => 'private/pdfs/surat-maganghub-kemnaker-batch4.pdf',
                'notes' => 'Penempatan Maganghub Kemnaker RI Batch IV di BPS Kab. Banjar',
                'uploaded_at' => now()->subDays(60),
            ]
        );

        $letterUniska = InternshipLetter::updateOrCreate(
            ['letter_number' => '412/FE-UNISKA/PKL/X/2026'],
            [
                'institution_id' => $institutions['Universitas Islam Kalimantan Muhammad Arsyad Al Banjari']->id,
                'letter_date' => '2026-10-05',
                'file_path' => 'private/pdfs/surat-pengantar-uniska-2026.pdf',
                'notes' => 'Pengajuan PKL Mahasiswa Fakultas Ekonomi UNISKA',
                'uploaded_at' => now()->subDays(20),
            ]
        );

        $letterSmk = InternshipLetter::updateOrCreate(
            ['letter_number' => '421.5/208/SMKN1-MTP/XI/2026'],
            [
                'institution_id' => $institutions['SMK Negeri 1 Martapura']->id,
                'letter_date' => '2026-11-02',
                'file_path' => 'private/pdfs/surat-pengantar-smkn1-martapura.pdf',
                'notes' => 'Prakerin Siswa Jurusan RPL Semester Genap',
                'uploaded_at' => now()->subDays(5),
            ]
        );

        // 6. Intern Profiles
        $internsData = [
            [
                'name' => 'M. Kaspul Anwar',
                'email' => 'kaspul.anwar@mhs.ulm.ac.id',
                'nim_nisn' => '230104040212',
                'institution' => 'Universitas Lambung Mangkurat',
                'major' => 'Teknologi Informasi',
                'letter_id' => $letterUlm->id,
                'mentor' => $mentors['IPDS'],
                'admission_track' => 'KAMPUS_MANDIRI',
                'photo_path' => 'assets/avatars/intern-kaspul.jpg',
                'phone' => '0812-5144-8821',
                'gender' => 'L',
                'birth_place' => 'Martapura',
                'birth_date' => '2005-03-14',
                'semester' => 6,
                'address' => 'Jl. A. Yani Km 36, Banjarbaru',
                'emergency_contact_name' => 'H. Syamsuddin (Ayah)',
                'emergency_contact_phone' => '0812-5100-8800',
                'supervisor_name' => 'Dr. Ir. Yuslena Sari, M.Kom.',
                'supervisor_contact' => '0813-4800-1122',
                'start_date' => '2026-10-01',
                'end_date' => '2027-01-29',
                'duration_days' => 120,
                'cv_file_path' => 'private/pdfs/cv-kaspul-anwar.pdf',
                'project_title' => 'PRISMA — Arsitektur Backend PostgreSQL, RBAC Policy & AI Sentiment Engine',
                'project_description' => 'Membangun fondasi database relasional PostgreSQL, sistem keamanan Blind Review dua arah berbasis Laravel Policy, serta pipeline analisis sentimen ulasan evaluasi magang.',
                'project_url_or_file' => 'https://github.com/bps-banjar/prisma-monorepo',
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Achmad Fauzil Adhiem',
                'email' => 'fauzil.adhiem@mhs.ulm.ac.id',
                'nim_nisn' => '230104040210',
                'institution' => 'Universitas Lambung Mangkurat',
                'major' => 'Teknologi Informasi',
                'letter_id' => $letterUlm->id,
                'mentor' => $mentors['IPDS'],
                'admission_track' => 'KAMPUS_MANDIRI',
                'photo_path' => 'assets/avatars/intern-fauzil.jpg',
                'phone' => '0813-4829-1104',
                'gender' => 'L',
                'birth_place' => 'Banjarbaru',
                'birth_date' => '2005-07-22',
                'semester' => 6,
                'address' => 'Jl. Sekumpul Raya, Martapura, Kab. Banjar',
                'emergency_contact_name' => 'Hj. Aminah (Ibu)',
                'emergency_contact_phone' => '0813-4829-0011',
                'supervisor_name' => 'Dr. Ir. Yuslena Sari, M.Kom.',
                'supervisor_contact' => '0813-4800-1122',
                'start_date' => '2026-10-01',
                'end_date' => '2027-01-29',
                'duration_days' => 120,
                'cv_file_path' => 'private/pdfs/cv-fauzil-adhiem.pdf',
                'project_title' => 'PRISMA — Design System BPS, Public SaaS Landing Page & Multi-Role Dashboard UI',
                'project_description' => 'Merancang dan mengimplementasikan antarmuka SaaS Landing Page serta Dashboard Multi-Role berstandar identitas visual resmi BPS Kabupaten Banjar.',
                'project_url_or_file' => 'https://github.com/bps-banjar/prisma-monorepo',
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Nadia Putri Azzahra',
                'email' => 'nadia.putri@mhs.ulm.ac.id',
                'nim_nisn' => '2210817220014',
                'institution' => 'Universitas Lambung Mangkurat',
                'major' => 'Statistika',
                'letter_id' => $letterUlm->id,
                'mentor' => $mentors['SOSIAL'],
                'admission_track' => 'MAGANGHUB_KEMNAKER',
                'photo_path' => 'assets/avatars/intern-nadia.jpg',
                'phone' => '0821-5509-3312',
                'gender' => 'P',
                'birth_place' => 'Banjarmasin',
                'birth_date' => '2004-05-09',
                'semester' => 7,
                'address' => 'Jl. Sultan Adam, Banjarmasin Utara',
                'emergency_contact_name' => 'Rahmawati (Ibu)',
                'emergency_contact_phone' => '0821-5509-0001',
                'supervisor_name' => 'Dr. Dewi Anggraini, M.Si.',
                'supervisor_contact' => 'dewi.anggraini@ulm.ac.id',
                'start_date' => '2026-09-15',
                'end_date' => '2026-12-15',
                'duration_days' => 91,
                'cv_file_path' => 'private/pdfs/cv-nadia-putri.pdf',
                'project_title' => 'Dashboard Visualisasi Indikator Kemiskinan & Kesejahteraan Rakyat Kab. Banjar',
                'project_description' => 'Penyusunan tabel ringkasan dan visualisasi tren garis kemiskinan makro Kabupaten Banjar tahun 2021-2026 untuk publikasi tahunan Fungsi Statistik Sosial.',
                'project_url_or_file' => 'https://banjarkab.bps.go.id',
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Muhammad Rizky Pratama',
                'email' => 'rizky.pratama@poliban.ac.id',
                'nim_nisn' => 'C030322045',
                'institution' => 'Politeknik Negeri Banjarmasin',
                'major' => 'Teknik Informatika',
                'letter_id' => $letterKemnaker->id,
                'mentor' => $mentors['PRODUKSI'],
                'admission_track' => 'MAGANGHUB_KEMNAKER',
                'photo_path' => 'assets/avatars/intern-rizky.jpg',
                'phone' => '0852-4910-7743',
                'gender' => 'L',
                'birth_place' => 'Banjarmasin',
                'birth_date' => '2004-11-18',
                'semester' => 6,
                'address' => 'Jl. Brigjen H. Hasan Basry, Kayu Tangi, Banjarmasin',
                'emergency_contact_name' => 'Hendra Pratama (Ayah)',
                'emergency_contact_phone' => '0852-4910-0010',
                'supervisor_name' => 'H. Arif Rahman, S.Kom., M.T.',
                'supervisor_contact' => '0852-4800-3321',
                'start_date' => '2026-07-01',
                'end_date' => '2026-10-01',
                'duration_days' => 92,
                'cv_file_path' => 'private/pdfs/cv-rizky-pratama.pdf',
                'project_title' => 'Aplikasi Rekapitulasi Kerangka Sampel Area (KSA) Padi Kabupaten Banjar',
                'project_description' => 'Otomatisasi rekapitulasi laporan bulanan amatan lapangan KSA Padi di 20 kecamatan Kabupaten Banjar.',
                'project_url_or_file' => 'https://github.com/bps-banjar/ksa-rekap',
                'status' => 'COMPLETED',
            ],
            [
                'name' => 'Salsabila Humaira',
                'email' => 'salsabila@uniska-bjm.ac.id',
                'nim_nisn' => '22630198',
                'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari',
                'major' => 'Ilmu Ekonomi & Studi Pembangunan',
                'letter_id' => $letterUniska->id,
                'mentor' => $mentors['NERACA'],
                'admission_track' => 'KAMPUS_MANDIRI',
                'photo_path' => null,
                'phone' => '0878-1522-9081',
                'gender' => 'P',
                'birth_place' => 'Martapura',
                'birth_date' => '2004-08-27',
                'semester' => 7,
                'address' => 'Jl. Pendidikan, Martapura, Kab. Banjar',
                'emergency_contact_name' => 'Hj. Mariam (Ibu)',
                'emergency_contact_phone' => '0878-1522-0012',
                'supervisor_name' => 'Dr. Ahmad Rifani, S.E., M.M.',
                'supervisor_contact' => '0812-5112-4490',
                'start_date' => '2026-10-15',
                'end_date' => '2026-12-30',
                'duration_days' => 76,
                'cv_file_path' => null,
                'project_title' => 'Kompilasi Data Sekunder Penyusunan PDRB Menurut Lapangan Usaha',
                'project_description' => 'Membantu verifikasi kelengkapan tabel input data sektoral untuk penghitungan PDRB triwulanan Kabupaten Banjar.',
                'project_url_or_file' => null,
                'status' => 'ACTIVE',
            ],
            [
                'name' => 'Ahmad Fikri Haikal',
                'email' => 'fikri.haikal@smkn1mtp.sch.id',
                'nim_nisn' => '0064829102',
                'institution' => 'SMK Negeri 1 Martapura',
                'major' => 'Rekayasa Perangkat Lunak',
                'letter_id' => $letterSmk->id,
                'mentor' => $mentors['UMUM'],
                'admission_track' => 'KAMPUS_MANDIRI',
                'photo_path' => null,
                'phone' => '0896-2410-5539',
                'gender' => 'L',
                'birth_place' => 'Martapura',
                'birth_date' => '2008-01-11',
                'semester' => 4,
                'address' => 'Jl. Keraton, Martapura, Kab. Banjar',
                'emergency_contact_name' => 'M. Fauzi (Ayah)',
                'emergency_contact_phone' => '0896-2410-0099',
                'supervisor_name' => 'Nurul Hidayah, S.Pd. (Guru Pembimbing)',
                'supervisor_contact' => '0813-4900-7712',
                'start_date' => '2026-11-20',
                'end_date' => '2027-02-20',
                'duration_days' => 92,
                'cv_file_path' => null,
                'project_title' => null,
                'project_description' => null,
                'project_url_or_file' => null,
                'status' => 'PENDING',
            ],
        ];

        $internProfiles = [];
        foreach ($internsData as $item) {
            $u = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => $password,
                    'role' => 'INTERN',
                    'is_active' => true,
                ]
            );

            $hasProject = $item['admission_track'] !== 'MAGANGHUB_KEMNAKER';
            $internProfiles[$item['email']] = InternProfile::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'nim_nisn' => $item['nim_nisn'],
                    'institution_id' => $institutions[$item['institution']]->id,
                    'major_id' => $majors[$item['major']]->id,
                    'mentor_id' => $item['mentor']->id,
                    'admission_track' => $item['admission_track'],
                    'photo_path' => $item['photo_path'],
                    'phone' => $item['phone'],
                    'gender' => $item['gender'],
                    'birth_place' => $item['birth_place'],
                    'birth_date' => $item['birth_date'],
                    'semester' => $item['semester'],
                    'address' => $item['address'],
                    'emergency_contact_name' => $item['emergency_contact_name'],
                    'emergency_contact_phone' => $item['emergency_contact_phone'],
                    'supervisor_name' => $item['supervisor_name'],
                    'supervisor_contact' => $item['supervisor_contact'],
                    'start_date' => $item['start_date'],
                    'end_date' => $item['end_date'],
                    'duration_days' => $item['duration_days'],
                    'cv_file_path' => $item['cv_file_path'],
                    // MagangHub Kemnaker tidak memiliki proyek akhir
                    'has_project' => $hasProject,
                    'project_title' => $hasProject ? $item['project_title'] : null,
                    'project_description' => $hasProject ? $item['project_description'] : null,
                    'project_url_or_file' => $hasProject ? $item['project_url_or_file'] : null,
                    'status' => $item['status'],
                    'submitted_at' => now(),
                    'project_approved_at' => $hasProject && $item['status'] === 'COMPLETED' ? now() : null,
                ]
            );
            $internProfiles[$item['email']]->letters()->sync([$item['letter_id']]);

            if ($hasProject && ! empty($item['project_title'])) {
                $cat = match ($item['email']) {
                    'kaspul.anwar@mhs.ulm.ac.id', 'fauzil.adhiem@mhs.ulm.ac.id' => 'APLIKASI_WEB',
                    'salsabila@uniska-bjm.ac.id' => 'ANALISIS_DATA',
                    default => 'LAINNYA',
                };
                $stack = match ($item['email']) {
                    'kaspul.anwar@mhs.ulm.ac.id' => ['Laravel', 'PostgreSQL', 'PHP', 'Blade'],
                    'fauzil.adhiem@mhs.ulm.ac.id' => ['CSS', 'Figma', 'Blade', 'JavaScript'],
                    'salsabila@uniska-bjm.ac.id' => ['Excel', 'SPSS', 'PDRB'],
                    default => [],
                };
                InternProject::updateOrCreate(
                    ['intern_id' => $internProfiles[$item['email']]->id, 'title' => $item['project_title']],
                    [
                        'category' => $cat,
                        'description' => $item['project_description'] ?? '-',
                        'tech_stack' => $stack,
                        'repo_url' => $item['project_url_or_file'],
                        'status' => $item['status'] === 'COMPLETED' ? 'APPROVED' : 'SUBMITTED',
                        'reviewed_by' => $item['status'] === 'COMPLETED' ? $item['mentor']->user_id : null,
                        'reviewed_at' => $item['status'] === 'COMPLETED' ? now() : null,
                    ]
                );
            }
        }

        // 7. Two-Way Blind Reviews + Seeded AI Sentiment Data (UI Preview Ready, Skala 1-10)
        // Pair 1: M. Kaspul Anwar <-> Andi Pratama (BOTH SUBMITTED -> UNLOCKED)
        $kaspul = $internProfiles['kaspul.anwar@mhs.ulm.ac.id'];
        Review::updateOrCreate(
            ['intern_id' => $kaspul->id, 'direction' => 'INTERN_TO_MENTOR'],
            [
                'mentor_id' => $kaspul->mentor_id,
                'score_overall' => 10,
                'rubric_scores' => ['bimbingan' => 10, 'arahan' => 10, 'fasilitas' => 9],
                'comment_text' => 'Pembimbing fungsi IPDS memberikan arahan arsitektur database dan alur bisnis BPS yang sangat jelas, responsif saat diskusi sprint, serta fasilitas ruang kerja sangat kondusif.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['arahan jelas', 'diskusi sprint responsif', 'ruang kerja kondusif'],
            ]
        );
        Review::updateOrCreate(
            ['intern_id' => $kaspul->id, 'direction' => 'MENTOR_TO_INTERN'],
            [
                'mentor_id' => $kaspul->mentor_id,
                'score_overall' => 10,
                'rubric_scores' => ['disiplin' => 10, 'komunikasi' => 9, 'kualitas_proyek' => 10],
                'comment_text' => 'Sangat disiplin, proaktif merancang skema PostgreSQL dan keamanan kebijakan privasi review, serta mampu menerjemahkan kebutuhan kantor BPS menjadi solusi teknis yang rapi.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['sangat disiplin', 'skema postgresql rapi', 'solusi teknis tepat'],
            ]
        );

        // Pair 2: Achmad Fauzil Adhiem <-> Andi Pratama (ONLY INTERN SUBMITTED -> BLIND REVIEW LOCKED FOR PAIR, VISIBLE TO SUPER_ADMIN)
        $fauzil = $internProfiles['fauzil.adhiem@mhs.ulm.ac.id'];
        Review::updateOrCreate(
            ['intern_id' => $fauzil->id, 'direction' => 'INTERN_TO_MENTOR'],
            [
                'mentor_id' => $fauzil->mentor_id,
                'score_overall' => 9,
                'rubric_scores' => ['bimbingan' => 10, 'arahan' => 9, 'fasilitas' => 8],
                'comment_text' => 'Mentor sangat suportif dalam memberikan feedback desain UI/UX sesuai standar identitas visual BPS, meskipun jaringan Wi-Fi ruang tengah kadang melambat saat jam sibuk.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['feedback desain suportif', 'standar visual bps', 'wifi kadang melambat'],
            ]
        );

        // Pair 3: Nadia Putri <-> Hj. Rina Wulandari (BOTH SUBMITTED -> UNLOCKED FOR MENTOR SOSIAL, ISOLATED FROM MENTOR IPDS)
        $nadia = $internProfiles['nadia.putri@mhs.ulm.ac.id'];
        Review::updateOrCreate(
            ['intern_id' => $nadia->id, 'direction' => 'INTERN_TO_MENTOR'],
            [
                'mentor_id' => $nadia->mentor_id,
                'score_overall' => 7,
                'rubric_scores' => ['bimbingan' => 8, 'arahan' => 7, 'fasilitas' => 7],
                'comment_text' => 'Bimbingan analisis Susenas sangat bermanfaat, namun pada minggu pertama sempat menunggu penyesuaian jadwal koordinasi karena tim sedang turun lapangan.',
                'ai_sentiment' => 'NEUTRAL',
                'ai_keywords' => ['bimbingan susenas bermanfaat', 'menunggu jadwal koordinasi', 'tugas lapangan'],
            ]
        );
        Review::updateOrCreate(
            ['intern_id' => $nadia->id, 'direction' => 'MENTOR_TO_INTERN'],
            [
                'mentor_id' => $nadia->mentor_id,
                'score_overall' => 9,
                'rubric_scores' => ['disiplin' => 9, 'komunikasi' => 9, 'kualitas_proyek' => 10],
                'comment_text' => 'Teliti dalam mengolah tabulasi indikator sosial dan mampu menyajikan grafik ringkasan kemiskinan daerah dengan akurat.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['teliti tabulasi sosial', 'grafik akurat'],
            ]
        );

        // Pair 4: Muhammad Rizky Pratama <-> Budi Santoso (COMPLETED, BOTH SUBMITTED)
        $rizky = $internProfiles['rizky.pratama@poliban.ac.id'];
        Review::updateOrCreate(
            ['intern_id' => $rizky->id, 'direction' => 'INTERN_TO_MENTOR'],
            [
                'mentor_id' => $rizky->mentor_id,
                'score_overall' => 9,
                'rubric_scores' => ['bimbingan' => 9, 'arahan' => 10, 'fasilitas' => 9],
                'comment_text' => 'Pengalaman magang jalur Maganghub Kemnaker di Fungsi Produksi BPS Kabupaten Banjar sangat terarah dan menambah wawasan statistik pertanian.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['maganghub terarah', 'wawasan statistik pertanian'],
            ]
        );
        Review::updateOrCreate(
            ['intern_id' => $rizky->id, 'direction' => 'MENTOR_TO_INTERN'],
            [
                'mentor_id' => $rizky->mentor_id,
                'score_overall' => 8,
                'rubric_scores' => ['disiplin' => 8, 'komunikasi' => 8, 'kualitas_proyek' => 9],
                'comment_text' => 'Hasil aplikasi rekap KSA bekerja dengan baik dan mempercepat kompilasi laporan bulanan, hanya perlu sedikit merapikan dokumentasi instalasi.',
                'ai_sentiment' => 'POSITIVE',
                'ai_keywords' => ['aplikasi ksa baik', 'percepat kompilasi', 'perlu dokumentasi instalasi'],
            ]
        );
    }
}
