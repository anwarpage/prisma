<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardSettingsAndPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);
    }

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_all_roles_get_consistent_settings_sections_and_rbac_for_office_section(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        foreach (['appearance', 'workspace', 'security'] as $section) {
            $this->actingAs($mentor)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $section]))
                ->assertOk()
                ->assertViewHas('settingsSection', $section);

            $this->actingAs($intern)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $section]))
                ->assertOk()
                ->assertViewHas('settingsSection', $section);
        }

        // Mentor & Intern tidak bisa membuka section=office (fallback ke appearance)
        $this->actingAs($mentor)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'appearance');

        $this->actingAs($intern)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'appearance');

        // Admin bisa membuka section=office
        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'office')
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Master Divisi / Fungsi Penempatan');
    }

    public function test_realtime_partial_json_settings_autosave_and_reset(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');

        // 1. Update tema saja secara parsial via JSON
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'theme' => 'dark',
                'font_scale' => 'normal',
            ]);

        // 2. Update kepadatan & skala teks tanpa menimpa tema
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'font_scale' => 'large',
                'density' => 'compact',
                'reduced_motion' => true,
            ])
            ->assertOk()
            ->assertJsonPath('theme', 'dark')
            ->assertJsonPath('font_scale', 'large')
            ->assertJsonPath('preferences.density', 'compact')
            ->assertJsonPath('preferences.reduced_motion', true);

        // 3. Update preferensi ruang kerja
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'default_tab' => 'interns',
                'default_per_page' => 24,
                'default_view' => 'grid',
                'sidebar_collapsed' => true,
                'activity_default_view' => 'history',
                'activity_auto_read' => false,
            ])
            ->assertOk()
            ->assertJsonPath('preferences.default_tab', 'interns')
            ->assertJsonPath('preferences.default_per_page', 24)
            ->assertJsonPath('preferences.default_view', 'grid')
            ->assertJsonPath('preferences.sidebar_collapsed', true)
            ->assertJsonPath('preferences.activity_default_view', 'history')
            ->assertJsonPath('preferences.activity_auto_read', false);

        // 4. Mengunjungi /dashboard tanpa ?tab= membuka default_tab pilihan user
        $this->actingAs($admin->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeTab', 'interns');

        // 5. Mengunjungi tab aktivitas tanpa ?view= menghormati activity_default_view
        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'activities']))
            ->assertOk()
            ->assertViewHas('activityView', 'history');

        // 6. Reset preferensi mengembalikan seluruh nilai ke bawaan
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), ['reset_preferences' => true])
            ->assertOk()
            ->assertJsonPath('theme', 'light')
            ->assertJsonPath('font_scale', 'normal')
            ->assertJsonPath('preferences.density', 'comfortable')
            ->assertJsonPath('preferences.default_tab', 'overview')
            ->assertJsonPath('preferences.default_per_page', 12)
            ->assertJsonPath('preferences.activity_auto_read', true);
    }

    public function test_intern_cannot_set_unauthorized_default_landing_tab(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), ['default_tab' => 'users'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['default_tab']);

        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), ['default_tab' => 'logbooks'])
            ->assertOk()
            ->assertJsonPath('preferences.default_tab', 'logbooks');
    }

    public function test_user_can_revoke_other_active_sessions_without_ending_current_session(): void
    {
        config(['session.driver' => 'database']);

        $admin = $this->u('siti.rahmawati@bps.go.id');

        DB::table('sessions')->insert([
            [
                'id' => 'other-session-1',
                'user_id' => $admin->id,
                'ip_address' => '192.168.1.50',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0 Safari/537.36',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subMinutes(10)->timestamp,
            ],
            [
                'id' => 'other-session-2',
                'user_id' => $admin->id,
                'ip_address' => '192.168.1.51',
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130.0.0.0 Mobile Safari/537.36',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subMinutes(20)->timestamp,
            ],
        ]);

        // Hapus satu sesi spesifik
        $this->actingAs($admin)
            ->deleteJson(route('dashboard.settings.sessions.destroy', 'other-session-1'))
            ->assertOk()
            ->assertJsonPath('revoked', 1);

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session-2']);

        // Akhiri seluruh sesi perangkat lain
        $revokeRes = $this->actingAs($admin)
            ->postJson(route('dashboard.settings.sessions.revoke-others'))
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertGreaterThanOrEqual(1, (int) $revokeRes->json('revoked'));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-2']);
    }
}
