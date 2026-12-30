<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardAnalyticsAndWidgetsTest extends TestCase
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

    public function test_settings_analytics_section_renders_for_all_roles_with_rbac_scoped_catalog(): void
    {
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Kepala BPS & Admin melihat seluruh 6 modul
        foreach ([$kepala, $admin] as $leader) {
            $this->actingAs($leader)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => 'analytics']))
                ->assertOk()
                ->assertViewHas('settingsSection', 'analytics')
                ->assertSee('Preset Visibilitas Grafik')
                ->assertSee('data-widget-page-card="overview"', false)
                ->assertSee('data-widget-page-card="interns"', false)
                ->assertSee('data-widget-page-card="projects"', false)
                ->assertSee('data-widget-page-card="mentors"', false)
                ->assertSee('data-widget-page-card="logbooks"', false)
                ->assertSee('data-widget-page-card="reviews"', false);
        }

        // Pembimbing tidak melihat modul Data Mentor (khusus pimpinan/admin)
        $this->actingAs($mentor)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'analytics']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'analytics')
            ->assertSee('data-widget-page-card="overview"', false)
            ->assertSee('data-widget-page-card="interns"', false)
            ->assertSee('data-widget-page-card="projects"', false)
            ->assertDontSee('data-widget-page-card="mentors"', false);

        // Peserta Magang hanya melihat Ringkasan, Logbook, dan Evaluasi
        $this->actingAs($intern)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'analytics']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'analytics')
            ->assertSee('data-widget-page-card="overview"', false)
            ->assertSee('data-widget-page-card="logbooks"', false)
            ->assertSee('data-widget-page-card="reviews"', false)
            ->assertDontSee('data-widget-page-card="interns"', false)
            ->assertDontSee('data-widget-page-card="projects"', false)
            ->assertDontSee('data-widget-page-card="mentors"', false);
    }

    public function test_widget_toggle_rbac_presets_and_sparse_overrides(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Intern ditolak (422) bila mencoba menyalakan widget di luar hak aksesnya
        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), [
                'widgets' => ['mentors.analytics' => true],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['widgets']);

        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), [
                'widgets' => ['overview.demographics' => true],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['widgets']);

        // Admin mengaktifkan preset Analitik Penuh (executive)
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), ['widget_preset' => 'executive'])
            ->assertOk()
            ->assertJsonPath('widget_preset', 'executive')
            ->assertJsonPath('widgets', function (array $widgets) {
                return $widgets['overview.todos'] === true
                    && $widgets['overview.division_load'] === true
                    && $widgets['interns.analytics'] === true
                    && $widgets['projects.analytics'] === true
                    && $widgets['mentors.analytics'] === true;
            });

        // Mengubah 1 widget menjadikan preset berstatus 'custom'
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), [
                'widgets' => ['overview.activities' => false],
            ])
            ->assertOk()
            ->assertJsonPath('widget_preset', 'custom');

        // Menerapkan preset Ringkas Operasional (minimal)
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), ['widget_preset' => 'minimal'])
            ->assertOk()
            ->assertJsonPath('widget_preset', 'minimal')
            ->assertJsonPath('widgets', function (array $widgets) {
                return $widgets['overview.kpis'] === true
                    && $widgets['overview.calendar'] === true
                    && $widgets['overview.distributions'] === false
                    && $widgets['overview.demographics'] === false
                    && $widgets['interns.analytics'] === false;
            });

        // Menerapkan preset Seimbang (balanced) mengosongkan sparse overrides
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), ['widget_preset' => 'balanced'])
            ->assertOk()
            ->assertJsonPath('widget_preset', 'balanced')
            ->assertJsonPath('preferences.widgets', []);
    }

    public function test_overview_respects_personal_widget_toggles_and_isolates_users(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $superAdmin = $this->u('andi.pratama@bps.go.id');

        // Default: demografi gender & tren tampil + tombol Sesuaikan Ringkasan tampil; blok tersembunyi belum tampil
        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'overview']))
            ->assertOk()
            ->assertSee('id="overviewCustomizerBtn"', false)
            ->assertSee('id="overviewDemographicsSection"', false)
            ->assertSee('Rasio Gender Peserta Magang')
            ->assertSee('Tren Peserta Aktif Bulanan')
            ->assertDontSee('Distribusi Peserta per Fungsi')
            ->assertDontSee('Perlu Ditindaklanjuti');

        // Admin menyalakan division_load & todos, serta mematikan demographics & distributions
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'widgets' => [
                    'overview.division_load' => true,
                    'overview.todos' => true,
                    'overview.demographics' => false,
                    'overview.distributions' => false,
                ],
            ])
            ->assertOk();

        // Admin melihat konfigurasi barunya
        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'overview']))
            ->assertOk()
            ->assertSee('Distribusi Peserta per Fungsi')
            ->assertSee('Perlu Ditindaklanjuti')
            ->assertDontSee('id="overviewDemographicsSection"', false)
            ->assertDontSee('id="distAnalyticsSection"', false);

        // User lain (Super Admin) TIDAK terpengaruh (isolasi personal preference)
        $this->actingAs($superAdmin)
            ->get(route('dashboard', ['tab' => 'overview']))
            ->assertOk()
            ->assertSee('id="overviewDemographicsSection"', false)
            ->assertSee('id="distAnalyticsSection"', false)
            ->assertDontSee('Distribusi Peserta per Fungsi');
    }

    public function test_directory_and_module_analytics_strips_respect_query_gating_and_cross_filters(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');

        // 1. Kepala BPS mendapat role-based smart default (panel analitik aktif secara bawaan)
        $this->actingAs($kepala)
            ->get(route('dashboard', ['tab' => 'interns']))
            ->assertOk()
            ->assertSee('id="internsAnalyticsStrip"', false)
            ->assertSee('Rasio Gender Peserta');

        $this->actingAs($kepala)
            ->get(route('dashboard', ['tab' => 'projects']))
            ->assertOk()
            ->assertSee('id="projectsAnalyticsStrip"', false)
            ->assertSee('Distribusi Kategori Proyek');

        // 2. Admin bawaan: panel analitik direktori tertutup + query gating (analytics data = null)
        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'interns']))
            ->assertOk()
            ->assertViewHas('internAnalytics', null)
            ->assertSee('data-analytics-toggle-btn="interns"', false)
            ->assertDontSee('id="internsAnalyticsStrip"', false);

        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'projects']))
            ->assertOk()
            ->assertViewHas('projectAnalytics', null)
            ->assertSee('data-analytics-toggle-btn="projects"', false)
            ->assertDontSee('id="projectsAnalyticsStrip"', false);

        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'mentors']))
            ->assertOk()
            ->assertViewHas('mentorAnalytics', null)
            ->assertSee('data-analytics-toggle-btn="mentors"', false)
            ->assertDontSee('id="mentorsAnalyticsStrip"', false);

        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'logbooks']))
            ->assertOk()
            ->assertViewHas('logbookAnalytics', null)
            ->assertSee('data-analytics-toggle-btn="logbooks"', false)
            ->assertDontSee('id="logbooksAnalyticsStrip"', false);

        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'reviews']))
            ->assertOk()
            ->assertViewHas('reviewAnalytics', null)
            ->assertSee('data-analytics-toggle-btn="reviews"', false)
            ->assertDontSee('id="reviewsAnalyticsStrip"', false);

        // 3. Admin mengaktifkan seluruh panel analitik via preset executive
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), ['widget_preset' => 'executive'])
            ->assertOk();

        // Seluruh 5 modul kini menampilkan panel analitik dan data yang terhitung
        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'interns', 'filter_group' => 'all', 'filter_gender' => 'L']))
            ->assertOk()
            ->assertSee('id="internsAnalyticsStrip"', false)
            ->assertSee('Gender: Laki-laki')
            ->assertSee('Sebaran Tipe Institusi');

        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'projects']))
            ->assertOk()
            ->assertSee('id="projectsAnalyticsStrip"', false)
            ->assertSee('Distribusi Kategori Proyek')
            ->assertSee('Kolaborasi Tim vs Individu')
            ->assertSee('Teknologi Terpopuler');

        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'mentors']))
            ->assertOk()
            ->assertSee('id="mentorsAnalyticsStrip"', false)
            ->assertSee('Pemerataan Bimbingan per Divisi')
            ->assertSee('Utilisasi Pembimbing BPS');

        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'logbooks']))
            ->assertOk()
            ->assertSee('id="logbooksAnalyticsStrip"', false)
            ->assertSee('id="logbooksKpiGrid"', false)
            ->assertSee('Komposisi Kehadiran Bulanan')
            ->assertSee('Status Verifikasi Logbook');

        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'reviews']))
            ->assertOk()
            ->assertSee('id="reviewsAnalyticsStrip"', false)
            ->assertSee('Distribusi Predikat Evaluasi')
            ->assertSee('Capaian Rata-rata per Aspek');

        // 4. Mematikan 1 sub-grafik (mis. interns.institution_types) hanya menyembunyikan kartu tersebut
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), [
                'widgets' => ['interns.institution_types' => false],
            ])
            ->assertOk();

        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'interns']))
            ->assertOk()
            ->assertSee('id="internsAnalyticsStrip"', false)
            ->assertSee('id="internGenderChartCard"', false)
            ->assertDontSee('id="internInstTypeChartCard"', false);
    }
}
