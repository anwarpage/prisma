<?php

namespace App\Http\Controllers;

use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\ProjectMilestone;
use App\Models\User;
use App\Services\ActivityLogger;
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

        $project = InternProject::create([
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

        $project->recordHistory(
            'CREATED',
            'Proyek "' . $project->title . '" diajukan',
            'Kategori: ' . $project->category_label,
        );

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_created',
            title: ($intern->user?->name ?? 'Peserta') . ' mengajukan proyek "' . $project->title . '"',
            description: $project->category_label,
            internId: $intern->id,
            mentorId: $intern->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'q' => $project->title]),
        );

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

        $project->recordHistory(
            'UPDATED',
            $user->isIntern()
                ? 'Proyek diperbarui & diajukan ulang untuk review'
                : 'Detail proyek diperbarui oleh ' . $user->name,
        );

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_updated',
            title: 'Proyek "' . $project->title . '" diperbarui oleh ' . $user->name,
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'q' => $project->title]),
        );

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
        $internId = $project->intern_id;
        $mentorId = $project->intern?->mentor_id;
        $oldPath = $project->document_path;
        $project->delete();
        if ($oldPath) {
            self::deleteFileIfUnused($oldPath, $projectId);
        }

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_deleted',
            title: 'Proyek "' . $title . '" dihapus oleh ' . $user->name,
            internId: $internId,
            mentorId: $mentorId,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects']),
        );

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

        $eventType = match ($data['status']) {
            'APPROVED' => 'REVIEW_APPROVED',
            'REVISION' => 'REVIEW_REVISION',
            default => 'UPDATED',
        };
        $label = match ($data['status']) {
            'APPROVED' => 'disetujui',
            'REVISION' => 'dikembalikan untuk revisi',
            default => 'dikembalikan ke status menunggu review',
        };

        $project->recordHistory(
            $eventType,
            'Proyek ' . $label . ' oleh ' . $user->name,
            $data['reviewer_note'] ?? null,
        );

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_reviewed_' . strtolower($data['status']),
            title: 'Proyek "' . $project->title . '" (' . ($project->intern?->user?->name ?? 'peserta') . ') ' . $label,
            description: $data['reviewer_note'] ?? null,
            internId: $project->intern_id,
            mentorId: $user->mentorProfile->id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'filter_status' => $data['status'], 'q' => $project->title]),
        );

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek "' . $project->title . '" ' . $label . '.');
    }

    public function storeMilestone(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeMilestoneManage($user, $project);

        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
            'target_date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(array_keys(ProjectMilestone::STATUSES))],
            'progress_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $status = $data['status'] ?? 'TODO';
        $progress = $status === 'DONE'
            ? 100
            : ($status === 'TODO' ? 0 : (int) ($data['progress_percent'] ?? 50));

        $nextOrder = (int) ($project->milestones()->max('sort_order') ?? 0) + 1;

        $milestone = $project->milestones()->create([
            'title' => trim($data['title']),
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'target_date' => $data['target_date'] ?? null,
            'status' => $status,
            'progress_percent' => $progress,
            'completed_at' => $status === 'DONE' ? now() : null,
            'sort_order' => $nextOrder,
            'created_by' => $user->id,
        ]);

        $project->recordHistory(
            'MILESTONE_ADDED',
            'Milestone ditambahkan: ' . $milestone->title,
            $milestone->target_date ? 'Target: ' . $milestone->target_date->format('d M Y') : null,
        );

        ActivityLogger::record(
            category: 'MILESTONE',
            action: 'milestone_added',
            title: 'Milestone "' . $milestone->title . '" ditambahkan pada proyek "' . $project->title . '"',
            description: $milestone->target_date ? 'Target selesai: ' . $milestone->target_date->format('d M Y') : null,
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'q' => $project->title]),
        );

        return $this->redirectAfterMilestone($request, $project, 'Milestone "' . $milestone->title . '" berhasil ditambahkan.');
    }

    public function updateMilestone(Request $request, InternProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($milestone->project_id === $project->id, 404);
        $this->authorizeMilestoneManage($user, $project);

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'target_date' => ['sometimes', 'nullable', 'date'],
            'status' => ['sometimes', 'required', Rule::in(array_keys(ProjectMilestone::STATUSES))],
            'progress_percent' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $oldStatus = $milestone->status;
        $newStatus = $data['status'] ?? $milestone->status;
        $progress = array_key_exists('progress_percent', $data) && $data['progress_percent'] !== null
            ? (int) $data['progress_percent']
            : $milestone->progress_percent;

        if ($newStatus === 'DONE') {
            $progress = 100;
        } elseif ($newStatus === 'TODO' && ! array_key_exists('progress_percent', $data)) {
            $progress = 0;
        } elseif ($newStatus === 'IN_PROGRESS' && $progress === 0) {
            $progress = 50;
        }

        $milestone->update([
            'title' => array_key_exists('title', $data) ? trim($data['title']) : $milestone->title,
            'description' => array_key_exists('description', $data) ? ($data['description'] ? trim($data['description']) : null) : $milestone->description,
            'target_date' => array_key_exists('target_date', $data) ? $data['target_date'] : $milestone->target_date,
            'status' => $newStatus,
            'progress_percent' => $progress,
            'completed_at' => $newStatus === 'DONE' ? ($milestone->completed_at ?? now()) : null,
        ]);

        $becameDone = $oldStatus !== 'DONE' && $newStatus === 'DONE';
        $project->recordHistory(
            $becameDone ? 'MILESTONE_COMPLETED' : 'MILESTONE_UPDATED',
            ($becameDone ? 'Milestone selesai: ' : 'Milestone diperbarui: ') . $milestone->title . ' (' . $milestone->status_label . ' · ' . $milestone->progress_percent . '%)',
            ! empty($data['note']) ? trim($data['note']) : null,
        );

        ActivityLogger::record(
            category: 'MILESTONE',
            action: $becameDone ? 'milestone_completed' : 'milestone_updated',
            title: ($becameDone ? 'Milestone selesai: "' : 'Progres milestone "') . $milestone->title . '" (' . $milestone->progress_percent . '%) — ' . $project->title,
            description: ! empty($data['note']) ? trim($data['note']) : null,
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'q' => $project->title]),
        );

        return $this->redirectAfterMilestone($request, $project, 'Milestone "' . $milestone->title . '" diperbarui (' . $milestone->status_label . ').');
    }

    public function destroyMilestone(Request $request, InternProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($milestone->project_id === $project->id, 404);
        $this->authorizeMilestoneManage($user, $project);

        $title = $milestone->title;
        $milestone->delete();

        $project->recordHistory(
            'MILESTONE_DELETED',
            'Milestone dihapus: ' . $title,
        );

        ActivityLogger::record(
            category: 'MILESTONE',
            action: 'milestone_deleted',
            title: 'Milestone "' . $title . '" dihapus dari proyek "' . $project->title . '"',
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects', 'q' => $project->title]),
        );

        return $this->redirectAfterMilestone($request, $project, 'Milestone "' . $title . '" berhasil dihapus.');
    }

    private function redirectAfterMilestone(Request $request, InternProject $project, string $status): RedirectResponse
    {
        if ($request->input('redirect_to') === 'intern-detail') {
            return redirect()->route('dashboard.interns.show', ['intern' => $project->intern_id, 'section' => 'projects'])
                ->with('status', $status);
        }

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', $status);
    }

    private function authorizeMilestoneManage(User $user, InternProject $project): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        if ($user->isMentor() && $user->mentorProfile && $project->intern?->mentor_id === $user->mentorProfile->id) {
            return;
        }

        $this->authorizeManage($user, $project);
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
