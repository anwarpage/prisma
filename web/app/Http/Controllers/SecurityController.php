<?php

namespace App\Http\Controllers;

use App\Mail\EmailChangeOtpMail;
use App\Models\User;
use App\Services\GovernanceAuditor;
use App\Services\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SecurityController extends Controller
{
    public const EMAIL_OTP_TTL_MINUTES = 10;

    public const EMAIL_OTP_MAX_ATTEMPTS = 5;

    public const EMAIL_OTP_COOLDOWN_SECONDS = 60;

    public static function strongPasswordRule(): Password
    {
        return Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols();
    }

    /**
     * Ubah kata sandi langsung dari Pengaturan → Keamanan & Sesi dengan kebijakan sandi kuat.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', self::strongPasswordRule(), 'confirmed', 'different:current_password'],
            'revoke_other_sessions' => ['sometimes', 'boolean'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'new_password.different' => 'Kata sandi baru tidak boleh sama dengan kata sandi saat ini.',
            'new_password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $user->update([
            'password' => $data['new_password'],
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();

        $shouldRevokeOthers = $request->has('revoke_other_sessions')
            ? $request->boolean('revoke_other_sessions')
            : true;

        if ($shouldRevokeOthers) {
            $user->revokeSessions($request->session()->getId(), rotateRememberToken: true, request: $request);
        }

        GovernanceAuditor::record(
            action: 'password_changed',
            target: $user,
            reason: $shouldRevokeOthers ? 'Kata sandi diperbarui & sesi perangkat lain diakhiri' : 'Kata sandi diperbarui',
            metadata: ['target_name' => $user->name]
        );

        if ($user->needsOnboarding()) {
            return redirect()->route('dashboard', ['tab' => 'overview'])
                ->with('status', 'Kata sandi berhasil diperbarui. Lanjutkan melengkapi data diri Anda.');
        }

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Kata sandi berhasil diperbarui dengan standar keamanan tinggi.');
    }

    /**
     * Tahap 1 ganti email: konfirmasi sandi saat ini & kirim OTP 6 digit ke alamat email baru.
     */
    public function requestEmailChange(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (is_string($request->input('new_email'))) {
            $request->merge(['new_email' => strtolower(trim($request->input('new_email')))]);
        }

        $data = $request->validate([
            'new_email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (strtolower((string) $value) === strtolower((string) $user->email)) {
                        $fail('Alamat email baru harus berbeda dari alamat email saat ini.');
                    }
                },
            ],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'new_email.unique' => 'Alamat email tersebut sudah digunakan oleh akun lain.',
        ]);

        if ($user->pending_email === $data['new_email'] && $user->email_otp_sent_at !== null) {
            $retryAt = $user->email_otp_sent_at->copy()->addSeconds(self::EMAIL_OTP_COOLDOWN_SECONDS);
            if ($retryAt->isFuture()) {
                $wait = max(1, (int) ceil(now()->diffInSeconds($retryAt)));

                return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                    ->withErrors(['new_email' => "Tunggu {$wait} detik sebelum meminta kode OTP baru."]);
            }
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'pending_email' => $data['new_email'],
            'email_otp_hash' => Hash::make($otp),
            'email_otp_expires_at' => now()->addMinutes(self::EMAIL_OTP_TTL_MINUTES),
            'email_otp_attempts' => 0,
            'email_otp_sent_at' => now(),
        ]);

        Mail::to($data['new_email'])->send(new EmailChangeOtpMail(
            recipientName: $user->name,
            otpCode: $otp,
            expiresMinutes: self::EMAIL_OTP_TTL_MINUTES,
        ));

        $redirect = redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Kode OTP 6 digit telah dikirim ke '.$data['new_email'].'. Berlaku '.self::EMAIL_OTP_TTL_MINUTES.' menit.');

        if (app()->environment('local') && config('mail.default') === 'log') {
            $redirect->with('dev_email_otp', [
                'email' => $data['new_email'],
                'code' => $otp,
            ]);
        }

        return $redirect;
    }

    /**
     * Tahap 2 ganti email: verifikasi OTP 6 digit untuk mengesahkan email baru.
     */
    public function verifyEmailChange(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'otp_code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'otp_code.regex' => 'Masukkan kode OTP 6 digit angka yang dikirim ke email baru Anda.',
        ]);

        $result = DB::transaction(function () use ($user, $data): array {
            /** @var ?User $locked */
            $locked = User::whereKey($user->id)->lockForUpdate()->first();
            if (! $locked || ! $locked->pending_email || ! $locked->email_otp_hash) {
                return ['error' => 'Tidak ada permintaan perubahan email yang aktif.'];
            }

            if ($locked->email_otp_expires_at === null || $locked->email_otp_expires_at->isPast()) {
                $this->clearPendingEmail($locked);

                return ['error' => 'Kode OTP sudah kedaluwarsa. Silakan ajukan perubahan email kembali.'];
            }

            if ($locked->email_otp_attempts >= self::EMAIL_OTP_MAX_ATTEMPTS) {
                $this->clearPendingEmail($locked);

                return ['error' => 'Percobaan OTP melebihi batas. Permintaan dibatalkan demi keamanan.'];
            }

            if (! Hash::check($data['otp_code'], $locked->email_otp_hash)) {
                $newAttempts = $locked->email_otp_attempts + 1;
                if ($newAttempts >= self::EMAIL_OTP_MAX_ATTEMPTS) {
                    $this->clearPendingEmail($locked);

                    return ['error' => 'Percobaan OTP melebihi batas. Permintaan dibatalkan demi keamanan.'];
                }
                $locked->update(['email_otp_attempts' => $newAttempts]);
                $remaining = self::EMAIL_OTP_MAX_ATTEMPTS - $newAttempts;

                return ['error' => "Kode OTP tidak sesuai. Sisa percobaan: {$remaining}."];
            }

            $newEmail = $locked->pending_email;
            $oldEmail = $locked->email;

            if (User::where('email', $newEmail)->where('id', '!=', $locked->id)->exists()) {
                $this->clearPendingEmail($locked);

                return ['error' => 'Alamat email tersebut baru saja digunakan oleh akun lain.'];
            }

            $locked->update([
                'email' => $newEmail,
                'email_verified_at' => now(),
                'pending_email' => null,
                'email_otp_hash' => null,
                'email_otp_expires_at' => null,
                'email_otp_attempts' => 0,
                'email_otp_sent_at' => null,
            ]);

            return ['ok' => true, 'old_email' => $oldEmail, 'new_email' => $newEmail];
        });

        if (isset($result['error'])) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['otp_code' => $result['error']]);
        }

        GovernanceAuditor::record(
            action: 'email_changed',
            target: $user->fresh(),
            reason: $result['old_email'].' → '.$result['new_email'].' (terverifikasi OTP)',
            metadata: [
                'target_name' => $user->name,
                'old_email' => $result['old_email'],
                'new_email' => $result['new_email'],
            ]
        );

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Alamat email berhasil diverifikasi dan diperbarui menjadi '.$result['new_email'].'.');
    }

    public function cancelEmailChange(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->clearPendingEmail($user);

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Permintaan perubahan email dibatalkan.');
    }

    /**
     * Mulai aktivasi Google Authenticator (TOTP): buat secret terenkripsi & tampilkan QR Code.
     */
    public function startTwoFactorSetup(TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->with('status', 'Verifikasi 2 Langkah (Google Authenticator) sudah aktif.');
        }

        $user->update([
            'two_factor_secret' => $totp->generateSecret(),
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Pindai QR Code menggunakan Google Authenticator, lalu masukkan kode 6 digit untuk mengaktifkan.');
    }

    public function cancelTwoFactorSetup(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->hasPendingTwoFactorSetup()) {
            $user->update([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ]);
        }

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Penyiapan Google Authenticator dibatalkan.');
    }

    /**
     * Konfirmasi aktivasi Google Authenticator dengan verifikasi kode TOTP 6 digit.
     */
    public function confirmTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'totp_code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'totp_code.regex' => 'Masukkan 6 digit kode dari aplikasi Google Authenticator.',
        ]);

        if (! $user->hasPendingTwoFactorSetup() || ! $user->two_factor_secret) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['totp_code' => 'Mulai penyiapan Google Authenticator terlebih dahulu.']);
        }

        if (! $totp->verify($user->two_factor_secret, $data['totp_code'])) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['totp_code' => 'Kode 6 digit tidak cocok. Pastikan jam perangkat Anda sinkron dan coba lagi.']);
        }

        $recoveryCodes = $totp->generateRecoveryCodes(8);

        $user->update([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => $recoveryCodes,
        ]);

        GovernanceAuditor::record(
            action: 'two_factor_enabled',
            target: $user,
            reason: 'Google Authenticator (TOTP) diaktifkan',
            metadata: ['target_name' => $user->name]
        );

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Verifikasi 2 Langkah (Google Authenticator) aktif! Simpan kode pemulihan di tempat aman.')
            ->with('two_factor_recovery_codes_once', $recoveryCodes);
    }

    /**
     * Buat ulang 8 kode pemulihan sekali pakai (wajib konfirmasi kata sandi saat ini).
     */
    public function regenerateRecoveryCodes(Request $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['recovery' => 'Aktifkan Google Authenticator terlebih dahulu.']);
        }

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $recoveryCodes = $totp->generateRecoveryCodes(8);
        $user->update(['two_factor_recovery_codes' => $recoveryCodes]);

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', '8 kode pemulihan baru telah dibuat. Kode pemulihan lama tidak berlaku lagi.')
            ->with('two_factor_recovery_codes_once', $recoveryCodes);
    }

    /**
     * Nonaktifkan Google Authenticator (wajib konfirmasi kata sandi + kode TOTP atau recovery code).
     */
    public function disableTwoFactor(Request $request, TotpService $totp): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security']);
        }

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'verification_code' => ['required', 'string', 'max:32'],
        ], [
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'verification_code.required' => 'Masukkan kode 6 digit Authenticator atau salah satu kode pemulihan.',
        ]);

        $inputCode = trim($data['verification_code']);
        $verified = $totp->verify((string) $user->two_factor_secret, $inputCode);

        if (! $verified) {
            $normalizedRecovery = $totp->normalizeRecoveryCode($inputCode);
            $storedCodes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
            $verified = in_array($normalizedRecovery, $storedCodes, true);
        }

        if (! $verified) {
            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['verification_code' => 'Kode Authenticator atau kode pemulihan tidak valid.']);
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        GovernanceAuditor::record(
            action: 'two_factor_disabled',
            target: $user,
            reason: 'Google Authenticator (TOTP) dinonaktifkan oleh pemilik akun',
            metadata: ['target_name' => $user->name]
        );

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Verifikasi 2 Langkah (Google Authenticator) telah dinonaktifkan.');
    }

    private function clearPendingEmail(User $user): void
    {
        $user->update([
            'pending_email' => null,
            'email_otp_hash' => null,
            'email_otp_expires_at' => null,
            'email_otp_attempts' => 0,
            'email_otp_sent_at' => null,
        ]);
    }
}
