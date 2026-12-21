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

        $response = $next($request);

        // Cegah browser menyajikan snapshot halaman dashboard dari bfcache setelah logout
        if (
            $response instanceof \Symfony\Component\HttpFoundation\Response
            && ! ($response instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse)
            && ! ($response instanceof \Symfony\Component\HttpFoundation\StreamedResponse)
        ) {
            $response->headers->addCacheControlDirective('no-store', true);
            $response->headers->addCacheControlDirective('no-cache', true);
            $response->headers->addCacheControlDirective('must-revalidate', true);
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
