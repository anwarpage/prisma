<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActivityLog extends Model
{
    public $timestamps = false;

    public const CATEGORIES = [
        'LOGBOOK' => 'Absen & Logbook',
        'PROJECT' => 'Proyek Akhir',
        'MILESTONE' => 'Milestone Proyek',
        'EVALUATION' => 'Evaluasi',
        'ARCHIVE' => 'Arsip Surat',
        'INTERN' => 'Peserta & Bimbingan',
    ];

    protected $fillable = [
        'actor_id',
        'intern_id',
        'mentor_id',
        'category',
        'action',
        'title',
        'description',
        'target_tab',
        'target_url',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getCategoryToneAttribute(): string
    {
        return match ($this->category) {
            'LOGBOOK' => 'ui-chip--green',
            'PROJECT' => 'ui-chip--accent',
            'MILESTONE' => 'ui-chip--sky',
            'EVALUATION' => 'ui-chip--ok',
            'ARCHIVE' => 'ui-chip--warn',
            default => '',
        };
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isKepalaBps()) {
            return $query;
        }

        if ($user->isOperationalManager()) {
            // Cegah kebocoran notifikasi Blind Review milik pembimbing lain ke Admin / Super Admin
            $ownMentorId = $user->canMentor() ? $user->mentorProfile?->id : null;

            return $query->where(function (Builder $q) use ($ownMentorId) {
                $q->where('action', '!=', 'mentor_feedback_submitted');
                if ($ownMentorId !== null) {
                    $q->orWhere('mentor_id', $ownMentorId);
                }
            });
        }

        if ($user->isMentor()) {
            $mentorId = $user->mentorProfile?->id ?? 0;

            return $query->where(function (Builder $q) use ($mentorId, $user) {
                $q->where('mentor_id', $mentorId)
                    ->orWhere('actor_id', $user->id)
                    ->orWhere(function (Builder $hq) use ($mentorId) {
                        // Mantan pembimbing tidak boleh melihat notifikasi Blind Review peserta untuk pembimbing barunya.
                        $hq->where('action', '!=', 'mentor_feedback_submitted')
                            ->whereHas('intern', fn (Builder $iq) => $iq->accessibleToMentor($mentorId));
                    });
            });
        }

        if ($user->isIntern()) {
            $internId = $user->internProfile?->id ?? 0;

            return $query->where('intern_id', $internId);
        }

        return $query->whereRaw('1 = 0');
    }

    public function scopeUnreadFor(Builder $query, User $user): Builder
    {
        $readBefore = $user->activities_read_before;

        return $query->visibleTo($user)->where(function (Builder $q) use ($user, $readBefore) {
            $q->whereExists(function ($sub) use ($user) {
                $sub->selectRaw('1')
                    ->from('activity_log_reads')
                    ->whereColumn('activity_log_reads.activity_log_id', 'activity_logs.id')
                    ->where('activity_log_reads.user_id', $user->id)
                    ->where('activity_log_reads.is_read', false);
            })->orWhere(function (Builder $subQ) use ($user, $readBefore) {
                $subQ->where(function (Builder $actorQ) use ($user) {
                    $actorQ->whereNull('activity_logs.actor_id')
                        ->orWhere('activity_logs.actor_id', '!=', $user->id);
                })
                    ->when($readBefore !== null, fn (Builder $t) => $t->where('activity_logs.created_at', '>', $readBefore))
                    ->whereNotExists(function ($sub) use ($user) {
                        $sub->selectRaw('1')
                            ->from('activity_log_reads')
                            ->whereColumn('activity_log_reads.activity_log_id', 'activity_logs.id')
                            ->where('activity_log_reads.user_id', $user->id)
                            ->where('activity_log_reads.is_read', true);
                    });
            });
        });
    }

    /**
     * @param  array<int, bool>|null  $readStatesMap
     */
    public function isReadBy(User $user, ?array $readStatesMap = null): bool
    {
        if ($readStatesMap !== null && array_key_exists($this->id, $readStatesMap)) {
            return (bool) $readStatesMap[$this->id];
        }

        if ($this->actor_id !== null && (int) $this->actor_id === (int) $user->id) {
            return true;
        }

        if ($user->activities_read_before !== null && $this->created_at && $this->created_at->lte($user->activities_read_before)) {
            return true;
        }

        return false;
    }

    public function resolvedTargetUrl(User $user): ?string
    {
        if (! empty($this->target_url)) {
            return $this->target_url;
        }

        if ($this->intern_id && ! $user->isIntern() && in_array($this->category, ['INTERN', 'EVALUATION'], true)) {
            $params = ['intern' => $this->intern_id];
            if ($this->category === 'EVALUATION') {
                $params['section'] = 'evaluations';
            }

            return route('dashboard.interns.show', $params);
        }

        if (! empty($this->target_tab)) {
            $params = ['tab' => $this->target_tab];
            if ($this->intern_id && ! $user->isIntern() && $this->target_tab === 'logbooks') {
                $params['filter_intern'] = $this->intern_id;
            }

            return route('dashboard', $params);
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function detailPayload(User $user, bool $isRead): array
    {
        $roleLabels = User::ROLE_LABELS;
        $tabLabels = [
            'overview' => 'Ringkasan',
            'interns' => 'Data Peserta',
            'mentors' => 'Data Mentor',
            'logbooks' => 'Absen & Logbook',
            'projects' => 'Proyek Akhir',
            'reviews' => 'Evaluasi',
            'archives' => 'Arsip Surat',
            'users' => 'Pengguna',
            'settings' => 'Pengaturan',
        ];

        $resolvedUrl = $this->resolvedTargetUrl($user);
        $targetLabel = $this->target_tab ? ('Buka '.($tabLabels[$this->target_tab] ?? ucfirst($this->target_tab))) : 'Buka Halaman Terkait';
        if ($resolvedUrl && str_contains($resolvedUrl, '/dashboard/interns/')) {
            $targetLabel = 'Buka Detail Peserta';
        }

        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'category_label' => $this->category_label,
            'category_tone' => $this->category_tone,
            'action' => $this->action,
            'actor_name' => $this->actor?->name ?? 'Sistem PRISMA',
            'actor_role' => $this->actor ? ($roleLabels[$this->actor->role] ?? $this->actor->role) : 'Otomatis',
            'intern_name' => $this->intern?->user?->name,
            'mentor_name' => $this->mentor?->user?->name,
            'created_at_formatted' => $this->created_at?->locale('id')->translatedFormat('l, d F Y · H:i') ?? '-',
            'created_at_human' => $this->created_at?->diffForHumans() ?? '',
            'is_read' => $isRead,
            'target_url' => $resolvedUrl,
            'target_tab' => $this->target_tab,
            'target_label' => $targetLabel,
            'toggle_url' => route('dashboard.activities.read', $this),
        ];
    }
}
