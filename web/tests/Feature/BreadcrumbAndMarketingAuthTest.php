<?php

namespace Tests\Feature;

use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BreadcrumbAndMarketingAuthTest extends TestCase
{
    use RefreshDatabase;

    private function createFixtures(): array
    {
        $admin = User::create([
            'name' => 'Kepala BPS Banjar',
            'email' => 'admin@bpsbanjar.test',
            'password' => bcrypt('SecretPass123!'),
            'role' => 'SUPER_ADMIN',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $mentorUser = User::create([
            'name' => 'Ahmad Pembimbing',
            'email' => 'mentor@bpsbanjar.test',
            'password' => bcrypt('SecretPass123!'),
            'role' => 'MENTOR',
            'phone' => '081234567890',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $mentor = MentorProfile::create([
            'user_id' => $mentorUser->id,
            'nip' => '199001012015031001',
            'bps_division' => 'IPDS',
            'position' => 'Pranata Komputer Ahli Pertama',
            'last_education' => 'S1 Ilmu Komputer',
            'profile_completed_at' => now(),
        ]);

        $institution = Institution::create([
            'canonical_name' => 'Universitas Lambung Mangkurat',
            'level' => 'UNIVERSITY',
        ]);

        $major = Major::create([
            'canonical_name' => 'Ilmu Komputer',
            'level' => 'UNIVERSITY',
        ]);

        $internUser = User::create([
            'name' => 'Rina Mawaddah',
            'email' => 'rina@bpsbanjar.test',
            'password' => bcrypt('SecretPass123!'),
            'role' => 'INTERN',
            'phone' => '081298765432',
            'is_active' => true,
            'must_change_password' => false,
        ]);

        $intern = InternProfile::create([
            'user_id' => $internUser->id,
            'mentor_id' => $mentor->id,
            'institution_id' => $institution->id,
            'major_id' => $major->id,
            'nim_nisn' => '2110817220001',
            'admission_track' => 'KAMPUS_MANDIRI',
            'phone' => '081298765432',
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => now()->addDays(40)->toDateString(),
            'status' => 'ACTIVE',
            'submitted_at' => now(),
        ]);

        return compact('admin', 'mentorUser', 'mentor', 'internUser', 'intern');
    }

    public function test_intern_detail_renders_full_three_level_breadcrumb_for_staff_and_safe_path_for_intern(): void
    {
        ['admin' => $admin, 'mentorUser' => $mentorUser, 'internUser' => $internUser, 'intern' => $intern] = $this->createFixtures();

        // Super Admin: Magang / Data Peserta (clickable) / Rina Mawaddah
        $adminResponse = $this->actingAs($admin)->get(route('dashboard.interns.show', $intern));
        $adminResponse->assertOk();
        $adminResponse->assertSeeInOrder(['Magang', 'Data Peserta', 'Rina Mawaddah']);
        $adminResponse->assertSee("switchTab('interns', 'Data Peserta')", false);

        // Partial AJAX response carries full 3-level breadcrumbs JSON
        $partialResponse = $this->actingAs($mentorUser)
            ->withHeaders(['X-Prisma-Partial' => '1'])
            ->get(route('dashboard.interns.show', $intern));
        $partialResponse->assertOk();
        $partialResponse->assertSee('data-breadcrumbs=', false);
        $partialResponse->assertSee('Magang', false);
        $partialResponse->assertSee('Data Peserta', false);
        $partialResponse->assertSee('Rina Mawaddah', false);

        // Intern viewing own detail: Magang / Detail Peserta (non-clickable) / Rina Mawaddah
        $internResponse = $this->actingAs($internUser)->get(route('dashboard.interns.show', $intern));
        $internResponse->assertOk();
        $internResponse->assertSeeInOrder(['Magang', 'Detail Peserta', 'Rina Mawaddah']);
        $internResponse->assertDontSee("switchTab('interns', 'Data Peserta')", false);
    }

    public function test_marketing_pages_show_login_for_guests_and_dashboard_account_menu_for_all_authenticated_roles(): void
    {
        ['admin' => $admin, 'mentorUser' => $mentorUser, 'internUser' => $internUser] = $this->createFixtures();

        // Guest sees "Masuk" and no account dropdown
        foreach (['landing', 'tentang', 'fitur', 'panduan'] as $routeName) {
            $res = $this->get(route($routeName));
            $res->assertOk();
            $res->assertSee('>Masuk</a>', false);
            $res->assertDontSee('id="navAcctBtn"', false);
        }

        // All authenticated roles see Dashboard CTA + account dropdown + Logout
        $roleCases = [
            [$admin, 'Pengelola Sistem (Admin TI)'],
            [$mentorUser, 'Pembimbing BPS'],
            [$internUser, 'Peserta Magang'],
        ];

        foreach ($roleCases as [$user, $expectedRoleLabel]) {
            $res = $this->actingAs($user)->get(route('landing'));
            $res->assertOk();
            $res->assertSee('id="navAcctBtn"', false);
            $res->assertSee($user->name);
            $res->assertSee($expectedRoleLabel);
            $res->assertSee('Buka Dashboard');
            $res->assertSee('Keluar');
            $res->assertDontSee('>Masuk</a>', false);
        }

        // Inactive user falls back to guest CTA
        $inactive = User::create([
            'name' => 'Akun Nonaktif',
            'email' => 'inactive@bpsbanjar.test',
            'password' => bcrypt('SecretPass123!'),
            'role' => 'INTERN',
            'is_active' => false,
            'must_change_password' => false,
        ]);
        $inactiveRes = $this->actingAs($inactive)->get(route('landing'));
        $inactiveRes->assertOk();
        $inactiveRes->assertSee('>Masuk</a>', false);
        $inactiveRes->assertDontSee('id="navAcctBtn"', false);
    }
}
