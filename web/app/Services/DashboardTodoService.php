<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\InternProfile;
use App\Models\MentorFeedback;
use App\Models\ProjectMilestone;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DashboardTodoService
{
    /**
     * Hitung daftar tindakan (Perlu Ditindaklanjuti) yang terstruktur dengan prioritas,
     * preview subjek terkait, kategori, label aksi, dan deep-link spesifik per peran.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function forUser(
        User $user,
        int $officeQuota,
        int $officeActiveCount,
        ?Collection $preloadedInterns = null,
        ?Collection $preloadedEvalSummaries = null,
    ): Collection {
        if ($user->isOperationalManager()) {
            if ($user->canMentor()) {
                $ownMentorId = $user->mentorProfile?->id;
                $officeTodos = self::forSuperAdmin($officeQuota, $officeActiveCount, $preloadedInterns, readOnly: false, excludeMentorId: $ownMentorId);

                return self::forMentor($user, $preloadedInterns, $preloadedEvalSummaries)->concat($officeTodos)->values();
            }

            return self::forSuperAdmin($officeQuota, $officeActiveCount, $preloadedInterns);
        }

        if ($user->isKepalaBps()) {
            return self::forSuperAdmin($officeQuota, $officeActiveCount, $preloadedInterns, readOnly: true);
        }

        if ($user->isMentor()) {
            return self::forMentor($user, $preloadedInterns, $preloadedEvalSummaries);
        }

        if ($user->isIntern() && $user->internProfile) {
            return self::forIntern($user->internProfile);
        }

        return collect();
    }

    /**
     * Hitung total periode evaluasi jatuh tempo seluruh peserta lewat 2 query ringan + integer math (< 10 ms).
     */
    public static function countAllDueEvaluationsFast(?int $excludeMentorId = null): int
    {
        $internRows = DB::table('intern_profiles')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->when($excludeMentorId !== null, fn ($q) => $q->where(fn ($w) => $w->whereNull('mentor_id')->orWhere('mentor_id', '!=', $excludeMentorId)))
            ->get(['id', 'start_date', 'end_date']);

        if ($internRows->isEmpty()) {
            return 0;
        }

        $completedMap = [];
        foreach (DB::table('monthly_evaluations')->get(['intern_id', 'period_number']) as $row) {
            $completedMap[(int) $row->intern_id][(int) $row->period_number] = true;
        }

        $t = today();
        $todayDayNum = (int) floor(gmmktime(0, 0, 0, $t->month, $t->day, $t->year) / 86400);
        $policies = AppSetting::internshipPolicies();

        $due = 0;
        foreach ($internRows as $row) {
            $due += EvaluationScheduleService::countDueFast(
                $row->start_date,
                $row->end_date,
                $completedMap[(int) $row->id] ?? [],
                $todayDayNum,
                $policies['evaluation_open_days'],
                $policies['evaluation_min_tail_days']
            );
        }

        return $due;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function forSuperAdmin(
        int $officeQuota,
        int $officeActiveCount,
        ?Collection $preloadedInterns,
        bool $readOnly = false,
        ?int $excludeMentorId = null,
    ): Collection {
        $today = today();
        $todos = collect();

        $activeRows = $preloadedInterns !== null
            ? $preloadedInterns->where('is_current', true)
            : InternProfile::activeNow()
                ->select(['id', 'user_id', 'submitted_at', 'mentor_id', 'end_date', 'status'])
                ->with('user:id,name')
                ->get();

        $otherActiveRows = $excludeMentorId !== null
            ? $activeRows->filter(fn ($i) => (int) ($i->mentor_id ?? 0) !== $excludeMentorId)->values()
            : $activeRows;

        $subjectPreview = static function (Collection $items): array {
            $names = $items->map(fn ($i) => $i->user?->name)->filter()->values();
            $shown = $names->take(3)->all();
            $more = max(0, $names->count() - count($shown));
            if ($more > 0) {
                $shown[] = '+'.$more.' lainnya';
            }

            return $shown;
        };

        $dueEvalCount = self::countAllDueEvaluationsFast($excludeMentorId);
        if ($dueEvalCount) {
            $todos->push([
                'n' => $dueEvalCount,
                'priority' => 'high',
                'category' => 'Evaluasi',
                'text' => $dueEvalCount.' periode evaluasi bulanan menunggu penilaian pembimbing',
                'tab' => 'reviews',
                'label' => 'Evaluasi',
                'action_label' => 'Tinjau Evaluasi',
                'url' => route('dashboard', ['tab' => 'reviews', 'view' => 'evaluations', 'from_inbox' => 'due_evaluations']),
            ]);
        }

        $endingSoonDays = AppSetting::endingSoonDays();
        $endingSoonRows = $otherActiveRows->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= $endingSoonDays)->values();
        if ($endingSoonRows->isNotEmpty()) {
            $todos->push([
                'n' => $endingSoonRows->count(),
                'priority' => 'high',
                'category' => 'Administrasi',
                'text' => $endingSoonRows->count().' peserta selesai magang dalam '.$endingSoonDays.' hari: '.($readOnly ? 'pantau penyelesaian magang' : 'siapkan surat keterangan selesai'),
                'subjects' => $subjectPreview($endingSoonRows),
                'tab' => 'interns',
                'label' => 'Data Peserta',
                'action_label' => 'Lihat Peserta',
                'url' => route('dashboard', ['tab' => 'interns', 'filter_group' => 'active', 'filter_issue' => 'ending_soon', 'from_inbox' => 'ending_soon']),
            ]);
        }

        $noMentorRows = $activeRows->whereNull('mentor_id')->values();
        if ($noMentorRows->isNotEmpty()) {
            $todos->push([
                'n' => $noMentorRows->count(),
                'priority' => 'high',
                'category' => 'Penempatan',
                'text' => $noMentorRows->count().' peserta aktif belum punya pembimbing',
                'subjects' => $subjectPreview($noMentorRows),
                'tab' => 'mentors',
                'label' => 'Data Mentor',
                'action_label' => $readOnly ? 'Lihat Penempatan' : 'Atur Pembimbing',
                'url' => route('dashboard', ['tab' => 'mentors', 'view' => 'grouping', 'from_inbox' => 'unassigned']),
            ]);
        }

        $notSubmittedRows = $activeRows->whereNull('submitted_at')->values();
        if ($notSubmittedRows->isNotEmpty()) {
            $todos->push([
                'n' => $notSubmittedRows->count(),
                'priority' => 'medium',
                'category' => 'Administrasi',
                'text' => $notSubmittedRows->count().' peserta aktif belum melengkapi biodata pendaftarannya',
                'subjects' => $subjectPreview($notSubmittedRows),
                'tab' => 'interns',
                'label' => 'Data Peserta',
                'action_label' => 'Cek Biodata',
                'url' => route('dashboard', ['tab' => 'interns', 'filter_group' => 'active', 'filter_issue' => 'incomplete', 'from_inbox' => 'incomplete']),
            ]);
        }

        $pendingLogbooks = DailyLogbook::where('approval_status', 'PENDING')
            ->when($excludeMentorId !== null, fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->whereNull('mentor_id')->orWhere('mentor_id', '!=', $excludeMentorId)))
            ->count();
        if ($pendingLogbooks > 0) {
            $todos->push([
                'n' => $pendingLogbooks,
                'priority' => 'medium',
                'category' => 'Logbook',
                'text' => $pendingLogbooks.' entri absen & logbook harian menunggu verifikasi pembimbing',
                'tab' => 'logbooks',
                'label' => 'Absen & Logbook',
                'action_label' => 'Buka Pending',
                'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'PENDING', 'from_inbox' => 'pending_logbooks']),
            ]);
        }

        $overdueMilestones = ProjectMilestone::where('status', '!=', 'DONE')
            ->whereNotNull('target_date')
            ->whereDate('target_date', '<', $today)
            ->when($excludeMentorId !== null, fn ($q) => $q->whereHas('project.intern', fn ($iq) => $iq->whereNull('mentor_id')->orWhere('mentor_id', '!=', $excludeMentorId)))
            ->count();
        if ($overdueMilestones > 0) {
            $todos->push([
                'n' => $overdueMilestones,
                'priority' => 'medium',
                'category' => 'Proyek & Milestone',
                'text' => $overdueMilestones.' milestone proyek melewati target tanggal penyelesaian',
                'tab' => 'projects',
                'label' => 'Proyek Akhir',
                'action_label' => 'Tinjau Milestone',
                'url' => route('dashboard', ['tab' => 'projects', 'filter_issue' => 'overdue_milestone', 'from_inbox' => 'overdue_milestone']),
            ]);
        }

        if (! $readOnly && $officeActiveCount >= $officeQuota) {
            $todos->push([
                'priority' => 'normal',
                'category' => 'Kapasitas',
                'text' => 'Kuota kantor BPS sudah penuh ('.$officeActiveCount.'/'.$officeQuota.' kursi)',
                'tab' => 'settings',
                'label' => 'Pengaturan Kuota',
                'action_label' => 'Atur Kuota',
                'url' => route('dashboard', ['tab' => 'settings', 'section' => 'office', 'from_inbox' => 'quota']),
            ]);
        }

        return $todos;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function forMentor(User $user, ?Collection $preloadedInterns, ?Collection $preloadedEvalSummaries): Collection
    {
        $today = today();
        $todos = collect();
        $mentorId = $user->mentorProfile?->id ?? 0;

        $supervised = $preloadedInterns !== null
            ? $preloadedInterns->where('mentor_id', $mentorId)->values()
            : InternProfile::where('mentor_id', $mentorId)
                ->with([
                    'user:id,name',
                    'monthlyEvaluations:id,intern_id,period_number,score_avg',
                    'projects:id,intern_id,status',
                ])
                ->orderByDesc('start_date')
                ->get();

        $evalMap = ($preloadedEvalSummaries && $preloadedEvalSummaries->isNotEmpty())
            ? $preloadedEvalSummaries
            : $supervised->mapWithKeys(fn (InternProfile $i) => [$i->id => EvaluationScheduleService::summaryFor($i)]);

        foreach ($supervised as $i) {
            $sum = $evalMap->get($i->id);
            if ($sum && ($sum['due'] ?? 0) > 0) {
                $nextDue = $sum['next_due'];
                $todos->push([
                    'priority' => $nextDue['status'] === 'OVERDUE' ? 'high' : 'medium',
                    'category' => 'Evaluasi',
                    'text' => 'Evaluasi '.$nextDue['label'].' '.$i->user->name.($nextDue['status'] === 'OVERDUE' ? ' melewati tenggat' : ' perlu diisi'),
                    'subjects' => [$i->user->name, $nextDue['label']],
                    'tab' => 'reviews',
                    'label' => 'Evaluasi Peserta',
                    'action_label' => 'Nilai Sekarang',
                    'url' => route('dashboard.interns.show', ['intern' => $i, 'section' => 'evaluations', 'period' => $nextDue['period_number'], 'from_inbox' => 'due_eval']),
                ]);
            }
        }

        $supervisedIds = $supervised->pluck('id');
        if ($supervisedIds->isNotEmpty()) {
            $pendingLogbookCount = DailyLogbook::whereIn('intern_id', $supervisedIds)
                ->where('approval_status', 'PENDING')
                ->count();
            if ($pendingLogbookCount > 0) {
                $todos->push([
                    'n' => $pendingLogbookCount,
                    'priority' => 'medium',
                    'category' => 'Logbook',
                    'text' => $pendingLogbookCount.' entri logbook harian peserta bimbingan menunggu verifikasi Anda',
                    'tab' => 'logbooks',
                    'label' => 'Absen & Logbook',
                    'action_label' => 'Verifikasi Logbook',
                    'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'PENDING', 'from_inbox' => 'pending_logbooks']),
                ]);
            }

            $overdueMilestones = ProjectMilestone::where('status', '!=', 'DONE')
                ->whereNotNull('target_date')
                ->whereDate('target_date', '<', $today)
                ->whereHas('project', fn ($pq) => $pq->whereIn('intern_id', $supervisedIds))
                ->count();
            if ($overdueMilestones > 0) {
                $todos->push([
                    'n' => $overdueMilestones,
                    'priority' => 'high',
                    'category' => 'Proyek & Milestone',
                    'text' => $overdueMilestones.' milestone proyek peserta bimbingan melewati target tanggal',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'action_label' => 'Tinjau Milestone',
                    'url' => route('dashboard', ['tab' => 'projects', 'filter_issue' => 'overdue_milestone', 'from_inbox' => 'overdue_milestone']),
                ]);
            }
        }

        $current = $supervised->where('is_current', true);
        foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->contains('status', 'SUBMITTED')) as $i) {
            $pendingCount = $i->projects->where('status', 'SUBMITTED')->count();
            $todos->push([
                'priority' => 'medium',
                'category' => 'Proyek & Milestone',
                'text' => $pendingCount.' proyek '.$i->user->name.' menunggu persetujuan Anda',
                'subjects' => [$i->user->name],
                'tab' => 'projects',
                'label' => 'Proyek Akhir',
                'action_label' => 'Tinjau Proyek',
                'url' => route('dashboard', ['tab' => 'projects', 'filter_status' => 'SUBMITTED', 'q' => $i->user->name, 'from_inbox' => 'pending_project']),
            ]);
        }
        foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->isEmpty()) as $i) {
            $todos->push([
                'priority' => 'normal',
                'category' => 'Proyek & Milestone',
                'text' => $i->user->name.' belum menambahkan proyek akhir',
                'subjects' => [$i->user->name],
                'tab' => 'interns',
                'label' => 'Detail Peserta',
                'action_label' => 'Buka Profil',
                'url' => route('dashboard.interns.show', ['intern' => $i, 'section' => 'projects', 'from_inbox' => 'missing_project']),
            ]);
        }
        $endingSoonDays = AppSetting::endingSoonDays();
        foreach ($current->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= $endingSoonDays) as $i) {
            $todos->push([
                'priority' => 'high',
                'category' => 'Evaluasi',
                'text' => 'Magang '.$i->user->name.' berakhir '.$i->end_date->translatedFormat('d M').', pastikan evaluasi bulanannya lengkap',
                'subjects' => [$i->user->name],
                'tab' => 'reviews',
                'label' => 'Evaluasi Peserta',
                'action_label' => 'Cek Evaluasi',
                'url' => route('dashboard.interns.show', ['intern' => $i, 'section' => 'evaluations', 'from_inbox' => 'ending_soon']),
            ]);
        }

        return $todos;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private static function forIntern(InternProfile $me): Collection
    {
        $today = today();
        $todos = collect();

        if ($me->is_current && (! $me->start_date || $me->start_date->lte($today))) {
            $hasToday = DailyLogbook::where('intern_id', $me->id)->whereDate('log_date', $today)->exists();
            if (! $hasToday) {
                $todos->push([
                    'priority' => 'medium',
                    'category' => 'Logbook',
                    'text' => 'Anda belum mencatat absen & logbook harian hari ini',
                    'tab' => 'logbooks',
                    'label' => 'Absen & Logbook',
                    'action_label' => 'Isi Logbook',
                    'url' => route('dashboard', ['tab' => 'logbooks', 'from_inbox' => 'today_logbook']),
                ]);
            }

            $revisionLogbooks = DailyLogbook::where('intern_id', $me->id)->where('approval_status', 'REVISION')->count();
            if ($revisionLogbooks > 0) {
                $todos->push([
                    'n' => $revisionLogbooks,
                    'priority' => 'high',
                    'category' => 'Logbook',
                    'text' => $revisionLogbooks.' entri logbook harian perlu direvisi sesuai catatan pembimbing',
                    'tab' => 'logbooks',
                    'label' => 'Absen & Logbook',
                    'action_label' => 'Revisi Logbook',
                    'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'REVISION', 'from_inbox' => 'revision_logbooks']),
                ]);
            }
        }

        $fbState = MentorFeedback::submissionStateFor($me);
        if ($fbState['can']) {
            $todos->push([
                'priority' => 'high',
                'category' => 'Evaluasi',
                'text' => 'Evaluasi akhir pembimbing sudah dibuka — silakan isi sebelum magang berakhir',
                'tab' => 'reviews',
                'label' => 'Evaluasi',
                'action_label' => 'Isi Evaluasi',
                'url' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedback', 'from_inbox' => 'mentor_feedback']),
            ]);
        }

        if ($me->has_project && $me->projects->isEmpty()) {
            $todos->push([
                'priority' => 'medium',
                'category' => 'Proyek & Milestone',
                'text' => 'Proyek akhir belum ditambahkan',
                'tab' => 'projects',
                'label' => 'Proyek Akhir',
                'action_label' => 'Tambah Proyek',
                'url' => route('dashboard', ['tab' => 'projects', 'from_inbox' => 'missing_project']),
            ]);
        } elseif ($me->has_project && $me->projects->contains('status', 'REVISION')) {
            $todos->push([
                'priority' => 'high',
                'category' => 'Proyek & Milestone',
                'text' => 'Ada proyek akhir yang perlu direvisi sesuai catatan pembimbing',
                'tab' => 'projects',
                'label' => 'Proyek Akhir',
                'action_label' => 'Revisi Proyek',
                'url' => route('dashboard', ['tab' => 'projects', 'filter_status' => 'REVISION', 'from_inbox' => 'revision_project']),
            ]);
        } elseif ($me->has_project && $me->projects->contains('status', 'SUBMITTED')) {
            $todos->push([
                'priority' => 'normal',
                'category' => 'Proyek & Milestone',
                'text' => 'Proyek akhir Anda menunggu persetujuan pembimbing',
                'tab' => 'projects',
                'label' => 'Proyek Akhir',
                'action_label' => 'Lihat Status',
                'url' => route('dashboard', ['tab' => 'projects', 'filter_status' => 'SUBMITTED', 'from_inbox' => 'pending_project']),
            ]);
        }

        if ($me->has_project) {
            $myOverdueMilestones = ProjectMilestone::where('status', '!=', 'DONE')
                ->whereNotNull('target_date')
                ->whereDate('target_date', '<', $today)
                ->whereHas('project', fn ($pq) => $pq->where('intern_id', $me->id))
                ->count();
            if ($myOverdueMilestones > 0) {
                $todos->push([
                    'n' => $myOverdueMilestones,
                    'priority' => 'high',
                    'category' => 'Proyek & Milestone',
                    'text' => $myOverdueMilestones.' milestone proyek Anda melewati target tanggal',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'action_label' => 'Perbarui Milestone',
                    'url' => route('dashboard', ['tab' => 'projects', 'filter_issue' => 'overdue_milestone', 'from_inbox' => 'overdue_milestone']),
                ]);
            }
        }

        if (! $me->letters->contains('type', 'PENERIMAAN')) {
            $todos->push([
                'priority' => 'normal',
                'category' => 'Dokumen',
                'text' => 'Surat penerimaan dari BPS belum tersedia di daftar dokumen Anda',
                'tab' => 'archives',
                'label' => 'Dokumen',
                'action_label' => 'Buka Dokumen',
                'url' => route('dashboard', ['tab' => 'archives', 'from_inbox' => 'missing_penerimaan']),
            ]);
        }

        return $todos;
    }
}
