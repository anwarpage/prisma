<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InternshipLetter extends Model
{
    protected $fillable = [
        'letter_number',
        'institution_id',
        'letter_date',
        'file_path',
        'notes',
        'uploaded_at',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
            'uploaded_at' => 'datetime',
        ];
    }

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function interns(): HasMany
    {
        return $this->hasMany(InternProfile::class, 'letter_id');
    }
}
