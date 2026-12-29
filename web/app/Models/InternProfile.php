<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InternProfile extends Model
{
    public const TRACKS = ['KAMPUS_MANDIRI' => 'Magang Mandiri', 'MAGANGHUB_KEMNAKER' => 'Program Pemagangan Nasional'];

    protected static function booted(): void
    {
        static::created(function (InternProfile $intern) {
            if ($intern->mentor_id) {
                $intern->syncMentorHistory(null, (int) $intern->mentor_id);
            }
        });

        static::updated(function (InternProfile $intern) {
            if ($intern->wasChanged('mentor_id')) {
                $oldMentorId = $intern->getOriginal('mentor_id');
                $newMentorId = $intern->mentor_id;
                $intern->syncMentorHistory(
                    $oldMentorId !== null ? (int) $oldMentorId : null,
                    $newMentorId !== null ? (int) $newMentorId : null
                );
            }
        });
    }

    public function syncMentorHistory(?int $oldMentorId, ?int $newMentorId): void
    {
        if ($oldMentorId === $newMentorId) {
            return;
        }

        if ($oldMentorId !== null) {
            InternMentorHistory::where('intern_id', $this->id)
                ->where('mentor_id', $oldMentorId)
                ->whereNull('unassigned_at')
                ->update(['unassigned_at' => now()]);
        }

        if ($newMentorId !== null) {
            $alreadyOpen = InternMentorHistory::where('intern_id', $this->id)
                ->where('mentor_id', $newMentorId)
                ->whereNull('unassigned_at')
                ->exists();

            if (! $alreadyOpen) {
                InternMentorHistory::create([
                    'intern_id' => $this->id,
                    'mentor_id' => $newMentorId,
                    'assigned_at' => now(),
                ]);
            }
        }
    }

    protected $fillable = [
        'user_id',
        'nim_nisn',
        'institution_id',
        'major_id',
        'mentor_id',
        'admission_track',
        'photo_path',
        'phone',
        'gender',
        'birth_place',
        'birth_date',
        'semester',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'supervisor_name',
        'supervisor_contact',
        'start_date',
        'end_date',
        'duration_days',
        'cv_file_path',
        'ai_match_score',
        'project_title',
        'project_description',
        'project_url_or_file',
        'has_project',
        'status',
        'submitted_at',
        'project_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_days' => 'integer',
            'semester' => 'integer',
            'ai_match_score' => 'float',
            'has_project' => 'boolean',
            'submitted_at' => 'datetime',
            'project_approved_at' => 'datetime',
        ];
    }

    public function getTrackLabelAttribute(): string
    {
        return self::TRACKS[$this->admission_track] ?? $this->admission_track;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }
        if (str_starts_with($this->photo_path, 'private/photos/')) {
            return route('dashboard.photos.show', ['type' => 'intern', 'id' => $this->id]);
        }

        return str_starts_with($this->photo_path, 'http') || str_starts_with($this->photo_path, 'data:')
            ? $this->photo_path
            : asset($this->photo_path);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function major(): BelongsTo
    {
        return $this->belongsTo(Major::class);
    }

    public function letters(): BelongsToMany
    {
        return $this->belongsToMany(InternshipLetter::class, 'intern_letter');
    }

    // Peserta aktif: berstatus ACTIVE dan tanggal selesai belum lewat
    public function getIsCurrentAttribute(): bool
    {
        return $this->status === 'ACTIVE' && (! $this->end_date || $this->end_date->gte(today()));
    }

    // Alumni tetap bisa login untuk membaca riwayat, tetapi seluruh aksi ubah data dikunci
    public function getIsLockedAttribute(): bool
    {
        return ! $this->is_current;
    }

    public const STAGES = [
        'active' => 'Aktif',
        'alumni' => 'Alumni',
    ];

    /** Status peserta hanya 2: Aktif atau Alumni. */
    public function getStageAttribute(): string
    {
        return $this->is_current ? 'active' : 'alumni';
    }

    /** Scope peserta yang sedang aktif hari ini (digunakan hitung kuota kantor & distribusi fungsi). */
    public function scopeActiveNow(Builder $query): Builder
    {
        return $query
            ->where('status', 'ACTIVE')
            ->where(fn (Builder $q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()));
    }

    /** Scope peserta yang sedang atau pernah dibimbing oleh pembimbing tertentu. */
    public function scopeAccessibleToMentor(Builder $query, int $mentorId): Builder
    {
        return $query->where(function (Builder $q) use ($mentorId) {
            $q->where('mentor_id', $mentorId)
                ->orWhereHas('mentorHistories', fn (Builder $hq) => $hq->where('mentor_id', $mentorId))
                ->orWhereHas('monthlyEvaluations', fn (Builder $eq) => $eq->where('mentor_id', $mentorId));
        });
    }

    public function isCurrentlyMentoredBy(?int $mentorId): bool
    {
        return $mentorId !== null && (int) $this->mentor_id === $mentorId;
    }

    public function wasMentoredBy(?int $mentorId): bool
    {
        if ($mentorId === null) {
            return false;
        }

        if ((int) $this->mentor_id === $mentorId) {
            return true;
        }

        if ($this->relationLoaded('mentorHistories')) {
            if ($this->mentorHistories->contains('mentor_id', $mentorId)) {
                return true;
            }
        } elseif ($this->mentorHistories()->where('mentor_id', $mentorId)->exists()) {
            return true;
        }

        if ($this->relationLoaded('monthlyEvaluations')) {
            if ($this->monthlyEvaluations->contains('mentor_id', $mentorId)) {
                return true;
            }
        } elseif ($this->monthlyEvaluations()->where('mentor_id', $mentorId)->exists()) {
            return true;
        }

        return false;
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function mentorHistories(): HasMany
    {
        return $this->hasMany(InternMentorHistory::class, 'intern_id')->orderByDesc('assigned_at');
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(DailyLogbook::class, 'intern_id')->orderByDesc('log_date');
    }

    public function monthlyEvaluations(): HasMany
    {
        return $this->hasMany(MonthlyEvaluation::class, 'intern_id')->orderBy('period_number');
    }

    public function mentorFeedback(): HasOne
    {
        return $this->hasOne(MentorFeedback::class, 'intern_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(InternProject::class, 'intern_id')->latest('updated_at');
    }

    public function teamProjects(): BelongsToMany
    {
        return $this->belongsToMany(InternProject::class, 'intern_project_members', 'intern_id', 'project_id')
            ->withPivot(['role_name', 'is_lead', 'sort_order'])
            ->withTimestamps()
            ->latest('intern_projects.updated_at');
    }
}
