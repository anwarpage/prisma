<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluationAspect extends Model
{
    public const SCOPE_GLOBAL = 'GLOBAL';
    public const SCOPE_CURRICULUM = 'CURRICULUM';
    public const SCOPE_MENTOR_FEEDBACK = 'MENTOR_FEEDBACK';
    public const MAX_MENTOR_CURRICULUM = 5;

    public const DEFAULT_GLOBAL_ASPECTS = [
        'Kehadiran dan disiplin',
        'Sikap dan perilaku',
        'Kemampuan komunikasi',
        'Inisiatif dan tanggung jawab',
        'Kemampuan adaptasi',
        'Pengetahuan teknis',
        'Produktivitas dan ketepatan waktu',
        'Kerja sama tim',
    ];

    public const DEFAULT_MENTOR_FEEDBACK_ASPECTS = [
        'Ketersediaan & responsivitas pembimbing',
        'Kejelasan arahan & bimbingan tugas',
        'Kualitas umpan balik & evaluasi',
        'Lingkungan kerja & dukungan fasilitas',
    ];

    protected $fillable = [
        'scope',
        'mentor_id',
        'name',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    public function scopeGlobal(Builder $query): Builder
    {
        return $query->where('scope', self::SCOPE_GLOBAL)->whereNull('mentor_id');
    }

    public function scopeMentorFeedback(Builder $query): Builder
    {
        return $query->where('scope', self::SCOPE_MENTOR_FEEDBACK)->whereNull('mentor_id');
    }

    public function isOfficeManaged(): bool
    {
        return in_array($this->scope, [self::SCOPE_GLOBAL, self::SCOPE_MENTOR_FEEDBACK], true);
    }

    public function scopeCurriculumForMentor(Builder $query, int $mentorId): Builder
    {
        return $query->where('scope', self::SCOPE_CURRICULUM)->where('mentor_id', $mentorId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Pastikan 8 aspek standar bawaan tersedia bila belum ada satu pun aspek global. */
    public static function ensureDefaultGlobalAspects(): void
    {
        if (self::global()->exists()) {
            return;
        }

        foreach (self::DEFAULT_GLOBAL_ASPECTS as $index => $name) {
            self::create([
                'scope' => self::SCOPE_GLOBAL,
                'mentor_id' => null,
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    /** Pastikan 4 aspek evaluasi akhir pembimbing (Peserta -> Mentor) bawaan tersedia. */
    public static function ensureDefaultMentorFeedbackAspects(): void
    {
        if (self::mentorFeedback()->exists()) {
            return;
        }

        foreach (self::DEFAULT_MENTOR_FEEDBACK_ASPECTS as $index => $name) {
            self::create([
                'scope' => self::SCOPE_MENTOR_FEEDBACK,
                'mentor_id' => null,
                'name' => $name,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }
}
