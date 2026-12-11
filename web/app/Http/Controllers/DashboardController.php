<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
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
use App\Services\EvaluationScheduleService;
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
            'SUPER_ADMIN' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'users', 'profile', 'settings'],
            'MENTOR' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'profile', 'settings'],
            default => ['overview', 'projects', 'archives', 'reviews', 'profile', 'settings'],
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

        // Tab Data Peserta
        $internGroup = in_array($request->query('filter_group'), ['alumni', 'all'], true) ? $request->query('filter_group') : 'active';
        $interns = collect();
        if ($activeTab === 'interns') {
            $internsQuery = InternProfile::with([
                'user',
                'institution',
                'major',
                'mentor:id,bps_division',
            ])
                ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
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
            if ($request->filled('filter_mentor')) {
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

        // Arsip Surat
        $letters = collect();
        $letterTypeCounts = collect();
        $letterYears = collect();
        $letterTotalCount = 0;
        $archiveFilters = ['type' => '', 'institution' => '', 'year' => ''];
        if (in_array($activeTab, ['overview', 'archives'], true)) {
            $lettersBase = InternshipLetter::query()
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)));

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
                    ->map(fn ($d) => \Carbon\Carbon::parse($d)->format('Y'))->unique()->sortDesc()->values();

                $filterType = in_array($request->query('filter_type'), array_keys(InternshipLetter::TYPES), true)
                    ? (string) $request->query('filter_type')
                    : '';
                $filterInstitution = (! $user->isIntern() && $request->filled('filter_institution'))
                    ? (string) $request->integer('filter_institution')
                    : '';
                $filterYear = preg_match('/^\d{4}$/', (string) $request->query('filter_year'))
                    ? (string) $request->query('filter_year')
                    : '';
                $archiveFilters = [
                    'type' => $filterType,
                    'institution' => $filterInstitution,
                    'year' => $filterYear,
                ];

                $letters = (clone $lettersBase)
                    ->when($filterType !== '', fn ($q) => $q->where('type', $filterType))
                    ->when($filterInstitution !== '', fn ($q) => $q->where('institution_id', (int) $filterInstitution))
                    ->when($filterYear !== '', fn ($q) => $q->whereYear('letter_date', (int) $filterYear))
                    ->with([
                        'institution',
                        'interns' => fn ($q) => $q->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))->with('user'),
                    ])->withCount('interns')->orderByDesc('letter_date')->paginate(12)->withQueryString();
            }
        }

        // Proyek Akhir
        $projects = collect();
        $projectStats = ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0];
        $projectFilters = ['status' => '', 'category' => '', 'division' => ''];
        if ($showProjects && $activeTab === 'projects') {
            $projectsBase = InternProject::query()
                ->when($user->isIntern(), fn ($q) => $q->where('intern_id', $user->internProfile?->id ?? 0))
                ->when($user->isMentor(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->where('mentor_id', $user->mentorProfile?->id ?? 0)));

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
                ->with(['intern.user', 'intern.institution', 'intern.mentor.user', 'reviewer'])
                ->latest('updated_at')
                ->paginate(12)
                ->withQueryString();
        }

        // Evaluasi Bulanan & Umpan Balik Pembimbing
        $visibleMonthlyEvaluations = collect();
        $visibleMentorFeedbacks = collect();
        $unlockedMentorFeedbacks = collect();
        $overviewMonthlyStats = null;
        $globalAspects = collect();
        $myCurriculumAspects = collect();
        $mentorDueQueue = collect();
        $myPeriods = collect();
        $myFeedbackState = null;
        $reviewView = $request->query('view', '');

        if ($activeTab === 'overview') {
            $overviewMonthlyStats = $this->computeOverviewMonthlyStats($user);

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
            'visibleMonthlyEvaluations',
            'visibleMentorFeedbacks',
            'unlockedMentorFeedbacks',
            'overviewMonthlyStats',
            'globalAspects',
            'myCurriculumAspects',
            'mentorDueQueue',
            'myPeriods',
            'myFeedbackState',
            'reviewView'
        )));
    }

    /** Halaman Detail Peserta Dedicated (Biodata, Berkas, Histori Evaluasi Bulanan, Proyek, Umpan Balik). */
    public function showIntern(Request $request, InternProfile $intern): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        if ($user->isIntern()) {
            abort_unless($user->internProfile?->id === $intern->id, 403, 'Anda hanya dapat melihat halaman detail Anda sendiri.');
        }

        $intern->load([
            'user',
            'institution',
            'major',
            'mentor.user',
            'letters',
            'projects.reviewer',
            'monthlyEvaluations.scores',
            'monthlyEvaluations.mentor.user',
            'mentorFeedback.mentor.user',
        ]);

        $showProjects = ! $user->isIntern() || $user->internProfile?->has_project;
        $activeTab = 'intern-detail';
        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial, $intern);

        EvaluationAspect::ensureDefaultGlobalAspects();

        $isOwnMentor = $user->isMentor() && $user->mentorProfile && $intern->mentor_id === $user->mentorProfile->id;
        $isOwnIntern = $user->isIntern() && $user->internProfile?->id === $intern->id;

        $canEditIntern = $user->isSuperAdmin() || $isOwnMentor || ($isOwnIntern && ! $intern->is_locked);
        $canViewEvaluations = $user->isSuperAdmin() || $isOwnMentor || $isOwnIntern;
        $canSubmitEvaluation = $isOwnMentor;
        $canViewFeedback = $user->isSuperAdmin() || $isOwnMentor || $isOwnIntern;

        $detailEvalSummary = EvaluationScheduleService::summaryFor($intern);
        $periods = $detailEvalSummary['periods'];

        $allowedSections = ['profile'];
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

        // Rata-rata per aspek sepanjang histori evaluasi bulanan peserta ini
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

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, [
            'activeTab' => $activeTab,
            'detailIntern' => $intern,
            'detailSection' => $detailSection,
            'detailEvalSummary' => $detailEvalSummary,
            'detailSelectedSlot' => $selectedSlot,
            'detailAspectAverages' => $detailAspectAverages,
            'activeGlobalAspects' => $activeGlobalAspects,
            'activeCurriculumAspects' => $activeCurriculumAspects,
            'canEditIntern' => $canEditIntern,
            'canViewEvaluations' => $canViewEvaluations,
            'canSubmitEvaluation' => $canSubmitEvaluation,
            'canViewFeedback' => $canViewFeedback,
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
            'projects' => collect(),
            'projectStats' => ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0],
            'visibleMonthlyEvaluations' => collect(),
            'visibleMentorFeedbacks' => collect(),
            'unlockedMentorFeedbacks' => collect(),
            'overviewMonthlyStats' => null,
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

        $needsMentors = ! $isPartial
            || in_array($activeTab, ['overview', 'interns', 'mentors', 'projects', 'users', 'intern-detail'], true);

        $mentors = collect();
        if ($needsMentors) {
            $mentorsQuery = MentorProfile::with('user')
                ->whereHas('user', fn ($q) => $q->where('role', 'MENTOR'))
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
        }

        // Muat $allInterns & $summaryInterns HANYA sesuai kebutuhan tab aktif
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
                ->orderByDesc('start_date')
                ->get();

            $summaryInterns = $user->isMentor()
                ? $allInterns->where('mentor_id', $user->mentorProfile?->id)->values()
                : $allInterns;

            if ($user->isMentor() || $user->isIntern()) {
                $evaluationSummaries = $summaryInterns->mapWithKeys(fn (InternProfile $i) => [
                    $i->id => EvaluationScheduleService::summaryFor($i),
                ]);
                if ($user->isMentor()) {
                    $mentorSupervised = $summaryInterns;
                }
            }
        } elseif ($activeTab === 'mentors') {
            // Hanya peserta aktif yang dibutuhkan untuk unassigned list & modal assign
            $allInterns = InternProfile::activeNow()
                ->with([
                    'user:id,name,email,photo_path',
                    'institution:id,canonical_name',
                    'major:id,canonical_name',
                    'mentor:id,bps_division',
                ])
                ->orderByDesc('start_date')
                ->get();
            $summaryInterns = $user->isMentor()
                ? $allInterns->where('mentor_id', $user->mentorProfile?->id)->values()
                : $allInterns;
        } elseif ($activeTab === 'archives' && $user->isSuperAdmin()) {
            // Hanya daftar ringkas untuk checklist modal unggah surat Super Admin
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
                    ->where('mentor_id', $user->mentorProfile?->id ?? 0)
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
            $mentorSupervised = InternProfile::where('mentor_id', $user->mentorProfile?->id ?? 0)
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

        // Status akun / banner (murah O(1), dipakai di index & partial)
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
            'interns' => ['group' => 'Magang', 'title' => 'Data Peserta'],
            'intern-detail' => ['group' => 'Data Peserta', 'title' => $detailIntern ? $detailIntern->user->name : 'Detail Peserta'],
            'mentors' => ['group' => 'Magang', 'title' => 'Kelompok Bimbingan'],
            'projects' => ['group' => 'Magang', 'title' => 'Proyek Akhir'],
            'reviews' => ['group' => 'Magang', 'title' => 'Evaluasi'],
            'archives' => ['group' => 'Magang', 'title' => 'Arsip Surat'],
            'institutions' => ['group' => 'Data Master', 'title' => 'Kampus & Jurusan'],
            'users' => ['group' => 'Data Master', 'title' => 'Pengguna'],
            'profile' => ['group' => 'Akun', 'title' => 'Akun Saya'],
            'settings' => ['group' => 'Akun', 'title' => 'Pengaturan'],
        ];

        // Todos & badges: hanya dihitung saat full load atau saat merender tab overview
        $todos = collect();
        $badges = collect();
        if (! $isPartial || $activeTab === 'overview') {
            $todos = $this->buildTodos(
                $user,
                $officeQuota,
                $officeActiveCount,
                $activeTab === 'overview' ? $summaryInterns : $mentorSupervised,
                $evaluationSummaries
            );
            $badges = $todos->groupBy('tab')->map(fn ($g) => $g->sum(fn ($t) => $t['n'] ?? 1));
        }

        // Daftar cepat Command Palette (hanya saat full load, terlepas dari tab awal)
        $cmdInterns = collect();
        $cmdProjects = collect();
        $cmdLetters = collect();
        if (! $isPartial) {
            if ($user->isSuperAdmin() || $user->isMentor()) {
                $cmdInterns = $allInterns->isNotEmpty()
                    ? $allInterns->take(60)
                    : InternProfile::select(['id', 'user_id', 'institution_id', 'nim_nisn'])
                        ->with(['user:id,name', 'institution:id,canonical_name'])
                        ->orderByDesc('start_date')
                        ->take(60)
                        ->get();
            }
            if ($showProjects) {
                $cmdProjects = InternProject::query()
                    ->select(['id', 'intern_id', 'title'])
                    ->when($user->isIntern(), fn ($q) => $q->where('intern_id', $user->internProfile?->id ?? 0))
                    ->when($user->isMentor(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->where('mentor_id', $user->mentorProfile?->id ?? 0)))
                    ->with('intern.user:id,name')
                    ->latest('updated_at')
                    ->take(40)
                    ->get();
            }
            $cmdLetters = InternshipLetter::query()
                ->select(['id', 'institution_id', 'letter_number', 'type', 'letter_date'])
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)))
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
     * Hitung daftar tindakan (Perlu Ditindaklanjuti) dengan query minimal + integer math cepat.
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

            $notSubmitted = $activeRows->whereNull('submitted_at')->count();
            if ($notSubmitted) {
                $todos->push(['n' => $notSubmitted, 'text' => $notSubmitted . ' peserta aktif belum melengkapi biodata pendaftarannya', 'tab' => 'interns', 'label' => 'Data Peserta']);
            }

            $endingSoonCount = $activeRows->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= 7)->count();
            if ($endingSoonCount) {
                $todos->push(['n' => $endingSoonCount, 'text' => $endingSoonCount . ' peserta selesai magang dalam 7 hari: siapkan surat keterangan selesai', 'tab' => 'interns', 'label' => 'Data Peserta']);
            }

            $noMentor = $activeRows->whereNull('mentor_id')->count();
            if ($noMentor) {
                $todos->push(['n' => $noMentor, 'text' => $noMentor . ' peserta aktif belum punya pembimbing', 'tab' => 'mentors', 'label' => 'Kelompok Bimbingan']);
            }

            if ($officeActiveCount >= $officeQuota) {
                $todos->push(['text' => 'Kuota kantor BPS sudah penuh (' . $officeActiveCount . '/' . $officeQuota . ' kursi)', 'tab' => 'overview', 'label' => 'Ringkasan']);
            }

            $dueEvalCount = $this->countAllDueEvaluationsFast();
            if ($dueEvalCount) {
                $todos->push(['n' => $dueEvalCount, 'text' => $dueEvalCount . ' periode evaluasi bulanan menunggu penilaian pembimbing', 'tab' => 'reviews', 'label' => 'Evaluasi']);
            }

            return $todos;
        }

        if ($user->isMentor()) {
            $supervised = $preloadedInterns;
            if ($supervised === null) {
                $supervised = InternProfile::where('mentor_id', $user->mentorProfile?->id ?? 0)
                    ->with([
                        'user:id,name',
                        'monthlyEvaluations:id,intern_id,period_number,score_avg',
                        'projects:id,intern_id,status',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
            }

            $evalMap = ($preloadedEvalSummaries && $preloadedEvalSummaries->isNotEmpty())
                ? $preloadedEvalSummaries
                : $supervised->mapWithKeys(fn (InternProfile $i) => [$i->id => EvaluationScheduleService::summaryFor($i)]);

            foreach ($supervised as $i) {
                $sum = $evalMap->get($i->id);
                if ($sum && ($sum['due'] ?? 0) > 0) {
                    $nextDue = $sum['next_due'];
                    $todos->push([
                        'text' => 'Evaluasi ' . $nextDue['label'] . ' ' . $i->user->name . ($nextDue['status'] === 'OVERDUE' ? ' melewati tenggat' : ' perlu diisi'),
                        'tab' => 'reviews',
                        'label' => 'Evaluasi',
                    ]);
                }
            }

            $current = $supervised->where('is_current', true);
            foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->contains('status', 'SUBMITTED')) as $i) {
                $pendingCount = $i->projects->where('status', 'SUBMITTED')->count();
                $todos->push(['text' => $pendingCount . ' proyek ' . $i->user->name . ' menunggu persetujuan Anda', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
            }
            foreach ($current->filter(fn ($i) => $i->has_project && $i->projects->isEmpty()) as $i) {
                $todos->push(['text' => $i->user->name . ' belum menambahkan proyek akhir', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
            }
            foreach ($current->filter(fn ($i) => $i->end_date && $today->diffInDays($i->end_date, false) <= 7) as $i) {
                $todos->push(['text' => 'Magang ' . $i->user->name . ' berakhir ' . $i->end_date->translatedFormat('d M') . ', pastikan evaluasi bulanannya lengkap', 'tab' => 'reviews', 'label' => 'Evaluasi']);
            }

            return $todos;
        }

        if ($user->isIntern() && $user->internProfile) {
            $me = $user->internProfile;
            $fbState = MentorFeedback::submissionStateFor($me);
            if ($fbState['can']) {
                $todos->push(['text' => 'Evaluasi akhir pembimbing sudah dibuka — silakan isi sebelum magang berakhir', 'tab' => 'reviews', 'label' => 'Evaluasi']);
            }
            if ($me->has_project && $me->projects->isEmpty()) {
                $todos->push(['text' => 'Proyek akhir belum ditambahkan', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
            } elseif ($me->has_project && $me->projects->contains('status', 'REVISION')) {
                $todos->push(['text' => 'Ada proyek akhir yang perlu direvisi sesuai catatan pembimbing', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
            } elseif ($me->has_project && $me->projects->contains('status', 'SUBMITTED')) {
                $todos->push(['text' => 'Proyek akhir Anda menunggu persetujuan pembimbing', 'tab' => 'projects', 'label' => 'Proyek Akhir']);
            }
            if (! $me->letters->contains('type', 'PENERIMAAN')) {
                $todos->push(['text' => 'Surat penerimaan dari BPS belum diarsipkan; unggah jika Anda sudah menerimanya', 'tab' => 'archives', 'label' => 'Arsip Surat']);
            }
        }

        return $todos;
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
     * Agregasi statistik evaluasi bulanan untuk tab Ringkasan langsung di SQL
     * (menghindari hidrasi ribuan model Eloquent MonthlyEvaluationScore).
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
