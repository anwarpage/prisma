<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        if (Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
            'is_active' => true,
        ], $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = Auth::user();
            if ($user) {
                $user->forceFill(['last_login_at' => now()])->saveQuietly();
                $request->session()->flash('login_welcome', $user->name);
            }

            $intended = redirect()->intended(route('dashboard'));

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'redirect' => $intended->getTargetUrl(),
                    'user' => [
                        'name' => $user?->name,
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
}
