<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    protected $fillable = [
        'intern_id',
        'mentor_id',
        'direction',
        'rating_overall',
        'rubric_scores',
        'comment_text',
        'ai_sentiment',
        'ai_keywords',
    ];

    protected function casts(): array
    {
        return [
            'rating_overall' => 'integer',
            'rubric_scores' => 'array',
            'ai_keywords' => 'array',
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

    /**
     * SEC-01 & FR-REV-03: Strict Server-Side RBAC Scope
     */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role === 'SUPER_ADMIN') {
            return $query->with(['intern.user', 'intern.institution', 'intern.major', 'mentor.user'])->latest();
        }

        if ($user->role === 'MENTOR') {
            return $query->whereHas('mentor', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['intern.user', 'intern.institution', 'intern.major', 'mentor.user'])->latest();
        }

        if ($user->role === 'INTERN') {
            return $query->whereHas('intern', function (Builder $q) use ($user) {
                $q->where('user_id', $user->id);
            })->with(['intern.user', 'intern.institution', 'intern.major', 'mentor.user'])->latest();
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * FR-REV-04: Blind Review Check — Partner's review is unlocked only if SUPER_ADMIN,
     * authored by the current role, or BOTH parties have submitted their review for that intern_id.
     */
    public function isUnlockedFor(User $user, ?int $pairCount = null): bool
    {
        if ($user->role === 'SUPER_ADMIN') {
            return true;
        }

        $bothSubmitted = ($pairCount ?? static::where('intern_id', $this->intern_id)->count()) >= 2;

        return match ($user->role) {
            'MENTOR' => $this->mentor?->user_id === $user->id
                && ($this->direction === 'MENTOR_TO_INTERN' || $bothSubmitted),
            'INTERN' => $this->intern?->user_id === $user->id
                && ($this->direction === 'INTERN_TO_MENTOR' || $bothSubmitted),
            default => false,
        };
    }
}
