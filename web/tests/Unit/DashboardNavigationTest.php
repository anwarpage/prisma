<?php

namespace Tests\Unit;

use App\Support\DashboardNavigation;
use PHPUnit\Framework\TestCase;

class DashboardNavigationTest extends TestCase
{
    public function test_sidebar_groups_for_all_roles_and_project_visibility(): void
    {
        $adminGroups = DashboardNavigation::sidebarGroupsFor('SUPER_ADMIN', true);
        $this->assertSame(['utama', 'magang', 'administrasi'], array_column($adminGroups, 'key'));
        $this->assertSame(['Utama', 'Magang', 'Administrasi'], array_column($adminGroups, 'group'));
        $this->assertSame(['overview'], array_column($adminGroups[0]['items'], 'id'));
        $this->assertSame(['interns', 'logbooks', 'mentors', 'projects', 'reviews', 'archives'], array_column($adminGroups[1]['items'], 'id'));
        $this->assertSame(['users'], array_column($adminGroups[2]['items'], 'id'));

        $mentorGroups = DashboardNavigation::sidebarGroupsFor('MENTOR', true);
        $this->assertSame(['utama', 'magang'], array_column($mentorGroups, 'key'));
        $this->assertSame(['interns', 'logbooks', 'mentors', 'projects', 'reviews', 'archives'], array_column($mentorGroups[1]['items'], 'id'));

        $internWithProjects = DashboardNavigation::sidebarGroupsFor('INTERN', true);
        $this->assertSame(['utama', 'magang'], array_column($internWithProjects, 'key'));
        $this->assertSame(['overview'], array_column($internWithProjects[0]['items'], 'id'));
        $this->assertSame(['logbooks', 'projects', 'reviews', 'archives'], array_column($internWithProjects[1]['items'], 'id'));

        $internWithoutProjects = DashboardNavigation::sidebarGroupsFor('INTERN', false);
        $this->assertSame(['utama', 'magang'], array_column($internWithoutProjects, 'key'));
        $this->assertSame(['logbooks', 'reviews', 'archives'], array_column($internWithoutProjects[1]['items'], 'id'));

        // Sub-tabs inside Data Peserta (only Peserta & Kampus & Jurusan; Pengguna stays standalone)
        $this->assertSame(['interns', 'institutions'], array_column(DashboardNavigation::internsSubTabsFor('SUPER_ADMIN'), 'id'));
        $this->assertSame(['interns', 'institutions'], array_column(DashboardNavigation::internsSubTabsFor('MENTOR'), 'id'));
        $this->assertSame([], DashboardNavigation::internsSubTabsFor('INTERN'));

        // Unknown role falls back safely to INTERN privileges
        $this->assertSame($internWithoutProjects, DashboardNavigation::sidebarGroupsFor('UNKNOWN_ROLE', false));
    }

    public function test_allowed_tabs_respect_role_and_project_flag(): void
    {
        $this->assertSame(
            ['overview', 'interns', 'logbooks', 'mentors', 'projects', 'reviews', 'archives', 'users', 'activities', 'institutions', 'profile', 'settings'],
            DashboardNavigation::allowedTabsFor('SUPER_ADMIN', true)
        );
        $this->assertSame(
            ['overview', 'interns', 'logbooks', 'mentors', 'projects', 'reviews', 'archives', 'activities', 'institutions', 'profile', 'settings'],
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
        $meta = DashboardNavigation::tabMeta('Kaspul Anwar');

        $this->assertSame(['group' => 'Utama', 'title' => 'Ringkasan'], $meta['overview']);
        $this->assertSame(['group' => 'Utama', 'title' => 'Aktivitas'], $meta['activities']);
        $this->assertSame(['group' => 'Magang', 'title' => 'Data Mentor'], $meta['mentors']);
        $this->assertSame(['group' => 'Data Peserta', 'title' => 'Kaspul Anwar'], $meta['intern-detail']);
        $this->assertSame(['group' => 'Data Peserta', 'title' => 'Kampus & Jurusan'], $meta['institutions']);
        $this->assertSame(['group' => 'Administrasi', 'title' => 'Pengguna'], $meta['users']);
        $this->assertSame(['group' => 'Akun', 'title' => 'Akun Saya'], $meta['profile']);
        $this->assertSame(['group' => 'Akun', 'title' => 'Pengaturan'], $meta['settings']);

        $defaultMeta = DashboardNavigation::tabMeta();
        $this->assertSame(['group' => 'Data Peserta', 'title' => 'Detail Peserta'], $defaultMeta['intern-detail']);
        $this->assertSame(['group' => 'Utama', 'title' => 'Ringkasan'], DashboardNavigation::resolveActiveMeta($defaultMeta, 'non-existent'));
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
        $this->assertSame('Logbook', $byTab['logbooks']['title']);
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
