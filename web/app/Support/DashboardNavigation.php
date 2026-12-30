<?php

namespace App\Support;

final class DashboardNavigation
{
    /** @var list<string> */
    public const ALL_ROLES = ['SUPER_ADMIN', 'KEPALA_BPS', 'ADMIN', 'MENTOR', 'INTERN'];

    /** @var list<string> */
    public const STAFF_ROLES = ['SUPER_ADMIN', 'KEPALA_BPS', 'ADMIN', 'MENTOR'];

    /** @var list<string> */
    public const DIRECTORY_ROLES = ['SUPER_ADMIN', 'KEPALA_BPS', 'ADMIN'];

    /** @var array{group: string, title: string, breadcrumbs: list<array{label: string, tab: ?string}>} */
    public const DEFAULT_TAB_META = [
        'group' => 'Utama',
        'title' => 'Ringkasan',
        'breadcrumbs' => [
            ['label' => 'Utama', 'tab' => null],
            ['label' => 'Ringkasan', 'tab' => null],
        ],
    ];

    /**
     * Definisi terpusat seluruh grup dan item navigasi sidebar dashboard.
     *
     * @var list<array{
     *     key: string,
     *     group: string,
     *     items: list<array{id: string, label: string, icon: string, roles: list<string>, requires_projects?: bool, search?: string}>
     * }>
     */
    private const SIDEBAR_GROUPS = [
        [
            'key' => 'utama',
            'group' => 'Utama',
            'items' => [
                ['id' => 'overview', 'label' => 'Ringkasan', 'icon' => 'layout-grid', 'roles' => self::ALL_ROLES],
            ],
        ],
        [
            'key' => 'magang',
            'group' => 'Magang',
            'items' => [
                ['id' => 'interns', 'label' => 'Data Peserta', 'icon' => 'users', 'roles' => self::STAFF_ROLES],
                ['id' => 'mentors', 'label' => 'Data Mentor', 'icon' => 'folder-user', 'roles' => self::DIRECTORY_ROLES],
                ['id' => 'logbooks', 'label' => 'Logbook Harian', 'icon' => 'folder-clock', 'roles' => self::ALL_ROLES, 'search' => 'logbook harian absen absensi presensi kehadiran jurnal'],
                ['id' => 'projects', 'label' => 'Proyek Akhir', 'icon' => 'folder-code', 'roles' => self::ALL_ROLES, 'requires_projects' => true],
                ['id' => 'reviews', 'label' => 'Evaluasi', 'icon' => 'file-check', 'roles' => self::ALL_ROLES],
                ['id' => 'archives', 'label' => 'Dokumen', 'icon' => 'folder-open', 'roles' => self::ALL_ROLES, 'search' => 'dokumen arsip surat cv resume curriculum vitae riwayat hidup pengantar penerimaan'],
            ],
        ],
        [
            'key' => 'sistem',
            'group' => 'Sistem',
            'items' => [
                ['id' => 'users', 'label' => 'Pengguna', 'icon' => 'shield-keyhole', 'roles' => self::DIRECTORY_ROLES],
            ],
        ],
    ];

    /**
     * Tab di luar sidebar (diakses via topbar, sub-tab Data Peserta, atau menu akun).
     *
     * @var list<array{id: string, label: string, group: string, icon: string, roles: list<string>, search: string}>
     */
    private const EXTRA_TABS = [
        ['id' => 'activities', 'label' => 'Aktivitas', 'group' => 'Utama', 'icon' => 'inbox', 'roles' => self::ALL_ROLES, 'search' => 'aktivitas utama notifikasi riwayat'],
        ['id' => 'profile', 'label' => 'Akun Saya', 'group' => 'Akun', 'icon' => 'circle-user', 'roles' => self::ALL_ROLES, 'search' => 'akun saya profil kata sandi'],
        ['id' => 'settings', 'label' => 'Pengaturan', 'group' => 'Akun', 'icon' => 'settings', 'roles' => self::ALL_ROLES, 'search' => 'pengaturan tema gelap terang font'],
    ];

    /**
     * Tab yang masih berada di bawah induk menu sidebar "Data Peserta".
     *
     * @var list<string>
     */
    public const INTERNS_SUB_TABS = ['interns', 'intern-detail'];

    /**
     * Tab yang masih berada di bawah induk menu sidebar "Data Mentor".
     *
     * @var list<string>
     */
    public const MENTORS_SUB_TABS = ['mentors', 'mentor-detail'];

    /**
     * Tab yang masih berada di bawah induk menu sidebar "Proyek Akhir".
     *
     * @var list<string>
     */
    public const PROJECTS_SUB_TABS = ['projects', 'project-detail', 'project-create', 'project-edit'];

    private static function normalizeRole(string $role): string
    {
        return in_array($role, self::ALL_ROLES, true) ? $role : 'INTERN';
    }

    /**
     * Daftar grup & item sidebar yang diizinkan untuk peran dan status proyek tertentu.
     *
     * @return list<array{key: string, group: string, items: list<array{id: string, label: string, icon: string}>}>
     */
    public static function sidebarGroupsFor(string $role, bool $showProjects = true): array
    {
        $normalizedRole = self::normalizeRole($role);
        $groups = [];

        foreach (self::SIDEBAR_GROUPS as $group) {
            $items = [];
            foreach ($group['items'] as $item) {
                if (! in_array($normalizedRole, $item['roles'], true)) {
                    continue;
                }
                if (! empty($item['requires_projects']) && ! $showProjects) {
                    continue;
                }

                $items[] = [
                    'id' => $item['id'],
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                ];
            }

            if ($items !== []) {
                $groups[] = [
                    'key' => $group['key'],
                    'group' => $group['group'],
                    'items' => $items,
                ];
            }
        }

        return $groups;
    }

    /**
     * Daftar seluruh ID tab yang boleh dibuka oleh peran tertentu.
     *
     * @return list<string>
     */
    public static function allowedTabsFor(string $role, bool $showProjects = true): array
    {
        $normalizedRole = self::normalizeRole($role);
        $tabs = [];
        foreach (self::sidebarGroupsFor($normalizedRole, $showProjects) as $group) {
            foreach ($group['items'] as $item) {
                $tabs[] = $item['id'];
            }
        }

        foreach (self::EXTRA_TABS as $extraTab) {
            if (in_array($normalizedRole, $extraTab['roles'], true)) {
                $tabs[] = $extraTab['id'];
            }
        }

        return $tabs;
    }

    /**
     * Peta metadata breadcrumb topbar (`group`, `title`, `breadcrumbs`) untuk setiap tab dashboard.
     *
     * @return array<string, array{group: string, title: string, breadcrumbs: list<array{label: string, tab: ?string}>}>
     */
    public static function tabMeta(
        ?string $detailInternName = null,
        string $role = 'SUPER_ADMIN',
        ?string $detailMentorName = null,
        ?string $detailProjectTitle = null
    ): array {
        $normalizedRole = self::normalizeRole($role);
        $canAccessInternsList = in_array($normalizedRole, self::STAFF_ROLES, true);
        $canAccessMentorsList = in_array($normalizedRole, self::DIRECTORY_ROLES, true);

        $meta = [];
        foreach (self::SIDEBAR_GROUPS as $group) {
            foreach ($group['items'] as $item) {
                $meta[$item['id']] = [
                    'group' => $group['group'],
                    'title' => $item['label'],
                    'breadcrumbs' => [
                        ['label' => $group['group'], 'tab' => null],
                        ['label' => $item['label'], 'tab' => null],
                    ],
                ];

                if ($item['id'] === 'interns') {
                    $detailTitle = $detailInternName ?: 'Detail Peserta';
                    $meta['intern-detail'] = [
                        'group' => $group['group'],
                        'title' => $detailTitle,
                        'breadcrumbs' => [
                            ['label' => $group['group'], 'tab' => null],
                            [
                                'label' => $canAccessInternsList ? $item['label'] : 'Detail Peserta',
                                'tab' => $canAccessInternsList ? $item['id'] : null,
                            ],
                            ['label' => $detailTitle, 'tab' => null],
                        ],
                    ];
                }

                if ($item['id'] === 'mentors') {
                    $mentorTitle = $detailMentorName ?: 'Detail Mentor';
                    $meta['mentor-detail'] = [
                        'group' => $group['group'],
                        'title' => $mentorTitle,
                        'breadcrumbs' => [
                            ['label' => $group['group'], 'tab' => null],
                            [
                                'label' => $canAccessMentorsList ? $item['label'] : 'Profil Pembimbing',
                                'tab' => $canAccessMentorsList ? $item['id'] : null,
                            ],
                            ['label' => $mentorTitle, 'tab' => null],
                        ],
                    ];
                }

                if ($item['id'] === 'projects') {
                    $projTitle = $detailProjectTitle ?: 'Detail Proyek';
                    $meta['project-detail'] = [
                        'group' => $group['group'],
                        'title' => $projTitle,
                        'breadcrumbs' => [
                            ['label' => $group['group'], 'tab' => null],
                            ['label' => $item['label'], 'tab' => $item['id']],
                            ['label' => $projTitle, 'tab' => null],
                        ],
                    ];
                    $meta['project-create'] = [
                        'group' => $group['group'],
                        'title' => 'Tambah Proyek',
                        'breadcrumbs' => [
                            ['label' => $group['group'], 'tab' => null],
                            ['label' => $item['label'], 'tab' => $item['id']],
                            ['label' => 'Tambah Proyek', 'tab' => null],
                        ],
                    ];
                    $meta['project-edit'] = [
                        'group' => $group['group'],
                        'title' => 'Edit Proyek',
                        'breadcrumbs' => [
                            ['label' => $group['group'], 'tab' => null],
                            ['label' => $item['label'], 'tab' => $item['id']],
                            ['label' => $projTitle, 'tab' => null],
                        ],
                    ];
                }
            }
        }

        foreach (self::EXTRA_TABS as $extraTab) {
            $meta[$extraTab['id']] = [
                'group' => $extraTab['group'],
                'title' => $extraTab['label'],
                'breadcrumbs' => [
                    ['label' => $extraTab['group'], 'tab' => null],
                    ['label' => $extraTab['label'], 'tab' => null],
                ],
            ];
        }

        return $meta;
    }

    /**
     * Resolusi metadata topbar untuk tab yang sedang aktif.
     *
     * @param  array<string, array{group: string, title: string, breadcrumbs: list<array{label: string, tab: ?string}>}>  $tabMeta
     * @return array{group: string, title: string, breadcrumbs: list<array{label: string, tab: ?string}>}
     */
    public static function resolveActiveMeta(array $tabMeta, string $activeTab): array
    {
        return $tabMeta[$activeTab] ?? self::DEFAULT_TAB_META;
    }

    /**
     * Daftar item navigasi untuk Command Palette (Ctrl+K) sesuai akses peran.
     *
     * @return list<array{group: string, title: string, meta: string, tab: string, search: string}>
     */
    public static function commandPaletteNavItemsFor(string $role, bool $showProjects = true): array
    {
        $normalizedRole = self::normalizeRole($role);
        $items = [];

        foreach (self::SIDEBAR_GROUPS as $group) {
            foreach ($group['items'] as $item) {
                if (! in_array($normalizedRole, $item['roles'], true)) {
                    continue;
                }
                if (! empty($item['requires_projects']) && ! $showProjects) {
                    continue;
                }

                $searchParts = [$item['label'], $group['group']];
                if (! empty($item['search'])) {
                    $searchParts[] = $item['search'];
                }

                $items[] = [
                    'group' => 'Navigasi',
                    'title' => $item['label'],
                    'meta' => $group['group'],
                    'tab' => $item['id'],
                    'search' => mb_strtolower(implode(' ', $searchParts)),
                ];
            }
        }

        foreach (self::EXTRA_TABS as $extraTab) {
            if (! in_array($normalizedRole, $extraTab['roles'], true)) {
                continue;
            }
            $items[] = [
                'group' => 'Navigasi',
                'title' => $extraTab['label'],
                'meta' => $extraTab['group'],
                'tab' => $extraTab['id'],
                'search' => $extraTab['search'],
            ];
        }

        return $items;
    }
}
