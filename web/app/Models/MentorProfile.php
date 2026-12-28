<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MentorProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nip',
        'division_id',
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

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'division_id');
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

    public function scopeEligibleMentors(Builder $query): Builder
    {
        return $query->whereHas('user', fn (Builder $q) => $q
            ->where('is_active', true)
            ->where(fn (Builder $rq) => $rq
                ->where('role', User::ROLE_MENTOR)
                ->orWhere(fn (Builder $dh) => $dh
                    ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
                    ->where('is_mentor_active', true))));
    }

    public function getDivisionNameAttribute(): string
    {
        return $this->division?->name ?? ($this->bps_division ?: 'Belum ditetapkan');
    }

    /** Validasi bahwa mentor_id merujuk ke pembimbing aktif (MENTOR murni atau Dual-Hat ADMIN/SUPER_ADMIN). */
    public static function activeMentorRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            $ok = self::whereKey($value)->eligibleMentors()->exists();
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
            'division_id' => $this->division_id,
            'division' => $this->division_name,
            'position' => $this->position,
            'last_education' => $this->last_education,
            'expertise_tags' => $this->expertise_tags ?? [],
            'role_label' => $this->user->shortRoleLabel(),
            'is_dual_hat' => $this->user->isDualHatMentor(),
        ];
    }
}
