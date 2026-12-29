<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\Division;
use App\Models\GovernanceAuditLog;
use App\Models\InternMentorHistory;
use App\Models\InternProfile;
use App\Models\MentorFeedback;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MentorDirectoryAndKanbanTest extends TestCase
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

    public function test_mentors_menu_two_pages_directory_and_kanban_exclude_alumni_and_enforce_5_roles(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $internKaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Buat 1 peserta alumni yang melekat pada Rina agar teruji tidak muncul di Kanban tapi muncul di Detail Mentor
        $alumniUser = User::create([
            'name' => 'Alumni Uji Kanban',
            'email' => 'alumni.kanban@mhs.test.id',
            'password' => 'password',
            'role' => User::ROLE_INTERN,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $alumniIntern = InternProfile::create([
            'user_id' => $alumniUser->id,
            'mentor_id' => $mentorRina->mentorProfile->id,
            'start_date' => '2026-01-10',
            'end_date' => '2026-04-10',
            'duration_days' => 91,
            'status' => 'COMPLETED',
            'submitted_at' => now()->subMonths(8),
        ]);

        // 1. Page 1 (Directory) & Page 2 (Grouping Kanban) untuk ADMIN, SUPER_ADMIN, dan KEPALA_BPS
        foreach ([$superAdmin, $admin, $kepala] as $actor) {
            $dirRes = $this->actingAs($actor)->get('/dashboard?tab=mentors')->assertOk();
            $this->assertSame('directory', $dirRes->viewData('mentorView'));
            $dirRes->assertSee('Daftar Mentor')
                ->assertSee('Pengelompokan Peserta')
                ->assertSee('Nama Pembimbing')
                ->assertSee('Divisi')
                ->assertSee('Bimbingan Aktif')
                ->assertSee('Indeks Pembimbing')
                ->assertSee('data-tab-search="mentors"', false)
                ->assertDontSee('id="modalMentorDivision"', false);

            // Pastikan panel Data Mentor (partial) tidak merender peserta Alumni
            $this->actingAs($actor)
                ->withHeader('X-Prisma-Partial', '1')
                ->get('/dashboard?tab=mentors')
                ->assertOk()
                ->assertDontSee('Alumni Uji Kanban');

            // Toggle segmen Semua/Membimbing/Tersedia tidak memunculkan tombol Reset; filter divisi memunculkan Reset sambil mempertahankan filter_load
            $this->actingAs($actor)
                ->withHeader('X-Prisma-Partial', '1')
                ->get('/dashboard?tab=mentors&view=directory&filter_load=active')
                ->assertOk()
                ->assertDontSee('Hapus filter divisi');

            $firstDivId = Division::query()->value('id');
            if ($firstDivId) {
                $this->actingAs($actor)
                    ->withHeader('X-Prisma-Partial', '1')
                    ->get('/dashboard?tab=mentors&view=directory&filter_load=active&filter_division=' . $firstDivId)
                    ->assertOk()
                    ->assertSee('Hapus filter divisi')
                    ->assertSee('filter_load=active', false);
            }

            $kanbanRes = $this->actingAs($actor)->get('/dashboard?tab=mentors&view=grouping')->assertOk();
            $this->assertSame('grouping', $kanbanRes->viewData('mentorView'));
            $kanbanRes->assertSee('Belum Ada Pembimbing')
                ->assertSee('id="mentorAssignBoard"', false)
                ->assertSee('data-tab-search="mentors"', false);

            $this->actingAs($actor)
                ->withHeader('X-Prisma-Partial', '1')
                ->get('/dashboard?tab=mentors&view=grouping')
                ->assertOk()
                ->assertDontSee('Alumni Uji Kanban');
        }

        // Indeks Pembimbing Zero-Trust pada Daftar Mentor:
        // Nadia (peserta aktif Rina) punya feedback tersegel -> hanya masuk rata-rata KEPALA_BPS, tidak ke ADMIN
        $kepalaDir = $this->actingAs($kepala)->get('/dashboard?tab=mentors')->assertOk();
        $rinaForKepala = $kepalaDir->viewData('mentors')->firstWhere('id', $mentorRina->mentorProfile->id);
        $this->assertNotNull($rinaForKepala->feedback_avg);

        $adminDir = $this->actingAs($admin)->get('/dashboard?tab=mentors')->assertOk();
        $rinaForAdmin = $adminDir->viewData('mentors')->firstWhere('id', $mentorRina->mentorProfile->id);
        $this->assertSame(0, (int) $rinaForAdmin->feedback_count);
        $this->assertNull($rinaForAdmin->feedback_avg);

        // Bila ada ulasan dari alumni (terbuka), ADMIN melihat angka agregatnya tanpa isi komentar
        MentorFeedback::create([
            'intern_id' => $alumniIntern->id,
            'mentor_id' => $mentorRina->mentorProfile->id,
            'scores' => [['key' => 'responsivitas', 'label' => 'Responsivitas', 'grade' => 'SB', 'score' => 4]],
            'score_avg' => 3.75,
            'grade_summary' => 'SB',
            'comment_text' => 'Komentar rahasia alumni uji',
            'submitted_at' => now()->subMonths(7),
        ]);
        $adminDirAfter = $this->actingAs($admin)->get('/dashboard?tab=mentors')->assertOk();
        $rinaAfter = $adminDirAfter->viewData('mentors')->firstWhere('id', $mentorRina->mentorProfile->id);
        $this->assertEquals(3.75, round((float) $rinaAfter->feedback_avg, 2));
        $adminDirAfter->assertSee('3.75 · SB')->assertDontSee('Komentar rahasia alumni uji');

        // Kepala BPS melihat Kanban dalam mode baca (data-can-drag="0")
        $this->actingAs($kepala)->get('/dashboard?tab=mentors&view=grouping')
            ->assertOk()
            ->assertSee('data-can-drag="0"', false)
            ->assertSee('Mode Baca');

        // Admin melihat Kanban dalam mode interaktif (data-can-drag="1")
        $this->actingAs($admin)->get('/dashboard?tab=mentors&view=grouping')
            ->assertOk()
            ->assertSee('data-can-drag="1"', false);

        // 2. MENTOR murni & INTERN tidak memiliki menu Data Mentor (jatuh kembali ke Ringkasan)
        $this->actingAs($mentorRina)->get('/dashboard?tab=mentors')
            ->assertOk()
            ->assertViewHas('activeTab', 'overview');
        $this->actingAs($internKaspul)->get('/dashboard?tab=mentors')
            ->assertOk()
            ->assertViewHas('activeTab', 'overview');

        // 3. Alumni muncul di Halaman Detail Mentor pada tab Riwayat & Alumni
        $this->actingAs($admin)
            ->get(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'alumni']))
            ->assertOk()
            ->assertSee('Alumni Uji Kanban');

        // Pastikan Alumni TIDAK boleh dipindahkan lewat endpoint placement maupun unassign
        $this->actingAs($admin)
            ->patchJson(route('dashboard.mentors.placement', $alumniIntern), ['mentor_id' => null])
            ->assertStatus(422);
        $this->actingAs($admin)
            ->patchJson(route('dashboard.mentors.unassign', $alumniIntern))
            ->assertStatus(422);
        $this->assertSame($mentorRina->mentorProfile->id, $alumniIntern->fresh()->mentor_id);
    }

    public function test_kanban_placement_endpoint_supports_assign_reassign_unassign_and_rbac(): void
    {
        $this->travelTo('2026-12-10');

        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id')->internProfile;

        // KEPALA_BPS, MENTOR, dan INTERN ditolak (403)
        foreach ([$kepala, $mentorRina, $kaspul->user] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->patchJson(route('dashboard.mentors.placement', $kaspul), ['mentor_id' => $mentorRina->mentorProfile->id])
                ->assertForbidden();
        }

        // ADMIN memindahkan Kaspul ke Rina -> lalu ke Budi -> lalu unassign (null)
        $res1 = $this->actingAs($admin)
            ->patchJson(route('dashboard.mentors.placement', $kaspul), ['mentor_id' => $mentorRina->mentorProfile->id])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('new_mentor_id', $mentorRina->mentorProfile->id);
        $this->assertSame($mentorRina->mentorProfile->id, $kaspul->fresh()->mentor_id);

        $this->actingAs($admin)
            ->patchJson(route('dashboard.mentors.placement', $kaspul), ['mentor_id' => $mentorBudi->mentorProfile->id])
            ->assertOk()
            ->assertJsonPath('previous_mentor_id', $mentorRina->mentorProfile->id)
            ->assertJsonPath('new_mentor_id', $mentorBudi->mentorProfile->id);
        $this->assertSame($mentorBudi->mentorProfile->id, $kaspul->fresh()->mentor_id);

        // InternMentorHistory otomatis mencatat riwayat perpindahan
        $this->assertTrue(InternMentorHistory::where('intern_id', $kaspul->id)->where('mentor_id', $mentorRina->mentorProfile->id)->whereNotNull('unassigned_at')->exists());
        $this->assertTrue(InternMentorHistory::where('intern_id', $kaspul->id)->where('mentor_id', $mentorBudi->mentorProfile->id)->whereNull('unassigned_at')->exists());

        // Unassign ke kolom "Belum Ada Pembimbing"
        $this->actingAs($admin)
            ->patchJson(route('dashboard.mentors.placement', $kaspul), ['mentor_id' => null])
            ->assertOk()
            ->assertJsonPath('new_mentor_id', null);
        $this->assertNull($kaspul->fresh()->mentor_id);
        $this->assertTrue(ActivityLog::where('intern_id', $kaspul->id)->where('action', 'mentor_unassigned')->exists());

        // Tambah Manual (JSON bulk assign dengan only_unassigned) menambahkan ke Rina TANPA melepas peserta aktif Rina sebelumnya
        $existingRinaCount = InternProfile::where('mentor_id', $mentorRina->mentorProfile->id)->activeNow()->count();
        $this->actingAs($admin)
            ->postJson(route('dashboard.mentors.assign'), [
                'mentor_id' => $mentorRina->mentorProfile->id,
                'intern_ids' => [$kaspul->id],
                'only_unassigned' => true,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('count', 1);
        $this->assertSame($mentorRina->mentorProfile->id, $kaspul->fresh()->mentor_id);
        $this->assertSame($existingRinaCount + 1, InternProfile::where('mentor_id', $mentorRina->mentorProfile->id)->activeNow()->count());

        // Race guard: jika only_unassigned=true dipanggil lagi untuk peserta yang sudah ditempatkan, ditolak 422 & tidak merebut dari Rina
        $this->actingAs($admin)
            ->postJson(route('dashboard.mentors.assign'), [
                'mentor_id' => $mentorBudi->mentorProfile->id,
                'intern_ids' => [$kaspul->id],
                'only_unassigned' => true,
            ])
            ->assertStatus(422)
            ->assertJsonPath('assigned_ids', []);
        $this->assertSame($mentorRina->mentorProfile->id, $kaspul->fresh()->mentor_id);
    }

    public function test_mentor_detail_page_enforces_5_role_visibility_and_zero_trust_blind_review(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $nadia = $this->u('nadia.putri@mhs.ulm.ac.id'); // bimbingan Rina (punya feedback tersegel)
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id'); // bimbingan Andi (bukan Rina)
        $nadiaFeedback = MentorFeedback::where('intern_id', $nadia->internProfile->id)->firstOrFail();

        // 1. INTERN boleh buka halaman detail pembimbingnya sendiri (hanya section profile, tanpa peserta lain/alumni/feedback)
        $internOwnRes = $this->actingAs($nadia)
            ->get(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'active_interns']))
            ->assertOk();
        $this->assertSame('profile', $internOwnRes->viewData('detailMentorSection'));
        $this->assertFalse($internOwnRes->viewData('canViewInternGroups'));
        $this->assertFalse($internOwnRes->viewData('canViewMentorFeedback'));

        // INTERN ditolak (403) membuka profil pembimbing yang bukan pembimbingnya
        $this->actingAs($kaspul)
            ->get(route('dashboard.mentors.show', $mentorRina->mentorProfile))
            ->assertForbidden();

        // 2. MENTOR murni boleh buka halaman detail dirinya sendiri, ditolak (403) buka mentor lain
        $this->actingAs($mentorRina)
            ->get(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'feedback']))
            ->assertOk()
            ->assertViewHas('canViewMentorFeedback', true)
            ->assertSee('Tersegel hingga magang selesai')
            ->assertDontSee($nadiaFeedback->comment_text);

        $this->actingAs($mentorBudi)
            ->get(route('dashboard.mentors.show', $mentorRina->mentorProfile))
            ->assertForbidden();

        // 3. KEPALA_BPS melihat seluruh detail & feedback tersegel Rina (Zero-Trust eksklusif)
        $this->actingAs($kepala)
            ->get(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'feedback']))
            ->assertOk()
            ->assertViewHas('canViewMentorFeedback', true)
            ->assertSee($nadiaFeedback->comment_text);

        // 4. ADMIN & SUPER_ADMIN (termasuk Dual-Hat) DIBLOKIR melihat feedback milik mentor lain (Rina)
        foreach ([$admin, $superAdmin] as $ops) {
            $res = $this->actingAs($ops)
                ->get(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'feedback']))
                ->assertOk();
            $this->assertFalse($res->viewData('canViewMentorFeedback'));
            $this->assertSame('profile', $res->viewData('detailMentorSection'));
            $res->assertDontSee($nadiaFeedback->comment_text);
        }

        // Namun Dual-Hat (Siti) BOLEH melihat tab feedback di halaman detail miliknya sendiri
        $this->actingAs($admin)
            ->get(route('dashboard.mentors.show', ['mentor' => $admin->mentorProfile, 'section' => 'feedback']))
            ->assertOk()
            ->assertViewHas('canViewMentorFeedback', true);
    }

    public function test_settings_office_section_hosts_quota_and_divisions_and_mentor_cannot_self_change_division(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');

        // 1. ADMIN mengakses Pengaturan -> Kantor & Divisi, tambah divisi & ubah kuota -> redirect kembali ke settings section=office
        $this->actingAs($admin)->get('/dashboard?tab=settings&section=office')
            ->assertOk()
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Master Divisi / Fungsi Penempatan');

        $this->actingAs($admin)->post(route('dashboard.divisions.store'), [
            'name' => 'Tim Pengaturan Uji',
            'description' => 'Uji divisi dari pengaturan',
        ])->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'office']));
        $createdDiv = Division::where('name', 'Tim Pengaturan Uji')->firstOrFail();

        // Update, arsipkan, aktifkan kembali, dan hapus divisi kosong dari Pengaturan -> Kantor & Divisi
        $this->actingAs($admin)->patch(route('dashboard.divisions.update', $createdDiv), [
            'name' => 'Tim Pengaturan Uji Rev',
            'description' => 'Keterangan diperbarui',
        ])->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'office']));
        $this->assertSame('Tim Pengaturan Uji Rev', $createdDiv->fresh()->name);

        $this->actingAs($admin)->patch(route('dashboard.divisions.toggle', $createdDiv))
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'office']));
        $this->assertFalse($createdDiv->fresh()->is_active);

        $this->actingAs($admin)->delete(route('dashboard.divisions.destroy', $createdDiv))
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'office']));
        $this->assertDatabaseMissing('divisions', ['id' => $createdDiv->id]);

        // Pindah divisi pembimbing melalui Halaman Detail Mentor mencatat audit log & kembali ke Detail Mentor
        $targetDiv = Division::whereKeyNot($mentorRina->mentorProfile->division_id)->where('is_active', true)->firstOrFail();
        $this->actingAs($admin)->patch(route('dashboard.mentors.division', $mentorRina->mentorProfile), [
            'division_id' => $targetDiv->id,
            'redirect_to' => 'mentor-detail',
        ])->assertRedirect(route('dashboard.mentors.show', ['mentor' => $mentorRina->mentorProfile, 'section' => 'profile']));
        $this->assertSame($targetDiv->id, $mentorRina->mentorProfile->fresh()->division_id);
        $this->assertTrue(GovernanceAuditLog::where('action', 'mentor_division_updated')->where('target_user_id', $mentorRina->id)->exists());

        $this->actingAs($admin)->patch(route('dashboard.office-quota.update'), [
            'office_quota' => 35,
            'redirect_tab' => 'settings',
            'redirect_section' => 'office',
        ])->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'office']));
        $this->assertSame(35, AppSetting::officeQuota());

        // 2. KEPALA_BPS melihat Pengaturan -> Kantor & Divisi secara Read-Only
        $this->actingAs($kepala)->get('/dashboard?tab=settings&section=office')
            ->assertOk()
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Master Divisi / Fungsi Penempatan')
            ->assertSee('Mode Baca')
            ->assertDontSee('Tambah Divisi');

        // 3. MENTOR tidak memiliki akses section office di Pengaturan dan tidak dapat mengubah divisinya sendiri via Akun Saya
        $this->actingAs($mentorRina)->get('/dashboard?tab=settings&section=office')
            ->assertOk()
            ->assertViewHas('settingsSection', 'appearance')
            ->assertDontSee('Master Divisi / Fungsi Penempatan');

        $originalDivId = $mentorRina->mentorProfile->division_id;
        $otherDiv = Division::whereKeyNot($originalDivId)->firstOrFail();
        $this->actingAs($mentorRina)->post(route('dashboard.profile.update'), [
            'name' => $mentorRina->name,
            'division_id' => $otherDiv->id,
        ])->assertRedirect(route('dashboard', ['tab' => 'profile']));
        $this->assertSame($originalDivId, $mentorRina->mentorProfile->fresh()->division_id);
    }
}
