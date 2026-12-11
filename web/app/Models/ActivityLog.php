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
        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isMentor()) {
            $mentorId = $user->mentorProfile?->id ?? 0;

            return $query->where(function (Builder $q) use ($mentorId, $user) {
                $q->where('mentor_id', $mentorId)
                    ->orWhere('actor_id', $user->id)
                    ->orWhereHas('intern', fn (Builder $iq) => $iq->accessibleToMentor($mentorId));
            });
        }

        if ($user->isIntern()) {
            $internId = $user->internProfile?->id ?? 0;

            return $query->where('intern_id', $internId);
        }

        return $query->whereRaw('1 = 0');
    }
}
