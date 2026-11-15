<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    protected $fillable = [
        'canonical_name',
        'aliases',
        'type',
    ];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
        ];
    }

    public function interns(): HasMany
    {
        return $this->hasMany(InternProfile::class, 'institution_id');
    }

    public function letters(): HasMany
    {
        return $this->hasMany(InternshipLetter::class, 'institution_id');
    }
}
