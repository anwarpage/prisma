<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMilestone extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'description',
        'note_date',
        'target_date',
        'status',
        'progress_percent',
        'completed_at',
        'sort_order',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'note_date' => 'date',
            'target_date' => 'date',
            'progress_percent' => 'integer',
            'sort_order' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternProject::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getEffectiveDateAttribute(): ?Carbon
    {
        return $this->note_date ?? $this->target_date ?? $this->created_at;
    }

    public function getAuthorRoleLabelAttribute(): string
    {
        $role = $this->creator?->role;

        return match (true) {
            $role === User::ROLE_MENTOR => 'Pembimbing',
            in_array($role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true) => 'Pengelola',
            $role === User::ROLE_KEPALA_BPS => 'Kepala BPS',
            default => 'Peserta',
        };
    }

    public function isMentorNote(): bool
    {
        return in_array($this->creator?->role, [User::ROLE_MENTOR, User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN], true);
    }

    /** Hanya penulis catatan sendiri (yang masih aktif berwenang) atau Admin/Super Admin yang dapat mengubah/menghapus catatan. */
    public function canBeEditedBy(User $viewer, ?InternProject $project = null): bool
    {
        if ($viewer->isOperationalManager()) {
            return true;
        }

        $proj = $project ?? $this->project;
        if (! $proj || ! $proj->canManageMilestonesBy($viewer)) {
            return false;
        }

        return $this->created_by !== null && (int) $this->created_by === (int) $viewer->id;
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'title' => $this->title,
            'description' => $this->description,
            'note_date' => $this->effective_date?->toDateString(),
            'note_date_label' => $this->effective_date?->locale('id')->translatedFormat('d M Y'),
            'author_name' => $this->creator?->name ?? 'Peserta',
            'author_role' => $this->author_role_label,
            'update_url' => route('dashboard.projects.milestones.update', [$this->project_id, $this->id]),
            'delete_url' => route('dashboard.projects.milestones.destroy', [$this->project_id, $this->id]),
        ];
    }
}
