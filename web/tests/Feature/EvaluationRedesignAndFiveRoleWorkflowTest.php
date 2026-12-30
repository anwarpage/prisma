<?php

namespace Tests\Feature;

use App\Models\EvaluationAspect;
use App\Models\GovernanceAuditLog;
use App\Models\MentorFeedback;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use App\Support\EvaluationScale;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationRedesignAndFiveRoleWorkflowTest extends TestCase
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

    public function test_five_level_scale_math_and_verbal_only_labels(): void
    {
        $this->assertSame(5, EvaluationScale::scoreOf('SB'));
        $this->assertSame(4, EvaluationScale::scoreOf('B'));
        $this->assertSame(3, EvaluationScale::scoreOf('C'));
        $this->assertSame(2, EvaluationScale::scoreOf('K'));
        $this->assertSame(1, EvaluationScale::scoreOf('SK'));

        // Setiap 1 tingkat = tepat 20 poin pada persentase 0-100
        $this->assertSame(100, EvaluationScale::percentOf(5.0));
        $this->assertSame(80, EvaluationScale::percentOf(4.0));
        $this->assertSame(60, EvaluationScale::percentOf(3.0));
        $this->assertSame(40, EvaluationScale::percentOf(2.0));
        $this->assertSame(20, EvaluationScale::percentOf(1.0));
        $this->assertSame(0, EvaluationScale::percentOf(null));

        $this->assertSame('Sangat Baik', EvaluationScale::labelFromAverage(4.8));
        $this->assertSame('Baik', EvaluationScale::labelFromAverage(4.0));
        $this->assertSame('Cukup', EvaluationScale::labelFromAverage(3.0));
        $this->assertSame('Kurang', EvaluationScale::labelFromAverage(2.0));
        $this->assertSame('Sangat Kurang', EvaluationScale::labelFromAverage(1.0));

        // BARS micro-guide tersedia untuk semua 5 tingkat & deteksi red-flag nilai rendah
        foreach (EvaluationScale::INPUT_ORDER as $code) {
            $this->assertNotSame('', EvaluationScale::guideOf($code));
        }
        $this->assertTrue(EvaluationScale::isLowGrade('SK'));
        $this->assertTrue(EvaluationScale::isLowGrade('K'));
        $this->assertFalse(EvaluationScale::isLowGrade('C'));
        $this->assertSame(2, EvaluationScale::countLowGrades(['SB', 'B', 'K', 'SK', 'C']));
    }

    public function test_super_admin_and_admin_manage_mentor_feedback_aspects_with_rbac_and_zero_trust_intact(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Default 4 aspek evaluasi pembimbing tersedia
        EvaluationAspect::ensureDefaultMentorFeedbackAspects();
        $this->assertSame(4, EvaluationAspect::mentorFeedback()->active()->count());

        // Super Admin Prakom & Admin Administrasi dapat menambah dan memperbarui aspek evaluasi pembimbing
        $this->actingAs($superAdmin)->post(route('dashboard.evaluation-aspects.store'), [
            'name' => 'Keteladanan & etika pembimbingan',
            'scope' => EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'mentor']));

        $added = EvaluationAspect::mentorFeedback()->where('name', 'Keteladanan & etika pembimbingan')->firstOrFail();
        $this->assertTrue(
            GovernanceAuditLog::where('action', 'evaluation_aspect_created')
                ->where('metadata->scope', EvaluationAspect::SCOPE_MENTOR_FEEDBACK)
                ->exists()
        );

        $this->actingAs($admin)->patch(route('dashboard.evaluation-aspects.update', $added), [
            'name' => 'Keteladanan & etika kerja pembimbing',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'mentor']));
        $this->assertSame('Keteladanan & etika kerja pembimbing', $added->fresh()->name);

        // Kepala BPS, Pembimbing murni, dan Peserta ditolak (403) mengelola aspek evaluasi pembimbing
        foreach ([$kepala, $mentor, $intern] as $unauthorized) {
            $this->actingAs($unauthorized)->post(route('dashboard.evaluation-aspects.store'), [
                'name' => 'Aspek Ilegal',
                'scope' => EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
            ])->assertForbidden();

            $this->actingAs($unauthorized)->patch(route('dashboard.evaluation-aspects.update', $added), [
                'name' => 'Diubah Ilegal',
            ])->assertForbidden();

            $this->actingAs($unauthorized)->delete(route('dashboard.evaluation-aspects.destroy', $added))
                ->assertForbidden();
        }

        // Minimal 1 aspek evaluasi pembimbing harus tetap aktif
        $others = EvaluationAspect::mentorFeedback()->whereKeyNot($added->id)->get();
        foreach ($others as $other) {
            $this->actingAs($admin)->patch(route('dashboard.evaluation-aspects.update', $other), ['is_active' => 0])
                ->assertSessionHasNoErrors();
        }
        $this->actingAs($admin)->patch(route('dashboard.evaluation-aspects.update', $added), ['is_active' => 0])
            ->assertSessionHasErrors('aspect');
        $this->assertTrue($added->fresh()->is_active);
    }

    public function test_intern_submits_dynamic_mentor_feedback_with_verbal_scale_and_snapshot_immutability(): void
    {
        $this->travelTo('2027-01-20'); // H-9 sebelum end_date Kaspul (2027-01-29) -> OPEN

        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $this->actingAs($admin)->post(route('dashboard.evaluation-aspects.store'), [
            'name' => 'Dukungan akses perangkat & data',
            'scope' => EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
        ])->assertSessionHasNoErrors();

        $activeAspects = EvaluationAspect::mentorFeedback()->active()->ordered()->get();
        $customAspect = $activeAspects->firstWhere('name', 'Dukungan akses perangkat & data');
        $this->assertNotNull($customAspect);

        // Form peserta menampilkan aspek dinamis baru & banner Zero-Trust tanpa legend singkatan SB/B/C/K
        $this->actingAs($kaspul)->get('/dashboard?tab=reviews&view=feedback')
            ->assertOk()
            ->assertSee('Dukungan akses perangkat &amp; data', false)
            ->assertSee('Penilaian Rahasia &amp; Tersegel (Zero-Trust)', false)
            ->assertSee('Sangat Kurang')
            ->assertSee('Sangat Baik')
            ->assertDontSee('db-eval-legend', false);

        $grades = $activeAspects->mapWithKeys(fn (EvaluationAspect $a) => [$a->id => $a->id === $customAspect->id ? 'B' : 'SB'])->all();
        $this->actingAs($kaspul)->post(route('dashboard.evaluations.feedback.store'), [
            'grades' => $grades,
            'comment_text' => 'Pembimbingan sangat terstruktur, responsif, dan memberikan ruang belajar sistem produksi.',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']));

        $fb = MentorFeedback::where('intern_id', $kaspul->internProfile->id)->firstOrFail();
        $this->assertSame('SB', $fb->grade_summary);
        $this->assertSame(4.8, $fb->score_avg);

        // Hapus aspek dinamis setelah submit -> snapshot pada feedback tetap utuh
        $this->actingAs($admin)->delete(route('dashboard.evaluation-aspects.destroy', $customAspect))->assertSessionHasNoErrors();
        $this->assertTrue(collect($fb->fresh()->scores)->contains('label', 'Dukungan akses perangkat & data'));

        // Zero-Trust: Kepala BPS melihat feedback tersegel lengkap dengan penanda "Tersegel bagi pembimbing"
        $this->actingAs($kepala)->get('/dashboard?tab=reviews&view=feedbacks')
            ->assertOk()
            ->assertSee('M. Kaspul Anwar')
            ->assertSee('Tersegel bagi pembimbing');
    }

    public function test_all_five_roles_navigation_compact_lists_pending_tab_and_alumni_lock(): void
    {
        $this->travelTo('2026-12-10');

        $superAdminDual = $this->u('andi.pratama@bps.go.id');
        $adminDual = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');
        $rizkyAlumni = $this->u('rizky.pratama@poliban.ac.id')->internProfile;
        $fauzil = $this->u('fauzil.adhiem@mhs.ulm.ac.id')->internProfile;

        // 1. Dual-Hat memakai layout sub-nav kiri ala Pengaturan (tanpa switcher & tanpa nested seg-nav)
        $this->actingAs($superAdminDual)->get('/dashboard?tab=reviews')
            ->assertOk()
            ->assertSee('db-settings-shell--compact', false)
            ->assertSee('Pemantauan Kantor')
            ->assertSee('Bimbingan Saya')
            ->assertSee('Rubrik Penilaian')
            ->assertSee('Aspek Peserta')
            ->assertSee('Aspek Pembimbing')
            ->assertSee('Belum Dinilai')
            ->assertDontSee('/4.00');

        $this->actingAs($adminDual)->get('/dashboard?tab=reviews&view=queue')
            ->assertOk()
            ->assertSee('Perlu Dinilai')
            ->assertSee('Riwayat Evaluasi')
            ->assertSee('Umpan Balik')
            ->assertSee('Kurikulum Saya');

        // Peserta tetap memakai horizontal tabs (tidak memakai left sub-nav agar mencegah 3 kolom bersarang)
        $kaspul = $this->u('kaspul.anwar@mhs.ulm.ac.id');
        $this->actingAs($kaspul)->get('/dashboard?tab=reviews')
            ->assertOk()
            ->assertDontSee('db-settings-shell--compact', false)
            ->assertSee('Evaluasi Bulanan')
            ->assertSee('Evaluasi Pembimbing');

        // 2. Tab "Belum Dinilai" lintas kantor menampilkan Fauzil (Bulan 2 belum dinilai) untuk Admin, Super Admin, Kepala BPS
        foreach ([$superAdminDual, $adminDual, $kepala] as $officeUser) {
            $this->actingAs($officeUser)->get('/dashboard?tab=reviews&view=pending')
                ->assertOk()
                ->assertSee('Fauzil Adhiem');
        }

        // 3. Mentor submit dari antrean (redirect_to=queue) kembali langsung ke Perlu Dinilai
        $aspects = EvaluationAspect::global()->active()->ordered()->get()
            ->concat(EvaluationAspect::curriculumForMentor($superAdminDual->mentorProfile->id)->active()->ordered()->get());
        $grades = $aspects->mapWithKeys(fn (EvaluationAspect $a) => [$a->id => 'B'])->all();

        $this->actingAs($superAdminDual)->post(route('dashboard.evaluations.monthly.store', ['intern' => $fauzil, 'period' => 2]), [
            'grades' => $grades,
            'comment_text' => 'Progres pengerjaan modul tampilan sangat konsisten dan tepat waktu.',
            'redirect_to' => 'queue',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews', 'view' => 'queue', 'scope' => 'mine']));

        $evalFauzil = MonthlyEvaluation::where('intern_id', $fauzil->id)->where('period_number', 2)->firstOrFail();
        $this->assertSame('B', $evalFauzil->grade_summary);
        $this->assertSame(4.0, $evalFauzil->score_avg);

        // 4. Evaluasi yang sudah tersimpan untuk peserta Alumni terkunci dari edit ulang
        $this->assertTrue($rizkyAlumni->is_locked);
        $this->actingAs($mentorBudi)->post(route('dashboard.evaluations.monthly.store', ['intern' => $rizkyAlumni, 'period' => 1]), [
            'grades' => $grades,
            'comment_text' => 'Percobaan ubah nilai alumni yang sudah selesai harus ditolak.',
        ])->assertForbidden();
    }

    public function test_rubric_drag_reorder_endpoint_rbac_audit_and_single_column_modal_ui(): void
    {
        $this->travelTo('2026-12-10');

        $superAdmin = $this->u('andi.pratama@bps.go.id');
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentorRina = $this->u('rina.wulandari@bps.go.id');
        $mentorBudi = $this->u('budi.santoso@bps.go.id');

        EvaluationAspect::ensureDefaultGlobalAspects();
        EvaluationAspect::ensureDefaultMentorFeedbackAspects();

        // UI Rubrik Penilaian memakai daftar 1 kolom read-first + modal tambah aspek (tanpa input sort_order permanen)
        $this->actingAs($superAdmin)->get('/dashboard?tab=reviews&view=aspects&rubric=intern')
            ->assertOk()
            ->assertSee('data-rubric-sortable="GLOBAL"', false)
            ->assertSee('id="modalAddAspect"', false)
            ->assertDontSee('name="sort_order"', false);

        // Reorder aspek evaluasi pembimbing oleh Admin berhasil atomik & tercatat pada GovernanceAuditLog
        $fbIds = EvaluationAspect::mentorFeedback()->active()->ordered()->pluck('id')->all();
        $reversedFbIds = array_reverse($fbIds);

        $this->actingAs($admin)->patchJson(route('dashboard.evaluation-aspects.reorder'), [
            'scope' => EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
            'ordered_ids' => $reversedFbIds,
        ])->assertOk()->assertJson(['ok' => true, 'ordered_ids' => $reversedFbIds]);

        $this->assertSame(
            $reversedFbIds,
            EvaluationAspect::mentorFeedback()->active()->ordered()->pluck('id')->all()
        );
        $this->assertTrue(
            GovernanceAuditLog::where('action', 'evaluation_aspect_reordered')
                ->where('metadata->scope', EvaluationAspect::SCOPE_MENTOR_FEEDBACK)
                ->exists()
        );

        // Kepala BPS & Mentor murni ditolak (403) mengubah urutan aspek kantor
        foreach ([$kepala, $mentorRina] as $unauthorized) {
            $this->actingAs($unauthorized)->patchJson(route('dashboard.evaluation-aspects.reorder'), [
                'scope' => EvaluationAspect::SCOPE_GLOBAL,
                'ordered_ids' => EvaluationAspect::global()->active()->ordered()->pluck('id')->all(),
            ])->assertForbidden();
        }

        // Cross-scope ID ditolak (422)
        $this->actingAs($superAdmin)->patchJson(route('dashboard.evaluation-aspects.reorder'), [
            'scope' => EvaluationAspect::SCOPE_GLOBAL,
            'ordered_ids' => $reversedFbIds,
        ])->assertStatus(422);

        // Mentor dapat reorder kurikulum miliknya sendiri, namun ditolak menyisipkan kurikulum mentor lain
        $c1 = EvaluationAspect::create([
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'mentor_id' => $mentorRina->mentorProfile->id,
            'name' => 'Pengolahan data survei',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $c2 = EvaluationAspect::create([
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'mentor_id' => $mentorRina->mentorProfile->id,
            'name' => 'Visualisasi statistik daerah',
            'sort_order' => 2,
            'is_active' => true,
        ]);
        $budiCurr = EvaluationAspect::create([
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'mentor_id' => $mentorBudi->mentorProfile->id,
            'name' => 'Administrasi persuratan',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($mentorRina)->patchJson(route('dashboard.evaluation-aspects.reorder'), [
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'ordered_ids' => [$c2->id, $c1->id],
        ])->assertOk();

        $this->assertSame(
            [$c2->id, $c1->id],
            array_slice(
                EvaluationAspect::curriculumForMentor($mentorRina->mentorProfile->id)->active()->ordered()->pluck('id')->all(),
                0,
                2
            )
        );

        $this->actingAs($mentorRina)->patchJson(route('dashboard.evaluation-aspects.reorder'), [
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'ordered_ids' => [$budiCurr->id],
        ])->assertStatus(422);
    }

    public function test_bars_calibration_guide_and_red_flag_attention_indicator(): void
    {
        $this->travelTo('2026-12-10');

        $superAdminDual = $this->u('andi.pratama@bps.go.id');
        $fauzil = $this->u('fauzil.adhiem@mhs.ulm.ac.id')->internProfile;

        // Form kuesioner evaluasi bulanan menampilkan panduan kalibrasi BARS
        $this->actingAs($superAdminDual)->get(route('dashboard.interns.show', [
            'intern' => $fauzil,
            'section' => 'evaluations',
            'period' => 2,
        ]))
            ->assertOk()
            ->assertSee('Panduan kalibrasi predikat')
            ->assertSee('Memenuhi standar minimum tugas dengan bimbingan rutin.');

        // Submit 7 aspek SB (5) + 1 aspek SK (1) -> rata-rata >= 4.50 (Sangat Baik), namun ada 1 red flag
        $globalAspects = EvaluationAspect::global()->active()->ordered()->get();
        $curriculumAspects = EvaluationAspect::curriculumForMentor($superAdminDual->mentorProfile->id)->active()->ordered()->get();
        $allAspects = $globalAspects->concat($curriculumAspects)->values();

        $grades = [];
        foreach ($allAspects as $idx => $asp) {
            $grades[$asp->id] = $idx === 0 ? 'SK' : 'SB';
        }

        $this->actingAs($superAdminDual)->post(route('dashboard.evaluations.monthly.store', ['intern' => $fauzil, 'period' => 2]), [
            'grades' => $grades,
            'comment_text' => 'Kualitas teknis sangat baik, namun kehadiran perlu perbaikan segera.',
        ])->assertSessionHasNoErrors();

        // Detail evaluasi menampilkan predikat utama + chip "1 aspek perlu perhatian"
        $this->actingAs($superAdminDual)->get(route('dashboard.interns.show', [
            'intern' => $fauzil,
            'section' => 'evaluations',
            'period' => 2,
        ]))
            ->assertOk()
            ->assertSee('1 aspek perlu perhatian');

        // Daftar Evaluasi Bulanan juga menandai red flag tersembunyi
        $this->actingAs($superAdminDual)->get('/dashboard?tab=reviews&view=evaluations')
            ->assertOk()
            ->assertSee('1 perlu perhatian');
    }
}
