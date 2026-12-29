<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectHistory extends Model
{
    public $timestamps = false;

    public const EVENT_LABELS = [
        'CREATED' => 'Proyek Dibuat',
        'UPDATED' => 'Proyek Diperbarui',
        'NOTE_ADDED' => 'Catatan Ditambahkan',
        'NOTE_UPDATED' => 'Catatan Diperbarui',
        'NOTE_DELETED' => 'Catatan Dihapus',
        'MILESTONE_ADDED' => 'Catatan Ditambahkan',
        'MILESTONE_UPDATED' => 'Catatan Diperbarui',
        'MILESTONE_COMPLETED' => 'Catatan Diperbarui',
        'MILESTONE_DELETED' => 'Catatan Dihapus',
    ];

    protected $fillable = [
        'project_id',
        'actor_id',
        'event_type',
        'title',
        'note',
        'meta',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(InternProject::class, 'project_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function getEventLabelAttribute(): string
    {
        return self::EVENT_LABELS[$this->event_type] ?? $this->event_type;
    }

    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'event_type' => $this->event_type,
            'event_label' => $this->event_label,
            'title' => $this->title,
            'note' => $this->note,
            'actor_name' => $this->actor?->name ?? 'Sistem',
            'created_at_label' => $this->created_at?->format('d M Y H:i') ?? '-',
            'created_at_human' => $this->created_at?->diffForHumans() ?? '',
        ];
    }
}
