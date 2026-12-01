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

    // Peserta yang belum mengisi periode (baru diundang) tetap dihitung aktif; yang tanggal selesainya lewat tidak
    public function getIsCurrentAttribute(): bool
    {
        return in_array($this->status, ['PENDING', 'ACTIVE'], true) && (! $this->end_date || $this->end_date->gte(today()));
    }

    // Alumni atau dibatalkan tetap bisa login untuk melihat riwayat, tapi semua fitur ubah data dikunci
    public function getIsLockedAttribute(): bool
    {
        return in_array($this->status, ['COMPLETED', 'CANCELLED'], true)
            || ($this->status === 'ACTIVE' && $this->end_date !== null && $this->end_date->lt(today()));
    }

    public const STAGES = [
        'invited' => 'Belum melengkapi data',
        'verifying' => 'Menunggu verifikasi',
        'upcoming' => 'Akan mulai',
        'running' => 'Sedang magang',
        'alumni' => 'Alumni',
        'cancelled' => 'Dibatalkan',
    ];

    /** Tahap alur magang: diundang → melengkapi data → diverifikasi → magang → alumni. */
    public function getStageAttribute(): string
    {
        return match (true) {
            $this->status === 'CANCELLED' => 'cancelled',
            $this->status === 'PENDING' => $this->submitted_at ? 'verifying' : 'invited',
            ! $this->is_current => 'alumni',
            (bool) $this->start_date?->gt(today()) => 'upcoming',
            default => 'running',
        };
    }

    /** Data untuk modal detail peserta (dipakai tab Ringkasan, Data Peserta, Kelompok Bimbingan). */
    public function detailPayload(string $redirectTab, bool $canEdit = true): array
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
            'stage' => $this->stage,
            'status' => self::STAGES[$this->stage],
            'phone' => $this->phone,
            'gender' => $this->gender,
            'birth_place' => $this->birth_place,
            'birth_date' => $this->birth_date?->toDateString(),
            'birth_date_label' => $this->birth_date?->translatedFormat('d F Y'),
            'semester' => $this->semester,
            'address' => $this->address,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'supervisor_name' => $this->supervisor_name,
            'supervisor_contact' => $this->supervisor_contact,
            'cv_preview_url' => $this->cv_file_path ? $archive('preview', 'cv', $this->id) : null,
            'cv_download_url' => $this->cv_file_path ? $archive('download', 'cv', $this->id) : null,
            'letters' => $this->letters->map(fn (InternshipLetter $l) => [
                'label' => InternshipLetter::TYPES[$l->type] ?? 'Surat',
                'preview_url' => $archive('preview', 'letter', $l->id),
                'download_url' => $archive('download', 'letter', $l->id),
            ])->values(),
            'update_url' => route('dashboard.interns.metadata', $this),
            'redirect_tab' => $redirectTab,
            'can_edit' => $canEdit,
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

    public function projects(): HasMany
    {
        return $this->hasMany(InternProject::class, 'intern_id')->latest('updated_at');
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
