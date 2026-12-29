<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\DailyLogbook;
use App\Models\Division;
use App\Models\GovernanceAuditLog;
use App\Models\InternMentorHistory;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\MentorFeedback;
use App\Models\User;
use App\Policies\UserManagementPolicy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleHierarchyAndLifecycleTest extends TestCase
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

    public function test_kepala_bps_is_pure_read_only_oversight_and_exclusive_blind_review_viewer(): void
    {
        $this->travelTo('2026-12-10');

        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $adminOps = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id')->internProfile;
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id')->internProfile;
        $nadiaFeedback = MentorFeedback::where('intern_id', $nadia->id)->firstOrFail();

        // 1. Kepala BPS dapat membuka seluruh halaman utama secara Read-Only
        foreach (['overview', 'interns', 'mentors', 'logbooks', 'projects', 'reviews', 'archives', 'users'] as $tab) {
            $this->actingAs($kepala)->get('/dashboard?tab='.$tab)->assertOk();
        }
        $this->actingAs($kepala)->get('/dashboard?tab=users&view=audit')->assertOk();
        $this->actingAs($kepala)->get(route('dashboard.logbooks.pdf', ['intern_id' => $kaspul->id, 'month' => '2026-12']))->assertOk();

        // 2. Seluruh endpoint mutasi operasional mengembalikan 403 untuk Kepala BPS
        $this->actingAs($kepala)->post(route('dashboard.interns.store'), [
            'name' => 'Test', 'email' => 'x@test.id', 'start_date' => '2026-12-10', 'end_date' => '2027-02-10',
        ])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.mentors.store'), [
            'name' => 'Mentor X', 'email' => 'mx@bps.go.id',
        ])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.divisions.store'), ['name' => 'Tim Baru'])->assertForbidden();
        $this->actingAs($kepala)->patch(route('dashboard.office-quota.update'), ['office_quota' => 50])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.evaluation-aspects.store'), ['name' => 'Aspek X'])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.accounts.store'), [
            'name' => 'Staff X', 'email' => 'sx@bps.go.id', 'role' => User::ROLE_ADMIN,
        ])->assertForbidden();
        $this->actingAs($kepala)->patch(route('dashboard.accounts.update', $adminOps), ['action' => 'reset_password'])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.letters.store'), ['letter_number' => 'B/1'])->assertForbidden();
        $this->actingAs($kepala)->patch(route('dashboard.interns.status', $kaspul), ['status' => 'COMPLETED'])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.projects.store'), [
            'intern_id' => $kaspul->id, 'title' => 'X', 'category' => 'LAINNYA', 'description' => 'Test',
        ])->assertForbidden();
        $logKaspul = DailyLogbook::where('intern_id', $kaspul->id)->firstOrFail();
        $this->actingAs($kepala)->patch(route('dashboard.logbooks.review', $logKaspul), ['approval_status' => 'APPROVED'])->assertForbidden();
        $projKaspul = InternProject::where('intern_id', $kaspul->id)->firstOrFail();
        $this->actingAs($kepala)->post(route('dashboard.projects.milestones.store', $projKaspul), ['title' => 'Catatan Kepala'])->assertForbidden();
        $anyDiv = Division::firstOrFail();
        $this->actingAs($kepala)->delete(route('dashboard.divisions.destroy', $anyDiv))->assertForbidden();
        $anyLetter = InternshipLetter::firstOrFail();
        $this->actingAs($kepala)->delete(route('dashboard.letters.destroy', $anyLetter))->assertForbidden();

        // 3. Blind Review Zero-Trust: HANYA Kepala BPS melihat umpan balik tersegel Nadia; ADMIN & SUPER_ADMIN diblokir total
        $this->assertTrue($nadiaFeedback->isUnlockedFor($kepala));
        $this->assertFalse($nadiaFeedback->isUnlockedFor($adminOps));
        $this->assertFalse($nadiaFeedback->isUnlockedFor($superAdmin));
        $this->assertFalse($nadiaFeedback->isUnlockedFor($mentorRina));

        $this->assertTrue(MentorFeedback::visibleTo($kepala)->whereKey($nadiaFeedback->id)->exists());
        $this->assertFalse(MentorFeedback::visibleTo($adminOps)->whereKey($nadiaFeedback->id)->exists());
        $this->assertFalse(MentorFeedback::visibleTo($superAdmin)->whereKey($nadiaFeedback->id)->exists());

        // Halaman detail Nadia: Kepala BPS melihat komentar Blind Review; Admin & Super Admin tidak mendapat akses section feedback
        $this->actingAs($kepala)
            ->get(route('dashboard.interns.show', ['intern' => $nadia, 'section' => 'feedback']))
            ->assertOk()
            ->assertSee($nadiaFeedback->comment_text);

        $this->actingAs($adminOps)
            ->get(route('dashboard.interns.show', ['intern' => $nadia, 'section' => 'feedback']))
            ->assertOk()
            ->assertDontSee($nadiaFeedback->comment_text);

        $this->actingAs($superAdmin)
            ->get(route('dashboard.interns.show', ['intern' => $nadia, 'section' => 'feedback']))
            ->assertOk()
            ->assertDontSee($nadiaFeedback->comment_text);

        // ActivityLog tidak membocorkan notifikasi feedback mentor lain ke Admin / Super Admin
        $fbLog = ActivityLog::create([
            'actor_id' => $nadia->user_id,
            'intern_id' => $nadia->id,
            'mentor_id' => $nadia->mentor_id,
            'category' => 'EVALUATION',
            'action' => 'mentor_feedback_submitted',
            'title' => 'Nadia mengirim evaluasi akhir pembimbing',
            'created_at' => now(),
        ]);
        $this->assertTrue(ActivityLog::visibleTo($kepala)->whereKey($fbLog->id)->exists());
        $this->assertFalse(ActivityLog::visibleTo($adminOps)->whereKey($fbLog->id)->exists());
        $this->assertFalse(ActivityLog::visibleTo($superAdmin)->whereKey($fbLog->id)->exists());
    }

    public function test_user_management_hierarchy_kepala_rotation_last_super_admin_guard_and_smart_hard_delete(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $kepalaLama = $this->u('ahmad.zaki@bps.go.id');
        $adminOps = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $mentorDewi = $this->u('dewi.kartika@bps.go.id');

        // 1. ADMIN tidak boleh membuat pejabat/admin, dan tidak boleh menyentuh KEPALA_BPS / SUPER_ADMIN / sesama ADMIN
        $this->actingAs($adminOps)->post(route('dashboard.accounts.store'), [
            'name' => 'Kepala Palsu', 'email' => 'palsu@bps.go.id', 'role' => User::ROLE_KEPALA_BPS,
        ])->assertForbidden();
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $kepalaLama), [
            'action' => 'deactivate', 'deactivation_reason' => 'Coba',
        ])->assertForbidden();
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $superAdmin), [
            'action' => 'reset_password',
        ])->assertForbidden();
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $mentorDewi), [
            'action' => 'change_role', 'role' => User::ROLE_ADMIN,
        ])->assertForbidden();

        // Tab Pengguna Admin hanya menampilkan MENTOR & INTERN
        $adminUsersRes = $this->actingAs($adminOps)->get('/dashboard?tab=users&user_status=all')->assertOk();
        $listedRoles = $adminUsersRes->viewData('accounts')->pluck('role')->unique()->all();
        $this->assertNotContains(User::ROLE_SUPER_ADMIN, $listedRoles);
        $this->assertNotContains(User::ROLE_KEPALA_BPS, $listedRoles);
        $this->assertNotContains(User::ROLE_ADMIN, $listedRoles);

        // 2. SUPER_ADMIN melakukan rotasi/pergantian Kepala BPS -> buat Kepala BPS baru, nonaktifkan Kepala BPS lama + tercatat di Audit Log
        $this->actingAs($superAdmin)->post(route('dashboard.accounts.store'), [
            'name' => 'Drs. Kepala BPS Baru, M.Si.',
            'email' => 'kepala.baru@bps.go.id',
            'role' => User::ROLE_KEPALA_BPS,
        ])->assertSessionHasNoErrors();

        $kepalaBaru = $this->u('kepala.baru@bps.go.id');
        $this->assertSame(User::ROLE_KEPALA_BPS, $kepalaBaru->role);
        $this->assertFalse($kepalaBaru->is_mentor_active);
        $this->assertFalse($kepalaBaru->needsOnboarding());

        // Banner transisi (>1 Kepala BPS aktif) muncul untuk Super Admin
        $this->actingAs($superAdmin)->get('/dashboard?tab=users')->assertOk()->assertSee('Masa Transisi Kepala BPS');

        $this->actingAs($superAdmin)->patch(route('dashboard.accounts.update', $kepalaLama), [
            'action' => 'deactivate',
            'deactivation_reason' => 'Pergantian Jabatan / Sertijab',
        ])->assertSessionHasNoErrors();

        $kepalaLama->refresh();
        $this->assertFalse($kepalaLama->is_active);
        $this->assertSame('Pergantian Jabatan / Sertijab', $kepalaLama->deactivation_reason);
        $this->assertNotNull($kepalaLama->deactivated_at);
        $this->assertSame($superAdmin->id, $kepalaLama->deactivated_by);
        $this->assertTrue(GovernanceAuditLog::where('action', 'account_deactivated')->where('target_user_id', $kepalaLama->id)->exists());

        // 3. Pembimbing dengan peserta aktif (Rina) tidak dapat dinonaktifkan sebelum pesertanya dialihkan
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $mentorRina), [
            'action' => 'deactivate',
            'deactivation_reason' => 'Mutasi / Pindah Satker',
        ])->assertSessionHasErrors('account');
        $this->assertTrue($mentorRina->fresh()->is_active);

        // 4. Last Super Admin Guard: saat hanya 1 Super Admin aktif, tidak boleh diturunkan, dinonaktifkan, atau dihapus
        $this->assertSame(1, User::where('role', User::ROLE_SUPER_ADMIN)->where('is_active', true)->count());
        $this->assertTrue(UserManagementPolicy::isLastActiveSuperAdmin($superAdmin));
        $this->assertNotNull($superAdmin->hardDeleteBlockReason());
        // Promosikan Dewi jadi Super Admin cadangan -> lalu nonaktifkan Andi -> sekarang Dewi adalah Super Admin aktif terakhir dan dilindungi
        $this->actingAs($superAdmin)->patch(route('dashboard.accounts.update', $mentorDewi), [
            'action' => 'change_role',
            'role' => User::ROLE_SUPER_ADMIN,
        ])->assertSessionHasNoErrors();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $mentorDewi->fresh()->role);
        $this->assertFalse(UserManagementPolicy::isLastActiveSuperAdmin($superAdmin));

        // Buat skenario cek langsung untuk 1 Super Admin terakhir (Dewi menurunkan Andi -> Dewi jadi Super Admin aktif terakhir)
        $mentorDewi->refresh();
        $this->actingAs($mentorDewi)->patch(route('dashboard.accounts.update', $superAdmin), [
            'action' => 'change_role',
            'role' => User::ROLE_ADMIN,
        ])->assertSessionHasNoErrors();
        $this->assertTrue(UserManagementPolicy::isLastActiveSuperAdmin($mentorDewi->fresh()));
        $this->assertTrue(Gate::forUser($superAdmin->fresh())->denies('deactivate', $mentorDewi->fresh()));
        // Kembalikan Andi sebagai Super Admin & Dewi ke Mentor agar sisa tes berjalan konsisten
        $superAdmin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();
        $this->actingAs($superAdmin->fresh())->patch(route('dashboard.accounts.update', $mentorDewi->fresh()), [
            'action' => 'change_role',
            'role' => User::ROLE_MENTOR,
        ])->assertSessionHasNoErrors();

        // 5. Smart Hard Delete vs Offboarding: akun baru salah input (0 login, 0 aktivitas) BOLEH dihapus permanen + tercatat di audit log
        $this->actingAs($adminOps)->post(route('dashboard.mentors.store'), [
            'name' => 'Typo Mentor',
            'email' => 'typo.mentor@bps.go.id',
        ])->assertSessionHasNoErrors();
        $typoMentor = $this->u('typo.mentor@bps.go.id');
        $this->assertTrue($typoMentor->canBeHardDeleted());

        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $typoMentor), [
            'action' => 'delete',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('users', ['email' => 'typo.mentor@bps.go.id']);
        $this->assertTrue(GovernanceAuditLog::where('action', 'account_deleted')->exists());

        // Akun yang sudah pernah login / memiliki riwayat ditolak Hard Delete
        $mentorRina->forceFill(['last_login_at' => now()])->save();
        $this->assertFalse($mentorRina->canBeHardDeleted());
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $mentorRina), [
            'action' => 'delete',
        ])->assertSessionHasErrors('account');
        $this->assertDatabaseHas('users', ['id' => $mentorRina->id]);
    }

    public function test_dual_hat_admin_can_manage_office_and_supervise_own_interns_only(): void
    {
        $this->travelTo('2026-12-10');

        $adminDualHat = $this->u('siti.rahmawati@bps.go.id'); // ADMIN + is_mentor_active = true, membimbing Ahmad Fikri
        $fikri = $this->u('fikri.haikal@smkn1mtp.sch.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id'); // bimbingan Andi (bukan Siti)

        $this->assertTrue($adminDualHat->isAdmin());
        $this->assertTrue($adminDualHat->isDualHatMentor());
        $this->assertTrue($adminDualHat->supervisesIntern($fikri->internProfile));
        $this->assertFalse($adminDualHat->supervisesIntern($kaspul->internProfile));

        // 1. Fikri mengisi logbook -> Siti (Dual-Hat Admin) BOLEH menyetujuinya
        $logFikri = DailyLogbook::create([
            'intern_id' => $fikri->internProfile->id,
            'log_date' => '2026-12-10',
            'attendance_status' => 'HADIR',
            'check_in_time' => '08:00',
            'check_out_time' => '16:00',
            'activity_title' => 'Pengarsipan surat masuk',
            'activity_description' => 'Mengelompokkan surat masuk dan membuat daftar indeks.',
            'output_result' => '15 surat terindeks',
            'approval_status' => 'PENDING',
        ]);
        $this->actingAs($adminDualHat)->patch(route('dashboard.logbooks.review', $logFikri), [
            'approval_status' => 'APPROVED',
            'mentor_note' => 'Rapi dan cepat.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('APPROVED', $logFikri->fresh()->approval_status);

        // 2. Namun Siti TIDAK boleh menyetujui logbook milik Kaspul (bukan bimbingannya!)
        $logKaspul = DailyLogbook::where('intern_id', $kaspul->internProfile->id)->firstOrFail();
        $this->actingAs($adminDualHat)->patch(route('dashboard.logbooks.review', $logKaspul), [
            'approval_status' => 'APPROVED',
        ])->assertForbidden();

        // 3. Filter Dual-Hat scope=mine menampilkan hanya peserta bimbingan Siti (Ahmad Fikri)
        $mineRes = $this->actingAs($adminDualHat)->get('/dashboard?tab=interns&filter_group=all&scope=mine')->assertOk();
        $this->assertSame(['Ahmad Fikri Haikal'], $mineRes->viewData('interns')->pluck('user.name')->all());
    }

    public function test_dynamic_divisions_crud_archiving_and_rbac(): void
    {
        $adminOps = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');

        // 1. Mentor murni & Kepala BPS ditolak CRUD divisi
        $this->actingAs($mentorRina)->post(route('dashboard.divisions.store'), ['name' => 'Divisi Ilegal'])->assertForbidden();
        $this->actingAs($kepala)->post(route('dashboard.divisions.store'), ['name' => 'Divisi Ilegal'])->assertForbidden();

        // 2. Admin Administrasi membuat, mengubah, mengarsipkan, mengaktifkan, dan menghapus divisi kosong
        $this->actingAs($adminOps)->post(route('dashboard.divisions.store'), [
            'name' => 'Tim Sensus Ekonomi 2026',
            'description' => 'Kelompok magang pendukung persiapan Sensus Ekonomi',
        ])->assertSessionHasNoErrors();

        $div = Division::where('name', 'Tim Sensus Ekonomi 2026')->firstOrFail();
        $this->assertTrue($div->canBeHardDeleted());

        $this->actingAs($adminOps)->patch(route('dashboard.divisions.update', $div), [
            'name' => 'Tim Sensus Ekonomi',
            'description' => 'Diperbarui',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Tim Sensus Ekonomi', $div->fresh()->name);

        // Pindahkan pembimbing Rina ke divisi baru -> sekarang tidak bisa diarsipkan ataupun dihapus permanen
        $this->actingAs($adminOps)->patch(route('dashboard.mentors.division', $mentorRina->mentorProfile), [
            'division_id' => $div->id,
        ])->assertSessionHasNoErrors();
        $this->assertSame($div->id, $mentorRina->mentorProfile->fresh()->division_id);
        $this->assertSame('Tim Sensus Ekonomi', $mentorRina->mentorProfile->fresh()->division_name);

        $this->actingAs($adminOps)->patch(route('dashboard.divisions.toggle', $div))->assertSessionHasErrors('division');
        $this->actingAs($adminOps)->delete(route('dashboard.divisions.destroy', $div))->assertSessionHasErrors('division');

        // Kembalikan Rina ke divisi lain -> sekarang divisi baru bisa diarsipkan dan dihapus permanen (0 mentor)
        $otherDiv = Division::whereKeyNot($div->id)->firstOrFail();
        $this->actingAs($adminOps)->patch(route('dashboard.mentors.division', $mentorRina->mentorProfile), [
            'division_id' => $otherDiv->id,
        ])->assertSessionHasNoErrors();

        $this->actingAs($adminOps)->patch(route('dashboard.divisions.toggle', $div))->assertSessionHasNoErrors();
        $this->assertFalse($div->fresh()->is_active);

        $this->actingAs($adminOps)->delete(route('dashboard.divisions.destroy', $div))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('divisions', ['id' => $div->id]);
    }

    public function test_break_glass_cli_grants_superadmin_and_logs_audit(): void
    {
        $mentor = $this->u('hendra.wijaya@bps.go.id');
        $mentor->update(['is_active' => false]);

        $exitCode = Artisan::call('prisma:grant-superadmin', [
            'email' => $mentor->email,
            '--reason' => 'Uji pemulihan darurat CLI',
        ]);

        $this->assertSame(0, $exitCode);
        $mentor->refresh();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $mentor->role);
        $this->assertTrue($mentor->is_active);
        $this->assertTrue(GovernanceAuditLog::where('action', 'break_glass_superadmin')->where('target_user_id', $mentor->id)->exists());

        // Buat akun Super Admin baru dari CLI jika belum terdaftar
        $exitNew = Artisan::call('prisma:grant-superadmin', [
            'email' => 'prakom.darurat@bps.go.id',
            '--name' => 'Prakom Darurat, S.ST.',
        ]);
        $this->assertSame(0, $exitNew);
        $created = User::where('email', 'prakom.darurat@bps.go.id')->firstOrFail();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $created->role);
        $this->assertTrue($created->must_change_password);
    }

    public function test_audit_hardening_guards_batch_deletable_archived_division_former_mentor_and_dual_hat(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $adminOps = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');

        // 1. Divisi arsip ditolak saat tambah pembimbing, tambah pejabat, maupun update profil
        $archivedDiv = Division::create([
            'name' => 'Divisi Arsip Uji',
            'slug' => 'divisi-arsip-uji',
            'is_active' => false,
            'sort_order' => 99,
        ]);
        $this->actingAs($adminOps)->post(route('dashboard.mentors.store'), [
            'name' => 'Mentor Arsip', 'email' => 'marsip@bps.go.id', 'division_id' => $archivedDiv->id,
        ])->assertSessionHasErrors('division_id');
        $this->actingAs($superAdmin)->post(route('dashboard.accounts.store'), [
            'name' => 'Admin Arsip', 'email' => 'aarsip@bps.go.id', 'role' => User::ROLE_ADMIN, 'is_mentor_active' => true, 'division_id' => $archivedDiv->id,
        ])->assertSessionHasErrors('division_id');
        $origRinaDivId = $mentorRina->mentorProfile->division_id;
        $this->actingAs($mentorRina)->post(route('dashboard.profile.update'), [
            'name' => $mentorRina->name, 'division_id' => $archivedDiv->id,
        ])->assertRedirect(route('dashboard', ['tab' => 'profile']));
        $this->assertSame($origRinaDivId, $mentorRina->mentorProfile->fresh()->division_id);

        // 2. Dual-Hat baru yang belum onboarding mentor tidak mengunci akses tab kantor
        $freshAdmin = User::create([
            'name' => 'Admin Baru',
            'email' => 'admin.baru@bps.go.id',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
            'is_active' => true,
            'is_mentor_active' => false,
            'must_change_password' => false,
        ]);
        $this->actingAs($superAdmin)->patch(route('dashboard.accounts.update', $freshAdmin), [
            'action' => 'toggle_mentor',
        ])->assertSessionHasNoErrors();
        $this->assertFalse($freshAdmin->fresh()->needsOnboarding());
        $this->actingAs($freshAdmin->fresh())->get('/dashboard?tab=interns')->assertOk();

        // Admin tidak boleh toggle_mentor diri sendiri maupun orang lain (khusus SUPER_ADMIN)
        $this->actingAs($adminOps)->patch(route('dashboard.accounts.update', $adminOps), [
            'action' => 'toggle_mentor',
        ])->assertForbidden();

        // 3. Mantan pembimbing tidak boleh melihat notifikasi / tab Blind Review milik pembimbing baru
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id')->internProfile;
        // Catat Budi sebagai mantan pembimbing Nadia (Nadia kini dibimbing Rina & feedback ditujukan ke Rina)
        InternMentorHistory::create([
            'intern_id' => $nadia->id,
            'mentor_id' => $mentorBudi->mentorProfile->id,
            'assigned_at' => now()->subMonths(2),
            'unassigned_at' => now()->subMonth(),
        ]);
        $fbLog = ActivityLog::create([
            'actor_id' => $nadia->user_id,
            'intern_id' => $nadia->id,
            'mentor_id' => $nadia->mentor_id,
            'category' => 'EVALUATION',
            'action' => 'mentor_feedback_submitted',
            'title' => 'Nadia mengirim evaluasi akhir pembimbing',
            'created_at' => now(),
        ]);
        $this->assertFalse(ActivityLog::visibleTo($mentorBudi)->whereKey($fbLog->id)->exists());
        $detailRes = $this->actingAs($mentorBudi)->get(route('dashboard.interns.show', ['intern' => $nadia, 'section' => 'feedback']))->assertOk();
        $this->assertFalse($detailRes->viewData('canViewFeedback'));

        // 4. Dual-Hat di tab logbook (scope=all) melihat ownPendingLogbookCount hanya untuk bimbingannya sendiri
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id')->internProfile;
        $logbookRes = $this->actingAs($adminOps)->get('/dashboard?tab=logbooks&month=2026-12&filter_intern='.$kaspul->id)->assertOk();
        $this->assertSame(0, $logbookRes->viewData('ownPendingLogbookCount'));

        // 5. Batch User::deletableIdsFor sesuai dengan canBeHardDeleted
        $typoUser = User::create([
            'name' => 'Salah Input',
            'email' => 'salah.input@bps.go.id',
            'password' => 'password',
            'role' => User::ROLE_MENTOR,
            'is_active' => true,
            'is_mentor_active' => true,
        ]);
        $deletable = User::deletableIdsFor(collect([$typoUser, $superAdmin, $mentorRina]));
        $this->assertContains($typoUser->id, $deletable);
        $this->assertNotContains($superAdmin->id, $deletable);
        $this->assertNotContains($mentorRina->id, $deletable);

        // 6. SPA partial fetch tab=profile tidak error 500 untuk peserta maupun staf
        $kaspulUser = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        foreach ([$kaspulUser, $superAdmin, $adminOps, $mentorRina] as $actor) {
            $this->actingAs($actor)
                ->withHeaders(['X-Prisma-Partial' => '1'])
                ->get('/dashboard?tab=profile')
                ->assertOk()
                ->assertSee('Akun Saya');
        }
    }
}
