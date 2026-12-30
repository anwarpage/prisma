<?php

namespace Tests\Feature;

use App\Mail\EmailChangeOtpMail;
use App\Models\AppSetting;
use App\Models\GovernanceAuditLog;
use App\Models\Institution;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\User;
use App\Services\EvaluationScheduleService;
use App\Services\QrCodeSvgService;
use App\Services\TotpService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DashboardSettingsAndPreferencesTest extends TestCase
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

    public function test_all_roles_get_consistent_settings_sections_and_rbac_for_office_section(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        foreach (['appearance', 'workspace', 'security'] as $section) {
            $this->actingAs($mentor)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $section]))
                ->assertOk()
                ->assertViewHas('settingsSection', $section);

            $this->actingAs($intern)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $section]))
                ->assertOk()
                ->assertViewHas('settingsSection', $section);
        }

        // Mentor & Intern tidak bisa membuka section=office (fallback ke appearance)
        $this->actingAs($mentor)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'appearance');

        $this->actingAs($intern)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'appearance');

        // Admin bisa membuka section=office
        $this->actingAs($admin)
            ->get(route('dashboard', ['tab' => 'settings', 'section' => 'office']))
            ->assertOk()
            ->assertViewHas('settingsSection', 'office')
            ->assertSee('Kuota Kapasitas Magang Kantor')
            ->assertSee('Master Divisi / Fungsi Penempatan');
    }

    public function test_realtime_partial_json_settings_autosave_and_reset(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');

        // 1. Update tema saja secara parsial via JSON
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJson([
                'status' => 'ok',
                'theme' => 'dark',
                'font_scale' => 'normal',
            ]);

        // 2. Update kepadatan & skala teks tanpa menimpa tema
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'font_scale' => 'large',
                'density' => 'compact',
                'reduced_motion' => true,
            ])
            ->assertOk()
            ->assertJsonPath('theme', 'dark')
            ->assertJsonPath('font_scale', 'large')
            ->assertJsonPath('preferences.density', 'compact')
            ->assertJsonPath('preferences.reduced_motion', true);

        // 3. Update preferensi ruang kerja
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'default_tab' => 'interns',
                'default_per_page' => 20,
                'default_view' => 'grid',
                'sidebar_collapsed' => true,
                'activity_default_view' => 'history',
                'activity_auto_read' => false,
            ])
            ->assertOk()
            ->assertJsonPath('preferences.default_tab', 'interns')
            ->assertJsonPath('preferences.default_per_page', 20)
            ->assertJsonPath('preferences.default_view', 'grid')
            ->assertJsonPath('preferences.sidebar_collapsed', true)
            ->assertJsonPath('preferences.activity_default_view', 'history')
            ->assertJsonPath('preferences.activity_auto_read', false);

        // 4. Mengunjungi /dashboard tanpa ?tab= membuka default_tab pilihan user
        $this->actingAs($admin->fresh())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeTab', 'interns');

        // 5. Mengunjungi tab aktivitas tanpa ?view= menghormati activity_default_view
        $this->actingAs($admin->fresh())
            ->get(route('dashboard', ['tab' => 'activities']))
            ->assertOk()
            ->assertViewHas('activityView', 'history');

        // 6. Reset preferensi mengembalikan seluruh nilai ke bawaan
        $this->actingAs($admin->fresh())
            ->postJson(route('dashboard.settings.update'), ['reset_preferences' => true])
            ->assertOk()
            ->assertJsonPath('theme', 'light')
            ->assertJsonPath('font_scale', 'normal')
            ->assertJsonPath('preferences.density', 'comfortable')
            ->assertJsonPath('preferences.default_tab', 'overview')
            ->assertJsonPath('preferences.default_per_page', 10)
            ->assertJsonPath('preferences.activity_auto_read', true);

        // 7. Preferensi lama (basis-12) yang sudah tersimpan di DB dipetakan mulus ke tier desimal
        $admin->forceFill(['preferences' => ['default_per_page' => 24]])->save();
        $this->assertSame(20, $admin->fresh()->preference('default_per_page'));
        $admin->forceFill(['preferences' => ['default_per_page' => 48]])->save();
        $this->assertSame(50, $admin->fresh()->preference('default_per_page'));
    }

    public function test_intern_cannot_set_unauthorized_default_landing_tab(): void
    {
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), ['default_tab' => 'users'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['default_tab']);

        $this->actingAs($intern)
            ->postJson(route('dashboard.settings.update'), ['default_tab' => 'logbooks'])
            ->assertOk()
            ->assertJsonPath('preferences.default_tab', 'logbooks');
    }

    public function test_user_can_revoke_other_active_sessions_without_ending_current_session(): void
    {
        config(['session.driver' => 'database']);

        $admin = $this->u('siti.rahmawati@bps.go.id');

        DB::table('sessions')->insert([
            [
                'id' => 'other-session-1',
                'user_id' => $admin->id,
                'ip_address' => '192.168.1.50',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/130.0.0.0 Safari/537.36',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subMinutes(10)->timestamp,
            ],
            [
                'id' => 'other-session-2',
                'user_id' => $admin->id,
                'ip_address' => '192.168.1.51',
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/130.0.0.0 Mobile Safari/537.36',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => now()->subMinutes(20)->timestamp,
            ],
        ]);

        // Hapus satu sesi spesifik
        $this->actingAs($admin)
            ->deleteJson(route('dashboard.settings.sessions.destroy', 'other-session-1'))
            ->assertOk()
            ->assertJsonPath('revoked', 1);

        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-1']);
        $this->assertDatabaseHas('sessions', ['id' => 'other-session-2']);

        // Akhiri seluruh sesi perangkat lain
        $revokeRes = $this->actingAs($admin)
            ->postJson(route('dashboard.settings.sessions.revoke-others'))
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->assertGreaterThanOrEqual(1, (int) $revokeRes->json('revoked'));
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-2']);
    }

    public function test_phase2_office_policies_update_affect_schedule_and_enforce_rbac(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $mentor = $this->u('rina.wulandari@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // Kepala BPS dapat melihat semua tab Fase 2 dalam mode baca
        foreach (['policy', 'pdf', 'academic'] as $sec) {
            $this->actingAs($kepala)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $sec]))
                ->assertOk()
                ->assertViewHas('settingsSection', $sec)
                ->assertSee('Mode Baca');

            // Mentor & Intern tidak bisa membuka section kantor Fase 2
            $this->actingAs($mentor)
                ->get(route('dashboard', ['tab' => 'settings', 'section' => $sec]))
                ->assertOk()
                ->assertViewHas('settingsSection', 'appearance');
        }

        // Kepala BPS & Mentor ditolak saat mencoba mengubah kebijakan
        $payload = [
            'evaluation_open_days' => 10,
            'evaluation_min_tail_days' => 10,
            'ending_soon_days' => 14,
            'workday_start' => '07:30',
            'workday_end' => '15:30',
        ];
        $this->actingAs($kepala)->patch(route('dashboard.settings.policies.update'), $payload)->assertForbidden();
        $this->actingAs($mentor)->patch(route('dashboard.settings.policies.update'), $payload)->assertForbidden();

        // Admin berhasil memperbarui kebijakan
        $this->actingAs($admin)
            ->patch(route('dashboard.settings.policies.update'), $payload)
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'policy']));

        $policies = AppSetting::internshipPolicies();
        $this->assertSame(10, $policies['evaluation_open_days']);
        $this->assertSame(10, $policies['evaluation_min_tail_days']);
        $this->assertSame(14, $policies['ending_soon_days']);
        $this->assertSame('07:30', $policies['workday_start']);
        $this->assertSame('15:30', $policies['workday_end']);
        $this->assertTrue(GovernanceAuditLog::where('action', 'office_policy_updated')->exists());

        // Verifikasi EvaluationScheduleService menggunakan H-10 yang baru disimpan
        $internProfile = $intern->internProfile;
        $internProfile->monthlyEvaluations()->delete();
        $internProfile->update([
            'start_date' => '2026-12-01',
            'end_date' => '2027-02-28',
        ]);
        $periods = EvaluationScheduleService::periodsFor($internProfile->fresh(), Carbon::parse('2026-12-22'));
        // Periode 1 berakhir 2026-12-31, dengan H-10 opens_at = 2026-12-21 -> pada 22 Des status sudah OPEN
        $this->assertSame('2026-12-21', $periods->first()['opens_at']->toDateString());
        $this->assertSame('OPEN', $periods->first()['status']);
    }

    public function test_phase2_pdf_identity_update_and_render_in_monthly_logbook_template(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        $payload = [
            'office_name' => 'BPS Kabupaten Banjar Uji',
            'office_subtitle' => 'Subjudul Resmi PRISMA Uji',
            'office_address' => 'Jl. Ahmad Yani Km. 37,5 Martapura',
            'pdf_city' => 'Banjarbaru',
            'pdf_footer_note' => 'Dicetak resmi oleh PRISMA Uji',
        ];

        $this->actingAs($kepala)->patch(route('dashboard.settings.pdf-identity.update'), $payload)->assertForbidden();

        $this->actingAs($admin)
            ->patch(route('dashboard.settings.pdf-identity.update'), $payload)
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'pdf']));

        $pdfId = AppSetting::pdfIdentity();
        $this->assertSame('BPS Kabupaten Banjar Uji', $pdfId['office_name']);
        $this->assertSame('Banjarbaru', $pdfId['pdf_city']);
        $this->assertTrue(GovernanceAuditLog::where('action', 'pdf_identity_updated')->exists());

        $html = view('pdf.monthly-logbook', [
            'intern' => $intern->internProfile->load(['user', 'institution', 'major', 'mentor.user']),
            'entries' => collect(),
            'monthLabel' => 'Desember 2026',
            'monthParam' => '2026-12',
            'summary' => ['total' => 0, 'hadir' => 0, 'dinas_luar' => 0, 'izin' => 0, 'sakit' => 0, 'approved' => 0],
            'pdfIdentity' => $pdfId,
            'printedAt' => '28 Desember 2026, 10:00',
        ])->render();

        $this->assertStringContainsString('BPS Kabupaten Banjar Uji', $html);
        $this->assertStringContainsString('Jl. Ahmad Yani Km. 37,5 Martapura', $html);
        $this->assertStringContainsString('Banjarbaru,', $html);
        $this->assertStringContainsString('Dicetak resmi oleh PRISMA Uji pada', $html);
    }

    public function test_phase2_academic_master_crud_and_atomic_merge(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');
        $kepala = $this->u('ahmad.zaki@bps.go.id');
        $intern = $this->u('kaspul.anwar@mhs.ulm.ac.id');

        // 1. Tambah 2 institusi (sumber duplikat & target kanonik)
        $this->actingAs($kepala)->post(route('dashboard.settings.institutions.store'), [
            'canonical_name' => 'Institusi Ditolak',
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('dashboard.settings.institutions.store'), [
            'canonical_name' => 'ULM Duplikat',
            'type' => 'UNIVERSITAS',
        ])->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'institutions']));

        $this->actingAs($admin)->post(route('dashboard.settings.institutions.store'), [
            'canonical_name' => 'Universitas Lambung Mangkurat Kanonik',
            'type' => 'UNIVERSITAS',
        ])->assertRedirect();

        $dupInst = Institution::where('canonical_name', 'ULM Duplikat')->firstOrFail();
        $targetInst = Institution::where('canonical_name', 'Universitas Lambung Mangkurat Kanonik')->firstOrFail();

        // Kaitkan peserta & surat ke institusi duplikat
        $intern->internProfile->update(['institution_id' => $dupInst->id]);
        $letter = InternshipLetter::create([
            'type' => 'PENGANTAR',
            'title' => 'Surat Pengantar Uji Merge',
            'letter_number' => '001/MERGE/2026',
            'institution_id' => $dupInst->id,
            'uploaded_by' => $admin->id,
        ]);

        // Tidak boleh hapus langsung selama masih ada relasi
        $this->actingAs($admin)
            ->delete(route('dashboard.settings.institutions.destroy', $dupInst))
            ->assertSessionHasErrors('academic');
        $this->assertDatabaseHas('institutions', ['id' => $dupInst->id]);

        // Gabungkan duplikat ke kanonik -> peserta & surat pindah, alias tersimpan, duplikat terhapus
        $this->actingAs($admin)
            ->post(route('dashboard.settings.institutions.merge', $dupInst), [
                'target_institution_id' => $targetInst->id,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'institutions']));

        $this->assertDatabaseMissing('institutions', ['id' => $dupInst->id]);
        $this->assertSame($targetInst->id, $intern->internProfile->fresh()->institution_id);
        $this->assertSame($targetInst->id, $letter->fresh()->institution_id);
        $this->assertContains('ULM Duplikat', $targetInst->fresh()->aliases ?? []);
        $this->assertTrue(GovernanceAuditLog::where('action', 'institution_merged')->exists());

        // 2. Program Studi CRUD + Merge + Hapus kosong
        $this->actingAs($admin)->post(route('dashboard.settings.majors.store'), [
            'canonical_name' => 'Teknik Infomatika Typo',
            'category' => 'IT',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('dashboard.settings.majors.store'), [
            'canonical_name' => 'Teknik Informatika Resmi',
            'category' => 'IT',
        ])->assertRedirect();
        $this->actingAs($admin)->post(route('dashboard.settings.majors.store'), [
            'canonical_name' => 'Prodi Kosong Uji',
        ])->assertRedirect();

        $dupMaj = Major::where('canonical_name', 'Teknik Infomatika Typo')->firstOrFail();
        $targetMaj = Major::where('canonical_name', 'Teknik Informatika Resmi')->firstOrFail();
        $emptyMaj = Major::where('canonical_name', 'Prodi Kosong Uji')->firstOrFail();

        $intern->internProfile->update(['major_id' => $dupMaj->id]);

        $this->actingAs($admin)
            ->post(route('dashboard.settings.majors.merge', $dupMaj), [
                'target_major_id' => $targetMaj->id,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'majors']));

        $this->assertDatabaseMissing('majors', ['id' => $dupMaj->id]);
        $this->assertSame($targetMaj->id, $intern->internProfile->fresh()->major_id);
        $this->assertContains('Teknik Infomatika Typo', $targetMaj->fresh()->aliases ?? []);
        $this->assertTrue(GovernanceAuditLog::where('action', 'major_merged')->exists());

        // Prodi kosong dapat dihapus
        $this->actingAs($admin)
            ->delete(route('dashboard.settings.majors.destroy', $emptyMaj))
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'academic', 'academic_sub' => 'majors']));
        $this->assertDatabaseMissing('majors', ['id' => $emptyMaj->id]);
    }

    public function test_font_scale_slider_curated_font_presets_and_icon_sizing_fix(): void
    {
        $admin = $this->u('siti.rahmawati@bps.go.id');

        // 1. Slider 4 tingkat ('small') + preset font ('inter') tersimpan dan langsung dirender di <html>
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'font_scale' => 'small',
                'font_preset' => 'inter',
            ])
            ->assertOk()
            ->assertJsonPath('font_scale', 'small')
            ->assertJsonPath('preferences.font_preset', 'inter');

        $this->actingAs($admin)
            ->get('/dashboard?tab=settings&section=appearance')
            ->assertOk()
            ->assertSee('data-font="small"', false)
            ->assertSee('data-font-preset="inter"', false)
            ->assertSee('prismaFontScaleSlider', false)
            ->assertSee('Kombinasi Font (Tipografi)');

        // 2. Preset tidak valid ditolak
        $this->actingAs($admin)
            ->postJson(route('dashboard.settings.update'), [
                'font_preset' => 'comic-sans',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('font_preset');

        // 3. Komponen ikon menyuntikkan --ic-s inline sehingga ukuran apa pun (termasuk 13px/14px) tidak jatuh ke 24px
        $iconHtml = view('components.ui.icon', ['name' => 'pencil', 'size' => 13])->render();
        $this->assertStringContainsString('--ic-s:13px;', $iconHtml);
        $this->assertStringContainsString('width="13"', $iconHtml);
    }

    public function test_settings_security_strong_password_and_email_otp_flow(): void
    {
        Mail::fake();
        $mentor = $this->u('budi.santoso@bps.go.id');

        // 1. Halaman Keamanan & Sesi menampilkan form sandi kuat, OTP email, dan 2FA
        $this->actingAs($mentor)
            ->get('/dashboard?tab=settings&section=security')
            ->assertOk()
            ->assertSee('Ubah Kata Sandi')
            ->assertSee('prismaPwMeter', false)
            ->assertSee('Alamat Email Masuk')
            ->assertSee('Verifikasi 2 Langkah (Google Authenticator)');

        // 2. Kata sandi lemah (tanpa simbol / huruf besar) ditolak oleh server
        $this->actingAs($mentor)
            ->post(route('dashboard.settings.security.password'), [
                'current_password' => 'password',
                'new_password' => 'lemah1234',
                'new_password_confirmation' => 'lemah1234',
            ])
            ->assertSessionHasErrors('new_password');

        // 3. Kata sandi kuat diterima, mengubah sandi, dan mencatat audit
        $this->actingAs($mentor)
            ->post(route('dashboard.settings.security.password'), [
                'current_password' => 'password',
                'new_password' => 'PrismaKuat!2026',
                'new_password_confirmation' => 'PrismaKuat!2026',
                'revoke_other_sessions' => '1',
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']))
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('PrismaKuat!2026', $mentor->fresh()->password));
        $this->assertTrue(GovernanceAuditLog::where('action', 'password_changed')->where('target_user_id', $mentor->id)->exists());

        // 4. Ubah Email Tahap 1: kirim OTP 6 digit ke email baru (email lama belum berubah)
        $capturedOtp = null;
        $this->actingAs($mentor)
            ->post(route('dashboard.settings.security.email.request'), [
                'new_email' => 'budi.terverifikasi@bps.go.id',
                'current_password' => 'PrismaKuat!2026',
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']))
            ->assertSessionHasNoErrors();

        Mail::assertSent(EmailChangeOtpMail::class, function (EmailChangeOtpMail $mail) use (&$capturedOtp) {
            $capturedOtp = $mail->otpCode;

            return $mail->hasTo('budi.terverifikasi@bps.go.id') && preg_match('/^\d{6}$/', $mail->otpCode) === 1;
        });

        $mentor->refresh();
        $this->assertSame('budi.santoso@bps.go.id', $mentor->email);
        $this->assertSame('budi.terverifikasi@bps.go.id', $mentor->pending_email);

        // 5. OTP salah ditolak dan menambah counter percobaan
        $wrongOtp = $capturedOtp === '000000' ? '111111' : '000000';
        $this->actingAs($mentor)
            ->post(route('dashboard.settings.security.email.verify'), ['otp_code' => $wrongOtp])
            ->assertSessionHasErrors('otp_code');
        $this->assertSame(1, $mentor->fresh()->email_otp_attempts);

        // 6. OTP benar mengesahkan perubahan email & membersihkan kolom pending
        $this->actingAs($mentor)
            ->post(route('dashboard.settings.security.email.verify'), ['otp_code' => $capturedOtp])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']))
            ->assertSessionHasNoErrors();

        $mentor->refresh();
        $this->assertSame('budi.terverifikasi@bps.go.id', $mentor->email);
        $this->assertNull($mentor->pending_email);
        $this->assertNull($mentor->email_otp_hash);
        $this->assertTrue(GovernanceAuditLog::where('action', 'email_changed')->where('target_user_id', $mentor->id)->exists());
    }

    public function test_google_authenticator_totp_setup_login_challenge_recovery_and_disable(): void
    {
        $user = $this->u('siti.rahmawati@bps.go.id');
        $totp = app(TotpService::class);
        $qr = app(QrCodeSvgService::class);

        // 1. Mulai penyiapan 2FA -> secret tersimpan terenkripsi & QR SVG valid dirender di halaman Keamanan
        $this->actingAs($user)
            ->post(route('dashboard.settings.security.2fa.setup'))
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']));

        $user->refresh();
        $this->assertTrue($user->hasPendingTwoFactorSetup());
        $this->assertFalse($user->hasTwoFactorEnabled());
        $svg = $qr->renderSvg($totp->provisioningUri($user->email, (string) $user->two_factor_secret));
        $this->assertStringStartsWith('<svg ', $svg);

        $this->actingAs($user)
            ->get('/dashboard?tab=settings&section=security')
            ->assertOk()
            ->assertSee('QR Code Google Authenticator');

        // 2. Konfirmasi kode TOTP valid -> 2FA aktif + 8 kode pemulihan dihasilkan
        $validCode = $totp->currentCode((string) $user->two_factor_secret);
        $this->actingAs($user)
            ->post(route('dashboard.settings.security.2fa.confirm'), ['totp_code' => $validCode])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']))
            ->assertSessionHas('two_factor_recovery_codes_once');

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $recoveryCodes = $user->two_factor_recovery_codes;
        $this->assertCount(8, $recoveryCodes);
        $this->assertTrue(GovernanceAuditLog::where('action', 'two_factor_enabled')->where('target_user_id', $user->id)->exists());

        // 3. Login dengan akun ber-2FA diarahkan ke halaman tantangan 2FA (belum terautentikasi penuh)
        $this->post(route('logout'));
        $this->assertGuest();

        $this->post(route('login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('Verifikasi 2 Langkah');

        // 4. Verifikasi memakai salah satu recovery code -> login berhasil & recovery code terpakai hangus
        $firstRecovery = $recoveryCodes[0];
        $this->post(route('two-factor.verify'), ['code' => $firstRecovery])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);
        $this->assertNotContains($firstRecovery, $user->fresh()->two_factor_recovery_codes);

        // 5. Nonaktifkan 2FA dengan kata sandi + kode TOTP valid
        $disableCode = $totp->currentCode((string) $user->fresh()->two_factor_secret);
        $this->actingAs($user)
            ->delete(route('dashboard.settings.security.2fa.disable'), [
                'current_password' => 'password',
                'verification_code' => $disableCode,
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'settings', 'section' => 'security']))
            ->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
        $this->assertTrue(GovernanceAuditLog::where('action', 'two_factor_disabled')->where('target_user_id', $user->id)->exists());
    }
}
