<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Division;
use App\Models\MentorProfile;
use App\Models\User;
use App\Services\GovernanceAuditor;
use App\Support\DashboardNavigation;
use App\Support\DashboardWidgetRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
        ];
        if ($user->isIntern() && $user->internProfile) {
            $rules += InternController::biodataRules() + [
                'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            ];
        } elseif ($user->canMentor()) {
            $rules += [
                'position' => ['nullable', 'string', 'max:120'],
                'last_education' => ['nullable', 'string', 'max:150'],
                'expertise_raw' => ['nullable', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules);
        $oldPhoto = ($user->isIntern() && $user->internProfile) ? $user->internProfile->photo_path : $user->photo_path;
        $oldCv = ($user->isIntern() && $user->internProfile) ? $user->internProfile->cv_file_path : null;
        $photo = $request->hasFile('photo_file')
            ? ['photo_path' => $request->file('photo_file')->store('private/photos', 'local')]
            : [];
        $cv = ($user->isIntern() && $user->internProfile && $request->hasFile('cv_file'))
            ? ['cv_file_path' => $request->file('cv_file')->store('private/pdfs', 'local')]
            : [];

        try {
            DB::transaction(function () use ($user, $data, $photo, $cv) {
                if ($user->isIntern() && $user->internProfile) {
                    $user->update(['name' => $data['name']]);
                    $user->internProfile->update(Arr::only($data, InternController::BIODATA_FIELDS) + $photo + $cv);
                } else {
                    $user->update(Arr::only($data, ['name', 'phone']) + $photo);
                    if ($user->canMentor()) {
                        $mentorUpdates = Arr::only($data, ['position', 'last_education']);
                        if (array_key_exists('expertise_raw', $data)) {
                            $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['expertise_raw'] ?? '')))));
                            $mentorUpdates['expertise_tags'] = $tags ?: null;
                        }
                        $user->mentorProfile->update($mentorUpdates);
                    }
                }
            });
        } catch (\Throwable $e) {
            if (isset($photo['photo_path'])) {
                Storage::disk('local')->delete($photo['photo_path']);
            }
            if (isset($cv['cv_file_path'])) {
                Storage::disk('local')->delete($cv['cv_file_path']);
            }
            throw $e;
        }

        if ($photo !== [] && $oldPhoto && str_starts_with($oldPhoto, 'private/photos/') && $oldPhoto !== $photo['photo_path']) {
            Storage::disk('local')->delete($oldPhoto);
        }
        if ($cv !== [] && $oldCv && str_starts_with($oldCv, 'private/pdfs/') && $oldCv !== $cv['cv_file_path']) {
            Storage::disk('local')->delete($oldCv);
        }

        return redirect()->route('dashboard', ['tab' => 'profile'])
            ->with('status', 'Data diri berhasil diperbarui.');
    }

    public function updateCredentials(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (strtolower((string) $value) !== strtolower((string) $user->email)) {
                        $fail('Perubahan email wajib diverifikasi lewat kode OTP di Pengaturan → Keamanan & Sesi.');
                    }
                },
            ],
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', SecurityController::strongPasswordRule(), 'confirmed', 'different:current_password'],
        ]);

        $user->update([
            'password' => $data['new_password'],
            'must_change_password' => false,
        ]);

        $request->session()->regenerate();
        $user->revokeSessions($request->session()->getId(), rotateRememberToken: true, request: $request);

        if ($user->needsOnboarding()) {
            return redirect()->route('dashboard', ['tab' => 'overview'])
                ->with('status', 'Kata sandi akun berhasil diperbarui.');
        }

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', 'Kata sandi akun berhasil diperbarui.');
    }

    public function updateOfficeQuota(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $data = $request->validate([
            'office_quota' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        AppSetting::setOfficeQuota((int) $data['office_quota']);

        $redirectTab = $request->input('redirect_tab', 'settings');
        $redirectParams = ['tab' => $redirectTab];
        if ($redirectTab === 'settings') {
            $redirectParams['section'] = $request->input('redirect_section', 'office');
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Kuota kantor BPS diperbarui menjadi '.$data['office_quota'].' kursi.');
    }

    public function updateOfficePolicies(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $currentPolicies = AppSetting::internshipPolicies();

        $data = $request->validate([
            'evaluation_open_days' => ['required', 'integer', 'min:1', 'max:30'],
            'evaluation_min_tail_days' => ['required', 'integer', 'min:1', 'max:28'],
            'ending_soon_days' => ['required', 'integer', 'min:1', 'max:60'],
            'workday_start' => ['required', 'date_format:H:i'],
            'workday_end' => ['required', 'date_format:H:i', 'after:workday_start'],
            'logbook_open_time' => ['nullable', 'date_format:H:i'],
            'logbook_close_time' => ['nullable', 'date_format:H:i', 'after:logbook_open_time'],
            'logbook_grace_days' => ['nullable', 'integer', 'min:0', 'max:30'],
        ], [
            'workday_end.after' => 'Jam pulang standar harus lebih akhir daripada jam masuk standar.',
            'logbook_close_time.after' => 'Jam tutup pengisian logbook harus lebih akhir daripada jam buka.',
        ]);

        $openTime = $data['logbook_open_time'] ?? $currentPolicies['logbook_open_time'];
        $closeTime = $data['logbook_close_time'] ?? $currentPolicies['logbook_close_time'];
        $graceDays = array_key_exists('logbook_grace_days', $data) && $data['logbook_grace_days'] !== null
            ? (int) $data['logbook_grace_days']
            : $currentPolicies['logbook_grace_days'];

        AppSetting::setMany([
            'evaluation_open_days' => (int) $data['evaluation_open_days'],
            'evaluation_min_tail_days' => (int) $data['evaluation_min_tail_days'],
            'ending_soon_days' => (int) $data['ending_soon_days'],
            'workday_start' => $data['workday_start'],
            'workday_end' => $data['workday_end'],
            'logbook_open_time' => $openTime,
            'logbook_close_time' => $closeTime,
            'logbook_grace_days' => $graceDays,
        ]);

        GovernanceAuditor::record(
            action: 'office_policy_updated',
            reason: 'Evaluasi H-'.$data['evaluation_open_days'].', sisa hari < '.$data['evaluation_min_tail_days'].'h, pengingat selesai H-'.$data['ending_soon_days'].', jam kerja '.$data['workday_start'].'–'.$data['workday_end'].', jendela logbook '.$openTime.'–'.$closeTime.' (toleransi H+'.$graceDays.')',
            metadata: [
                'target_name' => 'Kebijakan Magang & Evaluasi',
                'policies' => array_merge($data, [
                    'logbook_open_time' => $openTime,
                    'logbook_close_time' => $closeTime,
                    'logbook_grace_days' => $graceDays,
                ]),
            ]
        );

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'policy'])
            ->with('status', 'Kebijakan magang, evaluasi, dan logbook harian berhasil diperbarui.');
    }

    public function updatePdfIdentity(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage-policy');

        $data = $request->validate([
            'office_name' => ['required', 'string', 'min:3', 'max:140'],
            'office_subtitle' => ['required', 'string', 'min:3', 'max:180'],
            'office_address' => ['nullable', 'string', 'max:255'],
            'pdf_city' => ['required', 'string', 'min:2', 'max:80'],
            'pdf_footer_note' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        AppSetting::setMany([
            'office_name' => trim($data['office_name']),
            'office_subtitle' => trim($data['office_subtitle']),
            'office_address' => trim((string) ($data['office_address'] ?? '')),
            'pdf_city' => trim($data['pdf_city']),
            'pdf_footer_note' => trim($data['pdf_footer_note']),
        ]);

        GovernanceAuditor::record(
            action: 'pdf_identity_updated',
            reason: 'Kop PDF: '.trim($data['office_name']).' ('.trim($data['pdf_city']).')',
            metadata: [
                'target_name' => 'Identitas & Kop PDF',
            ]
        );

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'pdf'])
            ->with('status', 'Identitas instansi dan format kop dokumen PDF berhasil diperbarui.');
    }

    public function updateSettings(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $showProjects = true;
        $allowedLandingTabs = array_values(array_diff(
            DashboardNavigation::allowedTabsFor($user->role, $showProjects),
            ['profile', 'settings']
        ));

        $allowedWidgetKeys = DashboardWidgetRegistry::allowedKeysForRole($user->role);

        $data = $request->validate([
            'theme' => ['sometimes', 'required', 'in:light,dark,system'],
            'font_scale' => ['sometimes', 'required', Rule::in(User::FONT_SCALES)],
            'font_preset' => ['sometimes', 'required', Rule::in(array_keys(User::FONT_PRESETS))],
            'density' => ['sometimes', 'required', 'in:comfortable,compact'],
            'reduced_motion' => ['sometimes', 'boolean'],
            'default_tab' => ['sometimes', 'required', Rule::in($allowedLandingTabs)],
            'default_per_page' => ['sometimes', 'required', 'integer', Rule::in(DashboardController::DEFAULT_PER_PAGE_OPTIONS)],
            'default_view' => ['sometimes', 'required', 'in:list,grid'],
            'sidebar_collapsed' => ['sometimes', 'boolean'],
            'activity_default_view' => ['sometimes', 'required', 'in:auto,todos,history'],
            'activity_auto_read' => ['sometimes', 'boolean'],
            'widget_preset' => ['sometimes', 'required', 'in:minimal,balanced,executive'],
            'widgets' => [
                'sometimes',
                'array',
                function (string $attribute, mixed $value, \Closure $fail) use ($allowedWidgetKeys): void {
                    if (! is_array($value)) {
                        return;
                    }
                    foreach (array_keys($value) as $widgetKey) {
                        if (! is_string($widgetKey) || ! in_array($widgetKey, $allowedWidgetKeys, true)) {
                            $fail('Widget "'.$widgetKey.'" tidak tersedia untuk peran akun Anda.');

                            return;
                        }
                    }
                },
            ],
            'widgets.*' => ['boolean'],
            'reset_preferences' => ['sometimes', 'boolean'],
            'section' => ['sometimes', 'nullable', 'in:appearance,workspace,analytics,security,office,policy,pdf,academic'],
        ]);

        $updates = [];

        if ($request->boolean('reset_preferences')) {
            $updates['theme'] = 'light';
            $updates['font_scale'] = 'normal';
            $updates['preferences'] = User::DEFAULT_PREFERENCES;
        } else {
            if (array_key_exists('theme', $data)) {
                $updates['theme'] = $data['theme'];
            }
            if (array_key_exists('font_scale', $data)) {
                $updates['font_scale'] = $data['font_scale'];
            }

            $prefKeys = [
                'font_preset',
                'density',
                'reduced_motion',
                'default_tab',
                'default_per_page',
                'default_view',
                'sidebar_collapsed',
                'activity_default_view',
                'activity_auto_read',
            ];
            $prefChanges = [];
            foreach ($prefKeys as $key) {
                if (array_key_exists($key, $data)) {
                    $prefChanges[$key] = in_array($key, ['reduced_motion', 'sidebar_collapsed', 'activity_auto_read'], true)
                        ? (bool) $data[$key]
                        : ($key === 'default_per_page' ? (int) $data[$key] : $data[$key]);
                }
            }

            if (array_key_exists('widget_preset', $data) || array_key_exists('widgets', $data)) {
                $resolvedWidgets = array_key_exists('widget_preset', $data)
                    ? DashboardWidgetRegistry::presetValuesForRole($user->role, (string) $data['widget_preset'])
                    : $user->widgetPreferences();

                if (array_key_exists('widgets', $data) && is_array($data['widgets'])) {
                    foreach ($data['widgets'] as $wKey => $wVal) {
                        $resolvedWidgets[$wKey] = (bool) $wVal;
                    }
                }

                $prefChanges['widgets'] = DashboardWidgetRegistry::toSparseOverrides($user->role, $resolvedWidgets);
            }

            if ($prefChanges !== []) {
                $updates['preferences'] = array_merge($user->preferencesMap(), $prefChanges);
            }
        }

        if ($updates !== []) {
            $user->update($updates);
            $user->refresh();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'theme' => $user->theme,
                'font_scale' => $user->font_scale,
                'preferences' => $user->preferencesMap(),
                'widgets' => $user->widgetPreferences(),
                'widget_preset' => $user->activeWidgetPreset(),
            ]);
        }

        $redirectParams = ['tab' => 'settings'];
        if (! empty($data['section']) && in_array($data['section'], ['appearance', 'workspace', 'analytics', 'security', 'office'], true)) {
            $redirectParams['section'] = $data['section'];
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', $request->boolean('reset_preferences')
                ? 'Seluruh preferensi antarmuka dan ruang kerja dikembalikan ke bawaan.'
                : 'Pengaturan tampilan dan ruang kerja disimpan untuk akun Anda.');
    }

    public function revokeOtherSessionsAction(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $revoked = $user->revokeSessions($request->session()->getId(), rotateRememberToken: true, request: $request);

        $message = $revoked > 0
            ? $revoked.' sesi pada perangkat lain berhasil diakhiri.'
            : 'Tidak ada sesi aktif lain selain perangkat ini.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'revoked' => $revoked,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', $message);
    }

    public function revokeSingleSession(Request $request, string $sessionId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $currentId = $request->session()->getId();

        if ($sessionId === $currentId) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Gunakan tombol Keluar untuk mengakhiri sesi perangkat saat ini.'], 422);
            }

            return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
                ->withErrors(['session' => 'Gunakan tombol Keluar untuk mengakhiri sesi perangkat saat ini.']);
        }

        $deleted = 0;
        if (config('session.driver') === 'database') {
            $deleted = DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', $sessionId)
                ->delete();
        }

        $message = $deleted > 0
            ? 'Sesi perangkat tersebut berhasil diakhiri.'
            : 'Sesi sudah berakhir sebelumnya.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'revoked' => $deleted,
                'message' => $message,
            ]);
        }

        return redirect()->route('dashboard', ['tab' => 'settings', 'section' => 'security'])
            ->with('status', $message);
    }

    /** Pembuatan akun struktural / pengelola (KEPALA_BPS, ADMIN, SUPER_ADMIN) — khusus SUPER_ADMIN. */
    public function storeStaffAccount(Request $request): RedirectResponse
    {
        Gate::authorize('users.manage-leadership');

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', Rule::in(User::LEADERSHIP_ROLES)],
            'is_mentor_active' => ['nullable', 'boolean'],
            'division_id' => ['nullable', 'integer', Rule::exists('divisions', 'id')->where('is_active', true)],
        ]);

        $dualHat = $data['role'] !== User::ROLE_KEPALA_BPS && (bool) ($data['is_mentor_active'] ?? false);
        $defaultPassword = User::DEFAULT_PASSWORD;
        $division = ! empty($data['division_id']) ? Division::find((int) $data['division_id']) : null;

        /** @var User $created */
        $created = DB::transaction(function () use ($data, $dualHat, $defaultPassword, $division): User {
            $newUser = User::create([
                'name' => trim($data['name']),
                'email' => $data['email'],
                'password' => $defaultPassword,
                'role' => $data['role'],
                'is_active' => true,
                'is_mentor_active' => $dualHat,
                'must_change_password' => true,
            ]);

            if ($dualHat) {
                MentorProfile::create([
                    'user_id' => $newUser->id,
                    'division_id' => $division?->id,
                    'bps_division' => $division?->name,
                ]);
            }

            return $newUser;
        });

        GovernanceAuditor::record(
            action: 'account_created',
            target: $created,
            metadata: [
                'role' => $created->role,
                'is_mentor_active' => $created->is_mentor_active,
                'division_id' => $division?->id,
            ]
        );

        return redirect()->route('dashboard', ['tab' => 'users'])
            ->with('status', 'Akun '.$created->shortRoleLabel().' "'.$created->name.'" berhasil dibuat. Pengguna wajib mengganti sandi saat masuk pertama.')
            ->with('credential', ['name' => $created->name, 'email' => $created->email, 'password' => $defaultPassword]);
    }

    /** Manajemen pengguna: ubah peran, toggle dual-hat pembimbing, aktif/nonaktif, reset sandi, hapus akun kosong. */
    public function updateAccount(Request $request, User $account): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        Gate::authorize('users.manage-operational');

        $data = $request->validate([
            'action' => ['required', 'in:change_role,promote,demote,toggle_mentor,activate,deactivate,reset_password,delete'],
            'role' => ['nullable', Rule::in(User::STAFF_ROLES)],
            'deactivation_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $back = redirect()->route('dashboard', ['tab' => 'users']);
        $action = $data['action'];

        // Alias kompatibilitas untuk aksi promote/demote lama
        if ($action === 'promote') {
            $action = 'change_role';
            $data['role'] = $data['role'] ?? User::ROLE_SUPER_ADMIN;
        } elseif ($action === 'demote') {
            $action = 'change_role';
            $data['role'] = $data['role'] ?? User::ROLE_MENTOR;
        }

        switch ($action) {
            case 'change_role':
                $newRole = (string) ($data['role'] ?? '');
                $auth = Gate::inspect('changeRole', [$account, $newRole]);
                if ($auth->denied()) {
                    if (! $user->isSuperAdmin()) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $oldRole = $account->role;
                $guardError = DB::transaction(function () use ($account, $oldRole, $newRole): ?string {
                    if ($account->isSuperAdmin() && $newRole !== User::ROLE_SUPER_ADMIN && $this->isLockedLastActiveSuperAdmin($account)) {
                        return 'Super Admin aktif terakhir tidak dapat diturunkan perannya. Angkat Super Admin pengganti terlebih dahulu.';
                    }

                    $updates = ['role' => $newRole];
                    if ($newRole === User::ROLE_MENTOR) {
                        $updates['is_mentor_active'] = true;
                        $account->mentorProfile()->firstOrCreate(['user_id' => $account->id]);
                    } elseif ($newRole === User::ROLE_KEPALA_BPS) {
                        $updates['is_mentor_active'] = false;
                    }
                    $account->update($updates);

                    GovernanceAuditor::record(
                        action: 'role_changed',
                        target: $account->fresh(),
                        metadata: ['from_role' => $oldRole, 'to_role' => $newRole]
                    );

                    return null;
                });

                if ($guardError !== null) {
                    return $back->withErrors(['account' => $guardError]);
                }

                $message = 'Peran '.$account->name.' diperbarui menjadi '.(User::ROLE_LABELS[$newRole] ?? $newRole).'.';
                break;

            case 'toggle_mentor':
                $auth = Gate::inspect('toggleMentor', $account);
                if ($auth->denied()) {
                    if (! $user->isSuperAdmin()) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $nextMentorState = ! (bool) $account->is_mentor_active;
                DB::transaction(function () use ($account, $nextMentorState) {
                    $account->update(['is_mentor_active' => $nextMentorState]);
                    if ($nextMentorState) {
                        $account->mentorProfile()->firstOrCreate(['user_id' => $account->id]);
                    }

                    GovernanceAuditor::record(
                        action: 'dual_hat_toggled',
                        target: $account->fresh(),
                        metadata: ['is_mentor_active' => $nextMentorState]
                    );
                });

                $message = $nextMentorState
                    ? $account->name.' kini aktif merangkap sebagai Pembimbing.'
                    : 'Status rangkap Pembimbing untuk '.$account->name.' dinonaktifkan.';
                break;

            case 'reset_password':
                $auth = Gate::inspect('manageTarget', $account);
                if ($auth->denied()) {
                    if (! $user->is($account)) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $defaultPassword = User::DEFAULT_PASSWORD;
                $account->update(['password' => $defaultPassword, 'must_change_password' => true]);
                $account->revokeSessions();
                GovernanceAuditor::record(action: 'password_reset', target: $account);
                $message = 'Kata sandi '.$account->name.' direset ke sandi default dan wajib diganti saat masuk berikutnya.';
                $back->with('credential', ['name' => $account->name, 'email' => $account->email, 'password' => $defaultPassword]);
                break;

            case 'deactivate':
                $auth = Gate::inspect('deactivate', $account);
                if ($auth->denied()) {
                    if ($user->isAdmin() && ! in_array($account->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $reason = trim((string) ($data['deactivation_reason'] ?? '')) ?: 'Dinonaktifkan oleh '.$user->shortRoleLabel();
                $guardError = DB::transaction(function () use ($account, $user, $reason): ?string {
                    if ($account->isSuperAdmin() && $this->isLockedLastActiveSuperAdmin($account)) {
                        return 'Super Admin aktif terakhir tidak dapat dinonaktifkan. Daftarkan atau angkat Super Admin pengganti terlebih dahulu.';
                    }

                    $account->update([
                        'is_active' => false,
                        'deactivated_at' => now(),
                        'deactivated_by' => $user->id,
                        'deactivation_reason' => $reason,
                    ]);
                    $account->revokeSessions();
                    GovernanceAuditor::record(
                        action: 'account_deactivated',
                        target: $account,
                        reason: $reason,
                        metadata: ['role' => $account->role]
                    );

                    return null;
                });

                if ($guardError !== null) {
                    return $back->withErrors(['account' => $guardError]);
                }

                $message = 'Akun '.$account->name.' dinonaktifkan ('.$reason.') dan seluruh sesinya diputus.';
                break;

            case 'activate':
                $auth = Gate::inspect('manageTarget', $account);
                if ($auth->denied()) {
                    if ($user->isAdmin() && ! in_array($account->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $account->update([
                    'is_active' => true,
                    'deactivated_at' => null,
                    'deactivated_by' => null,
                    'deactivation_reason' => null,
                ]);
                GovernanceAuditor::record(action: 'account_reactivated', target: $account);
                $message = 'Akun '.$account->name.' diaktifkan kembali.';
                break;

            case 'delete':
                $auth = Gate::inspect('hardDelete', $account);
                if ($auth->denied()) {
                    if ($user->isAdmin() && ! in_array($account->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
                        abort(403, $auth->message());
                    }

                    return $back->withErrors(['account' => $auth->message()]);
                }

                $deletedName = $account->name;
                $photoPaths = array_filter([
                    $account->photo_path,
                    $account->internProfile?->photo_path,
                ]);
                $cvPath = $account->internProfile?->cv_file_path;
                $deleteReason = trim((string) ($data['deactivation_reason'] ?? '')) ?: 'Hapus akun belum terpakai / salah input';

                $guardError = DB::transaction(function () use ($account, $deleteReason): ?string {
                    if ($account->isSuperAdmin() && $this->isLockedLastActiveSuperAdmin($account)) {
                        return 'Super Admin aktif terakhir tidak dapat dihapus.';
                    }

                    // Catat snapshot sebelum hapus permanen dalam transaksi yang sama agar tidak ada audit palsu bila delete gagal
                    GovernanceAuditor::record(
                        action: 'account_deleted',
                        target: $account,
                        reason: $deleteReason,
                        metadata: ['role' => $account->role]
                    );

                    $account->delete();

                    return null;
                });

                if ($guardError !== null) {
                    return $back->withErrors(['account' => $guardError]);
                }

                foreach ($photoPaths as $p) {
                    if (str_starts_with($p, 'private/photos/') && Storage::disk('local')->exists($p)) {
                        Storage::disk('local')->delete($p);
                    }
                }
                if ($cvPath && str_starts_with($cvPath, 'private/pdfs/') && Storage::disk('local')->exists($cvPath)) {
                    Storage::disk('local')->delete($cvPath);
                }

                $message = 'Akun "'.$deletedName.'" berhasil dihapus permanen dan dicatat di Audit Tata Kelola.';
                break;
        }

        Log::info('prisma.account.updated', [
            'actor_id' => $user->id,
            'target_id' => $account->id,
            'action' => $action,
        ]);

        return $back->with('status', $message);
    }

    /** Kunci baris Super Admin aktif di dalam transaksi untuk mencegah race condition rotasi simultan. */
    private function isLockedLastActiveSuperAdmin(User $account): bool
    {
        return User::where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->lockForUpdate()
            ->whereKeyNot($account->id)
            ->doesntExist();
    }
}
