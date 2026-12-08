<?php

namespace Database\Seeders;

use App\Http\Controllers\InternController;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Seeder historis 10 tahun (2016–2026) untuk simulasi realistis BPS Kabupaten Banjar.
 *
 * Terpisah dari DatabaseSeeder agar 25 automated test tetap cepat & deterministik.
 * Jalankan: php artisan db:seed --class=HistoricalDummySeeder
 * Aman dijalankan berulang kali (idempoten, hanya membersihkan & mengisi ulang data bertanda HIST-*).
 */
class HistoricalDummySeeder extends Seeder
{
    private const MALE_FIRST = [
        'Muhammad', 'Ahmad', 'M.', 'Aditya', 'Rizky', 'Fajar', 'Bagas', 'Ilham', 'Rahmat', 'Hendra',
        'Wahyu', 'Arif', 'Dimas', 'Rendi', 'Taufik', 'Naufal', 'Hafiz', 'Farhan', 'Bayu', 'Irfan',
        'Rian', 'Aldi', 'Yusuf', 'Akbar', 'Dwi', 'Agus', 'Eko', 'Faisal', 'Gilang', 'Yoga',
        'Zainal', 'Syahrul', 'Miftahul', 'Khairul', 'Surya', 'Putra', 'Reza', 'Dani', 'Bima', 'Andra',
        'Iqbal', 'Rasyid', 'Fadhil', 'Hadi', 'Nanda', 'Rama', 'Ridho', 'Teguh', 'Feri', 'Joko',
        'Alfin', 'Rizal', 'Salman', 'Luthfi', 'Haris',
    ];

    private const MALE_LAST = [
        'Hidayat', 'Pratama', 'Saputra', 'Ramadhan', 'Nugroho', 'Maulana', 'Fauzan', 'Setiawan', 'Kurniawan', 'Wibowo',
        'Santoso', 'Anwar', 'Rahman', 'Hakim', 'Putra', 'Firmansyah', 'Permana', 'Gunawan', 'Wijaya', 'Utomo',
        'Siregar', 'Nasution', 'Azhar', 'Mubarok', 'Ilmi', 'Syahputra', 'Rifai', 'Ardiansyah', 'Hermawan', 'Purnomo',
        'Pangestu', 'Haryanto', 'Kurnia', 'Suryadi', 'Firdaus', 'Alamsyah', 'Zulkarnain', 'Yulianto', 'Basri', 'Effendi',
        'Ansori', 'Hasbi', 'Noor', 'Bakri', 'Rusdi', 'Syarif', 'Tarmizi', 'Husaini', 'Qadri', 'Aminullah',
    ];

    private const FEMALE_FIRST = [
        'Siti', 'Nur', 'Aulia', 'Putri', 'Dewi', 'Nadia', 'Rina', 'Fitri', 'Aisyah', 'Rahma',
        'Indah', 'Dina', 'Maya', 'Wulan', 'Tiara', 'Anisa', 'Nabila', 'Zahra', 'Laila', 'Riska',
        'Amalia', 'Kartika', 'Salsabila', 'Fadilah', 'Hidayah', 'Yulia', 'Intan', 'Mega', 'Vina', 'Lestari',
        'Ayu', 'Shinta', 'Melati', 'Khairunnisa', 'Raudhah', 'Nor', 'Halimah', 'Salma', 'Syifa', 'Hana',
        'Nisa', 'Tania', 'Elisa', 'Farida', 'Murni', 'Novita', 'Puspita', 'Ratna', 'Sari', 'Widya',
        'Maulida', 'Rizka', 'Alifah', 'Safira', 'Nadhira',
    ];

    private const FEMALE_LAST = [
        'Azzahra', 'Rahmawati', 'Wulandari', 'Permata', 'Anggraini', 'Kusuma', 'Lestari', 'Handayani', 'Pratiwi', 'Safitri',
        'Puspitasari', 'Maharani', 'Oktaviani', 'Sari', 'Ningsih', 'Utami', 'Fitriani', 'Khasanah', 'Mulyani', 'Hidayati',
        'Amelia', 'Ramadhani', 'Cahyani', 'Yuliani', 'Nurjanah', 'Febrianti', 'Maulidya', 'Arifin', 'Hasan', 'Noor',
        'Karimah', 'Jannah', 'Mawaddah', 'Sakinah', 'Humaira', 'Azizah', 'Sholehah', 'Zakia', 'Mutmainnah', 'Fauziah',
        'Kartini', 'Suryani', 'Wahyuni', 'Sulastri', 'Astuti', 'Pertiwi', 'Melinda', 'Syahirah', 'Kamila', 'Raisya',
    ];

    private const BANJAR_STREETS = [
        'Jl. A. Yani Km 36, Banjarbaru',
        'Jl. A. Yani Km 40, Martapura, Kab. Banjar',
        'Jl. Sekumpul Raya, Martapura, Kab. Banjar',
        'Jl. Menteri Empat, Martapura, Kab. Banjar',
        'Jl. Pendidikan, Martapura, Kab. Banjar',
        'Jl. Keraton, Martapura, Kab. Banjar',
        'Jl. Ir. P.M. Noor, Sungai Ulin, Banjarbaru',
        'Jl. Panglima Batur Timur, Banjarbaru',
        'Jl. RO Ulin, Loktabat Selatan, Banjarbaru',
        'Jl. Trikora, Guntung Manggis, Banjarbaru',
        'Jl. Karang Anyar 1, Loktabat Utara, Banjarbaru',
        'Jl. Sultan Adam, Banjarmasin Utara',
        'Jl. Brigjen H. Hasan Basry, Kayu Tangi, Banjarmasin',
        'Jl. Lambung Mangkurat, Banjarmasin Tengah',
        'Jl. Veteran Sungai Bilu, Banjarmasin Timur',
        'Jl. Pramuka Km 6, Banjarmasin Timur',
        'Jl. Gambut Km 14, Kec. Gambut, Kab. Banjar',
        'Jl. Kertak Hanyar Km 8, Kab. Banjar',
        'Jl. Astambul Raya, Kec. Astambul, Kab. Banjar',
        'Jl. Mataraman Km 55, Kec. Mataraman, Kab. Banjar',
    ];

    private const BIRTH_PLACES = [
        'Martapura', 'Banjarbaru', 'Banjarmasin', 'Pelaihari', 'Kandangan',
        'Barabai', 'Amuntai', 'Rantau', 'Marabahan', 'Tanjung', 'Kotabaru', 'Batulicin',
    ];

    private const SUPERVISORS = [
        'Universitas Lambung Mangkurat' => [
            ['Dr. Ir. Yuslena Sari, M.Kom.', '0813-4800-1122'],
            ['Dr. Dewi Anggraini, M.Si.', 'dewi.anggraini@ulm.ac.id'],
            ['Prof. Dr. H. Ahmad Yunani, S.E., M.Si.', '0812-5100-4410'],
            ['Rudy Herteno, S.Kom., M.Kom.', 'rudy.herteno@ulm.ac.id'],
        ],
        'Politeknik Negeri Banjarmasin' => [
            ['H. Arif Rahman, S.Kom., M.T.', '0852-4800-3321'],
            ['Dwi Lestari, S.E., M.M.', 'dwi.lestari@poliban.ac.id'],
            ['Reza Pahlevi, S.ST., M.Kom.', '0812-5190-2211'],
        ],
        'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari' => [
            ['Dr. Ahmad Rifani, S.E., M.M.', '0812-5112-4490'],
            ['Hj. Rabiatul Adawiyah, S.Kom., M.Kom.', '0813-4902-1188'],
        ],
        'UIN Antasari Banjarmasin' => [
            ['Dr. H. Fathurrahman Azhari, M.HI.', '0812-5188-3344'],
            ['Siti Aisyah, M.E.I.', 'siti.aisyah@uin-antasari.ac.id'],
        ],
        'STMIK Banjarbaru' => [
            ['Dr. Bahar, S.Kom., M.Kom.', '0812-5133-9901'],
            ['Yulia Yudihartanti, M.Kom.', 'yulia@stmik-banjarbaru.ac.id'],
            ['Aulia Akhrian Syahidi, M.Kom.', '0852-4911-7720'],
        ],
        'STAI Darussalam Martapura' => [
            ['Dr. H. Muhammad Quzwini, M.Ag.', '0812-5177-6301'],
            ['H. Ahmad Fauzan, M.E.Sy.', '0813-4877-6302'],
            ['Hj. Norlaila, S.E.I., M.E.', 'norlaila@staidarussalam.ac.id'],
        ],
        'SMK Negeri 1 Martapura' => [
            ['Nurul Hidayah, S.Pd.', '0813-4900-7712'],
            ['Rahmatullah, S.Kom.', '0852-4899-1201'],
        ],
        'SMK Negeri 1 Banjarbaru' => [
            ['Hendra Kusuma, S.Pd.', '0812-5166-2011'],
            ['Fitriani, S.Kom.', '0821-5411-8832'],
        ],
        'Politeknik Negeri Tanah Laut' => [
            ['Veri Julianto, S.Si., M.Si.', '0852-4833-5501'],
            ['Jaka Permadi, S.Si., M.Cs.', 'jaka.permadi@politala.ac.id'],
        ],
        'Universitas Muhammadiyah Banjarmasin' => [
            ['M. Noor Hasan, S.Kom., M.Kom.', '0813-4911-6420'],
            ['Rina Astuti, S.E., M.Ak.', 'rina.astuti@umbjm.ac.id'],
        ],
        'Universitas Sari Mulia' => [
            ['Dedi Setiawan, M.Kom.', '0812-5144-7209'],
            ['Novianti, S.E., M.M.', 'novianti@unism.ac.id'],
        ],
        'Universitas Achmad Yani Banjarmasin' => [
            ['Dr. H. Hastin Umi Anisah, S.E., M.M.', '0812-5122-8941'],
        ],
    ];

    /** @var array<string, bool> */
    private array $usedNames = [];

    /** @var array<string, bool> */
    private array $usedEmails = [];

    /** @var array<string, bool> */
    private array $usedNims = [];

    /** @var array<string, bool> */
    private array $usedPhones = [];

    private int $rngState = 20261208;

    private function randInt(int $min, int $max): int
    {
        $this->rngState = ($this->rngState * 1103515245 + 12345) & 0x7FFFFFFF;
        return $min + ($this->rngState % ($max - $min + 1));
    }

    private function pick(array $items): mixed
    {
        return $items[$this->randInt(0, count($items) - 1)];
    }

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new \RuntimeException('HistoricalDummySeeder tidak boleh dijalankan di lingkungan production.');
        }

        // 0. Pastikan data dasar (Super Admin, 6 Pembimbing BPS, 6 Peserta Dasar) sudah ada
        if (User::where('email', 'kepala.banjar@bps.go.id')->doesntExist()) {
            $this->call(DatabaseSeeder::class);
        }

        // 1. Siapkan file PDF arsip historis (ringan, 1 file per tahun + 1 CV template)
        Storage::disk('local')->makeDirectory('private/pdfs');
        $buildPdf = function (string $title, string $subtitle): string {
            $safeTitle = preg_replace('/[^\x20-\x7E]/', '', $title);
            $safeSub = preg_replace('/[^\x20-\x7E]/', '', $subtitle);
            $stream = "BT /F1 16 Tf 56 720 Td ({$safeTitle}) Tj /F1 11 Tf 0 -26 Td ({$safeSub}) Tj 0 -22 Td (Badan Pusat Statistik Kabupaten Banjar - Arsip PRISMA) Tj ET";
            $len = strlen($stream);
            return "%PDF-1.4\n"
                . "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n"
                . "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n"
                . "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n"
                . "4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n"
                . "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n"
                . "trailer\n<< /Root 1 0 R /Size 6 >>\n%%EOF";
        };
        for ($yr = 2016; $yr <= 2026; $yr++) {
            Storage::disk('local')->put(
                "private/pdfs/hist-arsip-{$yr}.pdf",
                $buildPdf("Arsip Surat Magang BPS Kab. Banjar {$yr}", "Dokumen Rekapitulasi Penempatan Peserta Tahun {$yr}")
            );
        }
        Storage::disk('local')->put(
            'private/pdfs/hist-cv-peserta.pdf',
            $buildPdf('Curriculum Vitae Peserta Magang', 'Berkas Pendaftaran Magang - BPS Kabupaten Banjar')
        );

        // 2. Katalog pasfoto formal (hasil crop 300x400 px di public/assets/avatars/dummy/)
        $photos = [
            'L' => [
                'red' => array_map(fn ($i) => sprintf('assets/avatars/dummy/m-red-%02d.jpg', $i), range(1, 5)),
                'blue' => array_map(fn ($i) => sprintf('assets/avatars/dummy/m-blue-%02d.jpg', $i), range(1, 21)),
            ],
            'P' => [
                'red' => array_map(fn ($i) => sprintf('assets/avatars/dummy/f-red-%02d.jpg', $i), range(1, 9)),
                'blue' => array_map(fn ($i) => sprintf('assets/avatars/dummy/f-blue-%02d.jpg', $i), range(1, 17)),
            ],
        ];
        $allMalePhotos = array_merge($photos['L']['red'], $photos['L']['blue']);     // 26 distinct
        $allFemalePhotos = array_merge($photos['P']['red'], $photos['P']['blue']); // 26 distinct

        $password = Hash::make('password');

        DB::transaction(function () use ($password, $photos, $allMalePhotos, $allFemalePhotos) {
            // 3. Bersihkan hasil run HistoricalDummySeeder sebelumnya agar 100% idempoten
            User::where('sso_id', 'like', 'HIST-%')->delete();
            InternshipLetter::where('file_path', 'like', 'private/pdfs/hist-%')->delete();

            // Pastikan 2 peserta aktif bawaan yang belum punya pasfoto ikut mendapat pasfoto formal unik
            $baseActiveUsedPhotos = [];
            $salsabila = InternProfile::whereHas('user', fn ($q) => $q->where('email', 'salsabila@uniska-bjm.ac.id'))->first();
            if ($salsabila && ! $salsabila->photo_path) {
                $salsabila->update(['photo_path' => $allFemalePhotos[0]]);
            }
            $baseActiveUsedPhotos[] = $allFemalePhotos[0];

            $fikri = InternProfile::whereHas('user', fn ($q) => $q->where('email', 'fikri.haikal@smkn1mtp.sch.id'))->first();
            if ($fikri && ! $fikri->photo_path) {
                $fikri->update(['photo_path' => $allMalePhotos[0]]);
            }
            $baseActiveUsedPhotos[] = $allMalePhotos[0];

            // Catat nama/email/NIM/HP bawaan agar 100% nol bentrok
            foreach (User::pluck('name') as $n) {
                $this->usedNames[mb_strtolower($n)] = true;
            }
            foreach (User::pluck('email') as $e) {
                $this->usedEmails[mb_strtolower($e)] = true;
            }
            foreach (InternProfile::pluck('nim_nisn') as $nim) {
                $this->usedNims[$nim] = true;
            }
            foreach (InternProfile::whereNotNull('phone')->pluck('phone') as $ph) {
                $this->usedPhones[$ph] = true;
            }

            // 4. Lengkapi Master Institusi & Prodi Kalsel
            $extraInstitutions = [
                ['canonical_name' => 'STAI Darussalam Martapura', 'type' => 'SEKOLAH_TINGGI', 'aliases' => ['STAI Darussalam', 'STAI Martapura']],
                ['canonical_name' => 'Politeknik Negeri Tanah Laut', 'type' => 'POLITEKNIK', 'aliases' => ['POLITALA', 'Poltek Tala']],
                ['canonical_name' => 'Universitas Muhammadiyah Banjarmasin', 'type' => 'UNIVERSITAS', 'aliases' => ['UMBJM', 'UM Banjarmasin']],
                ['canonical_name' => 'Universitas Sari Mulia', 'type' => 'UNIVERSITAS', 'aliases' => ['UNISM', 'Sari Mulia']],
                ['canonical_name' => 'Universitas Achmad Yani Banjarmasin', 'type' => 'UNIVERSITAS', 'aliases' => ['UVAYA', 'Unaya']],
                ['canonical_name' => 'SMK Negeri 1 Banjarbaru', 'type' => 'SMK', 'aliases' => ['SMKN 1 Banjarbaru', 'SMKN 1 BJB']],
            ];
            foreach ($extraInstitutions as $inst) {
                Institution::updateOrCreate(
                    ['canonical_name' => $inst['canonical_name']],
                    ['type' => $inst['type'], 'aliases' => $inst['aliases']]
                );
            }
            $institutions = Institution::all()->keyBy('canonical_name');

            $extraMajors = [
                ['canonical_name' => 'Sistem Informasi', 'category' => 'IT', 'aliases' => ['SI']],
                ['canonical_name' => 'Akuntansi', 'category' => 'EKONOMI', 'aliases' => ['Akt']],
                ['canonical_name' => 'Manajemen', 'category' => 'EKONOMI', 'aliases' => ['Mnj']],
                ['canonical_name' => 'Ekonomi Syariah', 'category' => 'EKONOMI', 'aliases' => ['Ekosyar', 'ES']],
                ['canonical_name' => 'Perbankan Syariah', 'category' => 'EKONOMI', 'aliases' => ['PBS']],
                ['canonical_name' => 'Matematika', 'category' => 'STATISTIKA', 'aliases' => ['Mat', 'Ilmu Matematika']],
                ['canonical_name' => 'Teknik Komputer & Jaringan', 'category' => 'IT', 'aliases' => ['TKJ']],
                ['canonical_name' => 'Otomatisasi & Tata Kelola Perkantoran', 'category' => 'ADMINISTRASI', 'aliases' => ['OTKP']],
            ];
            foreach ($extraMajors as $mj) {
                Major::updateOrCreate(
                    ['canonical_name' => $mj['canonical_name']],
                    ['category' => $mj['category'], 'aliases' => $mj['aliases']]
                );
            }
            $majors = Major::all()->keyBy('canonical_name');

            $mentors = MentorProfile::with('user')->get()->keyBy('bps_division');
            $divisions = ['IPDS', 'SOSIAL', 'PRODUKSI', 'DISTRIBUSI', 'NERACA', 'UMUM'];

            // Mapping prodi & domain email realistis per institusi
            $instConfig = [
                'Universitas Lambung Mangkurat' => ['code' => 'ULM', 'domain' => 'mhs.ulm.ac.id', 'majors' => ['Teknologi Informasi', 'Statistika', 'Sains Data', 'Ilmu Ekonomi & Studi Pembangunan', 'Administrasi Publik', 'Matematika', 'Akuntansi']],
                'Politeknik Negeri Banjarmasin' => ['code' => 'POLIBAN', 'domain' => 'mhs.poliban.ac.id', 'majors' => ['Teknik Informatika', 'Sistem Informasi', 'Akuntansi', 'Administrasi Publik']],
                'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari' => ['code' => 'UNISKA', 'domain' => 'mhs.uniska-bjm.ac.id', 'majors' => ['Teknik Informatika', 'Sistem Informasi', 'Ilmu Ekonomi & Studi Pembangunan', 'Manajemen', 'Administrasi Publik']],
                'UIN Antasari Banjarmasin' => ['code' => 'UIN', 'domain' => 'mhs.uin-antasari.ac.id', 'majors' => ['Ekonomi Syariah', 'Perbankan Syariah', 'Matematika', 'Manajemen']],
                'STMIK Banjarbaru' => ['code' => 'STMIK', 'domain' => 'mhs.stmik-banjarbaru.ac.id', 'majors' => ['Teknik Informatika', 'Sistem Informasi']],
                'STAI Darussalam Martapura' => ['code' => 'STAI', 'domain' => 'mhs.staidarussalam.ac.id', 'majors' => ['Ekonomi Syariah', 'Perbankan Syariah', 'Manajemen']],
                'SMK Negeri 1 Martapura' => ['code' => 'SMKN1MTP', 'domain' => 'smkn1mtp.sch.id', 'majors' => ['Rekayasa Perangkat Lunak', 'Teknik Komputer & Jaringan', 'Otomatisasi & Tata Kelola Perkantoran']],
                'SMK Negeri 1 Banjarbaru' => ['code' => 'SMKN1BJB', 'domain' => 'smkn1bjb.sch.id', 'majors' => ['Rekayasa Perangkat Lunak', 'Teknik Komputer & Jaringan', 'Otomatisasi & Tata Kelola Perkantoran']],
                'Politeknik Negeri Tanah Laut' => ['code' => 'POLITALA', 'domain' => 'mhs.politala.ac.id', 'majors' => ['Teknologi Informasi', 'Akuntansi']],
                'Universitas Muhammadiyah Banjarmasin' => ['code' => 'UMBJM', 'domain' => 'mhs.umbjm.ac.id', 'majors' => ['Teknik Informatika', 'Sistem Informasi', 'Manajemen']],
                'Universitas Sari Mulia' => ['code' => 'UNISM', 'domain' => 'mhs.unism.ac.id', 'majors' => ['Teknologi Informasi', 'Sistem Informasi', 'Akuntansi']],
                'Universitas Achmad Yani Banjarmasin' => ['code' => 'UVAYA', 'domain' => 'mhs.uvaya.ac.id', 'majors' => ['Ilmu Ekonomi & Studi Pembangunan', 'Administrasi Publik', 'Manajemen']],
            ];

            // 5. Susun daftar rombongan (cohorts) 2016–2026
            // Setiap cohort: [year, institution, track, start, end, count, status, theme, preferredDivisions]
            $cohorts = $this->buildTenYearCohorts();

            // Siapkan antrean foto unik khusus peserta aktif (mulai dari index 1 karena index 0 dipakai Salsabila & Fikri)
            $activeMaleIdx = 1;
            $activeFemaleIdx = 1;
            $alumniPhotoCursor = ['L' => ['red' => 0, 'blue' => 0], 'P' => ['red' => 0, 'blue' => 0]];

            $yearSeq = [];
            $letterSeq = [];
            $totalInserted = 0;

            foreach ($cohorts as $cohort) {
                $year = $cohort['year'];
                $instName = $cohort['institution'];
                $track = $cohort['track'];
                $startDate = Carbon::parse($cohort['start']);
                $endDate = Carbon::parse($cohort['end']);
                $durationDays = InternController::durationDays($cohort['start'], $cohort['end']);
                $count = $cohort['count'];
                $status = $cohort['status']; // ACTIVE | COMPLETED
                $theme = $cohort['theme'];
                $prefDivs = $cohort['divisions'] ?? $divisions;

                // Buat 1 surat resmi per rombongan (kecuali jika cohort berbagi surat atau 1 rombongan multi-kampus nasional)
                $letterSeq[$year] = ($letterSeq[$year] ?? 0) + 1;
                $instObj = $institutions[$instName];
                $letterNumber = $this->formatLetterNumber($year, $letterSeq[$year], $instConfig[$instName]['code'], $track, $startDate, $cohort['program_tag'] ?? null);
                $letterDate = $startDate->copy()->subDays($this->randInt(10, 28));

                $letter = InternshipLetter::create([
                    'letter_number' => $letterNumber,
                    'type' => $track === 'MAGANGHUB_KEMNAKER' ? 'PENERIMAAN' : 'PENGAJUAN',
                    'institution_id' => $instObj->id,
                    'letter_date' => $letterDate->toDateString(),
                    'file_path' => "private/pdfs/hist-arsip-{$year}.pdf",
                    'notes' => "{$theme} ({$count} Peserta)",
                    'uploaded_at' => $letterDate->copy()->addDays(2)->setTime(9, 30),
                ]);
                $letter->forceFill([
                    'created_at' => $letterDate->copy()->addDays(2)->setTime(9, 30),
                    'updated_at' => $letterDate->copy()->addDays(2)->setTime(9, 30),
                ])->saveQuietly();

                for ($i = 0; $i < $count; $i++) {
                    $yearSeq[$year] = ($yearSeq[$year] ?? 0) + 1;
                    $seq = $yearSeq[$year];

                    // Untuk Program Pemagangan Nasional, campur asal kampus peserta dalam 1 batch agar realistis
                    $memberInstName = $instName;
                    if ($track === 'MAGANGHUB_KEMNAKER' && isset($cohort['mix_institutions'])) {
                        $memberInstName = $cohort['mix_institutions'][$i % count($cohort['mix_institutions'])];
                    }
                    $cfg = $instConfig[$memberInstName];
                    $memberInst = $institutions[$memberInstName];

                    $gender = ($this->randInt(0, 99) < 52) ? 'P' : 'L';
                    $name = $this->generateUniqueName($gender);
                    $email = $this->generateUniqueEmail($name, $year, $cfg['domain']);

                    $isSmk = $memberInst->type === 'SMK';
                    $ageAtStart = $isSmk ? $this->randInt(16, 17) : $this->randInt(20, 22);
                    $birthYear = $year - $ageAtStart;
                    $birthDate = Carbon::create($birthYear, $this->randInt(1, 12), $this->randInt(1, 28));

                    $nim = $this->generateUniqueNim($memberInst->type, $cfg['code'], $birthYear, $year);
                    $phone = $this->generateUniquePhone();
                    $majorName = $this->pick($cfg['majors']);
                    $majorObj = $majors[$majorName];

                    // Distribusi ke 6 fungsi pembimbing BPS yang cocok dengan prodi/tema cohort
                    $division = $this->pickDivisionForMajor($majorObj->category, $prefDivs, $i);
                    $mentor = $mentors[$division];

                    // Pilih pasfoto formal:
                    // - Peserta AKTIF: 100% wajah unik (tidak pernah kembar di tab Aktif!)
                    // - Alumni: sesuai gender & warna latar pasfoto Indonesia (tahun lahir ganjil = merah, genap = biru)
                    if ($status === 'ACTIVE') {
                        if ($gender === 'L') {
                            $photoPath = $allMalePhotos[$activeMaleIdx % count($allMalePhotos)];
                            $activeMaleIdx++;
                        } else {
                            $photoPath = $allFemalePhotos[$activeFemaleIdx % count($allFemalePhotos)];
                            $activeFemaleIdx++;
                        }
                    } else {
                        $bg = ($birthYear % 2 === 1) ? 'red' : 'blue';
                        $pool = $photos[$gender][$bg];
                        $idx = $alumniPhotoCursor[$gender][$bg]++;
                        $photoPath = $pool[$idx % count($pool)];
                    }

                    $supList = self::SUPERVISORS[$memberInstName] ?? [['Dr. Pembimbing Akademik', '0812-5100-0000']];
                    [$supName, $supContact] = $supList[$i % count($supList)];

                    $parentPrefix = ($i % 2 === 0) ? 'H. ' : 'Hj. ';
                    $parentRel = ($i % 2 === 0) ? '(Ayah)' : '(Ibu)';
                    $parentName = $parentPrefix . $this->pick($i % 2 === 0 ? self::MALE_LAST : self::FEMALE_LAST) . ' ' . $parentRel;

                    $submittedAt = $startDate->copy()->subDays($this->randInt(1, 5))->setTime($this->randInt(8, 15), $this->randInt(0, 59));
                    $completedAt = $endDate->copy()->setTime($this->randInt(10, 16), $this->randInt(0, 59));

                    $user = User::create([
                        'name' => $name,
                        'email' => $email,
                        'password' => $password,
                        'role' => 'INTERN',
                        'sso_id' => sprintf('HIST-%d-%03d', $year, $seq),
                        'photo_path' => $photoPath,
                        'phone' => $phone,
                        'is_active' => true,
                    ]);
                    $user->forceFill(['created_at' => $submittedAt, 'updated_at' => $submittedAt])->saveQuietly();

                    $hasProject = $track !== 'MAGANGHUB_KEMNAKER';
                    $projSpec = $hasProject ? $this->buildProjectSpec($division, $year, $theme, $seq) : null;

                    $projectApprovedAt = null;
                    if ($hasProject && $status === 'COMPLETED') {
                        $projectApprovedAt = $endDate->copy()->subDays($this->randInt(1, 4))->setTime(14, 15);
                    }

                    $intern = InternProfile::create([
                        'user_id' => $user->id,
                        'nim_nisn' => $nim,
                        'institution_id' => $memberInst->id,
                        'major_id' => $majorObj->id,
                        'mentor_id' => $mentor->id,
                        'admission_track' => $track,
                        'photo_path' => $photoPath,
                        'phone' => $phone,
                        'gender' => $gender,
                        'birth_place' => $this->pick(self::BIRTH_PLACES),
                        'birth_date' => $birthDate->toDateString(),
                        'semester' => $isSmk ? $this->randInt(3, 5) : $this->randInt(5, 7),
                        'address' => $this->pick(self::BANJAR_STREETS),
                        'emergency_contact_name' => $parentName,
                        'emergency_contact_phone' => $this->generateUniquePhone(),
                        'supervisor_name' => $supName,
                        'supervisor_contact' => $supContact,
                        'start_date' => $startDate->toDateString(),
                        'end_date' => $endDate->toDateString(),
                        'duration_days' => $durationDays,
                        'cv_file_path' => 'private/pdfs/hist-cv-peserta.pdf',
                        'has_project' => $hasProject,
                        'project_title' => $projSpec['title'] ?? null,
                        'project_description' => $projSpec['description'] ?? null,
                        'project_url_or_file' => $projSpec['repo_url'] ?? null,
                        'status' => $status,
                        'submitted_at' => $submittedAt,
                        'project_approved_at' => $projectApprovedAt,
                    ]);
                    $intern->forceFill(['created_at' => $submittedAt, 'updated_at' => $status === 'COMPLETED' ? $completedAt : $submittedAt])->saveQuietly();
                    $intern->letters()->sync([$letter->id]);

                    // Proyek Akhir (hanya untuk jalur Magang Mandiri)
                    if ($hasProject && $projSpec) {
                        $projStatus = 'APPROVED';
                        $reviewedBy = $mentor->user_id;
                        $reviewedAt = $projectApprovedAt;
                        $reviewerNote = 'Proyek akhir sesuai kebutuhan fungsi ' . $division . ' BPS Kabupaten Banjar dan dokumentasi lengkap.';

                        if ($status === 'ACTIVE') {
                            // Variasi status proyek peserta aktif: sebagian SUBMITTED, sebagian REVISION, sebagian APPROVED
                            $roll = $i % 3;
                            if ($roll === 0) {
                                $projStatus = 'SUBMITTED';
                                $reviewedBy = null;
                                $reviewedAt = null;
                                $reviewerNote = null;
                            } elseif ($roll === 1) {
                                $projStatus = 'REVISION';
                                $reviewedAt = Carbon::parse('2026-12-04 11:20:00');
                                $reviewerNote = 'Mohon lengkapi dokumentasi panduan pengguna dan uji validasi tabel output.';
                            } else {
                                $projStatus = 'APPROVED';
                                $reviewedAt = Carbon::parse('2026-12-05 15:10:00');
                                $intern->forceFill(['project_approved_at' => $reviewedAt])->saveQuietly();
                            }
                        }

                        $proj = InternProject::create([
                            'intern_id' => $intern->id,
                            'title' => $projSpec['title'],
                            'category' => $projSpec['category'],
                            'description' => $projSpec['description'],
                            'tech_stack' => $projSpec['tech_stack'],
                            'repo_url' => $projSpec['repo_url'],
                            'status' => $projStatus,
                            'reviewer_note' => $reviewerNote,
                            'reviewed_by' => $reviewedBy,
                            'reviewed_at' => $reviewedAt,
                        ]);
                        $projTime = $reviewedAt ?? ($status === 'ACTIVE' ? Carbon::parse('2026-12-02 10:00:00') : $completedAt);
                        $proj->forceFill(['created_at' => $projTime, 'updated_at' => $projTime])->saveQuietly();
                    }

                    // Evaluasi Dua Arah (Blind Review) dengan tren realistis 2016 -> 2026
                    $this->seedReviewsForIntern($intern, $mentor, $year, $status, $division, $endDate, $i);

                    $totalInserted++;
                }
            }

            $this->command?->info("HistoricalDummySeeder selesai: +{$totalInserted} peserta historis unik (2016–2026).");
            $this->command?->info('Total Peserta di DB: ' . InternProfile::count() . ' | Aktif hari ini: ' . InternProfile::activeNow()->count() . ' | Alumni: ' . (InternProfile::count() - InternProfile::activeNow()->count()));
        });
    }

    /**
     * Rombongan magang 10 tahun (2016–2026) mencerminkan kebijakan & siklus nyata BPS Kab. Banjar:
     * - 2016–2020: Era pra-Kampus Merdeka (100% Magang Mandiri; SE2016, SP2020 + pandemi)
     * - 2021–2024: Era MSIB Kampus Merdeka (Batch 1 Ags 2021 s.d. Batch 7 Sep 2024) + Magang Mandiri (termasuk ST2023)
     * - 2025: Masa transisi pasca-MSIB (Jan–Sep Mandiri), lalu MagangHub Kemnaker RI resmi mulai Oktober 2025
     * - 2026: SE2026 & MagangHub Kemnaker penuh (4 STMIK Banjarbaru Ags, 10 STAI PKL SE2026,
     *   2 batch aktif Pemagangan Nasional, total aktif hari ini tepat 17 mahasiswa: 5 bawaan + 12 baru).
     */
    private function buildTenYearCohorts(): array
    {
        $natCampuses = [
            'Universitas Lambung Mangkurat',
            'Politeknik Negeri Banjarmasin',
            'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari',
            'Universitas Muhammadiyah Banjarmasin',
            'Politeknik Negeri Tanah Laut',
            'UIN Antasari Banjarmasin',
            'Universitas Sari Mulia',
        ];

        return [
            // ================= 2016 — Era Mandiri & Sensus Ekonomi 2016 (34 Mandiri) =================
            ['year' => 2016, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-01-18', 'end' => '2016-04-18', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Persiapan Sensus Ekonomi 2016 ULM'],
            ['year' => 2016, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-02-01', 'end' => '2016-05-02', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Data SE2016 POLIBAN'],
            ['year' => 2016, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-05-02', 'end' => '2016-07-29', 'count' => 8, 'status' => 'COMPLETED', 'theme' => 'PKL Pendampingan Sensus Ekonomi 2016 STAI Darussalam', 'divisions' => ['DISTRIBUSI', 'NERACA', 'PRODUKSI', 'UMUM']],
            ['year' => 2016, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-07-18', 'end' => '2016-10-14', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Analisis Usaha Mikro SE2016 UNISKA'],
            ['year' => 2016, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-08-01', 'end' => '2016-11-18', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengembangan Aplikasi Internal STMIK Banjarbaru', 'divisions' => ['IPDS', 'DISTRIBUSI']],
            ['year' => 2016, 'institution' => 'SMK Negeri 1 Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-09-05', 'end' => '2016-12-02', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin Pengarsipan & Entri Data SMKN 1 Martapura'],
            ['year' => 2016, 'institution' => 'UIN Antasari Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2016-09-12', 'end' => '2016-12-09', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Statistik Sosial & Ekonomi UIN Antasari'],

            // ================= 2017 — Era Mandiri (26 Mandiri) =================
            ['year' => 2017, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-01-16', 'end' => '2017-04-14', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Reguler Semester Genap ULM'],
            ['year' => 2017, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-03-06', 'end' => '2017-06-05', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Sistem Informasi & Akuntansi POLIBAN'],
            ['year' => 2017, 'institution' => 'Universitas Achmad Yani Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-05-08', 'end' => '2017-08-04', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Magang Analisis Ekonomi Daerah UVAYA'],
            ['year' => 2017, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-08-07', 'end' => '2017-11-10', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Data & Web STMIK Banjarbaru'],
            ['year' => 2017, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-08-14', 'end' => '2017-11-17', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'PKL Fakultas Ekonomi & FTI UNISKA'],
            ['year' => 2017, 'institution' => 'SMK Negeri 1 Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2017-09-04', 'end' => '2017-12-01', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin RPL & TKJ SMKN 1 Banjarbaru'],

            // ================= 2018 — Era Mandiri (26 Mandiri) =================
            ['year' => 2018, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-01-15', 'end' => '2018-04-20', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Statistika & TI Gelombang I ULM'],
            ['year' => 2018, 'institution' => 'Politeknik Negeri Tanah Laut', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-02-12', 'end' => '2018-05-18', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Teknologi Informasi & Akuntansi POLITALA'],
            ['year' => 2018, 'institution' => 'UIN Antasari Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-04-02', 'end' => '2018-06-29', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Ekonomi Syariah UIN Antasari'],
            ['year' => 2018, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-07-09', 'end' => '2018-10-05', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'PKL Administrasi & Statistik STAI Darussalam'],
            ['year' => 2018, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-08-06', 'end' => '2018-11-09', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Magang Gelombang II FMIPA & Ekonomi ULM'],
            ['year' => 2018, 'institution' => 'SMK Negeri 1 Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2018-09-03', 'end' => '2018-12-07', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin RPL & Perkantoran SMKN 1 Martapura'],

            // ================= 2019 — Era Mandiri (28 Mandiri) =================
            ['year' => 2019, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-01-14', 'end' => '2019-04-12', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Survei POLIBAN'],
            ['year' => 2019, 'institution' => 'Universitas Muhammadiyah Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-02-18', 'end' => '2019-05-17', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Magang Informatika & Manajemen UMBJM'],
            ['year' => 2019, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-05-06', 'end' => '2019-08-09', 'count' => 6, 'status' => 'COMPLETED', 'theme' => 'Magang Persiapan Sensus Penduduk 2020 ULM'],
            ['year' => 2019, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-08-05', 'end' => '2019-11-08', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Sistem Informasi STMIK Banjarbaru'],
            ['year' => 2019, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-08-19', 'end' => '2019-11-22', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'PKL Ekonomi Pembangunan & TI UNISKA'],
            ['year' => 2019, 'institution' => 'SMK Negeri 1 Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2019-09-09', 'end' => '2019-12-06', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin Semester Ganjil SMKN 1 Banjarbaru'],

            // ================= 2020 — Sensus Penduduk 2020 & Pandemi (20 Mandiri) =================
            ['year' => 2020, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2020-01-13', 'end' => '2020-04-10', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Pendukung Sensus Penduduk Online 2020 ULM'],
            ['year' => 2020, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2020-02-03', 'end' => '2020-04-30', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pemetaan Digital SP2020 POLIBAN'],
            ['year' => 2020, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2020-08-10', 'end' => '2020-11-06', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Hybrid Pengolahan Data SP2020 STMIK Banjarbaru'],
            ['year' => 2020, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2020-09-07', 'end' => '2020-11-30', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pendataan Sosial SP2020 STAI Darussalam'],
            ['year' => 2020, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2020-09-14', 'end' => '2020-12-11', 'count' => 3, 'status' => 'COMPLETED', 'theme' => 'PKL Adaptasi New Normal UNISKA'],

            // ================= 2021 — Awal Era MSIB Kampus Merdeka (18 Mandiri + 12 MSIB Batch 1 = 30) =================
            ['year' => 2021, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2021-01-18', 'end' => '2021-04-16', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Analisis Susenas & Sakernas ULM'],
            ['year' => 2021, 'institution' => 'Universitas Sari Mulia', 'track' => 'KAMPUS_MANDIRI', 'start' => '2021-03-08', 'end' => '2021-06-04', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Sistem Informasi & Data UNISM'],
            ['year' => 2021, 'institution' => 'UIN Antasari Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2021-08-02', 'end' => '2021-10-29', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Statistik Ekonomi & Sosial UIN Antasari'],
            ['year' => 2021, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B1', 'start' => '2021-08-23', 'end' => '2021-12-24', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 1 Tahun 2021', 'mix_institutions' => $natCampuses],
            ['year' => 2021, 'institution' => 'SMK Negeri 1 Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2021-09-06', 'end' => '2021-12-03', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Prakerin RPL & Tata Usaha SMKN 1 Martapura'],

            // ================= 2022 — Era MSIB Batch 2 & 3 (16 Mandiri + 24 MSIB = 40) =================
            ['year' => 2022, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2022-01-17', 'end' => '2022-04-22', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Rekayasa Sistem Data POLIBAN'],
            ['year' => 2022, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B2', 'start' => '2022-02-14', 'end' => '2022-06-30', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 2 Tahun 2022', 'mix_institutions' => $natCampuses],
            ['year' => 2022, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2022-08-01', 'end' => '2022-11-04', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Data Regsosek STMIK Banjarbaru'],
            ['year' => 2022, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B3', 'start' => '2022-08-18', 'end' => '2022-12-30', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 3 (Dukungan Regsosek) Tahun 2022', 'mix_institutions' => $natCampuses],
            ['year' => 2022, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2022-08-15', 'end' => '2022-11-18', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Dukungan Regsosek 2022 UNISKA'],
            ['year' => 2022, 'institution' => 'SMK Negeri 1 Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2022-09-05', 'end' => '2022-12-09', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin Pengarsipan Digital SMKN 1 Banjarbaru'],

            // ================= 2023 — Sensus Pertanian 2023 + MSIB Batch 4 & 5 (20 Mandiri + 26 MSIB = 46) =================
            ['year' => 2023, 'institution' => 'Politeknik Negeri Tanah Laut', 'track' => 'KAMPUS_MANDIRI', 'start' => '2023-01-16', 'end' => '2023-04-21', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Data Pertanian ST2023 POLITALA'],
            ['year' => 2023, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B4', 'start' => '2023-02-16', 'end' => '2023-06-30', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 4 (Persiapan ST2023) Tahun 2023', 'mix_institutions' => $natCampuses],
            ['year' => 2023, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2023-05-15', 'end' => '2023-08-18', 'count' => 8, 'status' => 'COMPLETED', 'theme' => 'PKL Sensus Pertanian 2023 STAI Darussalam', 'divisions' => ['PRODUKSI', 'SOSIAL', 'DISTRIBUSI', 'UMUM']],
            ['year' => 2023, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2023-08-07', 'end' => '2023-11-10', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Aplikasi Validasi ST2023 STMIK Banjarbaru'],
            ['year' => 2023, 'institution' => 'Universitas Muhammadiyah Banjarmasin', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B5', 'start' => '2023-08-14', 'end' => '2023-12-29', 'count' => 14, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 5 (Pengolahan ST2023) Tahun 2023', 'mix_institutions' => $natCampuses],
            ['year' => 2023, 'institution' => 'SMK Negeri 1 Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2023-09-11', 'end' => '2023-12-08', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Prakerin RPL & Administrasi SMKN 1 Martapura'],

            // ================= 2024 — Era MSIB Batch 6 & 7 (16 Mandiri + 24 MSIB = 40) =================
            ['year' => 2024, 'institution' => 'Universitas Achmad Yani Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2024-01-15', 'end' => '2024-04-19', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Magang PDRB & Ekonomi Daerah UVAYA'],
            ['year' => 2024, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B6', 'start' => '2024-02-16', 'end' => '2024-06-30', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 6 Tahun 2024', 'mix_institutions' => $natCampuses],
            ['year' => 2024, 'institution' => 'UIN Antasari Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2024-07-08', 'end' => '2024-10-04', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Statistik Kesejahteraan Rakyat UIN Antasari'],
            ['year' => 2024, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2024-08-05', 'end' => '2024-11-08', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengembangan Sistem Web STMIK Banjarbaru'],
            ['year' => 2024, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MSIB-B7', 'start' => '2024-09-09', 'end' => '2024-12-31', 'count' => 12, 'status' => 'COMPLETED', 'theme' => 'Penempatan MSIB Kampus Merdeka Batch 7 Tahun 2024', 'mix_institutions' => $natCampuses],
            ['year' => 2024, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2024-09-02', 'end' => '2024-12-06', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Semester Ganjil UNISKA'],

            // ================= 2025 — Transisi Pasca-MSIB -> MagangHub Kemnaker Resmi Mulai Oktober 2025 (22 Mandiri + 14 MagangHub = 36) =================
            ['year' => 2025, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2025-01-13', 'end' => '2025-04-18', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'Magang Mandiri Gelombang I ULM 2025'],
            ['year' => 2025, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2025-02-17', 'end' => '2025-05-23', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Pengolahan Data POLIBAN 2025'],
            ['year' => 2025, 'institution' => 'Universitas Muhammadiyah Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2025-05-05', 'end' => '2025-08-01', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Sistem Informasi & Manajemen UMBJM'],
            ['year' => 2025, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2025-08-04', 'end' => '2025-11-07', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'PKL Persiapan Infrastruktur SE2026 STMIK Banjarbaru'],
            ['year' => 2025, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2025-08-11', 'end' => '2025-11-14', 'count' => 5, 'status' => 'COMPLETED', 'theme' => 'PKL Ekonomi Syariah & Pendataan Usaha STAI Darussalam'],
            // MagangHub Kemnaker RI perdana: resmi dimulai Oktober 2025
            ['year' => 2025, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MAGANGHUB', 'start' => '2025-10-13', 'end' => '2026-04-13', 'count' => 14, 'status' => 'COMPLETED', 'theme' => 'Penempatan MagangHub Kemnaker RI Angkatan Perdana (Oktober 2025)', 'mix_institutions' => $natCampuses],

            // ================= 2026 — Sensus Ekonomi 2026 & MagangHub Kemnaker Penuh (44 tambahan + 6 bawaan = 50; 17 AKTIF hari ini) =================
            // Alumni awal 2026 (Jan–Jul 2026): 13 Mandiri
            ['year' => 2026, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-01-12', 'end' => '2026-04-17', 'count' => 4, 'status' => 'COMPLETED', 'theme' => 'Magang Mandiri Gelombang I ULM 2026'],
            ['year' => 2026, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-02-09', 'end' => '2026-05-15', 'count' => 3, 'status' => 'COMPLETED', 'theme' => 'PKL Persiapan Data SE2026 POLIBAN'],
            ['year' => 2026, 'institution' => 'Universitas Islam Kalimantan Muhammad Arsyad Al Banjari', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-03-09', 'end' => '2026-06-12', 'count' => 3, 'status' => 'COMPLETED', 'theme' => 'PKL Semester Genap UNISKA 2026'],
            ['year' => 2026, 'institution' => 'SMK Negeri 1 Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-01-19', 'end' => '2026-04-24', 'count' => 3, 'status' => 'COMPLETED', 'theme' => 'Prakerin RPL SMKN 1 Banjarbaru 2026'],

            // MagangHub Kemnaker Batch 1 · 2026 (bergabung dengan Rizky di DatabaseSeeder: 1 + 9 = 10 alumni)
            ['year' => 2026, 'institution' => 'Politeknik Negeri Banjarmasin', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MAGANGHUB', 'start' => '2026-07-01', 'end' => '2026-10-01', 'count' => 9, 'status' => 'COMPLETED', 'theme' => 'Penempatan MagangHub Kemnaker RI Batch 1 Tahun 2026', 'mix_institutions' => $natCampuses],

            // 10 Mahasiswa STAI Darussalam Martapura — PKL Sensus Ekonomi 2026 (Agustus–Oktober 2026, Alumni)
            ['year' => 2026, 'institution' => 'STAI Darussalam Martapura', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-08-03', 'end' => '2026-10-30', 'count' => 10, 'status' => 'COMPLETED', 'theme' => 'PKL Pendampingan Sensus Ekonomi 2026 (SE2026) STAI Darussalam Martapura', 'divisions' => ['DISTRIBUSI', 'NERACA', 'PRODUKSI', 'SOSIAL', 'UMUM', 'IPDS']],

            // ---- PESERTA AKTIF HARI INI (2026-12-08): 12 baru + 5 bawaan = TEPAT 17 MAHASISWA (8 Mandiri + 9 Nasional) ----
            // 4 Mahasiswa STMIK Banjarbaru (masuk awal Agustus 2026, aktif s.d. 18 Des 2026)
            ['year' => 2026, 'institution' => 'STMIK Banjarbaru', 'track' => 'KAMPUS_MANDIRI', 'start' => '2026-08-03', 'end' => '2026-12-18', 'count' => 4, 'status' => 'ACTIVE', 'theme' => 'PKL Pengembangan Sistem & Pengolahan Data STMIK Banjarbaru', 'divisions' => ['IPDS', 'DISTRIBUSI', 'PRODUKSI', 'UMUM']],

            // MagangHub Kemnaker Batch 2 · 2026 (bergabung dengan Nadia: 1 + 4 = 5 aktif)
            ['year' => 2026, 'institution' => 'Universitas Lambung Mangkurat', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MAGANGHUB', 'start' => '2026-09-15', 'end' => '2026-12-15', 'count' => 4, 'status' => 'ACTIVE', 'theme' => 'Penempatan MagangHub Kemnaker RI Batch 2 Tahun 2026', 'mix_institutions' => $natCampuses, 'divisions' => ['SOSIAL', 'PRODUKSI', 'DISTRIBUSI', 'NERACA']],

            // MagangHub Kemnaker Batch 3 · 2026 (batch aktif ke-2 yang sedang berjalan hari ini: 4 aktif)
            ['year' => 2026, 'institution' => 'Politeknik Negeri Tanah Laut', 'track' => 'MAGANGHUB_KEMNAKER', 'program_tag' => 'MAGANGHUB', 'start' => '2026-11-02', 'end' => '2027-02-02', 'count' => 4, 'status' => 'ACTIVE', 'theme' => 'Penempatan MagangHub Kemnaker RI Batch 3 Tahun 2026', 'mix_institutions' => $natCampuses, 'divisions' => ['IPDS', 'DISTRIBUSI', 'NERACA', 'UMUM']],
        ];
    }

    private function generateUniqueName(string $gender): string
    {
        $firsts = $gender === 'L' ? self::MALE_FIRST : self::FEMALE_FIRST;
        $lasts = $gender === 'L' ? self::MALE_LAST : self::FEMALE_LAST;

        for ($attempt = 0; $attempt < 500; $attempt++) {
            $first = $this->pick($firsts);
            $last = $this->pick($lasts);
            if ($first === $last) {
                continue;
            }
            $useMiddle = ($attempt > 60) || ($this->randInt(0, 99) < 35);
            if ($useMiddle) {
                $mid = $this->pick($firsts);
                if ($mid === $first || $mid === $last || $mid === 'M.') {
                    continue;
                }
                $full = "{$first} {$mid} {$last}";
            } else {
                $full = "{$first} {$last}";
            }

            $key = mb_strtolower($full);
            if (! isset($this->usedNames[$key])) {
                $this->usedNames[$key] = true;
                return $full;
            }
        }

        // Fallback tidak mungkin tercapai dengan 55x50x55 kombinasi
        $fallback = ($gender === 'L' ? 'Ahmad Peserta ' : 'Siti Peserta ') . count($this->usedNames);
        $this->usedNames[mb_strtolower($fallback)] = true;
        return $fallback;
    }

    private function generateUniqueEmail(string $name, int $year, string $domain): string
    {
        $parts = array_values(array_filter(explode(' ', Str::lower(preg_replace('/[^a-zA-Z\s]/', '', $name)))));
        $base = count($parts) >= 2 ? ($parts[0] . '.' . $parts[count($parts) - 1]) : ($parts[0] ?? 'peserta');
        $yr = substr((string) $year, -2);
        $candidate = "{$base}.{$yr}@{$domain}";
        $suffix = 2;
        while (isset($this->usedEmails[$candidate])) {
            $candidate = "{$base}.{$yr}{$suffix}@{$domain}";
            $suffix++;
        }
        $this->usedEmails[$candidate] = true;
        return $candidate;
    }

    private function generateUniqueNim(string $instType, string $code, int $birthYear, int $year): string
    {
        $angkatan = substr((string) max(2012, $year - 3), -2);
        for ($try = 0; $try < 100; $try++) {
            $nim = match ($instType) {
                'SMK' => sprintf('00%d%06d', $birthYear % 10, $this->randInt(100000, 999999)),
                'POLITEKNIK' => sprintf('C0%d%s%04d', $this->randInt(1, 5), $angkatan, $this->randInt(100, 9999)),
                'SEKOLAH_TINGGI' => sprintf('%s%02d%06d', $angkatan, $this->randInt(1, 9), $this->randInt(100000, 999999)),
                default => sprintf('%s10%02d%06d', $angkatan, $this->randInt(11, 89), $this->randInt(100000, 999999)),
            };
            if (! isset($this->usedNims[$nim])) {
                $this->usedNims[$nim] = true;
                return $nim;
            }
        }
        $nim = $code . $year . count($this->usedNims);
        $this->usedNims[$nim] = true;
        return $nim;
    }

    private function generateUniquePhone(): string
    {
        $prefixes = ['0812', '0813', '0821', '0822', '0852', '0853', '0878', '0895', '0896'];
        for ($try = 0; $try < 100; $try++) {
            $phone = sprintf('%s-%04d-%04d', $this->pick($prefixes), $this->randInt(1000, 9999), $this->randInt(1000, 9999));
            if (! isset($this->usedPhones[$phone])) {
                $this->usedPhones[$phone] = true;
                return $phone;
            }
        }
        return '0812-5100-' . sprintf('%04d', count($this->usedPhones));
    }

    private function formatLetterNumber(int $year, int $seq, string $code, string $track, Carbon $date, ?string $programTag = null): string
    {
        $romans = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $rm = $romans[$date->month] ?? 'I';
        if ($track === 'MAGANGHUB_KEMNAKER') {
            if ($programTag && str_starts_with($programTag, 'MSIB-')) {
                return sprintf('MSIB-KEMENDIKBUD/6303/%s/%s/%d/%03d', substr($programTag, 5), $rm, $year, $seq * 13 + 100);
            }
            return sprintf('MH-KEMNAKER/6303/%s/%d/%03d', $rm, $year, $seq * 11 + 100);
        }
        return sprintf('B/%03d/%s/PKL/%s/%d', 100 + $seq * 17, $code, $rm, $year);
    }

    private function pickDivisionForMajor(string $majorCategory, array $allowedDivisions, int $index): string
    {
        $preferred = match ($majorCategory) {
            'IT' => ['IPDS', 'DISTRIBUSI', 'PRODUKSI'],
            'STATISTIKA' => ['SOSIAL', 'PRODUKSI', 'NERACA', 'IPDS'],
            'EKONOMI' => ['NERACA', 'DISTRIBUSI', 'PRODUKSI'],
            'ADMINISTRASI' => ['UMUM', 'SOSIAL', 'DISTRIBUSI'],
            default => ['SOSIAL', 'UMUM', 'DISTRIBUSI'],
        };

        $intersect = array_values(array_intersect($preferred, $allowedDivisions));
        $pool = ! empty($intersect) ? $intersect : array_values($allowedDivisions);
        return $pool[$index % count($pool)];
    }

    private function buildProjectSpec(string $division, int $year, string $theme, int $seq): array
    {
        $isCensus = str_contains($theme, 'Sensus');
        $censusTag = match (true) {
            str_contains($theme, 'SE2026') || str_contains($theme, 'Sensus Ekonomi 2026') => 'Sensus Ekonomi 2026',
            str_contains($theme, 'ST2023') || str_contains($theme, 'Sensus Pertanian 2023') => 'Sensus Pertanian 2023',
            str_contains($theme, 'SP2020') || str_contains($theme, 'Sensus Penduduk') => 'Sensus Penduduk 2020',
            str_contains($theme, 'SE2016') || str_contains($theme, 'Sensus Ekonomi 2016') => 'Sensus Ekonomi 2016',
            default => "Kabupaten Banjar {$year}",
        };

        $templates = [
            'IPDS' => [
                ['APLIKASI_WEB', "Sistem Monitoring Progres Pengolahan {$censusTag}", ['Laravel', 'PHP', 'PostgreSQL', 'Bootstrap']],
                ['OTOMASI_SCRIPT', "Skrip Validasi Otomatis Anomali Entri Data {$censusTag}", ['Python', 'Pandas', 'SQL']],
                ['DASHBOARD_BI', "Dashboard Kinerja Pengolahan & Diseminasi Digital {$year}", ['Power BI', 'PostgreSQL', 'JavaScript']],
                ['APLIKASI_WEB', "Portal Direktori Tabel Dinamis Kecamatan Kab. Banjar {$year}", ['PHP', 'MySQL', 'Tailwind CSS']],
            ],
            'SOSIAL' => [
                ['ANALISIS_DATA', "Analisis Tren Kemiskinan & IPM Kabupaten Banjar {$year}", ['R', 'SPSS', 'Excel']],
                ['DASHBOARD_BI', "Visualisasi Indikator Kesejahteraan Rakyat Susenas {$year}", ['Tableau', 'Excel', 'Python']],
                ['DESAIN_INFOGRAFIS', "Seri Infografis Statistik Ketenagakerjaan & Pendidikan {$year}", ['Figma', 'Canva', 'Illustrator']],
                ['KAJIAN_LAPORAN', "Kompilasi Indikator Potensi Desa (Podes) Kab. Banjar {$year}", ['Excel', 'SPSS', 'QGIS']],
            ],
            'PRODUKSI' => [
                ['ANALISIS_DATA', "Rekapitulasi Amatan Kerangka Sampel Area (KSA) Padi {$year}", ['Python', 'QGIS', 'Excel']],
                ['DASHBOARD_BI', "Peta Tematik Sebaran Komoditas Pertanian {$censusTag}", ['QGIS', 'GeoJSON', 'Leaflet']],
                ['KAJIAN_LAPORAN', "Kajian Produktivitas Subsektor Tanaman Pangan & Hortikultura {$year}", ['SPSS', 'Excel', 'R']],
                ['OTOMASI_SCRIPT', "Otomatisasi Tabulasi Survei Ubinan & Peternakan {$year}", ['Python', 'VBA Excel']],
            ],
            'DISTRIBUSI' => [
                ['ANALISIS_DATA', "Pemantauan Fluktuasi Harga & Indeks Harga Konsumen {$year}", ['Excel', 'SPSS', 'Python']],
                ['KAJIAN_LAPORAN', "Pemetaan Sentra Usaha Perdagangan & Jasa {$censusTag}", ['Excel', 'QGIS', 'SPSS']],
                ['DASHBOARD_BI', "Dashboard Monitoring Survei Harga Produsen & Perdagangan {$year}", ['Looker Studio', 'Google Sheets', 'SQL']],
                ['DESAIN_INFOGRAFIS', "Publikasi Infografis Inflasi & Pariwisata Kab. Banjar {$year}", ['Canva', 'Figma', 'Excel']],
            ],
            'NERACA' => [
                ['ANALISIS_DATA', "Kompilasi Data Sekunder PDRB Menurut Lapangan Usaha {$year}", ['Excel', 'EViews', 'SPSS']],
                ['KAJIAN_LAPORAN', "Kajian Struktur Pertumbuhan Ekonomi Sektoral {$censusTag}", ['EViews', 'Excel', 'R']],
                ['DASHBOARD_BI', "Visualisasi Kontribusi Sektor Usaha terhadap PDRB {$year}", ['Power BI', 'Excel', 'DAX']],
                ['OTOMASI_SCRIPT', "Template Rekonsiliasi Neraca Pengeluaran Triwulanan {$year}", ['Excel', 'VBA', 'Python']],
            ],
            'UMUM' => [
                ['KAJIAN_LAPORAN', "Digitalisasi & Indeksasi Arsip Surat Masuk-Keluar BPS {$year}", ['Excel', 'Google Workspace', 'PDF']],
                ['DESAIN_INFOGRAFIS', "Media Informasi Standar Pelayanan Statistik Terpadu (PST) {$year}", ['Figma', 'Canva', 'Illustrator']],
                ['APLIKASI_WEB', "Buku Tamu & Rekapitulasi Layanan Konsultasi Data PST {$year}", ['PHP', 'MySQL', 'CSS']],
                ['KAJIAN_LAPORAN', "Evaluasi Survei Kepuasan Masyarakat Layanan PST {$year}", ['SPSS', 'Excel', 'Forms']],
            ],
        ];

        $set = $templates[$division] ?? $templates['UMUM'];
        [$category, $baseTitle, $stack] = $set[$seq % count($set)];
        $suffix = $isCensus ? '' : " (#{$seq})";
        $title = $baseTitle . $suffix;

        return [
            'title' => $title,
            'category' => $category,
            'description' => "Output magang pada Fungsi {$division} BPS Kabupaten Banjar terkait {$theme}, mencakup pengolahan data, verifikasi kualitas, dan penyusunan ringkasan siap pakai.",
            'tech_stack' => $stack,
            'repo_url' => in_array($category, ['APLIKASI_WEB', 'OTOMASI_SCRIPT', 'DASHBOARD_BI'], true)
                ? sprintf('https://github.com/bps-banjar/arsip-%d-%s-%03d', $year, strtolower($division), $seq)
                : null,
        ];
    }

    private function seedReviewsForIntern(
        InternProfile $intern,
        MentorProfile $mentor,
        int $year,
        string $status,
        string $division,
        Carbon $endDate,
        int $index
    ): void {
        // Peserta aktif: hanya sebagian sudah mengisi evaluasi (termasuk kasus 1 arah / Blind Review terkunci)
        if ($status === 'ACTIVE') {
            $mode = $index % 3; // 0 = belum review, 1 = hanya intern (blind lock), 2 = keduanya (terbuka)
            if ($mode === 0) {
                return;
            }
            $reviewAt = Carbon::parse('2026-12-06 10:15:00')->subHours($index * 5);
            $this->createReviewPair($intern, $mentor, $year, $division, $reviewAt, $mode === 2);
            return;
        }

        // Alumni (2016–2026): 92% memiliki evaluasi dua arah lengkap, 8% tanpa review (realistis arsip lama)
        if ($year <= 2018 && $this->randInt(1, 100) <= 14) {
            return;
        }
        if ($year > 2018 && $this->randInt(1, 100) <= 6) {
            return;
        }

        $reviewAt = $endDate->copy()->subDays($this->randInt(0, 3))->setTime($this->randInt(9, 16), $this->randInt(0, 59));
        $this->createReviewPair($intern, $mentor, $year, $division, $reviewAt, true);
    }

    private function createReviewPair(
        InternProfile $intern,
        MentorProfile $mentor,
        int $year,
        string $division,
        Carbon $timestamp,
        bool $includeMentorReview
    ): void {
        // Tren kualitas layanan membaik bertahap 2016 (~7.7) -> 2026 (~8.9), dengan variasi realistis 6–10
        $yearBoost = ($year - 2016) * 0.11;
        $baseInternToMentor = (int) round(min(10, max(6, 7.6 + $yearBoost + ($this->randInt(-16, 14) / 10))));
        $baseMentorToIntern = (int) round(min(10, max(6, 7.8 + $yearBoost + ($this->randInt(-15, 14) / 10))));

        $sentimentOf = fn (int $score): string => $score >= 8 ? 'POSITIVE' : ($score === 7 ? 'NEUTRAL' : 'NEGATIVE');

        $i2mComments = [
            'POSITIVE' => [
                "Pembimbing di Fungsi {$division} sangat komunikatif, alur pekerjaan BPS dijelaskan runtut dari awal hingga akhir periode.",
                "Suasana kerja di BPS Kabupaten Banjar kondusif, pembimbing rutin memberi masukan teknis dan ruang eksplorasi data.",
                "Arahan pembimbing sangat terstruktur sehingga kami cepat memahami standar statistik resmi dan disiplin kerja kantor.",
                "Pengalaman layanan pemagangan sangat memuaskan, fasilitas ruang kerja baik dan diskusi progres berjalan lancar.",
            ],
            'NEUTRAL' => [
                "Bimbingan materi statistik di Fungsi {$division} cukup baik, namun jadwal konsultasi kadang padat saat periode survei lapangan.",
                "Secara umum pengalaman magang bermanfaat, hanya saja jaringan internet ruangan sempat melambat saat pengolahan massal.",
                "Arahan tugas jelas, tetapi di minggu awal perlu adaptasi mandiri karena tim pembimbing sedang dinas luar.",
            ],
            'NEGATIVE' => [
                "Pembagian tugas di awal periode kurang terjadwal dan ruang kerja terasa cukup padat saat rombongan sensus datang bersamaan.",
                "Koordinasi jadwal bimbingan perlu diperbaiki karena beberapa kali revisi laporan menunggu konfirmasi cukup lama.",
            ],
        ];

        $m2iComments = [
            'POSITIVE' => [
                "Peserta disiplin, cepat memahami alur pengolahan data Fungsi {$division}, dan proaktif menyelesaikan target mingguan.",
                "Ketelitian verifikasi data sangat baik, mampu bekerja sama dalam tim serta menyajikan laporan akhir secara rapi.",
                "Inisiatif tinggi, komunikasi sopan, dan kontribusinya sangat membantu percepatan rekapitulasi kegiatan kantor.",
                "Menunjukkan etos kerja profesional, tepat waktu, serta responsif menerima catatan perbaikan dari pembimbing.",
            ],
            'NEUTRAL' => [
                "Cukup kooperatif dalam menjalankan tugas harian Fungsi {$division}, namun ketelitian pengecekan ulang tabel masih perlu ditingkatkan.",
                "Kehadiran dan sikap baik, hanya perlu lebih percaya diri saat mempresentasikan hasil pengolahan data.",
            ],
            'NEGATIVE' => [
                "Ketepatan waktu pengumpulan progres mingguan perlu diperbaiki dan masih sering memerlukan pendampingan berulang untuk tugas dasar.",
                "Komunikasi kendala di lapangan kurang cepat disampaikan sehingga beberapa berkas sempat tertunda.",
            ],
        ];

        $i2mSent = $sentimentOf($baseInternToMentor);
        $clamp = fn (int $v) => max(5, min(10, $v));

        $r1 = Review::create([
            'intern_id' => $intern->id,
            'mentor_id' => $mentor->id,
            'direction' => 'INTERN_TO_MENTOR',
            'score_overall' => $baseInternToMentor,
            'rubric_scores' => [
                'bimbingan' => $clamp($baseInternToMentor + $this->randInt(-1, 1)),
                'arahan' => $clamp($baseInternToMentor + $this->randInt(-1, 1)),
                'fasilitas' => $clamp($baseInternToMentor + $this->randInt(-1, 0)),
            ],
            'comment_text' => $this->pick($i2mComments[$i2mSent]),
            'ai_sentiment' => $i2mSent,
            'ai_keywords' => match ($i2mSent) {
                'POSITIVE' => ['pembimbing komunikatif', "fungsi {$division}", 'arahan terstruktur'],
                'NEUTRAL' => ['jadwal survei padat', 'adaptasi minggu awal', 'cukup bermanfaat'],
                default => ['jadwal bimbingan padat', 'ruang kerja padat', 'perlu koordinasi'],
            },
        ]);
        $r1->forceFill(['created_at' => $timestamp, 'updated_at' => $timestamp])->saveQuietly();

        if (! $includeMentorReview) {
            return;
        }

        $m2iSent = $sentimentOf($baseMentorToIntern);
        $r2 = Review::create([
            'intern_id' => $intern->id,
            'mentor_id' => $mentor->id,
            'direction' => 'MENTOR_TO_INTERN',
            'score_overall' => $baseMentorToIntern,
            'rubric_scores' => [
                'disiplin' => $clamp($baseMentorToIntern + $this->randInt(-1, 1)),
                'komunikasi' => $clamp($baseMentorToIntern + $this->randInt(-1, 1)),
                'kualitas_proyek' => $clamp($baseMentorToIntern + $this->randInt(-1, 1)),
            ],
            'comment_text' => $this->pick($m2iComments[$m2iSent]),
            'ai_sentiment' => $m2iSent,
            'ai_keywords' => match ($m2iSent) {
                'POSITIVE' => ['disiplin tinggi', 'olah data teliti', 'kontribusi baik'],
                'NEUTRAL' => ['kooperatif', 'perlu ketelitian ulang', 'sikap baik'],
                default => ['ketepatan waktu kurang', 'perlu pendampingan', 'komunikasi progres'],
            },
        ]);
        $r2Time = $timestamp->copy()->addMinutes($this->randInt(15, 180));
        $r2->forceFill(['created_at' => $r2Time, 'updated_at' => $r2Time])->saveQuietly();
    }
}
