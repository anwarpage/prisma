<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyEvaluation extends Model
{
    protected $fillable = [
        'intern_id',
        'mentor_id',
        'period_number',
        'period_start',
        'period_end',
        'score_avg',
        'grade_summary',
        'comment_text',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'period_number' => 'integer',
            'period_start' => 'date',
            'period_end' => 'date',
            'score_avg' => 'float',
            'submitted_at' => 'datetime',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function scores(): HasMany
    {
        return $this->hasMany(MonthlyEvaluationScore::class, 'monthly_evaluation_id')
            ->orderByRaw("CASE WHEN aspect_scope_snapshot = 'GLOBAL' THEN 0 ELSE 1 END")
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Scope dasar RBAC tanpa eager-load berat (dipakai oleh Ringkasan & Evaluasi). */
    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->canViewAllOfficeData()) {
            return $query;
        }

        if ($user->isMentor()) {
            $mentorId = $user->mentorProfile?->id ?? 0;

            return $query->where(function (Builder $q) use ($mentorId) {
                $q->where('mentor_id', $mentorId)
                    ->orWhereHas('intern', fn (Builder $iq) => $iq->where('mentor_id', $mentorId));
            });
        }

        if ($user->isIntern()) {
            return $query->whereHas('intern', fn (Builder $q) => $q->where('user_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    /** Strict Server-Side RBAC Scope */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->scopeAccessibleTo($query, $user)
            ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'mentor.user:id,name', 'mentor.division:id,name', 'scores'])
            ->latest('submitted_at');
    }
}
