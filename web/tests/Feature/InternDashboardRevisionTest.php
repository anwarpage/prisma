<?php

namespace Tests\Feature;

use App\Models\DailyLogbook;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternDashboardRevisionTest extends TestCase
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

    public function test_intern_overview_renders_vertical_timeline_card_with_clear_copy_and_descriptions(): void
    {
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $this->actingAs($kaspul)
            ->get('/dashboard?tab=overview')
            ->assertOk()
            ->assertSee('id="internTimelineCard"', false)
            ->assertSee('class="db-timeline"', false)
            ->assertSee('Tahapan Magang Anda')
            ->assertSee('Profil &amp; Biodata Lengkap', false)
            ->assertSee('Dokumen Administrasi Lengkap')
            ->assertSee('Pelaksanaan Magang Aktif')
            ->assertSee('Evaluasi &amp; Umpan Balik', false)
            ->assertSee('Magang Selesai (Alumni)')
            ->assertSee('Kelola di Akun Saya')
            ->assertDontSee('Akun dibuat')
            ->assertDontSee('Data &amp; dokumen', false);
    }

    public function test_intern_profile_is_complete_supports_cv_upload_and_removes_redundant_detail_modal(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $intern = $kaspul->internProfile;

        // 1. Akun Saya peserta lengkap (biodata, CV, pembimbing, arsip surat, keamanan akun)
        $this->actingAs($kaspul)
            ->get('/dashboard?tab=profile')
            ->assertOk()
            ->assertSee('Kelengkapan Profil')
            ->assertSee('Biodata, Akademik &amp; Berkas CV', false)
            ->assertSee('Berkas Curriculum Vitae (CV)')
            ->assertSee('name="cv_file"', false)
            ->assertSee('Penempatan &amp; Arsip Surat', false)
            ->assertSee('Keamanan &amp; Kredensial Akun', false);

        // 2. Peserta dapat mengunggah dan mengganti CV PDF langsung dari Akun Saya; file lama terhapus
        $this->actingAs($kaspul)
            ->post(route('dashboard.profile.update'), [
                'name' => $kaspul->name,
                'phone' => '081234567890',
                'gender' => 'L',
                'birth_place' => 'Martapura',
                'birth_date' => '2003-05-10',
                'semester' => 7,
                'address' => 'Jl. A. Yani Km 36 Martapura',
                'emergency_contact_name' => 'Budi (Ayah)',
                'emergency_contact_phone' => '081299887766',
                'cv_file' => UploadedFile::fake()->create('cv-v1.pdf', 120, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $firstCv = $intern->fresh()->cv_file_path;
        $this->assertNotNull($firstCv);
        Storage::disk('local')->assertExists($firstCv);

        $this->actingAs($kaspul)
            ->post(route('dashboard.profile.update'), [
                'name' => $kaspul->name,
                'phone' => '081234567890',
                'gender' => 'L',
                'cv_file' => UploadedFile::fake()->create('cv-v2.pdf', 150, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $secondCv = $intern->fresh()->cv_file_path;
        $this->assertNotSame($firstCv, $secondCv);
        Storage::disk('local')->assertMissing($firstCv);
        Storage::disk('local')->assertExists($secondCv);

        // 3. Halaman detail peserta tidak lagi merender modal Edit Biodata redundan untuk role peserta
        $this->actingAs($kaspul)
            ->get(route('dashboard.interns.show', $intern))
            ->assertOk()
            ->assertSee('Kelola di Akun Saya')
            ->assertDontSee('id="modalEditInternBiodata"', false);

        // 4. Admin Administrasi masih bisa menggunakan modal Edit Biodata, sedangkan Kepala BPS read-only
        $this->actingAs($admin)
            ->get(route('dashboard.interns.show', $intern))
            ->assertOk()
            ->assertSee('id="modalEditInternBiodata"', false);

        $this->actingAs($kepala)
            ->get(route('dashboard.interns.show', $intern))
            ->assertOk()
            ->assertDontSee('id="modalEditInternBiodata"', false);
    }

    public function test_logbook_single_metrics_strict_required_fields_optional_photo_detail_revision_and_month_export(): void
    {
        $this->travelTo('2026-12-14');

        $admin = $this->u('ahmad.zaki@bps.go.id');
        $mentorAndi = $this->u('andi.pratama@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id');
        $rizkyAlumni = $this->u('rizky.pratama@poliban.ac.id');

        // 1. Halaman logbook menampilkan modal detail terpusat, modal unduh pilih bulan, dan metrik opsional via toggle Analitik
        $this->actingAs($kaspul)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertDontSee('id="logbooksKpiGrid"', false)
            ->assertSee('id="modalLogbookDetail"', false)
            ->assertSee('id="modalLogbookExport"', false)
            ->assertSee('enctype="multipart/form-data"', false);

        // Saat Analitik diaktifkan, kartu metrik reusable tampil dengan label tunggal "Hadir"
        $this->actingAs($kaspul)
            ->postJson(route('dashboard.settings.update'), ['widgets' => ['logbooks.analytics' => true]])
            ->assertOk();

        $this->actingAs($kaspul->fresh())
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertSee('id="logbooksKpiGrid"', false)
            ->assertSee('Total Catatan')
            ->assertSee('>Hadir<', false)
            ->assertDontSee('Hadir &amp; Dinas Luar', false)
            ->assertDontSee('Disetujui / Revisi');

        // 2. Validasi ketat: jam pulang dan luaran wajib diisi untuk HADIR
        $this->actingAs($kaspul)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-14',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'activity_title' => 'Pengujian form wajib logbook',
            'activity_description' => 'Memastikan tidak ada kolom wajib yang boleh dikosongkan pada form absen.',
        ])->assertSessionHasErrors(['check_out_time', 'output_result']);

        // Low-friction IZIN: tidak memaksa kolom luaran (output_result opsional), tetapi uraian tetap wajib
        $this->actingAs($kaspul)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-14',
            'attendance_status' => 'IZIN',
            'activity_title' => 'Izin bimbingan skripsi di kampus',
            'activity_description' => 'Singkat',
        ])->assertSessionHasErrors(['activity_description']);

        // 3. Simpan logbook lengkap + foto dokumentasi opsional
        $this->actingAs($kaspul)->post(route('dashboard.logbooks.store'), [
            'log_date' => '2026-12-14',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:15',
            'activity_title' => 'Penyusunan dokumentasi uji logbook',
            'activity_description' => 'Melakukan pengujian antarmuka, validasi form, dan ekspor PDF bulanan bersama tim.',
            'output_result' => 'Laporan hasil pengujian UI/UX dan fungsional selesai',
            'photo_file' => UploadedFile::fake()->image('kegiatan-1.jpg', 320, 240),
        ])->assertSessionHasNoErrors();

        $entry = DailyLogbook::where('intern_id', $kaspul->internProfile->id)
            ->whereDate('log_date', '2026-12-14')
            ->firstOrFail();

        $firstPhoto = $entry->photo_path;
        $this->assertNotNull($firstPhoto);
        $this->assertStringStartsWith('private/logbooks/', $firstPhoto);
        Storage::disk('local')->assertExists($firstPhoto);

        // RBAC foto dokumentasi logbook: pemilik, pembimbingnya, dan Super Admin boleh akses; pihak lain 403
        $photoRoute = route('dashboard.photos.show', ['type' => 'logbook', 'id' => $entry->id]);
        $this->actingAs($kaspul)->get($photoRoute)->assertOk();
        $this->actingAs($mentorAndi)->get($photoRoute)->assertOk();
        $this->actingAs($admin)->get($photoRoute)->assertOk();
        $this->actingAs($nadia)->get($photoRoute)->assertForbidden();
        $this->actingAs($mentorRina)->get($photoRoute)->assertForbidden();

        // 4. Pembimbing meminta revisi -> banner & tombol revisi tampil jelas -> peserta kirim revisi + hapus foto
        $this->actingAs($mentorAndi)->patch(route('dashboard.logbooks.review', $entry), [
            'approval_status' => 'REVISION',
            'mentor_note' => 'Sertakan rincian jumlah skenario uji yang lulus.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($kaspul)
            ->get('/dashboard?tab=logbooks&month=2026-12')
            ->assertOk()
            ->assertSee('logbook perlu direvisi')
            ->assertSee('Catatan Revisi Pembimbing')
            ->assertSee('>Revisi<', false);

        $this->actingAs($kaspul)->patch(route('dashboard.logbooks.update', $entry), [
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:30',
            'activity_title' => 'Penyusunan dokumentasi uji logbook (revisi)',
            'activity_description' => 'Menjalankan 24 skenario pengujian antarmuka, validasi form, RBAC foto, dan ekspor PDF bulanan.',
            'output_result' => '24 skenario uji lulus 100%',
            'remove_photo' => 1,
        ])->assertSessionHasNoErrors();

        $entry->refresh();
        $this->assertSame('PENDING', $entry->approval_status);
        $this->assertNull($entry->photo_path);
        Storage::disk('local')->assertMissing($firstPhoto);

        // 5. Preview PDF inline (?inline=1) bekerja baik, dan Alumni tetap memiliki modal detail + pilih bulan PDF
        $inlinePdf = $this->actingAs($kaspul)->get(route('dashboard.logbooks.pdf', ['month' => '2026-12', 'inline' => 1]));
        $inlinePdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $inlinePdf->getContent());

        $this->actingAs($rizkyAlumni)
            ->get('/dashboard?tab=logbooks&month=2026-09')
            ->assertOk()
            ->assertSee('id="modalLogbookDetail"', false)
            ->assertSee('id="modalLogbookExport"', false)
            ->assertDontSee('id="modalLogbookForm"', false);
    }
}
