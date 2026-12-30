<?php

namespace App\Support;

use App\Models\User;

/**
 * Single Source of Truth untuk seluruh widget, metrik, dan diagram lintas halaman dashboard PRISMA.
 *
 * Menggerakkan secara terpusat:
 * - Default cerdas per peran (Role-Based Smart Defaults)
 * - 3 Preset 1-klik (Ringkas Operasional, Seimbang Bawaan, Analitik Penuh)
 * - Validasi RBAC saat pengguna menyimpan preferensi di AccountController
 * - Query Gating (lazy computation) di DashboardController
 * - Rendering UI kontrol In-Context & bagian Pengaturan → Ringkasan & Grafik
 */
final class DashboardWidgetRegistry
{
    /** @var array<string, array{label: string, icon: string, subtitle: string, roles: list<string>}> */
    public const PAGES = [
        'overview' => [
            'label' => 'Ringkasan',
            'icon' => 'layout-grid',
            'subtitle' => 'Blok angka utama, kalender jadwal, diagram statistik, dan daftar tindak lanjut di halaman utama.',
            'roles' => User::ALL_ROLES,
        ],
        'interns' => [
            'label' => 'Data Peserta',
            'icon' => 'users',
            'subtitle' => 'Panel analitik ringkas di atas daftar peserta magang (rasio gender, jalur masuk, dan tipe institusi).',
            'roles' => User::STAFF_ROLES,
        ],
        'projects' => [
            'label' => 'Proyek Akhir',
            'icon' => 'folder-code',
            'subtitle' => 'Panel analitik portofolio karya peserta (distribusi kategori, kolaborasi tim vs individu, dan tech stack).',
            'roles' => User::STAFF_ROLES,
        ],
        'mentors' => [
            'label' => 'Data Mentor',
            'icon' => 'folder-user',
            'subtitle' => 'Panel pemerataan beban bimbingan antar divisi dan status utilisasi pembimbing BPS.',
            'roles' => User::LEADERSHIP_ROLES,
        ],
        'logbooks' => [
            'label' => 'Logbook Harian',
            'icon' => 'folder-clock',
            'subtitle' => 'Kartu metrik ringkasan, komposisi kehadiran bulanan, dan status verifikasi logbook harian.',
            'roles' => User::ALL_ROLES,
        ],
        'reviews' => [
            'label' => 'Evaluasi Magang',
            'icon' => 'file-check',
            'subtitle' => 'Panel sebaran predikat nilai (SB/B/C/K) dan rata-rata capaian per aspek penilaian.',
            'roles' => User::ALL_ROLES,
        ],
    ];

    /** @var array<string, array{label: string, badge: string, desc: string}> */
    public const PRESETS = [
        'minimal' => [
            'label' => 'Ringkas Operasional',
            'badge' => 'Fokus Kerja',
            'desc' => 'Hanya menampilkan angka inti dan kalender. Panel grafik di seluruh direktori ditutup agar tabel langsung terlihat.',
        ],
        'balanced' => [
            'label' => 'Seimbang (Bawaan)',
            'badge' => 'Rekomendasi',
            'desc' => 'Kurasi bawaan sesuai peran Anda — seimbang antara visibilitas analitik dan kecepatan kerja harian.',
        ],
        'executive' => [
            'label' => 'Analitik Penuh',
            'badge' => 'Eksekutif',
            'desc' => 'Aktifkan seluruh blok Ringkasan serta panel grafik di setiap halaman direktori untuk pemantauan & pelaporan.',
        ],
    ];

    /**
     * Katalog lengkap seluruh widget & diagram.
     *
     * @var array<string, array{
     *     page: string,
     *     label: string,
     *     description: string,
     *     kind: 'panel'|'metric'|'chart'|'operational',
     *     parent?: string,
     *     roles: list<string>,
     *     defaults: array<string, bool>,
     *     minimal?: bool
     * }>
     */
    public const WIDGETS = [
        // =====================================================================
        // 1. HALAMAN RINGKASAN (OVERVIEW)
        // =====================================================================
        'overview.kpis' => [
            'page' => 'overview',
            'label' => 'Kartu Ringkasan Angka (KPI)',
            'description' => 'Empat kartu metrik utama (peserta aktif, total, indeks evaluasi, kuota/bimbingan) atau progres masa magang.',
            'kind' => 'metric',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],
        'overview.calendar' => [
            'page' => 'overview',
            'label' => 'Kalender Jadwal Magang',
            'description' => 'Linimasa visual jadwal peserta aktif dan mendatang beserta informasi pembimbing dan batch.',
            'kind' => 'operational',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],
        'overview.distributions' => [
            'page' => 'overview',
            'label' => 'Sebaran Institusi & Program Studi',
            'description' => 'Dua diagram batang horizontal mandiri lengkap dengan filter periode dan ekspor gambar PNG/JPG.',
            'kind' => 'chart',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
            ],
            'minimal' => false,
        ],
        'overview.demographics' => [
            'page' => 'overview',
            'label' => 'Demografi Gender & Tren Bulanan',
            'description' => 'Diagram rasio gender peserta (Laki-laki vs Perempuan) berdampingan dengan grafik tren peserta aktif 12 bulan terakhir.',
            'kind' => 'chart',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
            ],
            'minimal' => false,
        ],
        'overview.division_load' => [
            'page' => 'overview',
            'label' => 'Sebaran Peserta per Fungsi',
            'description' => 'Proporsi penempatan peserta aktif pada tiap fungsi/pembimbing BPS beserta indikator sisa kuota kantor.',
            'kind' => 'chart',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => false,
                User::ROLE_ADMIN => false,
            ],
            'minimal' => false,
        ],
        'overview.track_and_scores' => [
            'page' => 'overview',
            'label' => 'Komposisi Jalur & Skor Aspek',
            'description' => 'Perbandingan jalur masuk (Mandiri vs Pemagangan Nasional) serta rincian rata-rata skor evaluasi per aspek.',
            'kind' => 'chart',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => false,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
                User::ROLE_INTERN => false,
            ],
            'minimal' => false,
        ],
        'overview.todos' => [
            'page' => 'overview',
            'label' => 'Antrean Tindak Lanjut',
            'description' => 'Daftar prioritas operasional atau tugas magang yang perlu segera diselesaikan.',
            'kind' => 'operational',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => false,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
                User::ROLE_INTERN => false,
            ],
            'minimal' => false,
        ],
        'overview.activities' => [
            'page' => 'overview',
            'label' => 'Feed Aktivitas Ringkas',
            'description' => 'Ringkasan aktivitas terbaru logbook, proyek, evaluasi, dan arsip surat langsung di Ringkasan.',
            'kind' => 'operational',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => false,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
                User::ROLE_INTERN => false,
            ],
            'minimal' => false,
        ],

        // =====================================================================
        // 2. DATA PESERTA MAGANG (INTERNS)
        // =====================================================================
        'interns.analytics' => [
            'page' => 'interns',
            'label' => 'Tampilkan Panel Grafik Peserta',
            'description' => 'Menampilkan strip analitik ringkas di atas tabel peserta (selaras dengan filter aktif).',
            'kind' => 'panel',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
            ],
            'minimal' => false,
        ],
        'interns.gender_ratio' => [
            'page' => 'interns',
            'parent' => 'interns.analytics',
            'label' => 'Diagram Rasio Gender (L / P)',
            'description' => 'Proporsi peserta Laki-laki dan Perempuan (klik segmen untuk menyaring daftar peserta).',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],
        'interns.track_status' => [
            'page' => 'interns',
            'parent' => 'interns.analytics',
            'label' => 'Komposisi Jalur & Status',
            'description' => 'Rasio jalur Magang Mandiri vs Pemagangan Nasional serta perbandingan Aktif dan Alumni.',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],
        'interns.institution_types' => [
            'page' => 'interns',
            'parent' => 'interns.analytics',
            'label' => 'Sebaran Tipe Institusi',
            'description' => 'Distribusi asal peserta menurut kategori lembaga (PTN, PTS, Politeknik, SMK/SMA, dll.).',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],

        // =====================================================================
        // 3. PROYEK AKHIR (PROJECTS)
        // =====================================================================
        'projects.analytics' => [
            'page' => 'projects',
            'label' => 'Tampilkan Panel Grafik Proyek',
            'description' => 'Menampilkan ringkasan portofolio proyek di atas daftar karya peserta.',
            'kind' => 'panel',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
            ],
            'minimal' => false,
        ],
        'projects.category_chart' => [
            'page' => 'projects',
            'parent' => 'projects.analytics',
            'label' => 'Diagram Kategori Proyek',
            'description' => 'Distribusi 7 kategori proyek akhir (klik batang kategori untuk langsung memfilter daftar proyek).',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],
        'projects.collaboration_chart' => [
            'page' => 'projects',
            'parent' => 'projects.analytics',
            'label' => 'Format Kolaborasi (Tim vs Individu)',
            'description' => 'Perbandingan proyek kolaborasi tim dan proyek individu (klik untuk memfilter).',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],
        'projects.tech_stack_chart' => [
            'page' => 'projects',
            'parent' => 'projects.analytics',
            'label' => 'Teknologi / Stack Terpopuler',
            'description' => 'Peringkat teknologi dan perkakas yang paling sering digunakan dalam proyek peserta.',
            'kind' => 'chart',
            'roles' => User::STAFF_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
            ],
            'minimal' => true,
        ],

        // =====================================================================
        // 4. DATA MENTOR (MENTORS)
        // =====================================================================
        'mentors.analytics' => [
            'page' => 'mentors',
            'label' => 'Tampilkan Panel Grafik Pembimbing',
            'description' => 'Menampilkan statistik beban bimbingan per divisi dan utilisasi pembimbing.',
            'kind' => 'panel',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => false,
            ],
            'minimal' => false,
        ],
        'mentors.division_load' => [
            'page' => 'mentors',
            'parent' => 'mentors.analytics',
            'label' => 'Pemerataan Bimbingan per Divisi',
            'description' => 'Jumlah peserta aktif yang dibimbing pada setiap fungsi/divisi BPS.',
            'kind' => 'chart',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
            ],
            'minimal' => true,
        ],
        'mentors.utilization' => [
            'page' => 'mentors',
            'parent' => 'mentors.analytics',
            'label' => 'Status Utilisasi Pembimbing',
            'description' => 'Rasio pembimbing yang sedang aktif membimbing dibanding pembimbing tersedia.',
            'kind' => 'chart',
            'roles' => User::LEADERSHIP_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
            ],
            'minimal' => true,
        ],

        // =====================================================================
        // 5. LOGBOOK HARIAN (LOGBOOKS)
        // =====================================================================
        'logbooks.analytics' => [
            'page' => 'logbooks',
            'label' => 'Tampilkan Panel Analitik Logbook',
            'description' => 'Menampilkan kartu ringkasan angka dan grafik kehadiran serta verifikasi bulan terpilih.',
            'kind' => 'panel',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
                User::ROLE_INTERN => false,
            ],
            'minimal' => false,
        ],
        'logbooks.kpis' => [
            'page' => 'logbooks',
            'parent' => 'logbooks.analytics',
            'label' => 'Kartu Ringkasan Angka (KPI)',
            'description' => 'Empat kartu metrik cepat (Total Catatan, Hadir, Menunggu Verifikasi, Disetujui) yang juga berfungsi sebagai filter klik.',
            'kind' => 'metric',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],
        'logbooks.attendance_chart' => [
            'page' => 'logbooks',
            'parent' => 'logbooks.analytics',
            'label' => 'Komposisi Kehadiran Bulanan',
            'description' => 'Proporsi status Hadir, Dinas Luar / WFH, Izin, dan Sakit pada bulan terpilih.',
            'kind' => 'chart',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],
        'logbooks.approval_chart' => [
            'page' => 'logbooks',
            'parent' => 'logbooks.analytics',
            'label' => 'Status Verifikasi Logbook',
            'description' => 'Progres persetujuan logbook (Disetujui, Menunggu Verifikasi, dan Perlu Revisi).',
            'kind' => 'chart',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],

        // =====================================================================
        // 6. EVALUASI MAGANG (REVIEWS)
        // =====================================================================
        'reviews.analytics' => [
            'page' => 'reviews',
            'label' => 'Tampilkan Panel Grafik Evaluasi',
            'description' => 'Menampilkan visualisasi sebaran predikat nilai dan kekuatan per aspek penilaian.',
            'kind' => 'panel',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => false,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => false,
                User::ROLE_MENTOR => false,
                User::ROLE_INTERN => false,
            ],
            'minimal' => false,
        ],
        'reviews.grade_distribution' => [
            'page' => 'reviews',
            'parent' => 'reviews.analytics',
            'label' => 'Distribusi Predikat Nilai (SB/B/C/K)',
            'description' => 'Sebaran predikat Sangat Baik, Baik, Cukup, dan Kurang dari evaluasi bulanan.',
            'kind' => 'chart',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],
        'reviews.aspect_scores' => [
            'page' => 'reviews',
            'parent' => 'reviews.analytics',
            'label' => 'Rata-rata Skor per Aspek',
            'description' => 'Peringkat skor rata-rata tiap aspek penilaian standar untuk melihat kekuatan & area peningkatan.',
            'kind' => 'chart',
            'roles' => User::ALL_ROLES,
            'defaults' => [
                User::ROLE_SUPER_ADMIN => true,
                User::ROLE_KEPALA_BPS => true,
                User::ROLE_ADMIN => true,
                User::ROLE_MENTOR => true,
                User::ROLE_INTERN => true,
            ],
            'minimal' => true,
        ],
    ];

    private static function normalizeRole(string $role): string
    {
        $upper = strtoupper(trim($role));

        return in_array($upper, User::ALL_ROLES, true) ? $upper : User::ROLE_INTERN;
    }

    /**
     * Daftar kunci widget yang diizinkan untuk peran tertentu.
     *
     * @return list<string>
     */
    public static function allowedKeysForRole(string $role): array
    {
        $normalized = self::normalizeRole($role);
        $keys = [];
        foreach (self::WIDGETS as $key => $meta) {
            if (in_array($normalized, $meta['roles'], true)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * Peta nilai default seluruh widget yang diizinkan untuk peran tertentu.
     *
     * @return array<string, bool>
     */
    public static function defaultsForRole(string $role): array
    {
        $normalized = self::normalizeRole($role);
        $result = [];
        foreach (self::WIDGETS as $key => $meta) {
            if (! in_array($normalized, $meta['roles'], true)) {
                continue;
            }
            $result[$key] = (bool) ($meta['defaults'][$normalized] ?? false);
        }

        return $result;
    }

    /**
     * Resolve seluruh status widget efektif (default peran + sparse override milik pengguna).
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, bool>
     */
    public static function resolveForRole(string $role, array $overrides = []): array
    {
        $defaults = self::defaultsForRole($role);
        foreach ($defaults as $key => $defaultVal) {
            if (array_key_exists($key, $overrides)) {
                $defaults[$key] = (bool) $overrides[$key];
            }
        }

        return $defaults;
    }

    /**
     * Peta nilai widget untuk preset tertentu ('minimal' | 'balanced' | 'executive').
     *
     * @return array<string, bool>
     */
    public static function presetValuesForRole(string $role, string $preset): array
    {
        $normalized = self::normalizeRole($role);
        if ($preset === 'balanced') {
            return self::defaultsForRole($normalized);
        }

        $result = [];
        foreach (self::WIDGETS as $key => $meta) {
            if (! in_array($normalized, $meta['roles'], true)) {
                continue;
            }
            if ($preset === 'executive') {
                $result[$key] = true;
            } else {
                // minimal
                $result[$key] = (bool) ($meta['minimal'] ?? false);
            }
        }

        return $result;
    }

    /**
     * Deteksi preset yang sedang cocok dengan konfigurasi aktif user, atau 'custom'.
     *
     * @param  array<string, bool>  $resolved
     */
    public static function detectPresetForRole(string $role, array $resolved): string
    {
        foreach (['balanced', 'minimal', 'executive'] as $presetKey) {
            $target = self::presetValuesForRole($role, $presetKey);
            if ($target === $resolved) {
                return $presetKey;
            }
        }

        return 'custom';
    }

    /**
     * Ringkas peta penuh menjadi sparse override (hanya simpan key yang berbeda dari default peran).
     *
     * @param  array<string, bool>  $resolved
     * @return array<string, bool>
     */
    public static function toSparseOverrides(string $role, array $resolved): array
    {
        $defaults = self::defaultsForRole($role);
        $sparse = [];
        foreach ($defaults as $key => $defaultVal) {
            if (array_key_exists($key, $resolved) && (bool) $resolved[$key] !== $defaultVal) {
                $sparse[$key] = (bool) $resolved[$key];
            }
        }

        return $sparse;
    }

    /**
     * Katalog terstruktur per halaman untuk merender Settings → Ringkasan & Grafik dan Popover In-Context.
     *
     * @param  array<string, bool>  $resolved
     * @return list<array{
     *     page: string,
     *     label: string,
     *     icon: string,
     *     subtitle: string,
     *     master: ?array<string, mixed>,
     *     items: list<array<string, mixed>>
     * }>
     */
    public static function groupedCatalogForRole(string $role, array $resolved): array
    {
        $normalized = self::normalizeRole($role);
        $groups = [];

        foreach (self::PAGES as $pageKey => $pageMeta) {
            if (! in_array($normalized, $pageMeta['roles'], true)) {
                continue;
            }

            $master = null;
            $items = [];

            foreach (self::WIDGETS as $widgetKey => $widgetMeta) {
                if ($widgetMeta['page'] !== $pageKey) {
                    continue;
                }
                if (! in_array($normalized, $widgetMeta['roles'], true)) {
                    continue;
                }

                $entry = [
                    'key' => $widgetKey,
                    'label' => $widgetMeta['label'],
                    'description' => $widgetMeta['description'],
                    'kind' => $widgetMeta['kind'],
                    'parent' => $widgetMeta['parent'] ?? null,
                    'enabled' => (bool) ($resolved[$widgetKey] ?? false),
                ];

                if ($widgetMeta['kind'] === 'panel' && empty($widgetMeta['parent'])) {
                    $master = $entry;
                } else {
                    $items[] = $entry;
                }
            }

            if ($master === null && $items === []) {
                continue;
            }

            $groups[] = [
                'page' => $pageKey,
                'label' => $pageMeta['label'],
                'icon' => $pageMeta['icon'],
                'subtitle' => $pageMeta['subtitle'],
                'master' => $master,
                'items' => $items,
            ];
        }

        return $groups;
    }

    /**
     * Cek apakah panel analitik halaman tertentu aktif DAN punya minimal 1 sub-grafik aktif.
     *
     * @param  array<string, bool>  $resolved
     */
    public static function isPageAnalyticsActive(string $page, array $resolved): bool
    {
        $masterKey = $page.'.analytics';
        if (empty($resolved[$masterKey])) {
            return false;
        }

        foreach (self::WIDGETS as $key => $meta) {
            if (($meta['parent'] ?? null) === $masterKey && ! empty($resolved[$key])) {
                return true;
            }
        }

        return false;
    }
}
