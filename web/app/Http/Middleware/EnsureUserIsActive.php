<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Akun yang dinonaktifkan admin langsung keluar, walau sesinya masih hidup.
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::user() && ! Auth::user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda dinonaktifkan. Hubungi admin BPS.']);
        }

        return $next($request);
    }
}
