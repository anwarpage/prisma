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

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin()) {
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
        $canReview = $viewer->isMentor()
            && $viewer->mentorProfile
            && $intern?->mentor_id === $viewer->mentorProfile->id;

        return [
            'id' => $this->id,
            'intern_id' => $this->intern_id,
            'intern_name' => $intern?->user?->name ?? '-',
            'log_date' => $this->log_date?->toDateString(),
            'log_date_label' => $this->log_date?->locale('id')->translatedFormat('l, d M Y') ?? '-',
            'attendance_status' => $this->attendance_status,
            'attendance_label' => $this->attendance_label,
            'attendance_tone' => $this->attendance_tone,
            'check_in_time' => $this->check_in_time,
            'check_out_time' => $this->check_out_time,
            'activity_title' => $this->activity_title,
            'activity_description' => $this->activity_description,
            'output_result' => $this->output_result,
            'approval_status' => $this->approval_status,
            'approval_label' => $this->approval_label,
            'approval_tone' => $this->approval_tone,
            'mentor_note' => $this->mentor_note,
            'reviewer_name' => $this->reviewer?->name,
            'reviewed_at_label' => $this->reviewed_at?->format('d M Y H:i'),
            'can_edit' => $canEdit,
            'can_review' => $canReview,
            'update_url' => route('dashboard.logbooks.update', $this),
            'review_url' => route('dashboard.logbooks.review', $this),
            'delete_url' => route('dashboard.logbooks.destroy', $this),
        ];
    }
}
