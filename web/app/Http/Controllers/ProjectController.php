<?php

namespace App\Http\Controllers;

use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isIntern(), 403, 'Hanya peserta aktif atau Super Admin yang dapat menambahkan proyek.');

        if ($user->isIntern()) {
            $intern = $user->internProfile;
            abort_unless($intern && $intern->has_project, 403, 'Peserta ini tidak memiliki kewajiban proyek akhir.');
            abort_unless($intern->status === 'ACTIVE' && ! $intern->is_locked, 403, 'Proyek hanya bisa ditambahkan selama magang aktif.');
        }

        $data = $this->validateProject($request, requireInternId: $user->isSuperAdmin());

        if ($user->isSuperAdmin()) {
            $intern = InternProfile::findOrFail($data['intern_id']);
            if (! $intern->has_project) {
                $intern->update(['has_project' => true]);
            }
        }

        $docPath = $request->hasFile('document_file')
            ? $request->file('document_file')->store('private/pdfs', 'local')
            : null;

        InternProject::create([
            'intern_id' => $intern->id,
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'tech_stack' => self::parseTechStack($data['tech_stack_raw'] ?? null),
            'repo_url' => $data['repo_url'] ?? null,
            'demo_url' => $data['demo_url'] ?? null,
            'document_path' => $docPath,
            'status' => 'SUBMITTED',
        ]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek "' . $data['title'] . '" berhasil ditambahkan dan menunggu review pembimbing.');
    }

    public function update(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeManage($user, $project);

        $data = $this->validateProject($request, requireInternId: false);

        $updates = [
            'title' => $data['title'],
            'category' => $data['category'],
            'description' => $data['description'],
            'tech_stack' => self::parseTechStack($data['tech_stack_raw'] ?? null),
            'repo_url' => $data['repo_url'] ?? null,
            'demo_url' => $data['demo_url'] ?? null,
        ];

        $oldPath = $project->document_path;
        $shouldDeleteOld = false;

        if ($request->boolean('remove_document') && $oldPath) {
            $updates['document_path'] = null;
            $shouldDeleteOld = true;
        }

        if ($request->hasFile('document_file')) {
            $updates['document_path'] = $request->file('document_file')->store('private/pdfs', 'local');
            $shouldDeleteOld = (bool) $oldPath;
        }

        // Perubahan dari peserta mengembalikan status ke Menunggu Review agar pembimbing meninjau versi terbaru
        if ($user->isIntern()) {
            $updates['status'] = 'SUBMITTED';
            $updates['reviewed_by'] = null;
            $updates['reviewed_at'] = null;
        }

        $project->update($updates);
        if ($shouldDeleteOld && $oldPath) {
            self::deleteFileIfUnused($oldPath, $project->id);
        }

        $msg = $user->isIntern()
            ? 'Proyek "' . $project->title . '" diperbarui dan diajukan ulang ke pembimbing.'
            : 'Proyek "' . $project->title . '" berhasil diperbarui.';

        return redirect()->route('dashboard', ['tab' => 'projects'])->with('status', $msg);
    }

    public function destroy(InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeManage($user, $project);

        $title = $project->title;
        $projectId = $project->id;
        $oldPath = $project->document_path;
        $project->delete();
        if ($oldPath) {
            self::deleteFileIfUnused($oldPath, $projectId);
        }

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek "' . $title . '" berhasil dihapus.');
    }

    public function review(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(
            $user->isMentor() && $user->mentorProfile && $project->intern?->mentor_id === $user->mentorProfile->id,
            403,
            'Hanya pembimbing peserta ini yang berwenang menyetujui atau meminta revisi proyek.'
        );

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(InternProject::STATUSES))],
            'reviewer_note' => [
                Rule::requiredIf(fn () => $request->input('status') === 'REVISION'),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'reviewer_note.required' => 'Tuliskan catatan revisi agar peserta tahu bagian mana yang perlu diperbaiki.',
        ]);

        $project->update([
            'status' => $data['status'],
            'reviewer_note' => $data['reviewer_note'] ?? null,
            'reviewed_by' => $data['status'] === 'SUBMITTED' ? null : $user->id,
            'reviewed_at' => $data['status'] === 'SUBMITTED' ? null : now(),
        ]);

        $label = match ($data['status']) {
            'APPROVED' => 'disetujui',
            'REVISION' => 'dikembalikan untuk revisi',
            default => 'dikembalikan ke status menunggu review',
        };

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek "' . $project->title . '" ' . $label . '.');
    }

    private function authorizeManage(User $user, InternProject $project): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $intern = $user->isIntern() ? $user->internProfile : null;
        abort_unless(
            $intern
            && $project->intern_id === $intern->id
            && $intern->has_project
            && $intern->status === 'ACTIVE'
            && ! $intern->is_locked,
            403,
            'Anda hanya dapat mengubah atau menghapus proyek milik Anda sendiri selama masa magang aktif.'
        );
    }

    private function validateProject(Request $request, bool $requireInternId): array
    {
        return $request->validate([
            'intern_id' => [$requireInternId ? 'required' : 'nullable', 'exists:intern_profiles,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(InternProject::CATEGORIES))],
            'description' => ['required', 'string', 'max:2000'],
            'tech_stack_raw' => ['nullable', 'string', 'max:300'],
            'repo_url' => ['nullable', 'url:http,https', 'max:255'],
            'demo_url' => ['nullable', 'url:http,https', 'max:255'],
            'document_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'remove_document' => ['nullable', 'boolean'],
        ]);
    }

    private static function parseTechStack(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        return collect(explode(',', $raw))
            ->map(fn (string $tag) => trim($tag))
            ->filter()
            ->unique(fn (string $tag) => mb_strtolower($tag))
            ->take(12)
            ->values()
            ->all();
    }

    private static function deleteFileIfUnused(string $path, int $ignoreProjectId): void
    {
        $stillUsed = InternProject::where('id', '!=', $ignoreProjectId)
            ->where('document_path', $path)
            ->exists();

        if (! $stillUsed && Storage::disk('local')->exists($path)) {
            Storage::disk('local')->delete($path);
        }
    }
}
