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
        'max_quota',
        'expertise_tags',
        'profile_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'max_quota' => 'integer',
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

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'mentor_id');
    }

    /** Pesan galat jika menambah $adding peserta pada rentang [$start, $end] melebihi kuota; null jika masih muat. */
    public function quotaError(int $adding, ?string $start = null, ?string $end = null, ?int $ignoreInternId = null): ?string
    {
        $query = $this->interns()->when($ignoreInternId, fn ($q) => $q->whereKeyNot($ignoreInternId));
        if ($start && $end) {
            $query->overlappingQuota($start, $end);
        } else {
            $query->whereIn('status', ['PENDING', 'ACTIVE'])
                ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()));
        }
        $filled = $query->count();

        return $filled + $adding > $this->max_quota
            ? 'Kuota ' . $this->user->name . ' tidak cukup (terisi ' . $filled . ' dari ' . $this->max_quota . ').'
            : null;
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
