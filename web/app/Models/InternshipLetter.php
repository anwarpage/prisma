<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InternshipLetter extends Model
{
    public const TYPES = [
        'PENGAJUAN' => 'Surat Pengajuan',
        'PENERIMAAN' => 'Surat Penerimaan',
        'SELESAI' => 'Surat Keterangan Selesai',
        'LAINNYA' => 'Dokumen Lainnya',
    ];

    protected $fillable = [
        'letter_number',
        'type',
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

    public function interns(): BelongsToMany
    {
        return $this->belongsToMany(InternProfile::class, 'intern_letter');
    }
}
