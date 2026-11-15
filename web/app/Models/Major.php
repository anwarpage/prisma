<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Major extends Model
{
    protected $fillable = [
        'canonical_name',
        'aliases',
        'category',
    ];

    protected function casts(): array
    {
        return [
            'aliases' => 'array',
        ];
    }

    public function interns(): HasMany
    {
        return $this->hasMany(InternProfile::class, 'major_id');
    }
}
