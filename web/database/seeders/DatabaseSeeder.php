<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\Division;
use App\Models\EvaluationAspect;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorFeedback;
use App\Models\MentorProfile;
use App\Models\MonthlyEvaluation;
use App\Models\ProjectMilestone;
use App\Models\User;
use App\Services\EvaluationScheduleService;
use App\Support\EvaluationScale;
use Carbon\Carbon;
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
                ."1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
                ."2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
                ."3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n"
                ."4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n"
                ."5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
                ."trailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF";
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

        // 0. Kuota Kantor Global & Master Divisi Dinamis
        AppSetting::setOfficeQuota(20);
        Division::ensureDefaults();
        $divMap = [
            'UMUM' => Division::where('name', 'Umum & Administrasi')->first(),
            'IPDS' => Division::where('name', 'IPDS')->first(),
            'SOSIAL' => Division::where('name', 'Statistik Sosial')->first(),
            'PRODUKSI' => Division::where('name', 'Statistik Produksi')->first(),
            'DISTRIBUSI' => Division::where('name', 'Statistik Distribusi')->first(),
            'NERACA' => Division::where('name', 'Neraca Wilayah & Analisis')->first(),
        ];

        // 1. Kepala BPS (Pimpinan — Murni Read-Only Oversight + Blind Review Eksklusif)
        User::updateOrCreate(
            ['sso_id' => 'BPS-6303-001'],
            [
                'name' => 'Dr. Ir. H. Ahmad Zaki, M.Si.',
                'email' => 'ahmad.zaki@bps.go.id',
                'password' => $password,
                'role' => User::ROLE_KEPALA_BPS,
                'photo_path' => 'assets/avatars/admin-zaki.jpg',
                'phone' => '0811-5001-6303',
                'is_active' => true,
                'is_mentor_active' => false,
            ]
        );

        // 2. Pengelola Sistem (SUPER_ADMIN — Prakom / TI) & Admin Administrasi (ADMIN — Bagian Umum) + Pembimbing (MENTOR)
        $mentorsData = [
            [
                'name' => 'Andi Pratama, S.ST., M.Kom.',
                'email' => 'andi.pratama@bps.go.id',
                'role' => User::ROLE_SUPER_ADMIN,
                'is_mentor_active' => true,
                'photo_path' => 'assets/avatars/mentor-andi.jpg',
                'phone' => '0812-5100-1001',
                'sso_id' => 'BPS-6303-101',
                'nip' => '199104122014101001',
                'bps_division' => 'IPDS',
                'position' => null,
                'last_education' => 'S2 Ilmu Komputer — Universitas Gadjah Mada',
                'expertise_tags' => ['Laravel', 'PostgreSQL', 'Data Science', 'Infrastruktur IT'],
            ],
            [
                'name' => 'Hj. Rina Wulandari, S.Si., M.E.',
                'email' => 'rina.wulandari@bps.go.id',
                'role' => User::ROLE_MENTOR,
                'is_mentor_active' => true,
                'photo_path' => 'assets/avatars/mentor-rina.jpg',
                'phone' => '0812-5100-1002',
                'sso_id' => 'BPS-6303-102',
                'nip' => '198807212011012004',
                'bps_division' => 'SOSIAL',
                'position' => null,
                'last_education' => 'S2 Ilmu Ekonomi — Universitas Lambung Mangkurat',
                'expertise_tags' => ['Susenas', 'Statistika Sosial', 'Indeks Kemiskinan'],
            ],
            [
                'name' => 'Budi Santoso, S.ST.',
                'email' => 'budi.santoso@bps.go.id',
                'role' => User::ROLE_MENTOR,
                'is_mentor_active' => true,
                'photo_path' => 'assets/avatars/mentor-budi.jpg',
                'phone' => '0813-5100-1003',
                'sso_id' => 'BPS-6303-103',
                'nip' => '199311052016021002',
                'bps_division' => 'PRODUKSI',
                'position' => null,
                'last_education' => 'D4 Statistika — Politeknik Statistika STIS',
                'expertise_tags' => ['Survei Pertanian', 'KSA Padi', 'GIS Pemetaan'],
            ],
            [
                'name' => 'Dewi Kartika, S.E.',
                'email' => 'dewi.kartika@bps.go.id',
                'role' => User::ROLE_MENTOR,
                'is_mentor_active' => true,
                'photo_path' => 'assets/avatars/mentor-dewi.jpg',
                'phone' => '0813-5100-1004',
                'sso_id' => 'BPS-6303-104',
                'nip' => '199502182018012003',
                'bps_division' => 'DISTRIBUSI',
                'position' => null,
                'last_education' => 'S1 Ilmu Ekonomi — Universitas Lambung Mangkurat',
                'expertise_tags' => ['IHK & Inflasi', 'Statistik Harga', 'Perdagangan'],
            ],
            [
                'name' => 'Hendra Wijaya, S.ST., M.Si.',
                'email' => 'hendra.wijaya@bps.go.id',
                'role' => User::ROLE_MENTOR,
                'is_mentor_active' => true,
                'photo_path' => null,
                'phone' => '0812-5100-1005',
                'sso_id' => 'BPS-6303-105',
                'nip' => '198909142012121001',
                'bps_division' => 'NERACA',
                'position' => null,
                'last_education' => 'S2 Statistika — Institut Pertanian Bogor',
                'expertise_tags' => ['PDRB Kabupaten', 'Neraca Wilayah', 'Analisis Ekonomi'],
            ],
            [
                'name' => 'Siti Rahmawati, S.AP.',
                'email' => 'siti.rahmawati@bps.go.id',
                'role' => User::ROLE_ADMIN,
                'is_mentor_active' => true,
                'photo_path' => null,
                'phone' => '0812-5100-1006',
                'sso_id' => 'BPS-6303-106',
                'nip' => '199206302015032002',
                'bps_division' => 'UMUM',
                'position' => null,
                'last_education' => 'S1 Administrasi Publik — Universitas Lambung Mangkurat',
                'expertise_tags' => ['Tata Usaha', 'Kearsipan Surat', 'Layanan Publik'],
            ],
        ];

        $mentors = [];
        foreach ($mentorsData as $m) {
            $div = $divMap[$m['bps_division']] ?? null;
            $u = User::updateOrCreate(
                ['sso_id' => $m['sso_id']],
                [
                    'name' => $m['name'],
                    'email' => $m['email'],
                    'password' => $password,
                    'role' => $m['role'],
                    'photo_path' => $m['photo_path'],
                    'phone' => $m['phone'],
                    'is_active' => true,
                    'is_mentor_active' => $m['is_mentor_active'],
                ]
            );
            $mentors[$m['bps_division']] = MentorProfile::updateOrCreate(
                ['user_id' => $u->id],
                [
                    'nip' => $m['nip'],
                    'division_id' => $div?->id,
                    'bps_division' => $div?->name ?? $m['bps_division'],
                    'position' => $m['position'],
                    'last_education' => $m['last_education'],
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
                'status' => 'ACTIVE',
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
                // Kaspul & Fauzil mengerjakan PRISMA bersama sebagai proyek tim; lewati duplikat pada iterasi Fauzil
                if ($item['email'] === 'fauzil.adhiem@mhs.ulm.ac.id') {
                    continue;
                }

                $isPrismaTeam = $item['email'] === 'kaspul.anwar@mhs.ulm.ac.id';
                $title = $isPrismaTeam
                    ? 'PRISMA — Platform Manajemen Magang BPS Kabupaten Banjar'
                    : $item['project_title'];
                $desc = $isPrismaTeam
                    ? 'Membangun platform manajemen magang terpadu untuk BPS Kabupaten Banjar: penempatan peserta, absen & logbook harian, evaluasi bulanan, arsip surat, hingga portofolio proyek.'
                    : ($item['project_description'] ?? '-');
                $cat = match ($item['email']) {
                    'kaspul.anwar@mhs.ulm.ac.id' => 'APLIKASI_WEB',
                    'salsabila@uniska-bjm.ac.id' => 'ANALISIS_DATA',
                    default => 'OTOMASI_SCRIPT',
                };
                $stack = match ($item['email']) {
                    'kaspul.anwar@mhs.ulm.ac.id' => ['Laravel', 'PostgreSQL', 'Blade', 'CSS', 'JavaScript'],
                    'salsabila@uniska-bjm.ac.id' => ['Excel', 'SPSS', 'PDRB'],
                    default => ['Python', 'Excel'],
                };
                $links = $isPrismaTeam
                    ? [
                        ['label' => 'GitHub', 'url' => 'https://github.com/bps-banjar/prisma-monorepo'],
                        ['label' => 'Live Demo', 'url' => 'https://prisma.bpsbanjar.go.id'],
                    ]
                    : [
                        ['label' => 'Repositori / Tautan', 'url' => $item['project_url_or_file'] ?: 'https://banjarkab.bps.go.id'],
                    ];

                $proj = InternProject::updateOrCreate(
                    ['intern_id' => $internProfiles[$item['email']]->id, 'title' => $title],
                    [
                        'category' => $cat,
                        'description' => $desc,
                        'tech_stack' => $stack,
                        'links' => $links,
                        'repo_url' => $links[0]['url'] ?? null,
                        'demo_url' => $links[1]['url'] ?? null,
                        'status' => 'PUBLISHED',
                    ]
                );

                $proj->members()->syncWithoutDetaching([
                    $internProfiles[$item['email']]->id => [
                        'role_name' => $isPrismaTeam ? 'Backend & Arsitektur' : 'Data Analyst',
                        'is_lead' => true,
                        'sort_order' => 1,
                    ],
                ]);
            }
        }

        // Lampirkan Achmad Fauzil Adhiem sebagai anggota tim pada proyek PRISMA
        if (isset($internProfiles['kaspul.anwar@mhs.ulm.ac.id'], $internProfiles['fauzil.adhiem@mhs.ulm.ac.id'])) {
            $prismaProject = InternProject::where('intern_id', $internProfiles['kaspul.anwar@mhs.ulm.ac.id']->id)->first();
            if ($prismaProject) {
                $prismaProject->members()->syncWithoutDetaching([
                    $internProfiles['fauzil.adhiem@mhs.ulm.ac.id']->id => [
                        'role_name' => 'Frontend & UI/UX',
                        'is_lead' => false,
                        'sort_order' => 2,
                    ],
                ]);
            }
        }

        // 7. Master Aspek Penilaian Standar (8 Aspek Peserta + 4 Aspek Pembimbing) + Capaian Kurikulum per Mentor (Maks 5)
        EvaluationAspect::ensureDefaultGlobalAspects();
        EvaluationAspect::ensureDefaultMentorFeedbackAspects();
        $globalAspects = EvaluationAspect::global()->active()->ordered()->get();
        $mentorFeedbackAspects = EvaluationAspect::mentorFeedback()->active()->ordered()->get();

        $curriculumSeed = [
            'IPDS' => ['Pengembangan & Integrasi Sistem', 'Pengelolaan Basis Data'],
            'SOSIAL' => ['Tabulasi & Validasi Data Susenas', 'Visualisasi Indikator Sosial'],
            'PRODUKSI' => ['Rekapitulasi Survei KSA Padi'],
            'DISTRIBUSI' => ['Pemantauan Data Harga & Inflasi'],
            'NERACA' => ['Kompilasi Data Sektoral PDRB'],
            'UMUM' => ['Pelayanan Administrasi'],
        ];
        $mentorCurriculum = [];
        foreach ($curriculumSeed as $division => $names) {
            $mp = $mentors[$division] ?? null;
            if (! $mp) {
                continue;
            }
            $mentorCurriculum[$mp->id] = collect();
            foreach ($names as $idx => $aspectName) {
                $mentorCurriculum[$mp->id]->push(EvaluationAspect::updateOrCreate(
                    [
                        'scope' => EvaluationAspect::SCOPE_CURRICULUM,
                        'mentor_id' => $mp->id,
                        'name' => $aspectName,
                    ],
                    [
                        'sort_order' => $idx + 1,
                        'is_active' => true,
                    ]
                ));
            }
        }

        // Helper seeder evaluasi bulanan (snapshot immutable)
        $seedMonthly = function (InternProfile $intern, int $periodNumber, array $gradesByIndex, string $comment) use ($globalAspects, $mentorCurriculum): void {
            $slot = EvaluationScheduleService::periodsFor($intern)->firstWhere('period_number', $periodNumber);
            if (! $slot || ! $intern->mentor_id) {
                return;
            }

            $aspects = $globalAspects->concat($mentorCurriculum[$intern->mentor_id] ?? collect())->values();
            $rows = [];
            $sum = 0;
            foreach ($aspects as $i => $asp) {
                $grade = $gradesByIndex[$i] ?? 'B';
                $num = EvaluationScale::scoreOf($grade);
                $sum += $num;
                $rows[] = [
                    'aspect_id' => $asp->id,
                    'aspect_name_snapshot' => $asp->name,
                    'aspect_scope_snapshot' => $asp->scope,
                    'sort_order' => $asp->sort_order ?: ($i + 1),
                    'grade' => $grade,
                    'numeric_score' => $num,
                ];
            }

            $avg = round($sum / max(1, count($rows)), 2);
            $eval = MonthlyEvaluation::updateOrCreate(
                ['intern_id' => $intern->id, 'period_number' => $periodNumber],
                [
                    'mentor_id' => $intern->mentor_id,
                    'period_start' => $slot['period_start']->toDateString(),
                    'period_end' => $slot['period_end']->toDateString(),
                    'score_avg' => $avg,
                    'grade_summary' => EvaluationScale::gradeFromAverage($avg),
                    'comment_text' => $comment,
                    'submitted_at' => $slot['period_end']->copy()->setTime(15, 30),
                ]
            );
            $eval->scores()->delete();
            $eval->scores()->createMany($rows);
        };

        $seedFeedback = function (InternProfile $intern, array $gradesByIndex, string $comment, Carbon $submittedAt) use ($mentorFeedbackAspects): void {
            if (! $intern->mentor_id) {
                return;
            }
            $scores = [];
            $sum = 0;
            foreach ($mentorFeedbackAspects as $idx => $aspect) {
                $grade = $gradesByIndex[$idx] ?? 'B';
                $num = EvaluationScale::scoreOf($grade);
                $sum += $num;
                $scores[] = [
                    'aspect_id' => $aspect->id,
                    'label' => $aspect->name,
                    'grade' => $grade,
                    'numeric_score' => $num,
                ];
            }
            $avg = round($sum / max(1, count($scores)), 2);
            MentorFeedback::updateOrCreate(
                ['intern_id' => $intern->id],
                [
                    'mentor_id' => $intern->mentor_id,
                    'scores' => $scores,
                    'score_avg' => $avg,
                    'grade_summary' => EvaluationScale::gradeFromAverage($avg),
                    'comment_text' => $comment,
                    'submitted_at' => $submittedAt,
                ]
            );
        };

        // Kaspul (ACTIVE: 2026-10-01 s.d. 2027-01-29) -> Bulan 1 & 2 sudah dinilai
        $kaspul = $internProfiles['kaspul.anwar@mhs.ulm.ac.id'];
        $seedMonthly($kaspul, 1, ['SB', 'SB', 'B', 'SB', 'SB', 'SB', 'B', 'SB', 'SB', 'SB'], 'Adaptasi cepat terhadap alur kerja Fungsi IPDS, sangat disiplin dan rapi merancang fondasi basis data PostgreSQL.');
        $seedMonthly($kaspul, 2, ['SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB'], 'Perkembangan signifikan di bulan kedua. Proaktif menyelesaikan kebijakan RBAC dan uji otomatis dengan kualitas sangat baik.');

        // Fauzil (ACTIVE: 2026-10-01 s.d. 2027-01-29) -> Bulan 1 sudah dinilai, Bulan 2 menunggu penilaian (untuk demo antrean mentor!)
        $fauzil = $internProfiles['fauzil.adhiem@mhs.ulm.ac.id'];
        $seedMonthly($fauzil, 1, ['SB', 'SB', 'B', 'SB', 'B', 'SB', 'B', 'SB', 'SB', 'B'], 'Peka terhadap estetika antarmuka dan konsisten mengikuti panduan visual BPS Kabupaten Banjar.');

        // Nadia (ACTIVE, MagangHub: 2026-09-15 s.d. 2026-12-15 -> sudah H-6 sebelum selesai!)
        // Bulan 1 & 2 sudah dinilai, + Nadia sudah kirim Umpan Balik Akhir (tersegel untuk Mentor sampai 15 Des, terbuka untuk Super Admin!)
        $nadia = $internProfiles['nadia.putri@mhs.ulm.ac.id'];
        $seedMonthly($nadia, 1, ['SB', 'SB', 'B', 'B', 'SB', 'B', 'B', 'SB', 'SB', 'B'], 'Teliti dalam pengecekan tabulasi Susenas dan aktif bertanya ketika menemukan anomali data.');
        $seedMonthly($nadia, 2, ['SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'B', 'SB', 'SB', 'SB'], 'Mampu menyusun ringkasan indikator kemiskinan makro daerah secara mandiri dengan grafik yang akurat.');
        $seedFeedback(
            $nadia,
            ['B', 'SB', 'B', 'B'],
            'Bimbingan analisis Susenas sangat bermanfaat dan terarah, hanya di minggu pertama sempat menunggu jadwal koordinasi karena tim sedang dinas lapangan.',
            Carbon::parse('2026-12-08 14:20:00')
        );

        // Rizky (COMPLETED / ALUMNI: 2026-07-01 s.d. 2026-10-01) -> 3 bulan lengkap + Umpan Balik Akhir (terbuka untuk Mentor & Super Admin)
        $rizky = $internProfiles['rizky.pratama@poliban.ac.id'];
        $seedMonthly($rizky, 1, ['B', 'SB', 'B', 'B', 'B', 'B', 'B', 'SB', 'B'], 'Menunjukkan sikap kerja sopan dan mulai memahami alur amatan lapangan KSA Padi.');
        $seedMonthly($rizky, 2, ['SB', 'SB', 'B', 'SB', 'SB', 'SB', 'B', 'SB', 'SB'], 'Progres pengembangan rekapitulasi KSA sangat baik dan mempercepat verifikasi bulanan.');
        $seedMonthly($rizky, 3, ['SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB', 'SB'], 'Menyelesaikan seluruh target pemagangan nasional dengan sangat baik, dokumentasi rapi dan siap dipakai tim.');
        $seedFeedback(
            $rizky,
            ['SB', 'SB', 'SB', 'B'],
            'Pengalaman pemagangan nasional di Fungsi Produksi BPS Kabupaten Banjar sangat terarah dan menambah wawasan statistik pertanian.',
            Carbon::parse('2026-09-29 11:00:00')
        );

        // 8. Seed sample Absen & Logbook Harian, Milestone & History Proyek, serta Activity Log
        $andiUser = $mentors['IPDS']->user;
        DailyLogbook::updateOrCreate(
            ['intern_id' => $kaspul->id, 'log_date' => '2026-12-08'],
            [
                'attendance_status' => 'HADIR',
                'check_in_time' => '07:55',
                'check_out_time' => '16:05',
                'activity_title' => 'Perancangan skema RBAC & migrasi tabel riwayat bimbingan',
                'activity_description' => 'Menyusun migrasi PostgreSQL dan aturan isolasi akses pembimbing agar riwayat peserta bimbingan tetap terjaga.',
                'output_result' => 'Skema migrasi & uji unit RBAC lulus',
                'approval_status' => 'APPROVED',
                'mentor_note' => 'Dokumentasi rapi dan sesuai kebutuhan fungsi IPDS.',
                'reviewed_by' => $andiUser->id,
                'reviewed_at' => Carbon::parse('2026-12-08 16:30:00'),
            ]
        );
        DailyLogbook::updateOrCreate(
            ['intern_id' => $kaspul->id, 'log_date' => '2026-12-09'],
            [
                'attendance_status' => 'HADIR',
                'check_in_time' => '08:00',
                'check_out_time' => '16:00',
                'activity_title' => 'Integrasi cetak PDF rekap logbook bulanan',
                'activity_description' => 'Menyusun templat PDF formal BPS Kabupaten Banjar lengkap dengan ringkasan kehadiran dan blok tanda tangan.',
                'output_result' => 'Templat PDF bulanan siap uji',
                'approval_status' => 'PENDING',
            ]
        );
        DailyLogbook::updateOrCreate(
            ['intern_id' => $fauzil->id, 'log_date' => '2026-12-09'],
            [
                'attendance_status' => 'DINAS_LUAR',
                'check_in_time' => '08:15',
                'check_out_time' => '15:45',
                'activity_title' => 'Dokumentasi visual kegiatan koordinasi desa cinta statistik',
                'activity_description' => 'Mengambil dokumentasi lapangan dan menyusun aset grafis untuk publikasi kegiatan BPS.',
                'output_result' => '12 foto terpilih & draf infografis',
                'approval_status' => 'PENDING',
            ]
        );

        foreach (InternProject::with(['intern.user', 'intern.mentor.user'])->get() as $seededProj) {
            if ($seededProj->milestones()->doesntExist()) {
                ProjectMilestone::create([
                    'project_id' => $seededProj->id,
                    'title' => 'Diskusi ruang lingkup & struktur data bersama pembimbing',
                    'description' => 'Menyepakati alur peran utama, skema database, dan format luaran yang dibutuhkan tim kantor.',
                    'note_date' => '2026-11-10',
                    'target_date' => '2026-11-10',
                    'status' => 'DONE',
                    'progress_percent' => 100,
                    'completed_at' => Carbon::parse('2026-11-10 15:00:00'),
                    'sort_order' => 1,
                    'created_by' => $seededProj->intern?->user_id,
                ]);
                ProjectMilestone::create([
                    'project_id' => $seededProj->id,
                    'title' => 'Masukan bimbingan: sederhanakan alur tampilan & lengkapi panduan pengguna',
                    'description' => 'Pembimbing menyarankan agar tautan demo dan berkas User Guide PDF diletakkan di bagian atas halaman detail agar mudah diakses saat presentasi.',
                    'note_date' => '2026-12-04',
                    'target_date' => '2026-12-04',
                    'status' => 'DONE',
                    'progress_percent' => 100,
                    'completed_at' => Carbon::parse('2026-12-04 14:00:00'),
                    'sort_order' => 2,
                    'created_by' => $seededProj->intern?->mentor?->user_id ?? $seededProj->intern?->user_id,
                ]);
            }

            if ($seededProj->histories()->doesntExist()) {
                $seededProj->histories()->create([
                    'actor_id' => $seededProj->intern?->user_id,
                    'event_type' => 'CREATED',
                    'title' => 'Proyek "'.$seededProj->title.'" ditambahkan',
                    'note' => 'Kategori: '.$seededProj->category_label,
                    'created_at' => $seededProj->created_at ?? now()->subDays(10),
                ]);
            }
        }

        if (ActivityLog::count() === 0) {
            ActivityLog::create([
                'actor_id' => $kaspul->user_id,
                'intern_id' => $kaspul->id,
                'mentor_id' => $kaspul->mentor_id,
                'category' => 'LOGBOOK',
                'action' => 'logbook_created',
                'title' => $kaspul->user->name.' mencatat absen (Hadir) & logbook 09 Dec 2026',
                'description' => 'Integrasi cetak PDF rekap logbook bulanan',
                'target_tab' => 'logbooks',
                'target_url' => route('dashboard', ['tab' => 'logbooks', 'month' => '2026-12']),
                'created_at' => Carbon::parse('2026-12-09 16:10:00'),
            ]);
            ActivityLog::create([
                'actor_id' => $andiUser->id,
                'intern_id' => $kaspul->id,
                'mentor_id' => $kaspul->mentor_id,
                'category' => 'LOGBOOK',
                'action' => 'logbook_approved',
                'title' => $andiUser->name.' menyetujui logbook '.$kaspul->user->name.' (08 Dec 2026)',
                'description' => 'Dokumentasi rapi dan sesuai kebutuhan fungsi IPDS.',
                'target_tab' => 'logbooks',
                'target_url' => route('dashboard', ['tab' => 'logbooks', 'month' => '2026-12']),
                'created_at' => Carbon::parse('2026-12-08 16:30:00'),
            ]);
            ActivityLog::create([
                'actor_id' => $fauzil->user_id,
                'intern_id' => $fauzil->id,
                'mentor_id' => $fauzil->mentor_id,
                'category' => 'LOGBOOK',
                'action' => 'logbook_created',
                'title' => $fauzil->user->name.' mencatat absen (Dinas Luar / WFH) & logbook 09 Dec 2026',
                'description' => 'Dokumentasi visual kegiatan koordinasi desa cinta statistik',
                'target_tab' => 'logbooks',
                'target_url' => route('dashboard', ['tab' => 'logbooks', 'month' => '2026-12']),
                'created_at' => Carbon::parse('2026-12-09 15:50:00'),
            ]);
        }
    }
}
