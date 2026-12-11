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

    public const STORAGE_MODES = [
        'FILE' => 'PDF Lokal',
        'GDRIVE' => 'Google Drive',
        'HYBRID' => 'PDF + Google Drive',
    ];

    public const ALLOWED_DRIVE_HOSTS = [
        'drive.google.com',
        'docs.google.com',
    ];

    protected $fillable = [
        'letter_number',
        'type',
        'institution_id',
        'letter_date',
        'file_path',
        'external_url',
        'storage_mode',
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

    public function hasLocalFile(): bool
    {
        return ! empty($this->file_path);
    }

    public function hasExternalUrl(): bool
    {
        return ! empty($this->external_url);
    }

    public static function resolveStorageMode(?string $filePath, ?string $externalUrl): string
    {
        $hasFile = ! empty($filePath);
        $hasUrl = ! empty($externalUrl);

        if ($hasFile && $hasUrl) {
            return 'HYBRID';
        }

        if ($hasUrl) {
            return 'GDRIVE';
        }

        return 'FILE';
    }

    public static function isAllowedDriveUrl(?string $url): bool
    {
        if (! $url) {
            return false;
        }

        $parts = parse_url(trim($url));
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        return $scheme === 'https' && in_array($host, self::ALLOWED_DRIVE_HOSTS, true);
    }

    public function getStorageLabelAttribute(): string
    {
        $mode = $this->storage_mode ?: self::resolveStorageMode($this->file_path, $this->external_url);

        return self::STORAGE_MODES[$mode] ?? $mode;
    }

    public function getStorageToneAttribute(): string
    {
        $mode = $this->storage_mode ?: self::resolveStorageMode($this->file_path, $this->external_url);

        return match ($mode) {
            'HYBRID' => 'ui-chip--ok',
            'GDRIVE' => 'ui-chip--sky',
            default => 'ui-chip--accent',
        };
    }
}
