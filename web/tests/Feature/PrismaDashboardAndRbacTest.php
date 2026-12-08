<?php

namespace Tests\Feature;

use App\Models\InternProfile;
use App\Models\Review;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrismaDashboardAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_displays_bps_avif_favicon_and_sso_bps_option(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('bps-icon.avif', false);
        $response->assertSee('Masuk dengan SSO BPS');
    }

    public function test_sso_button_and_account_switch_cannot_log_anyone_in(): void
    {
        $this->post('/auth/sso-bps', ['sso_email' => 'kepala.banjar@bps.go.id'])->assertNotFound();
        $this->assertGuest();

        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $this->actingAs($intern)->post('/dashboard/switch-account', ['target_email' => 'kepala.banjar@bps.go.id']);
        $this->assertSame('INTERN', auth()->user()->role);
    }

    public function test_demo_credentials_note_is_hidden_outside_local(): void
    {
        $this->get('/login')->assertDontSee('kepala.banjar@bps.go.id');
    }

    public function test_login_handles_inactive_uppercase_remember_and_per_account_throttle(): void
    {
        // Akun nonaktif ditolak langsung di POST /login dan mempertahankan input + remember
        $inactive = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'andi.ipds@bps.go.id',
            'password' => 'password',
            'remember' => '1',
        ])->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'andi.ipds@bps.go.id')
            ->assertSessionHasInput('remember', '1');
        $this->assertGuest();

        // 5 kali gagal pada satu akun tidak memblokir akun lain di IP kantor yang sama
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'rina.sosial@bps.go.id', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'rina.sosial@bps.go.id', 'password' => 'password'])->assertStatus(429);

        // Email berhuruf kapital + spasi tetap berhasil login dan menerbitkan recaller cookie bila remember=1
        $ok = $this->post('/login', [
            'email' => '  Kepala.Banjar@BPS.go.id ',
            'password' => 'password',
            'remember' => '1',
        ]);
        $ok->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertNotNull(auth()->user()->fresh()->getRememberToken());
    }

    public function test_password_login_renders_unified_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'kepala.banjar@bps.go.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $response->assertSessionMissing('status');
        $this->assertAuthenticated();
        $this->assertSame('SUPER_ADMIN', auth()->user()->role);

        $dash = $this->get('/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('cmdSearchInput', false);
        $dash->assertDontSee('topBarCrumb', false);
        $dash->assertSee('id="dbToastStack"', false);
        $dash->assertSee('<sup class="db-logo__ver">v1.0</sup>', false);
        $dash->assertDontSee('db-acct-btn__name', false);
        $dash->assertDontSee('Selamat datang kembali');
        $dash->assertSee('notifMenuBtn', false);
        $dash->assertDontSee('db-nav-group__chev', false);
        $dash->assertSee('bps.avif', false);
        $this->get('/dashboard?tab=interns')->assertOk()->assertSee('data-tab-search="interns"', false);
    }

    public function test_mentor_review_isolation_and_blind_review_guard(): void
    {
        $superAdmin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $mentorA = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail();
        $mentorB = User::where('email', 'rina.sosial@bps.go.id')->firstOrFail();

        $mentorAReviews = Review::visibleTo($mentorA)->get();
        $mentorBReviews = Review::visibleTo($mentorB)->get();
        $superReviews = Review::visibleTo($superAdmin)->get();

        // Mentor A must never see Mentor B's reviews
        $this->assertTrue($mentorAReviews->every(fn (Review $r) => $r->mentor_id === $mentorA->mentorProfile->id));
        $this->assertTrue($mentorBReviews->every(fn (Review $r) => $r->mentor_id === $mentorB->mentorProfile->id));
        $this->assertGreaterThan($mentorAReviews->count(), $superReviews->count());

        // Fauzil only submitted INTERN_TO_MENTOR (1 of 2), so Mentor A cannot read Fauzil's review yet (Blind Review Lock)
        $fauzilIntern = InternProfile::whereHas('user', fn ($q) => $q->where('email', 'fauzil.adhiem@mhs.ulm.ac.id'))->firstOrFail();
        $fauzilReview = Review::where('intern_id', $fauzilIntern->id)->where('direction', 'INTERN_TO_MENTOR')->firstOrFail();

        $this->assertFalse($fauzilReview->isUnlockedFor($mentorA));
        $this->assertTrue($fauzilReview->isUnlockedFor($superAdmin));

        // Once Mentor A submits their review for Fauzil (Skala 1-10), both are unlocked!
        $this->actingAs($mentorA)->post('/dashboard/reviews', [
            'intern_id' => $fauzilIntern->id,
            'score_1' => 10,
            'score_2' => 9,
            'score_3' => 10,
            'comment_text' => 'Desain UI/UX PRISMA sangat rapi, ringan, dan sesuai Brand Guideline BPS.',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews']));

        $this->assertTrue($fauzilReview->fresh()->isUnlockedFor($mentorA));
        $mentorReviewForFauzil = Review::where('intern_id', $fauzilIntern->id)->where('direction', 'MENTOR_TO_INTERN')->firstOrFail();
        $this->assertSame(10, $mentorReviewForFauzil->score_overall);
    }

    public function test_intern_metadata_and_10_point_scale_validation(): void
    {
        $superAdmin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $kaspulIntern = InternProfile::whereHas('user', fn ($q) => $q->where('email', 'kaspul.anwar@mhs.ulm.ac.id'))->firstOrFail();

        // Check seeded metadata exists
        $this->assertNotNull($kaspulIntern->photo_path);
        $this->assertNotNull($kaspulIntern->phone);
        $this->assertSame(6, $kaspulIntern->semester);

        // Update metadata via endpoint
        $this->actingAs($superAdmin)->patch(route('dashboard.interns.metadata', $kaspulIntern), [
            'phone' => '0811-9988-7766',
            'gender' => 'L',
            'birth_place' => 'Banjarbaru',
            'birth_date' => '2005-03-14',
            'semester' => 7,
            'address' => 'Jl. Mistar Cokrokusumo, Banjarbaru',
            'emergency_contact_name' => 'H. Syamsuddin (Ayah)',
            'emergency_contact_phone' => '0812-0000-1111',
            'supervisor_name' => 'Dr. Yuslena Sari',
            'supervisor_contact' => '0813-0000-2222',
            'redirect_tab' => 'interns',
        ])->assertRedirect(route('dashboard', ['tab' => 'interns']));

        $kaspulIntern->refresh();
        $this->assertSame('0811-9988-7766', $kaspulIntern->phone);
        $this->assertSame(7, $kaspulIntern->semester);
        $this->assertSame('Banjarbaru', $kaspulIntern->birth_place);
        $this->assertSame('0812-0000-1111', $kaspulIntern->emergency_contact_phone);
        $this->assertSame('Dr. Yuslena Sari', $kaspulIntern->supervisor_name);
    }

    public function test_protected_archive_download_enforces_role_security(): void
    {
        $kaspul = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia.putri@mhs.ulm.ac.id')->firstOrFail();

        // Kaspul can preview & download his own CV
        $this->actingAs($kaspul)
            ->get(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $kaspul->internProfile->id]))
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($kaspul)
            ->get(route('dashboard.archives.download', ['type' => 'cv', 'id' => $kaspul->internProfile->id]))
            ->assertStatus(200);

        // Kaspul is forbidden (403) from previewing or downloading Nadia's CV
        $this->actingAs($kaspul)
            ->get(route('dashboard.archives.preview', ['type' => 'cv', 'id' => $nadia->internProfile->id]))
            ->assertStatus(403);

        $this->actingAs($kaspul)
            ->get(route('dashboard.archives.download', ['type' => 'cv', 'id' => $nadia->internProfile->id]))
            ->assertStatus(403);
    }

    public function test_super_admin_can_create_mentor_and_group_or_remove_interns(): void
    {
        $superAdmin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $kaspulIntern = InternProfile::whereHas('user', fn ($q) => $q->where('email', 'kaspul.anwar@mhs.ulm.ac.id'))->firstOrFail();

        // 1. Super Admin adds a new Mentor account (cukup nama + email; pembimbing melengkapi sendiri)
        $this->actingAs($superAdmin)->post(route('dashboard.mentors.store'), [
            'name' => 'Rahmat Hidayat, SST.',
            'email' => 'rahmat.hidayat@bps.go.id',
        ])->assertRedirect();

        $newMentorUser = User::where('email', 'rahmat.hidayat@bps.go.id')->firstOrFail();
        $this->assertNotNull($newMentorUser->mentorProfile);
        $this->assertTrue($newMentorUser->must_change_password);
        $this->assertTrue($newMentorUser->needsOnboarding());

        // 2. Super Admin groups Kaspul under the new Mentor
        $this->actingAs($superAdmin)->post(route('dashboard.mentors.assign'), [
            'mentor_id' => $newMentorUser->mentorProfile->id,
            'intern_ids' => [$kaspulIntern->id],
        ])->assertRedirect();

        $this->assertSame($newMentorUser->mentorProfile->id, $kaspulIntern->fresh()->mentor_id);

        // 3. Super Admin removes (unassigns) Kaspul from the Mentor group
        $this->actingAs($superAdmin)->patch(route('dashboard.mentors.unassign', $kaspulIntern))
            ->assertRedirect();

        $this->assertNull($kaspulIntern->fresh()->mentor_id);
    }

    public function test_every_role_manages_own_account_and_password_needs_current_one(): void
    {
        $mentor = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        // Pembimbing mengisi data diri -> phone di users, jabatan, pendidikan terakhir & keahlian di mentor_profiles
        $this->actingAs($mentor)->post(route('dashboard.profile.update'), [
            'name' => $mentor->name,
            'phone' => '0811-1111-2222',
            'position' => 'Pranata Komputer Ahli Madya',
            'last_education' => 'S2 Ilmu Komputer - UGM',
            'expertise_raw' => 'Laravel, PostgreSQL',
        ])->assertRedirect(route('dashboard', ['tab' => 'profile']));
        $this->assertSame('0811-1111-2222', $mentor->fresh()->phone);
        $this->assertSame('Pranata Komputer Ahli Madya', $mentor->mentorProfile->fresh()->position);
        $this->assertSame('S2 Ilmu Komputer - UGM', $mentor->mentorProfile->fresh()->last_education);

        // Peserta -> tetap tersimpan di intern_profiles, bukan users, dan bisa melihat profil pembimbingnya
        $this->actingAs($intern)->post(route('dashboard.profile.update'), [
            'name' => $intern->name,
            'phone' => '0822-3333-4444',
            'semester' => 7,
            'emergency_contact_name' => 'Wali Peserta',
            'emergency_contact_phone' => '0822-0000-1111',
        ]);
        $this->assertSame('0822-3333-4444', $intern->internProfile->fresh()->phone);
        $this->assertSame('0822-0000-1111', $intern->internProfile->fresh()->emergency_contact_phone);
        $this->assertNull($intern->fresh()->phone);
        $this->actingAs($intern)->get('/dashboard')->assertOk()
            ->assertSee('openMentorDetailModal', false)
            ->assertSee('Pranata Komputer Ahli Madya')
            ->assertSee('S2 Ilmu Komputer - UGM')
            ->assertSee('0811-1111-2222')
            ->assertSee($mentor->mentorProfile->nip);

        // Email & sandi ditolak tanpa sandi lama yang benar, dan email tidak boleh milik akun lain
        $this->actingAs($mentor)->post(route('dashboard.credentials.update'), [
            'email' => 'andi.baru@bps.go.id',
            'current_password' => 'salah',
        ])->assertSessionHasErrors('current_password');
        $this->actingAs($mentor)->post(route('dashboard.credentials.update'), [
            'email' => $intern->email,
            'current_password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($mentor)->post(route('dashboard.credentials.update'), [
            'email' => 'andi.baru@bps.go.id',
            'current_password' => 'password',
            'new_password' => 'sandi-baru-123',
            'new_password_confirmation' => 'sandi-baru-123',
        ])->assertSessionHasNoErrors();
        $this->assertSame('andi.baru@bps.go.id', $mentor->fresh()->email);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandi-baru-123', $mentor->fresh()->password));

        // Pengaturan tampilan tersimpan per akun dan dipakai saat render, untuk semua peran
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'dark', 'font_scale' => 'large'])
            ->assertRedirect(route('dashboard', ['tab' => 'settings']));
        $this->actingAs($intern)->get('/dashboard?tab=settings')->assertOk()
            ->assertSee('data-theme="dark" data-font="large"', false)
            ->assertSee('Mode Warna');
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'neon', 'font_scale' => 'large'])
            ->assertSessionHasErrors('theme');

        // Manajemen Pengguna hanya untuk Super Admin
        $this->actingAs($mentor->fresh())->get('/dashboard?tab=users')->assertOk()->assertDontSee('Pengguna & Hak Akses', false);
    }

    public function test_only_super_admin_manages_accounts_and_roles(): void
    {
        $superAdmin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $busyMentor = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail(); // punya peserta ACTIVE
        $freeMentor = User::where('email', 'dewi.distribusi@bps.go.id')->firstOrFail(); // tanpa peserta
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $act = fn (User $as, User $target, string $action) => $this->actingAs($as)
            ->patch(route('dashboard.accounts.update', $target), ['action' => $action]);

        // Selain Super Admin ditolak
        $act($busyMentor, $freeMentor, 'promote')->assertForbidden();
        $act($intern, $intern, 'promote')->assertForbidden();

        // Peserta tidak bisa dijadikan Super Admin; pembimbing dengan bimbingan aktif ditahan
        $act($superAdmin, $intern, 'promote')->assertSessionHasErrors('account');
        $act($superAdmin, $busyMentor, 'promote')->assertSessionHasErrors('account');
        $this->assertSame('MENTOR', $busyMentor->fresh()->role);

        // Super Admin tidak bisa mengunci dirinya sendiri
        $act($superAdmin, $superAdmin, 'deactivate')->assertSessionHasErrors('account');
        $this->assertTrue($superAdmin->fresh()->is_active);

        // Naik lalu turun peran
        $act($superAdmin, $freeMentor, 'promote')->assertSessionHasNoErrors();
        $this->assertSame('SUPER_ADMIN', $freeMentor->fresh()->role);
        $this->actingAs($superAdmin)->get('/dashboard?tab=users')->assertOk()->assertSee('Pengguna & Hak Akses', false);
        $act($superAdmin, $freeMentor, 'demote');
        $this->assertSame('MENTOR', $freeMentor->fresh()->role);

        // Reset sandi mematikan sandi lama; nonaktif menolak login
        $act($superAdmin, $intern, 'reset_password')->assertSessionHasNoErrors();
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('password', $intern->fresh()->password));

        $act($superAdmin, $freeMentor, 'deactivate');
        auth()->logout();
        $this->post('/login', ['email' => $freeMentor->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_overview_is_scoped_per_role_and_letters_projects_follow_new_rules(): void
    {
        $admin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail(); // membimbing Kaspul & Fauzil
        $kaspul = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia.putri@mhs.ulm.ac.id')->firstOrFail(); // MagangHub, bimbingan Rina
        $names = fn ($response, string $key) => $response->viewData($key)->pluck('user.name')->all();

        // Ringkasan: admin semua, pembimbing hanya bimbingannya, peserta hanya dirinya
        $this->assertCount(6, $this->actingAs($admin)->get('/dashboard')->assertOk()->viewData('summaryInterns'));
        $mentorDash = $this->actingAs($mentor)->get('/dashboard')->assertOk();
        $this->assertEqualsCanonicalizing(['M. Kaspul Anwar', 'Achmad Fauzil Adhiem'], $names($mentorDash, 'summaryInterns'));
        $this->assertCount(6, $mentorDash->viewData('allInterns')); // tetap boleh melihat peserta lain di tab lain
        $internDash = $this->actingAs($kaspul)->get('/dashboard')->assertOk()->assertDontSee('Nadia Putri Azzahra');
        $this->assertSame(['M. Kaspul Anwar'], $names($internDash, 'allInterns'));

        // Kalender: hanya aktif & mendatang (alumni tidak masuk), nomor batch konsisten untuk Admin & Pembimbing; peserta melihat kartu progres personal
        $this->travelTo('2026-11-16');
        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('Program Pemagangan Nasional')
            ->assertSee('Batch 2 · 2026')
            ->assertDontSee('Batch 1 · 2026')
            ->assertSee('Kategori')
            ->assertDontSee('Rombongan')
            ->assertSee('id="calScroll"', false);
        // Pembimbing Rina (hanya membimbing Nadia di Batch 2, bukan Batch 1) tetap melihat Batch 2 · 2026
        $rina = User::where('email', 'rina.sosial@bps.go.id')->firstOrFail();
        $this->actingAs($rina)->get('/dashboard')->assertOk()->assertSee('Batch 2 · 2026')->assertDontSee('Batch 1 · 2026');
        // Peserta yang belum mulai (Ahmad Fikri, mulai 20 Nov) tidak ditagih todo evaluasi sebelum hari pertama
        $fikri = User::where('email', 'fikri.haikal@smkn1mtp.sch.id')->firstOrFail();
        $this->actingAs($fikri)->get('/dashboard')->assertOk()->assertDontSee('Anda belum mengevaluasi pembimbing Anda');
        $this->actingAs($kaspul)->get('/dashboard')->assertSee('id="internJourneyCard"', false)->assertDontSee('id="calScroll"', false)->assertDontSee('Nadia Putri Azzahra');

        // Aktif vs alumni: tanggal selesai yang lewat mengalahkan status ACTIVE
        $kaspul->internProfile->update(['end_date' => now()->subDay()]);
        $this->assertNotContains('M. Kaspul Anwar', $names($this->actingAs($admin)->get('/dashboard?tab=interns'), 'interns'));
        $this->assertContains('M. Kaspul Anwar', $names($this->actingAs($admin)->get('/dashboard?tab=interns&filter_group=alumni'), 'interns'));

        // Surat gabungan bertipe, dan peserta bisa punya pengajuan + penerimaan
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-001/BPS/6303/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $kaspul->internProfile->institution_id,
            'letter_date' => '2026-09-28',
            'intern_ids' => [$kaspul->internProfile->id, $nadia->internProfile->id],
            'pdf_file' => \Illuminate\Http\UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['PENGAJUAN', 'PENERIMAAN'], $kaspul->internProfile->letters()->pluck('type')->all());
        $accept = \App\Models\InternshipLetter::where('type', 'PENERIMAAN')->latest('id')->firstOrFail();
        $fauzil = User::where('email', 'fauzil.adhiem@mhs.ulm.ac.id')->firstOrFail();
        $this->actingAs($nadia)->get(route('dashboard.archives.download', ['type' => 'letter', 'id' => $accept->id]))->assertOk();
        $this->actingAs($fauzil)->get(route('dashboard.archives.download', ['type' => 'letter', 'id' => $accept->id]))->assertForbidden();

        // MagangHub tanpa proyek akhir sampai pembimbing/admin mewajibkannya
        $this->assertFalse($nadia->internProfile->has_project);
        $project = ['title' => 'Judul', 'category' => 'ANALISIS_DATA', 'description' => 'Deskripsi proyek'];
        $this->actingAs($nadia)->get('/dashboard?tab=projects')->assertOk()->assertDontSee('id="projectsGridView"', false)->assertDontSee('id="modalProjectForm"', false);
        $this->actingAs($nadia)->post(route('dashboard.projects.store'), $project)->assertForbidden();
        $this->actingAs($nadia)->patch(route('dashboard.interns.project', $nadia->internProfile))->assertForbidden();
        $this->actingAs($admin)->patch(route('dashboard.interns.project', $nadia->internProfile))->assertRedirect();
        $this->actingAs($nadia->fresh())->post(route('dashboard.projects.store'), $project)->assertSessionHasNoErrors();
        $this->assertSame('Judul', $nadia->internProfile->projects()->firstOrFail()->title);

        // Admin dapat edit & hapus surat kolektif
        $this->actingAs($admin)->patch(route('dashboard.letters.update', $accept), [
            'letter_number' => 'B-001/BPS/6303/2026-REV',
            'type' => 'PENERIMAAN',
            'institution_id' => $kaspul->internProfile->institution_id,
            'letter_date' => '2026-09-29',
            'intern_ids' => [$kaspul->internProfile->id],
            'notes' => 'Revisi surat penerimaan',
        ])->assertSessionHasNoErrors();
        $this->assertSame('B-001/BPS/6303/2026-REV', $accept->fresh()->letter_number);
        $this->actingAs($admin)->delete(route('dashboard.letters.destroy', $accept))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('internship_letters', ['id' => $accept->id]);
    }

    public function test_dashboard_sidebar_uses_iconsax_toggle_and_simpler_menu_icons_for_all_roles(): void
    {
        $sidebarLeftPath = 'M7.97 22.75c-.41 0-.75-.34-.75-.75V2';
        $sidebarRightPath = 'M14.97 22.75c-.41 0-.75-.34-.75-.75V2';
        $archiveBoxPath = 'm20.25 7.5-.625 10.632';
        $academicCapPath = 'M4.26 10.147a60.438 60.438 0 0 0-.491 6.347';
        $oldBuildingOffice2Path = 'M2.25 21h19.5m-18-18v18m10.5-18v18';
        $oldDocumentTextPath = 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5';

        $roles = [
            ['email' => 'kepala.banjar@bps.go.id', 'hasInstitutions' => true],
            ['email' => 'andi.ipds@bps.go.id', 'hasInstitutions' => true],
            ['email' => 'kaspul.anwar@mhs.ulm.ac.id', 'hasInstitutions' => false],
        ];

        foreach ($roles as $case) {
            $user = User::where('email', $case['email'])->firstOrFail();
            $res = $this->actingAs($user)->get('/dashboard');

            $res->assertOk();
            $res->assertSee($sidebarLeftPath, false);
            $res->assertSee($sidebarRightPath, false);
            $res->assertSee($archiveBoxPath, false);
            $res->assertDontSee($oldDocumentTextPath, false);
            $res->assertDontSee($oldBuildingOffice2Path, false);

            if ($case['hasInstitutions']) {
                $res->assertSee($academicCapPath, false);
            } else {
                $res->assertDontSee($academicCapPath, false);
            }
        }
    }

    public function test_super_admin_overview_renders_separate_institution_and_major_charts_below_calendar(): void
    {
        $admin = User::where('email', 'kepala.banjar@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'andi.ipds@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        $res = $this->actingAs($admin)->get('/dashboard')->assertOk();
        $html = $res->getContent();

        $res->assertSee('id="distAnalyticsSection"', false)
            ->assertSee('id="distCardInst"', false)
            ->assertSee('id="distCardMajor"', false)
            ->assertDontSee('dist-toolbar', false)
            ->assertSee('data-dist-pop-trigger="filter"', false)
            ->assertSee('data-dist-pop-trigger="export"', false)
            ->assertSee('data-dist-pop="filter" data-dist-for="institution"', false)
            ->assertSee('data-dist-pop="filter" data-dist-for="major"', false)
            ->assertSee('data-dist-export="institution" data-dist-fmt="png"', false)
            ->assertSee('data-dist-export="institution" data-dist-fmt="jpg"', false)
            ->assertSee('data-dist-export="major" data-dist-fmt="png"', false)
            ->assertSee('data-dist-export="major" data-dist-fmt="jpg"', false)
            ->assertDontSee('data-admin-dist="institusi"', false);

        // Pastikan blok diagram berada di bawah kalender timeline
        $calPos = strpos($html, 'id="calScroll"');
        $distPos = strpos($html, 'id="distAnalyticsSection"');
        $this->assertNotFalse($calPos);
        $this->assertNotFalse($distPos);
        $this->assertGreaterThan($calPos, $distPos);

        // Pembimbing & peserta tidak melihat blok analitik kantor tersebut
        $this->actingAs($mentor)->get('/dashboard')->assertOk()->assertDontSee('id="distAnalyticsSection"', false);
        $this->actingAs($intern)->get('/dashboard')->assertOk()->assertDontSee('id="distAnalyticsSection"', false);
    }
}
