<?php

namespace Tests\Unit;

use App\Support\DashboardNavigation;
use PHPUnit\Framework\TestCase;

class DashboardNavigationTest extends TestCase
{
    public function test_sidebar_groups_for_all_roles_and_project_visibility(): void
    {
        $adminGroups = DashboardNavigation::sidebarGroupsFor('SUPER_ADMIN', true);
        $this->assertSame(['utama', 'magang', 'sistem'], array_column($adminGroups, 'key'));
        $this->assertSame(['Utama', 'Magang', 'Sistem'], array_column($adminGroups, 'group'));
        $this->assertSame(['overview'], array_column($adminGroups[0]['items'], 'id'));
        $this->assertSame(['interns', 'mentors', 'logbooks', 'projects', 'reviews', 'archives'], array_column($adminGroups[1]['items'], 'id'));
        $this->assertSame(['users'], array_column($adminGroups[2]['items'], 'id'));

        $kepalaGroups = DashboardNavigation::sidebarGroupsFor('KEPALA_BPS', true);
        $this->assertSame(['utama', 'magang', 'sistem'], array_column($kepalaGroups, 'key'));
        $this->assertSame(['users'], array_column($kepalaGroups[2]['items'], 'id'));

        $opsAdminGroups = DashboardNavigation::sidebarGroupsFor('ADMIN', true);
        $this->assertSame(['utama', 'magang', 'sistem'], array_column($opsAdminGroups, 'key'));
        $this->assertSame(['users'], array_column($opsAdminGroups[2]['items'], 'id'));

        $mentorGroups = DashboardNavigation::sidebarGroupsFor('MENTOR', true);
        $this->assertSame(['utama', 'magang'], array_column($mentorGroups, 'key'));
        $this->assertSame(['interns', 'logbooks', 'projects', 'reviews', 'archives'], array_column($mentorGroups[1]['items'], 'id'));

        $internWithProjects = DashboardNavigation::sidebarGroupsFor('INTERN', true);
        $this->assertSame(['utama', 'magang'], array_column($internWithProjects, 'key'));
        $this->assertSame(['overview'], array_column($internWithProjects[0]['items'], 'id'));
        $this->assertSame(['logbooks', 'projects', 'reviews', 'archives'], array_column($internWithProjects[1]['items'], 'id'));

        $internWithoutProjects = DashboardNavigation::sidebarGroupsFor('INTERN', false);
        $this->assertSame(['utama', 'magang'], array_column($internWithoutProjects, 'key'));
        $this->assertSame(['logbooks', 'reviews', 'archives'], array_column($internWithoutProjects[1]['items'], 'id'));

        // Unknown role falls back safely to INTERN privileges
        $this->assertSame($internWithoutProjects, DashboardNavigation::sidebarGroupsFor('UNKNOWN_ROLE', false));
    }

    public function test_allowed_tabs_respect_role_and_project_flag(): void
    {
        $this->assertSame(
            ['overview', 'interns', 'mentors', 'logbooks', 'projects', 'reviews', 'archives', 'users', 'activities', 'profile', 'settings'],
            DashboardNavigation::allowedTabsFor('SUPER_ADMIN', true)
        );
        $this->assertSame(
            ['overview', 'interns', 'logbooks', 'projects', 'reviews', 'archives', 'activities', 'profile', 'settings'],
            DashboardNavigation::allowedTabsFor('MENTOR', true)
        );
        $this->assertSame(
            ['overview', 'logbooks', 'projects', 'reviews', 'archives', 'activities', 'profile', 'settings'],
            DashboardNavigation::allowedTabsFor('INTERN', true)
        );
        $this->assertSame(
            ['overview', 'logbooks', 'reviews', 'archives', 'activities', 'profile', 'settings'],
            DashboardNavigation::allowedTabsFor('INTERN', false)
        );
    }

    public function test_tab_meta_and_active_meta_resolution_use_utama_group(): void
    {
        $meta = DashboardNavigation::tabMeta('Rina Mawaddah', 'SUPER_ADMIN', 'Rina Wulandari');

        $this->assertSame('Utama', $meta['overview']['group']);
        $this->assertSame('Ringkasan', $meta['overview']['title']);
        $this->assertSame([
            ['label' => 'Utama', 'tab' => null],
            ['label' => 'Ringkasan', 'tab' => null],
        ], $meta['overview']['breadcrumbs']);

        $this->assertSame('Utama', $meta['activities']['group']);
        $this->assertSame('Aktivitas', $meta['activities']['title']);
        $this->assertSame('Magang', $meta['mentors']['group']);
        $this->assertSame('Data Mentor', $meta['mentors']['title']);
        $this->assertSame('Magang', $meta['mentor-detail']['group']);
        $this->assertSame('Rina Wulandari', $meta['mentor-detail']['title']);
        $this->assertSame([
            ['label' => 'Magang', 'tab' => null],
            ['label' => 'Data Mentor', 'tab' => 'mentors'],
            ['label' => 'Rina Wulandari', 'tab' => null],
        ], $meta['mentor-detail']['breadcrumbs']);

        $this->assertSame('Magang', $meta['intern-detail']['group']);
        $this->assertSame('Rina Mawaddah', $meta['intern-detail']['title']);
        $this->assertSame([
            ['label' => 'Magang', 'tab' => null],
            ['label' => 'Data Peserta', 'tab' => 'interns'],
            ['label' => 'Rina Mawaddah', 'tab' => null],
        ], $meta['intern-detail']['breadcrumbs']);

        $mentorMeta = DashboardNavigation::tabMeta('Rina Mawaddah', 'MENTOR');
        $this->assertSame([
            ['label' => 'Magang', 'tab' => null],
            ['label' => 'Data Peserta', 'tab' => 'interns'],
            ['label' => 'Rina Mawaddah', 'tab' => null],
        ], $mentorMeta['intern-detail']['breadcrumbs']);

        $internMeta = DashboardNavigation::tabMeta('Rina Mawaddah', 'INTERN');
        $this->assertSame([
            ['label' => 'Magang', 'tab' => null],
            ['label' => 'Detail Peserta', 'tab' => null],
            ['label' => 'Rina Mawaddah', 'tab' => null],
        ], $internMeta['intern-detail']['breadcrumbs']);

        $this->assertArrayNotHasKey('institutions', $meta);
        $this->assertSame('Sistem', $meta['users']['group']);
        $this->assertSame('Pengguna', $meta['users']['title']);
        $this->assertSame('Akun', $meta['profile']['group']);
        $this->assertSame('Akun Saya', $meta['profile']['title']);
        $this->assertSame('Akun', $meta['settings']['group']);
        $this->assertSame('Pengaturan', $meta['settings']['title']);

        $defaultMeta = DashboardNavigation::tabMeta();
        $this->assertSame('Magang', $defaultMeta['intern-detail']['group']);
        $this->assertSame('Detail Peserta', $defaultMeta['intern-detail']['title']);
        $this->assertSame(DashboardNavigation::DEFAULT_TAB_META, DashboardNavigation::resolveActiveMeta($defaultMeta, 'non-existent'));
    }

    public function test_command_palette_nav_items_include_utama_metadata_and_role_scope(): void
    {
        $internCmd = DashboardNavigation::commandPaletteNavItemsFor('INTERN', false);
        $byTab = [];
        foreach ($internCmd as $item) {
            $byTab[$item['tab']] = $item;
        }

        $this->assertSame('Utama', $byTab['overview']['meta']);
        $this->assertStringContainsString('utama', $byTab['overview']['search']);
        $this->assertSame('Logbook Harian', $byTab['logbooks']['title']);
        $this->assertStringContainsString('absen', $byTab['logbooks']['search']);
        $this->assertStringContainsString('presensi', $byTab['logbooks']['search']);
        $this->assertSame('Utama', $byTab['activities']['meta']);
        $this->assertStringContainsString('utama', $byTab['activities']['search']);
        $this->assertArrayHasKey('profile', $byTab);
        $this->assertArrayHasKey('settings', $byTab);
        $this->assertArrayNotHasKey('projects', $byTab);
        $this->assertArrayNotHasKey('users', $byTab);
        $this->assertArrayNotHasKey('institutions', $byTab);
    }
}
