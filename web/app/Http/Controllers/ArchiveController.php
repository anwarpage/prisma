<?php

namespace App\Http\Controllers;

use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\User;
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
        abort_unless($user->isSuperAdmin() || $user->isIntern(), 403);

        $own = $user->isIntern() ? $user->internProfile : null;
        abort_if($user->isIntern() && ! $own?->institution_id, 422, 'Lengkapi data pendaftaran dulu sebelum mengunggah surat.');

        $data = $request->validate([
            'letter_number' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(InternshipLetter::TYPES))],
            'intern_ids' => ['nullable', 'array'],
            'intern_ids.*' => ['exists:intern_profiles,id'],
            'institution_id' => [$own ? 'nullable' : 'required', 'exists:institutions,id'],
            'letter_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);
        if ($own) {
            $data['institution_id'] = $own->institution_id;
            $data['intern_ids'] = [$own->id];
        }

        DB::transaction(fn () => self::archiveLetter($request->file('pdf_file'), $data, $data['intern_ids'] ?? []));

        return redirect()->route('dashboard', ['tab' => 'archives'])
            ->with('status', 'Arsip PDF ' . InternshipLetter::TYPES[$data['type']] . ' (' . $data['letter_number'] . ') berhasil disimpan di brankas terproteksi.');
    }

    public function updateLetter(Request $request, InternshipLetter $letter): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeLetterManage($user, $letter);

        $own = $user->isIntern() ? $user->internProfile : null;
        $data = $request->validate([
            'letter_number' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(array_keys(InternshipLetter::TYPES))],
            'intern_ids' => ['nullable', 'array'],
            'intern_ids.*' => ['exists:intern_profiles,id'],
            'institution_id' => [$own ? 'nullable' : 'required', 'exists:institutions,id'],
            'letter_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pdf_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        if ($own) {
            $data['institution_id'] = $own->institution_id;
            $data['intern_ids'] = [$own->id];
        }

        $oldPathToDelete = null;
        DB::transaction(function () use ($request, $letter, $data, &$oldPathToDelete) {
            $updates = [
                'letter_number' => $data['letter_number'],
                'type' => $data['type'],
                'institution_id' => $data['institution_id'],
                'letter_date' => $data['letter_date'],
                'notes' => $data['notes'] ?? null,
            ];

            if ($request->hasFile('pdf_file')) {
                $oldPathToDelete = $letter->file_path;
                $updates['file_path'] = $request->file('pdf_file')->store('private/pdfs', 'local');
                $updates['uploaded_at'] = now();
            }

            $letter->update($updates);
            $letter->interns()->sync($data['intern_ids'] ?? []);
        });

        self::deleteLetterFileIfUnused($oldPathToDelete, $letter->id);

        return redirect()->route('dashboard', ['tab' => 'archives'])
            ->with('status', 'Arsip surat ' . $data['letter_number'] . ' berhasil diperbarui.');
    }

    public function destroyLetter(InternshipLetter $letter): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeLetterManage($user, $letter);

        $number = $letter->letter_number;
        $letterId = $letter->id;
        $oldPath = $letter->file_path;
        DB::transaction(function () use ($letter) {
            $letter->interns()->detach();
            $letter->delete();
        });
        self::deleteLetterFileIfUnused($oldPath, $letterId);

        return redirect()->route('dashboard', ['tab' => 'archives'])
            ->with('status', 'Arsip surat ' . $number . ' berhasil dihapus.');
    }

    private function authorizeLetterManage(User $user, InternshipLetter $letter): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $own = $user->isIntern() ? $user->internProfile : null;
        $isOwnSoloLetter = $own
            && ! $user->isLockedIntern()
            && $letter->interns()->count() === 1
            && $letter->interns()->where('intern_profiles.id', $own->id)->exists();

        abort_unless(
            $isOwnSoloLetter,
            403,
            'Anda hanya dapat mengubah atau menghapus surat milik Anda sendiri (bukan surat kolektif) selama masa magang aktif.'
        );
    }

    private static function deleteLetterFileIfUnused(?string $path, int $ignoreLetterId): void
    {
        if (! $path) {
            return;
        }
        $stillUsed = InternshipLetter::where('id', '!=', $ignoreLetterId)
            ->where('file_path', $path)
            ->exists();

        if (! $stillUsed && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }

    public static function archiveLetter(UploadedFile $file, array $data, array $internIds): InternshipLetter
    {
        $letter = InternshipLetter::create([
            'letter_number' => $data['letter_number'],
            'type' => $data['type'],
            'institution_id' => $data['institution_id'],
            'letter_date' => $data['letter_date'],
            'file_path' => $file->store('private/pdfs', 'local'),
            'notes' => $data['notes'] ?? null,
            'uploaded_at' => now(),
        ]);
        $letter->interns()->sync($internIds);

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
                abort(403);
            }
            $path = $intern->photo_path;
        } elseif ($type === 'user') {
            $target = User::findOrFail($id);
            if ($user->isIntern() && $target->id !== $user->id && $target->id !== $user->internProfile?->mentor?->user_id) {
                abort(403);
            }
            $path = $target->photo_path;
        } else {
            abort(404);
        }

        abort_unless($path && str_starts_with($path, 'private/photos/') && Storage::disk('local')->exists($path), 404);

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
                abort(403, 'Anda hanya diizinkan mengakses surat milik Anda sendiri.');
            }
            abort_unless(Storage::disk('local')->exists($letter->file_path), 404, 'Berkas PDF tidak ditemukan.');

            $filename = 'Surat-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $letter->letter_number) . '.pdf';
            $path = $letter->file_path;
        } elseif ($type === 'cv') {
            $intern = InternProfile::findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $intern->id) {
                abort(403, 'Anda hanya diizinkan mengakses berkas CV milik Anda sendiri.');
            }
            abort_unless($intern->cv_file_path && Storage::disk('local')->exists($intern->cv_file_path), 404, 'Berkas CV tidak ditemukan.');

            $filename = 'CV-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $intern->user->name) . '.pdf';
            $path = $intern->cv_file_path;
        } elseif ($type === 'project') {
            $project = InternProject::with('intern.user')->findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $project->intern_id) {
                abort(403, 'Anda hanya diizinkan mengakses berkas proyek milik Anda sendiri.');
            }
            abort_unless($project->document_path && Storage::disk('local')->exists($project->document_path), 404, 'Berkas laporan proyek tidak ditemukan.');

            $filename = 'Proyek-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $project->title) . '.pdf';
            $path = $project->document_path;
        } else {
            abort(404);
        }

        if (! $inline) {
            return Storage::disk('local')->download($path, $filename);
        }

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }
}
