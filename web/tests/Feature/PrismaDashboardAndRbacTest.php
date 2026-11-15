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
        $response->assertSee('bps.avif', false);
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

    public function test_password_login_renders_unified_dashboard(): void
    {
        $response = $this->post('/login', [
            'email' => 'kepala.banjar@bps.go.id',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
        $this->assertSame('SUPER_ADMIN', auth()->user()->role);

        $dash = $this->get('/dashboard');
        $dash->assertStatus(200);
        $dash->assertSee('sidebarSearchInput', false);
        $dash->assertSee('breadcrumbCurrent', false);
        $dash->assertSee('bps.avif', false);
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

        // Once Mentor A submits their review for Fauzil, both are unlocked!
        $this->actingAs($mentorA)->post('/dashboard/reviews', [
            'intern_id' => $fauzilIntern->id,
            'score_1' => 5,
            'score_2' => 5,
            'score_3' => 5,
            'comment_text' => 'Desain UI/UX PRISMA sangat rapi, ringan, dan sesuai Brand Guideline BPS.',
        ])->assertRedirect(route('dashboard', ['tab' => 'reviews']));

        $this->assertTrue($fauzilReview->fresh()->isUnlockedFor($mentorA));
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

        // 1. Super Admin adds a new Mentor account
        $this->actingAs($superAdmin)->post(route('dashboard.mentors.store'), [
            'name' => 'Rahmat Hidayat, SST.',
            'email' => 'rahmat.hidayat@bps.go.id',
            'nip' => '199608122019121009',
            'bps_division' => 'IPDS',
            'max_quota' => 5,
            'expertise_raw' => 'Data Engineering, Laravel',
        ])->assertRedirect();

        $newMentorUser = User::where('email', 'rahmat.hidayat@bps.go.id')->firstOrFail();
        $this->assertNotNull($newMentorUser->mentorProfile);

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
}
