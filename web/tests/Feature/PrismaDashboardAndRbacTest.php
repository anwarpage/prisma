<?php

namespace Tests\Feature;

use App\Models\EvaluationAspect;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\MentorFeedback;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use App\Services\EvaluationScheduleService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        $this->post('/auth/sso-bps', ['sso_email' => 'ahmad.zaki@bps.go.id'])->assertNotFound();
        $this->assertGuest();

        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $this->actingAs($intern)->post('/dashboard/switch-account', ['target_email' => 'ahmad.zaki@bps.go.id']);
        $this->assertSame('INTERN', auth()->user()->role);
    }

    public function test_demo_credentials_note_is_hidden_outside_local(): void
    {
        $this->get('/login')->assertDontSee('ahmad.zaki@bps.go.id');
    }

    public function test_login_handles_inactive_uppercase_remember_and_per_account_throttle(): void
    {
        // Akun nonaktif ditolak langsung di POST /login dan mempertahankan input + remember
        $inactive = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->post('/login', [
            'email' => 'andi.pratama@bps.go.id',
            'password' => 'password',
            'remember' => '1',
        ])->assertSessionHasErrors('email')
            ->assertSessionHasInput('email', 'andi.pratama@bps.go.id')
            ->assertSessionHasInput('remember', '1');
        $this->assertGuest();

        // 5 kali gagal pada satu akun tidak memblokir akun lain di IP kantor yang sama
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'rina.wulandari@bps.go.id', 'password' => 'salah']);
        }
        $this->post('/login', ['email' => 'rina.wulandari@bps.go.id', 'password' => 'password'])->assertStatus(429);

        // Email berhuruf kapital + spasi tetap berhasil login dan menerbitkan recaller cookie bila remember=1
        $ok = $this->post('/login', [
            'email' => '  Ahmad.Zaki@BPS.go.id ',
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
            'email' => 'andi.pratama@bps.go.id',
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
        $dash->assertSee('activitiesTopBtn', false);
        $dash->assertDontSee('notifMenuBtn', false);
        $dash->assertDontSee('db-todo-pill', false);
        $dash->assertDontSee('db-nav-group__chev', false);
        $dash->assertSee('bps.avif', false);
        $this->get('/dashboard?tab=interns')->assertOk()->assertSee('data-tab-search="interns"', false);
    }

    public function test_monthly_evaluation_isolation_questionnaire_snapshots_curriculum_limit_and_detail_page(): void
    {
        $this->travelTo('2026-12-10');

        $kepala = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $adminOps = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();
        $mentorA = User::where('email', 'budi.santoso@bps.go.id')->firstOrFail();
        $mentorB = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
        $mentorAndi = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail(); // Dual-Hat SUPER_ADMIN + Pembimbing Fauzil
        $fauzil = User::where('email', 'fauzil.adhiem@mhs.ulm.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia.putri@mhs.ulm.ac.id')->firstOrFail();

        // 1. Isolasi evaluasi bulanan antar mentor murni; Kepala BPS & Admin melihat semua evaluasi
        $mentorAEvals = MonthlyEvaluation::visibleTo($mentorA)->get();
        $mentorBEvals = MonthlyEvaluation::visibleTo($mentorB)->get();
        $kepalaEvals = MonthlyEvaluation::visibleTo($kepala)->get();

        $this->assertTrue($mentorAEvals->every(fn (MonthlyEvaluation $e) => $e->mentor_id === $mentorA->mentorProfile->id));
        $this->assertTrue($mentorBEvals->every(fn (MonthlyEvaluation $e) => $e->mentor_id === $mentorB->mentorProfile->id));
        $this->assertGreaterThan($mentorAEvals->count(), $kepalaEvals->count());

        // 2. Zero-Trust Blind Review: Nadia masih aktif -> tersegel untuk Mentor B & terblokir untuk Admin/Super Admin, terbuka EKSKLUSIF untuk Kepala BPS
        $nadiaFeedback = MentorFeedback::where('intern_id', $nadia->internProfile->id)->firstOrFail();
        $this->assertFalse($nadiaFeedback->isUnlockedFor($mentorB));
        $this->assertFalse($nadiaFeedback->isUnlockedFor($adminOps));
        $this->assertFalse($nadiaFeedback->isUnlockedFor($mentorAndi));
        $this->assertTrue($nadiaFeedback->isUnlockedFor($kepala));
        $this->assertTrue($nadiaFeedback->isUnlockedFor($nadia));

        // Alumni Rizky -> umpan balik akhir terbuka untuk mentornya (Budi) dan Kepala BPS, tetap tidak untuk Admin lain
        $rizky = User::where('email', 'rizky.pratama@poliban.ac.id')->firstOrFail();
        $rizkyFeedback = MentorFeedback::where('intern_id', $rizky->internProfile->id)->firstOrFail();
        $this->assertTrue($rizkyFeedback->isUnlockedFor($mentorA));
        $this->assertTrue($rizkyFeedback->isUnlockedFor($kepala));
        $this->assertFalse($rizkyFeedback->isUnlockedFor($adminOps));

        // 3. Admin Administrasi mengelola 8 aspek standar; Mentor murni & Kepala BPS tidak boleh menyentuh aspek global
        $globalAspect = EvaluationAspect::global()->ordered()->firstOrFail();
        $this->actingAs($mentorA)->patch(route('dashboard.evaluation-aspects.update', $globalAspect), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($kepala)->patch(route('dashboard.evaluation-aspects.update', $globalAspect), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($adminOps)->post(route('dashboard.evaluation-aspects.store'), ['name' => 'Kepatuhan SOP Kantor', 'scope' => 'GLOBAL'])->assertSessionHasNoErrors();
        $this->assertSame(9, EvaluationAspect::global()->active()->count());

        // 4. Pembimbing (termasuk Dual-Hat Andi) mengelola Capaian Kurikulum sendiri (maksimal 5 aktif); mentor lain ditolak
        $this->assertSame(2, EvaluationAspect::curriculumForMentor($mentorAndi->mentorProfile->id)->active()->count());
        for ($i = 3; $i <= 5; $i++) {
            $this->actingAs($mentorAndi)->post(route('dashboard.evaluation-aspects.store'), ['name' => "Kurikulum IPDS #{$i}", 'scope' => 'CURRICULUM'])->assertSessionHasNoErrors();
        }
        $this->assertSame(5, EvaluationAspect::curriculumForMentor($mentorAndi->mentorProfile->id)->active()->count());
        // Aspek ke-6 harus ditolak
        $this->actingAs($mentorAndi)->post(route('dashboard.evaluation-aspects.store'), ['name' => 'Kurikulum Keenam', 'scope' => 'CURRICULUM'])
            ->assertSessionHasErrors('aspect');
        $this->assertSame(5, EvaluationAspect::curriculumForMentor($mentorAndi->mentorProfile->id)->active()->count());

        $mentorACurriculum = EvaluationAspect::curriculumForMentor($mentorAndi->mentorProfile->id)->firstOrFail();
        $this->actingAs($mentorB)->delete(route('dashboard.evaluation-aspects.destroy', $mentorACurriculum))->assertForbidden();

        // 5. Pembimbing Fauzil (Andi Dual-Hat) mengirim Evaluasi Bulanan Bulan 2 (skala SB/B/C/K)
        $activeAspects = EvaluationAspect::global()->active()->ordered()->get()
            ->concat(EvaluationAspect::curriculumForMentor($mentorAndi->mentorProfile->id)->active()->ordered()->get());
        $grades = $activeAspects->mapWithKeys(fn (EvaluationAspect $a) => [$a->id => 'SB'])->all();

        // Mentor lain & Kepala BPS tidak boleh menilai Fauzil
        $this->actingAs($mentorB)->post(route('dashboard.evaluations.monthly.store', ['intern' => $fauzil->internProfile, 'period' => 2]), [
            'grades' => $grades,
            'comment_text' => 'Percobaan lintas mentor harus ditolak',
        ])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.evaluations.monthly.store', ['intern' => $fauzil->internProfile, 'period' => 2]), [
            'grades' => $grades,
            'comment_text' => 'Kepala BPS tidak menilai langsung',
        ])->assertForbidden();

        // Andi (pembimbing Fauzil) sukses menilai Bulan 2 Fauzil
        $this->actingAs($mentorAndi)->post(route('dashboard.evaluations.monthly.store', ['intern' => $fauzil->internProfile, 'period' => 2]), [
            'grades' => $grades,
            'comment_text' => 'Desain UI/UX PRISMA sangat rapi, konsisten dengan identitas visual BPS, dan tuntas tepat waktu.',
        ])->assertRedirect(route('dashboard.interns.show', ['intern' => $fauzil->internProfile, 'section' => 'evaluations', 'period' => 2]));

        $evalMonth2 = MonthlyEvaluation::where('intern_id', $fauzil->internProfile->id)->where('period_number', 2)->with('scores')->firstOrFail();
        $this->assertSame('SB', $evalMonth2->grade_summary);
        $this->assertSame(4.0, $evalMonth2->score_avg);
        $this->assertCount($activeAspects->count(), $evalMonth2->scores);

        // Snapshot immutability: menghapus aspek kurikulum tidak merusak histori penilaian Bulan 2
        $originalName = $mentorACurriculum->name;
        $this->actingAs($mentorAndi)->delete(route('dashboard.evaluation-aspects.destroy', $mentorACurriculum))->assertSessionHasNoErrors();
        $this->assertTrue($evalMonth2->fresh()->scores->contains('aspect_name_snapshot', $originalName));

        // 6. Halaman Detail Peserta dedicated: Kepala BPS, Admin, Pembimbing pemilik, & Intern pemilik bisa akses; Intern lain & Mentor lain 403
        $this->actingAs($kepala)->get(route('dashboard.interns.show', ['intern' => $fauzil->internProfile, 'section' => 'evaluations']))
            ->assertOk()
            ->assertSee('Evaluasi Bulanan')
            ->assertSee($originalName);
        $this->actingAs($fauzil)->get(route('dashboard.interns.show', ['intern' => $fauzil->internProfile, 'section' => 'evaluations']))
            ->assertOk()
            ->assertSee('Desain UI/UX PRISMA sangat rapi');
        $this->actingAs($nadia)->get(route('dashboard.interns.show', $fauzil->internProfile))->assertForbidden();
        $this->actingAs($mentorB)->get(route('dashboard.interns.show', ['intern' => $fauzil->internProfile, 'section' => 'evaluations']))
            ->assertForbidden();

        // 7. Edge case siklus tanggal masuk: 31 Jan -> 30 Apr menghasilkan 3 periode aman tanpa overflow Februari
        $edgeIntern = new InternProfile(['start_date' => '2026-01-31', 'end_date' => '2026-04-30']);
        $edgePeriods = EvaluationScheduleService::periodsFor($edgeIntern, Carbon::parse('2026-03-10'));
        $this->assertCount(3, $edgePeriods);
        $this->assertSame('2026-01-31', $edgePeriods[0]['period_start']->toDateString());
        $this->assertSame('2026-02-27', $edgePeriods[0]['period_end']->toDateString());
        $this->assertSame('2026-04-30', $edgePeriods[2]['period_end']->toDateString());
        $this->assertSame('OVERDUE', $edgePeriods[0]['status']);
        $this->assertSame('UPCOMING', $edgePeriods[1]['status']);

        // 8. Seluruh sub-tampilan tab Evaluasi untuk semua peran ter-render bersih (HTTP 200)
        foreach (['evaluations', 'feedbacks'] as $v) {
            $this->actingAs($kepala)->get("/dashboard?tab=reviews&view={$v}")->assertOk();
        }
        foreach (['evaluations', 'queue', 'curriculum', 'feedbacks', 'aspects'] as $v) {
            $this->actingAs($adminOps)->get("/dashboard?tab=reviews&view={$v}")->assertOk();
        }
        foreach (['queue', 'history', 'curriculum', 'feedbacks'] as $v) {
            $this->actingAs($mentorB)->get("/dashboard?tab=reviews&view={$v}")->assertOk();
        }
        foreach (['monthly', 'feedback'] as $v) {
            $this->actingAs($fauzil)->get("/dashboard?tab=reviews&view={$v}")->assertOk();
        }
    }

    public function test_intern_metadata_and_10_point_scale_validation(): void
    {
        $superAdmin = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();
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
        $superAdmin = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();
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
        $mentor = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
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
            ->assertSee(route('dashboard.mentors.show', $mentor->mentorProfile), false)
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
        $this->assertTrue(Hash::check('sandi-baru-123', $mentor->fresh()->password));

        // Pengaturan tampilan tersimpan per akun dan dipakai saat render, untuk semua peran
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'dark', 'font_scale' => 'large'])
            ->assertRedirect(route('dashboard', ['tab' => 'settings']));
        $this->actingAs($intern)->get('/dashboard?tab=settings')->assertOk()
            ->assertSee('data-theme="dark" data-font="large"', false)
            ->assertSee('Mode Warna');
        $this->actingAs($intern)->post(route('dashboard.settings.update'), ['theme' => 'neon', 'font_scale' => 'large'])
            ->assertSessionHasErrors('theme');

        // Manajemen Pengguna tidak tampil untuk pembimbing murni
        $pureMentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
        $this->actingAs($pureMentor)->get('/dashboard?tab=users')->assertOk()->assertDontSee('Pengguna &amp; Hak Akses', false);
    }

    public function test_only_super_admin_manages_accounts_and_roles(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
        $busyMentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail(); // punya peserta ACTIVE (Nadia)
        $freeMentor = User::where('email', 'dewi.kartika@bps.go.id')->firstOrFail(); // tanpa peserta
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $act = fn (User $as, User $target, string $action, array $extra = []) => $this->actingAs($as)
            ->patch(route('dashboard.accounts.update', $target), array_merge(['action' => $action], $extra));

        // Selain Super Admin/Admin ditolak; Admin tidak bisa promosi peran
        $act($busyMentor, $freeMentor, 'promote')->assertForbidden();
        $act($intern, $intern, 'promote')->assertForbidden();

        // Peserta tidak bisa dijadikan Super Admin; pembimbing dengan bimbingan aktif ditahan jika diangkat jadi Kepala BPS
        $act($superAdmin, $intern, 'promote')->assertSessionHasErrors('account');
        $act($superAdmin, $busyMentor, 'change_role', ['role' => User::ROLE_KEPALA_BPS])->assertSessionHasErrors('account');
        $this->assertSame('MENTOR', $busyMentor->fresh()->role);

        // Super Admin tidak bisa mengunci dirinya sendiri
        $act($superAdmin, $superAdmin, 'deactivate')->assertSessionHasErrors('account');
        $this->assertTrue($superAdmin->fresh()->is_active);

        // Naik lalu turun peran
        $act($superAdmin, $freeMentor, 'promote')->assertSessionHasNoErrors();
        $this->assertSame('SUPER_ADMIN', $freeMentor->fresh()->role);
        $this->actingAs($superAdmin)->get('/dashboard?tab=users')->assertOk()->assertSee('Pengguna &amp; Hak Akses', false);
        $act($superAdmin, $freeMentor, 'demote');
        $this->assertSame('MENTOR', $freeMentor->fresh()->role);

        // Reset sandi mematikan sandi lama; nonaktif menolak login
        $act($superAdmin, $intern, 'reset_password')->assertSessionHasNoErrors();
        $this->assertFalse(Hash::check('password', $intern->fresh()->password));

        $act($superAdmin, $freeMentor, 'deactivate', ['deactivation_reason' => 'Mutasi / Pindah Satker']);
        auth()->logout();
        $this->post('/login', ['email' => $freeMentor->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_overview_is_scoped_per_role_and_letters_projects_follow_new_rules(): void
    {
        $admin = User::where('email', 'siti.rahmawati@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail(); // membimbing Nadia (pure mentor)
        $kaspul = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $nadia = User::where('email', 'nadia.putri@mhs.ulm.ac.id')->firstOrFail(); // MagangHub, bimbingan Rina
        $names = fn ($response, string $key) => $response->viewData($key)->pluck('user.name')->all();

        // Ringkasan: admin semua, pembimbing hanya bimbingannya (termasuk riwayat), peserta hanya dirinya
        $this->assertCount(6, $this->actingAs($admin)->get('/dashboard')->assertOk()->viewData('summaryInterns'));
        $mentorDash = $this->actingAs($mentor)->get('/dashboard')->assertOk();
        $this->assertEqualsCanonicalizing(['Nadia Putri Azzahra'], $names($mentorDash, 'summaryInterns'));
        $this->assertEqualsCanonicalizing(['Nadia Putri Azzahra'], $names($mentorDash, 'allInterns'));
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
        $rina = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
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
        Storage::fake('local');
        $this->actingAs($admin)->post(route('dashboard.letters.store'), [
            'letter_number' => 'B-001/BPS/6303/2026',
            'type' => 'PENERIMAAN',
            'institution_id' => $kaspul->internProfile->institution_id,
            'letter_date' => '2026-09-28',
            'intern_ids' => [$kaspul->internProfile->id, $nadia->internProfile->id],
            'pdf_file' => UploadedFile::fake()->create('terima.pdf', 10, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['PENGAJUAN', 'PENERIMAAN'], $kaspul->internProfile->letters()->pluck('type')->all());
        $accept = InternshipLetter::where('type', 'PENERIMAAN')->latest('id')->firstOrFail();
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

    public function test_dashboard_sidebar_uses_unified_lucide_icons_single_layer_and_clean_navigation_for_all_roles(): void
    {
        $panelLeftRect = 'width="18" height="18" x="3" y="3" rx="2"';
        $panelLeftDivider = 'd="M9 3v18"';
        $menuPath = 'd="M4 5h16"';
        $oldHeroiconBars3Path = 'M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5';
        $oldIconsaxLeftPath = 'M7.97 22.75c-.41 0-.75-.34-.75-.75V2';
        $oldIconsaxRightPath = 'M14.97 22.75c-.41 0-.75-.34-.75-.75V2';

        $archivePath = 'd="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"';
        $fileCheckPath = 'd="m9 15 2 2 4-4"';
        $folderUserPath = 'd="M10.254 20H4a2 2 0 0 1-2-2V5';
        $shieldKeyholePath = 'd="M12 13v3"';
        $inboxPath = 'points="22 12 16 12 14 15 10 15 8 12 2 12"';
        $circleUserPath = 'd="M7 20.662V19a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v1.662"';

        $roles = [
            ['email' => 'andi.pratama@bps.go.id', 'hasAdminMentorMenus' => true, 'hasSistemGroup' => true],
            ['email' => 'ahmad.zaki@bps.go.id', 'hasAdminMentorMenus' => true, 'hasSistemGroup' => true],
            ['email' => 'siti.rahmawati@bps.go.id', 'hasAdminMentorMenus' => true, 'hasSistemGroup' => true],
            ['email' => 'rina.wulandari@bps.go.id', 'hasAdminMentorMenus' => false, 'hasSistemGroup' => false],
            ['email' => 'kaspul.anwar@mhs.ulm.ac.id', 'hasAdminMentorMenus' => false, 'hasSistemGroup' => false],
        ];

        foreach ($roles as $case) {
            $user = User::where('email', $case['email'])->firstOrFail();
            $res = $this->actingAs($user)->get('/dashboard');

            $res->assertOk();
            $res->assertSee($panelLeftRect, false);
            $res->assertSee($panelLeftDivider, false);
            $res->assertSee('ic-18', false);
            $res->assertSee($menuPath, false);
            $res->assertDontSee($oldHeroiconBars3Path, false);
            $res->assertDontSee($oldIconsaxLeftPath, false);
            $res->assertDontSee($oldIconsaxRightPath, false);
            $res->assertSee('const SIDEBAR_MOBILE_MAX_WIDTH = 1080;', false);
            $res->assertDontSee('window.innerWidth <= 960', false);
            $res->assertDontSee('window.innerWidth > 960', false);

            // Single-layer Lucide sidebar icons, no sidebar badges, Aktivitas in topbar
            $res->assertSee('db-nav-icon__glyph', false);
            $res->assertDontSee('db-nav-icon__outline', false);
            $res->assertDontSee('db-nav-icon__solid', false);
            $res->assertDontSee('db-nav-item__badge', false);
            $res->assertDontSee('id="navGroup-data-master"', false);
            $res->assertSee('class="db-top-icon-btn', false);
            $res->assertSee($inboxPath, false);
            $res->assertSee($circleUserPath, false);
            $res->assertSee($archivePath, false);
            $res->assertSee($fileCheckPath, false);

            // Tidak ada karakter panah mentah di HTML dashboard overview
            $res->assertDontSee('&rarr;', false);
            $res->assertDontSee('&nearr;', false);
            $res->assertDontSee('&lsaquo;', false);
            $res->assertDontSee('&rsaquo;', false);

            if ($case['hasAdminMentorMenus']) {
                $res->assertSee($folderUserPath, false);
            } else {
                $res->assertDontSee($folderUserPath, false);
            }

            if ($case['hasSistemGroup']) {
                $res->assertSee('id="navGroup-sistem">Sistem</div>', false);
                $res->assertSee($shieldKeyholePath, false);
            } else {
                $res->assertDontSee('id="navGroup-sistem"', false);
                $res->assertDontSee($shieldKeyholePath, false);
            }

            // Label grup sidebar "Utama" & "Magang", aksesibilitas grup, serta breadcrumb "Utama / Ringkasan"
            $res->assertSee('role="group" aria-labelledby="navGroup-utama"', false);
            $res->assertSee('id="navGroup-utama">Utama</div>', false);
            $res->assertSee('id="navGroup-magang">Magang</div>', false);
            $res->assertSee('<span class="db-top__group" id="dbTopGroup">Utama</span>', false);
            $res->assertSee('<span class="db-top__title" id="dbTopTitle">Ringkasan</span>', false);
        }

        foreach ($roles as $case) {
            $user = User::where('email', $case['email'])->firstOrFail();

            foreach (['overview', 'activities'] as $utamaTab) {
                $partial = $this->actingAs($user)
                    ->withHeader('X-Prisma-Partial', '1')
                    ->get('/dashboard?tab='.$utamaTab);

                $partial->assertOk()
                    ->assertSee('data-group="Utama"', false)
                    ->assertDontSee('data-group="PRISMA"', false);
            }
        }
    }

    public function test_super_admin_overview_renders_separate_institution_and_major_charts_below_calendar(): void
    {
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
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

    public function test_dashboard_action_dropdown_menus_render_across_tabs_and_roles(): void
    {
        $admin = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'rina.wulandari@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        // Super Admin: tab pengguna, arsip, proyek, detail mentor (Hubungi), aspek evaluasi
        foreach (['users', 'archives', 'projects'] as $tab) {
            $this->actingAs($admin)->get('/dashboard?tab='.$tab)
                ->assertOk()
                ->assertSee('data-action-menu', false)
                ->assertSee('data-action-popover', false)
                ->assertSee('db-action-item__label', false);
        }
        $this->actingAs($admin)->get(route('dashboard.mentors.show', $mentor->mentorProfile))
            ->assertOk()
            ->assertSee('data-action-menu', false)
            ->assertSee('db-action-item__label', false);
        $this->actingAs($admin)->get('/dashboard?tab=reviews&view=aspects')
            ->assertOk()
            ->assertSee('data-action-menu', false);

        // Pembimbing BPS: tab arsip, proyek, detail profil pembimbing sendiri, kurikulum
        foreach (['archives', 'projects'] as $tab) {
            $this->actingAs($mentor)->get('/dashboard?tab='.$tab)
                ->assertOk()
                ->assertSee('data-action-menu', false);
        }
        $this->actingAs($mentor)->get(route('dashboard.mentors.show', $mentor->mentorProfile))
            ->assertOk()
            ->assertSee('data-action-menu', false);
        $this->actingAs($mentor)->get('/dashboard?tab=reviews&view=curriculum')
            ->assertOk()
            ->assertSee('data-action-menu', false);

        // Peserta Magang: tab arsip & proyek akhir
        foreach (['archives', 'projects'] as $tab) {
            $this->actingAs($intern)->get('/dashboard?tab='.$tab)
                ->assertOk()
                ->assertSee('data-action-menu', false);
        }
    }

    public function test_dashboard_app_shell_partial_navigation_and_fast_due_eval_work_for_all_roles(): void
    {
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $mentor = User::where('email', 'andi.pratama@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();

        // Full dashboard contains app-shell hooks, progress bar, and skeleton/prefetch engine
        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('id="dbNavProgress"', false)
            ->assertSee('id="dbMainContainer"', false)
            ->assertSee('id="dbTabModals"', false)
            ->assertSee('function navigateDashboard(', false)
            ->assertSee('function buildSkeletonHtml(', false)
            ->assertSee('function schedulePrefetch(', false);

        // Partial navigation returns only fragment slots (no full HTML document shell)
        foreach (['overview', 'interns', 'archives', 'projects', 'users', 'mentors', 'reviews', 'settings'] as $tab) {
            $res = $this->actingAs($admin)
                ->withHeader('X-Prisma-Partial', '1')
                ->get('/dashboard?tab='.$tab);

            $res->assertOk()
                ->assertSee('data-prisma-partial="1"', false)
                ->assertSee('data-tab="'.$tab.'"', false)
                ->assertSee('data-prisma-slot="main"', false)
                ->assertSee('data-prisma-slot="modals"', false)
                ->assertDontSee('<!doctype html>', false);
        }

        // Partial navigation also works on dedicated intern detail page and for Mentor & Intern roles
        $internProfile = $intern->internProfile()->firstOrFail();
        $this->actingAs($mentor)
            ->withHeader('X-Prisma-Partial', '1')
            ->get(route('dashboard.interns.show', $internProfile))
            ->assertOk()
            ->assertSee('data-prisma-partial="1"', false)
            ->assertSee('data-tab="intern-detail"', false)
            ->assertDontSee('<!doctype html>', false);

        $this->actingAs($intern)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=reviews')
            ->assertOk()
            ->assertSee('data-prisma-partial="1"', false)
            ->assertSee('data-tab="reviews"', false)
            ->assertDontSee('<!doctype html>', false);
    }

    public function test_dashboard_audit_fixes_popover_css_filters_cmd_index_and_intern_overview_safety(): void
    {
        // 1. CSS animasi panel/login tidak boleh menahan transform lewat both/forwards (agar position:fixed popover aksi tidak terdorong keluar layar)
        $css = file_get_contents(public_path('css/dashboard.css'));
        $this->assertNotFalse($css);
        $this->assertDoesNotMatchRegularExpression('/\.db-panel-enter\s*\{[^}]*\bboth\b/i', $css);
        $this->assertDoesNotMatchRegularExpression('/body\.is-login-arrival\s+\.db-main\s*\{[^}]*\bboth\b/i', $css);
        $this->assertStringContainsString('max-height: calc((100dvh - 24px) / var(--db-zoom));', $css);

        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();
        $intern = User::where('email', 'kaspul.anwar@mhs.ulm.ac.id')->firstOrFail();
        $internProfile = $intern->internProfile()->firstOrFail();

        // 2. Proyek Akhir terindeks di Ctrl+K saat mendarat di overview; modal mati & PII tidak bocor ke JSON overview
        $internProfile->update(['emergency_contact_phone' => '0819-9999-8888']);
        $revProject = InternProject::create([
            'intern_id' => $internProfile->id,
            'title' => 'Proyek Revisi Halaman Dua',
            'category' => 'APLIKASI_WEB',
            'description' => 'Deskripsi proyek uji filter server-side.',
            'status' => 'REVISION',
        ]);
        for ($i = 1; $i <= 13; $i++) {
            InternProject::create([
                'intern_id' => $internProfile->id,
                'title' => 'Proyek Approved #'.$i,
                'category' => 'ANALISIS_DATA',
                'description' => 'Deskripsi proyek disetujui #'.$i,
                'status' => 'APPROVED',
                'updated_at' => now()->addMinutes($i),
            ]);
        }

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Proyek Revisi Halaman Dua')
            ->assertDontSee('id="modalInternDetail"', false)
            ->assertDontSee('0819-9999-8888');

        // 3. Filter server-side proyek & angka "Semua" konsisten melampaui paginasi 12 item + init view tanpa DOMContentLoaded
        $totalProjects = InternProject::count();
        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=projects&filter_status=REVISION')
            ->assertOk()
            ->assertSee('Semua ('.$totalProjects.')')
            ->assertSee($revProject->title)
            ->assertDontSee('Proyek Approved #13')
            ->assertDontSee("addEventListener('DOMContentLoaded'", false);

        // 4. Filter server-side arsip surat & init view tanpa DOMContentLoaded
        $this->actingAs($admin)->get('/dashboard?tab=archives&filter_type=PENERIMAAN')
            ->assertOk()
            ->assertDontSee("addEventListener('DOMContentLoaded'", false);

        // 5. Ringkasan peserta aman terhadap nama berapostrof dan tanggal kosong
        $intern->update(['name' => "Syafi'i Mu'min"]);
        $internProfile->update(['start_date' => null, 'end_date' => null, 'cv_file_path' => 'private/pdfs/dummy.pdf']);

        $this->actingAs($intern)->get('/dashboard')
            ->assertOk()
            ->assertSee('Periode belum ditetapkan')
            ->assertDontSee("'CV — Syafi'i", false);
    }

    public function test_per_page_whitelist_grid_view_and_removed_institutions_tab(): void
    {
        $admin = User::where('email', 'ahmad.zaki@bps.go.id')->firstOrFail();

        // Tab institutions sudah dihapus dan jatuh kembali ke overview dengan aman
        $this->actingAs($admin)
            ->withHeader('X-Prisma-Partial', '1')
            ->get('/dashboard?tab=institutions')
            ->assertOk()
            ->assertSee('data-tab="overview"', false);

        // per_page valid (24) pada dataset kecil (<= 12) otomatis menyesuaikan ke 12 sesuai Opsi A (First-Covering Tier)
        $this->actingAs($admin)
            ->get('/dashboard?tab=interns&filter_group=all&per_page=24')
            ->assertOk()
            ->assertSee('id="internsGridView"', false)
            ->assertSee('window.changeDashboardPerPage', false)
            ->assertSee('data-per-page="12"', false)
            ->assertSee('aria-pressed="true"', false)
            ->assertSee('data-per-page="24"', false);

        // per_page tidak valid (99999) jatuh kembali ke default 12
        $this->actingAs($admin)
            ->get('/dashboard?tab=interns&filter_group=all&per_page=99999')
            ->assertOk()
            ->assertSee('data-per-page="12"', false)
            ->assertSee('aria-pressed="true"', false);
    }
}
