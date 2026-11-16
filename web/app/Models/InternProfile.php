<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternProfile extends Model
{
    public const TRACKS = ['KAMPUS_MANDIRI' => 'Magang Mandiri', 'MAGANGHUB_KEMNAKER' => 'Program Pemagangan Nasional'];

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
        'has_project',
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
            'has_project' => 'boolean',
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

    // Status diisi manual, jadi peserta yang tanggal selesainya sudah lewat dianggap tidak aktif walau belum diubah
    public function getIsCurrentAttribute(): bool
    {
        return in_array($this->status, ['PENDING', 'ACTIVE'], true) && (bool) $this->end_date?->gte(today());
    }

    /** Data untuk modal detail peserta (dipakai tab Ringkasan, Data Peserta, Kelompok Bimbingan). */
    public function detailPayload(string $redirectTab): array
    {
        $archive = fn (string $kind, string $type, int $id) => route('dashboard.archives.' . $kind, ['type' => $type, 'id' => $id]);

        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'email' => $this->user->email,
            'nim_nisn' => $this->nim_nisn,
            'photo_url' => $this->photo_url,
            'institution' => $this->institution?->canonical_name,
            'major' => $this->major?->canonical_name,
            'admission_track' => $this->track_label,
            'mentor' => $this->mentor?->user?->name ?? 'Belum ditetapkan',
            'division' => $this->mentor?->bps_division ?? '-',
            'period' => ($this->start_date?->format('d M Y') ?? '-') . ' – ' . ($this->end_date?->format('d M Y') ?? '-'),
            'duration_days' => $this->duration_days,
            'status' => $this->status,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'semester' => $this->semester,
            'address' => $this->address,
            'bio' => $this->bio,
            'cv_preview_url' => $this->cv_file_path ? $archive('preview', 'cv', $this->id) : null,
            'cv_download_url' => $this->cv_file_path ? $archive('download', 'cv', $this->id) : null,
            'letters' => $this->letters->map(fn (InternshipLetter $l) => [
                'label' => InternshipLetter::TYPES[$l->type] ?? 'Surat',
                'preview_url' => $archive('preview', 'letter', $l->id),
                'download_url' => $archive('download', 'letter', $l->id),
            ])->values(),
            'update_url' => route('dashboard.interns.metadata', $this),
            'redirect_tab' => $redirectTab,
        ];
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
