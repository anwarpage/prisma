<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorFeedback extends Model
{
    protected $table = 'mentor_feedbacks';

    public const ASPECTS = [
        'responsivitas' => 'Ketersediaan & responsivitas pembimbing',
        'arahan' => 'Kejelasan arahan & bimbingan tugas',
        'umpan_balik' => 'Kualitas umpan balik & evaluasi',
        'lingkungan' => 'Lingkungan kerja & dukungan fasilitas',
    ];

    public const OPEN_DAYS_BEFORE_END = 14;

    protected $fillable = [
        'intern_id',
        'mentor_id',
        'scores',
        'score_avg',
        'grade_summary',
        'comment_text',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'scores' => 'array',
            'score_avg' => 'float',
            'submitted_at' => 'datetime',
        ];
    }

    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(MentorProfile::class, 'mentor_id');
    }

    /** Scope dasar Zero-Trust Blind Review tanpa eager-load berat (dipakai oleh Ringkasan & Evaluasi). */
    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        if ($user->isKepalaBps()) {
            return $query;
        }

        if ($user->canMentor() && $user->mentorProfile) {
            return $query->where('mentor_id', $user->mentorProfile->id);
        }

        if ($user->isIntern()) {
            return $query->whereHas('intern', fn (Builder $q) => $q->where('user_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $this->scopeAccessibleTo($query, $user)
            ->with(['intern.user', 'intern.institution', 'intern.major', 'mentor.user'])
            ->latest('submitted_at');
    }

    /**
     * Zero-Trust Anti-Retaliation Guard:
     * - HANYA Kepala BPS yang selalu dapat membaca seluruh feedback (tersegel maupun terbuka).
     * - Peserta selalu dapat membaca feedback yang ia kirim sendiri.
     * - Pembimbing (termasuk Dual-Hat) baru dapat membaca feedback untuk dirinya setelah masa magang peserta selesai.
     * - ADMIN & SUPER_ADMIN tidak pernah dapat mengintip feedback tersegel atau feedback milik pembimbing lain.
     */
    public function isUnlockedFor(User $user): bool
    {
        if ($user->isKepalaBps()) {
            return true;
        }

        if ($user->isIntern()) {
            return $this->intern?->user_id === $user->id;
        }

        if ($user->canMentor() && $user->mentorProfile) {
            return $this->mentor_id === $user->mentorProfile->id
                && $this->intern !== null
                && ! $this->intern->is_current;
        }

        return false;
    }

    /**
     * Cek apakah peserta sudah dapat mengirim evaluasi akhir untuk pembimbingnya (1x, mulai H-14 sebelum selesai).
     *
     * @return array{can: bool, status: string, reason: string, opens_at: ?Carbon}
     */
    public static function submissionStateFor(InternProfile $intern, ?Carbon $asOf = null): array
    {
        $today = ($asOf ?? today())->copy()->startOfDay();

        if ($intern->mentorFeedback !== null) {
            return [
                'can' => false,
                'status' => 'SUBMITTED',
                'reason' => 'Anda sudah mengirim evaluasi akhir untuk pembimbing Anda.',
                'opens_at' => null,
            ];
        }

        if ($intern->is_locked) {
            return [
                'can' => false,
                'status' => 'LOCKED',
                'reason' => 'Masa magang Anda telah selesai. Akun dalam mode arsip (hanya baca).',
                'opens_at' => null,
            ];
        }

        if (! $intern->mentor_id) {
            return [
                'can' => false,
                'status' => 'NO_MENTOR',
                'reason' => 'Pembimbing Anda belum ditetapkan oleh pengelola BPS.',
                'opens_at' => null,
            ];
        }

        if (! $intern->start_date || ! $intern->end_date) {
            return [
                'can' => false,
                'status' => 'NO_DATES',
                'reason' => 'Periode magang belum ditetapkan.',
                'opens_at' => null,
            ];
        }

        $start = $intern->start_date->copy()->startOfDay();
        $end = $intern->end_date->copy()->startOfDay();

        if ($today->lt($start)) {
            return [
                'can' => false,
                'status' => 'NOT_STARTED',
                'reason' => 'Evaluasi akhir pembimbing baru dapat diisi setelah magang dimulai.',
                'opens_at' => $start,
            ];
        }

        $opensAt = $end->copy()->subDays(self::OPEN_DAYS_BEFORE_END);
        if ($opensAt->lt($start)) {
            $opensAt = $start->copy();
        }

        if ($today->lt($opensAt)) {
            return [
                'can' => false,
                'status' => 'UPCOMING',
                'reason' => 'Evaluasi akhir pembimbing dibuka mulai '.$opensAt->locale('id')->translatedFormat('d F Y').' (H-'.self::OPEN_DAYS_BEFORE_END.' sebelum magang selesai).',
                'opens_at' => $opensAt,
            ];
        }

        return [
            'can' => true,
            'status' => 'OPEN',
            'reason' => '',
            'opens_at' => $opensAt,
        ];
    }
}
