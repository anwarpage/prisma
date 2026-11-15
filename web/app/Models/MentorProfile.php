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
        'max_quota',
        'expertise_tags',
    ];

    protected function casts(): array
    {
        return [
            'max_quota' => 'integer',
            'expertise_tags' => 'array',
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
}
