<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Mengunci 3 gerbang alur di sisi server:
 * 1) Alumni / dibatalkan: tetap bisa login & membaca data, tetapi seluruh aksi tulis ditolak (403).
 * 2) Sandi default: wajib ganti kata sandi dulu sebelum mengakses fitur lain.
 * 3) Data diri belum lengkap (peserta & pembimbing): wajib lengkapi profil sebelum aksi lain.
 */
class EnforceWorkflowGates
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (! $user) {
            return $next($request);
        }

        $route = $request->route()?->getName();

        if ($user->isLockedIntern()) {
            // Izinkan alumni mengganti sandi default jika direset admin, serta menandai status baca notifikasi Inbox pribadinya
            $allowedReset = $user->must_change_password && in_array($route, ['dashboard.credentials.update', 'dashboard.settings.security.password'], true);
            $allowedReadState = in_array($route, ['dashboard.activities.read', 'dashboard.activities.mark-all-read'], true);
            if (! $request->isMethod('GET') && ! $request->isMethod('HEAD') && ! $allowedReset && ! $allowedReadState) {
                abort(403, 'Masa magang Anda telah selesai. Akun Anda dalam mode baca (arsip) dan tidak dapat melakukan perubahan.');
            }

            return $next($request);
        }

        if ($user->must_change_password) {
            if (! in_array($route, ['dashboard', 'dashboard.credentials.update', 'dashboard.settings.security.password', 'dashboard.photos.show'], true)) {
                if ($request->isMethod('GET')) {
                    return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                        ->withErrors(['password' => 'Ganti kata sandi default Anda terlebih dahulu.']);
                }
                abort(403, 'Ganti kata sandi default Anda terlebih dahulu.');
            }

            return $next($request);
        }

        if ($user->needsOnboarding()) {
            $allowed = ['dashboard', 'dashboard.onboarding', 'dashboard.mentor.onboarding', 'dashboard.credentials.update', 'dashboard.settings.security.password', 'dashboard.photos.show'];
            if (! in_array($route, $allowed, true)) {
                if ($request->isMethod('GET')) {
                    return redirect()->route('dashboard', ['tab' => 'overview'])
                        ->withErrors(['onboarding' => 'Lengkapi data diri Anda terlebih dahulu.']);
                }
                abort(403, 'Lengkapi data diri Anda terlebih dahulu sebelum menggunakan fitur lain.');
            }
        }

        return $next($request);
    }
}
