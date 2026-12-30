<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyLogbook extends Model
{
    public const ATTENDANCE_STATUSES = [
        'HADIR' => 'Hadir',
        'DINAS_LUAR' => 'Dinas Luar / WFH',
        'IZIN' => 'Izin',
        'SAKIT' => 'Sakit',
    ];

    public const APPROVAL_STATUSES = [
        'PENDING' => 'Menunggu Verifikasi',
        'APPROVED' => 'Disetujui',
        'REVISION' => 'Perlu Revisi',
    ];

    protected $fillable = [
        'intern_id',
        'log_date',
        'attendance_status',
        'check_in_time',
        'check_out_time',
        'activity_title',
        'activity_description',
        'output_result',
        'photo_path',
        'is_late_submission',
        'late_days',
        'late_reason',
        'requires_manual_review',
        'approval_status',
        'mentor_note',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'reviewed_at' => 'datetime',
            'is_late_submission' => 'boolean',
            'late_days' => 'integer',
            'requires_manual_review' => 'boolean',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getAttendanceLabelAttribute(): string
    {
        return self::ATTENDANCE_STATUSES[$this->attendance_status] ?? $this->attendance_status;
    }

    public function getAttendanceToneAttribute(): string
    {
        return match ($this->attendance_status) {
            'HADIR' => 'ui-chip--green',
            'DINAS_LUAR' => 'ui-chip--sky',
            'IZIN' => 'ui-chip--warn',
            'SAKIT' => 'ui-chip--danger',
            default => '',
        };
    }

    public function getApprovalLabelAttribute(): string
    {
        return self::APPROVAL_STATUSES[$this->approval_status] ?? $this->approval_status;
    }

    public function getApprovalToneAttribute(): string
    {
        return match ($this->approval_status) {
            'APPROVED' => 'ui-chip--ok',
            'REVISION' => 'ui-chip--danger',
            default => 'ui-chip--warn',
        };
    }

    public function getLateLabelAttribute(): ?string
    {
        if (! $this->is_late_submission) {
            return null;
        }
        $days = max(1, (int) ($this->late_days ?? 1));

        return $this->requires_manual_review
            ? 'Susulan Lewat Batas (+'.$days.' hr)'
            : 'Susulan (+'.$days.' hr)';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }
        if (str_starts_with($this->photo_path, 'private/logbooks/')) {
            return route('dashboard.photos.show', ['type' => 'logbook', 'id' => $this->id]);
        }

        return str_starts_with($this->photo_path, 'http') || str_starts_with($this->photo_path, 'data:')
            ? $this->photo_path
            : asset($this->photo_path);
    }

    public function getWorkDurationLabelAttribute(): ?string
    {
        if (! $this->check_in_time || ! $this->check_out_time) {
            return null;
        }
        if (! preg_match('/^(\d{2}):(\d{2})$/', $this->check_in_time, $in) || ! preg_match('/^(\d{2}):(\d{2})$/', $this->check_out_time, $out)) {
            return null;
        }
        $mins = (((int) $out[1] * 60) + (int) $out[2]) - (((int) $in[1] * 60) + (int) $in[2]);
        if ($mins <= 0) {
            return null;
        }
        $hours = intdiv($mins, 60);
        $rem = $mins % 60;

        if ($hours > 0 && $rem > 0) {
            return $hours.' jam '.$rem.' menit';
        }

        return $hours > 0 ? $hours.' jam' : $rem.' menit';
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->canViewAllOfficeData()) {
            return $query;
        }

        if ($user->isMentor()) {
            $mentorId = $user->mentorProfile?->id ?? 0;

            return $query->whereHas('intern', fn (Builder $iq) => $iq->accessibleToMentor($mentorId));
        }

        if ($user->isIntern()) {
            return $query->where('intern_id', $user->internProfile?->id ?? 0);
        }

        return $query->whereRaw('1 = 0');
    }

    public function scopeForYearMonth(Builder $query, int $year, int $month): Builder
    {
        return $query->whereYear('log_date', $year)->whereMonth('log_date', $month);
    }

    public function payload(User $viewer): array
    {
        $intern = $this->intern;
        $isOwnIntern = $viewer->isIntern()
            && $viewer->internProfile?->id === $this->intern_id
            && ! $viewer->isLockedIntern();

        $canEdit = $isOwnIntern && $this->approval_status !== 'APPROVED';
        $canReview = $viewer->supervisesIntern($intern);

        return [
            'id' => $this->id,
            'intern_id' => $this->intern_id,
            'intern_name' => $intern?->user?->name ?? '-',
            'institution_name' => $intern?->institution?->canonical_name ?? '-',
            'division' => $intern?->mentor?->division_name,
            'log_date' => $this->log_date?->toDateString(),
            'log_date_label' => $this->log_date?->locale('id')->translatedFormat('l, d F Y') ?? '-',
            'log_month' => $this->log_date?->format('Y-m'),
            'attendance_status' => $this->attendance_status,
            'attendance_label' => $this->attendance_label,
            'attendance_tone' => $this->attendance_tone,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'work_duration' => $this->work_duration_label,
            'activity_title' => $this->activity_title,
            'activity_description' => $this->activity_description,
            'output_result' => $this->output_result,
            'photo_url' => $this->photo_url,
            'has_photo' => (bool) $this->photo_path,
            'is_late_submission' => (bool) $this->is_late_submission,
            'late_days' => (int) ($this->late_days ?? 0),
            'late_reason' => $this->late_reason,
            'requires_manual_review' => (bool) $this->requires_manual_review,
            'late_label' => $this->late_label,
            'approval_status' => $this->approval_status,
            'approval_label' => $this->approval_label,
            'approval_tone' => $this->approval_tone,
            'is_revision' => $this->approval_status === 'REVISION',
            'mentor_note' => $this->mentor_note,
            'reviewer_name' => $this->reviewer?->name,
            'reviewed_at_label' => $this->reviewed_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'created_at_label' => $this->created_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'updated_at_label' => $this->updated_at?->locale('id')->translatedFormat('d M Y, H:i'),
            'can_edit' => $canEdit,
            'can_review' => $canReview,
            'update_url' => route('dashboard.logbooks.update', $this),
            'review_url' => route('dashboard.logbooks.review', $this),
            'delete_url' => route('dashboard.logbooks.destroy', $this),
        ];
    }
}
