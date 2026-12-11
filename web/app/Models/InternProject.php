<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class InternProject extends Model
{
    public const CATEGORIES = [
        'APLIKASI_WEB' => 'Aplikasi / Web',
        'ANALISIS_DATA' => 'Analisis Data',
        'DASHBOARD_BI' => 'Dashboard / BI',
        'OTOMASI_SCRIPT' => 'Otomasi / Script',
        'DESAIN_INFOGRAFIS' => 'Desain / Infografis',
        'KAJIAN_LAPORAN' => 'Kajian / Laporan',
        'LAINNYA' => 'Lainnya',
    ];

    public const STATUSES = [
        'SUBMITTED' => 'Menunggu Review',
        'REVISION' => 'Perlu Revisi',
        'APPROVED' => 'Disetujui',
    ];

    protected $fillable = [
        'intern_id',
        'title',
        'category',
        'description',
        'tech_stack',
        'repo_url',
        'demo_url',
        'document_path',
        'status',
        'reviewer_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'tech_stack' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ProjectHistory::class, 'project_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function recordHistory(
        string $eventType,
        string $title,
        ?string $note = null,
        ?array $meta = null,
        ?User $actor = null
    ): ProjectHistory {
        return $this->histories()->create([
            'actor_id' => ($actor ?? Auth::user())?->id,
            'event_type' => $eventType,
            'title' => $title,
            'note' => $note,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }

    public function getMilestoneProgressAttribute(): array
    {
        $items = $this->relationLoaded('milestones') ? $this->milestones : $this->milestones()->get();
        $total = $items->count();
        $done = $items->where('status', 'DONE')->count();
        $inProgress = $items->where('status', 'IN_PROGRESS')->count();
        $overdue = $items->filter(fn (ProjectMilestone $m) => $m->is_overdue)->count();
        $percent = $total > 0
            ? (int) round($items->avg(fn (ProjectMilestone $m) => $m->status === 'DONE' ? 100 : (int) $m->progress_percent))
            : 0;

        return [
            'total' => $total,
            'done' => $done,
            'in_progress' => $inProgress,
            'overdue' => $overdue,
            'percent' => $percent,
        ];
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function getStatusToneAttribute(): string
    {
        return match ($this->status) {
            'APPROVED' => 'ui-chip--ok',
            'REVISION' => 'ui-chip--danger',
            default => 'ui-chip--warn',
        };
    }

    public function payload(User $viewer): array
    {
        $intern = $this->intern;
        $canManage = $viewer->isSuperAdmin()
            || ($viewer->isIntern()
                && $viewer->internProfile?->id === $this->intern_id
                && $intern?->has_project
                && $intern?->status === 'ACTIVE'
                && ! $intern?->is_locked);
        $canReview = $viewer->isMentor()
            && $viewer->mentorProfile
            && $intern?->mentor_id === $viewer->mentorProfile->id;

        $milestones = $this->relationLoaded('milestones')
            ? $this->milestones->map(fn (ProjectMilestone $m) => $m->toPayload())->values()->all()
            : [];
        $histories = $this->relationLoaded('histories')
            ? $this->histories->map(fn (ProjectHistory $h) => $h->toPayload())->values()->all()
            : [];

        return [
            'id' => $this->id,
            'intern_id' => $this->intern_id,
            'intern_name' => $intern?->user?->name ?? '-',
            'institution' => $intern?->institution?->canonical_name ?? '-',
            'mentor_name' => $intern?->mentor?->user?->name ?? 'Belum ditetapkan',
            'division' => $intern?->mentor?->bps_division ?? '-',
            'title' => $this->title,
            'category' => $this->category,
            'category_label' => $this->category_label,
            'description' => $this->description,
            'tech_stack' => $this->tech_stack ?? [],
            'tech_stack_raw' => implode(', ', $this->tech_stack ?? []),
            'repo_url' => $this->repo_url,
            'demo_url' => $this->demo_url,
            'has_document' => (bool) $this->document_path,
            'doc_preview_url' => $this->document_path ? route('dashboard.archives.preview', ['type' => 'project', 'id' => $this->id]) : null,
            'doc_download_url' => $this->document_path ? route('dashboard.archives.download', ['type' => 'project', 'id' => $this->id]) : null,
            'status' => $this->status,
            'status_label' => $this->status_label,
            'status_tone' => $this->status_tone,
            'reviewer_note' => $this->reviewer_note,
            'reviewer_name' => $this->reviewer?->name,
            'reviewed_at_label' => $this->reviewed_at?->format('d M Y H:i'),
            'updated_at_label' => $this->updated_at?->format('d M Y'),
            'can_manage' => $canManage,
            'can_review' => $canReview,
            'can_manage_milestones' => $canManage || $canReview,
            'milestone_progress' => $this->milestone_progress,
            'milestones' => $milestones,
            'histories' => $histories,
            'milestone_store_url' => route('dashboard.projects.milestones.store', $this),
            'update_url' => route('dashboard.projects.update', $this),
            'delete_url' => route('dashboard.projects.destroy', $this),
            'review_url' => route('dashboard.projects.review', $this),
        ];
    }
}
