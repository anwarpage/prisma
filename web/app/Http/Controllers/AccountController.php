<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Institution;
use App\Models\Major;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function storeMasterEntity(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isMentor(), 403);

        if ($request->input('entity_type') === 'institution') {
            $data = $request->validate([
                'canonical_name' => ['required', 'string', 'max:200', 'unique:institutions,canonical_name'],
                'type' => ['required', 'in:UNIVERSITAS,POLITEKNIK,SMK,SEKOLAH_TINGGI'],
                'aliases_raw' => ['nullable', 'string', 'max:255'],
            ]);
            Institution::create([
                'canonical_name' => $data['canonical_name'],
                'type' => $data['type'],
                'aliases' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['aliases_raw'] ?? ''))))),
            ]);

            return redirect()->route('dashboard', ['tab' => 'institutions'])
                ->with('status', 'Master Institusi "' . $data['canonical_name'] . '" berhasil ditambahkan ke database.');
        }

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'max:200', 'unique:majors,canonical_name'],
            'category' => ['required', 'in:IT,STATISTIKA,EKONOMI,SOSIAL,ADMINISTRASI,LAINNYA'],
            'aliases_raw' => ['nullable', 'string', 'max:255'],
        ]);
        Major::create([
            'canonical_name' => $data['canonical_name'],
            'category' => $data['category'],
            'aliases' => array_values(array_filter(array_map('trim', explode(',', (string) ($data['aliases_raw'] ?? ''))))),
        ]);

        return redirect()->route('dashboard', ['tab' => 'institutions'])
            ->with('status', 'Master Jurusan "' . $data['canonical_name'] . '" berhasil ditambahkan ke database.');
    }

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
            $rules += InternController::biodataRules();
        } elseif ($user->mentorProfile) {
            $rules += [
                'position' => ['nullable', 'string', 'max:120'],
                'last_education' => ['nullable', 'string', 'max:150'],
                'expertise_raw' => ['nullable', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules);
        $oldPhoto = ($user->isIntern() && $user->internProfile) ? $user->internProfile->photo_path : $user->photo_path;
        $photo = $request->hasFile('photo_file')
            ? ['photo_path' => $request->file('photo_file')->store('private/photos', 'local')]
            : [];

        DB::transaction(function () use ($user, $data, $photo) {
            if ($user->isIntern() && $user->internProfile) {
                $user->update(['name' => $data['name']]);
                $user->internProfile->update(Arr::only($data, InternController::BIODATA_FIELDS) + $photo);
            } else {
                $user->update(Arr::only($data, ['name', 'phone']) + $photo);
                if ($user->mentorProfile) {
                    $mentorUpdates = Arr::only($data, ['position', 'last_education']);
                    if (array_key_exists('expertise_raw', $data)) {
                        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['expertise_raw'] ?? '')))));
                        $mentorUpdates['expertise_tags'] = $tags ?: null;
                    }
                    $user->mentorProfile->update($mentorUpdates);
                }
            }
        });

        if ($photo !== [] && $oldPhoto && str_starts_with($oldPhoto, 'private/photos/') && $oldPhoto !== $photo['photo_path']) {
            Storage::disk('local')->delete($oldPhoto);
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'new_password' => [$user->must_change_password ? 'required' : 'nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $updates = ['email' => $data['email']];
        if (! empty($data['new_password'])) {
            $updates['password'] = $data['new_password'];
            $updates['must_change_password'] = false;
        }
        $user->update($updates);

        if (! empty($data['new_password'])) {
            $request->session()->regenerate();
            $this->revokeOtherSessions($user->id, $request->session()->getId());
        }

        $nextTab = $user->needsOnboarding() ? 'overview' : 'profile';

        return redirect()->route('dashboard', ['tab' => $nextTab])
            ->with('status', 'Email dan kata sandi akun berhasil diperbarui.');
    }

    public function updateOfficeQuota(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'office_quota' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        AppSetting::setOfficeQuota((int) $data['office_quota']);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'overview')])
            ->with('status', 'Kuota kantor BPS diperbarui menjadi ' . $data['office_quota'] . ' kursi.');
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'theme' => ['required', 'in:light,dark,system'],
            'font_scale' => ['required', 'in:normal,large,xlarge'],
        ]);

        Auth::user()->update($data);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok', 'theme' => $data['theme'], 'font_scale' => $data['font_scale']]);
        }

        return redirect()->route('dashboard', ['tab' => 'settings'])
            ->with('status', 'Pengaturan tampilan disimpan untuk akun Anda.');
    }

    /** Manajemen pengguna oleh Super Admin: ubah peran, aktif/nonaktif, reset kata sandi. */
    public function updateAccount(Request $request, User $account): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $data = $request->validate([
            'action' => ['required', 'in:promote,demote,activate,deactivate,reset_password'],
        ]);

        $back = redirect()->route('dashboard', ['tab' => 'users']);
        if ($account->is($user)) {
            return $back->withErrors(['account' => 'Anda tidak dapat mengubah peran atau status akun Anda sendiri. Gunakan menu Akun Saya untuk mengganti kata sandi.']);
        }

        switch ($data['action']) {
            case 'promote':
            case 'demote':
                if (! $account->mentorProfile || $account->isIntern()) {
                    return $back->withErrors(['account' => 'Hanya akun pembimbing BPS yang dapat dijadikan Super Admin atau dikembalikan menjadi pembimbing.']);
                }
                if ($data['action'] === 'promote' && $account->mentorProfile->interns()->activeNow()->exists()) {
                    return $back->withErrors(['account' => 'Pindahkan dulu peserta bimbingan aktif milik ' . $account->name . ' ke pembimbing lain sebelum menjadikannya Super Admin.']);
                }
                $account->update(['role' => $data['action'] === 'promote' ? 'SUPER_ADMIN' : 'MENTOR']);
                $message = $data['action'] === 'promote'
                    ? $account->name . ' sekarang menjadi Super Admin.'
                    : $account->name . ' dikembalikan menjadi Pembimbing.';
                break;

            case 'reset_password':
                $defaultPassword = User::DEFAULT_PASSWORD;
                $account->update(['password' => $defaultPassword, 'must_change_password' => true]);
                $this->revokeOtherSessions($account->id);
                $message = 'Kata sandi ' . $account->name . ' direset ke sandi default dan wajib diganti saat masuk berikutnya.';
                $back->with('credential', ['name' => $account->name, 'email' => $account->email, 'password' => $defaultPassword]);
                break;

            default:
                $activate = $data['action'] === 'activate';
                $account->update(['is_active' => $activate]);
                if (! $activate) {
                    $this->revokeOtherSessions($account->id);
                }
                $message = 'Akun ' . $account->name . ($activate ? ' diaktifkan kembali.' : ' dinonaktifkan dan tidak dapat masuk.');
        }

        Log::info('prisma.account.updated', [
            'actor_id' => $user->id,
            'target_id' => $account->id,
            'action' => $data['action'],
        ]);

        return $back->with('status', $message);
    }

    private function revokeOtherSessions(int $userId, ?string $exceptSessionId = null): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }
        DB::table('sessions')
            ->where('user_id', $userId)
            ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
            ->delete();
    }
}
