<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogbookRedesignWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function u(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_five_roles_side_nav_views_server_search_attendance_filter_and_calendar(): void
    {
        $this->travelTo('2026-12-14 10:00:00');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $kepala = User::where('role', User::ROLE_KEPALA_BPS)->firstOrFail();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $mentor = User::where('role', User::ROLE_MENTOR)->firstOrFail();
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // 1. Staff mendapatkan Side-Nav kiri (db-settings-nav) & label baru "Logbook Harian" + Centered Modal (tanpa db-drawer)
        $this->actingAs($superAdmin)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertSee('Logbook Harian')
            ->assertSee('class="db-settings-nav"', false)
            ->assertSee('Daftar Harian')
            ->assertSee('Kalender')
            ->assertSee('Rekap Peserta')
            ->assertSee('Belum Mengisi')
            ->assertDontSee('db-drawer__panel', false)
            ->assertDontSee('modalLogbookReview', false);

        // KPI tidak tampil permanen untuk Admin operasional bila toggle Analitik mati, tetapi muncul untuk Kepala BPS (default analitik aktif)
        $this->actingAs($admin)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertDontSee('id="logbooksKpiGrid"', false);

        $this->actingAs($kepala)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertSee('id="logbooksKpiGrid"', false)
            ->assertSee('class="db-metrics"', false);

        // Kepala BPS dapat mengakses Rekap Peserta, Belum Mengisi, dan Kalender Peserta
        $this->actingAs($kepala)
            ->get('/dashboard?tab=logbooks&view=summary&month=2026-12')
            ->assertOk()
            ->assertSee('Rekap Logbook per Peserta')
            ->assertSee('Terlewat');

        $this->actingAs($kepala)
            ->get('/dashboard?tab=logbooks&view=missing&month=2026-12')
            ->assertOk()
            ->assertSee('Belum Mengisi Hari Ini');

        $this->actingAs($kepala)
            ->get('/dashboard?tab=logbooks&view=calendar&month=2026-12&filter_intern='.$intern->internProfile->id)
            ->assertOk()
            ->assertSee('Kalender Logbook')
            ->assertSee('class="db-card db-lcal"', false);

        // Mentor murni default ke view=queue (Perlu Verifikasi)
        $this->actingAs($mentor)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertViewHas('logbookView', 'queue')
            ->assertSee('Perlu Verifikasi')
            ->assertSee('class="db-settings-nav"', false);

        // Intern tetap full-width (tanpa side-nav) dan bisa membuka tampilan Kalender
        $this->actingAs($intern)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertDontSee('class="db-settings-nav"', false)
            ->assertSee('Kalender');

        $this->actingAs($intern)
            ->get('/dashboard?tab=logbooks&view=calendar&month=2026-12')
            ->assertOk()
            ->assertSee('Kalender Logbook')
            ->assertSee('class="db-card db-lcal"', false);

        // 2. Server-side search (?q=) dan filter kehadiran (?filter_attendance=) bekerja lintas data
        $uniqueTitle = 'Validasi Kuesioner Susenas Blok Khusus 999';
        DailyLogbook::create([
            'intern_id' => $intern->internProfile->id,
            'log_date' => '2026-12-14',
            'attendance_status' => 'DINAS_LUAR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => $uniqueTitle,
            'activity_description' => 'Melakukan pengecekan lapangan bersama tim statistik sosial.',
            'output_result' => '12 rumah tangga terdata',
            'approval_status' => 'PENDING',
        ]);

        $this->actingAs($admin)
            ->get('/dashboard?tab=logbooks&view=entries&month=2026-12&filter_attendance=DINAS_LUAR&q=Susenas+Blok+Khusus+999')
            ->assertOk()
            ->assertSee($uniqueTitle);

        $this->actingAs($admin)
            ->get('/dashboard?tab=logbooks&view=entries&month=2026-12&filter_attendance=SAKIT&q=Susenas+Blok+Khusus+999')
            ->assertOk()
            ->assertDontSee($uniqueTitle);
    }

    public function test_prevent_overwrite_immutable_approved_delete_audit_log_and_selective_bulk_approve(): void
    {
        $this->travelTo('2026-12-14 10:00:00');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $mentor = $intern->internProfile->mentor->user;

        $entry1 = DailyLogbook::create([
            'intern_id' => $intern->internProfile->id,
            'log_date' => '2026-12-12',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Logbook Satu untuk Selective Approve',
            'activity_description' => 'Mengolah data indikator ekonomi daerah secara mendalam.',
            'output_result' => 'Tabel ringkasan selesai',
            'approval_status' => 'PENDING',
        ]);

        $entry2 = DailyLogbook::create([
            'intern_id' => $intern->internProfile->id,
            'log_date' => '2026-12-13',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Logbook Dua Tetap Pending',
            'activity_description' => 'Menyusun dokumentasi alur kerja pengolahan data.',
            'output_result' => 'Draft dokumentasi selesai',
            'approval_status' => 'PENDING',
        ]);

        // 1. prevent_overwrite=1 menolak silent overwrite pada tanggal yang sudah tercatat
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'prevent_overwrite' => 1,
            'log_date' => '2026-12-12',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Judul Pengganti Tidak Sengaja',
            'activity_description' => 'Seharusnya ditolak agar tidak menimpa data lama.',
            'output_result' => 'Tidak boleh tersimpan',
        ])->assertSessionHasErrors('log_date');

        $this->assertSame('Logbook Satu untuk Selective Approve', $entry1->fresh()->activity_title);

        // 2. Selective bulk approve hanya menyetujui ID yang dipilih mentor
        $this->actingAs($mentor)->post(route('dashboard.logbooks.bulk-approve'), [
            'month' => '2026-12',
            'view' => 'queue',
            'logbook_ids' => [$entry1->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame('APPROVED', $entry1->fresh()->approval_status);
        $this->assertSame('PENDING', $entry2->fresh()->approval_status);

        // 3. Logbook APPROVED bersifat immutable — tidak dapat dihapus bahkan oleh Super Admin
        $this->actingAs($superAdmin)
            ->delete(route('dashboard.logbooks.destroy', $entry1))
            ->assertForbidden();
        $this->assertDatabaseHas('daily_logbooks', ['id' => $entry1->id]);

        // 4. Penghapusan logbook PENDING tetap diizinkan untuk pemilik & tercatat di ActivityLog
        $this->actingAs($intern)
            ->delete(route('dashboard.logbooks.destroy', $entry2))
            ->assertRedirect();
        $this->assertDatabaseMissing('daily_logbooks', ['id' => $entry2->id]);
        $this->assertDatabaseHas('activity_logs', [
            'category' => 'LOGBOOK',
            'action' => 'logbook_deleted',
            'intern_id' => $intern->internProfile->id,
        ]);
    }

    public function test_configurable_submission_window_option_3a_late_handling_and_low_friction_izin(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $mentor = $intern->internProfile->mentor->user;

        // 1. Admin mengatur jam buka-tutup pengisian (08:00 - 16:00) dan toleransi susulan H+2
        $this->actingAs($admin)->patch(route('dashboard.settings.policies.update'), [
            'evaluation_open_days' => 7,
            'evaluation_min_tail_days' => 14,
            'ending_soon_days' => 7,
            'workday_start' => '08:00',
            'workday_end' => '16:00',
            'logbook_open_time' => '08:00',
            'logbook_close_time' => '16:00',
            'logbook_grace_days' => 2,
        ])->assertRedirect();

        $policies = AppSetting::internshipPolicies();
        $this->assertSame('08:00', $policies['logbook_open_time']);
        $this->assertSame('16:00', $policies['logbook_close_time']);
        $this->assertSame(2, $policies['logbook_grace_days']);

        // Di luar jendela (pukul 18:30) pengisian baru ditolak
        $this->travelTo('2026-12-18 18:30:00');
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-18',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Coba isi di luar jam',
            'activity_description' => 'Seharusnya ditolak karena jendela tutup jam 16:00.',
            'output_result' => 'Ditolak',
        ])->assertSessionHasErrors('log_date');

        // Admin membuka pengisian 00:01 - 23:59 -> pukul 18:30 kini diizinkan
        $this->actingAs($admin)->patch(route('dashboard.settings.policies.update'), [
            'evaluation_open_days' => 7,
            'evaluation_min_tail_days' => 14,
            'ending_soon_days' => 7,
            'workday_start' => '08:00',
            'workday_end' => '16:00',
            'logbook_open_time' => '00:01',
            'logbook_close_time' => '23:59',
            'logbook_grace_days' => 2,
        ])->assertRedirect();

        // 2. Low-friction IZIN/SAKIT tidak memaksa kolom output_result
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-18',
            'attendance_status' => 'SAKIT',
            'activity_title' => 'Sakit demam ringan',
            'activity_description' => 'Beristirahat di rumah dan sudah melapor kepada pembimbing BPS.',
        ])->assertSessionHasNoErrors();

        $sickEntry = DailyLogbook::where('intern_id', $intern->internProfile->id)
            ->whereDate('log_date', '2026-12-18')
            ->firstOrFail();
        $this->assertNull($sickEntry->output_result);
        $this->assertFalse($sickEntry->is_late_submission);

        // 3. Opsi 3A: Isi susulan dalam grace period (H+2: tgl 16 Des saat hari ini 18 Des)
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-16',
            'attendance_status' => 'HADIR',
            'check_in_time' => '07:45',
            'check_out_time' => '16:30',
            'activity_title' => 'Susulan dalam batas toleransi',
            'activity_description' => 'Menyelesaikan pembersihan dataset Susenas dan membuat laporan.',
            'output_result' => '15 tabel terverifikasi',
        ])->assertSessionHasNoErrors();

        $graceEntry = DailyLogbook::where('intern_id', $intern->internProfile->id)
            ->whereDate('log_date', '2026-12-16')
            ->firstOrFail();
        $this->assertTrue($graceEntry->is_late_submission);
        $this->assertSame(2, $graceEntry->late_days);
        $this->assertFalse($graceEntry->requires_manual_review);

        // 4. Opsi 3A: Isi susulan MELEWATI grace period (H+5: tgl 13 Des saat hari ini 18 Des) -> WAJIB late_reason
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-13',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Susulan lewat batas tanpa alasan',
            'activity_description' => 'Mengikuti pendampingan lapangan di kecamatan.',
            'output_result' => 'Laporan lapangan',
        ])->assertSessionHasErrors('late_reason');

        // Dengan late_reason valid -> berhasil tersimpan dengan requires_manual_review=true
        $this->actingAs($intern)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-13',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Susulan lewat batas dengan alasan',
            'activity_description' => 'Mengikuti pendampingan lapangan di kecamatan sampai sore.',
            'output_result' => '10 titik sampel terdata',
            'late_reason' => 'Kendala jaringan selama kegiatan lapangan di kecamatan sehingga baru bisa mengunggah hari ini.',
        ])->assertSessionHasNoErrors();

        $manualEntry = DailyLogbook::where('intern_id', $intern->internProfile->id)
            ->whereDate('log_date', '2026-12-13')
            ->firstOrFail();
        $this->assertTrue($manualEntry->is_late_submission);
        $this->assertSame(5, $manualEntry->late_days);
        $this->assertTrue($manualEntry->requires_manual_review);

        // 5. Bulk approve WAJIB melewati entri requires_manual_review=true, tetapi menyetujui entri reguler
        $this->actingAs($mentor)->post(route('dashboard.logbooks.bulk-approve'), [
            'month' => '2026-12',
            'intern_id' => $intern->internProfile->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame('APPROVED', $graceEntry->fresh()->approval_status);
        $this->assertSame('PENDING', $manualEntry->fresh()->approval_status);

        // Review manual satu per satu berhasil menyetujui entri susulan lewat batas
        $this->actingAs($mentor)->patch(route('dashboard.logbooks.review', $manualEntry), [
            'approval_status' => 'APPROVED',
            'mentor_note' => 'Alasan dapat diterima, kegiatan lapangan terkonfirmasi.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', $manualEntry->fresh()->approval_status);
    }
}
