<?php

namespace Tests\Feature;

use App\Models\InternProfile;
use App\Models\MentorProfile;
use App\Models\Review;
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
        $admin = $this->u('kepala.banjar@bps.go.id');

        // 1. Admin mengisi nama, email, dan lama magang (start_date + end_date); akun dapat sandi default + wajib ganti sandi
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
        $this->assertSame('invited', $intern->internProfile->stage);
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
            'new_password' => 'SandiPesertaBaru123',
            'new_password_confirmation' => 'SandiPesertaBaru123',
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
        $this->assertSame('verifying', $p->stage);
        $this->actingAs($admin)->get('/dashboard')->assertSee('menunggu verifikasi Anda')->assertSee('db-nav-item__badge', false);
        $this->assertSame('Universitas Lambung Mangkurat', $p->institution->canonical_name);
        $this->assertSame('LAINNYA', $p->major->category);
        $this->assertSame(1, $p->letters()->count());
        $this->assertSame('Martapura', $p->birth_place);
        $this->assertSame('0813', $p->emergency_contact_phone);
        $this->assertSame('Dosen Pembimbing', $p->supervisor_name);
        $this->assertNotNull($p->cv_file_path);

        // Pembimbing tidak bisa memverifikasi; admin bisa, dengan kuota dicek
        $mentor = $this->u('andi.ipds@bps.go.id');
        $verify = ['start_date' => $start, 'end_date' => $end, 'mentor_id' => $mentor->mentorProfile->id];
        $this->actingAs($mentor)->patch(route('dashboard.interns.verify', $p), $verify)->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.interns.verify', $p), $verify)->assertSessionHasNoErrors();
        $p->refresh();
        $this->assertSame('running', $p->stage);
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
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $p->projects()->count());
        $proj1 = $p->projects()->where('title', 'Proyek Pertama')->firstOrFail();
        $proj2 = $p->projects()->where('title', 'Proyek Kedua')->firstOrFail();
        $this->assertSame(['Laravel', 'PostgreSQL'], $proj1->tech_stack);
        $this->assertNotNull($proj1->document_path);

        // Preview PDF proyek milik sendiri OK; mentor tidak bisa store proyek; pembimbing lain & admin tidak bisa approve
        $this->actingAs($intern)->get(route('dashboard.archives.preview', ['type' => 'project', 'id' => $proj1->id]))->assertOk();
        $this->actingAs($mentor)->post(route('dashboard.projects.store'), ['intern_id' => $p->id, 'title' => 'HACK', 'category' => 'LAINNYA', 'description' => 'x'])->assertForbidden();
        $other = $this->u('rina.sosial@bps.go.id');
        $this->actingAs($other)->patch(route('dashboard.projects.review', $proj1), ['status' => 'APPROVED'])->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.projects.review', $proj1), ['status' => 'APPROVED'])->assertForbidden();

        // Pembimbing minta revisi (wajib catatan) lalu setujui
        $this->actingAs($mentor)->patch(route('dashboard.projects.review', $proj1), ['status' => 'REVISION'])->assertSessionHasErrors('reviewer_note');
        $this->actingAs($mentor)->patch(route('dashboard.projects.review', $proj1), ['status' => 'REVISION', 'reviewer_note' => 'Tambahkan diagram ERD'])->assertSessionHasNoErrors();
        $this->assertSame('REVISION', $proj1->fresh()->status);

        // Peserta edit & hapus proyek selama magang aktif; edit mengembalikan status ke SUBMITTED
        $this->actingAs($intern)->patch(route('dashboard.projects.update', $proj1), [
            'title' => 'Proyek Pertama (Revisi)', 'category' => 'APLIKASI_WEB', 'description' => 'Sudah ditambah ERD',
        ])->assertSessionHasNoErrors();
        $this->assertSame('SUBMITTED', $proj1->fresh()->status);

        $this->actingAs($mentor)->patch(route('dashboard.projects.review', $proj1), ['status' => 'APPROVED', 'reviewer_note' => 'Mantap'])->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', $proj1->fresh()->status);
        $this->assertNotNull($proj1->fresh()->reviewed_at);

        $this->actingAs($intern)->delete(route('dashboard.projects.destroy', $proj2))->assertSessionHasNoErrors();
        $this->assertSame(1, $p->projects()->count());

        // Admin bisa kelola proyek peserta (tambah, edit, hapus)
        $this->actingAs($admin)->post(route('dashboard.projects.store'), [
            'intern_id' => $p->id, 'title' => 'Proyek Oleh Admin', 'category' => 'KAJIAN_LAPORAN', 'description' => 'Diinput admin',
        ])->assertSessionHasNoErrors();
        $adminProj = $p->projects()->where('title', 'Proyek Oleh Admin')->firstOrFail();
        $this->actingAs($admin)->patch(route('dashboard.projects.update', $adminProj), [
            'title' => 'Proyek Oleh Admin (Edited)', 'category' => 'KAJIAN_LAPORAN', 'description' => 'Diperbarui admin',
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->delete(route('dashboard.projects.destroy', $adminProj))->assertSessionHasNoErrors();

        // 4. Evaluasi tersimpan tanpa label "AI" palsu
        $this->actingAs($intern)->post(route('dashboard.reviews.store'), ['intern_id' => $p->id, 'score_1' => 9, 'score_2' => 9, 'score_3' => 9, 'comment_text' => 'pembimbing jarang ada']);
        $this->assertNull(Review::where('intern_id', $p->id)->first()->ai_sentiment);

        // 5. Lewat tanggal selesai → otomatis alumni terkunci (tetap bisa login & baca, tapi semua aksi tulis 403)
        $p->update(['start_date' => today()->subMonths(3), 'end_date' => today()->subDay()]);
        $intern->refresh();
        $this->assertTrue($intern->isLockedIntern());
        $this->assertSame('alumni', $p->fresh()->stage);
        $this->actingAs($intern)->get('/dashboard')->assertOk()->assertSee('Mode Arsip (Hanya Baca)');
        $this->actingAs($intern)->post(route('dashboard.letters.store'), ['letter_number' => 'X'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.projects.store'), ['title' => 'Edit', 'category' => 'LAINNYA', 'description' => 'Edit'])->assertForbidden();
        $this->actingAs($intern)->patch(route('dashboard.projects.update', $proj1), ['title' => 'Edit', 'category' => 'LAINNYA', 'description' => 'Edit'])->assertForbidden();
        $this->actingAs($intern)->delete(route('dashboard.projects.destroy', $proj1))->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.reviews.store'), ['intern_id' => $p->id, 'score_1' => 8, 'score_2' => 8, 'score_3' => 8, 'comment_text' => 'coba kirim pasca selesai'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.profile.update'), ['name' => 'Ubah'])->assertForbidden();
        $this->actingAs($intern)->patch(route('dashboard.interns.metadata', $p), ['phone' => '0800'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.credentials.update'), ['email' => 'baru2@kampus.ac.id', 'current_password' => 'SandiPesertaBaru123'])->assertForbidden();
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'dark', 'font_scale' => 'large'])->assertForbidden();

        // Admin juga tidak bisa memverifikasi ulang peserta yang sudah COMPLETED
        $p->update(['status' => 'COMPLETED']);
        $this->actingAs($admin)->patch(route('dashboard.interns.verify', $p), $verify)->assertStatus(422);
    }

    public function test_intern_uploads_own_letter_only_for_self(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $foreign = InternProfile::where('user_id', '!=', $intern->id)->firstOrFail();
        $this->actingAs($intern)->post(route('dashboard.letters.store'), [
            'letter_number' => 'PNR/1', 'type' => 'PENERIMAAN', 'letter_date' => today()->toDateString(),
            'intern_ids' => [$foreign->id], 'institution_id' => $foreign->institution_id,
            'pdf_file' => UploadedFile::fake()->create('s.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $letter = \App\Models\InternshipLetter::where('letter_number', 'PNR/1')->firstOrFail();
        $this->assertSame([$intern->internProfile->id], $letter->interns->pluck('id')->all());
        $this->actingAs($this->u('andi.ipds@bps.go.id'))->post(route('dashboard.letters.store'), [])->assertForbidden();

        // Peserta aktif dapat mengedit dan menghapus surat miliknya sendiri (bukan surat kolektif)
        $this->actingAs($intern)->patch(route('dashboard.letters.update', $letter), [
            'letter_number' => 'PNR/1-REV', 'type' => 'PENERIMAAN', 'letter_date' => today()->toDateString(),
            'notes' => 'Catatan diperbarui peserta',
        ])->assertSessionHasNoErrors();
        $this->assertSame('PNR/1-REV', $letter->fresh()->letter_number);
        $this->assertSame('Catatan diperbarui peserta', $letter->fresh()->notes);

        // Surat kolektif (mencakup >1 peserta) tidak bisa diedit/dihapus peserta
        $collective = \App\Models\InternshipLetter::where('letter_number', 'B/1428/UN8.1.17/PK.01.06/2026')->firstOrFail();
        $this->actingAs($intern)->patch(route('dashboard.letters.update', $collective), [
            'letter_number' => 'HACK', 'type' => 'PENGAJUAN', 'letter_date' => today()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($intern)->delete(route('dashboard.letters.destroy', $collective))->assertForbidden();

        // Peserta bisa menghapus surat solonya sendiri
        $this->actingAs($intern)->delete(route('dashboard.letters.destroy', $letter))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('internship_letters', ['id' => $letter->id]);
    }

    public function test_mentor_cannot_touch_interns_of_other_mentors(): void
    {
        $m = $this->u('andi.ipds@bps.go.id');
        $i = InternProfile::where(fn ($q) => $q->where('mentor_id', '!=', $m->mentorProfile->id)->orWhereNull('mentor_id'))->firstOrFail();
        $this->actingAs($m)->patch(route('dashboard.interns.status', $i), ['status' => 'CANCELLED'])->assertForbidden();
        $this->actingAs($m)->patch(route('dashboard.interns.metadata', $i), ['phone' => '0800'])->assertForbidden();
        $this->actingAs($m)->patch(route('dashboard.interns.project', $i))->assertForbidden();
        $this->actingAs($m)->post(route('dashboard.interns.store'), ['name' => 'x', 'email' => 'x@x.id'])->assertForbidden();
    }

    public function test_quota_enforced_and_mentor_with_reviews_not_deleted(): void
    {
        $admin = $this->u('kepala.banjar@bps.go.id');
        $mp = MentorProfile::firstOrFail();
        $mp->update(['max_quota' => 1]);
        $ids = InternProfile::whereIn('status', ['PENDING', 'ACTIVE'])->pluck('id')->all();
        $this->actingAs($admin)->post(route('dashboard.mentors.assign'), ['mentor_id' => $mp->id, 'intern_ids' => $ids])->assertSessionHasErrors('mentor');

        $reviewed = Review::firstOrFail()->mentor;
        $before = Review::where('mentor_id', $reviewed->id)->count();
        $this->actingAs($admin)->delete(route('dashboard.mentors.destroy', $reviewed))->assertSessionHasErrors('mentor');
        $this->assertSame($before, Review::where('mentor_id', $reviewed->id)->count());
    }

    public function test_session_guard_throttle_and_bad_query_params(): void
    {
        $u = $this->u('andi.ipds@bps.go.id');
        $u->update(['is_active' => false]);
        $this->actingAs($u)->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();

        for ($n = 0; $n < 5; $n++) {
            $this->post('/login', ['email' => 'kepala.banjar@bps.go.id', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'kepala.banjar@bps.go.id', 'password' => 'password'])->assertStatus(429);

        $this->actingAs($this->u('kepala.banjar@bps.go.id'))->get('/dashboard?quota_start=abc&quota_end=zzz')->assertOk();
    }

    public function test_review_rejected_before_internship_starts(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $p = $intern->internProfile;
        Review::where('intern_id', $p->id)->delete();
        $p->update(['start_date' => now()->addMonth(), 'end_date' => now()->addMonths(2)]);
        $this->actingAs($intern)->post(route('dashboard.reviews.store'), [
            'intern_id' => $p->id, 'score_1' => 9, 'score_2' => 9, 'score_3' => 9, 'comment_text' => 'belum mulai tapi sudah nilai',
        ])->assertStatus(422);
    }

    public function test_mentor_created_minimal_must_change_password_and_complete_profile(): void
    {
        $admin = $this->u('kepala.banjar@bps.go.id');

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
            'new_password' => 'SandiMentorBaru123',
            'new_password_confirmation' => 'SandiMentorBaru123',
        ])->assertSessionHasNoErrors();

        // Gerbang 2: wajib lengkapi data pembimbing sebelum membuat master data
        $mentor->refresh();
        $this->assertFalse($mentor->must_change_password);
        $this->assertTrue($mentor->needsOnboarding());
        $this->actingAs($mentor)->post(route('dashboard.master.store'), ['entity_type' => 'institution', 'canonical_name' => 'X', 'type' => 'UNIVERSITAS'])->assertForbidden();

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
        $admin = $this->u('kepala.banjar@bps.go.id');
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
        $admin = $this->u('kepala.banjar@bps.go.id');

        foreach ([
            '2026-11-30 07:30:00' => 'Selamat pagi',
            '2026-11-30 12:30:00' => 'Selamat siang',
            '2026-11-30 16:15:00' => 'Selamat sore',
            '2026-11-30 21:00:00' => 'Selamat malam',
        ] as $timestamp => $expected) {
            $this->travelTo($timestamp);
            $this->actingAs($admin)->get('/dashboard')
                ->assertOk()
                ->assertSee($expected . ', ' . $admin->name);
        }
    }
}
