<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\EvaluationAspect;
use App\Models\InternProfile;
use App\Models\InternshipLetter;
use App\Models\MentorFeedback;
use App\Models\MentorProfile;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class InternWorkflowTest extends TestCase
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

    public function test_full_flow_invite_onboard_verify_project_review(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');

        // 1. Admin mengisi nama, email, dan lama magang (start_date + end_date); peserta langsung ACTIVE dengan sandi default + wajib ganti sandi
        $start = today()->subDay()->toDateString();
        $end = today()->addMonths(2)->toDateString();
        $res = $this->actingAs($admin)->post(route('dashboard.interns.store'), [
            'name' => 'Peserta Baru',
            'email' => 'baru@kampus.ac.id',
            'start_date' => $start,
            'end_date' => $end,
        ]);
        $res->assertSessionHasNoErrors();
        $defaultPw = session('credential')['password'];
        $intern = $this->u('baru@kampus.ac.id');
        $this->assertSame('ACTIVE', $intern->internProfile->status);
        $this->assertSame('active', $intern->internProfile->stage);
        $this->assertTrue($intern->must_change_password);
        $this->assertTrue(\Hash::check($defaultPw, $intern->password));
        $this->assertSame((int) today()->subDay()->diffInDays(today()->addMonths(2)) + 1, $intern->internProfile->duration_days);
        $this->actingAs($admin)->get('/dashboard?tab=interns')->assertSee('modalCredential', false)->assertSee($defaultPw);
        $this->assertFalse(\Hash::check('password', $intern->password));

        // Gerbang 1: sebelum ganti sandi default, tidak bisa onboarding atau aksi lain
        $this->actingAs($intern)->post(route('dashboard.onboarding'), [])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.credentials.update'), [
            'email' => $intern->email,
            'current_password' => $defaultPw,
            'new_password' => 'SandiPesertaBaru!123',
            'new_password_confirmation' => 'SandiPesertaBaru!123',
        ])->assertSessionHasNoErrors();
        $intern->refresh();
        $this->assertFalse($intern->must_change_password);

        // Gerbang 2: sebelum melengkapi data wajib, tidak bisa unggah surat/proyek/ubah profil lain
        $this->actingAs($intern)->post(route('dashboard.profile.update'), ['name' => 'Bypass'])->assertForbidden();
        $this->actingAs($intern)->get('/dashboard')->assertOk()->assertSee('Lengkapi pendaftaran magang Anda');

        // 2. Peserta melengkapi biodata wajib, CV, dan surat pengajuan (periode dari admin dipertahankan)
        $this->actingAs($intern)->post(route('dashboard.onboarding'), [
            'nim_nisn' => '2110001', 'institution_name' => '  ulm ', 'major_name' => 'Ilmu Kelautan Tropis',
            'admission_track' => 'KAMPUS_MANDIRI', 'phone' => '0812', 'gender' => 'P',
            'birth_place' => 'Martapura', 'birth_date' => '2005-05-01',
            'address' => 'Jl. A. Yani Km 36, Banjarbaru',
            'emergency_contact_name' => 'Ibu Peserta', 'emergency_contact_phone' => '0813',
            'supervisor_name' => 'Dosen Pembimbing', 'supervisor_contact' => 'dosen@ulm.ac.id',
            'cv_file' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf'),
            'letter_number' => 'B/1/2026', 'letter_date' => today()->toDateString(),
            'letter_file' => UploadedFile::fake()->create('surat.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $p = $intern->internProfile->fresh();
        $this->assertSame('active', $p->stage);
        $this->assertNotNull($p->submitted_at);
        $this->assertSame('Universitas Lambung Mangkurat', $p->institution->canonical_name);
        $this->assertSame('LAINNYA', $p->major->category);
        $this->assertSame(2, $p->letters()->count());
        $this->assertTrue($p->letters()->where('type', 'PENGAJUAN')->exists());
        $this->assertTrue($p->letters()->where('type', 'CV_RESUME')->exists());
        $this->assertSame('Martapura', $p->birth_place);
        $this->assertSame('0813', $p->emergency_contact_phone);
        $this->assertSame('Dosen Pembimbing', $p->supervisor_name);
        $this->assertNotNull($p->cv_file_path);

        // Admin menetapkan pembimbing secara manual (peserta sudah langsung aktif tanpa tahap verifikasi)
        $mentor = $this->u('budi.santoso@bps.go.id');
        $this->actingAs($admin)->get('/dashboard?tab=activities&view=todos')->assertSee('belum punya pembimbing')->assertSee('db-top-icon-btn__dot', false);
        $this->actingAs($mentor)->patch(route('dashboard.interns.status', $p), ['status' => 'ACTIVE', 'mentor_id' => $mentor->mentorProfile->id])->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $p), ['status' => 'ACTIVE', 'mentor_id' => $mentor->mentorProfile->id])->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame($mentor->mentorProfile->id, $p->mentor_id);
        $this->assertSame('active', $p->stage);
        $this->assertSame((int) today()->subDay()->diffInDays(today()->addMonths(2)) + 1, $p->duration_days);
        $intern->refresh();
        $this->actingAs($intern)->post(route('dashboard.onboarding'), [])->assertForbidden();

        // 3. Proyek: peserta menambah >1 proyek, URL javascript ditolak, pembimbing menyetujui/minta revisi, admin tidak bisa approve
        $this->actingAs($intern)->post(route('dashboard.projects.store'), [
            'title' => 'X', 'category' => 'APLIKASI_WEB', 'description' => 'Y', 'repo_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('repo_url');

        $this->actingAs($intern)->post(route('dashboard.projects.store'), [
            'title' => 'Proyek Pertama', 'category' => 'APLIKASI_WEB', 'description' => 'Deskripsi proyek 1',
            'tech_stack_raw' => 'Laravel, PostgreSQL', 'repo_url' => 'https://github.com/x/1', 'demo_url' => 'https://demo.example.com',
            'document_file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($intern)->post(route('dashboard.projects.store'), [
            'title' => 'Proyek Kedua', 'category' => 'DASHBOARD_BI', 'description' => 'Deskripsi proyek 2',
            'links' => [['label' => 'Demo', 'url' => 'https://demo.example.com/2']],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $p->projects()->count());
        $proj1 = $p->projects()->where('title', 'Proyek Pertama')->firstOrFail();
        $proj2 = $p->projects()->where('title', 'Proyek Kedua')->firstOrFail();
        $this->assertSame(['Laravel', 'PostgreSQL'], $proj1->tech_stack);
        $this->assertNotNull($proj1->document_path);

        // Preview PDF proyek milik sendiri OK; mentor tidak bisa store proyek; pembimbing lain tidak bisa lihat proyek
        $this->actingAs($intern)->get(route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj1->id]))->assertOk();
        $this->actingAs($mentor)->post(route('dashboard.projects.store'), ['intern_id' => $p->id, 'title' => 'HACK', 'category' => 'LAINNYA', 'description' => 'x'])->assertForbidden();
        $other = $this->u('rina.wulandari@bps.go.id');
        $this->actingAs($other)->get(route('dashboard.projects.show', $proj1))->assertForbidden();

        // Pembimbing dapat menambahkan catatan diskusi langsung pada proyek peserta bimbingannya
        $this->actingAs($mentor)->post(route('dashboard.projects.milestones.store', $proj1), [
            'title' => 'Bimbingan perdana struktur ERD',
            'description' => 'Tambahkan relasi tabel kecamatan pada diagram ERD.',
        ])->assertSessionHasNoErrors();

        // Peserta edit & hapus proyek selama magang aktif
        $this->actingAs($intern)->patch(route('dashboard.projects.update', $proj1), [
            'title' => 'Proyek Pertama (Revisi)', 'category' => 'APLIKASI_WEB', 'description' => 'Sudah ditambah ERD',
            'links' => [['label' => 'GitHub', 'url' => 'https://github.com/x/1']],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Proyek Pertama (Revisi)', $proj1->fresh()->title);

        $this->actingAs($intern)->delete(route('dashboard.projects.destroy', $proj2), [
            'confirm_title' => $proj2->title,
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, $p->projects()->count());

        // Admin bisa kelola proyek peserta (tambah, edit, hapus)
        $this->actingAs($admin)->post(route('dashboard.projects.store'), [
            'intern_id' => $p->id, 'title' => 'Proyek Oleh Admin', 'category' => 'KAJIAN_LAPORAN', 'description' => 'Diinput admin',
            'links' => [['label' => 'Google Drive', 'url' => 'https://drive.google.com/file/d/admin1/view']],
        ])->assertSessionHasNoErrors();
        $adminProj = $p->projects()->where('title', 'Proyek Oleh Admin')->firstOrFail();
        $this->actingAs($admin)->patch(route('dashboard.projects.update', $adminProj), [
            'title' => 'Proyek Oleh Admin (Edited)', 'category' => 'KAJIAN_LAPORAN', 'description' => 'Diperbarui admin',
            'links' => [['label' => 'Google Drive', 'url' => 'https://drive.google.com/file/d/admin1/view']],
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('dashboard.projects.destroy', $adminProj), [
            'confirm_title' => $adminProj->fresh()->title,
        ])->assertSessionHasNoErrors();

        // 4. Evaluasi akhir pembimbing belum terbuka di awal periode (H-14 sebelum selesai), namun terbuka saat mendekati akhir magang
        EvaluationAspect::ensureDefaultMentorFeedbackAspects();
        $fbAspects = EvaluationAspect::mentorFeedback()->active()->ordered()->get();
        $fbGrades = $fbAspects->values()->mapWithKeys(fn (EvaluationAspect $a, int $idx) => [$a->id => $idx % 2 === 0 ? 'SB' : 'B'])->all();
        $this->actingAs($intern)->post(route('dashboard.evaluations.feedback.store'), [
            'grades' => $fbGrades,
            'comment_text' => 'masih terlalu awal di bulan pertama',
        ])->assertStatus(422);

        $p->update(['end_date' => today()->addDays(7)]);
        $intern->refresh();
        $this->actingAs($intern)->post(route('dashboard.evaluations.feedback.store'), [
            'grades' => $fbGrades,
            'comment_text' => 'pembimbing memberi arahan jelas selama masa magang berlangsung',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']))->assertSessionHasNoErrors();
        $fb = MentorFeedback::where('intern_id', $p->id)->firstOrFail();
        $this->assertSame('SB', $fb->grade_summary);
        $this->assertFalse($fb->isUnlockedFor($mentor)); // Masih aktif -> tersegel untuk pembimbing
        $this->assertFalse($fb->isUnlockedFor($admin));  // Admin Administrasi TIDAK boleh melihat Blind Review
        $this->assertTrue($fb->isUnlockedFor($kepala));  // HANYA Kepala BPS selalu dapat membaca Blind Review

        // 5. Lewat tanggal selesai → otomatis alumni terkunci (tetap bisa login & baca, tapi semua aksi tulis 403), dan feedback terbuka untuk pembimbing
        $p->update(['start_date' => today()->subMonths(3), 'end_date' => today()->subDay()]);
        $intern->refresh();
        $this->assertTrue($intern->isLockedIntern());
        $this->assertSame('alumni', $p->fresh()->stage);
        $this->assertTrue($fb->fresh()->isUnlockedFor($mentor));
        $this->actingAs($intern)->get('/dashboard')->assertOk()->assertSee('Mode Arsip (Hanya Baca)');
        $this->actingAs($intern)->post(route('dashboard.letters.store'), ['letter_number' => 'X'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.projects.store'), ['title' => 'Edit', 'category' => 'LAINNYA', 'description' => 'Edit'])->assertForbidden();
        $this->actingAs($intern)->patch(route('dashboard.projects.update', $proj1), ['title' => 'Edit', 'category' => 'LAINNYA', 'description' => 'Edit'])->assertForbidden();
        $this->actingAs($intern)->delete(route('dashboard.projects.destroy', $proj1))->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.evaluations.feedback.store'), ['grades' => $fbGrades, 'comment_text' => 'coba kirim pasca selesai'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.profile.update'), ['name' => 'Ubah'])->assertForbidden();
        $this->actingAs($intern)->patch(route('dashboard.interns.metadata', $p), ['phone' => '0800'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.credentials.update'), ['email' => 'baru2@kampus.ac.id', 'current_password' => 'SandiPesertaBaru123'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'dark', 'font_scale' => 'large'])->assertForbidden();

        // Status selain ACTIVE/COMPLETED (mis. CANCELLED/PENDING) ditolak
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $p), ['status' => 'CANCELLED'])->assertSessionHasErrors('status');
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $p), ['status' => 'PENDING'])->assertSessionHasErrors('status');
    }

    public function test_intern_uploads_own_letter_only_for_self(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $foreign = InternProfile::where('user_id', '!=', $intern->id)->firstOrFail();

        // Peserta tidak boleh mengunggah kategori resmi terbitan BPS (Surat Penerimaan / Selesai)
        $this->actingAs($intern)->post(route('dashboard.letters.store'), [
            'letter_number' => 'PNR/BLOCKED', 'type' => 'PENERIMAAN', 'letter_date' => today()->toDateString(),
            'pdf_file' => UploadedFile::fake()->create('blocked.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // Peserta aktif dapat mengunggah dokumen kategorinya sendiri dan selalu terikat hanya ke dirinya sendiri
        $this->actingAs($intern)->post(route('dashboard.letters.store'), [
            'title' => 'Surat Perintah Kaspul',
            'letter_number' => 'SP/1', 'type' => 'SURAT_PERINTAH', 'letter_date' => today()->toDateString(),
            'intern_ids' => [$foreign->id], 'institution_id' => $foreign->institution_id,
            'pdf_file' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $letter = InternshipLetter::where('letter_number', 'SP/1')->firstOrFail();
        $this->assertSame([$intern->internProfile->id], $letter->interns->pluck('id')->all());

        // Pembimbing tidak boleh mengunggah dokumen untuk peserta milik pembimbing lain
        $this->actingAs($this->u('rina.wulandari@bps.go.id'))->post(route('dashboard.letters.store'), [
            'title' => 'Lintas Pembimbing',
            'type' => 'SURAT_PERINTAH',
            'intern_ids' => [$intern->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
        ])->assertForbidden();

        // Peserta aktif dapat mengedit dan menghapus dokumen solo yang diunggahnya sendiri (bukan dokumen kolektif)
        $this->actingAs($intern)->patch(route('dashboard.letters.update', $letter), [
            'title' => 'Surat Perintah Kaspul Revisi',
            'letter_number' => 'SP/1-REV', 'type' => 'SURAT_PERINTAH', 'letter_date' => today()->toDateString(),
            'notes' => 'Catatan diperbarui peserta',
        ])->assertSessionHasNoErrors();
        $this->assertSame('SP/1-REV', $letter->fresh()->letter_number);
        $this->assertSame('Catatan diperbarui peserta', $letter->fresh()->notes);

        // Surat kolektif (mencakup >1 peserta) tidak bisa diedit/dihapus peserta
        $collective = InternshipLetter::where('letter_number', 'B/1428/UN8.1.17/PK.01.06/2026')->firstOrFail();
        $this->actingAs($intern)->patch(route('dashboard.letters.update', $collective), [
            'letter_number' => 'HACK', 'type' => 'PENGAJUAN', 'letter_date' => today()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($intern)->delete(route('dashboard.letters.destroy', $collective))->assertForbidden();

        // Peserta bisa menghapus dokumen solonya sendiri
        $this->actingAs($intern)->delete(route('dashboard.letters.destroy', $letter))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('internship_letters', ['id' => $letter->id]);
    }

    public function test_mentor_cannot_touch_interns_of_other_mentors(): void
    {
        $m = $this->u('rina.wulandari@bps.go.id');
        $i = InternProfile::where(fn ($q) => $q->where('mentor_id', '!=', $m->mentorProfile->id)->orWhereNull('mentor_id'))->firstOrFail();
        $this->actingAs($m)->patch(route('dashboard.interns.status', $i), ['status' => 'COMPLETED'])->assertForbidden();
        $this->actingAs($m)->patch(route('dashboard.interns.metadata', $i), ['phone' => '0800'])->assertForbidden();
        $this->actingAs($m)->patch(route('dashboard.interns.project', $i))->assertForbidden();
        $this->actingAs($m)->post(route('dashboard.interns.store'), ['name' => 'x', 'email' => 'x@x.id'])->assertForbidden();
    }

    public function test_office_quota_is_global_mentor_assignment_is_manual_and_reviewed_mentor_not_deleted(): void
    {
        $this->travelTo('2026-11-16');

        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $mp = MentorProfile::firstOrFail();

        // Hanya Super Admin yang bisa mengubah kuota kantor global
        $this->actingAs($mentor)->patch(route('dashboard.office-quota.update'), ['office_quota' => 30])->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.office-quota.update'), ['office_quota' => 5])->assertSessionHasNoErrors();
        $this->assertSame(5, AppSetting::officeQuota());

        // Seeded ada 5 peserta aktif -> pendaftaran peserta baru tertolak saat kuota kantor penuh
        $this->actingAs($admin)->post(route('dashboard.interns.store'), [
            'name' => 'Peserta Penuh',
            'email' => 'penuh@kampus.ac.id',
            'start_date' => today()->toDateString(),
            'end_date' => today()->addMonth()->toDateString(),
        ])->assertSessionHasErrors('quota');

        // Alumni yang tanggal selesainya sudah lewat ditolak saat dicoba diaktifkan kembali (DB tidak berubah jadi ACTIVE)
        $expiredAlumni = InternProfile::where('status', 'COMPLETED')->whereDate('end_date', '<', today())->firstOrFail();
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $expiredAlumni), ['status' => 'ACTIVE'])
            ->assertSessionHasErrors('status');
        $this->assertSame('COMPLETED', $expiredAlumni->fresh()->status);

        // Mengaktifkan kembali peserta yang masih dalam periode tetap dicek kuota kantor
        $activeTarget = InternProfile::activeNow()->firstOrFail();
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $activeTarget), ['status' => 'COMPLETED'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('dashboard.office-quota.update'), ['office_quota' => 4])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $activeTarget), ['status' => 'ACTIVE'])->assertSessionHasErrors('quota');
        $this->actingAs($admin)->patch(route('dashboard.office-quota.update'), ['office_quota' => 20])->assertSessionHasNoErrors();
        $this->actingAs($admin)->patch(route('dashboard.interns.status', $activeTarget), ['status' => 'ACTIVE'])->assertSessionHasNoErrors();
        $this->assertSame('ACTIVE', $activeTarget->fresh()->status);

        // Pengelompokan ke mentor tidak dibatasi kuota per mentor (bebas diatur manual oleh admin)
        $ids = InternProfile::activeNow()->pluck('id')->all();
        $this->actingAs($admin)->post(route('dashboard.mentors.assign'), ['mentor_id' => $mp->id, 'intern_ids' => $ids])->assertSessionHasNoErrors();

        $reviewed = MonthlyEvaluation::whereHas('mentor.user', fn ($q) => $q->where('role', User::ROLE_MENTOR))->firstOrFail()->mentor;
        $before = MonthlyEvaluation::where('mentor_id', $reviewed->id)->count();
        $this->actingAs($admin)->delete(route('dashboard.mentors.destroy', $reviewed))->assertSessionHasErrors('mentor');
        $this->assertSame($before, MonthlyEvaluation::where('mentor_id', $reviewed->id)->count());

        // Admin Administrasi ditolak 403 bila mencoba menghapus akun Dual-Hat milik Super Admin
        $superAdminMentor = $this->u('andi.pratama@bps.go.id')->mentorProfile;
        $this->actingAs($admin)->delete(route('dashboard.mentors.destroy', $superAdminMentor))->assertForbidden();
    }

    public function test_session_guard_throttle_and_bad_query_params(): void
    {
        $u = $this->u('andi.pratama@bps.go.id');
        $u->update(['is_active' => false]);
        $this->actingAs($u)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        for ($n = 0; $n < 5; $n++) {
            $this->post('/login', ['email' => 'ahmad.zaki@bps.go.id', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'ahmad.zaki@bps.go.id', 'password' => 'password'])->assertStatus(429);

        $this->actingAs($this->u('ahmad.zaki@bps.go.id'))->get('/dashboard?quota_start=abc&quota_end=zzz')->assertOk();
    }

    public function test_review_rejected_before_internship_starts(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $p = $intern->internProfile;
        MentorFeedback::where('intern_id', $p->id)->delete();
        $p->update(['start_date' => now()->addMonth(), 'end_date' => now()->addMonths(2)]);
        $this->actingAs($intern)->post(route('dashboard.evaluations.feedback.store'), [
            'grades' => ['responsivitas' => 'SB', 'arahan' => 'SB', 'umpan_balik' => 'SB', 'lingkungan' => 'SB'],
            'comment_text' => 'belum mulai tapi sudah kirim umpan balik',
        ])->assertStatus(422);
    }

    public function test_mentor_created_minimal_must_change_password_and_complete_profile(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');

        $this->actingAs($admin)->post(route('dashboard.mentors.store'), [
            'name' => 'Mentor Baru, S.ST.',
            'email' => 'mentor.baru@bps.go.id',
        ])->assertSessionHasNoErrors();

        $mentor = $this->u('mentor.baru@bps.go.id');
        $this->assertNull($mentor->sso_id);
        $this->assertTrue($mentor->must_change_password);
        $this->assertTrue($mentor->needsOnboarding());

        // Gerbang 1: wajib ganti sandi default dulu
        $this->actingAs($mentor)->post(route('dashboard.mentor.onboarding'), [])->assertForbidden();
        $this->actingAs($mentor)->post(route('dashboard.credentials.update'), [
            'email' => $mentor->email,
            'current_password' => User::DEFAULT_PASSWORD,
            'new_password' => 'SandiMentorBaru!123',
            'new_password_confirmation' => 'SandiMentorBaru!123',
        ])->assertSessionHasNoErrors();

        // Gerbang 2: wajib lengkapi data pembimbing sebelum membuat aspek kurikulum atau aksi tulis lain
        $mentor->refresh();
        $this->assertFalse($mentor->must_change_password);
        $this->assertTrue($mentor->needsOnboarding());
        $this->actingAs($mentor)->post(route('dashboard.evaluation-aspects.store'), ['name' => 'Aspek Terblokir'])->assertForbidden();

        $this->actingAs($mentor)->post(route('dashboard.mentor.onboarding'), [
            'name' => 'Mentor Baru, S.ST.',
            'phone' => '0812-7777-8888',
            'nip' => '199701012020121001',
            'bps_division' => 'IPDS',
            'position' => 'Pranata Komputer Ahli Pertama',
            'last_education' => 'D4 Komputasi Statistik — STIS',
            'expertise_raw' => 'Laravel, Data Science',
            'photo_file' => UploadedFile::fake()->image('mentor.jpg', 100, 100),
        ])->assertSessionHasNoErrors();

        $mentor->refresh();
        $this->assertFalse($mentor->needsOnboarding());
        $this->assertStringStartsWith('private/photos/', $mentor->photo_path);
        $this->actingAs($mentor)->get(route('dashboard.photos.show', ['type' => 'user', 'id' => $mentor->id]))->assertOk();
    }

    public function test_partial_metadata_patch_preserves_other_fields_and_filament_is_removed(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id')->internProfile;
        $origAddress = $kaspul->address;
        $origBirth = $kaspul->birth_place;

        $this->actingAs($admin)->patch(route('dashboard.interns.metadata', $kaspul), ['phone' => '0811-0000-9999'])
            ->assertSessionHasNoErrors();
        $kaspul->refresh();
        $this->assertSame('0811-0000-9999', $kaspul->phone);
        $this->assertSame($origAddress, $kaspul->address);
        $this->assertSame($origBirth, $kaspul->birth_place);

        // Panel Filament /admin sudah dicabut dan timezone WITA aktif
        $this->actingAs($admin)->get('/admin')->assertNotFound();
        $this->assertSame('Asia/Makassar', config('app.timezone'));
    }

    public function test_welcome_banner_greeting_changes_by_wita_time_of_day(): void
    {
        $admin = $this->u('ahmad.zaki@bps.go.id');

        foreach ([
            '2026-11-30 07:30:00' => 'Selamat pagi',
            '2026-11-30 12:30:00' => 'Selamat siang',
            '2026-11-30 16:15:00' => 'Selamat sore',
            '2026-11-30 21:00:00' => 'Selamat malam',
        ] as $timestamp => $expected) {
            $this->travelTo($timestamp);
            $this->actingAs($admin)->get('/dashboard')
                ->assertOk()
                ->assertSee($expected.', '.$admin->name);
        }
    }

    public function test_audit_regressions_alumni_reset_email_case_mentor_guard_file_cleanup_and_feed(): void
    {
        $admin = $this->u('andi.pratama@bps.go.id');

        // 1. Email huruf kapital disimpan huruf kecil dan bisa login; alumni lama mendapat pesan status Alumni
        $this->actingAs($admin)->post(route('dashboard.interns.store'), [
            'name' => 'Alumni Lama',
            'email' => '  Alumni.Lama@Kampus.AC.ID ',
            'start_date' => today()->subMonths(3)->toDateString(),
            'end_date' => today()->subMonth()->toDateString(),
        ])->assertSessionHasNoErrors()->assertSessionHas('status', fn ($s) => str_contains($s, '(Alumni)'));

        $alumni = $this->u('alumni.lama@kampus.ac.id');
        $this->assertTrue($alumni->isLockedIntern());
        $this->assertTrue($alumni->must_change_password);

        // 2. Alumni yang wajib ganti sandi tetap melihat form di Pengaturan Keamanan & bisa ganti sandi, lalu kembali terkunci read-only
        $this->actingAs($alumni)->get('/dashboard?tab=settings&section=security')
            ->assertOk()
            ->assertSee(route('dashboard.settings.security.password'), false)
            ->assertDontSee('Email dan kata sandi tidak dapat diubah lagi');

        $this->actingAs($alumni)->post(route('dashboard.settings.security.password'), [
            'current_password' => User::DEFAULT_PASSWORD,
            'new_password' => 'SandiAlumniBaru!123',
            'new_password_confirmation' => 'SandiAlumniBaru!123',
        ])->assertSessionHasNoErrors();

        $alumni->refresh();
        $this->assertFalse($alumni->must_change_password);
        $this->assertSame('alumni.lama@kampus.ac.id', $alumni->email);
        $this->actingAs($alumni)->get('/dashboard?tab=settings&section=security')
            ->assertOk()
            ->assertSee('Email dan kata sandi tidak dapat diubah lagi');
        $this->actingAs($alumni)->post(route('dashboard.settings.security.password'), [
            'current_password' => 'SandiAlumniBaru!123',
            'new_password' => 'SandiAlumniLain!123',
            'new_password_confirmation' => 'SandiAlumniLain!123',
        ])->assertForbidden();

        // 3. Tidak bisa menugaskan peserta ke pegawai yang status pembimbingnya dinonaktifkan atau dipromosikan ke Kepala BPS
        $freeMentor = $this->u('dewi.kartika@bps.go.id');
        $this->actingAs($admin)->patch(route('dashboard.accounts.update', $freeMentor), ['action' => 'change_role', 'role' => User::ROLE_KEPALA_BPS])
            ->assertSessionHasNoErrors();
        $activeIntern = InternProfile::activeNow()->firstOrFail();
        $this->actingAs($admin)->post(route('dashboard.mentors.assign'), [
            'mentor_id' => $freeMentor->mentorProfile->id,
            'intern_ids' => [$activeIntern->id],
        ])->assertSessionHasErrors('mentor_id');

        // 4. Mengganti foto privat peserta menghapus file foto lama dari disk
        $this->actingAs($admin)->patch(route('dashboard.interns.metadata', $activeIntern), [
            'photo_file' => UploadedFile::fake()->image('foto1.jpg', 80, 80),
        ])->assertSessionHasNoErrors();
        $firstPhoto = $activeIntern->fresh()->photo_path;
        Storage::disk('local')->assertExists($firstPhoto);

        $this->actingAs($admin)->patch(route('dashboard.interns.metadata', $activeIntern), [
            'photo_file' => UploadedFile::fake()->image('foto2.jpg', 80, 80),
        ])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($firstPhoto);
        Storage::disk('local')->assertExists($activeIntern->fresh()->photo_path);

        // 5. Catatan diskusi proyek akhir tercatat di Pusat Aktivitas (Riwayat Semua Aktivitas)
        $this->travelTo('2026-11-16');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $mentor = $this->u('andi.pratama@bps.go.id');
        $project = $kaspul->internProfile->projects()->create([
            'title' => 'Sistem Uji Feed',
            'category' => 'APLIKASI_WEB',
            'description' => 'Deskripsi uji feed aktivitas',
            'status' => 'PUBLISHED',
        ]);
        $this->actingAs($mentor)->post(route('dashboard.projects.milestones.store', $project), [
            'title' => 'Diskusi arsitektur modul laporan',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->get('/dashboard?tab=activities&view=history')->assertOk()
            ->assertSee('Sistem Uji Feed')
            ->assertSee($mentor->name);
    }
}
