<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternProfile extends Model
{
    protected $fillable = [
        'user_id',
        'nim_nisn',
        'institution_id',
        'major_id',
        'letter_id',
        'mentor_id',
        'admission_track',
        'photo_path',
        'phone',
        'gender',
        'semester',
        'address',
        'bio',
        'start_date',
        'end_date',
        'duration_days',
        'cv_file_path',
        'ai_match_score',
        'project_title',
        'project_description',
        'project_url_or_file',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'duration_days' => 'integer',
            'semester' => 'integer',
            'ai_match_score' => 'float',
        ];
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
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

    public function letter(): BelongsTo
    {
        return $this->belongsTo(InternshipLetter::class, 'letter_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'intern_id');
    }

    /**
     * FR-DATA-03: Kuota irisan tanggal [A, B] -> status IN ('PENDING', 'ACTIVE') & start_date <= B AND end_date >= A
     */
    public function scopeOverlappingQuota(Builder $query, string $startA, string $endB): Builder
    {
        return $query
            ->whereIn('status', ['PENDING', 'ACTIVE'])
            ->whereDate('start_date', '<=', $endB)
            ->whereDate('end_date', '>=', $startA);
    }
}
