<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\InternProfile;
use App\Models\MentorProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GovernanceAuditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MentorController extends Controller
{
    public function storeMentor(Request $request): RedirectResponse
    {
        Gate::authorize('mentors.manage');

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
        ]);

        $defaultPassword = User::DEFAULT_PASSWORD;
        $division = ! empty($data['division_id']) ? Division::find((int) $data['division_id']) : null;

        /** @var User $mentorUser */
        $mentorUser = DB::transaction(function () use ($data, $defaultPassword, $division): User {
            $u = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $defaultPassword,
                'role' => User::ROLE_MENTOR,
                'sso_id' => null,
                'is_active' => true,
                'is_mentor_active' => true,
                'must_change_password' => true,
            ]);

            MentorProfile::create([
                'user_id' => $u->id,
                'division_id' => $division?->id,
                'bps_division' => $division?->name,
            ]);

            return $u;
        });

        GovernanceAuditor::record(
            action: 'account_created',
            target: $mentorUser,
            metadata: ['role' => User::ROLE_MENTOR, 'division_id' => $division?->id]
        );

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun pembimbing "'.$data['name'].'" dibuat dengan sandi default. Pembimbing wajib mengganti sandi dan melengkapi datanya saat pertama masuk.')
            ->with('credential', ['name' => $data['name'], 'email' => $data['email'], 'password' => $defaultPassword]);
    }

    /** Pembimbing (murni maupun Dual-Hat) melengkapi NIP, divisi/fungsi penempatan, kontak, dan keahlian. */
    public function submitMentorOnboarding(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $mentor = $user->canMentor() ? $user->mentorProfile : null;
        abort_unless($mentor, 403);

        Division::ensureDefaults();

        // Kompatibilitas mundur jika form lama mengirim bps_division tanpa division_id
        if (! $request->filled('division_id') && $request->filled('bps_division')) {
            $rawDiv = trim((string) $request->input('bps_division'));
            $matched = Division::whereRaw('LOWER(name) = ?', [mb_strtolower($rawDiv)])
                ->orWhere('slug', mb_strtolower($rawDiv))
                ->orWhereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower($rawDiv).'%'])
                ->first();
            if ($matched) {
                $request->merge(['division_id' => $matched->id]);
            }
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:32'],
            'nip' => ['required', 'string', 'max:32', Rule::unique('mentor_profiles', 'nip')->ignore($mentor->id)],
            'division_id' => ['required', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
            'position' => ['nullable', 'string', 'max:120'],
            'last_education' => ['nullable', 'string', 'max:150'],
            'expertise_raw' => ['nullable', 'string', 'max:255'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
        ]);

        $division = Division::findOrFail((int) $data['division_id']);
        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['expertise_raw'] ?? '')))));
        $oldPhoto = $user->photo_path;
        $photo = $request->hasFile('photo_file')
            ? ['photo_path' => $request->file('photo_file')->store('private/photos', 'local')]
            : [];

        try {
            DB::transaction(function () use ($user, $mentor, $data, $division, $tags, $photo) {
                $user->update(['name' => $data['name'], 'phone' => $data['phone']] + $photo);
                $mentor->update([
                    'nip' => $data['nip'],
                    'division_id' => $division->id,
                    'bps_division' => $division->name,
                    'position' => ! empty($data['position']) ? trim($data['position']) : null,
                    'last_education' => ! empty($data['last_education']) ? trim($data['last_education']) : null,
                    'expertise_tags' => $tags ?: ['Pembinaan Magang', $division->name],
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

    /** Memindahkan penempatan divisi/fungsi pembimbing (saat rolling pegawai). */
    public function updateDivision(Request $request, MentorProfile $mentor): RedirectResponse
    {
        Gate::authorize('mentors.manage');

        $data = $request->validate([
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
        ]);

        $division = ! empty($data['division_id']) ? Division::findOrFail((int) $data['division_id']) : null;
        $oldDivName = $mentor->division_name;

        $mentor->update([
            'division_id' => $division?->id,
            'bps_division' => $division?->name,
        ]);

        GovernanceAuditor::record(
            action: 'mentor_division_updated',
            target: $mentor->user,
            metadata: [
                'from_division' => $oldDivName,
                'to_division' => $division?->name ?? 'Belum ditetapkan',
                'division_id' => $division?->id,
            ]
        );

        if ($request->input('redirect_to') === 'mentor-detail') {
            return redirect()->route('dashboard.mentors.show', ['mentor' => $mentor, 'section' => 'profile'])
                ->with('status', 'Divisi pembimbing '.$mentor->user->name.' diperbarui menjadi '.($division?->name ?? 'Belum ditetapkan').'.');
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Divisi pembimbing '.$mentor->user->name.' diperbarui menjadi '.($division?->name ?? 'Belum ditetapkan').'.');
    }

    /** Memindahkan penempatan peserta aktif antar pembimbing atau melepas ke pool belum ditempatkan (Kanban DnD & Quick-Move). */
    public function updatePlacement(Request $request, InternProfile $intern): JsonResponse|RedirectResponse
    {
        Gate::authorize('interns.manage');

        if (! $intern->is_current) {
            $msg = 'Peserta berstatus alumni tidak dapat dipindahkan melalui papan pengelompokan aktif.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withErrors(['placement' => $msg]);
        }

        $data = $request->validate([
            'mentor_id' => ['nullable', 'integer', MentorProfile::activeMentorRule()],
        ]);

        $newMentorId = ! empty($data['mentor_id']) ? (int) $data['mentor_id'] : null;
        $previousMentorId = $intern->mentor_id ? (int) $intern->mentor_id : null;
        $intern->loadMissing(['user', 'mentor.user', 'mentor.division']);
        $previousMentorName = $intern->mentor?->user?->name;

        $newMentor = $newMentorId ? MentorProfile::with(['user', 'division'])->findOrFail($newMentorId) : null;

        if ($previousMentorId !== $newMentorId) {
            DB::transaction(function () use ($intern, $newMentor, $previousMentorId, $previousMentorName) {
                $intern->update(['mentor_id' => $newMentor?->id]);

                if ($newMentor) {
                    $action = $previousMentorId ? 'mentor_reassigned' : 'mentor_assigned';
                    $title = $previousMentorId
                        ? ($intern->user?->name ?? 'Peserta').' dipindahkan dari '.$previousMentorName.' ke '.$newMentor->user->name
                        : ($intern->user?->name ?? 'Peserta').' ditempatkan ke pembimbing '.$newMentor->user->name;

                    ActivityLogger::record(
                        category: 'INTERN',
                        action: $action,
                        title: $title,
                        description: 'Divisi '.$newMentor->division_name,
                        internId: $intern->id,
                        mentorId: $newMentor->id,
                        targetTab: 'mentors',
                        targetUrl: route('dashboard.interns.show', $intern),
                    );
                } else {
                    ActivityLogger::record(
                        category: 'INTERN',
                        action: 'mentor_unassigned',
                        title: ($intern->user?->name ?? 'Peserta').' dilepas dari bimbingan '.($previousMentorName ?? 'pembimbing'),
                        internId: $intern->id,
                        mentorId: $previousMentorId,
                        targetTab: 'mentors',
                        targetUrl: route('dashboard.interns.show', $intern),
                    );
                }
            });
        }

        $message = $newMentor
            ? ($intern->user?->name ?? 'Peserta').' ditempatkan ke '.$newMentor->user->name.' ('.$newMentor->division_name.').'
            : ($intern->user?->name ?? 'Peserta').' dikembalikan ke daftar belum memiliki pembimbing.';

        if ($request->expectsJson()) {
            $activeCounts = InternProfile::activeNow()
                ->selectRaw('COALESCE(mentor_id, 0) as mid, COUNT(*) as c')
                ->groupBy('mid')
                ->pluck('c', 'mid')
                ->map(fn ($v) => (int) $v)
                ->all();

            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'intern_id' => $intern->id,
                'previous_mentor_id' => $previousMentorId,
                'new_mentor_id' => $newMentorId,
                'unassigned_count' => $activeCounts[0] ?? 0,
                'mentor_counts' => collect($activeCounts)->except(0)->all(),
            ]);
        }

        if ($request->input('redirect_to') === 'mentor-detail' && $request->filled('redirect_mentor_id')) {
            return redirect()->route('dashboard.mentors.show', ['mentor' => $request->integer('redirect_mentor_id'), 'section' => 'active_interns'])
                ->with('status', $message);
        }

        return redirect()->route('dashboard', ['tab' => 'mentors', 'view' => $request->input('redirect_view', 'grouping')])
            ->with('status', $message);
    }

    public function assignInternsToMentor(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('interns.manage');

        $data = $request->validate([
            'mentor_id' => ['required', 'integer', MentorProfile::activeMentorRule()],
            'intern_ids' => ['required', 'array', 'min:1'],
            'intern_ids.*' => ['required', 'integer', 'exists:intern_profiles,id'],
            'only_unassigned' => ['nullable', 'boolean'],
        ]);

        $onlyUnassigned = (bool) ($data['only_unassigned'] ?? false);
        $mentor = MentorProfile::with(['user', 'division'])->findOrFail($data['mentor_id']);
        $assignedIds = [];
        $skippedIds = [];

        DB::transaction(function () use ($data, $mentor, $onlyUnassigned, &$assignedIds, &$skippedIds) {
            $interns = InternProfile::with('user')
                ->whereIn('id', array_values(array_unique($data['intern_ids'])))
                ->lockForUpdate()
                ->get();

            foreach ($interns as $intern) {
                if (! $intern->is_current) {
                    $skippedIds[] = $intern->id;
                    continue;
                }
                if ($onlyUnassigned && $intern->mentor_id !== null) {
                    $skippedIds[] = $intern->id;
                    continue;
                }
                if ((int) $intern->mentor_id === (int) $mentor->id) {
                    $skippedIds[] = $intern->id;
                    continue;
                }

                $previousMentorId = $intern->mentor_id ? (int) $intern->mentor_id : null;
                $intern->update(['mentor_id' => $mentor->id]);
                $assignedIds[] = $intern->id;

                ActivityLogger::record(
                    category: 'INTERN',
                    action: $previousMentorId ? 'mentor_reassigned' : 'mentor_assigned',
                    title: ($intern->user?->name ?? 'Peserta').' ditempatkan ke pembimbing '.$mentor->user->name,
                    description: 'Divisi '.$mentor->division_name,
                    internId: $intern->id,
                    mentorId: $mentor->id,
                    targetTab: 'mentors',
                    targetUrl: route('dashboard.interns.show', $intern),
                );
            }
        });

        $count = count($assignedIds);
        $skippedCount = count($skippedIds);

        if ($count === 0) {
            $errorMsg = $onlyUnassigned
                ? 'Peserta yang dipilih sudah memiliki pembimbing lain atau tidak lagi berstatus aktif. Muat ulang daftar untuk melihat status terbaru.'
                : 'Tidak ada peserta aktif baru yang berubah penempatannya.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMsg,
                    'assigned_ids' => [],
                    'skipped_ids' => $skippedIds,
                ], 422);
            }

            return back()->withErrors(['assign' => $errorMsg]);
        }

        $message = $count.' peserta magang berhasil dikelompokkan ke bimbingan '.$mentor->user->name.' ('.$mentor->division_name.').';
        if ($skippedCount > 0) {
            $message .= ' '.$skippedCount.' peserta dilewati karena sudah berubah status atau ditempatkan.';
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'message' => $message,
                'mentor_id' => $mentor->id,
                'assigned_ids' => $assignedIds,
                'skipped_ids' => $skippedIds,
                'count' => $count,
            ]);
        }

        if ($request->input('redirect_to') === 'mentor-detail') {
            return redirect()->route('dashboard.mentors.show', ['mentor' => $mentor, 'section' => 'active_interns'])
                ->with('status', $message);
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors'), 'view' => $request->input('redirect_view', 'grouping')])
            ->with('status', $message);
    }

    public function unassignInternFromMentor(Request $request, InternProfile $intern): JsonResponse|RedirectResponse
    {
        $request->merge([
            'mentor_id' => null,
            'redirect_mentor_id' => $request->input('redirect_mentor_id', $intern->mentor_id),
        ]);

        return $this->updatePlacement($request, $intern);
    }

    public function destroyMentor(Request $request, MentorProfile $mentor): RedirectResponse
    {
        Gate::authorize('mentors.manage');

        /** @var User $actor */
        $actor = Auth::user();
        $targetUser = $mentor->user;
        $mentorName = $targetUser->name;

        $auth = Gate::inspect('hardDelete', $targetUser);
        if ($auth->denied()) {
            if ($actor->isAdmin() && ! in_array($targetUser->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
                abort(403, $auth->message());
            }

            return back()->withErrors(['mentor' => $auth->message()]);
        }

        $photoPath = $targetUser->photo_path;

        DB::transaction(function () use ($targetUser) {
            GovernanceAuditor::record(
                action: 'account_deleted',
                target: $targetUser,
                reason: 'Hapus akun pembimbing belum terpakai / salah input',
                metadata: ['role' => $targetUser->role]
            );
            $targetUser->delete();
        });

        if ($photoPath && str_starts_with($photoPath, 'private/photos/') && Storage::disk('local')->exists($photoPath)) {
            Storage::disk('local')->delete($photoPath);
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun pembimbing "'.$mentorName.'" berhasil dihapus permanen.');
    }
}
