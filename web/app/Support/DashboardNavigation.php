<?php

namespace App\Support;

final class DashboardNavigation
{
    /** @var list<string> */
    public const ALL_ROLES = ['SUPER_ADMIN', 'MENTOR', 'INTERN'];

    /** @var list<string> */
    public const STAFF_ROLES = ['SUPER_ADMIN', 'MENTOR'];

    /** @var array{group: string, title: string} */
    public const DEFAULT_TAB_META = ['group' => 'Utama', 'title' => 'Ringkasan'];

    /**
     * Definisi terpusat seluruh grup dan item navigasi sidebar dashboard.
     *
     * @var list<array{
     *     key: string,
     *     group: string,
     *     items: list<array{id: string, label: string, icon: string, roles: list<string>, requires_projects?: bool}>
     * }>
     */
    private const SIDEBAR_GROUPS = [
        [
            'key' => 'utama',
            'group' => 'Utama',
            'items' => [
                ['id' => 'overview', 'label' => 'Ringkasan', 'icon' => 'squares-2x2', 'roles' => self::ALL_ROLES],
                ['id' => 'activities', 'label' => 'Aktivitas & Tindak Lanjut', 'icon' => 'bell', 'roles' => self::ALL_ROLES],
            ],
        ],
        [
            'key' => 'magang',
            'group' => 'Magang',
            'items' => [
                ['id' => 'interns', 'label' => 'Data Peserta', 'icon' => 'users', 'roles' => self::STAFF_ROLES],
                ['id' => 'logbooks', 'label' => 'Absen & Logbook', 'icon' => 'calendar-days', 'roles' => self::ALL_ROLES],
                ['id' => 'mentors', 'label' => 'Kelompok Bimbingan', 'icon' => 'user-group', 'roles' => self::STAFF_ROLES],
                ['id' => 'projects', 'label' => 'Proyek Akhir', 'icon' => 'folder', 'roles' => self::ALL_ROLES, 'requires_projects' => true],
                ['id' => 'reviews', 'label' => 'Evaluasi', 'icon' => 'clipboard-document-check', 'roles' => self::ALL_ROLES],
                ['id' => 'archives', 'label' => 'Arsip Surat', 'icon' => 'archive-box', 'roles' => self::ALL_ROLES],
            ],
        ],
        [
            'key' => 'data-master',
            'group' => 'Data Master',
            'items' => [
                ['id' => 'institutions', 'label' => 'Kampus & Jurusan', 'icon' => 'academic-cap', 'roles' => self::STAFF_ROLES],
                ['id' => 'users', 'label' => 'Pengguna', 'icon' => 'shield-check', 'roles' => ['SUPER_ADMIN']],
            ],
        ],
    ];

    /**
     * Tab akun di luar daftar grup utama sidebar (diakses via menu akun & footer sidebar).
     *
     * @var list<array{id: string, label: string, group: string, search: string}>
     */
    private const ACCOUNT_TABS = [
        ['id' => 'profile', 'label' => 'Akun Saya', 'group' => 'Akun', 'search' => 'akun saya profil kata sandi'],
        ['id' => 'settings', 'label' => 'Pengaturan', 'group' => 'Akun', 'search' => 'pengaturan tema gelap terang font'],
    ];

    private static function normalizeRole(string $role): string
    {
        return in_array($role, self::ALL_ROLES, true) ? $role : 'INTERN';
    }

    /**
     * Daftar grup & item sidebar yang diizinkan untuk peran dan status proyek tertentu.
     *
     * @return list<array{key: string, group: string, items: list<array{id: string, label: string, icon: string}>}>
     */
    public static function sidebarGroupsFor(string $role, bool $showProjects): array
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
    public static function allowedTabsFor(string $role, bool $showProjects): array
    {
        $tabs = [];
        foreach (self::sidebarGroupsFor($role, $showProjects) as $group) {
            foreach ($group['items'] as $item) {
                $tabs[] = $item['id'];
            }
        }

        foreach (self::ACCOUNT_TABS as $accountTab) {
            $tabs[] = $accountTab['id'];
        }

        return $tabs;
    }

    /**
     * Peta metadata breadcrumb topbar (`group` dan `title`) untuk setiap tab dashboard.
     *
     * @return array<string, array{group: string, title: string}>
     */
    public static function tabMeta(?string $detailInternName = null): array
    {
        $meta = [];
        foreach (self::SIDEBAR_GROUPS as $group) {
            foreach ($group['items'] as $item) {
                $meta[$item['id']] = [
                    'group' => $group['group'],
                    'title' => $item['label'],
                ];

                if ($item['id'] === 'interns') {
                    $meta['intern-detail'] = [
                        'group' => $item['label'],
                        'title' => $detailInternName ?: 'Detail Peserta',
                    ];
                }
            }
        }

        foreach (self::ACCOUNT_TABS as $accountTab) {
            $meta[$accountTab['id']] = [
                'group' => $accountTab['group'],
                'title' => $accountTab['label'],
            ];
        }

        return $meta;
    }

    /**
     * Resolusi metadata topbar untuk tab yang sedang aktif.
     *
     * @param  array<string, array{group: string, title: string}>  $tabMeta
     * @return array{group: string, title: string}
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
    public static function commandPaletteNavItemsFor(string $role, bool $showProjects): array
    {
        $items = [];
        foreach (self::sidebarGroupsFor($role, $showProjects) as $group) {
            foreach ($group['items'] as $item) {
                $items[] = [
                    'group' => 'Navigasi',
                    'title' => $item['label'],
                    'meta' => $group['group'],
                    'tab' => $item['id'],
                    'search' => mb_strtolower($item['label'] . ' ' . $group['group']),
                ];
            }
        }

        foreach (self::ACCOUNT_TABS as $accountTab) {
            $items[] = [
                'group' => 'Navigasi',
                'title' => $accountTab['label'],
                'meta' => $accountTab['group'],
                'tab' => $accountTab['id'],
                'search' => $accountTab['search'],
            ];
        }

        return $items;
    }
}
