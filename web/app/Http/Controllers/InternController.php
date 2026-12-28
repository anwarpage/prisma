<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GovernanceAuditor;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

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
        Gate::authorize('interns.manage');

        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'mentor_id' => ['nullable', 'integer', MentorProfile::activeMentorRule()],
        ]);

        $willBeActive = Carbon::parse($data['end_date'])->gte(today());
        $defaultPassword = User::DEFAULT_PASSWORD;

        $quotaError = DB::transaction(function () use ($data, $willBeActive, $defaultPassword): ?string {
            if ($willBeActive) {
                $setting = AppSetting::query()->whereKey('office_quota')->lockForUpdate()->first();
                $officeQuota = max(1, (int) ($setting?->value ?? AppSetting::DEFAULT_OFFICE_QUOTA));
                $activeCount = InternProfile::activeNow()->count();
                if ($activeCount >= $officeQuota) {
                    return 'Kuota kantor sudah penuh (terisi '.$activeCount.' dari '.$officeQuota.' kursi). Tambah kuota kantor terlebih dahulu jika ingin menerima peserta baru.';
                }
            }

            $internUser = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $defaultPassword,
                'role' => User::ROLE_INTERN,
                'is_active' => true,
                'must_change_password' => true,
            ]);
            $createdIntern = InternProfile::create([
                'user_id' => $internUser->id,
                'mentor_id' => $data['mentor_id'] ?? null,
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'duration_days' => self::durationDays($data['start_date'], $data['end_date']),
                'status' => $willBeActive ? 'ACTIVE' : 'COMPLETED',
            ]);

            GovernanceAuditor::record(
                action: 'account_created',
                target: $internUser,
                metadata: ['role' => User::ROLE_INTERN, 'intern_id' => $createdIntern->id]
            );

            ActivityLogger::record(
                category: 'INTERN',
                action: 'intern_created',
                title: 'Peserta baru didaftarkan: '.$data['name'],
                description: 'Periode '.Carbon::parse($data['start_date'])->format('d M Y').' – '.Carbon::parse($data['end_date'])->format('d M Y'),
                internId: $createdIntern->id,
                mentorId: $createdIntern->mentor_id,
                targetTab: 'interns',
                targetUrl: route('dashboard.interns.show', $createdIntern),
            );

            return null;
        });

        if ($quotaError !== null) {
            return back()->withErrors(['quota' => $quotaError]);
        }

        return redirect()->route('dashboard', ['tab' => 'interns'])
            ->with('status', 'Peserta "'.$data['name'].'" berhasil didaftarkan ('.($willBeActive ? 'Aktif' : 'Alumni').'). Peserta wajib mengganti sandi'.($willBeActive ? ' dan melengkapi biodata' : '').' saat pertama masuk.')
            ->with('credential', ['name' => $data['name'], 'email' => $data['email'], 'password' => $defaultPassword]);
    }

    /** Peserta melengkapi biodata wajib, data akademik, CV, dan surat pengajuan saat pertama masuk. */
    public function submitOnboarding(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $intern = $user->isIntern() ? $user->internProfile : null;
        abort_unless($intern, 403);
        abort_unless($intern->submitted_at === null && ! $intern->is_locked, 403, 'Data pendaftaran Anda sudah dilengkapi.');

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
            'letter_file' => [$needsLetter ? 'required_without:letter_external_url' : 'nullable', 'nullable', 'file', 'mimes:pdf', 'max:5120'],
            'letter_external_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attr, mixed $value, \Closure $fail): void {
                    if ($value && ! InternshipLetter::isAllowedDriveUrl((string) $value)) {
                        $fail('Tautan surat harus berupa URL HTTPS Google Drive (drive.google.com atau docs.google.com).');
                    }
                },
            ],
        ]);

        DB::transaction(function () use ($request, $user, $intern, $data, $needsDates) {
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

            if (! empty($updates['cv_file_path'])) {
                ArchiveController::syncInternCvDocument($intern, $updates['cv_file_path'], $user->id);
            }

            if ($request->hasFile('letter_file') || ! empty($data['letter_external_url'])) {
                ArchiveController::archiveLetter($request->file('letter_file'), [
                    'title' => 'Surat Pengantar Magang '.$data['letter_number'],
                    'letter_number' => $data['letter_number'],
                    'type' => 'PENGAJUAN',
                    'institution_id' => $institutionId,
                    'letter_date' => $data['letter_date'],
                    'external_url' => ! empty($data['letter_external_url']) ? trim((string) $data['letter_external_url']) : null,
                    'uploaded_by' => $user->id,
                ], [$intern->id]);
            }

            ActivityLogger::record(
                category: 'INTERN',
                action: 'intern_onboarded',
                title: ($intern->user?->name ?? 'Peserta').' melengkapi biodata & dokumen pendaftaran',
                internId: $intern->id,
                mentorId: $intern->mentor_id,
                targetTab: 'interns',
                targetUrl: route('dashboard.interns.show', $intern),
            );
        });

        return redirect()->route('dashboard', ['tab' => 'overview'])
            ->with('status', 'Biodata dan berkas pendaftaran berhasil disimpan. Seluruh menu magang kini dapat digunakan.');
    }

    public function updateInternStatus(Request $request, InternProfile $intern): RedirectResponse
    {
        Gate::authorize('interns.manage');

        $data = $request->validate([
            'status' => ['required', 'in:ACTIVE,COMPLETED'],
            'mentor_id' => ['nullable', 'integer', MentorProfile::activeMentorRule()],
        ]);

        // Alumni yang tanggal selesainya sudah lewat tidak bisa diaktifkan lagi tanpa mengubah periode
        if ($data['status'] === 'ACTIVE' && ! $request->has('mentor_id') && $intern->end_date && $intern->end_date->lt(today())) {
            return back()->withErrors([
                'status' => 'Periode magang '.$intern->user->name.' telah berakhir pada '.$intern->end_date->format('d M Y').' sehingga tidak dapat diaktifkan kembali.',
            ]);
        }

        $becomingActive = $data['status'] === 'ACTIVE'
            && ! $intern->is_current
            && (! $intern->end_date || $intern->end_date->gte(today()));

        $updates = [];
        if (! ($data['status'] === 'ACTIVE' && $intern->end_date && $intern->end_date->lt(today()))) {
            $updates['status'] = $data['status'];
        }
        if ($request->has('mentor_id')) {
            $updates['mentor_id'] = $data['mentor_id'] ?: null;
        }

        $quotaError = DB::transaction(function () use ($intern, $becomingActive, $updates): ?string {
            if ($becomingActive) {
                $setting = AppSetting::query()->whereKey('office_quota')->lockForUpdate()->first();
                $officeQuota = max(1, (int) ($setting?->value ?? AppSetting::DEFAULT_OFFICE_QUOTA));
                $activeCount = InternProfile::activeNow()->whereKeyNot($intern->id)->count();
                if ($activeCount >= $officeQuota) {
                    return 'Kuota kantor sudah penuh (terisi '.$activeCount.' dari '.$officeQuota.' kursi).';
                }
            }

            if ($updates !== []) {
                $intern->update($updates);
                ActivityLogger::record(
                    category: 'INTERN',
                    action: 'intern_placement_updated',
                    title: 'Penempatan/status '.($intern->user?->name ?? 'peserta').' diperbarui',
                    internId: $intern->id,
                    mentorId: $intern->mentor_id,
                    targetTab: 'interns',
                    targetUrl: route('dashboard.interns.show', $intern),
                );
            }

            return null;
        });

        if ($quotaError !== null) {
            return back()->withErrors(['quota' => $quotaError]);
        }

        if ($request->input('redirect_to') === 'intern-detail') {
            return redirect()->route('dashboard.interns.show', ['intern' => $intern, 'section' => 'profile'])
                ->with('status', 'Data penempatan peserta '.$intern->user->name.' berhasil diperbarui.');
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Data penempatan peserta '.$intern->user->name.' berhasil diperbarui.');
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
        $oldPhoto = $intern->photo_path;
        $oldCv = $intern->cv_file_path;
        $updates = Arr::only($data, self::BIODATA_FIELDS);
        if ($request->hasFile('photo_file')) {
            $updates['photo_path'] = $request->file('photo_file')->store('private/photos', 'local');
        }
        if ($request->hasFile('cv_file')) {
            $updates['cv_file_path'] = $request->file('cv_file')->store('private/pdfs', 'local');
        }

        $intern->update($updates);

        if (isset($updates['cv_file_path'])) {
            ArchiveController::syncInternCvDocument($intern->fresh(), $updates['cv_file_path'], $user->id);
        }

        if (isset($updates['photo_path']) && $oldPhoto && str_starts_with($oldPhoto, 'private/photos/') && $oldPhoto !== $updates['photo_path']) {
            Storage::disk('local')->delete($oldPhoto);
        }
        if (isset($updates['cv_file_path']) && $oldCv && str_starts_with($oldCv, 'private/pdfs/') && $oldCv !== $updates['cv_file_path']) {
            ArchiveController::deleteLetterFileIfUnused($oldCv);
        }

        if ($request->input('redirect_to') === 'intern-detail') {
            return redirect()->route('dashboard.interns.show', ['intern' => $intern, 'section' => 'profile'])
                ->with('status', 'Biodata & metadata peserta "'.$intern->user->name.'" berhasil diperbarui.');
        }

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Biodata & metadata peserta "'.$intern->user->name.'" berhasil diperbarui.');
    }

    public function toggleInternProject(InternProfile $intern): RedirectResponse
    {
        abort_unless($this->supervises(Auth::user(), $intern), 403);

        $intern->update(['has_project' => ! $intern->has_project]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', $intern->user->name.($intern->has_project ? ' sekarang wajib mengisi proyek akhir.' : ' ditandai tanpa proyek akhir.'));
    }

    private function supervises(User $user, InternProfile $intern): bool
    {
        return $user->isOperationalManager() || $user->supervisesIntern($intern);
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
