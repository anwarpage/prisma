<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMilestone extends Model
{
    public const STATUSES = [
        'TODO' => 'Belum Mulai',
        'IN_PROGRESS' => 'Sedang Dikerjakan',
        'DONE' => 'Selesai',
    ];

    protected $fillable = [
        'project_id',
        'title',
        'description',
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

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return match ($this->status) {
            'DONE' => 'ui-chip--ok',
            'IN_PROGRESS' => 'ui-chip--sky',
            default => '',
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'DONE'
            && $this->target_date !== null
            && $this->target_date->lt(today());
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'title' => $this->title,
            'description' => $this->description,
            'target_date' => $this->target_date?->toDateString(),
            'target_date_label' => $this->target_date?->format('d M Y'),
            'status' => $this->status,
            'status_label' => $this->status_label,
            'status_tone' => $this->status_tone,
            'progress_percent' => $this->progress_percent,
            'is_overdue' => $this->is_overdue,
            'completed_at_label' => $this->completed_at?->format('d M Y H:i'),
            'update_url' => route('dashboard.projects.milestones.update', [$this->project_id, $this->id]),
            'delete_url' => route('dashboard.projects.milestones.destroy', [$this->project_id, $this->id]),
        ];
    }
}
