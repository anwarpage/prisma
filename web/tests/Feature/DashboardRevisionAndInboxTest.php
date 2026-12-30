<?php

namespace Tests\Feature;

use App\Http\Controllers\DashboardController;
use App\Models\ActivityLog;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\Major;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardRevisionAndInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_async_json_logout_returns_redirect_flashes_toast_and_dashboard_prevents_bfcache(): void
    {
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();

        $dashResponse = $this->actingAs($admin)->get('/dashboard')->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashResponse->headers->get('Cache-Control'));
        $dashResponse->assertSee('id="modalLogout"', false)
            ->assertSee('id="logoutSubmitBtn"', false);

        $logoutRes = $this->actingAs($admin)
            ->postJson(route('logout'))
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'redirect' => route('login'),
            ]);

        $this->assertGuest();
        $this->assertStringContainsString($admin->name, (string) $logoutRes->json('message'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="loginToastStack"', false)
            ->assertDontSee('login-alert--ok', false);
    }

    public function test_overview_hides_deferred_widgets_for_all_three_roles_and_keeps_quota_in_settings(): void
    {
        $admin = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();
        $kepala = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        // Admin Administrasi & Kepala BPS: 4 blok tersembunyi di Ringkasan; kuota hanya dapat diatur Admin/Super Admin
        $this->actingAs($admin)->get('/dashboard?tab=overview')
            ->assertOk()
            ->assertDontSee('Distribusi Peserta per Fungsi')
            ->assertDontSee('Jalur Magang &amp; Skor Evaluasi', false)
            ->assertDontSee('Perlu Ditindaklanjuti')
            ->assertDontSee('Aktivitas Terbaru');

        $this->actingAs($admin)->get('/dashboard?tab=settings&section=office')
            ->assertOk()
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Master Divisi / Fungsi Penempatan')
            ->assertSee('id="settingsOfficeQuotaInput"', false)
            ->assertDontSee('id="modalOfficeQuota"', false);

        $this->actingAs($kepala)->get('/dashboard?tab=settings&section=office')
            ->assertOk()
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Mode Baca')
            ->assertDontSee('id="settingsOfficeQuotaInput"', false)
            ->assertDontSee('id="modalOfficeQuota"', false);

        // Pembimbing BPS: Perlu Ditindaklanjuti, Indeks Evaluasi, dan Aktivitas Terbaru tersembunyi
        $this->actingAs($mentor)->get('/dashboard?tab=overview')
            ->assertOk()
            ->assertSee('Peserta Bimbingan Saya')
            ->assertDontSee('Perlu Ditindaklanjuti')
            ->assertDontSee('Aktivitas Terbaru');

        // Peserta Magang: Tugas & Prioritas Saya, Jejak Aktivitas Saya, dan Indeks Evaluasi per Aspek tersembunyi
        $this->actingAs($intern)->get('/dashboard?tab=overview')
            ->assertOk()
            ->assertSee('Penempatan &amp; Dokumen Saya', false)
            ->assertSee('Pembimbing BPS')
            ->assertDontSee('Tugas &amp; Prioritas Saya', false)
            ->assertDontSee('Jejak Aktivitas Saya')
            ->assertDontSee('Indeks Evaluasi per Aspek');
    }

    public function test_inbox_read_unread_isolation_rbac_and_mark_all_read(): void
    {
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
        $kaspul = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia.putri@mhs.ulm.ac.id')->firstOrFail();

        $logByMentorForKaspul = ActivityLog::create([
            'actor_id' => $mentor->id,
            'intern_id' => $kaspul->internProfile->id,
            'mentor_id' => $mentor->mentorProfile->id,
            'category' => 'LOGBOOK',
            'action' => 'logbook_reviewed',
            'title' => 'Logbook Kaspul ditinjau pembimbing',
            'description' => 'Catatan pengujian inbox',
            'target_tab' => 'logbooks',
            'created_at' => now(),
        ]);

        // Mentor (pelaku sendiri) otomatis dianggap sudah baca; Admin & Kaspul melihat sebagai belum dibaca
        $this->assertTrue($logByMentorForKaspul->isReadBy($mentor));
        $this->assertFalse($logByMentorForKaspul->isReadBy($admin));
        $this->assertFalse($logByMentorForKaspul->isReadBy($kaspul));

        // Nadia tidak berhak menyentuh aktivitas milik Kaspul (403)
        $this->actingAs($nadia)
            ->patchJson(route('dashboard.activities.read', $logByMentorForKaspul), ['is_read' => true])
            ->assertForbidden();

        // Admin menandai dibaca -> status Admin jadi read, tetapi Kaspul tetap unread
        $this->actingAs($admin)
            ->patchJson(route('dashboard.activities.read', $logByMentorForKaspul), ['is_read' => true])
            ->assertOk()
            ->assertJson(['ok' => true, 'is_read' => true]);

        $this->assertSame(0, ActivityLog::unreadFor($admin)->whereKey($logByMentorForKaspul->id)->count());
        $this->assertSame(1, ActivityLog::unreadFor($kaspul)->whereKey($logByMentorForKaspul->id)->count());

        // Filter belum dibaca untuk Kaspul menampilkan aktivitas tersebut
        $this->actingAs($kaspul)
            ->get('/dashboard?tab=activities&view=history&filter_read=unread')
            ->assertOk()
            ->assertSee('Logbook Kaspul ditinjau pembimbing')
            ->assertSee('Tandai semua telah dibaca');

        // Kaspul klik Tandai semua telah dibaca -> unread menjadi 0
        $this->actingAs($kaspul)
            ->postJson(route('dashboard.activities.mark-all-read'))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 0]);

        $this->assertSame(0, ActivityLog::unreadFor($kaspul->fresh())->count());
    }

    public function test_inbox_deep_link_filters_and_context_banner_work(): void
    {
        $admin = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();

        $this->actingAs($admin)
            ->get('/dashboard?tab=interns&filter_group=active&filter_issue=incomplete&from_inbox=incomplete')
            ->assertOk()
            ->assertSee('Tindak Lanjut: Biodata Pendaftaran Belum Lengkap')
            ->assertSee('Kembali ke Inbox');

        $this->actingAs($admin)
            ->get('/dashboard?tab=settings&from_inbox=quota')
            ->assertOk()
            ->assertSee('Tindak Lanjut: Kuota Kapasitas Magang Kantor Penuh')
            ->assertSee('data-inbox-target="quota"', false);
    }

    public function test_pagination_option_a_first_covering_tier_enables_10_and_20_for_20_interns(): void
    {
        // Unit-check logika batas Opsi A
        $this->assertSame(10, DashboardController::maxPerPageOptionForTotal(5));
        $this->assertSame(10, DashboardController::maxPerPageOptionForTotal(10));
        $this->assertSame(20, DashboardController::maxPerPageOptionForTotal(15));
        $this->assertSame(20, DashboardController::maxPerPageOptionForTotal(20));
        $this->assertSame(50, DashboardController::maxPerPageOptionForTotal(21));
        $this->assertSame(100, DashboardController::maxPerPageOptionForTotal(120));

        // Buat total tepat 20 peserta (6 dari seeder + 14 tambahan)
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $institution = Institution::firstOrFail();
        $major = Major::firstOrFail();
        $existingCount = InternProfile::count();
        $needed = max(0, 20 - $existingCount);

        for ($i = 1; $i <= $needed; $i++) {
            $u = User::create([
                'name' => "Peserta Uji {$i}",
                'email' => "peserta.uji.{$i}@example.test",
                'password' => Hash::make('password'),
                'role' => 'INTERN',
                'is_active' => true,
            ]);
            InternProfile::create([
                'user_id' => $u->id,
                'institution_id' => $institution->id,
                'major_id' => $major->id,
                'admission_track' => 'KAMPUS_MANDIRI',
                'status' => 'ACTIVE',
                'start_date' => now()->subDays(10),
                'end_date' => now()->addDays(30),
                'submitted_at' => now(),
            ]);
        }

        $this->assertSame(20, InternProfile::count());

        // Untuk 20 data: 10 dan 20 aktif; 50 dan 100 disabled; meminta per_page=50 otomatis di-clamp ke 20
        $res = $this->actingAs($admin)
            ->get('/dashboard?tab=interns&filter_group=all&per_page=20')
            ->assertOk();

        $html = $res->getContent();
        $this->assertMatchesRegularExpression('/data-per-page="10"[^>]*aria-pressed="false"(?!.*disabled)/', $html);
        $this->assertMatchesRegularExpression('/data-per-page="20"[^>]*aria-pressed="true"/', $html);
        $this->assertMatchesRegularExpression('/data-per-page="50"[^>]*disabled/', $html);
        $this->assertMatchesRegularExpression('/data-per-page="100"[^>]*disabled/', $html);

        $clampedRes = $this->actingAs($admin)
            ->get('/dashboard?tab=interns&filter_group=all&per_page=50')
            ->assertOk();
        $this->assertSame(20, $clampedRes->viewData('interns')->perPage());
    }

    public function test_alumni_can_mark_own_inbox_activities_read_and_logbook_rejects_invalid_times(): void
    {
        $alumni = User::where('email', 'rizky.pratama@poliban.ac.id')->firstOrFail();
        $this->assertTrue($alumni->isLockedIntern());

        $logForAlumni = ActivityLog::create([
            'actor_id' => null,
            'intern_id' => $alumni->internProfile->id,
            'category' => 'ARCHIVE',
            'action' => 'letter_archived',
            'title' => 'Surat Keterangan Selesai diarsipkan',
            'target_tab' => 'archives',
            'created_at' => now(),
        ]);

        // Alumni tetap boleh menandai status baca notifikasi pribadinya (tidak kena 403), tapi tetap diblokir untuk ubah data magang
        $this->actingAs($alumni)
            ->patchJson(route('dashboard.activities.read', $logForAlumni), ['is_read' => true])
            ->assertOk()
            ->assertJson(['ok' => true, 'is_read' => true]);

        $this->actingAs($alumni)
            ->postJson(route('dashboard.activities.mark-all-read'))
            ->assertOk()
            ->assertJson(['ok' => true, 'unread_count' => 0]);

        $this->actingAs($alumni)
            ->post(route('dashboard.settings.update'), ['theme' => 'dark', 'font_scale' => 'normal'])
            ->assertForbidden();

        // Validasi jam logbook menolak jam mustahil (25:99) dan jam pulang <= jam masuk
        $this->travelTo('2026-12-10');
        $activeIntern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        $this->actingAs($activeIntern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-10',
            'attendance_status' => 'HADIR',
            'check_in_time' => '25:99',
            'check_out_time' => '16:00',
            'activity_title' => 'Uji validasi jam',
            'activity_description' => 'Menguji validasi jam masuk tidak valid pada logbook.',
        ])->assertSessionHasErrors('check_in_time');

        $this->actingAs($activeIntern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-10',
            'attendance_status' => 'HADIR',
            'check_in_time' => '16:00',
            'check_out_time' => '08:00',
            'activity_title' => 'Uji urutan jam',
            'activity_description' => 'Menguji jam pulang lebih awal daripada jam masuk.',
        ])->assertSessionHasErrors('check_out_time');
    }
}
