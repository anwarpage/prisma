<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class InternshipLetter extends Model
{
    public const TYPES = [
        'PENGAJUAN' => 'Surat Pengantar Magang',
        'PENERIMAAN' => 'Surat Penerimaan Magang',
        'SURAT_PERINTAH' => 'Surat Perintah Magang',
        'SELESAI' => 'Surat Keterangan Selesai',
        'CV_RESUME' => 'Curriculum Vitae',
        'LAINNYA' => 'Dokumen Lainnya',
    ];

    /** Kategori surat resmi terbitan kantor BPS (hanya Admin Administrasi & Super Admin TI yang berwenang). */
    public const OFFICIAL_OFFICE_TYPES = [
        'PENERIMAAN',
        'SELESAI',
    ];

    /** Kategori yang lazim memiliki Nomor Surat resmi. */
    public const NUMBERED_TYPES = [
        'PENGAJUAN',
        'PENERIMAAN',
        'SURAT_PERINTAH',
        'SELESAI',
    ];

    /** Kategori yang boleh diunggah oleh Peserta aktif maupun Pembimbing. */
    public const SELF_SERVICE_TYPES = [
        'PENGAJUAN',
        'SURAT_PERINTAH',
        'CV_RESUME',
        'LAINNYA',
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
        'title',
        'letter_number',
        'type',
        'institution_id',
        'letter_date',
        'file_path',
        'external_url',
        'storage_mode',
        'notes',
        'uploaded_at',
        'uploaded_by',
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

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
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

    public function isOfficialOfficeDocument(): bool
    {
        return in_array($this->type, self::OFFICIAL_OFFICE_TYPES, true);
    }

    /**
     * Daftar kode kategori dokumen yang boleh diunggah oleh pengguna.
     *
     * @return list<string>
     */
    public static function uploadableTypesFor(User $user): array
    {
        if ($user->isOperationalManager()) {
            return array_keys(self::TYPES);
        }

        if ($user->canMentor()) {
            return self::SELF_SERVICE_TYPES;
        }

        if ($user->isIntern() && ! $user->isLockedIntern()) {
            return self::SELF_SERVICE_TYPES;
        }

        return [];
    }

    /**
     * Menentukan apakah pengguna berhak mengedit atau menghapus dokumen ini.
     * Memastikan dokumen terbitan kantor dan surat kolektif terlindungi dari perubahan tidak sah.
     */
    public function canBeManagedBy(User $user): bool
    {
        if ($user->isOperationalManager()) {
            return true;
        }

        if ($user->isKepalaBps()) {
            return false;
        }

        // Dokumen resmi terbitan kantor (Surat Penerimaan & Surat Keterangan Selesai) hanya dikelola Admin / Admin TI.
        if ($this->isOfficialOfficeDocument()) {
            return false;
        }

        $linkedInterns = $this->relationLoaded('interns') ? $this->interns : $this->interns()->get();
        $linkedCount = isset($this->interns_count) ? (int) $this->interns_count : $linkedInterns->count();

        if ($user->isMentor() && $user->canMentor()) {
            $mentorId = $user->mentorProfile?->id;
            if (! $mentorId) {
                return false;
            }

            $activeSupervisedLinked = $linkedInterns->filter(
                fn (InternProfile $i) => (int) $i->mentor_id === (int) $mentorId && $i->is_current
            );

            // Pembimbing boleh mengelola dokumen yang ia unggah sendiri selama terkait peserta bimbingan aktifnya
            if ($this->uploaded_by !== null && (int) $this->uploaded_by === (int) $user->id) {
                return $linkedCount === 0 || $activeSupervisedLinked->isNotEmpty();
            }

            // Pembimbing juga boleh mengelola dokumen solo milik peserta bimbingan aktifnya (bukan dokumen kolektif lintas pembimbing)
            return $linkedCount === 1 && $activeSupervisedLinked->count() === 1;
        }

        if ($user->isIntern() && ! $user->isLockedIntern()) {
            $ownInternId = $user->internProfile?->id;
            if (! $ownInternId || $linkedCount !== 1) {
                return false;
            }

            $belongsToSelf = $linkedInterns->contains('id', $ownInternId);
            if (! $belongsToSelf) {
                return false;
            }

            // Peserta hanya boleh mengubah/menghapus dokumen yang diunggah sendiri (atau data lama tanpa uploaded_by)
            return $this->uploaded_by === null || (int) $this->uploaded_by === (int) $user->id;
        }

        return false;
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

    public static function extractDriveFileId(?string $url): ?string
    {
        if (! self::isAllowedDriveUrl($url)) {
            return null;
        }

        $trimmed = trim((string) $url);
        if (preg_match('~/(?:file|document|spreadsheets|presentation)/d/([A-Za-z0-9_-]{10,})~', $trimmed, $m)) {
            return $m[1];
        }

        $query = parse_url($trimmed, PHP_URL_QUERY);
        if (is_string($query)) {
            parse_str($query, $params);
            $id = $params['id'] ?? null;
            if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{10,}$/', $id)) {
                return $id;
            }
        }

        return null;
    }

    public function getDriveThumbnailUrlAttribute(): ?string
    {
        $fileId = self::extractDriveFileId($this->external_url);

        return $fileId ? 'https://drive.google.com/thumbnail?id='.$fileId.'&sz=w600' : null;
    }

    public function getDisplayTitleAttribute(): string
    {
        if (! empty($this->title)) {
            return $this->title;
        }

        if (! empty($this->letter_number)) {
            return $this->letter_number;
        }

        return self::TYPES[$this->type] ?? 'Dokumen';
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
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

    public static function typeTone(string $type): string
    {
        return match ($type) {
            'PENGAJUAN' => 'ui-chip--warn',
            'PENERIMAAN' => 'ui-chip--ok',
            'SURAT_PERINTAH' => 'ui-chip--sky',
            'SELESAI' => 'ui-chip--accent',
            'CV_RESUME' => 'ui-chip--green',
            default => '',
        };
    }
}
