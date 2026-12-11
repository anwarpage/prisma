<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\EvaluationAspect;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorFeedback;
use App\Models\MentorProfile;
use App\Models\MonthlyEvaluation;
use App\Models\ProjectMilestone;
use App\Models\User;
use App\Services\EvaluationScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        $activeTab = $request->query('tab', 'overview');
        $allowedTabs = match ($user->role) {
            'SUPER_ADMIN' => ['overview', 'activities', 'interns', 'logbooks', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'users', 'profile', 'settings'],
            'MENTOR' => ['overview', 'activities', 'interns', 'logbooks', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'profile', 'settings'],
            default => ['overview', 'activities', 'logbooks', 'projects', 'archives', 'reviews', 'profile', 'settings'],
        };

        $showProjects = ! $user->isIntern() || $user->internProfile?->has_project;
        if (! $showProjects) {
            $allowedTabs = array_diff($allowedTabs, ['projects']);
        }

        if ($user->must_change_password) {
            $activeTab = 'profile';
        } elseif ($user->needsOnboarding()) {
            $activeTab = 'overview';
        } elseif (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'overview';
        }

        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial);
        $mentorId = $user->isMentor() ? ($user->mentorProfile?->id ?? 0) : null;

        // Tab Data Peserta (Pembimbing hanya melihat peserta yang sedang atau pernah ia bimbing)
        $internGroup = in_array($request->query('filter_group'), ['alumni', 'all'], true) ? $request->query('filter_group') : 'active';
        $interns = collect();
        if ($activeTab === 'interns') {
            $internsQuery = InternProfile::with([
                'user',
                'institution',
                'major',
                'mentor.user',
                'mentorHistories',
            ])
                ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
                ->when($user->isMentor(), fn ($q) => $q->accessibleToMentor($mentorId))
                ->orderByDesc('start_date');

            if ($request->filled('filter_institution')) {
                $internsQuery->where('institution_id', $request->integer('filter_institution'));
            }
            if ($request->filled('filter_major')) {
                $internsQuery->where('major_id', $request->integer('filter_major'));
            }
            if ($request->filled('filter_track')) {
                $internsQuery->where('admission_track', $request->string('filter_track'));
            }
            if ($user->isSuperAdmin() && $request->filled('filter_mentor')) {
                $internsQuery->where('mentor_id', $request->integer('filter_mentor'));
            }
            if ($internGroup === 'active') {
                $internsQuery->activeNow();
            } elseif ($internGroup === 'alumni') {
                $internsQuery->where(fn ($q) => $q->where('status', '!=', 'ACTIVE')->orWhereDate('end_date', '<', today()));
            }

            $interns = $internsQuery->paginate(10)->withQueryString();
        }

        $needsMasterData = in_array($activeTab, ['interns', 'institutions', 'archives'], true) || $user->needsOnboarding();
        $institutions = $needsMasterData
            ? Institution::withCount([
                'interns',
                'interns as active_interns_count' => fn ($q) => $q->activeNow(),
            ])->orderByDesc('interns_count')->get()
            : collect();

        $majors = ($activeTab === 'institutions' || $user->needsOnboarding())
            ? Major::withCount([
                'interns',
                'interns as active_interns_count' => fn ($q) => $q->activeNow(),
            ])->orderByDesc('interns_count')->get()
            : collect();

        // Arsip Surat (Pembimbing hanya melihat surat peserta yang sedang atau pernah ia bimbing)
        $letters = collect();
        $letterTypeCounts = collect();
        $letterYears = collect();
        $letterTotalCount = 0;
        $archiveFilters = ['type' => '', 'institution' => '', 'year' => '', 'mode' => ''];
        if (in_array($activeTab, ['overview', 'archives'], true)) {
            $lettersBase = InternshipLetter::query()
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)))
                ->when($user->isMentor(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->accessibleToMentor($mentorId)));

            if ($activeTab === 'overview') {
                $letters = (clone $lettersBase)
                    ->with('institution:id,canonical_name')
                    ->latest('uploaded_at')
                    ->latest('created_at')
                    ->take(8)
                    ->get();
            } else {
                $letterTypeCounts = (clone $lettersBase)->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
                $letterTotalCount = (int) $letterTypeCounts->sum();
                $letterYears = (clone $lettersBase)->whereNotNull('letter_date')->pluck('letter_date')
                    ->map(fn ($d) => Carbon::parse($d)->format('Y'))->unique()->sortDesc()->values();

                $filterType = in_array($request->query('filter_type'), array_keys(InternshipLetter::TYPES), true)
                    ? (string) $request->query('filter_type')
                    : '';
                $filterInstitution = (! $user->isIntern() && $request->filled('filter_institution'))
                    ? (string) $request->integer('filter_institution')
                    : '';
                $filterYear = preg_match('/^\d{4}$/', (string) $request->query('filter_year'))
                    ? (string) $request->query('filter_year')
                    : '';
                $filterMode = in_array($request->query('filter_mode'), array_keys(InternshipLetter::STORAGE_MODES), true)
                    ? (string) $request->query('filter_mode')
                    : '';
                $archiveFilters = [
                    'type' => $filterType,
                    'institution' => $filterInstitution,
                    'year' => $filterYear,
                    'mode' => $filterMode,
                ];

                $letters = (clone $lettersBase)
                    ->when($filterType !== '', fn ($q) => $q->where('type', $filterType))
                    ->when($filterInstitution !== '', fn ($q) => $q->where('institution_id', (int) $filterInstitution))
                    ->when($filterYear !== '', fn ($q) => $q->whereYear('letter_date', (int) $filterYear))
                    ->when($filterMode !== '', fn ($q) => $q->where('storage_mode', $filterMode))
                    ->with([
                        'institution',
                        'interns' => fn ($q) => $q
                            ->when($user->isIntern(), fn ($iq) => $iq->where('user_id', $user->id))
                            ->when($user->isMentor(), fn ($iq) => $iq->accessibleToMentor($mentorId))
                            ->with('user'),
                    ])->withCount('interns')->orderByDesc('letter_date')->paginate(12)->withQueryString();
            }
        }

        // Proyek Akhir + Milestone & Riwayat (Pembimbing melihat proyek peserta yang sedang/pernah ia bimbing)
        $projects = collect();
        $projectStats = ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0];
        $projectFilters = ['status' => '', 'category' => '', 'division' => ''];
        if ($showProjects && $activeTab === 'projects') {
            $projectsBase = InternProject::query()
                ->when($user->isIntern(), fn ($q) => $q->where('intern_id', $user->internProfile?->id ?? 0))
                ->when($user->isMentor(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->accessibleToMentor($mentorId)));

            $byStatus = (clone $projectsBase)->selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');
            $projectStats = [
                'total' => (int) $byStatus->sum(),
                'submitted' => (int) ($byStatus['SUBMITTED'] ?? 0),
                'approved' => (int) ($byStatus['APPROVED'] ?? 0),
                'revision' => (int) ($byStatus['REVISION'] ?? 0),
            ];

            $filterStatus = in_array($request->query('filter_status'), array_keys(InternProject::STATUSES), true)
                ? (string) $request->query('filter_status')
                : '';
            $filterCategory = in_array($request->query('filter_category'), array_keys(InternProject::CATEGORIES), true)
                ? (string) $request->query('filter_category')
                : '';
            $filterDivision = ($user->isSuperAdmin() && is_string($request->query('filter_division')))
                ? trim((string) $request->query('filter_division'))
                : '';
            $projectFilters = [
                'status' => $filterStatus,
                'category' => $filterCategory,
                'division' => $filterDivision,
            ];

            $projects = (clone $projectsBase)
                ->when($filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
                ->when($filterCategory !== '', fn ($q) => $q->where('category', $filterCategory))
                ->when($filterDivision !== '', fn ($q) => $q->whereHas('intern.mentor', fn ($mq) => $mq->where('bps_division', $filterDivision)))
                ->with([
                    'intern.user',
                    'intern.institution',
                    'intern.mentor.user',
                    'reviewer',
                    'milestones',
                    'histories.actor:id,name',
                ])
                ->latest('updated_at')
                ->paginate(12)
                ->withQueryString();
        }

        // Absen & Logbook Harian + Ekspor PDF Bulanan
        $logbooks = collect();
        $logbookSummary = ['total' => 0, 'hadir' => 0, 'dinas_luar' => 0, 'izin' => 0, 'sakit' => 0, 'pending' => 0, 'approved' => 0, 'revision' => 0];
        $logbookMonth = now()->format('Y-m');
        $logbookMonthLabel = now()->locale('id')->translatedFormat('F Y');
        $logbookFilters = ['month' => $logbookMonth, 'intern_id' => '', 'status' => ''];
        $logbookInterns = collect();
        $todayLogbook = null;
        if ($activeTab === 'logbooks') {
            $requestedMonth = (string) $request->query('month', now()->format('Y-m'));
            if (preg_match('/^\d{4}-\d{2}$/', $requestedMonth)) {
                [$y, $m] = array_map('intval', explode('-', $requestedMonth));
                if ($y >= 2020 && $y <= 2100 && $m >= 1 && $m <= 12) {
                    $logbookMonth = $requestedMonth;
                }
            }
            [$ly, $lm] = array_map('intval', explode('-', $logbookMonth));
            $logbookMonthLabel = Carbon::create($ly, $lm, 1)->locale('id')->translatedFormat('F Y');

            if (! $user->isIntern()) {
                $logbookInterns = InternProfile::query()
                    ->when($user->isMentor(), fn ($q) => $q->accessibleToMentor($mentorId))
                    ->with(['user:id,name', 'institution:id,canonical_name', 'mentor:id,bps_division'])
                    ->orderByDesc('start_date')
                    ->get();
            }

            $filterInternId = (! $user->isIntern() && $request->filled('filter_intern'))
                ? (string) $request->integer('filter_intern')
                : '';
            if ($filterInternId !== '' && $user->isMentor() && ! $logbookInterns->contains('id', (int) $filterInternId)) {
                $filterInternId = '';
            }
            $filterLogStatus = in_array($request->query('filter_status'), array_keys(DailyLogbook::APPROVAL_STATUSES), true)
                ? (string) $request->query('filter_status')
                : '';

            $logbookFilters = [
                'month' => $logbookMonth,
                'intern_id' => $filterInternId,
                'status' => $filterLogStatus,
            ];

            $logbookBase = DailyLogbook::visibleTo($user)
                ->forYearMonth($ly, $lm)
                ->when($filterInternId !== '', fn ($q) => $q->where('intern_id', (int) $filterInternId));

            $allMonthRows = (clone $logbookBase)->get(['id', 'attendance_status', 'approval_status']);
            $logbookSummary = [
                'total' => $allMonthRows->count(),
                'hadir' => $allMonthRows->where('attendance_status', 'HADIR')->count(),
                'dinas_luar' => $allMonthRows->where('attendance_status', 'DINAS_LUAR')->count(),
                'izin' => $allMonthRows->where('attendance_status', 'IZIN')->count(),
                'sakit' => $allMonthRows->where('attendance_status', 'SAKIT')->count(),
                'pending' => $allMonthRows->where('approval_status', 'PENDING')->count(),
                'approved' => $allMonthRows->where('approval_status', 'APPROVED')->count(),
                'revision' => $allMonthRows->where('approval_status', 'REVISION')->count(),
            ];

            $logbooks = (clone $logbookBase)
                ->when($filterLogStatus !== '', fn ($q) => $q->where('approval_status', $filterLogStatus))
                ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,bps_division', 'reviewer:id,name'])
                ->orderByDesc('log_date')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();

            if ($user->isIntern() && $user->internProfile) {
                $todayLogbook = DailyLogbook::where('intern_id', $user->internProfile->id)
                    ->whereDate('log_date', today())
                    ->first();
            }
        }

        // Pusat Aktivitas & Tindak Lanjut (Satu halaman untuk Semua Aktivitas + Perlu Ditindaklanjuti)
        $activityView = 'todos';
        $activityLogs = collect();
        $activityFilters = ['category' => '', 'intern_id' => ''];
        $activityStats = ['todos' => 0, 'high_todos' => 0, 'today_logs' => 0, 'total_logs' => 0];
        $activityInterns = collect();
        if ($activeTab === 'activities') {
            $reqView = (string) $request->query('view', '');
            $activityView = in_array($reqView, ['todos', 'history'], true)
                ? $reqView
                : ($base['todos']->isNotEmpty() ? 'todos' : 'history');

            if (! $user->isIntern()) {
                $activityInterns = InternProfile::query()
                    ->when($user->isMentor(), fn ($q) => $q->accessibleToMentor($mentorId))
                    ->with('user:id,name')
                    ->orderByDesc('start_date')
                    ->get();
            }

            $filterCat = in_array($request->query('filter_category'), array_keys(ActivityLog::CATEGORIES), true)
                ? (string) $request->query('filter_category')
                : '';
            $filterActIntern = (! $user->isIntern() && $request->filled('filter_intern'))
                ? (string) $request->integer('filter_intern')
                : '';
            if ($filterActIntern !== '' && $user->isMentor() && ! $activityInterns->contains('id', (int) $filterActIntern)) {
                $filterActIntern = '';
            }
            $activityFilters = [
                'category' => $filterCat,
                'intern_id' => $filterActIntern,
            ];

            $actBase = ActivityLog::visibleTo($user);
            $activityStats = [
                'todos' => $base['todos']->count(),
                'high_todos' => $base['todos']->where('priority', 'high')->count(),
                'today_logs' => (clone $actBase)->whereDate('created_at', today())->count(),
                'total_logs' => (clone $actBase)->count(),
            ];

            $activityLogs = (clone $actBase)
                ->when($filterCat !== '', fn ($q) => $q->where('category', $filterCat))
                ->when($filterActIntern !== '', fn ($q) => $q->where('intern_id', (int) $filterActIntern))
                ->with(['actor:id,name,role', 'intern.user:id,name', 'mentor.user:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->paginate(20)
                ->withQueryString();
        }

        // Evaluasi Bulanan & Umpan Balik Pembimbing
        $visibleMonthlyEvaluations = collect();
        $visibleMentorFeedbacks = collect();
        $unlockedMentorFeedbacks = collect();
        $overviewMonthlyStats = null;
        $overviewActivities = collect();
        $kemnakerBatchLabels = collect();
        $globalAspects = collect();
        $myCurriculumAspects = collect();
        $mentorDueQueue = collect();
        $myPeriods = collect();
        $myFeedbackState = null;
        $reviewView = $request->query('view', '');

        if ($activeTab === 'overview') {
            $overviewMonthlyStats = $this->computeOverviewMonthlyStats($user);
            $kemnakerBatchLabels = $this->computeKemnakerBatchLabels();

            $overviewActivities = ActivityLog::visibleTo($user)
                ->with('actor:id,name')
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->take(8)
                ->get();

            // Feed aktivitas terbaru hanya butuh 8 item terakhir (tanpa meload ribuan skor aspek)
            $visibleMonthlyEvaluations = $this->scopedMonthlyEvaluationsQuery($user)
                ->with(['intern.user:id,name', 'mentor.user:id,name'])
                ->latest('submitted_at')
                ->take(8)
                ->get();

            $allFeedbacks = $this->scopedMentorFeedbacksQuery($user)
                ->select(['id', 'intern_id', 'mentor_id', 'scores', 'score_avg', 'submitted_at', 'created_at'])
                ->with(['intern:id,user_id,status,end_date', 'intern.user:id,name', 'mentor:id,user_id'])
                ->latest('submitted_at')
                ->get();
            $visibleMentorFeedbacks = $allFeedbacks;
            $unlockedMentorFeedbacks = $allFeedbacks->filter(fn (MentorFeedback $f) => $f->isUnlockedFor($user))->values();
        } elseif ($activeTab === 'reviews') {
            EvaluationAspect::ensureDefaultGlobalAspects();

            $allFeedbacks = MentorFeedback::visibleTo($user)->get();
            $visibleMentorFeedbacks = $allFeedbacks;
            $unlockedMentorFeedbacks = $allFeedbacks->filter(fn (MentorFeedback $f) => $f->isUnlockedFor($user))->values();

            $visibleMonthlyEvaluations = MonthlyEvaluation::visibleTo($user)->paginate(10)->withQueryString();
            $globalAspects = EvaluationAspect::global()->ordered()->get();

            if ($user->isMentor() && $user->mentorProfile) {
                $myCurriculumAspects = EvaluationAspect::curriculumForMentor($user->mentorProfile->id)->ordered()->get();
                $mentorDueQueue = $base['summaryInterns']
                    ->where('mentor_id', $user->mentorProfile->id)
                    ->flatMap(function (InternProfile $intern) use ($base) {
                        $summary = $base['evaluationSummaries']->get($intern->id);
                        if (! $summary) {
                            return [];
                        }

                        return $summary['periods']
                            ->whereIn('status', ['OVERDUE', 'OPEN'])
                            ->map(fn (array $slot) => [
                                'intern' => $intern,
                                'slot' => $slot,
                            ]);
                    })
                    ->sortBy(fn ($item) => ($item['slot']['status'] === 'OVERDUE' ? '0' : '1') . $item['slot']['period_end']->toDateString())
                    ->values();
            }

            if ($user->isIntern() && $user->internProfile) {
                $myPeriods = EvaluationScheduleService::periodsFor($user->internProfile);
                $myFeedbackState = MentorFeedback::submissionStateFor($user->internProfile);
            }

            $allowedViews = match ($user->role) {
                'SUPER_ADMIN' => ['evaluations', 'feedbacks', 'aspects'],
                'MENTOR' => ['queue', 'history', 'curriculum', 'feedbacks'],
                default => ['monthly', 'feedback'],
            };
            if (! in_array($reviewView, $allowedViews, true)) {
                $reviewView = $allowedViews[0];
            }
        }

        // Manajemen Pengguna
        $accounts = collect();
        $accountStats = ['super_admin' => 0, 'mentor' => 0, 'intern' => 0, 'inactive' => 0];
        if ($user->isSuperAdmin() && $activeTab === 'users') {
            $roleCounts = User::query()->selectRaw('role, COUNT(*) as c')->groupBy('role')->pluck('c', 'role');
            $accountStats = [
                'super_admin' => (int) ($roleCounts['SUPER_ADMIN'] ?? 0),
                'mentor' => (int) ($roleCounts['MENTOR'] ?? 0),
                'intern' => (int) ($roleCounts['INTERN'] ?? 0),
                'inactive' => User::where('is_active', false)->count(),
            ];
            $accounts = User::with(['mentorProfile', 'internProfile.institution'])
                ->orderBy('role')
                ->orderBy('name')
                ->paginate(15)
                ->withQueryString();
        }

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, compact(
            'accounts',
            'accountStats',
            'activeTab',
            'interns',
            'internGroup',
            'institutions',
            'majors',
            'letters',
            'letterTypeCounts',
            'letterYears',
            'letterTotalCount',
            'archiveFilters',
            'projects',
            'projectStats',
            'projectFilters',
            'logbooks',
            'logbookSummary',
            'logbookMonth',
            'logbookMonthLabel',
            'logbookFilters',
            'logbookInterns',
            'todayLogbook',
            'activityView',
            'activityLogs',
            'activityFilters',
            'activityStats',
            'activityInterns',
            'visibleMonthlyEvaluations',
            'visibleMentorFeedbacks',
            'unlockedMentorFeedbacks',
            'overviewMonthlyStats',
            'overviewActivities',
            'kemnakerBatchLabels',
            'globalAspects',
            'myCurriculumAspects',
            'mentorDueQueue',
            'myPeriods',
            'myFeedbackState',
            'reviewView'
        )));
    }

    /** Halaman Detail Peserta Dedicated (Biodata, Berkas, Logbook, Histori Evaluasi Bulanan, Proyek & Milestone, Umpan Balik). */
    public function showIntern(Request $request, InternProfile $intern): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        if ($user->isIntern()) {
            abort_unless($user->internProfile?->id === $intern->id, 403, 'Anda hanya dapat melihat halaman detail Anda sendiri.');
        }

        if ($user->isMentor()) {
            abort_unless(
                $user->mentorProfile && $intern->wasMentoredBy($user->mentorProfile->id),
                403,
                'Anda hanya dapat melihat data dan riwayat peserta yang sedang atau pernah Anda bimbing.'
            );
        }

        $intern->load([
            'user',
            'institution',
            'major',
            'mentor.user',
            'mentorHistories.mentor.user',
            'letters',
            'projects.reviewer',
            'projects.milestones',
            'projects.histories.actor:id,name',
            'monthlyEvaluations.scores',
            'monthlyEvaluations.mentor.user',
            'mentorFeedback.mentor.user',
        ]);

        $showProjects = ! $user->isIntern() || $user->internProfile?->has_project;
        $activeTab = 'intern-detail';
        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial, $intern);

        EvaluationAspect::ensureDefaultGlobalAspects();

        $isCurrentMentor = $user->isMentor() && $user->mentorProfile && $intern->mentor_id === $user->mentorProfile->id;
        $isFormerMentor = $user->isMentor() && $user->mentorProfile && ! $isCurrentMentor && $intern->wasMentoredBy($user->mentorProfile->id);
        $isOwnIntern = $user->isIntern() && $user->internProfile?->id === $intern->id;

        $canEditIntern = $user->isSuperAdmin() || $isCurrentMentor || ($isOwnIntern && ! $intern->is_locked);
        $canViewEvaluations = $user->isSuperAdmin() || $isCurrentMentor || $isFormerMentor || $isOwnIntern;
        $canSubmitEvaluation = $isCurrentMentor;
        $canViewFeedback = $user->isSuperAdmin() || $isCurrentMentor || $isFormerMentor || $isOwnIntern;

        $detailEvalSummary = EvaluationScheduleService::summaryFor($intern);
        $periods = $detailEvalSummary['periods'];

        $allowedSections = ['profile', 'logbooks'];
        if ($canViewEvaluations) {
            $allowedSections[] = 'evaluations';
        }
        if ($intern->has_project) {
            $allowedSections[] = 'projects';
        }
        if ($canViewFeedback) {
            $allowedSections[] = 'feedback';
        }

        $defaultSection = $request->filled('period') && $canViewEvaluations ? 'evaluations' : 'profile';
        $detailSection = $request->query('section', $defaultSection);
        if (! in_array($detailSection, $allowedSections, true)) {
            $detailSection = 'profile';
        }

        $requestedPeriod = $request->integer('period');
        $selectedSlot = $requestedPeriod > 0 ? $periods->firstWhere('period_number', $requestedPeriod) : null;
        if ($selectedSlot === null) {
            $selectedSlot = ($canSubmitEvaluation ? $periods->first(fn ($p) => in_array($p['status'], ['OVERDUE', 'OPEN'], true)) : null)
                ?? $periods->last(fn ($p) => $p['status'] === 'COMPLETED')
                ?? $periods->first();
        }

        $activeGlobalAspects = EvaluationAspect::global()->active()->ordered()->get();
        $activeCurriculumAspects = $intern->mentor_id
            ? EvaluationAspect::curriculumForMentor($intern->mentor_id)->active()->ordered()->get()
            : collect();

        $detailAspectAverages = $intern->monthlyEvaluations
            ->flatMap(fn (MonthlyEvaluation $e) => $e->scores)
            ->groupBy('aspect_name_snapshot')
            ->map(fn ($group, $name) => [
                'name' => $name,
                'scope' => $group->first()->aspect_scope_snapshot,
                'avg' => round((float) $group->avg('numeric_score'), 2),
                'count' => $group->count(),
            ])
            ->values();

        // Logbook bulanan di halaman detail peserta
        $detailLogbookMonth = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $detailLogbookMonth)) {
            $detailLogbookMonth = now()->format('Y-m');
        }
        [$dly, $dlm] = array_map('intval', explode('-', $detailLogbookMonth));
        $detailLogbooks = DailyLogbook::where('intern_id', $intern->id)
            ->forYearMonth($dly, $dlm)
            ->with('reviewer:id,name')
            ->orderByDesc('log_date')
            ->get();
        $detailLogbookTotalCount = DailyLogbook::where('intern_id', $intern->id)->count();

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, [
            'activeTab' => $activeTab,
            'detailIntern' => $intern,
            'detailSection' => $detailSection,
            'detailEvalSummary' => $detailEvalSummary,
            'detailSelectedSlot' => $selectedSlot,
            'detailAspectAverages' => $detailAspectAverages,
            'detailLogbookMonth' => $detailLogbookMonth,
            'detailLogbooks' => $detailLogbooks,
            'detailLogbookTotalCount' => $detailLogbookTotalCount,
            'activeGlobalAspects' => $activeGlobalAspects,
            'activeCurriculumAspects' => $activeCurriculumAspects,
            'canEditIntern' => $canEditIntern,
            'canViewEvaluations' => $canViewEvaluations,
            'canSubmitEvaluation' => $canSubmitEvaluation,
            'canViewFeedback' => $canViewFeedback,
            'isCurrentMentor' => $isCurrentMentor,
            'isFormerMentor' => $isFormerMentor,
            // Default empty collections for unused tab variables
            'accounts' => collect(),
            'accountStats' => ['super_admin' => 0, 'mentor' => 0, 'intern' => 0, 'inactive' => 0],
            'interns' => collect(),
            'internGroup' => 'active',
            'institutions' => collect(),
            'majors' => collect(),
            'letters' => collect(),
            'letterTypeCounts' => collect(),
            'letterYears' => collect(),
            'letterTotalCount' => 0,
            'archiveFilters' => ['type' => '', 'institution' => '', 'year' => '', 'mode' => ''],
            'projects' => collect(),
            'projectStats' => ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0],
            'projectFilters' => ['status' => '', 'category' => '', 'division' => ''],
            'logbooks' => collect(),
            'logbookSummary' => ['total' => 0, 'hadir' => 0, 'dinas_luar' => 0, 'izin' => 0, 'sakit' => 0, 'pending' => 0, 'approved' => 0, 'revision' => 0],
            'logbookMonth' => now()->format('Y-m'),
            'logbookMonthLabel' => now()->locale('id')->translatedFormat('F Y'),
            'logbookFilters' => ['month' => now()->format('Y-m'), 'intern_id' => '', 'status' => ''],
            'logbookInterns' => collect(),
            'todayLogbook' => null,
            'activityView' => 'todos',
            'activityLogs' => collect(),
            'activityFilters' => ['category' => '', 'intern_id' => ''],
            'activityStats' => ['todos' => 0, 'high_todos' => 0, 'today_logs' => 0, 'total_logs' => 0],
            'activityInterns' => collect(),
            'visibleMonthlyEvaluations' => collect(),
            'visibleMentorFeedbacks' => collect(),
            'unlockedMentorFeedbacks' => collect(),
            'overviewMonthlyStats' => null,
            'overviewActivities' => collect(),
            'kemnakerBatchLabels' => collect(),
            'globalAspects' => collect(),
            'myCurriculumAspects' => collect(),
            'mentorDueQueue' => collect(),
            'myPeriods' => collect(),
            'myFeedbackState' => null,
            'reviewView' => '',
        ]));
    }

    private function isPartialRequest(Request $request): bool
    {
        return $request->header('X-Prisma-Partial') === '1' || $request->boolean('_partial');
    }

    private function loadCurrentUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->isIntern()) {
            $user->load([
                'internProfile.institution',
                'internProfile.major',
                'internProfile.mentor.user',
                'internProfile.letters',
                'internProfile.projects.reviewer',
                'internProfile.projects.milestones',
                'internProfile.monthlyEvaluations.scores',
                'internProfile.monthlyEvaluations.mentor.user',
                'internProfile.mentorFeedback',
            ]);
        } elseif ($user->isMentor()) {
            $user->load('mentorProfile');
        }

        return $user;
    }

    private function buildBaseContext(
        User $user,
        Request $request,
        string $activeTab,
        bool $showProjects,
        bool $isPartial = false,
        ?InternProfile $detailIntern = null,
    ): array {
        $officeQuota = AppSetting::officeQuota();
        $officeActiveCount = InternProfile::activeNow()->count();
        $showMentorAlumni = $request->boolean('show_alumni');
        $mentorId = $user->isMentor() ? ($user->mentorProfile?->id ?? 0) : null;

        $needsMentors = ! $isPartial
            || in_array($activeTab, ['overview', 'interns', 'mentors', 'projects', 'users', 'intern-detail'], true);

        $mentors = collect();
        if ($needsMentors) {
            $mentorsQuery = MentorProfile::with('user')
                ->whereHas('user', fn ($q) => $q->where('role', 'MENTOR'))
                ->when($user->isMentor(), fn ($q) => $q->whereKey($mentorId))
                ->withCount([
                    'interns as active_interns_count' => fn ($q) => $q->activeNow(),
                    'interns as total_interns_count',
                ])
                ->orderBy('bps_division');

            if ($activeTab === 'mentors') {
                $mentorsQuery->with([
                    'interns' => fn ($q) => $q
                        ->when(! $showMentorAlumni, fn ($iq) => $iq->activeNow())
                        ->with(['user', 'institution', 'major', 'letters', 'mentor.user', 'monthlyEvaluations'])
                        ->orderByDesc('start_date'),
                ]);
            }
            $mentors = $mentorsQuery->get();

            // Untuk pembimbing pada tab Kelompok Bimbingan dengan show_alumni=1, sertakan juga peserta riwayat bimbingan lama
            if ($activeTab === 'mentors' && $user->isMentor() && $showMentorAlumni && $mentors->isNotEmpty()) {
                $historyInterns = InternProfile::accessibleToMentor($mentorId)
                    ->with(['user', 'institution', 'major', 'letters', 'mentor.user', 'monthlyEvaluations'])
                    ->orderByDesc('start_date')
                    ->get();
                $mentors->first()->setRelation('interns', $historyInterns);
            }
        }

        // Muat $allInterns & $summaryInterns HANYA sesuai kebutuhan tab aktif dan ketat sesuai RBAC
        $allInterns = collect();
        $summaryInterns = collect();
        $evaluationSummaries = collect();
        $mentorSupervised = null;

        if ($activeTab === 'overview') {
            $internRelations = [
                'user:id,name,email,photo_path',
                'institution:id,canonical_name',
                'major:id,canonical_name',
                'mentor.user:id,name,email,photo_path,phone',
                'projects:id,intern_id,status,reviewed_at',
            ];
            if ($user->isMentor() || $user->isIntern()) {
                $internRelations[] = 'monthlyEvaluations:id,intern_id,mentor_id,period_number,score_avg,grade_summary,submitted_at';
                $internRelations[] = 'mentorFeedback:id,intern_id,mentor_id,score_avg,grade_summary,submitted_at';
            }

            $allInterns = InternProfile::with($internRelations)
                ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
                ->when($user->isMentor(), fn ($q) => $q->accessibleToMentor($mentorId))
                ->orderByDesc('start_date')
                ->get();

            $summaryInterns = $allInterns;

            if ($user->isMentor() || $user->isIntern()) {
                $evaluationSummaries = $summaryInterns->mapWithKeys(fn (InternProfile $i) => [
                    $i->id => EvaluationScheduleService::summaryFor($i),
                ]);
                if ($user->isMentor()) {
                    $mentorSupervised = $summaryInterns;
                }
            }
        } elseif ($activeTab === 'mentors') {
            if ($user->isSuperAdmin()) {
                $allInterns = InternProfile::activeNow()
                    ->with([
                        'user:id,name,email,photo_path',
                        'institution:id,canonical_name',
                        'major:id,canonical_name',
                        'mentor:id,bps_division',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            } elseif ($user->isMentor()) {
                $allInterns = InternProfile::accessibleToMentor($mentorId)
                    ->with([
                        'user:id,name,email,photo_path',
                        'institution:id,canonical_name',
                        'major:id,canonical_name',
                        'mentor:id,bps_division',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            }
        } elseif ($activeTab === 'archives' && $user->isSuperAdmin()) {
            $allInterns = InternProfile::select(['id', 'user_id', 'institution_id', 'status', 'start_date', 'end_date'])
                ->with([
                    'user:id,name',
                    'institution:id,canonical_name',
                ])
                ->orderByDesc('start_date')
                ->get();
            $summaryInterns = $allInterns;
        } elseif ($activeTab === 'projects') {
            if ($user->isSuperAdmin()) {
                $allInterns = InternProfile::select(['id', 'user_id', 'institution_id', 'mentor_id', 'status', 'admission_track', 'start_date', 'end_date', 'has_project'])
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                        'mentor.user:id,name',
                        'projects:id,intern_id,status',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            } elseif ($user->isMentor()) {
                $allInterns = InternProfile::activeNow()
                    ->where('mentor_id', $mentorId)
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                        'mentor.user:id,name',
                        'projects:id,intern_id,status',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            }
        } elseif ($activeTab === 'reviews' && $user->isMentor()) {
            $mentorSupervised = InternProfile::accessibleToMentor($mentorId)
                ->with([
                    'user:id,name,email,photo_path',
                    'institution:id,canonical_name',
                    'monthlyEvaluations:id,intern_id,mentor_id,period_number,score_avg,grade_summary,submitted_at',
                    'projects:id,intern_id,status',
                ])
                ->orderByDesc('start_date')
                ->get();
            $summaryInterns = $mentorSupervised;
            $evaluationSummaries = $summaryInterns->mapWithKeys(fn (InternProfile $i) => [
                $i->id => EvaluationScheduleService::summaryFor($i),
            ]);
        }

        $mySupervisedInterns = $user->isMentor() ? $summaryInterns : collect();

        $me = ($user->isIntern() && $user->internProfile) ? $user->internProfile : $user;
        $isLockedIntern = $user->isLockedIntern();
        $mustChangePassword = (bool) $user->must_change_password;
        $needsOnboarding = ! $mustChangePassword && $user->needsOnboarding();
        [$profileIncomplete, $profileIncompleteText] = match (true) {
            $user->isIntern() && $user->internProfile !== null => [
                ! $me->phone || ! $me->gender || ! $me->address || ! $me->emergency_contact_phone,
                'Data diri Anda belum lengkap. Lengkapi nomor WhatsApp, jenis kelamin, alamat domisili, dan kontak darurat di Akun Saya.',
            ],
            $user->mentorProfile !== null => [
                ! $user->phone || ! $user->mentorProfile->position,
                'Data pembimbing Anda belum lengkap. Lengkapi nomor WhatsApp dan jabatan di Akun Saya agar peserta dapat melihat profil pembimbingnya.',
            ],
            default => [
                ! $user->phone,
                'Lengkapi nomor WhatsApp Anda di Akun Saya.',
            ],
        };

        $tabMeta = [
            'overview' => ['group' => 'PRISMA', 'title' => 'Ringkasan'],
            'activities' => ['group' => 'PRISMA', 'title' => 'Aktivitas & Tindak Lanjut'],
            'interns' => ['group' => 'Magang', 'title' => 'Data Peserta'],
            'intern-detail' => ['group' => 'Data Peserta', 'title' => $detailIntern ? $detailIntern->user->name : 'Detail Peserta'],
            'logbooks' => ['group' => 'Magang', 'title' => 'Absen & Logbook'],
            'mentors' => ['group' => 'Magang', 'title' => 'Kelompok Bimbingan'],
            'projects' => ['group' => 'Magang', 'title' => 'Proyek Akhir'],
            'reviews' => ['group' => 'Magang', 'title' => 'Evaluasi'],
            'archives' => ['group' => 'Magang', 'title' => 'Arsip Surat'],
            'institutions' => ['group' => 'Data Master', 'title' => 'Kampus & Jurusan'],
            'users' => ['group' => 'Data Master', 'title' => 'Pengguna'],
            'profile' => ['group' => 'Akun', 'title' => 'Akun Saya'],
            'settings' => ['group' => 'Akun', 'title' => 'Pengaturan'],
        ];

        // Todos & badges: dihitung saat full load, overview, atau halaman pusat aktivitas
        $todos = collect();
        $badges = collect();
        if (! $isPartial || in_array($activeTab, ['overview', 'activities'], true)) {
            $todos = $this->buildTodos(
                $user,
                $officeQuota,
                $officeActiveCount,
                $activeTab === 'overview' ? $summaryInterns : $mentorSupervised,
                $evaluationSummaries
            );
            $badges = $todos->groupBy('tab')->map(fn ($g) => $g->sum(fn ($t) => $t['n'] ?? 1));
            if ($todos->isNotEmpty()) {
                $badges->put('activities', $todos->count());
            }
        }

        // Daftar cepat Command Palette (ketat per role & riwayat pembimbingan)
        $cmdInterns = collect();
        $cmdProjects = collect();
        $cmdLetters = collect();
        if (! $isPartial) {
            if ($user->isSuperAdmin() || $user->isMentor()) {
                $cmdInterns = $allInterns->isNotEmpty()
                    ? $allInterns->take(60)
                    : InternProfile::select(['id', 'user_id', 'institution_id', 'nim_nisn'])
                        ->when($user->isMentor(), fn ($q) => $q->accessibleToMentor($mentorId))
                        ->with(['user:id,name', 'institution:id,canonical_name'])
                        ->orderByDesc('start_date')
                        ->take(60)
                        ->get();
            }
            if ($showProjects) {
                $cmdProjects = InternProject::query()
                    ->select(['id', 'intern_id', 'title'])
                    ->when($user->isIntern(), fn ($q) => $q->where('intern_id', $user->internProfile?->id ?? 0))
                    ->when($user->isMentor(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->accessibleToMentor($mentorId)))
                    ->with('intern.user:id,name')
                    ->latest('updated_at')
                    ->take(40)
                    ->get();
            }
            $cmdLetters = InternshipLetter::query()
                ->select(['id', 'institution_id', 'letter_number', 'type', 'letter_date'])
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)))
                ->when($user->isMentor(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->accessibleToMentor($mentorId)))
                ->with('institution:id,canonical_name')
                ->orderByDesc('letter_date')
                ->take(40)
                ->get();
        }

        return compact(
            'user',
            'officeQuota',
            'officeActiveCount',
            'showMentorAlumni',
            'mentors',
            'allInterns',
            'summaryInterns',
            'showProjects',
            'mySupervisedInterns',
            'evaluationSummaries',
            'isLockedIntern',
            'mustChangePassword',
            'needsOnboarding',
            'profileIncomplete',
            'profileIncompleteText',
            'tabMeta',
            'todos',
            'badges',
            'cmdInterns',
            'cmdProjects',
            'cmdLetters'
        );
    }

    /**
     * Hitung daftar tindakan (Perlu Ditindaklanjuti) yang terstruktur dengan prioritas, kategori, & tautan langsung.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildTodos(
        User $user,
        int $officeQuota,
        int $officeActiveCount,
        ?Collection $preloadedInterns = null,
        ?Collection $preloadedEvalSummaries = null,
    ): Collection {
        $today = today();
        $todos = collect();

        if ($user->isSuperAdmin()) {
            $activeRows = $preloadedInterns !== null
                ? $preloadedInterns->where('is_current', true)
                : InternProfile::activeNow()->select(['id', 'submitted_at', 'mentor_id', 'end_date', 'status'])->get();

            $dueEvalCount = $this->countAllDueEvaluationsFast();
            if ($dueEvalCount) {
                $todos->push([
                    'n' => $dueEvalCount,
                    'priority' => 'high',
                    'category' => 'Evaluasi',
                    'text' => $dueEvalCount . ' periode evaluasi bulanan menunggu penilaian pembimbing',
                    'tab' => 'reviews',
                    'label' => 'Evaluasi',
                    'url' => route('dashboard', ['tab' => 'reviews']),
                ]);
            }

            $endingSoonCount = $activeRows->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= 7)->count();
            if ($endingSoonCount) {
                $todos->push([
                    'n' => $endingSoonCount,
                    'priority' => 'high',
                    'category' => 'Administrasi',
                    'text' => $endingSoonCount . ' peserta selesai magang dalam 7 hari: siapkan surat keterangan selesai',
                    'tab' => 'interns',
                    'label' => 'Data Peserta',
                    'url' => route('dashboard', ['tab' => 'interns', 'filter_group' => 'active']),
                ]);
            }

            $noMentor = $activeRows->whereNull('mentor_id')->count();
            if ($noMentor) {
                $todos->push([
                    'n' => $noMentor,
                    'priority' => 'high',
                    'category' => 'Penempatan',
                    'text' => $noMentor . ' peserta aktif belum punya pembimbing',
                    'tab' => 'mentors',
                    'label' => 'Kelompok Bimbingan',
                    'url' => route('dashboard', ['tab' => 'mentors']),
                ]);
            }

            $notSubmitted = $activeRows->whereNull('submitted_at')->count();
            if ($notSubmitted) {
                $todos->push([
                    'n' => $notSubmitted,
                    'priority' => 'medium',
                    'category' => 'Administrasi',
                    'text' => $notSubmitted . ' peserta aktif belum melengkapi biodata pendaftarannya',
                    'tab' => 'interns',
                    'label' => 'Data Peserta',
                    'url' => route('dashboard', ['tab' => 'interns']),
                ]);
            }

            $pendingLogbooks = DailyLogbook::where('approval_status', 'PENDING')->count();
            if ($pendingLogbooks > 0) {
                $todos->push([
                    'n' => $pendingLogbooks,
                    'priority' => 'medium',
                    'category' => 'Logbook',
                    'text' => $pendingLogbooks . ' entri absen & logbook harian menunggu verifikasi pembimbing',
                    'tab' => 'logbooks',
                    'label' => 'Absen & Logbook',
                    'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'PENDING']),
                ]);
            }

            $overdueMilestones = ProjectMilestone::where('status', '!=', 'DONE')
                ->whereNotNull('target_date')
                ->whereDate('target_date', '<', $today)
                ->count();
            if ($overdueMilestones > 0) {
                $todos->push([
                    'n' => $overdueMilestones,
                    'priority' => 'medium',
                    'category' => 'Proyek & Milestone',
                    'text' => $overdueMilestones . ' milestone proyek melewati target tanggal penyelesaian',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects']),
                ]);
            }

            if ($officeActiveCount >= $officeQuota) {
                $todos->push([
                    'priority' => 'normal',
                    'category' => 'Kapasitas',
                    'text' => 'Kuota kantor BPS sudah penuh (' . $officeActiveCount . '/' . $officeQuota . ' kursi)',
                    'tab' => 'overview',
                    'label' => 'Ringkasan',
                    'url' => route('dashboard', ['tab' => 'overview']),
                ]);
            }

            return $todos;
        }

        if ($user->isMentor()) {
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
                        'text' => 'Evaluasi ' . $nextDue['label'] . ' ' . $i->user->name . ($nextDue['status'] === 'OVERDUE' ? ' melewati tenggat' : ' perlu diisi'),
                        'tab' => 'reviews',
                        'label' => 'Evaluasi',
                        'url' => route('dashboard.interns.show', ['intern' => $i, 'section' => 'evaluations', 'period' => $nextDue['period_number']]),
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
                        'text' => $pendingLogbookCount . ' entri logbook harian peserta bimbingan menunggu verifikasi Anda',
                        'tab' => 'logbooks',
                        'label' => 'Absen & Logbook',
                        'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'PENDING']),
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
                        'text' => $overdueMilestones . ' milestone proyek peserta bimbingan melewati target tanggal',
                        'tab' => 'projects',
                        'label' => 'Proyek Akhir',
                        'url' => route('dashboard', ['tab' => 'projects']),
                    ]);
                }
            }

            $current = $supervised->where('is_current', true);
            foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->contains('status', 'SUBMITTED')) as $i) {
                $pendingCount = $i->projects->where('status', 'SUBMITTED')->count();
                $todos->push([
                    'priority' => 'medium',
                    'category' => 'Proyek & Milestone',
                    'text' => $pendingCount . ' proyek ' . $i->user->name . ' menunggu persetujuan Anda',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects', 'filter_status' => 'SUBMITTED']),
                ]);
            }
            foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->isEmpty()) as $i) {
                $todos->push([
                    'priority' => 'normal',
                    'category' => 'Proyek & Milestone',
                    'text' => $i->user->name . ' belum menambahkan proyek akhir',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects']),
                ]);
            }
            foreach ($current->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= 7) as $i) {
                $todos->push([
                    'priority' => 'high',
                    'category' => 'Evaluasi',
                    'text' => 'Magang ' . $i->user->name . ' berakhir ' . $i->end_date->translatedFormat('d M') . ', pastikan evaluasi bulanannya lengkap',
                    'tab' => 'reviews',
                    'label' => 'Evaluasi',
                    'url' => route('dashboard.interns.show', ['intern' => $i, 'section' => 'evaluations']),
                ]);
            }

            return $todos;
        }

        if ($user->isIntern() && $user->internProfile) {
            $me = $user->internProfile;

            // Cek absen & logbook harian selama magang aktif
            if ($me->is_current && (! $me->start_date || $me->start_date->lte($today))) {
                $hasToday = DailyLogbook::where('intern_id', $me->id)->whereDate('log_date', $today)->exists();
                if (! $hasToday) {
                    $todos->push([
                        'priority' => 'medium',
                        'category' => 'Logbook',
                        'text' => 'Anda belum mencatat absen & logbook harian hari ini',
                        'tab' => 'logbooks',
                        'label' => 'Absen & Logbook',
                        'url' => route('dashboard', ['tab' => 'logbooks']),
                    ]);
                }

                $revisionLogbooks = DailyLogbook::where('intern_id', $me->id)->where('approval_status', 'REVISION')->count();
                if ($revisionLogbooks > 0) {
                    $todos->push([
                        'n' => $revisionLogbooks,
                        'priority' => 'high',
                        'category' => 'Logbook',
                        'text' => $revisionLogbooks . ' entri logbook harian perlu direvisi sesuai catatan pembimbing',
                        'tab' => 'logbooks',
                        'label' => 'Absen & Logbook',
                        'url' => route('dashboard', ['tab' => 'logbooks', 'filter_status' => 'REVISION']),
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
                    'url' => route('dashboard', ['tab' => 'reviews', 'view' => 'feedback']),
                ]);
            }
            if ($me->has_project && $me->projects->isEmpty()) {
                $todos->push([
                    'priority' => 'medium',
                    'category' => 'Proyek & Milestone',
                    'text' => 'Proyek akhir belum ditambahkan',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects']),
                ]);
            } elseif ($me->has_project && $me->projects->contains('status', 'REVISION')) {
                $todos->push([
                    'priority' => 'high',
                    'category' => 'Proyek & Milestone',
                    'text' => 'Ada proyek akhir yang perlu direvisi sesuai catatan pembimbing',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects', 'filter_status' => 'REVISION']),
                ]);
            } elseif ($me->has_project && $me->projects->contains('status', 'SUBMITTED')) {
                $todos->push([
                    'priority' => 'normal',
                    'category' => 'Proyek & Milestone',
                    'text' => 'Proyek akhir Anda menunggu persetujuan pembimbing',
                    'tab' => 'projects',
                    'label' => 'Proyek Akhir',
                    'url' => route('dashboard', ['tab' => 'projects']),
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
                        'text' => $myOverdueMilestones . ' milestone proyek Anda melewati target tanggal',
                        'tab' => 'projects',
                        'label' => 'Proyek Akhir',
                        'url' => route('dashboard', ['tab' => 'projects']),
                    ]);
                }
            }

            if (! $me->letters->contains('type', 'PENERIMAAN')) {
                $todos->push([
                    'priority' => 'normal',
                    'category' => 'Arsip Surat',
                    'text' => 'Surat penerimaan dari BPS belum diarsipkan; unggah jika Anda sudah menerimanya',
                    'tab' => 'archives',
                    'label' => 'Arsip Surat',
                    'url' => route('dashboard', ['tab' => 'archives']),
                ]);
            }
        }

        return $todos;
    }

    /** Nomor batch Pemagangan Nasional dihitung dari pasangan tanggal saja (tanpa PII peserta lain). */
    private function computeKemnakerBatchLabels(): Collection
    {
        $rows = DB::table('intern_profiles')
            ->where('admission_track', 'MAGANGHUB_KEMNAKER')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
            ->orderBy('start_date')
            ->orderBy('end_date')
            ->get(['start_date', 'end_date']);

        $batchSeq = [];
        $labels = collect();
        foreach ($rows as $row) {
            $startStr = substr((string) $row->start_date, 0, 10);
            $endStr = substr((string) $row->end_date, 0, 10);
            $key = $startStr . '|' . $endStr;
            if (! $labels->has($key)) {
                $year = (int) substr($startStr, 0, 4);
                $batchSeq[$year] = ($batchSeq[$year] ?? 0) + 1;
                $labels->put($key, 'Batch ' . $batchSeq[$year] . ' · ' . $year);
            }
        }

        return $labels;
    }

    /** Hitung total periode evaluasi jatuh tempo seluruh peserta lewat 2 query ringan + integer math (< 10 ms). */
    private function countAllDueEvaluationsFast(): int
    {
        $internRows = DB::table('intern_profiles')
            ->whereNotNull('start_date')
            ->whereNotNull('end_date')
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

        $due = 0;
        foreach ($internRows as $row) {
            $due += EvaluationScheduleService::countDueFast(
                $row->start_date,
                $row->end_date,
                $completedMap[(int) $row->id] ?? [],
                $todayDayNum
            );
        }

        return $due;
    }

    /** Query dasar MonthlyEvaluation sesuai RBAC (tanpa eager-load berat). */
    private function scopedMonthlyEvaluationsQuery(User $user)
    {
        $query = MonthlyEvaluation::query();

        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isMentor()) {
            $mentorId = $user->mentorProfile?->id ?? 0;

            return $query->where(function ($q) use ($mentorId) {
                $q->where('mentor_id', $mentorId)
                    ->orWhereHas('intern', fn ($iq) => $iq->where('mentor_id', $mentorId));
            });
        }

        if ($user->isIntern()) {
            return $query->whereHas('intern', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    /** Query dasar MentorFeedback sesuai RBAC (tanpa eager-load berat). */
    private function scopedMentorFeedbacksQuery(User $user)
    {
        $query = MentorFeedback::query();

        if ($user->isSuperAdmin()) {
            return $query;
        }

        if ($user->isMentor()) {
            return $query->where('mentor_id', $user->mentorProfile?->id ?? 0);
        }

        if ($user->isIntern()) {
            return $query->whereHas('intern', fn ($q) => $q->where('user_id', $user->id));
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Agregasi statistik evaluasi bulanan untuk tab Ringkasan langsung di SQL.
     *
     * @return array{count: int, avg: ?float, aspects: Collection<string, float>}
     */
    private function computeOverviewMonthlyStats(User $user): array
    {
        $baseQuery = $this->scopedMonthlyEvaluationsQuery($user);
        $agg = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_count, AVG(score_avg) as avg_score')
            ->first();

        $count = (int) ($agg->total_count ?? 0);
        $avg = $count > 0 && $agg->avg_score !== null ? round((float) $agg->avg_score, 2) : null;

        $aspects = collect();
        if ($count > 0) {
            $evalIdsSubquery = (clone $baseQuery)->select('id');
            $aspects = DB::table('monthly_evaluation_scores')
                ->whereIn('monthly_evaluation_id', $evalIdsSubquery)
                ->where('aspect_scope_snapshot', EvaluationAspect::SCOPE_GLOBAL)
                ->selectRaw('aspect_name_snapshot, AVG(numeric_score) as avg_score, MIN(sort_order) as min_sort, MIN(id) as min_id')
                ->groupBy('aspect_name_snapshot')
                ->orderBy('min_sort')
                ->orderBy('min_id')
                ->limit(8)
                ->get()
                ->mapWithKeys(fn ($row) => [$row->aspect_name_snapshot => round((float) $row->avg_score, 2)]);
        }

        return [
            'count' => $count,
            'avg' => $avg,
            'aspects' => $aspects,
        ];
    }
}
