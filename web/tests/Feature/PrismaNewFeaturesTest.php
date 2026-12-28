<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DailyLogbook;
use App\Models\InternMentorHistory;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\ProjectMilestone;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PrismaNewFeaturesTest extends TestCase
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

    public function test_mentor_only_sees_current_and_former_mentored_interns_and_history_persists_on_reassignment(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentorHendra = $this->u('hendra.wijaya@bps.go.id'); // pure MENTOR membimbing Salsabila
        $mentorRina = $this->u('rina.wulandari@bps.go.id');     // pure MENTOR membimbing Nadia
        $salsabila = $this->u('salsabila@uniska-bjm.ac.id')->internProfile;
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id')->internProfile;
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id')->internProfile;

        // 1. Tab Data Peserta hanya menampilkan peserta bimbingan mentor murni
        $hendraInternsRes = $this->actingAs($mentorHendra)->get('/dashboard?tab=interns&filter_group=all')->assertOk();
        $hendraInternNames = $hendraInternsRes->viewData('interns')->pluck('user.name')->all();
        $this->assertEqualsCanonicalizing(['Salsabila Humaira'], $hendraInternNames);
        $this->assertNotContains('Nadia Putri Azzahra', $hendraInternNames);

        // Mentor Rina tidak bisa membuka detail, CV, atau logbook PDF milik Kaspul (bukan bimbingannya)
        $this->actingAs($mentorRina)->get(route('dashboard.interns.show', $kaspul))->assertForbidden();
        $this->actingAs($mentorRina)->get(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $kaspul->id]))->assertForbidden();
        $this->actingAs($mentorRina)->get(route('dashboard.logbooks.pdf', ['intern_id' => $kaspul->id, 'month' => '2026-12']))->assertForbidden();

        // Surat khusus Nadia tidak bisa diakses Mentor Hendra, namun bisa diakses Mentor Rina
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-KHUSUS-NADIA/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $nadia->institution_id,
            'letter_date' => '2026-10-01',
            'intern_ids' => [$nadia->id],
            'pdf_file' => UploadedFile::fake()->create('nadia.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $nadiaLetter = InternshipLetter::where('letter_number', 'B-KHUSUS-NADIA/2026')->firstOrFail();
        $this->actingAs($mentorHendra)->get(route('dashboard.archives.download', ['type' => 'letter', 'id' => $nadiaLetter->id]))->assertForbidden();
        $this->actingAs($mentorRina)->get(route('dashboard.archives.download', ['type' => 'letter', 'id' => $nadiaLetter->id]))->assertOk();

        // 2. Admin Administrasi memindahkan Salsabila dari Mentor Hendra ke Mentor Rina
        $this->actingAs($admin)->post(route('dashboard.mentors.assign'), [
            'mentor_id' => $mentorRina->mentorProfile->id,
            'intern_ids' => [$salsabila->id],
        ])->assertRedirect();

        $salsabila->refresh();
        $this->assertSame($mentorRina->mentorProfile->id, $salsabila->mentor_id);

        // Riwayat penugasan tercatat di intern_mentor_histories
        $this->assertTrue(
            InternMentorHistory::where('intern_id', $salsabila->id)
                ->where('mentor_id', $mentorHendra->mentorProfile->id)
                ->whereNotNull('unassigned_at')
                ->exists()
        );
        $this->assertTrue(
            InternMentorHistory::where('intern_id', $salsabila->id)
                ->where('mentor_id', $mentorRina->mentorProfile->id)
                ->whereNull('unassigned_at')
                ->exists()
        );

        // 3. Mentor Hendra (mantan pembimbing) TETAP bisa melihat riwayat Salsabila secara baca-saja, namun tidak bisa mengubah biodata
        $this->actingAs($mentorHendra)->get(route('dashboard.interns.show', $salsabila))
            ->assertOk()
            ->assertSee('Riwayat Bimbingan (Mode Baca)');
        $this->actingAs($mentorHendra)->get(route('dashboard.logbooks.pdf', ['intern_id' => $salsabila->id, 'month' => '2026-12']))
            ->assertOk();
        $this->actingAs($mentorHendra)->patch(route('dashboard.interns.metadata', $salsabila), ['phone' => '0811111'])
            ->assertForbidden();

        // 4. Mentor Rina (pembimbing baru) sekarang bisa membuka detail Salsabila
        $this->actingAs($mentorRina)->get(route('dashboard.interns.show', $salsabila))
            ->assertOk()
            ->assertDontSee('Riwayat Bimbingan (Mode Baca)');
    }

    public function test_hybrid_letter_archive_supports_pdf_gdrive_and_both(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $instId = $kaspul->internProfile->institution_id;

        // 1. Gagal jika tidak ada PDF maupun tautan Google Drive
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-EMPTY/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $instId,
            'letter_date' => '2026-12-10',
        ])->assertSessionHasErrors(['pdf_file', 'external_url']);

        // 2. Tolak URL non-Google Drive atau non-HTTPS
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-EVIL/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $instId,
            'letter_date' => '2026-12-10',
            'external_url' => 'https://evil.example.com/file.pdf',
        ])->assertSessionHasErrors('external_url');

        // 3. Simpan arsip surat khusus Link Google Drive saja (tanpa file PDF)
        $driveUrl = 'https://drive.google.com/file/d/1AbCdEfGhIjKlMnOpQrStUvWxYz/view';
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-GDRIVE-01/BPS/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $instId,
            'letter_date' => '2026-12-10',
            'intern_ids' => [$kaspul->internProfile->id],
            'external_url' => $driveUrl,
        ])->assertSessionHasNoErrors();

        $driveLetter = InternshipLetter::where('letter_number', 'B-GDRIVE-01/BPS/2026')->firstOrFail();
        $this->assertNull($driveLetter->file_path);
        $this->assertSame($driveUrl, $driveLetter->external_url);
        $this->assertSame('GDRIVE', $driveLetter->storage_mode);

        // Preview PDF lokal untuk surat GDrive-only mengembalikan 404 rapi (bukan 500)
        $this->actingAs($admin)->get(route('dashboard.archives.preview', ['type' => 'letter', 'id' => $driveLetter->id]))
            ->assertNotFound();

        // Tab Arsip menampilkan tombol Buka Drive
        $this->actingAs($kaspul)->get('/dashboard?tab=archives')
            ->assertOk()
            ->assertSee('B-GDRIVE-01/BPS/2026')
            ->assertSee('Google Drive')
            ->assertSee($driveUrl);

        // 4. Simpan arsip Hybrid (PDF + Google Drive sekaligus) lalu hapus PDF lokal saja -> berubah menjadi GDRIVE
        $this->actingAs($kaspul)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-HYBRID-02/2026',
            'type' => 'LAINNYA',
            'letter_date' => '2026-12-10',
            'pdf_file' => UploadedFile::fake()->create('hybrid.pdf', 20, 'application/pdf'),
            'external_url' => 'https://docs.google.com/document/d/999/edit',
        ])->assertSessionHasNoErrors();

        $hybridLetter = InternshipLetter::where('letter_number', 'B-HYBRID-02/2026')->firstOrFail();
        $this->assertSame('HYBRID', $hybridLetter->storage_mode);
        $this->assertNotNull($hybridLetter->file_path);
        $this->assertNotNull($hybridLetter->external_url);

        $this->actingAs($kaspul)->patch(route('dashboard.letters.update', $hybridLetter), [
            'letter_number' => 'B-HYBRID-02/2026',
            'type' => 'LAINNYA',
            'letter_date' => '2026-12-10',
            'remove_pdf' => 1,
            'external_url' => 'https://docs.google.com/document/d/999/edit',
        ])->assertSessionHasNoErrors();

        $hybridLetter->refresh();
        $this->assertNull($hybridLetter->file_path);
        $this->assertSame('GDRIVE', $hybridLetter->storage_mode);
    }

    public function test_daily_logbook_workflow_approval_and_monthly_pdf_export(): void
    {
        $this->travelTo('2026-12-11');

        $admin = $this->u('ahmad.zaki@bps.go.id');
        $mentorAndi = $this->u('andi.pratama@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $rizkyAlumni = $this->u('rizky.pratama@poliban.ac.id');

        // 1. Peserta tidak boleh mengisi tanggal di masa depan
        $this->actingAs($kaspul)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-15',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'activity_title' => 'Masa depan',
            'activity_description' => 'Tidak boleh dicatat sebelum harinya tiba.',
        ])->assertSessionHasErrors('log_date');

        // 2. Peserta mencatat absen & logbook hari ini
        $this->actingAs($kaspul)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-11',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Implementasi fitur absen logbook harian',
            'activity_description' => 'Membangun form absen harian, verifikasi pembimbing, dan template cetak PDF bulanan.',
            'output_result' => 'Modul logbook & PDF bulanan lulus uji',
        ])->assertSessionHasNoErrors();

        $entry = DailyLogbook::where('intern_id', $kaspul->internProfile->id)
            ->whereDate('log_date', '2026-12-11')
            ->firstOrFail();
        $this->assertSame('PENDING', $entry->approval_status);

        // 3. Pembimbing lain ditolak saat mencoba verifikasi
        $this->actingAs($mentorRina)->patch(route('dashboard.logbooks.review', $entry), [
            'approval_status' => 'APPROVED',
        ])->assertForbidden();

        // 4. Pembimbing meminta revisi (wajib catatan) lalu peserta memperbarui & pembimbing menyetujui
        $this->actingAs($mentorAndi)->patch(route('dashboard.logbooks.review', $entry), [
            'approval_status' => 'REVISION',
        ])->assertSessionHasErrors('mentor_note');

        $this->actingAs($mentorAndi)->patch(route('dashboard.logbooks.review', $entry), [
            'approval_status' => 'REVISION',
            'mentor_note' => 'Tambahkan jumlah kasus uji yang dijalankan.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('REVISION', $entry->fresh()->approval_status);

        $this->actingAs($kaspul)->patch(route('dashboard.logbooks.update', $entry), [
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:15',
            'activity_title' => 'Implementasi fitur absen logbook harian (revisi)',
            'activity_description' => 'Membangun form absen harian, verifikasi pembimbing, dan 15 kasus uji otomatis.',
            'output_result' => '15 test kasus lulus',
        ])->assertSessionHasNoErrors();
        $this->assertSame('PENDING', $entry->fresh()->approval_status);

        // Bulk approve oleh pembimbing untuk bulan 2026-12
        $this->actingAs($mentorAndi)->post(route('dashboard.logbooks.bulk-approve'), [
            'month' => '2026-12',
            'intern_id' => $kaspul->internProfile->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', $entry->fresh()->approval_status);

        // Logbook yang sudah disetujui terkunci dari edit/hapus peserta
        $this->actingAs($kaspul)->patch(route('dashboard.logbooks.update', $entry), [
            'attendance_status' => 'IZIN',
            'activity_title' => 'Coba ubah',
            'activity_description' => 'Seharusnya ditolak karena sudah approved.',
        ])->assertForbidden();
        $this->actingAs($kaspul)->delete(route('dashboard.logbooks.destroy', $entry))->assertForbidden();

        // 5. Download PDF bulanan berhasil untuk Peserta, Pembimbingnya, dan Super Admin (valid binary %PDF)
        $pdfRes = $this->actingAs($kaspul)->get(route('dashboard.logbooks.pdf', ['month' => '2026-12']));
        $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        $this->actingAs($mentorAndi)->get(route('dashboard.logbooks.pdf', ['intern_id' => $kaspul->internProfile->id, 'month' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($admin)->get(route('dashboard.logbooks.pdf', ['intern_id' => $kaspul->internProfile->id, 'month' => '2026-12']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // 6. Alumni terkunci dari input baru namun tetap bisa mengunduh PDF bulanan miliknya
        $this->actingAs($rizkyAlumni)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-09-10',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'activity_title' => 'Uji alumni',
            'activity_description' => 'Alumni tidak bisa mengisi logbook baru.',
        ])->assertForbidden();
        $this->actingAs($rizkyAlumni)->get(route('dashboard.logbooks.pdf', ['month' => '2026-09']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_project_milestones_immutable_history_and_unified_activity_center(): void
    {
        $admin = $this->u('ahmad.zaki@bps.go.id');
        $mentorAndi = $this->u('andi.pratama@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $project = InternProject::where('intern_id', $kaspul->internProfile->id)->firstOrFail();

        // 1. Tambah milestone, ubah status ke DONE, dan pastikan riwayat & progres tercatat
        $this->actingAs($kaspul)->post(route('dashboard.projects.milestones.store', $project), [
            'title' => 'Integrasi Export PDF Bulanan',
            'description' => 'Menghubungkan DomPDF ke controller logbook.',
            'target_date' => '2026-12-18',
            'status' => 'IN_PROGRESS',
            'progress_percent' => 60,
        ])->assertSessionHasNoErrors();

        $milestone = ProjectMilestone::where('project_id', $project->id)
            ->where('title', 'Integrasi Export PDF Bulanan')
            ->firstOrFail();

        // Mentor lain tidak boleh mengubah milestone proyek bimbingan Andi
        $this->actingAs($mentorRina)->patch(route('dashboard.projects.milestones.update', [$project, $milestone]), [
            'status' => 'DONE',
        ])->assertForbidden();

        // Kaspul menandai milestone selesai
        $this->actingAs($kaspul)->patch(route('dashboard.projects.milestones.update', [$project, $milestone]), [
            'status' => 'DONE',
            'note' => 'PDF sudah teruji di semua role.',
        ])->assertSessionHasNoErrors();

        $milestone->refresh();
        $this->assertSame('DONE', $milestone->status);
        $this->assertSame(100, $milestone->progress_percent);
        $this->assertNotNull($milestone->completed_at);

        // Riwayat proyek menyimpan event MILESTONE_ADDED dan MILESTONE_COMPLETED secara immutable
        $eventTypes = $project->histories()->pluck('event_type')->all();
        $this->assertContains('MILESTONE_ADDED', $eventTypes);
        $this->assertContains('MILESTONE_COMPLETED', $eventTypes);

        // 2. Review proyek mencatat histori revisi & persetujuan tanpa menimpa histori lama
        $this->actingAs($mentorAndi)->patch(route('dashboard.projects.review', $project), [
            'status' => 'REVISION',
            'reviewer_note' => 'Lengkapi dokumentasi API endpoint.',
        ])->assertSessionHasNoErrors();
        $this->actingAs($mentorAndi)->patch(route('dashboard.projects.review', $project), [
            'status' => 'APPROVED',
            'reviewer_note' => 'Sudah lengkap dan disetujui.',
        ])->assertSessionHasNoErrors();

        $notes = $project->histories()->pluck('note')->filter()->values()->all();
        $this->assertContains('Lengkapi dokumentasi API endpoint.', $notes);
        $this->assertContains('Sudah lengkap dan disetujui.', $notes);

        // 3. Halaman Pusat Aktivitas & Tindak Lanjut (tab=activities) ter-render untuk semua peran dan ter-scope ketat
        foreach ([$admin, $mentorAndi, $kaspul] as $actor) {
            $this->actingAs($actor)->get('/dashboard?tab=activities&view=todos')
                ->assertOk()
                ->assertSee('Aktivitas &amp; Tindak Lanjut', false);
            $this->actingAs($actor)->get('/dashboard?tab=activities&view=history')
                ->assertOk()
                ->assertSee('Integrasi Export PDF Bulanan');
            $this->actingAs($actor)
                ->withHeader('X-Prisma-Partial', '1')
                ->get('/dashboard?tab=activities')
                ->assertOk()
                ->assertSee('data-tab="activities"', false);
        }

        // Mentor Rina TIDAK melihat log aktivitas milik Kaspul di tab Aktivitas
        $this->actingAs($mentorRina)->get('/dashboard?tab=activities&view=history')
            ->assertOk()
            ->assertDontSee('Integrasi Export PDF Bulanan');

        // ActivityLog benar-benar tercatat di database
        $this->assertTrue(ActivityLog::where('category', 'MILESTONE')->where('action', 'milestone_completed')->exists());
    }
}
