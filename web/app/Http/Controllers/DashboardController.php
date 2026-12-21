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
use App\Models\User;
use App\Services\DashboardTodoService;
use App\Services\EvaluationScheduleService;
use App\Support\DashboardNavigation;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** @var list<int> */
    public const PER_PAGE_OPTIONS = [12, 24, 48, 96];

    /**
     * Toggle visibilitas blok Ringkasan (single source of truth untuk controller & view).
     * Disembunyikan sementara dari tampilan untuk evaluasi ulang tanpa menghapus kode.
     *
     * @var array<string, bool>
     */
    public const OVERVIEW_WIDGETS = [
        'todos' => false,            // "Perlu Ditindaklanjuti" / "Tugas & Prioritas Saya"
        'activities' => false,       // "Aktivitas Terbaru" / "Jejak Aktivitas Saya"
        'distributions' => false,    // Super Admin: "Distribusi Peserta per Fungsi"
        'track_and_scores' => false, // Super Admin: "Jalur Magang & Skor Evaluasi" | Mentor & Intern: "Indeks Evaluasi"
    ];

    /**
     * Opsi A (First-Covering Tier): izinkan semua tier < total, ditambah 1 tier pertama yang >= total.
     *
     * @param  list<int>  $options
     */
    public static function maxPerPageOptionForTotal(int $total, array $options = self::PER_PAGE_OPTIONS): int
    {
        foreach ($options as $opt) {
            if ($opt >= $total) {
                return $opt;
            }
        }

        return (int) end($options);
    }

    private function resolveRequestedPerPage(Request $request): int
    {
        $requested = $request->integer('per_page');

        return in_array($requested, self::PER_PAGE_OPTIONS, true) ? $requested : self::PER_PAGE_OPTIONS[0];
    }

    private function paginateAdaptive(Builder $query, Request $request): LengthAwarePaginator
    {
        $requested = $this->resolveRequestedPerPage($request);
        $paginator = (clone $query)->paginate($requested)->withQueryString();
        $maxTier = self::maxPerPageOptionForTotal($paginator->total());

        if ($requested > $maxTier) {
            return $query->paginate($maxTier)->withQueryString();
        }

        return $paginator;
    }

    public function index(Request $request): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        $activeTab = $request->query('tab', 'overview');
        $showProjects = ! $user->isIntern() || (bool) $user->internProfile?->has_project;
        $allowedTabs = DashboardNavigation::allowedTabsFor($user->role, $showProjects);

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
        $internIssueFilter = in_array($request->query('filter_issue'), ['ending_soon', 'incomplete'], true)
            ? (string) $request->query('filter_issue')
            : '';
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
            if ($internIssueFilter === 'ending_soon') {
                $internsQuery->activeNow()
                    ->whereNotNull('end_date')
                    ->whereDate('end_date', '<=', today()->addDays(7));
            } elseif ($internIssueFilter === 'incomplete') {
                $internsQuery->activeNow()->whereNull('submitted_at');
            }

            $interns = $this->paginateAdaptive($internsQuery, $request);
        }

        $needsMasterData = in_array($activeTab, ['interns', 'archives'], true) || $user->needsOnboarding();
        $institutions = $needsMasterData
            ? Institution::withCount([
                'interns',
                'interns as active_interns_count' => fn ($q) => $q->activeNow(),
            ])->orderByDesc('interns_count')->get()
            : collect();

        $majors = $user->needsOnboarding()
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
        if (in_array($activeTab, ['overview', 'archives'], true) && ($activeTab === 'archives' || self::OVERVIEW_WIDGETS['activities'])) {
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

                $lettersQuery = (clone $lettersBase)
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
                    ])->withCount('interns')->orderByDesc('letter_date');
                $letters = $this->paginateAdaptive($lettersQuery, $request);
            }
        }

        // Proyek Akhir + Milestone & Riwayat (Pembimbing melihat proyek peserta yang sedang/pernah ia bimbing)
        $projects = collect();
        $projectStats = ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0];
        $projectFilters = ['status' => '', 'category' => '', 'division' => '', 'issue' => ''];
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
            $filterIssue = $request->query('filter_issue') === 'overdue_milestone'
                ? 'overdue_milestone'
                : '';
            $projectFilters = [
                'status' => $filterStatus,
                'category' => $filterCategory,
                'division' => $filterDivision,
                'issue' => $filterIssue,
            ];

            $projectsQuery = (clone $projectsBase)
                ->when($filterStatus !== '', fn ($q) => $q->where('status', $filterStatus))
                ->when($filterCategory !== '', fn ($q) => $q->where('category', $filterCategory))
                ->when($filterDivision !== '', fn ($q) => $q->whereHas('intern.mentor', fn ($mq) => $mq->where('bps_division', $filterDivision)))
                ->when($filterIssue === 'overdue_milestone', fn ($q) => $q->whereHas('milestones', fn ($mq) => $mq
                    ->where('status', '!=', 'DONE')
                    ->whereNotNull('target_date')
                    ->whereDate('target_date', '<', today())))
                ->with([
                    'intern.user',
                    'intern.institution',
                    'intern.mentor.user',
                    'reviewer',
                    'milestones',
                    'histories.actor:id,name',
                ])
                ->latest('updated_at');
            $projects = $this->paginateAdaptive($projectsQuery, $request);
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

            $logbooksQuery = (clone $logbookBase)
                ->when($filterLogStatus !== '', fn ($q) => $q->where('approval_status', $filterLogStatus))
                ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,bps_division', 'reviewer:id,name'])
                ->orderByDesc('log_date')
                ->orderByDesc('id');
            $logbooks = $this->paginateAdaptive($logbooksQuery, $request);

            if ($user->isIntern() && $user->internProfile) {
                $todayLogbook = DailyLogbook::where('intern_id', $user->internProfile->id)
                    ->whereDate('log_date', today())
                    ->first();
            }
        }

        // Pusat Aktivitas & Tindak Lanjut (Satu halaman untuk Semua Aktivitas + Perlu Ditindaklanjuti)
        $activityView = 'todos';
        $activityLogs = collect();
        $activityReadStates = [];
        $activityFilters = ['category' => '', 'intern_id' => '', 'read' => ''];
        $activityStats = ['todos' => 0, 'high_todos' => 0, 'today_logs' => 0, 'total_logs' => 0, 'unread_logs' => 0];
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
            $filterRead = $request->query('filter_read') === 'unread' ? 'unread' : '';
            $activityFilters = [
                'category' => $filterCat,
                'intern_id' => $filterActIntern,
                'read' => $filterRead,
            ];

            $actBase = ActivityLog::visibleTo($user);
            $unreadLogsCount = $base['unreadActivityCount'] ?? ActivityLog::unreadFor($user)->count();
            $activityStats = [
                'todos' => $base['todos']->count(),
                'high_todos' => $base['todos']->where('priority', 'high')->count(),
                'today_logs' => (clone $actBase)->whereDate('created_at', today())->count(),
                'total_logs' => (clone $actBase)->count(),
                'unread_logs' => $unreadLogsCount,
            ];

            $activityQuery = ($filterRead === 'unread' ? ActivityLog::unreadFor($user) : (clone $actBase))
                ->when($filterCat !== '', fn ($q) => $q->where('category', $filterCat))
                ->when($filterActIntern !== '', fn ($q) => $q->where('intern_id', (int) $filterActIntern))
                ->with(['actor:id,name,role', 'intern.user:id,name', 'mentor.user:id,name'])
                ->orderByDesc('created_at')
                ->orderByDesc('id');
            $activityLogs = $this->paginateAdaptive($activityQuery, $request);

            $pageLogIds = $activityLogs->getCollection()->pluck('id')->all();
            if ($pageLogIds !== []) {
                $activityReadStates = DB::table('activity_log_reads')
                    ->where('user_id', $user->id)
                    ->whereIn('activity_log_id', $pageLogIds)
                    ->pluck('is_read', 'activity_log_id')
                    ->map(fn ($v) => (bool) $v)
                    ->all();
            }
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

            if (self::OVERVIEW_WIDGETS['activities']) {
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
            }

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

            $visibleMonthlyEvaluations = $this->paginateAdaptive(MonthlyEvaluation::visibleTo($user), $request);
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
            $accountsQuery = User::with(['mentorProfile', 'internProfile.institution'])
                ->orderBy('role')
                ->orderBy('name');
            $accounts = $this->paginateAdaptive($accountsQuery, $request);
        }

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        $overviewWidgets = self::OVERVIEW_WIDGETS;

        return view($viewName, array_merge($base, compact(
            'accounts',
            'accountStats',
            'activeTab',
            'overviewWidgets',
            'interns',
            'internGroup',
            'internIssueFilter',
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
            'activityReadStates',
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

        $showProjects = ! $user->isIntern() || (bool) $user->internProfile?->has_project;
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

        $tabMeta = DashboardNavigation::tabMeta($detailIntern?->user?->name);
        $activeMeta = DashboardNavigation::resolveActiveMeta($tabMeta, $activeTab);
        $navGroups = $isPartial ? [] : DashboardNavigation::sidebarGroupsFor($user->role, $showProjects);
        $cmdNavItems = $isPartial ? [] : DashboardNavigation::commandPaletteNavItemsFor($user->role, $showProjects);

        // Todos & Unread Activity count: dihitung saat full load, overview, atau halaman pusat aktivitas
        $todos = collect();
        $unreadActivityCount = null;
        if (! $isPartial || in_array($activeTab, ['overview', 'activities'], true)) {
            $todos = DashboardTodoService::forUser(
                $user,
                $officeQuota,
                $officeActiveCount,
                $activeTab === 'overview' ? $summaryInterns : $mentorSupervised,
                $evaluationSummaries
            );
            $unreadActivityCount = ActivityLog::unreadFor($user)->count();
        }
        $urgentTodoCount = $todos->where('priority', 'high')->count();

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
            'activeMeta',
            'navGroups',
            'cmdNavItems',
            'todos',
            'unreadActivityCount',
            'urgentTodoCount',
            'cmdInterns',
            'cmdProjects',
            'cmdLetters'
        );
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
