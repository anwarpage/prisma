<?php

namespace App\Http\Controllers;

use App\Models\DailyLogbook;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchiveController extends Controller
{
    public function storeLetter(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $allowedTypes = InternshipLetter::uploadableTypesFor($user);
        abort_unless($allowedTypes !== [], 403, 'Anda tidak memiliki izin untuk mengunggah dokumen.');

        $own = $user->isIntern() ? $user->internProfile : null;
        abort_if($user->isIntern() && ! $own?->institution_id, 422, 'Lengkapi data pendaftaran dulu sebelum mengunggah dokumen.');

        $isPureMentor = $user->isMentor() && ! $user->isOperationalManager();

        $externalUrl = is_string($request->input('external_url')) ? trim($request->input('external_url')) : null;
        $titleInput = is_string($request->input('title')) ? trim($request->input('title')) : null;
        $numberInput = is_string($request->input('letter_number')) ? trim($request->input('letter_number')) : null;
        $request->merge([
            'external_url' => $externalUrl !== '' ? $externalUrl : null,
            'title' => $titleInput !== '' ? $titleInput : null,
            'letter_number' => $numberInput !== '' ? $numberInput : null,
        ]);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200', 'required_without:letter_number'],
            'letter_number' => ['nullable', 'string', 'max:120', 'required_without:title'],
            'type' => ['required', Rule::in(array_keys(InternshipLetter::TYPES))],
            'intern_ids' => [$isPureMentor ? 'required' : 'nullable', 'array', ...($isPureMentor ? ['min:1'] : [])],
            'intern_ids.*' => ['integer', 'exists:intern_profiles,id'],
            'institution_id' => ['nullable', 'exists:institutions,id'],
            'letter_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120', 'required_without:external_url'],
            'external_url' => [
                'nullable',
                'string',
                'max:500',
                'required_without:pdf_file',
                function (string $attr, mixed $value, \Closure $fail): void {
                    if ($value && ! InternshipLetter::isAllowedDriveUrl((string) $value)) {
                        $fail('Tautan dokumen harus berupa URL HTTPS Google Drive yang valid (drive.google.com atau docs.google.com).');
                    }
                },
            ],
        ], [
            'title.required_without' => 'Isi judul dokumen atau nomor surat.',
            'letter_number.required_without' => 'Isi judul dokumen atau nomor surat.',
            'intern_ids.required' => 'Pilih minimal satu peserta bimbingan aktif yang terkait dengan dokumen ini.',
            'intern_ids.min' => 'Pilih minimal satu peserta bimbingan aktif yang terkait dengan dokumen ini.',
            'pdf_file.required_without' => 'Lampirkan minimal salah satu: unggah berkas PDF atau masukkan tautan Google Drive.',
            'external_url.required_without' => 'Lampirkan minimal salah satu: unggah berkas PDF atau masukkan tautan Google Drive.',
        ]);

        abort_unless(
            in_array($data['type'], $allowedTypes, true),
            403,
            'Kategori '.(InternshipLetter::TYPES[$data['type']] ?? $data['type']).' hanya dapat diunggah oleh Admin Administrasi atau Pengelola Sistem.'
        );

        if ($own) {
            $data['institution_id'] = $own->institution_id;
            $data['intern_ids'] = [$own->id];
        } elseif ($isPureMentor) {
            $this->assertMentorOwnsActiveInterns($user, $data['intern_ids'] ?? []);
        }

        $internIds = array_values(array_unique(array_map('intval', $data['intern_ids'] ?? [])));

        if (empty($data['institution_id']) && $internIds !== []) {
            $data['institution_id'] = InternProfile::whereIn('id', $internIds)
                ->whereNotNull('institution_id')
                ->value('institution_id');
        }

        if (empty($data['title'])) {
            $label = InternshipLetter::TYPES[$data['type']] ?? 'Dokumen';
            $data['title'] = ! empty($data['letter_number'])
                ? $label.' '.$data['letter_number']
                : $label;
        }

        $data['letter_date'] = ! empty($data['letter_date']) ? $data['letter_date'] : now()->toDateString();
        $data['uploaded_by'] = $user->id;

        $letter = DB::transaction(function () use ($request, $data, $internIds): InternshipLetter {
            $letter = self::archiveLetter($request->file('pdf_file'), $data, $internIds);
            self::syncCvPathToInternIfApplicable($letter, $internIds);

            return $letter;
        });

        $modeLabel = $letter->storage_label;

        return $this->redirectAfterMutation(
            $request,
            'Dokumen "'.$letter->display_title.'" berhasil disimpan ('.$modeLabel.').'
        );
    }

    public function updateLetter(Request $request, InternshipLetter $letter): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeLetterManage($user, $letter);

        $allowedTypes = InternshipLetter::uploadableTypesFor($user);
        $own = $user->isIntern() ? $user->internProfile : null;
        $isPureMentor = $user->isMentor() && ! $user->isOperationalManager();

        $externalUrl = is_string($request->input('external_url')) ? trim($request->input('external_url')) : null;
        $titleInput = is_string($request->input('title')) ? trim($request->input('title')) : null;
        $numberInput = is_string($request->input('letter_number')) ? trim($request->input('letter_number')) : null;
        $request->merge([
            'external_url' => $externalUrl !== '' ? $externalUrl : null,
            'title' => $titleInput !== '' ? $titleInput : null,
            'letter_number' => $numberInput !== '' ? $numberInput : null,
        ]);

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200', 'required_without:letter_number'],
            'letter_number' => ['nullable', 'string', 'max:120', 'required_without:title'],
            'type' => ['required', Rule::in(array_keys(InternshipLetter::TYPES))],
            'intern_ids' => [$isPureMentor ? 'required' : 'nullable', 'array', ...($isPureMentor ? ['min:1'] : [])],
            'intern_ids.*' => ['integer', 'exists:intern_profiles,id'],
            'institution_id' => ['nullable', 'exists:institutions,id'],
            'letter_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'remove_pdf' => ['nullable', 'boolean'],
            'external_url' => [
                'nullable',
                'string',
                'max:500',
                function (string $attr, mixed $value, \Closure $fail): void {
                    if ($value && ! InternshipLetter::isAllowedDriveUrl((string) $value)) {
                        $fail('Tautan dokumen harus berupa URL HTTPS Google Drive yang valid (drive.google.com atau docs.google.com).');
                    }
                },
            ],
        ], [
            'title.required_without' => 'Isi judul dokumen atau nomor surat.',
            'letter_number.required_without' => 'Isi judul dokumen atau nomor surat.',
        ]);

        abort_unless(
            in_array($data['type'], $allowedTypes, true),
            403,
            'Anda tidak memiliki izin untuk mengubah dokumen ke kategori '.(InternshipLetter::TYPES[$data['type']] ?? $data['type']).'.'
        );

        if ($own) {
            $data['institution_id'] = $own->institution_id;
            $data['intern_ids'] = [$own->id];
        } elseif ($isPureMentor) {
            $this->assertMentorOwnsActiveInterns($user, $data['intern_ids'] ?? []);
        }

        $internIds = array_values(array_unique(array_map('intval', $data['intern_ids'] ?? [])));

        if (empty($data['institution_id']) && $internIds !== []) {
            $data['institution_id'] = InternProfile::whereIn('id', $internIds)
                ->whereNotNull('institution_id')
                ->value('institution_id');
        }
        if (empty($data['institution_id'])) {
            $data['institution_id'] = $letter->institution_id;
        }

        if (empty($data['title'])) {
            $label = InternshipLetter::TYPES[$data['type']] ?? 'Dokumen';
            $data['title'] = ! empty($data['letter_number'])
                ? $label.' '.$data['letter_number']
                : ($letter->title ?: $label);
        }

        $willRemovePdf = $request->boolean('remove_pdf') && ! $request->hasFile('pdf_file');
        $resultingFilePath = $request->hasFile('pdf_file')
            ? '__new__'
            : ($willRemovePdf ? null : $letter->file_path);

        // Jika field external_url dikirim pada form, gunakan nilainya; jika tidak dikirim sama sekali (mis. PATCH parsial), pertahankan nilai sebelumnya
        $hasExternalInput = $request->exists('external_url');
        $resultingExternalUrl = $hasExternalInput ? ($data['external_url'] ?? null) : $letter->external_url;

        if (! $resultingFilePath && ! $resultingExternalUrl) {
            return back()->withErrors([
                'pdf_file' => 'Dokumen harus tetap memiliki minimal satu sumber: berkas PDF atau tautan Google Drive.',
            ])->withInput();
        }

        $oldPathToDelete = null;
        DB::transaction(function () use ($request, $letter, $data, $internIds, $willRemovePdf, $resultingExternalUrl, &$oldPathToDelete) {
            $newFilePath = $letter->file_path;

            if ($willRemovePdf && $letter->file_path) {
                $oldPathToDelete = $letter->file_path;
                $newFilePath = null;
            }

            if ($request->hasFile('pdf_file')) {
                $oldPathToDelete = $letter->file_path;
                $newFilePath = $request->file('pdf_file')->store('private/pdfs', 'local');
            }

            $updates = [
                'title' => $data['title'],
                'letter_number' => $data['letter_number'] ?? null,
                'type' => $data['type'],
                'institution_id' => $data['institution_id'],
                'letter_date' => $data['letter_date'] ?? $letter->letter_date,
                'notes' => $data['notes'] ?? null,
                'file_path' => $newFilePath,
                'external_url' => $resultingExternalUrl,
                'storage_mode' => InternshipLetter::resolveStorageMode($newFilePath, $resultingExternalUrl),
            ];

            if ($request->hasFile('pdf_file')) {
                $updates['uploaded_at'] = now();
            }

            $letter->update($updates);
            $letter->interns()->sync($internIds);
            self::syncCvPathToInternIfApplicable($letter->fresh(), $internIds);

            $firstInternId = $internIds !== [] ? $internIds[0] : null;
            $mentorId = $firstInternId ? InternProfile::whereKey($firstInternId)->value('mentor_id') : null;
            ActivityLogger::record(
                category: 'ARCHIVE',
                action: 'letter_updated',
                title: $letter->display_title.' diperbarui',
                description: (InternshipLetter::TYPES[$data['type']] ?? 'Dokumen').' · Mode: '.$letter->storage_label,
                internId: $firstInternId,
                mentorId: $mentorId ? (int) $mentorId : null,
                targetTab: 'archives',
                targetUrl: route('dashboard', ['tab' => 'archives', 'q' => $letter->letter_number ?: $letter->display_title]),
            );
        });

        self::deleteLetterFileIfUnused($oldPathToDelete, $letter->id);

        return $this->redirectAfterMutation(
            $request,
            'Dokumen "'.$letter->fresh()->display_title.'" berhasil diperbarui.'
        );
    }

    public function destroyLetter(Request $request, InternshipLetter $letter): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeLetterManage($user, $letter);

        $displayTitle = $letter->display_title;
        $letterId = $letter->id;
        $oldPath = $letter->file_path;
        $wasCv = $letter->type === 'CV_RESUME';
        $linkedInternIds = $letter->interns()->pluck('intern_profiles.id')->map(fn ($id) => (int) $id)->all();
        $firstInternId = $linkedInternIds[0] ?? null;
        $mentorId = $firstInternId ? InternProfile::whereKey($firstInternId)->value('mentor_id') : null;

        DB::transaction(function () use ($letter, $wasCv, $oldPath, $linkedInternIds) {
            $letter->interns()->detach();
            $letter->delete();

            if ($wasCv && $oldPath && $linkedInternIds !== []) {
                foreach ($linkedInternIds as $iid) {
                    $intern = InternProfile::find($iid);
                    if ($intern && $intern->cv_file_path === $oldPath) {
                        $fallbackCv = $intern->letters()
                            ->where('type', 'CV_RESUME')
                            ->whereNotNull('file_path')
                            ->latest('uploaded_at')
                            ->value('file_path');
                        $intern->update(['cv_file_path' => $fallbackCv]);
                    }
                }
            }
        });

        self::deleteLetterFileIfUnused($oldPath, $letterId);

        ActivityLogger::record(
            category: 'ARCHIVE',
            action: 'letter_deleted',
            title: 'Dokumen "'.$displayTitle.'" dihapus',
            internId: $firstInternId,
            mentorId: $mentorId ? (int) $mentorId : null,
            targetTab: 'archives',
            targetUrl: route('dashboard', ['tab' => 'archives']),
        );

        return $this->redirectAfterMutation(
            $request,
            'Dokumen "'.$displayTitle.'" berhasil dihapus.'
        );
    }

    private function authorizeLetterManage(User $user, InternshipLetter $letter): void
    {
        $letter->loadMissing('interns');
        abort_unless(
            $letter->canBeManagedBy($user),
            403,
            'Anda tidak memiliki izin untuk mengubah atau menghapus dokumen ini.'
        );
    }

    /**
     * Pastikan seluruh peserta yang ditautkan oleh Pembimbing adalah peserta bimbingan aktif miliknya.
     *
     * @param  list<int|string>  $internIds
     */
    private function assertMentorOwnsActiveInterns(User $mentorUser, array $internIds): void
    {
        $mentorId = $mentorUser->mentorProfile?->id;
        abort_unless($mentorId, 403, 'Profil pembimbing Anda belum tersedia.');

        $uniqueIds = array_values(array_unique(array_map('intval', $internIds)));
        abort_if($uniqueIds === [], 422, 'Pilih minimal satu peserta bimbingan aktif.');

        $validCount = InternProfile::activeNow()
            ->where('mentor_id', $mentorId)
            ->whereIn('id', $uniqueIds)
            ->count();

        abort_unless(
            $validCount === count($uniqueIds),
            403,
            'Anda hanya dapat menautkan dokumen pada peserta yang sedang aktif Anda bimbing.'
        );
    }

    private function redirectAfterMutation(Request $request, string $status): RedirectResponse
    {
        if ($request->input('redirect_to') === 'intern-detail' && $request->filled('redirect_intern_id')) {
            return redirect()
                ->route('dashboard.interns.show', ['intern' => $request->integer('redirect_intern_id'), 'section' => 'profile'])
                ->with('status', $status);
        }

        return redirect()->route('dashboard', ['tab' => 'archives'])->with('status', $status);
    }

    public static function deleteLetterFileIfUnused(?string $path, int $ignoreLetterId = 0): void
    {
        if (! $path) {
            return;
        }
        $stillUsedInLetters = InternshipLetter::where('id', '!=', $ignoreLetterId)
            ->where('file_path', $path)
            ->exists();
        $stillUsedInInterns = InternProfile::where('cv_file_path', $path)->exists();

        if (! $stillUsedInLetters && ! $stillUsedInInterns && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    /**
     * Sinkronisasi CV peserta (onboarding / edit biodata) agar tampil menyatu di menu Dokumen (Single Source of Truth).
     */
    public static function syncInternCvDocument(InternProfile $intern, string $filePath, ?int $actorId = null): InternshipLetter
    {
        $intern->loadMissing('user:id,name');
        $title = 'CV '.($intern->user?->name ?? 'Peserta');

        $existingCv = $intern->letters()
            ->where('type', 'CV_RESUME')
            ->withCount('interns')
            ->latest('uploaded_at')
            ->get()
            ->first(fn (InternshipLetter $l) => (int) $l->interns_count === 1);

        if ($existingCv) {
            $oldPath = $existingCv->file_path;
            $existingCv->update([
                'title' => $title,
                'institution_id' => $intern->institution_id,
                'letter_date' => now()->toDateString(),
                'file_path' => $filePath,
                'storage_mode' => InternshipLetter::resolveStorageMode($filePath, $existingCv->external_url),
                'uploaded_at' => now(),
                'uploaded_by' => $actorId ?? $existingCv->uploaded_by ?? $intern->user_id,
            ]);
            if ($oldPath && $oldPath !== $filePath) {
                self::deleteLetterFileIfUnused($oldPath, $existingCv->id);
            }

            return $existingCv;
        }

        $letter = InternshipLetter::create([
            'title' => $title,
            'letter_number' => null,
            'type' => 'CV_RESUME',
            'institution_id' => $intern->institution_id,
            'letter_date' => now()->toDateString(),
            'file_path' => $filePath,
            'external_url' => null,
            'storage_mode' => 'FILE',
            'notes' => 'CV peserta magang',
            'uploaded_at' => now(),
            'uploaded_by' => $actorId ?? $intern->user_id,
        ]);
        $letter->interns()->sync([$intern->id]);

        return $letter;
    }

    /**
     * Jika dokumen kategori CV diunggah/diperbarui untuk 1 peserta dengan berkas PDF lokal,
     * sinkronkan kolom cv_file_path pada profil peserta agar tetap konsisten.
     *
     * @param  list<int>  $internIds
     */
    private static function syncCvPathToInternIfApplicable(InternshipLetter $letter, array $internIds): void
    {
        if ($letter->type !== 'CV_RESUME' || ! $letter->file_path || count($internIds) !== 1) {
            return;
        }

        InternProfile::whereKey($internIds[0])->update(['cv_file_path' => $letter->file_path]);
    }

    public static function archiveLetter(?UploadedFile $file, array $data, array $internIds): InternshipLetter
    {
        $filePath = $file ? $file->store('private/pdfs', 'local') : null;
        $externalUrl = ! empty($data['external_url']) ? trim((string) $data['external_url']) : null;
        $label = InternshipLetter::TYPES[$data['type']] ?? 'Dokumen';
        $title = ! empty($data['title'])
            ? trim((string) $data['title'])
            : (! empty($data['letter_number']) ? $label.' '.trim((string) $data['letter_number']) : $label);

        $letter = InternshipLetter::create([
            'title' => mb_substr($title, 0, 200),
            'letter_number' => ! empty($data['letter_number']) ? trim((string) $data['letter_number']) : null,
            'type' => $data['type'],
            'institution_id' => $data['institution_id'] ?? null,
            'letter_date' => $data['letter_date'] ?? now()->toDateString(),
            'file_path' => $filePath,
            'external_url' => $externalUrl,
            'storage_mode' => InternshipLetter::resolveStorageMode($filePath, $externalUrl),
            'notes' => $data['notes'] ?? null,
            'uploaded_at' => now(),
            'uploaded_by' => $data['uploaded_by'] ?? Auth::id(),
        ]);
        $letter->interns()->sync($internIds);

        $firstInternId = ! empty($internIds) ? (int) $internIds[0] : null;
        $mentorId = $firstInternId ? InternProfile::whereKey($firstInternId)->value('mentor_id') : null;
        ActivityLogger::record(
            category: 'ARCHIVE',
            action: 'letter_archived',
            title: $letter->display_title.' diunggah',
            description: $label.' · Mode: '.$letter->storage_label,
            internId: $firstInternId,
            mentorId: $mentorId ? (int) $mentorId : null,
            targetTab: 'archives',
            targetUrl: route('dashboard', ['tab' => 'archives', 'q' => $letter->letter_number ?: $letter->display_title]),
        );

        return $letter;
    }

    public function previewArchive(string $type, int $id): StreamedResponse
    {
        return $this->streamArchive($type, $id, inline: true);
    }

    public function downloadArchive(string $type, int $id): StreamedResponse
    {
        return $this->streamArchive($type, $id, inline: false);
    }

    /** Melayani foto profil dari storage privat agar tidak menyematkan base64 berulang kali ke HTML/JSON. */
    public function showPhoto(string $type, int $id): StreamedResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($type === 'intern') {
            $intern = InternProfile::findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $intern->id) {
                $ownId = (int) ($user->internProfile?->id ?? 0);
                $sharesProject = $ownId > 0 && InternProject::query()
                    ->forIntern($ownId)
                    ->whereHas('members', fn ($q) => $q->where('intern_profiles.id', $intern->id))
                    ->exists();
                abort_unless($sharesProject, 403);
            }
            if ($user->isMentor() && ! $intern->wasMentoredBy($user->mentorProfile?->id)) {
                $mentorId = (int) ($user->mentorProfile?->id ?? 0);
                $sharesProjectWithMentee = $mentorId > 0 && InternProject::query()
                    ->forMentor($mentorId)
                    ->forIntern($intern->id)
                    ->exists();
                abort_unless($sharesProjectWithMentee, 403);
            }
            $path = $intern->photo_path;
        } elseif ($type === 'user') {
            $target = User::findOrFail($id);
            if ($user->isIntern() && $target->id !== $user->id && $target->id !== $user->internProfile?->mentor?->user_id) {
                abort(403);
            }
            if ($user->isMentor() && $target->id !== $user->id && $target->isIntern()) {
                $targetIntern = $target->internProfile;
                if (! $targetIntern || ! $targetIntern->wasMentoredBy($user->mentorProfile?->id)) {
                    abort(403);
                }
            }
            $path = $target->photo_path;
        } elseif ($type === 'logbook') {
            $logbook = DailyLogbook::with('intern')->findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $logbook->intern_id) {
                abort(403);
            }
            if ($user->isMentor() && ! $logbook->intern?->wasMentoredBy($user->mentorProfile?->id)) {
                abort(403);
            }
            $path = $logbook->photo_path;
        } else {
            abort(404);
        }

        $allowedPrefix = $type === 'logbook' ? 'private/logbooks/' : 'private/photos/';
        abort_unless($path && str_starts_with($path, $allowedPrefix) && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    private function streamArchive(string $type, int $id, bool $inline): StreamedResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($type === 'letter') {
            $letter = InternshipLetter::findOrFail($id);
            if ($user->isIntern() && ! $letter->interns()->where('user_id', $user->id)->exists()) {
                abort(403, 'Anda hanya diizinkan mengakses dokumen milik Anda sendiri.');
            }
            if ($user->isMentor()) {
                $mentorId = $user->mentorProfile?->id ?? 0;
                $allowed = $letter->interns()->accessibleToMentor($mentorId)->exists()
                    || ($letter->uploaded_by !== null && (int) $letter->uploaded_by === (int) $user->id);
                abort_unless($allowed, 403, 'Anda hanya diizinkan mengakses dokumen peserta yang pernah atau sedang Anda bimbing.');
            }
            abort_unless($letter->file_path && Storage::disk('local')->exists($letter->file_path), 404, 'Berkas PDF lokal tidak tersedia untuk dokumen ini.');

            $baseName = $letter->letter_number ?: $letter->display_title;
            $filename = 'Dokumen-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $baseName).'.pdf';
            $path = $letter->file_path;
        } elseif ($type === 'cv') {
            $intern = InternProfile::findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $intern->id) {
                abort(403, 'Anda hanya diizinkan mengakses berkas CV milik Anda sendiri.');
            }
            if ($user->isMentor() && ! $intern->wasMentoredBy($user->mentorProfile?->id)) {
                abort(403, 'Anda hanya diizinkan mengakses berkas CV peserta yang pernah atau sedang Anda bimbing.');
            }
            abort_unless($intern->cv_file_path && Storage::disk('local')->exists($intern->cv_file_path), 404, 'Berkas CV tidak ditemukan.');

            $filename = 'CV-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $intern->user->name).'.pdf';
            $path = $intern->cv_file_path;
        } elseif ($type === 'project') {
            $project = InternProject::with(['intern.mentor', 'members.mentor'])->findOrFail($id);
            abort_unless($project->canBeViewedBy($user), 403, 'Anda tidak diizinkan mengakses berkas proyek ini.');
            abort_unless($project->document_path && Storage::disk('local')->exists($project->document_path), 404, 'Berkas laporan proyek tidak ditemukan.');

            $filename = 'Proyek-'.preg_replace('/[^A-Za-z0-9\-]/', '_', $project->title).'.pdf';
            $path = $project->document_path;
        } else {
            abort(404);
        }

        if (! $inline) {
            return Storage::disk('local')->download($path, $filename);
        }

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
