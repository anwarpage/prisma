<?php

namespace Database\Seeders;

use App\Models\DailyLogbook;
use App\Models\InternProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RealisticLogbookSeeder extends Seeder
{
    public function run(): void
    {
        $today = today()->startOfDay();
        $fallbackReviewerId = User::whereIn('role', [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_MENTOR])
            ->orderBy('id')
            ->value('id');

        $interns = InternProfile::query()
            ->with(['user:id,name', 'mentor:id,user_id,division_id,bps_division', 'mentor.division:id,name'])
            ->whereNotNull('start_date')
            ->orderBy('id')
            ->get();

        $pools = $this->divisionTaskPools();
        $izinPool = [
            ['Izin bimbingan tugas akhir di kampus', 'Mengikuti sesi konsultasi BAB III bersama dosen pembimbing akademik di kampus dan telah berkoordinasi dengan pembimbing BPS.'],
            ['Izin mengurus administrasi akademik', 'Melakukan pengurusan KRS dan penandatanganan dokumen magang di bagian akademik fakultas.'],
            ['Izin keperluan keluarga mendesak', 'Menghadiri keperluan keluarga di Martapura dengan pemberitahuan terlebih dahulu kepada pembimbing fungsi.'],
            ['Izin mengikuti seminar proposal kampus', 'Menghadiri jadwal seminar akademik wajib semester berjalan sesuai surat pemberitahuan program studi.'],
        ];
        $sakitPool = [
            ['Sakit demam dan istirahat di rumah', 'Mengalami demam dan flu ringan sejak pagi sehingga beristirahat di rumah atas saran keluarga serta sudah menginformasikan pembimbing.'],
            ['Sakit maag dan kontrol ke klinik', 'Menjalani pemeriksaan rawat jalan di klinik kesehatan karena gangguan pencernaan dan disarankan istirahat satu hari.'],
            ['Sakit radang tenggorokan', 'Kondisi badan kurang fit akibat radang tenggorokan dan batuk sehingga tidak dapat hadir ke kantor hari ini.'],
        ];
        $lateReasons = [
            'Mengikuti kegiatan pendampingan lapangan hingga sore dan terkendala akses internet saat hendak mengisi catatan harian.',
            'Lupa mengirimkan catatan pada hari pelaksanaan karena fokus menyelesaikan kompilasi tabel permintaan mendadak menjelang jam pulang.',
            'Sempat menyusun catatan di dokumen lokal saat listrik/jaringan kantor gangguan dan baru sempat diunggah ke PRISMA hari ini.',
            'Berada di luar jangkauan jaringan stabil saat membantu verifikasi dokumen lapangan di wilayah kecamatan sehingga pengisian dilakukan susulan.',
        ];
        $revisionNotes = [
            'Mohon rincikan jumlah dokumen atau output konkret yang diselesaikan pada kolom luaran.',
            'Tambahkan penjelasan singkat mengenai kendala validasi data yang ditemukan agar mudah ditelusuri pada rekap bulanan.',
            'Uraian kegiatan masih terlalu singkat; harap jabarkan tahapan pengerjaan yang dilakukan hari ini.',
        ];
        $approvalNotes = [
            'Catatan lengkap dan sesuai target kerja pekan ini.',
            'Bagus, dokumentasi progres sudah rapi dan terstruktur.',
            'Terima kasih, lanjutkan pada tahapan validasi berikutnya.',
            null,
            null,
            null,
            null,
        ];
        $workHours = [
            ['08:00', '16:00'],
            ['08:00', '16:00'],
            ['08:00', '16:00'],
            ['08:00', '16:00'],
            ['07:50', '16:00'],
            ['08:00', '16:15'],
            ['07:55', '16:05'],
            ['08:05', '16:30'],
            ['08:00', '15:45'],
        ];

        // Map tanggal yang sudah terisi agar idempotent (insertOrIgnore)
        $existingKeys = DB::table('daily_logbooks')
            ->select(['intern_id', 'log_date'])
            ->get()
            ->mapWithKeys(fn ($row) => [$row->intern_id.'|'.substr((string) $row->log_date, 0, 10) => true]);

        // Ambil daftar peserta aktif untuk variasi skenario real-world (belum isi hari ini, revisi, susulan 3A, dll.)
        $activeIds = $interns->filter(fn (InternProfile $i) => $i->is_current)->pluck('id')->values()->all();
        $skipTodayIds = array_slice($activeIds, 2, 3); // 3 peserta aktif sengaja belum isi hari ini agar view "Belum Mengisi" realistis

        $batch = [];
        $insertedTotal = 0;

        foreach ($interns as $intern) {
            $start = $intern->start_date?->copy()->startOfDay();
            if (! $start || $start->gt($today)) {
                continue;
            }
            $endCap = $intern->end_date
                ? $intern->end_date->copy()->startOfDay()->min($today)
                : $today->copy();

            if ($endCap->lt($start)) {
                continue;
            }

            $divKey = $this->resolveDivisionKey($intern->mentor?->division_name);
            $tasks = $pools[$divKey];
            $fieldTasks = $pools['FIELD'];
            $isActive = $intern->is_current;
            $reviewerId = $intern->mentor?->user_id ?: $fallbackReviewerId;

            // Kumpulkan seluruh hari kerja (Sen–Jum) dalam rentang
            $workdays = [];
            $cursor = $start->copy();
            while ($cursor->lte($endCap)) {
                if (! $cursor->isWeekend()) {
                    $workdays[] = $cursor->copy();
                }
                $cursor->addDay();
            }

            if ($workdays === []) {
                continue;
            }

            $totalWorkdays = count($workdays);
            $skipToday = $isActive && in_array($intern->id, $skipTodayIds, true);
            $seedBase = ($intern->id * 97) + 13;

            foreach ($workdays as $idx => $day) {
                $dateStr = $day->toDateString();
                $dedupKey = $intern->id.'|'.$dateStr;
                if (isset($existingKeys[$dedupKey])) {
                    continue;
                }

                // Sengaja lewati hari ini untuk beberapa peserta aktif (agar "Belum Mengisi" realistis)
                if ($skipToday && $day->equalTo($today)) {
                    continue;
                }

                $h = abs((int) crc32($intern->id.'-'.$dateStr));
                $daysAgo = (int) $day->diffInDays($today, false);

                // Untuk peserta aktif: sengaja sisakan 1–2 hari kerja lampau bolong (Terlewat) di bulan berjalan agar kalender & rekap realistis
                if ($isActive && $day->month === $today->month && $day->year === $today->year && $daysAgo >= 3 && $daysAgo <= 18) {
                    if (($h % 19) === 0) {
                        continue;
                    }
                } elseif (! $isActive && ($h % 37) === 0) {
                    // Alumni: sesekali 1 hari tidak tercatat agar terlihat alami
                    continue;
                }

                // Tentukan status kehadiran
                $roll = $h % 100;
                if ($roll < 83) {
                    $att = 'HADIR';
                } elseif ($roll < 92) {
                    $att = 'DINAS_LUAR';
                } elseif ($roll < 96) {
                    $att = 'IZIN';
                } else {
                    $att = 'SAKIT';
                }

                $checkIn = null;
                $checkOut = null;
                $title = '';
                $desc = '';
                $output = null;

                if ($att === 'HADIR') {
                    [$checkIn, $checkOut] = $workHours[$h % count($workHours)];
                    $task = $tasks[($idx + ($seedBase % count($tasks))) % count($tasks)];
                    $batchNum = (($h % 6) + 1);
                    $qty = 15 + ($h % 45);
                    $title = str_replace(['{n}', '{b}'], [(string) $qty, (string) $batchNum], $task[0]);
                    $desc = str_replace(['{n}', '{b}'], [(string) $qty, (string) $batchNum], $task[1]);
                    $output = str_replace(['{n}', '{b}'], [(string) $qty, (string) $batchNum], $task[2]);
                } elseif ($att === 'DINAS_LUAR') {
                    [$checkIn, $checkOut] = ['08:00', ($h % 2 === 0 ? '16:00' : '16:30')];
                    $ft = $fieldTasks[($idx + $intern->id) % count($fieldTasks)];
                    $title = $ft[0];
                    $desc = $ft[1];
                    $output = $ft[2];
                } elseif ($att === 'IZIN') {
                    $iz = $izinPool[$h % count($izinPool)];
                    $title = $iz[0];
                    $desc = $iz[1];
                    $output = null;
                } else {
                    $sk = $sakitPool[$h % count($sakitPool)];
                    $title = $sk[0];
                    $desc = $sk[1];
                    $output = null;
                }

                // Tentukan status keterlambatan (Susulan & Opsi 3A) + status verifikasi
                $isLate = false;
                $lateDays = 0;
                $lateReason = null;
                $requiresManual = false;
                $approval = 'APPROVED';
                $mentorNote = null;
                $reviewedBy = $reviewerId;
                $createdAt = $day->copy()->setTime(15 + ($h % 3), 10 + ($h % 45));
                $reviewedAt = $day->copy()->addDays(1 + ($h % 2))->setTime(9 + ($h % 6), 15);
                if ($reviewedAt->gt(now())) {
                    $reviewedAt = now()->subHours(2);
                }

                if ($isActive) {
                    if ($daysAgo <= 3) {
                        // 1–3 hari terakhir: mayoritas PENDING menunggu verifikasi pembimbing
                        $approval = 'PENDING';
                        $reviewedBy = null;
                        $reviewedAt = null;

                        // Sesekali susulan dalam grace period (+1/+2 hr)
                        if ($daysAgo === 2 && ($h % 3 === 0)) {
                            $isLate = true;
                            $lateDays = 2;
                            $lateReason = $lateReasons[$h % count($lateReasons)];
                            $createdAt = $today->copy()->setTime(8, 35);
                        }
                    } elseif ($daysAgo >= 4 && $daysAgo <= 6 && ($idx === $totalWorkdays - 4 || ($h % 7 === 0))) {
                        // Skenario Opsi 3A: Pengajuan susulan melewati grace period (H+4/H+5) menunggu tinjau manual!
                        $isLate = true;
                        $lateDays = $daysAgo;
                        $requiresManual = true;
                        $lateReason = $lateReasons[$h % count($lateReasons)];
                        $approval = 'PENDING';
                        $reviewedBy = null;
                        $reviewedAt = null;
                        $createdAt = $today->copy()->setTime(9, 10 + ($h % 40));
                    } elseif ($daysAgo >= 5 && $daysAgo <= 10 && ($h % 9 === 0)) {
                        // Skenario Revisi dari pembimbing (1–2 entri pada peserta aktif)
                        $approval = 'REVISION';
                        $mentorNote = $revisionNotes[$h % count($revisionNotes)];
                    } else {
                        // Entri lebih lama sudah disetujui
                        $approval = 'APPROVED';
                        $mentorNote = $approvalNotes[$h % count($approvalNotes)];
                        if (($h % 17) === 0) {
                            $isLate = true;
                            $lateDays = 1 + ($h % 2);
                            $lateReason = $lateReasons[$h % count($lateReasons)];
                            $createdAt = $day->copy()->addDays($lateDays)->setTime(9, 20);
                        }
                    }
                } else {
                    // Alumni: seluruh logbook sudah berstatus APPROVED
                    $approval = 'APPROVED';
                    $mentorNote = ($h % 11 === 0) ? $approvalNotes[$h % 3] : null;
                    if (($h % 23) === 0) {
                        $isLate = true;
                        $lateDays = 1 + ($h % 2);
                        $createdAt = $day->copy()->addDays($lateDays)->setTime(9, 15);
                    }
                }

                $batch[] = [
                    'intern_id' => $intern->id,
                    'log_date' => $dateStr,
                    'attendance_status' => $att,
                    'check_in_time' => $checkIn,
                    'check_out_time' => $checkOut,
                    'activity_title' => $title,
                    'activity_description' => $desc,
                    'output_result' => $output,
                    'photo_path' => null,
                    'is_late_submission' => $isLate,
                    'late_days' => $lateDays,
                    'late_reason' => $lateReason,
                    'requires_manual_review' => $requiresManual,
                    'approval_status' => $approval,
                    'mentor_note' => $mentorNote,
                    'reviewed_by' => $reviewedBy,
                    'reviewed_at' => $reviewedAt,
                    'created_at' => $createdAt,
                    'updated_at' => $reviewedAt ?? $createdAt,
                ];

                if (count($batch) >= 500) {
                    $insertedTotal += DB::table('daily_logbooks')->insertOrIgnore($batch);
                    $batch = [];
                }
            }
        }

        if ($batch !== []) {
            $insertedTotal += DB::table('daily_logbooks')->insertOrIgnore($batch);
        }

        if ($this->command) {
            $this->command->info("RealisticLogbookSeeder selesai: {$insertedTotal} entri logbook realistis ditambahkan untuk {$interns->count()} peserta.");
        }
    }

    private function resolveDivisionKey(?string $divisionName): string
    {
        $norm = mb_strtolower((string) $divisionName);

        return match (true) {
            str_contains($norm, 'ipds') => 'IPDS',
            str_contains($norm, 'sosial') => 'SOSIAL',
            str_contains($norm, 'produksi') => 'PRODUKSI',
            str_contains($norm, 'distribusi') => 'DISTRIBUSI',
            str_contains($norm, 'neraca') => 'NERACA',
            default => 'UMUM',
        };
    }

    /**
     * @return array<string, list<array{0: string, 1: string, 2: string}>>
     */
    private function divisionTaskPools(): array
    {
        return [
            'IPDS' => [
                ['Pembersihan data mikro survei batch {b}', 'Melakukan pemeriksaan duplikasi record, format tanggal, dan konsistensi kode wilayah desa pada dataset hasil pencacahan menggunakan skrip validasi internal.', '{n} baris data tervalidasi bersih'],
                ['Pengembangan dan pengujian fitur web internal', 'Menyusun komponen antarmuka dan memperbaiki query pelaporan agar waktu muat halaman dashboard statistik lebih cepat dan responsif.', '1 modul antarmuka lulus uji lokal'],
                ['Penyusunan layout infografis publikasi daerah', 'Merancang infografis indikator makro Kabupaten Banjar sesuai panduan warna resmi BPS dan memeriksa akurasi angka bersama tim diseminasi.', '2 halaman infografis siap pratinjau'],
                ['Pemutakhiran peta digital blok sensus QGIS', 'Memverifikasi batas poligon wilayah kerja statistik dan menautkan atribut kode desa terbaru pada proyek QGIS kabupaten.', '{b} wilayah kecamatan terverifikasi'],
                ['Pengecekan backup basis data dan jaringan lokal', 'Membantu tim IPDS memantau kapasitas penyimpanan server internal, memeriksa jadwal backup harian, dan mendokumentasikan log pemeliharaan.', 'Laporan pengecekan harian tersimpan'],
                ['Kompilasi tabel publikasi Banjar Dalam Angka', 'Menyatukan tabel kontribusi dari tiap fungsi ke dalam template publikasi tahunan serta memeriksa konsistensi jumlah total dan satuan.', '{n} tabel publikasi selesai diselaraskan'],
                ['Entri dan validasi kuesioner pada aplikasi FASIH', 'Membantu pengecekan anomali isian kuesioner elektronik yang masuk dari petugas lapangan serta menandai catatan perlu konfirmasi.', '{n} kuesioner selesai diperiksa'],
            ],
            'SOSIAL' => [
                ['Pemeriksaan konsistensi kuesioner Susenas batch {b}', 'Melakukan pengecekan silang antara blok keterangan rumah tangga, pengeluaran pangan, dan pendidikan anggota rumah tangga pada dokumen Susenas.', '{n} dokumen Susenas terverifikasi'],
                ['Kompilasi indikator kemiskinan dan IPM kecamatan', 'Mengolah seri data indikator kesejahteraan rakyat tingkat kecamatan menjadi tabel perbandingan tiga tahun terakhir untuk bahan analisis fungsi Sosial.', '1 set tabel indikator selesai'],
                ['Verifikasi data Sakernas semester berjalan', 'Memeriksa kode lapangan usaha (KBLI) dan status pekerjaan utama responden survei angkatan kerja agar sesuai buku pedoman klasifikasi.', '{n} isian KBLI terkoreksi'],
                ['Rekapitulasi profil Desa Cinta Statistik (Desa Cantik)', 'Menyusun rangkuman data potensi desa, fasilitas pendidikan, dan layanan kesehatan desa binaan BPS Kabupaten Banjar.', 'Draft profil {b} desa selesai'],
                ['Pengecekan kelengkapan dokumen hasil pencacahan', 'Mengelompokkan dokumen survei berdasarkan nomor blok sensus, mencatat dokumen yang belum lengkap, dan melaporkan progres ke pembimbing.', '{n} berkas tertata rapi'],
                ['Penyusunan ringkasan tabel statistik kesejahteraan', 'Membuat grafik perbandingan angka partisipasi sekolah dan akses air minum layak untuk bahan rapat koordinasi internal.', '3 grafik perbandingan selesai'],
            ],
            'PRODUKSI' => [
                ['Pengolahan data Kerangka Sampel Area (KSA) Padi', 'Memeriksa kesesuaian foto fase tumbuh padi per segmen amatan dengan kode isian petugas serta merekap luas panen sementara.', '{n} segmen amatan KSA diperiksa'],
                ['Verifikasi hasil ubinan tanaman pangan batch {b}', 'Mengecek perhitungan bobot gabah kering panen hasil ubinan dan membandingkan kewajaran produktivitas antar kecamatan.', '{n} lembar ubinan tervalidasi'],
                ['Pemutakhiran direktori usaha Industri Mikro Kecil', 'Melakukan pengecekan alamat usaha, jenis komoditas utama, dan jumlah tenaga kerja pada daftar direktori IMK Kabupaten Banjar.', '{n} data usaha terverifikasi'],
                ['Kompilasi data statistik pertanian dan hortikultura', 'Menggabungkan laporan bulanan produksi sayuran, buah-buahan, dan tanaman biofarmaka dari dinas terkait ke format baku BPS.', '1 berkas rekap bulanan selesai'],
                ['Pengecekan daftar sampel survei konstruksi', 'Mengonfirmasi status keaktifan badan usaha konstruksi lokal serta melengkapi kode klasifikasi bidang pekerjaan.', '{n} profil usaha konstruksi tercatat'],
                ['Penyusunan tabel seri produksi peternakan daerah', 'Menyelaraskan satuan dan memeriksa konsistensi angka populasi ternak serta produksi daging antar periode pencatatan.', '4 tabel seri produksi siap tinjau'],
            ],
            'DISTRIBUSI' => [
                ['Validasi data harga konsumen Pasar Batuah', 'Memeriksa perubahan harga komoditas bahan pangan pokok mingguan dan memberi catatan pada komoditas dengan fluktuasi di atas 5%.', '{n} komoditas harga tervalidasi'],
                ['Pengolahan kuesioner survei perdagangan eceran', 'Melakukan pemeriksaan kewajaran omzet dan margin perdagangan pada dokumen survei distribusi komoditas lokal.', '{n} dokumen survei diperiksa'],
                ['Kompilasi data statistik transportasi dan pariwisata', 'Merekap jumlah kunjungan objek wisata, tingkat penghunian kamar hotel, dan arus angkutan bulanan di Kabupaten Banjar.', '1 paket rekap bulanan selesai'],
                ['Penyusunan ringkasan komoditas penyumbang inflasi', 'Menyusun tabel 10 komoditas utama penyumbang andil inflasi dan deflasi untuk bahan rilis Berita Resmi Statistik.', 'Draft ringkasan inflasi selesai'],
                ['Verifikasi direktori pedagang besar dan pasar rakyat', 'Memperbarui daftar kontak responden survei harga produsen dan memverifikasi kategori barang yang diperdagangkan.', '{n} responden tercatat aktif'],
                ['Pemeriksaan kuesioner survei keuangan daerah', 'Menyelaraskan pos realisasi pendapatan dan belanja daerah dari dokumen APBD ke klasifikasi statistik keuangan pemerintah.', '{b} lampiran pos anggaran selesai'],
            ],
            'NERACA' => [
                ['Rekonsiliasi data sektoral PDRB lapangan usaha', 'Membandingkan data pendukung dari dinas sektoral dengan tren historis PDRB Kabupaten Banjar untuk mendeteksi anomali pertumbuhan.', '{b} sektor lapangan usaha direkonsiliasi'],
                ['Pengolahan tabel PDRB menurut pengeluaran', 'Menyusun lembar kerja komponen konsumsi rumah tangga, PMTB, dan konsumsi pemerintah berdasarkan data triwulanan terbaru.', '1 lembar kerja PDRB diperbarui'],
                ['Pemeriksaan konsistensi seri pertumbuhan ekonomi', 'Melakukan pengecekan rumus indeks implisit, pertumbuhan q-to-q, dan y-on-y pada workbook neraca wilayah.', 'Workbook seri 5 tahun terverifikasi'],
                ['Penyusunan draft narasi analisis ekonomi daerah', 'Menulis rangkuman faktor pendorong pertumbuhan sektor pertanian, pertambangan, dan perdagangan untuk bahan publikasi.', '1 draft ringkasan analisis 2 halaman'],
                ['Kompilasi data Nilai Tukar Petani dan harga dasar', 'Menggabungkan indeks harga diterima dan dibayar petani sebagai bahan dukung penghitungan PDRB sektor pertanian.', '{n} baris seri indeks terkompilasi'],
                ['Penyiapan tabel lampiran rilis Berita Resmi Statistik', 'Merapikan format angka, pembulatan dua desimal, dan catatan kaki pada seluruh tabel lampiran sebelum ditinjau pembimbing.', '6 tabel lampiran siap rilis'],
            ],
            'UMUM' => [
                ['Pengarsipan surat masuk dan surat keluar digital', 'Mengelompokkan dokumen surat administrasi bulanan, memberi nomor indeks arsip, dan memperbarui log pencatatan tata usaha.', '{n} dokumen surat terarsip'],
                ['Pendampingan layanan Pelayanan Statistik Terpadu', 'Membantu mencatat buku tamu pengunjung PST, mengarahkan permintaan data publikasi, dan merekap topik data yang paling banyak diminta.', '{n} layanan tamu tercatat'],
                ['Verifikasi kelengkapan administrasi magang dan PKL', 'Memeriksa kelengkapan berkas surat pengantar, daftar hadir bulanan, dan arsip dokumen peserta magang di bagian umum.', '{b} bundel berkas terverifikasi'],
                ['Penyusunan notulensi dan daftar hadir rapat internal', 'Mencatat pokok pembahasan rapat koordinasi fungsi, menyusun daftar tindak lanjut, dan mengarsipkan daftar hadir peserta rapat.', '1 dokumen notulensi rapat selesai'],
                ['Inventarisasi berkas dan dukungan operasional kantor', 'Membantu pengecekan label inventaris ruang kerja serta menata arsip dokumen keuangan dan kepegawaian tahun berjalan.', '{n} item inventaris tercatat'],
                ['Penyiapan dokumen surat keterangan dan korespondensi', 'Menyusun draft surat balasan instansi pendidikan dan melakukan pengecekan penulisan nomor surat serta lampiran.', '{b} draft surat siap paraf'],
            ],
            'FIELD' => [
                ['Pendampingan pencacahan lapangan di Kecamatan Martapura', 'Mendampingi pembimbing dan petugas lapangan melakukan verifikasi alamat responden serta pengecekan titik koordinat sampel survei.', '10 titik sampel terverifikasi lapangan'],
                ['Survei pemantauan harga pasar harian di Martapura', 'Melakukan pencatatan langsung harga eceran komoditas bahan pokok pada pedagang sampel di Pasar Batuah bersama tim Distribusi.', '28 komoditas harga lapangan tercatat'],
                ['Koordinasi pengumpulan data sektoral ke OPD terkait', 'Mengikuti kunjungan koordinasi data statistik sektoral bersama pembimbing ke kantor dinas daerah Kabupaten Banjar.', '1 set data sektoral diterima'],
                ['Pengerjaan tugas terukur WFH dan sinkronisasi daring', 'Menyelesaikan pengolahan tabel analisis dari rumah dengan koordinasi progres bersama pembimbing melalui rapat daring.', '1 berkas pengolahan data terkirim'],
            ],
        ];
    }
}
