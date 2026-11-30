<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InternController extends Controller
{
    public const BIODATA_FIELDS = [
        'phone', 'gender', 'birth_place', 'birth_date', 'semester',
        'address', 'emergency_contact_name', 'emergency_contact_phone',
        'supervisor_name', 'supervisor_contact',
    ];

    public static function biodataRules(bool $requiredCore = false): array
    {
        $req = $requiredCore ? 'required' : 'nullable';

        return [
            'phone' => [$req, 'string', 'max:32'],
            'gender' => [$req, 'in:L,P'],
            'birth_place' => [$req, 'string', 'max:100'],
            'birth_date' => [$req, 'date', 'before:today'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'address' => [$req, 'string', 'max:255'],
            'emergency_contact_name' => [$req, 'string', 'max:120'],
            'emergency_contact_phone' => [$req, 'string', 'max:32'],
            'supervisor_name' => ['nullable', 'string', 'max:120'],
            'supervisor_contact' => ['nullable', 'string', 'max:120'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
        ];
    }

    public function storeIntern(Request $request): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $defaultPassword = User::DEFAULT_PASSWORD;
        DB::transaction(function () use ($data, $defaultPassword) {
            $internUser = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $defaultPassword,
                'role' => 'INTERN',
                'is_active' => true,
                'must_change_password' => true,
            ]);
            InternProfile::create([
                'user_id' => $internUser->id,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'duration_days' => self::durationDays($data['start_date'], $data['end_date']),
                'status' => 'PENDING',
            ]);
        });

        return redirect()->route('dashboard', ['tab' => 'interns'])
            ->with('status', 'Akun peserta "' . $data['name'] . '" dibuat dengan sandi default. Peserta wajib mengganti sandi dan melengkapi datanya saat pertama masuk.')
            ->with('credential', ['name' => $data['name'], 'email' => $data['email'], 'password' => $defaultPassword]);
    }

    /** Peserta melengkapi biodata wajib, data akademik, CV, dan surat pengajuan. */
    public function submitOnboarding(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $intern = $user->isIntern() ? $user->internProfile : null;
        abort_unless($intern, 403);
        abort_unless($intern->status === 'PENDING', 403, 'Data pendaftaran sudah diverifikasi admin dan tidak bisa diubah lagi.');

        $needsLetter = $intern->letters()->doesntExist();
        $needsDates = ! $intern->start_date || ! $intern->end_date;

        $data = $request->validate(self::biodataRules(requiredCore: true) + [
            'nim_nisn' => ['required', 'string', 'max:32'],
            'institution_name' => ['required', 'string', 'max:255'],
            'major_name' => ['required', 'string', 'max:255'],
            'admission_track' => ['required', 'in:KAMPUS_MANDIRI,MAGANGHUB_KEMNAKER'],
            'start_date' => [$needsDates ? 'required' : 'nullable', 'date'],
            'end_date' => [$needsDates ? 'required' : 'nullable', 'date', 'after:start_date'],
            'cv_file' => [$intern->cv_file_path ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:5120'],
            'letter_number' => [$needsLetter ? 'required' : 'nullable', 'string', 'max:120'],
            'letter_date' => [$needsLetter ? 'required' : 'nullable', 'date'],
            'letter_file' => [$needsLetter ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        DB::transaction(function () use ($request, $intern, $data, $needsDates) {
            $institutionId = $this->masterId(Institution::class, $data['institution_name'], fn (string $n) => ['type' => match (true) {
                (bool) preg_match('/^(politeknik|poltek)/i', $n) => 'POLITEKNIK',
                (bool) preg_match('/^(smk|sma|man|ma|madrasah)\b/i', $n) => 'SMK',
                (bool) preg_match('/^(sekolah tinggi|akademi|institut|stmik|stie|stikes|stai|stain|stt|stik|stkip)\b/i', $n) => 'SEKOLAH_TINGGI',
                default => 'UNIVERSITAS',
            }]);
            $majorId = $this->masterId(Major::class, $data['major_name'], fn () => ['category' => 'LAINNYA']);

            $updates = Arr::only($data, [...self::BIODATA_FIELDS, 'nim_nisn', 'admission_track']) + [
                'institution_id' => $institutionId,
                'major_id' => $majorId,
                'has_project' => $data['admission_track'] !== 'MAGANGHUB_KEMNAKER',
                'submitted_at' => now(),
            ];

            // Jika Super Admin sudah menetapkan periode saat membuat akun, pertahankan periode tersebut
            if ($needsDates && ! empty($data['start_date']) && ! empty($data['end_date'])) {
                $updates['start_date'] = $data['start_date'];
                $updates['end_date'] = $data['end_date'];
                $updates['duration_days'] = self::durationDays($data['start_date'], $data['end_date']);
            }
            if ($request->hasFile('photo_file')) {
                $updates['photo_path'] = $request->file('photo_file')->store('private/photos', 'local');
            }
            if ($request->hasFile('cv_file')) {
                $updates['cv_file_path'] = $request->file('cv_file')->store('private/pdfs', 'local');
            }

            $intern->update($updates);

            if ($request->hasFile('letter_file')) {
                ArchiveController::archiveLetter($request->file('letter_file'), [
                    'letter_number' => $data['letter_number'],
                    'type' => 'PENGAJUAN',
                    'institution_id' => $institutionId,
                    'letter_date' => $data['letter_date'],
                ], [$intern->id]);
            }
        });

        return redirect()->route('dashboard', ['tab' => 'overview'])
            ->with('status', 'Data pendaftaran terkirim. Kepala BPS / Bagian Umum akan memverifikasi dan menetapkan pembimbing Anda.');
    }

    /** Super Admin menetapkan periode final dan pembimbing; peserta resmi aktif. */
    public function verifyIntern(Request $request, InternProfile $intern): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);
        abort_unless($intern->status === 'PENDING', 422, 'Hanya peserta berstatus menunggu yang dapat diverifikasi.');

        $data = $request->validate([
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'mentor_id' => ['required', 'exists:mentor_profiles,id'],
        ]);

        $back = redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')]);
        if (! $intern->nim_nisn || ! $intern->institution_id) {
            return $back->withErrors(['verify' => $intern->user->name . ' belum melengkapi data pendaftarannya.']);
        }

        $error = DB::transaction(function () use ($data, $intern) {
            $mentor = MentorProfile::with('user')->whereKey($data['mentor_id'])->lockForUpdate()->firstOrFail();
            if ($err = $mentor->quotaError(1, $data['start_date'], $data['end_date'], $intern->id)) {
                return $err;
            }
            $intern->update($data + [
                'status' => 'ACTIVE',
                'duration_days' => self::durationDays($data['start_date'], $data['end_date']),
            ]);

            return null;
        });

        if ($error) {
            return $back->withErrors(['verify' => $error]);
        }

        $intern->refresh();

        return $back->with('status', $intern->user->name . ' diverifikasi dan aktif magang ' . $intern->start_date->format('d M Y') . ' – ' . $intern->end_date->format('d M Y') . ' bersama ' . $intern->mentor->user->name . '.');
    }

    public function updateInternStatus(Request $request, InternProfile $intern): RedirectResponse
    {
        abort_unless(Auth::user()->isSuperAdmin(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:PENDING,ACTIVE,COMPLETED,CANCELLED'],
            'mentor_id' => ['nullable', 'exists:mentor_profiles,id'],
        ]);

        if ($data['status'] === 'ACTIVE' && ! $intern->start_date) {
            return back()->withErrors(['status' => 'Gunakan tombol Verifikasi agar periode magang ditetapkan dulu.']);
        }

        $error = DB::transaction(function () use ($request, $data, $intern) {
            $updates = ['status' => $data['status']];
            if ($request->has('mentor_id')) {
                $updates['mentor_id'] = $data['mentor_id'] ?: null;
                if ($updates['mentor_id'] && $updates['mentor_id'] !== $intern->mentor_id && in_array($data['status'], ['PENDING', 'ACTIVE'], true)) {
                    $mentor = MentorProfile::with('user')->whereKey($updates['mentor_id'])->lockForUpdate()->firstOrFail();
                    if ($err = $mentor->quotaError(1, $intern->start_date?->toDateString(), $intern->end_date?->toDateString(), $intern->id)) {
                        return $err;
                    }
                }
            }
            $intern->update($updates);

            return null;
        });

        if ($error) {
            return back()->withErrors(['mentor' => $error]);
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Data penempatan peserta ' . $intern->user->name . ' berhasil diperbarui.');
    }

    public function updateInternMetadata(Request $request, InternProfile $intern): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($this->supervises($user, $intern) || ($user->isIntern() && $user->internProfile?->id === $intern->id), 403);

        $data = $request->validate(self::biodataRules() + [
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        // Hanya perbarui field yang benar-benar dikirim agar PATCH parsial tidak menimpa kolom lain menjadi null
        $updates = Arr::only($data, self::BIODATA_FIELDS);
        if ($request->hasFile('photo_file')) {
            $updates['photo_path'] = $request->file('photo_file')->store('private/photos', 'local');
        }
        if ($request->hasFile('cv_file')) {
            $updates['cv_file_path'] = $request->file('cv_file')->store('private/pdfs', 'local');
        }

        $intern->update($updates);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Biodata & metadata peserta "' . $intern->user->name . '" berhasil diperbarui.');
    }

    public function updateProject(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isIntern() && $user->internProfile, 403, 'Proyek akhir diisi oleh peserta. Pembimbing cukup menyetujuinya.');
        $intern = $user->internProfile;
        abort_unless($intern->has_project, 403, 'Peserta ini tidak memiliki proyek akhir.');
        abort_unless($intern->status === 'ACTIVE' && ! $intern->is_locked, 403, 'Proyek akhir hanya bisa diisi selama magang aktif.');

        $data = $request->validate([
            'project_title' => ['required', 'string', 'max:255'],
            'project_description' => ['required', 'string', 'max:1500'],
            'project_url_or_file' => ['nullable', 'url:http,https', 'max:255'],
        ]);

        // Perubahan isi membatalkan persetujuan lama, supaya yang disetujui selalu versi terakhir
        $intern->update($data + ['project_approved_at' => null]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek akhir disimpan dan menunggu persetujuan pembimbing.');
    }

    public function approveProject(Request $request, InternProfile $intern): RedirectResponse
    {
        abort_unless($this->supervises(Auth::user(), $intern) && Auth::user()->isMentor(), 403, 'Hanya pembimbing peserta ini yang dapat menyetujui proyeknya.');
        abort_unless($intern->has_project && $intern->project_title, 422, 'Peserta belum mengisi proyek akhir.');

        $approve = $request->boolean('approve');
        $intern->update(['project_approved_at' => $approve ? now() : null]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek ' . $intern->user->name . ($approve ? ' disetujui.' : ' dikembalikan untuk diperbaiki.'));
    }

    public function toggleInternProject(InternProfile $intern): RedirectResponse
    {
        abort_unless($this->supervises(Auth::user(), $intern), 403);

        $intern->update(['has_project' => ! $intern->has_project]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', $intern->user->name . ($intern->has_project ? ' sekarang wajib mengisi proyek akhir.' : ' ditandai tanpa proyek akhir.'));
    }

    private function supervises(User $user, InternProfile $intern): bool
    {
        return $user->isSuperAdmin() || ($user->isMentor() && $user->mentorProfile && $intern->mentor_id === $user->mentorProfile->id);
    }

    private function masterId(string $model, string $name, callable $defaults): int
    {
        $name = preg_replace('/\s+/', ' ', trim($name));
        $key = mb_strtolower($name);
        // shortcut: memindai seluruh tabel master di PHP, cukup selama master < beberapa ribu baris
        $hit = $model::all(['id', 'canonical_name', 'aliases'])->first(fn ($m) => collect([$m->canonical_name, ...($m->aliases ?? [])])
            ->contains(fn ($v) => mb_strtolower(trim((string) $v)) === $key));

        return $hit?->id ?? $model::create(['canonical_name' => $name] + $defaults($name))->id;
    }

    public static function durationDays(string $start, string $end): int
    {
        return max(1, (int) Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1);
    }
}
