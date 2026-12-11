<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MentorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'bps_division',
        'position',
        'last_education',
        'expertise_tags',
        'profile_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'expertise_tags' => 'array',
            'profile_completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function interns(): HasMany
    {
        return $this->hasMany(InternProfile::class, 'mentor_id');
    }

    public function mentorHistories(): HasMany
    {
        return $this->hasMany(InternMentorHistory::class, 'mentor_id')->orderByDesc('assigned_at');
    }

    public function monthlyEvaluations(): HasMany
    {
        return $this->hasMany(MonthlyEvaluation::class, 'mentor_id');
    }

    public function mentorFeedbacks(): HasMany
    {
        return $this->hasMany(MentorFeedback::class, 'mentor_id');
    }

    public function curriculumAspects(): HasMany
    {
        return $this->hasMany(EvaluationAspect::class, 'mentor_id')
            ->where('scope', EvaluationAspect::SCOPE_CURRICULUM)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /** Validasi bahwa mentor_id merujuk ke akun pembimbing aktif (bukan Super Admin promosi atau nonaktif). */
    public static function activeMentorRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $ok = self::whereKey($value)
                ->whereHas('user', fn ($q) => $q->where('role', 'MENTOR')->where('is_active', true))
                ->exists();
            if (! $ok) {
                $fail('Pembimbing yang dipilih tidak aktif atau tidak berstatus pembimbing.');
            }
        };
    }

    /** Data profil pembimbing yang aman ditampilkan ke peserta & staf (tanpa data privat). */
    public function detailPayload(): array
    {
        return [
            'name' => $this->user->name,
            'email' => $this->user->email,
            'phone' => $this->user->phone,
            'photo_url' => $this->user->photo_url,
            'nip' => $this->nip,
            'division' => $this->bps_division,
            'position' => $this->position,
            'last_education' => $this->last_education,
            'expertise_tags' => $this->expertise_tags ?? [],
        ];
    }
}
