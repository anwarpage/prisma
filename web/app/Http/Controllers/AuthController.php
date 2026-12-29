<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TotpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse|JsonResponse
    {
        $rawEmail = $request->input('email');
        $request->merge(['email' => is_string($rawEmail) ? strtolower(trim($rawEmail)) : $rawEmail]);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Batasi percobaan gagal per kombinasi akun + IP agar satu salah sandi tidak mengunci seluruh Wi-Fi kantor.
        $throttleKey = 'login:'.$credentials['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $throttleMessage = "Terlalu banyak percobaan masuk. Coba lagi dalam {$seconds} detik.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $throttleMessage,
                ], 429);
            }

            abort(429, $throttleMessage);
        }

        $candidate = User::where('email', $credentials['email'])
            ->where('is_active', true)
            ->first();

        if ($candidate && Hash::check($credentials['password'], $candidate->password)) {
            RateLimiter::clear($throttleKey);

            // Jika Verifikasi 2 Langkah (Google Authenticator) aktif, arahkan ke tantangan TOTP dulu sebelum membuka sesi penuh
            if ($candidate->hasTwoFactorEnabled()) {
                $request->session()->put([
                    'two_factor.user_id' => $candidate->id,
                    'two_factor.remember' => $request->boolean('remember'),
                    'two_factor.expires_at' => now()->addMinutes(5)->getTimestamp(),
                ]);

                $challengeUrl = route('two-factor.login');

                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => true,
                        'two_factor' => true,
                        'redirect' => $challengeUrl,
                    ]);
                }

                return redirect()->to($challengeUrl);
            }

            Auth::login($candidate, $request->boolean('remember'));
            $request->session()->regenerate();

            $candidate->forceFill(['last_login_at' => now()])->saveQuietly();
            $request->session()->flash('login_welcome', $candidate->name);

            $intended = redirect()->intended(route('dashboard'));

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect' => $intended->getTargetUrl(),
                    'user' => [
                        'name' => $candidate->name,
                    ],
                ]);
            }

            return $intended;
        }

        RateLimiter::hit($throttleKey, 60);

        $errorMessage = 'Kredensial email atau kata sandi tidak sesuai.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $errorMessage,
                'errors' => [
                    'email' => [$errorMessage],
                ],
            ], 422);
        }

        return back()
            ->withInput($request->only('email', 'remember'))
            ->withErrors(['email' => $errorMessage]);
    }

    public function showTwoFactorChallenge(Request $request): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $pending = $this->resolvePendingTwoFactorUser($request);
        if (! $pending) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi verifikasi 2 langkah telah berakhir. Silakan masuk kembali.']);
        }

        return view('auth.two-factor-challenge', [
            'maskedEmail' => $this->maskEmail($pending->email),
        ]);
    }

    public function verifyTwoFactorChallenge(Request $request, TotpService $totp): RedirectResponse
    {
        $pending = $this->resolvePendingTwoFactorUser($request);
        if (! $pending) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi verifikasi 2 langkah telah berakhir. Silakan masuk kembali.']);
        }

        $throttleKey = '2fa:'.$pending->id.'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'code' => "Terlalu banyak percobaan kode 2FA. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ], [
            'code.required' => 'Masukkan kode 6 digit Authenticator atau kode pemulihan.',
        ]);

        $input = trim($data['code']);
        $verified = $totp->verify((string) $pending->two_factor_secret, $input);

        if (! $verified) {
            $normalizedRecovery = $totp->normalizeRecoveryCode($input);
            $verified = DB::transaction(function () use ($pending, $normalizedRecovery): bool {
                /** @var ?User $locked */
                $locked = User::whereKey($pending->id)->lockForUpdate()->first();
                if (! $locked || ! $locked->hasTwoFactorEnabled()) {
                    return false;
                }
                $codes = is_array($locked->two_factor_recovery_codes) ? $locked->two_factor_recovery_codes : [];
                $idx = array_search($normalizedRecovery, $codes, true);
                if ($idx === false) {
                    return false;
                }
                unset($codes[$idx]);
                $locked->update(['two_factor_recovery_codes' => array_values($codes)]);

                return true;
            });
        }

        if (! $verified) {
            RateLimiter::hit($throttleKey, 60);

            return back()->withErrors([
                'code' => 'Kode verifikasi 2 langkah tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        RateLimiter::clear($throttleKey);

        $remember = (bool) $request->session()->get('two_factor.remember', false);
        $request->session()->forget(['two_factor.user_id', 'two_factor.remember', 'two_factor.expires_at']);

        Auth::login($pending, $remember);
        $request->session()->regenerate();

        $pending->forceFill(['last_login_at' => now()])->saveQuietly();
        $request->session()->flash('login_welcome', $pending->name);

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse|JsonResponse
    {
        $userName = Auth::user()?->name;

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $farewellMessage = $userName
            ? 'Anda telah keluar dari sesi PRISMA dengan aman. Sampai jumpa, '.rtrim($userName, '.').'.'
            : 'Anda telah keluar dari sesi PRISMA dengan aman.';

        $request->session()->flash('logout_farewell', $farewellMessage);
        $request->session()->flash('status', $farewellMessage);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'redirect' => route('login'),
                'message' => $farewellMessage,
            ]);
        }

        return redirect()->route('login');
    }

    private function resolvePendingTwoFactorUser(Request $request): ?User
    {
        $userId = $request->session()->get('two_factor.user_id');
        $expiresAt = (int) $request->session()->get('two_factor.expires_at', 0);

        if (! $userId || $expiresAt < time()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.remember', 'two_factor.expires_at']);

            return null;
        }

        $user = User::where('id', $userId)->where('is_active', true)->first();
        if (! $user || ! $user->hasTwoFactorEnabled()) {
            $request->session()->forget(['two_factor.user_id', 'two_factor.remember', 'two_factor.expires_at']);

            return null;
        }

        return $user;
    }

    private function maskEmail(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return $email;
        }
        $local = $parts[0];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'•••@'.$parts[1];
    }
}
