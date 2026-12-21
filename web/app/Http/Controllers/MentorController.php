<?php

namespace App\Http\Controllers;

use App\Models\InternProfile;
use App\Models\MentorFeedback;
use App\Models\MentorProfile;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MentorController extends Controller
{
    public function storeMentor(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        // Super Admin cukup nama + email; data dinas dilengkapi sendiri oleh pembimbing saat pertama masuk
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
        ]);

        $defaultPassword = User::DEFAULT_PASSWORD;
        DB::transaction(function () use ($data, $defaultPassword) {
            $mentorUser = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $defaultPassword,
                'role' => 'MENTOR',
                'sso_id' => null,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            MentorProfile::create([
                'user_id' => $mentorUser->id,
            ]);
        });

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun pembimbing "' . $data['name'] . '" dibuat dengan sandi default. Pembimbing wajib mengganti sandi dan melengkapi datanya saat pertama masuk.')
            ->with('credential', ['name' => $data['name'], 'email' => $data['email'], 'password' => $defaultPassword]);
    }

    /** Pembimbing wajib melengkapi NIP, fungsi/divisi, jabatan, dan kontak sebelum memakai fitur lain. */
    public function submitMentorOnboarding(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $mentor = $user->isMentor() ? $user->mentorProfile : null;
        abort_unless($mentor, 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'nip' => ['required', 'string', 'max:32', Rule::unique('mentor_profiles', 'nip')->ignore($mentor->id)],
            'bps_division' => ['required', 'in:IPDS,SOSIAL,PRODUKSI,DISTRIBUSI,NERACA,UMUM'],
            'position' => ['required', 'string', 'max:120'],
            'last_education' => ['required', 'string', 'max:150'],
            'expertise_raw' => ['nullable', 'string', 'max:255'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
        ]);

        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['expertise_raw'] ?? '')))));
        $oldPhoto = $user->photo_path;
        $photo = $request->hasFile('photo_file')
            ? ['photo_path' => $request->file('photo_file')->store('private/photos', 'local')]
            : [];

        try {
            DB::transaction(function () use ($user, $mentor, $data, $tags, $photo) {
                $user->update(['name' => $data['name'], 'phone' => $data['phone']] + $photo);
                $mentor->update([
                    'nip' => $data['nip'],
                    'bps_division' => $data['bps_division'],
                    'position' => $data['position'],
                    'last_education' => $data['last_education'],
                    'expertise_tags' => $tags ?: ['Pembinaan Magang', $data['bps_division']],
                    'profile_completed_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            if (isset($photo['photo_path'])) {
                Storage::disk('local')->delete($photo['photo_path']);
            }
            throw $e;
        }

        if ($photo !== [] && $oldPhoto && str_starts_with($oldPhoto, 'private/photos/') && $oldPhoto !== $photo['photo_path']) {
            Storage::disk('local')->delete($oldPhoto);
        }

        return redirect()->route('dashboard', ['tab' => 'overview'])
            ->with('status', 'Data pembimbing berhasil disimpan. Seluruh menu bimbingan kini dapat digunakan.');
    }

    public function assignInternsToMentor(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'mentor_id' => ['required', 'integer', MentorProfile::activeMentorRule()],
            'intern_ids' => ['required', 'array', 'min:1'],
            'intern_ids.*' => ['required', 'exists:intern_profiles,id'],
        ]);

        $mentor = MentorProfile::with('user')->findOrFail($data['mentor_id']);
        $interns = InternProfile::with('user')->whereIn('id', $data['intern_ids'])->get();
        $count = 0;

        DB::transaction(function () use ($interns, $mentor, &$count) {
            foreach ($interns as $intern) {
                $intern->update(['mentor_id' => $mentor->id]);
                $count++;
                ActivityLogger::record(
                    category: 'INTERN',
                    action: 'mentor_assigned',
                    title: ($intern->user?->name ?? 'Peserta') . ' ditempatkan ke pembimbing ' . $mentor->user->name,
                    description: 'Fungsi ' . ($mentor->bps_division ?? '-'),
                    internId: $intern->id,
                    mentorId: $mentor->id,
                    targetTab: 'mentors',
                    targetUrl: route('dashboard.interns.show', $intern),
                );
            }
        });

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', $count . ' peserta magang berhasil dikelompokkan ke bimbingan ' . $mentor->user->name . ' (Fungsi ' . ($mentor->bps_division ?? '-') . ').');
    }

    public function unassignInternFromMentor(Request $request, InternProfile $intern): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $previousMentorId = $intern->mentor_id;
        $previousMentor = $intern->mentor?->user?->name ?? 'pembimbing';
        $intern->update(['mentor_id' => null]);

        ActivityLogger::record(
            category: 'INTERN',
            action: 'mentor_unassigned',
            title: ($intern->user?->name ?? 'Peserta') . ' dilepas dari bimbingan ' . $previousMentor,
            internId: $intern->id,
            mentorId: $previousMentorId,
            targetTab: 'mentors',
            targetUrl: route('dashboard.interns.show', $intern),
        );

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Peserta ' . $intern->user->name . ' dikeluarkan dari kelompok bimbingan ' . $previousMentor . '.');
    }

    public function destroyMentor(Request $request, MentorProfile $mentor): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $mentorName = $mentor->user->name;
        if (
            MonthlyEvaluation::where('mentor_id', $mentor->id)->exists()
            || MentorFeedback::where('mentor_id', $mentor->id)->exists()
        ) {
            return back()->withErrors(['mentor' => $mentorName . ' sudah punya riwayat evaluasi. Nonaktifkan akunnya di Manajemen Pengguna, jangan dihapus.']);
        }

        DB::transaction(function () use ($mentor) {
            InternProfile::where('mentor_id', $mentor->id)->each(fn (InternProfile $i) => $i->update(['mentor_id' => null]));
            $mentor->user->delete();
        });

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun pembimbing "' . $mentorName . '" dihapus dan peserta bimbingannya dilepas.');
    }
}
