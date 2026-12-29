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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProjectController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isOperationalManager() || $user->isIntern(), 403, 'Hanya peserta aktif atau pengelola magang yang dapat menambahkan proyek.');

        $ownIntern = null;
        if ($user->isIntern()) {
            $ownIntern = $user->internProfile;
            abort_unless($ownIntern && $ownIntern->status === 'ACTIVE' && ! $ownIntern->is_locked, 403, 'Proyek hanya bisa ditambahkan selama masa magang aktif.');
        }

        $data = $this->validateProject($request, $user, existingProject: null);
        $memberRows = $this->resolveMemberRows($data, $user, $ownIntern, existingProject: null);
        $leadInternId = (int) $memberRows[0]['intern_id'];
        $leadIntern = InternProfile::with('user:id,name')->findOrFail($leadInternId);

        $docPath = null;
        $docName = null;
        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $docPath = $file->store('private/pdfs', 'local');
            $docName = self::cleanDocumentName($file->getClientOriginalName());
        }

        $links = $data['resolved_links'];

        try {
            $project = DB::transaction(function () use ($leadIntern, $data, $links, $docPath, $docName, $memberRows): InternProject {
                $project = InternProject::create([
                    'intern_id' => $leadIntern->id,
                    'title' => trim($data['title']),
                    'category' => $data['category'] ?? 'LAINNYA',
                    'description' => trim($data['description']),
                    'tech_stack' => self::parseTechStack($data['tech_stack_raw'] ?? null),
                    'links' => $links,
                    'repo_url' => $links[0]['url'] ?? null,
                    'demo_url' => $links[1]['url'] ?? null,
                    'document_path' => $docPath,
                    'document_name' => $docName,
                    'status' => 'PUBLISHED',
                ]);

                $this->syncMembers($project, $memberRows);

                return $project;
            });
        } catch (\Throwable $e) {
            if ($docPath && Storage::disk('local')->exists($docPath)) {
                Storage::disk('local')->delete($docPath);
            }

            throw $e;
        }

        $teamSuffix = count($memberRows) > 1 ? ' · Tim '.count($memberRows).' orang' : '';
        $project->recordHistory(
            'CREATED',
            'Proyek "'.$project->title.'" ditambahkan',
            $project->category_label.' · '.count($links).' tautan'.($docPath ? ' + PDF' : '').$teamSuffix,
        );

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_created',
            title: ($leadIntern->user?->name ?? 'Peserta').' menambahkan proyek "'.$project->title.'"',
            description: $project->category_label.$teamSuffix,
            internId: $leadIntern->id,
            mentorId: $leadIntern->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard.projects.show', $project),
        );

        return redirect()->route('dashboard.projects.show', $project)
            ->with('status', 'Proyek "'.$project->title.'" berhasil disimpan.');
    }

    public function update(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $project->loadMissing('members');
        abort_unless($project->canBeEditedBy($user), 403, 'Anda hanya dapat mengubah proyek yang Anda ikuti selama masa magang aktif.');

        $ownIntern = $user->isIntern() ? $user->internProfile : null;
        $hasMembersPayload = $request->has('members') || $request->filled('intern_id');
        $data = $this->validateProject($request, $user, existingProject: $project);
        $memberRows = $hasMembersPayload
            ? $this->resolveMemberRows($data, $user, $ownIntern, existingProject: $project)
            : null;

        $links = $data['resolved_links'];

        $updates = [
            'title' => trim($data['title']),
            'category' => $data['category'] ?? ($project->category ?: 'LAINNYA'),
            'description' => trim($data['description']),
            'tech_stack' => self::parseTechStack($data['tech_stack_raw'] ?? null),
            'links' => $links,
            'repo_url' => $links[0]['url'] ?? null,
            'demo_url' => $links[1]['url'] ?? null,
        ];

        if ($memberRows !== null) {
            $leadRow = collect($memberRows)->firstWhere('is_lead', true) ?? $memberRows[0];
            $updates['intern_id'] = (int) $leadRow['intern_id'];
        }

        $oldPath = $project->document_path;
        $newDocPath = null;
        $shouldDeleteOld = false;

        if ($request->boolean('remove_document') && $oldPath) {
            $updates['document_path'] = null;
            $updates['document_name'] = null;
            $shouldDeleteOld = true;
        }

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $newDocPath = $file->store('private/pdfs', 'local');
            $updates['document_path'] = $newDocPath;
            $updates['document_name'] = self::cleanDocumentName($file->getClientOriginalName());
            $shouldDeleteOld = (bool) $oldPath;
        }

        try {
            DB::transaction(function () use ($project, $updates, $memberRows): void {
                $project->update($updates);
                if ($memberRows !== null) {
                    $this->syncMembers($project, $memberRows);
                }
            });
        } catch (\Throwable $e) {
            if ($newDocPath && Storage::disk('local')->exists($newDocPath)) {
                Storage::disk('local')->delete($newDocPath);
            }

            throw $e;
        }

        if ($shouldDeleteOld && $oldPath) {
            self::deleteFileIfUnused($oldPath, $project->id);
        }

        $leadMentorId = InternProfile::whereKey($project->intern_id)->value('mentor_id');
        $project->recordHistory('UPDATED', 'Detail proyek diperbarui oleh '.$user->name);

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_updated',
            title: 'Proyek "'.$project->title.'" diperbarui oleh '.$user->name,
            internId: $project->intern_id,
            mentorId: $leadMentorId ? (int) $leadMentorId : null,
            targetTab: 'projects',
            targetUrl: route('dashboard.projects.show', $project),
        );

        return redirect()->route('dashboard.projects.show', $project)
            ->with('status', 'Perubahan proyek "'.$project->title.'" berhasil disimpan.');
    }

    public function destroy(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $project->loadMissing('members');
        abort_unless($project->canBeDeletedBy($user), 403, 'Hanya koordinator proyek atau pengelola magang yang dapat menghapus proyek ini.');

        $confirmTitle = trim((string) $request->input('confirm_title', ''));
        if ($confirmTitle === '' || $confirmTitle !== trim((string) $project->title)) {
            throw ValidationException::withMessages([
                'confirm_title' => 'Ketik judul proyek "'.$project->title.'" dengan persis untuk mengonfirmasi penghapusan.',
            ]);
        }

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
            title: 'Proyek "'.$title.'" dihapus oleh '.$user->name,
            internId: $internId,
            mentorId: $mentorId,
            targetTab: 'projects',
            targetUrl: route('dashboard', ['tab' => 'projects']),
        );

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Proyek "'.$title.'" berhasil dihapus.');
    }

    public function storeMilestone(Request $request, InternProject $project): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $project->loadMissing('members.mentor', 'intern.mentor');
        abort_unless($project->canManageMilestonesBy($user), 403, 'Anda tidak berwenang menambah catatan diskusi pada proyek ini.');

        $data = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'note_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date'],
        ], [
            'title.required' => 'Tuliskan topik atau ringkasan singkat catatan diskusi.',
            'title.min' => 'Topik catatan minimal 3 karakter.',
        ]);

        $noteDate = $data['note_date'] ?? $data['target_date'] ?? today()->toDateString();
        $nextOrder = (int) ($project->milestones()->max('sort_order') ?? 0) + 1;

        $note = $project->milestones()->create([
            'title' => trim($data['title']),
            'description' => ! empty($data['description']) ? trim($data['description']) : null,
            'note_date' => $noteDate,
            'target_date' => $noteDate,
            'status' => 'DONE',
            'progress_percent' => 100,
            'completed_at' => now(),
            'sort_order' => $nextOrder,
            'created_by' => $user->id,
        ]);

        $project->recordHistory(
            'NOTE_ADDED',
            'Catatan diskusi ditambahkan: '.$note->title,
            $note->description ? mb_substr($note->description, 0, 180) : null,
        );

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_note_added',
            title: $user->name.' menulis catatan "'.$note->title.'" pada proyek "'.$project->title.'"',
            description: $note->description ? mb_substr($note->description, 0, 140) : null,
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard.projects.show', $project),
        );

        return $this->redirectAfterMilestone($request, $project, 'Catatan diskusi berhasil ditambahkan.');
    }

    public function updateMilestone(Request $request, InternProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($milestone->project_id === $project->id, 404);
        $project->loadMissing('members.mentor', 'intern.mentor');
        abort_unless($milestone->canBeEditedBy($user, $project), 403, 'Anda hanya dapat mengubah catatan diskusi yang Anda tulis sendiri.');

        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'min:3', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'note_date' => ['sometimes', 'nullable', 'date'],
            'target_date' => ['sometimes', 'nullable', 'date'],
        ]);

        $resolvedDate = array_key_exists('note_date', $data)
            ? ($data['note_date'] ?: today()->toDateString())
            : (array_key_exists('target_date', $data) ? ($data['target_date'] ?: $milestone->note_date) : $milestone->note_date);

        $milestone->update([
            'title' => array_key_exists('title', $data) ? trim($data['title']) : $milestone->title,
            'description' => array_key_exists('description', $data) ? ($data['description'] ? trim($data['description']) : null) : $milestone->description,
            'note_date' => $resolvedDate,
            'target_date' => $resolvedDate,
        ]);

        $project->recordHistory('NOTE_UPDATED', 'Catatan diskusi diperbarui: '.$milestone->title);

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_note_updated',
            title: $user->name.' memperbarui catatan "'.$milestone->title.'" — '.$project->title,
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard.projects.show', $project),
        );

        return $this->redirectAfterMilestone($request, $project, 'Catatan diskusi berhasil diperbarui.');
    }

    public function destroyMilestone(Request $request, InternProject $project, ProjectMilestone $milestone): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($milestone->project_id === $project->id, 404);
        $project->loadMissing('members.mentor', 'intern.mentor');
        abort_unless($milestone->canBeEditedBy($user, $project), 403, 'Anda hanya dapat menghapus catatan diskusi yang Anda tulis sendiri.');

        $title = $milestone->title;
        $milestone->delete();

        $project->recordHistory('NOTE_DELETED', 'Catatan diskusi dihapus: '.$title);

        ActivityLogger::record(
            category: 'PROJECT',
            action: 'project_note_deleted',
            title: 'Catatan diskusi "'.$title.'" dihapus dari proyek "'.$project->title.'"',
            internId: $project->intern_id,
            mentorId: $project->intern?->mentor_id,
            targetTab: 'projects',
            targetUrl: route('dashboard.projects.show', $project),
        );

        return $this->redirectAfterMilestone($request, $project, 'Catatan diskusi berhasil dihapus.');
    }

    private function redirectAfterMilestone(Request $request, InternProject $project, string $status): RedirectResponse
    {
        if ($request->input('redirect_to') === 'intern-detail') {
            return redirect()->route('dashboard.interns.show', ['intern' => $project->intern_id, 'section' => 'projects'])
                ->with('status', $status);
        }

        return redirect()->route('dashboard.projects.show', $project)
            ->with('status', $status);
    }

    /**
     * Validasi proyek dengan kategori, tautan dinamis (min. 1), dan daftar anggota tim opsional.
     *
     * @return array<string, mixed>
     */
    private function validateProject(Request $request, User $user, ?InternProject $existingProject): array
    {
        $rawLinks = $request->input('links');
        $normalizedLinks = [];

        if (is_array($rawLinks)) {
            foreach ($rawLinks as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $label = trim((string) ($item['label'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));
                if ($label === '' && $url === '') {
                    continue;
                }
                $normalizedLinks[] = [
                    'label' => $label,
                    'url' => $url,
                ];
            }
        } else {
            // Kompatibilitas payload legacy (repo_url / demo_url)
            $repo = trim((string) $request->input('repo_url', ''));
            $demo = trim((string) $request->input('demo_url', ''));
            if ($repo !== '') {
                $normalizedLinks[] = ['label' => 'GitHub / Repositori', 'url' => $repo];
            }
            if ($demo !== '') {
                $normalizedLinks[] = ['label' => 'Demo / Presentasi', 'url' => $demo];
            }
        }

        $rawMembers = $request->input('members');
        $normalizedMembers = [];
        if (is_array($rawMembers)) {
            foreach ($rawMembers as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $iid = (int) ($row['intern_id'] ?? 0);
                if ($iid <= 0) {
                    continue;
                }
                $normalizedMembers[] = [
                    'intern_id' => $iid,
                    'role_name' => trim((string) ($row['role_name'] ?? '')),
                ];
            }
        }

        $request->merge([
            'links' => $normalizedLinks,
            'members' => $normalizedMembers,
        ]);

        $requireOwner = $existingProject === null && $user->isOperationalManager() && $normalizedMembers === [];

        $data = $request->validate([
            'intern_id' => [$requireOwner ? 'required' : 'nullable', 'exists:intern_profiles,id'],
            'members' => ['nullable', 'array', 'max:12'],
            'members.*.intern_id' => ['required', 'integer', 'exists:intern_profiles,id'],
            'members.*.role_name' => ['nullable', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', Rule::in(array_keys(InternProject::CATEGORIES))],
            'description' => ['required', 'string', 'max:4000'],
            'tech_stack_raw' => ['nullable', 'string', 'max:300'],
            'links' => ['required', 'array', 'min:1', 'max:10'],
            'links.*.label' => ['required', 'string', 'max:80'],
            'links.*.url' => ['required', 'url:http,https', 'max:500'],
            'repo_url' => ['nullable', 'url:http,https', 'max:500'],
            'demo_url' => ['nullable', 'url:http,https', 'max:500'],
            'document_file' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'remove_document' => ['nullable', 'boolean'],
        ], [
            'intern_id.required' => 'Pilih minimal 1 peserta untuk proyek ini.',
            'members.max' => 'Maksimal 12 anggota per proyek.',
            'links.required' => 'Tambahkan minimal 1 tautan lampiran proyek (misalnya GitHub, Demo YouTube, atau Google Drive).',
            'links.min' => 'Tambahkan minimal 1 tautan lampiran proyek.',
            'links.*.label.required' => 'Isi nama/label untuk setiap tautan lampiran.',
            'links.*.url.required' => 'Isi URL untuk setiap tautan lampiran.',
            'links.*.url.url' => 'Setiap tautan lampiran harus berupa URL http:// atau https:// yang valid.',
        ]);

        $data['resolved_links'] = array_values(array_map(
            fn (array $item) => [
                'label' => trim($item['label']),
                'url' => trim($item['url']),
            ],
            $data['links']
        ));

        return $data;
    }

    /**
     * Normalisasi dan validasi aturan keanggotaan tim (menjaga koordinator & mencegah penambahan alumni oleh peserta).
     *
     * @param  array<string, mixed>  $data
     * @return list<array{intern_id: int, role_name: ?string, is_lead: bool}>
     */
    private function resolveMemberRows(array $data, User $user, ?InternProfile $ownIntern, ?InternProject $existingProject): array
    {
        $raw = $data['members'] ?? [];
        $unique = [];
        foreach ($raw as $row) {
            $iid = (int) $row['intern_id'];
            if (isset($unique[$iid])) {
                continue;
            }
            $role = trim((string) ($row['role_name'] ?? ''));
            $unique[$iid] = [
                'intern_id' => $iid,
                'role_name' => $role !== '' ? $role : null,
                'is_lead' => false,
            ];
        }

        if ($user->isIntern() && $ownIntern) {
            $leadId = $existingProject ? (int) $existingProject->intern_id : (int) $ownIntern->id;
            $existingMemberIds = $existingProject
                ? $existingProject->members->pluck('id')->push($existingProject->intern_id)->map(fn ($v) => (int) $v)->unique()->all()
                : [];

            // Pastikan diri sendiri tetap ada di tim
            if (! isset($unique[(int) $ownIntern->id])) {
                $unique[(int) $ownIntern->id] = [
                    'intern_id' => (int) $ownIntern->id,
                    'role_name' => null,
                    'is_lead' => (int) $ownIntern->id === $leadId,
                ];
            }

            // Jika non-lead mengedit proyek tim, pastikan koordinator lama tidak terhapus
            if ($existingProject && ! isset($unique[$leadId])) {
                $oldLeadPivot = $existingProject->members->firstWhere('id', $leadId)?->pivot;
                $unique[$leadId] = [
                    'intern_id' => $leadId,
                    'role_name' => $oldLeadPivot?->role_name ?: null,
                    'is_lead' => true,
                ];
            }

            // Anggota baru yang ditambahkan oleh peserta harus peserta magang yang masih aktif
            $newlyAddedIds = array_values(array_diff(array_keys($unique), $existingMemberIds, [(int) $ownIntern->id]));
            if ($newlyAddedIds !== []) {
                $activeCount = InternProfile::activeNow()->whereIn('id', $newlyAddedIds)->count();
                if ($activeCount !== count($newlyAddedIds)) {
                    throw ValidationException::withMessages([
                        'members' => 'Rekan tim yang ditambahkan harus peserta magang yang sedang aktif.',
                    ]);
                }
            }

            // Tempatkan lead di urutan pertama
            $ordered = [];
            if (isset($unique[$leadId])) {
                $lead = $unique[$leadId];
                $lead['is_lead'] = true;
                $ordered[] = $lead;
                unset($unique[$leadId]);
            }
            foreach ($unique as $entry) {
                $entry['is_lead'] = false;
                $ordered[] = $entry;
            }

            return $ordered;
        }

        // Pengelola magang (Admin / Super Admin)
        if ($unique === [] && ! empty($data['intern_id'])) {
            $iid = (int) $data['intern_id'];
            $unique[$iid] = [
                'intern_id' => $iid,
                'role_name' => null,
                'is_lead' => true,
            ];
        }

        if ($unique === []) {
            throw ValidationException::withMessages([
                'members' => 'Pilih minimal 1 peserta untuk proyek ini.',
            ]);
        }

        $ordered = array_values($unique);
        $ordered[0]['is_lead'] = true;

        return $ordered;
    }

    /**
     * @param  list<array{intern_id: int, role_name: ?string, is_lead: bool}>  $memberRows
     */
    private function syncMembers(InternProject $project, array $memberRows): void
    {
        $syncData = [];
        foreach (array_values($memberRows) as $idx => $row) {
            $syncData[(int) $row['intern_id']] = [
                'role_name' => $row['role_name'],
                'is_lead' => (bool) $row['is_lead'],
                'sort_order' => $idx + 1,
            ];
        }
        $project->members()->sync($syncData);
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

    private static function cleanDocumentName(string $originalName): string
    {
        $base = trim(basename($originalName));

        return $base !== '' ? mb_substr($base, 0, 200) : 'User-Guide.pdf';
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
