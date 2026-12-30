<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AppSetting;
use App\Models\DailyLogbook;
use App\Models\Division;
use App\Models\EvaluationAspect;
use App\Models\GovernanceAuditLog;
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
use App\Services\QrCodeSvgService;
use App\Services\TotpService;
use App\Support\DashboardNavigation;
use App\Support\DashboardWidgetRegistry;
use App\Support\EvaluationScale;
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
    public const PER_PAGE_OPTIONS = [10, 20, 50, 100];

    /** @var list<int> */
    public const DEFAULT_PER_PAGE_OPTIONS = [10, 20, 50];

    /**
     * Toggle visibilitas blok Ringkasan (single source of truth untuk controller & view).
     * Disembunyikan sementara dari tampilan untuk evaluasi ulang tanpa menghapus kode.
     *
     * @var array<string, bool>
     */
    public const OVERVIEW_WIDGETS = [
        'todos' => false,            // "Perlu Ditindaklanjuti" / "Tugas & Prioritas Saya"
        'activities' => false,       // "Aktivitas Terbaru" / "Jejak Aktivitas Saya"
        'distributions' => false,    // "Distribusi Peserta per Divisi"
        'track_and_scores' => false, // "Jalur Magang & Skor Evaluasi" | Mentor & Intern: "Indeks Evaluasi"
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

    private function resolveRequestedPerPage(Request $request, ?User $user = null): int
    {
        if ($request->filled('per_page')) {
            $requested = $request->integer('per_page');

            return in_array($requested, self::PER_PAGE_OPTIONS, true) ? $requested : self::PER_PAGE_OPTIONS[0];
        }

        $preferred = (int) ($user?->preference('default_per_page', self::PER_PAGE_OPTIONS[0]) ?? self::PER_PAGE_OPTIONS[0]);

        return in_array($preferred, self::PER_PAGE_OPTIONS, true) ? $preferred : self::PER_PAGE_OPTIONS[0];
    }

    private function paginateAdaptive(Builder $query, Request $request): LengthAwarePaginator
    {
        /** @var ?User $authUser */
        $authUser = Auth::user();
        $requested = $this->resolveRequestedPerPage($request, $authUser);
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

        $showProjects = true;
        $allowedTabs = DashboardNavigation::allowedTabsFor($user->role, $showProjects);

        if ($request->has('tab')) {
            $activeTab = (string) $request->query('tab', 'overview');
        } else {
            $preferredTab = (string) $user->preference('default_tab', 'overview');
            $activeTab = in_array($preferredTab, $allowedTabs, true) ? $preferredTab : 'overview';
        }

        if ($user->must_change_password) {
            $activeTab = 'settings';
        } elseif ($user->needsOnboarding()) {
            $activeTab = 'overview';
        } elseif (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'overview';
        }

        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial);
        $widgetPrefs = $user->widgetPreferences();
        $activeWidgetPreset = $user->activeWidgetPreset();
        $widgetCatalog = in_array($activeTab, ['settings', 'overview'], true)
            ? DashboardWidgetRegistry::groupedCatalogForRole($user->role, $widgetPrefs)
            : [];
        $overviewWidgets = [
            'kpis' => (bool) ($widgetPrefs['overview.kpis'] ?? true),
            'calendar' => (bool) ($widgetPrefs['overview.calendar'] ?? false),
            'distributions' => (bool) ($widgetPrefs['overview.distributions'] ?? false),
            'demographics' => (bool) ($widgetPrefs['overview.demographics'] ?? false),
            'division_load' => (bool) ($widgetPrefs['overview.division_load'] ?? false),
            'track_and_scores' => (bool) ($widgetPrefs['overview.track_and_scores'] ?? false),
            'todos' => (bool) ($widgetPrefs['overview.todos'] ?? false),
            'activities' => (bool) ($widgetPrefs['overview.activities'] ?? false),
        ];

        $mentorId = $user->canMentor() ? ($user->mentorProfile?->id ?? 0) : null;
        $isPureMentor = $user->isMentor();
        $isDualHat = $user->isDualHatMentor();
        $dualHatScope = ($isDualHat && $request->query('scope') === 'mine') ? 'mine' : 'all';
        $scopeToOwnMentor = $isPureMentor || ($isDualHat && $dualHatScope === 'mine');

        // Tab Data Mentor (2 sub-halaman: directory & grouping)
        $mentorView = 'directory';
        $mentorFilters = ['division' => '', 'load' => 'all'];
        $filteredMentors = collect();
        $unassignedActiveInterns = collect();
        $unassignedActiveCount = 0;
        $mentorAnalytics = null;
        if ($activeTab === 'mentors') {
            $reqMentorView = (string) $request->query('view', $request->query('from_inbox') === 'unassigned' ? 'grouping' : 'directory');
            $mentorView = in_array($reqMentorView, ['directory', 'grouping'], true) ? $reqMentorView : 'directory';

            if ($mentorView === 'grouping') {
                $unassignedActiveInterns = InternProfile::activeNow()
                    ->whereNull('mentor_id')
                    ->with([
                        'user:id,name,email,photo_path',
                        'institution:id,canonical_name',
                        'major:id,canonical_name',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $unassignedActiveCount = $unassignedActiveInterns->count();
            } else {
                $unassignedActiveCount = InternProfile::activeNow()
                    ->whereNull('mentor_id')
                    ->count();

                $filterDiv = $request->filled('filter_division') ? (string) $request->integer('filter_division') : '';
                $filterLoad = in_array($request->query('filter_load'), ['active', 'empty', 'all'], true)
                    ? (string) $request->query('filter_load')
                    : 'all';
                $mentorFilters = ['division' => $filterDiv, 'load' => $filterLoad];

                $filteredMentors = $base['mentors']
                    ->when($filterDiv !== '', fn ($c) => $c->where('division_id', (int) $filterDiv))
                    ->when($filterLoad === 'active', fn ($c) => $c->filter(fn (MentorProfile $m) => (int) $m->active_interns_count > 0))
                    ->when($filterLoad === 'empty', fn ($c) => $c->filter(fn (MentorProfile $m) => (int) $m->active_interns_count === 0))
                    ->values();

                if (DashboardWidgetRegistry::isPageAnalyticsActive('mentors', $widgetPrefs)) {
                    $totalMentors = $filteredMentors->count();
                    $activeMentorsCount = $filteredMentors->filter(fn (MentorProfile $m) => (int) $m->active_interns_count > 0)->count();
                    $availableMentorsCount = $totalMentors - $activeMentorsCount;
                    $totalActiveInterns = (int) $filteredMentors->sum('active_interns_count');

                    $byDivision = $filteredMentors
                        ->groupBy(fn (MentorProfile $m) => $m->division_name ?: 'Lainnya')
                        ->map(fn (Collection $group, string $divName) => [
                            'label' => $divName,
                            'interns' => (int) $group->sum('active_interns_count'),
                            'mentors' => $group->count(),
                            'active_mentors' => $group->filter(fn (MentorProfile $m) => (int) $m->active_interns_count > 0)->count(),
                        ])
                        ->sortByDesc('interns')
                        ->values()
                        ->all();

                    $mentorAnalytics = [
                        'total_mentors' => $totalMentors,
                        'active_mentors' => $activeMentorsCount,
                        'available_mentors' => $availableMentorsCount,
                        'total_active_interns' => $totalActiveInterns,
                        'avg_load' => $activeMentorsCount > 0 ? round($totalActiveInterns / $activeMentorsCount, 1) : 0.0,
                        'by_division' => $byDivision,
                        'scope_label' => $filterDiv !== '' ? 'Divisi terpilih' : 'Semua divisi',
                    ];
                }
            }
        }

        // Tab Pengaturan (Unicorn-Tech Settings Layout: appearance | workspace | analytics | security | office | policy | pdf | academic)
        $canViewOfficeSettings = $user->canViewAllOfficeData();
        $allowedSettingsSections = $canViewOfficeSettings
            ? ['appearance', 'workspace', 'analytics', 'security', 'office', 'policy', 'pdf', 'academic']
            : ['appearance', 'workspace', 'analytics', 'security'];
        $reqSettingsSection = (string) $request->query('section', '');
        if ($user->must_change_password) {
            $settingsSection = 'security';
        } elseif ($canViewOfficeSettings && $request->query('from_inbox') === 'quota') {
            $settingsSection = 'office';
        } elseif (in_array($reqSettingsSection, $allowedSettingsSections, true)) {
            $settingsSection = $reqSettingsSection;
        } else {
            $settingsSection = 'appearance';
        }

        $activeSessions = collect();
        $sessionDriver = (string) config('session.driver', 'database');
        $twoFactorQrSvg = null;
        $twoFactorManualSecret = null;
        $twoFactorRecoveryCount = is_array($user->two_factor_recovery_codes) ? count($user->two_factor_recovery_codes) : 0;
        $devEmailOtp = session('dev_email_otp');
        $freshRecoveryCodes = session('two_factor_recovery_codes_once');
        $defaultTabOptions = [];
        $internshipPolicies = AppSetting::internshipPolicies();
        $pdfIdentity = AppSetting::pdfIdentity();
        $settingsInstitutions = collect();
        $settingsMajors = collect();
        $academicSub = in_array($request->query('academic_sub'), ['institutions', 'majors'], true)
            ? (string) $request->query('academic_sub')
            : 'institutions';
        $activeGlobalAspectsCount = 0;
        $activeMentorFeedbackAspectsCount = 0;

        if ($activeTab === 'settings') {
            $activeSessions = $this->buildActiveSessions($user, $request);
            if ($settingsSection === 'security' && $user->hasPendingTwoFactorSetup() && $user->two_factor_secret) {
                $totpService = app(TotpService::class);
                $qrService = app(QrCodeSvgService::class);
                $otpUri = $totpService->provisioningUri($user->email, $user->two_factor_secret);
                $twoFactorQrSvg = $qrService->renderSvg($otpUri);
                $twoFactorManualSecret = $totpService->formatSecretForDisplay($user->two_factor_secret);
            }
            foreach (DashboardNavigation::sidebarGroupsFor($user->role, $showProjects) as $navGroup) {
                foreach ($navGroup['items'] as $navItem) {
                    $defaultTabOptions[] = [
                        'id' => $navItem['id'],
                        'label' => $navItem['label'],
                        'group' => $navGroup['group'],
                    ];
                }
            }
            $defaultTabOptions[] = [
                'id' => 'activities',
                'label' => 'Aktivitas & Tindak Lanjut',
                'group' => 'Utama',
            ];

            if ($canViewOfficeSettings) {
                if ($settingsSection === 'policy') {
                    EvaluationAspect::ensureDefaultGlobalAspects();
                    EvaluationAspect::ensureDefaultMentorFeedbackAspects();
                    $activeGlobalAspectsCount = EvaluationAspect::global()->active()->count();
                    $activeMentorFeedbackAspectsCount = EvaluationAspect::mentorFeedback()->active()->count();
                } elseif ($settingsSection === 'academic') {
                    $settingsInstitutions = Institution::query()
                        ->withCount([
                            'interns',
                            'interns as active_interns_count' => fn ($q) => $q->activeNow(),
                            'letters',
                        ])
                        ->orderBy('canonical_name')
                        ->get();

                    $settingsMajors = Major::query()
                        ->withCount([
                            'interns',
                            'interns as active_interns_count' => fn ($q) => $q->activeNow(),
                        ])
                        ->orderBy('canonical_name')
                        ->get();
                }
            }
        }

        // Tab Data Peserta
        $internGroup = in_array($request->query('filter_group'), ['alumni', 'all'], true) ? $request->query('filter_group') : 'active';
        $internIssueFilter = in_array($request->query('filter_issue'), ['ending_soon', 'incomplete'], true)
            ? (string) $request->query('filter_issue')
            : '';
        $internGenderFilter = in_array($request->query('filter_gender'), ['L', 'P', 'unknown'], true)
            ? (string) $request->query('filter_gender')
            : '';
        $interns = collect();
        $internAnalytics = null;
        if ($activeTab === 'interns') {
            $internsBaseQuery = InternProfile::query()
                ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
                ->when($scopeToOwnMentor, fn ($q) => $q->accessibleToMentor($mentorId ?? 0));

            if ($request->filled('filter_institution')) {
                $internsBaseQuery->where('institution_id', $request->integer('filter_institution'));
            }
            if ($request->filled('filter_major')) {
                $internsBaseQuery->where('major_id', $request->integer('filter_major'));
            }
            if ($request->filled('filter_track')) {
                $internsBaseQuery->where('admission_track', $request->string('filter_track'));
            }
            if ($user->canViewAllOfficeData() && ! $scopeToOwnMentor && $request->filled('filter_mentor')) {
                $internsBaseQuery->where('mentor_id', $request->integer('filter_mentor'));
            }
            if ($internGroup === 'active') {
                $internsBaseQuery->activeNow();
            } elseif ($internGroup === 'alumni') {
                $internsBaseQuery->where(fn ($q) => $q->where('status', '!=', 'ACTIVE')->orWhereDate('end_date', '<', today()));
            }
            if ($internIssueFilter === 'ending_soon') {
                $internsBaseQuery->activeNow()
                    ->whereNotNull('end_date')
                    ->whereDate('end_date', '<=', today()->addDays($internshipPolicies['ending_soon_days']));
            } elseif ($internIssueFilter === 'incomplete') {
                $internsBaseQuery->activeNow()->whereNull('submitted_at');
            }

            if (DashboardWidgetRegistry::isPageAnalyticsActive('interns', $widgetPrefs)) {
                $analyticsRows = (clone $internsBaseQuery)
                    ->with('institution:id,canonical_name,type')
                    ->get(['id', 'gender', 'admission_track', 'status', 'end_date', 'institution_id']);

                $genderCounts = [
                    'L' => $analyticsRows->where('gender', 'L')->count(),
                    'P' => $analyticsRows->where('gender', 'P')->count(),
                    'unknown' => $analyticsRows->filter(fn (InternProfile $r) => ! in_array($r->gender, ['L', 'P'], true))->count(),
                ];

                $scopedRows = $internGenderFilter !== ''
                    ? $analyticsRows->filter(fn (InternProfile $r) => $internGenderFilter === 'unknown'
                        ? ! in_array($r->gender, ['L', 'P'], true)
                        : $r->gender === $internGenderFilter)->values()
                    : $analyticsRows;

                $instTypeLabels = AcademicMasterController::INSTITUTION_TYPES;
                $instTypes = $scopedRows
                    ->groupBy(fn (InternProfile $r) => $r->institution?->type ?: 'UNSPECIFIED')
                    ->map(fn (Collection $g, string $typeKey) => [
                        'key' => $typeKey,
                        'label' => $instTypeLabels[$typeKey] ?? 'Belum Dikategorikan',
                        'count' => $g->count(),
                    ])
                    ->sortByDesc('count')
                    ->values()
                    ->all();

                $groupLabel = match ($internGroup) {
                    'active' => 'Peserta Aktif',
                    'alumni' => 'Alumni',
                    default => 'Semua Peserta',
                };
                $scopeSuffix = $scopeToOwnMentor ? ' · Bimbingan Saya' : '';

                $internAnalytics = [
                    'total' => $scopedRows->count(),
                    'base_total' => $analyticsRows->count(),
                    'scope_label' => $groupLabel.$scopeSuffix,
                    'active_gender' => $internGenderFilter,
                    'gender' => $genderCounts,
                    'tracks' => [
                        'KAMPUS_MANDIRI' => $scopedRows->where('admission_track', 'KAMPUS_MANDIRI')->count(),
                        'MAGANGHUB_KEMNAKER' => $scopedRows->where('admission_track', 'MAGANGHUB_KEMNAKER')->count(),
                    ],
                    'stages' => [
                        'active' => $scopedRows->filter(fn (InternProfile $r) => $r->is_current)->count(),
                        'alumni' => $scopedRows->filter(fn (InternProfile $r) => ! $r->is_current)->count(),
                    ],
                    'institution_types' => $instTypes,
                ];
            }

            $internsQuery = (clone $internsBaseQuery)
                ->with([
                    'user',
                    'institution',
                    'major',
                    'mentor.user',
                    'mentor.division',
                    'mentorHistories',
                ])
                ->when($internGenderFilter === 'L' || $internGenderFilter === 'P', fn ($q) => $q->where('gender', $internGenderFilter))
                ->when($internGenderFilter === 'unknown', fn ($q) => $q->where(fn ($gq) => $gq->whereNull('gender')->orWhereNotIn('gender', ['L', 'P'])))
                ->orderByDesc('start_date');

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

        // Dokumen
        $letters = collect();
        $letterTypeCounts = collect();
        $letterYears = collect();
        $letterTotalCount = 0;
        $archiveFilters = ['type' => '', 'institution' => '', 'year' => '', 'mode' => ''];
        if (in_array($activeTab, ['overview', 'archives'], true) && ($activeTab === 'archives' || $overviewWidgets['activities'])) {
            $lettersBase = InternshipLetter::query()
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)))
                ->when($isPureMentor, fn ($q) => $q->where(fn ($mq) => $mq
                    ->whereHas('interns', fn ($iq) => $iq->accessibleToMentor($mentorId ?? 0))
                    ->orWhere('uploaded_by', $user->id)));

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
                        'uploader:id,name,role',
                        'interns' => fn ($q) => $q
                            ->when($user->isIntern(), fn ($iq) => $iq->where('user_id', $user->id))
                            ->when($isPureMentor, fn ($iq) => $iq->accessibleToMentor($mentorId ?? 0))
                            ->with(['user:id,name', 'institution:id,canonical_name']),
                    ])
                    ->withCount('interns')
                    ->orderByRaw('COALESCE(letter_date, CAST(uploaded_at AS DATE), CAST(created_at AS DATE)) DESC')
                    ->orderByDesc('id');
                $letters = $this->paginateAdaptive($lettersQuery, $request);
            }
        }

        // Proyek Akhir (Portofolio Individu & Tim + Kategori + Catatan Diskusi)
        $projects = collect();
        $projectStats = ['total' => 0];
        $projectCategoryCounts = collect();
        $projectFilters = ['category' => '', 'team' => '', 'division' => ''];
        $projectAnalytics = null;
        if ($showProjects && $activeTab === 'projects') {
            $projectsBase = InternProject::query()
                ->when($user->isIntern(), fn ($q) => $q->forIntern((int) ($user->internProfile?->id ?? 0)))
                ->when($scopeToOwnMentor, fn ($q) => $q->forMentor((int) ($mentorId ?? 0)));

            $projectCategoryCounts = (clone $projectsBase)
                ->selectRaw('category, COUNT(*) as c')
                ->groupBy('category')
                ->pluck('c', 'category');

            $projectStats = [
                'total' => (int) $projectCategoryCounts->sum(),
            ];

            $filterCategory = in_array($request->query('filter_category'), array_keys(InternProject::CATEGORIES), true)
                ? (string) $request->query('filter_category')
                : '';
            $filterTeam = in_array($request->query('filter_team'), ['team', 'solo'], true)
                ? (string) $request->query('filter_team')
                : '';
            $filterDivision = ($user->canViewAllOfficeData() && ! $scopeToOwnMentor && is_string($request->query('filter_division')))
                ? trim((string) $request->query('filter_division'))
                : '';
            $projectFilters = [
                'category' => $filterCategory,
                'team' => $filterTeam,
                'division' => $filterDivision,
            ];

            $applyDivisionFilter = fn (Builder $q) => $q->when($filterDivision !== '', fn (Builder $qq) => $qq->where(function (Builder $dq) use ($filterDivision) {
                $dq->whereHas('members.mentor', fn (Builder $mq) => $mq
                    ->where('bps_division', $filterDivision)
                    ->orWhereHas('division', fn (Builder $dv) => $dv->where('name', $filterDivision)))
                    ->orWhereHas('intern.mentor', fn (Builder $mq) => $mq
                        ->where('bps_division', $filterDivision)
                        ->orWhereHas('division', fn (Builder $dv) => $dv->where('name', $filterDivision)));
            }));

            $projectsQuery = $applyDivisionFilter(clone $projectsBase)
                ->when($filterCategory !== '', fn ($q) => $q->where('category', $filterCategory))
                ->when($filterTeam === 'team', fn ($q) => $q->has('members', '>=', 2))
                ->when($filterTeam === 'solo', fn ($q) => $q->has('members', '<=', 1))
                ->with([
                    'intern.user:id,name',
                    'intern.institution:id,canonical_name',
                    'intern.mentor:id,division_id,bps_division',
                    'intern.mentor.division:id,name',
                    'members.user:id,name',
                    'members.institution:id,canonical_name',
                    'members.mentor:id,division_id,bps_division',
                    'members.mentor.division:id,name',
                ])
                ->latest('updated_at');

            if (DashboardWidgetRegistry::isPageAnalyticsActive('projects', $widgetPrefs)) {
                $projScopeRows = $applyDivisionFilter(clone $projectsBase)
                    ->withCount('members')
                    ->get(['id', 'category', 'tech_stack']);

                $forCatRows = $projScopeRows->when($filterTeam !== '', fn (Collection $c) => $c->filter(
                    fn (InternProject $p) => $filterTeam === 'team' ? $p->members_count >= 2 : $p->members_count <= 1
                ));
                $catMap = $forCatRows->groupBy('category')->map->count();
                $categories = [];
                foreach (InternProject::CATEGORIES as $catKey => $catLabel) {
                    $categories[] = [
                        'key' => $catKey,
                        'label' => $catLabel,
                        'count' => (int) ($catMap[$catKey] ?? 0),
                    ];
                }
                usort($categories, fn (array $a, array $b) => $b['count'] <=> $a['count']);

                $forTeamRows = $projScopeRows->when($filterCategory !== '', fn (Collection $c) => $c->where('category', $filterCategory));
                $teamCount = $forTeamRows->filter(fn (InternProject $p) => $p->members_count >= 2)->count();
                $soloCount = $forTeamRows->count() - $teamCount;

                $forStackRows = $forTeamRows->when($filterTeam !== '', fn (Collection $c) => $c->filter(
                    fn (InternProject $p) => $filterTeam === 'team' ? $p->members_count >= 2 : $p->members_count <= 1
                ));
                $stackFreq = [];
                foreach ($forStackRows as $projRow) {
                    foreach ((array) ($projRow->tech_stack ?? []) as $tag) {
                        $clean = trim((string) $tag);
                        if ($clean === '') {
                            continue;
                        }
                        $stackFreq[$clean] = ($stackFreq[$clean] ?? 0) + 1;
                    }
                }
                arsort($stackFreq);
                $topStacks = [];
                foreach (array_slice($stackFreq, 0, 7, true) as $sLabel => $sCount) {
                    $topStacks[] = ['label' => $sLabel, 'count' => $sCount];
                }

                $projectAnalytics = [
                    'total' => $forStackRows->count(),
                    'cat_total' => $forCatRows->count(),
                    'team_total' => $forTeamRows->count(),
                    'scope_label' => ($scopeToOwnMentor ? 'Bimbingan Saya' : 'Semua Proyek Kantor').($filterDivision !== '' ? ' · '.$filterDivision : ''),
                    'categories' => $categories,
                    'collaboration' => ['team' => $teamCount, 'solo' => $soloCount],
                    'tech_stacks' => $topStacks,
                ];
            }

            $projects = $this->paginateAdaptive($projectsQuery, $request);
        }

        // Presensi & Logbook Harian + Ekspor PDF Bulanan
        $logbooks = collect();
        $logbookSummary = ['total' => 0, 'hadir' => 0, 'dinas_luar' => 0, 'izin' => 0, 'sakit' => 0, 'pending' => 0, 'approved' => 0, 'revision' => 0];
        $ownPendingLogbookCount = 0;
        $logbookMonth = now()->format('Y-m');
        $logbookMonthLabel = now()->locale('id')->translatedFormat('F Y');
        $logbookFilters = ['month' => $logbookMonth, 'intern_id' => '', 'status' => '', 'attendance' => '', 'q' => ''];
        $logbookInterns = collect();
        $logbookAvailableMonths = collect();
        $logbookInternMonthsMap = [];
        $todayLogbook = null;
        $logbookAnalytics = null;
        $logbookView = $user->isIntern() ? 'entries' : ($user->isMentor() ? 'queue' : 'entries');
        $logbookInternSummaries = collect();
        $missingTodayInterns = collect();
        $missingTodayCount = 0;
        $internMonthDatesMap = [];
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

            // Tentukan sub-tampilan (view) yang valid per peran
            $reqLogView = (string) $request->query('view', '');
            if ($user->isIntern()) {
                $allowedLogViews = ['entries', 'calendar'];
                $defaultLogView = 'entries';
            } elseif ($user->isMentor()) {
                $allowedLogViews = ['queue', 'entries', 'summary', 'missing', 'calendar'];
                $defaultLogView = 'queue';
            } else {
                $allowedLogViews = $user->canMentor()
                    ? ['entries', 'summary', 'missing', 'queue', 'my_entries', 'calendar']
                    : ['entries', 'summary', 'missing', 'calendar'];
                $defaultLogView = ($isDualHat && $dualHatScope === 'mine') ? 'queue' : 'entries';
            }
            $logbookView = in_array($reqLogView, $allowedLogViews, true) ? $reqLogView : $defaultLogView;

            // Untuk Dual-Hat: view di grup Bimbingan Saya (queue / my_entries) otomatis scope ke bimbingan sendiri
            $logbookOwnMentorOnly = $user->isMentor()
                || ($isDualHat && in_array($logbookView, ['queue', 'my_entries'], true))
                || ($isDualHat && $dualHatScope === 'mine');

            if (! $user->isIntern()) {
                $logbookInterns = InternProfile::query()
                    ->when($logbookOwnMentorOnly, fn ($q) => $q->accessibleToMentor($mentorId ?? 0))
                    ->with(['user:id,name,is_active', 'institution:id,canonical_name', 'mentor:id,user_id,division_id,bps_division', 'mentor.user:id,name', 'mentor.division:id,name'])
                    ->orderByDesc('start_date')
                    ->get();
            }

            $filterInternId = (! $user->isIntern() && $request->filled('filter_intern'))
                ? (string) $request->integer('filter_intern')
                : '';
            if ($filterInternId !== '' && $logbookOwnMentorOnly && ! $logbookInterns->contains('id', (int) $filterInternId)) {
                $filterInternId = '';
            }
            $filterLogStatus = in_array($request->query('filter_status'), array_keys(DailyLogbook::APPROVAL_STATUSES), true)
                ? (string) $request->query('filter_status')
                : '';
            $filterAttendance = in_array($request->query('filter_attendance'), array_keys(DailyLogbook::ATTENDANCE_STATUSES), true)
                ? (string) $request->query('filter_attendance')
                : '';
            $filterSearch = trim((string) $request->query('q', ''));
            if (mb_strlen($filterSearch) > 100) {
                $filterSearch = mb_substr($filterSearch, 0, 100);
            }

            $logbookFilters = [
                'month' => $logbookMonth,
                'intern_id' => $filterInternId,
                'status' => $filterLogStatus,
                'attendance' => $filterAttendance,
                'q' => $filterSearch,
            ];

            $logbookBase = DailyLogbook::visibleTo($user)
                ->when($logbookOwnMentorOnly && ! $user->isIntern(), function ($q) use ($logbookView, $mentorId) {
                    if ($logbookView === 'queue') {
                        return $q->whereHas('intern', fn ($iq) => $iq->where('mentor_id', $mentorId ?? 0));
                    }

                    return $q->whereHas('intern', fn ($iq) => $iq->accessibleToMentor($mentorId ?? 0));
                })
                ->forYearMonth($ly, $lm)
                ->when($filterInternId !== '', fn ($q) => $q->where('intern_id', (int) $filterInternId));

            $allMonthRows = (clone $logbookBase)->get(['id', 'intern_id', 'log_date', 'attendance_status', 'approval_status', 'is_late_submission', 'requires_manual_review']);
            $logbookSummary = [
                'total' => $allMonthRows->count(),
                'hadir' => $allMonthRows->where('attendance_status', 'HADIR')->count(),
                'dinas_luar' => $allMonthRows->where('attendance_status', 'DINAS_LUAR')->count(),
                'izin' => $allMonthRows->where('attendance_status', 'IZIN')->count(),
                'sakit' => $allMonthRows->where('attendance_status', 'SAKIT')->count(),
                'pending' => $allMonthRows->where('approval_status', 'PENDING')->count(),
                'approved' => $allMonthRows->where('approval_status', 'APPROVED')->count(),
                'revision' => $allMonthRows->where('approval_status', 'REVISION')->count(),
                'late' => $allMonthRows->where('is_late_submission', true)->count(),
                'manual_review' => $allMonthRows->where('approval_status', 'PENDING')->where('requires_manual_review', true)->count(),
            ];

            if ($user->canMentor() && $mentorId) {
                $ownPendingLogbookCount = DailyLogbook::query()
                    ->where('approval_status', 'PENDING')
                    ->forYearMonth($ly, $lm)
                    ->whereHas('intern', fn ($q) => $q->where('mentor_id', $mentorId))
                    ->when($filterInternId !== '', fn ($q) => $q->where('intern_id', (int) $filterInternId))
                    ->count();
            }

            // Peserta aktif yang belum mengisi presensi hari ini (untuk Staff)
            if (! $user->isIntern()) {
                $activeInternsScope = InternProfile::query()
                    ->activeNow()
                    ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', today()))
                    ->whereHas('user', fn ($uq) => $uq->where('is_active', true))
                    ->when($user->isMentor(), fn ($q) => $q->where('mentor_id', $mentorId ?? 0))
                    ->with(['user:id,name', 'institution:id,canonical_name', 'mentor:id,user_id,division_id,bps_division', 'mentor.user:id,name', 'mentor.division:id,name'])
                    ->get();

                $loggedTodayIds = DailyLogbook::whereDate('log_date', today())
                    ->whereIn('intern_id', $activeInternsScope->pluck('id'))
                    ->pluck('intern_id')
                    ->flip();

                $missingTodayInterns = $activeInternsScope
                    ->reject(fn ($ip) => $loggedTodayIds->has($ip->id))
                    ->sortBy(fn ($ip) => mb_strtolower($ip->user?->name ?? ''))
                    ->values();
                $missingTodayCount = $missingTodayInterns->count();
            }

            // Rekap per peserta untuk view=summary
            if (! $user->isIntern() && $logbookView === 'summary') {
                $groupedRows = $allMonthRows->groupBy('intern_id');
                $summaryInterns = $filterInternId !== ''
                    ? $logbookInterns->where('id', (int) $filterInternId)
                    : $logbookInterns;

                $logbookInternSummaries = $summaryInterns
                    ->map(function (InternProfile $ip) use ($groupedRows, $ly, $lm) {
                        $rows = $groupedRows->get($ip->id, collect());
                        $total = $rows->count();
                        $approved = $rows->where('approval_status', 'APPROVED')->count();
                        $loggedDates = $rows
                            ->map(fn ($r) => $r->log_date?->toDateString())
                            ->filter()
                            ->flip();
                        $missedWorkdays = $this->countMissedWorkdaysInMonth($ly, $lm, $ip->start_date, $ip->end_date, $loggedDates);

                        return (object) [
                            'intern' => $ip,
                            'total' => $total,
                            'hadir' => $rows->where('attendance_status', 'HADIR')->count(),
                            'dinas_luar' => $rows->where('attendance_status', 'DINAS_LUAR')->count(),
                            'izin' => $rows->where('attendance_status', 'IZIN')->count(),
                            'sakit' => $rows->where('attendance_status', 'SAKIT')->count(),
                            'approved' => $approved,
                            'pending' => $rows->where('approval_status', 'PENDING')->count(),
                            'revision' => $rows->where('approval_status', 'REVISION')->count(),
                            'late' => $rows->where('is_late_submission', true)->count(),
                            'missed_workdays' => $missedWorkdays,
                            'approval_rate' => $total > 0 ? (int) round(($approved / $total) * 100) : 0,
                        ];
                    })
                    ->filter(function ($item) use ($filterSearch) {
                        if ($filterSearch === '') {
                            return $item->intern->is_current || $item->total > 0;
                        }
                        $needle = mb_strtolower($filterSearch);
                        $hay = mb_strtolower(implode(' ', [
                            $item->intern->user?->name ?? '',
                            $item->intern->institution?->canonical_name ?? '',
                            $item->intern->mentor?->division_name ?? '',
                            $item->intern->mentor?->user?->name ?? '',
                        ]));

                        return str_contains($hay, $needle);
                    })
                    ->sortByDesc(fn ($item) => [$item->pending > 0 ? 1 : 0, $item->total, $item->intern->is_current ? 1 : 0])
                    ->values();
            }

            $effectiveStatusFilter = $logbookView === 'queue' ? 'PENDING' : $filterLogStatus;
            $logbooksQuery = (clone $logbookBase)
                ->when($effectiveStatusFilter !== '', fn ($q) => $q->where('approval_status', $effectiveStatusFilter))
                ->when($filterAttendance !== '', fn ($q) => $q->where('attendance_status', $filterAttendance))
                ->when($filterSearch !== '', function ($q) use ($filterSearch) {
                    $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $filterSearch).'%';

                    return $q->where(function ($sq) use ($like) {
                        $sq->where('activity_title', 'like', $like)
                            ->orWhere('activity_description', 'like', $like)
                            ->orWhere('output_result', 'like', $like)
                            ->orWhereHas('intern.user', fn ($uq) => $uq->where('name', 'like', $like));
                    });
                })
                ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,division_id,bps_division', 'intern.mentor.division:id,name', 'reviewer:id,name'])
                ->orderByDesc('log_date')
                ->orderByDesc('id');
            $logbooks = $this->paginateAdaptive($logbooksQuery, $request);

            if ($user->isIntern() && $user->internProfile) {
                $todayLogbook = DailyLogbook::where('intern_id', $user->internProfile->id)
                    ->whereDate('log_date', today())
                    ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,division_id,bps_division', 'intern.mentor.division:id,name', 'reviewer:id,name'])
                    ->first();

                $internMonthEntries = DailyLogbook::where('intern_id', $user->internProfile->id)
                    ->forYearMonth($ly, $lm)
                    ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,division_id,bps_division', 'intern.mentor.division:id,name', 'reviewer:id,name'])
                    ->get();

                foreach ($internMonthEntries as $ime) {
                    if ($ime->log_date) {
                        $internMonthDatesMap[$ime->log_date->toDateString()] = $ime->payload($user);
                    }
                }
            } elseif (! $user->isIntern() && $logbookView === 'calendar') {
                $calTargetId = $filterInternId !== ''
                    ? (int) $filterInternId
                    : (int) ($logbookInterns->firstWhere('is_current', true)?->id ?? $logbookInterns->first()?->id ?? 0);
                if ($calTargetId > 0) {
                    $filterInternId = (string) $calTargetId;
                    $logbookFilters['intern_id'] = $filterInternId;
                    $staffCalEntries = DailyLogbook::where('intern_id', $calTargetId)
                        ->forYearMonth($ly, $lm)
                        ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,division_id,bps_division', 'intern.mentor.division:id,name', 'reviewer:id,name'])
                        ->get();
                    foreach ($staffCalEntries as $sce) {
                        if ($sce->log_date) {
                            $internMonthDatesMap[$sce->log_date->toDateString()] = $sce->payload($user);
                        }
                    }
                }
            }

            $monthStatsRows = DailyLogbook::visibleTo($user)
                ->when($logbookOwnMentorOnly && ! $user->isIntern(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->accessibleToMentor($mentorId ?? 0)))
                ->when($filterInternId !== '', fn ($q) => $q->where('intern_id', (int) $filterInternId))
                ->get(['intern_id', 'log_date', 'approval_status']);

            $monthBuckets = [];
            $perInternBuckets = [];
            foreach ($monthStatsRows as $mrow) {
                if (! $mrow->log_date) {
                    continue;
                }
                $key = $mrow->log_date->format('Y-m');
                $label = $mrow->log_date->copy()->startOfMonth()->locale('id')->translatedFormat('F Y');
                if (! isset($monthBuckets[$key])) {
                    $monthBuckets[$key] = [
                        'value' => $key,
                        'label' => $label,
                        'total' => 0,
                        'approved' => 0,
                        'revision' => 0,
                    ];
                }
                $monthBuckets[$key]['total']++;
                if ($mrow->approval_status === 'APPROVED') {
                    $monthBuckets[$key]['approved']++;
                } elseif ($mrow->approval_status === 'REVISION') {
                    $monthBuckets[$key]['revision']++;
                }

                if (! $user->isIntern()) {
                    $iid = (string) $mrow->intern_id;
                    if (! isset($perInternBuckets[$iid][$key])) {
                        $perInternBuckets[$iid][$key] = [
                            'value' => $key,
                            'label' => $label,
                            'total' => 0,
                            'approved' => 0,
                            'revision' => 0,
                        ];
                    }
                    $perInternBuckets[$iid][$key]['total']++;
                    if ($mrow->approval_status === 'APPROVED') {
                        $perInternBuckets[$iid][$key]['approved']++;
                    } elseif ($mrow->approval_status === 'REVISION') {
                        $perInternBuckets[$iid][$key]['revision']++;
                    }
                }
            }

            if (! $user->isIntern()) {
                foreach ($perInternBuckets as $iid => $buckets) {
                    krsort($buckets);
                    $logbookInternMonthsMap[$iid] = array_values($buckets);
                }
            }

            $targetInternForRange = $user->isIntern()
                ? $user->internProfile
                : ($filterInternId !== '' ? $logbookInterns->firstWhere('id', (int) $filterInternId) : null);

            if ($targetInternForRange?->start_date && $targetInternForRange?->end_date) {
                $cursor = $targetInternForRange->start_date->copy()->startOfMonth();
                $rangeLimit = $targetInternForRange->end_date->copy()->startOfMonth();
                if ($rangeLimit->gt(now()->startOfMonth())) {
                    $rangeLimit = now()->startOfMonth();
                }
                $guard = 0;
                while ($cursor->lte($rangeLimit) && $guard < 36) {
                    $key = $cursor->format('Y-m');
                    if (! isset($monthBuckets[$key])) {
                        $monthBuckets[$key] = [
                            'value' => $key,
                            'label' => $cursor->copy()->locale('id')->translatedFormat('F Y'),
                            'total' => 0,
                            'approved' => 0,
                            'revision' => 0,
                        ];
                    }
                    $cursor->addMonth();
                    $guard++;
                }
            }

            if (! isset($monthBuckets[$logbookMonth])) {
                $monthBuckets[$logbookMonth] = [
                    'value' => $logbookMonth,
                    'label' => $logbookMonthLabel,
                    'total' => 0,
                    'approved' => 0,
                    'revision' => 0,
                ];
            }

            krsort($monthBuckets);
            $logbookAvailableMonths = collect(array_values($monthBuckets));

            if (DashboardWidgetRegistry::isPageAnalyticsActive('logbooks', $widgetPrefs)) {
                $scopeLabel = $logbookMonthLabel;
                if ($user->isIntern()) {
                    $scopeLabel .= ' · Logbook Saya';
                } elseif ($filterInternId !== '') {
                    $picked = $logbookInterns->firstWhere('id', (int) $filterInternId);
                    $scopeLabel .= ' · '.($picked?->user?->name ?? 'Peserta terpilih');
                } elseif ($scopeToOwnMentor) {
                    $scopeLabel .= ' · Bimbingan Saya';
                } else {
                    $scopeLabel .= ' · Semua Peserta';
                }

                $logbookAnalytics = [
                    'total' => $logbookSummary['total'],
                    'scope_label' => $scopeLabel,
                    'attendance' => [
                        'HADIR' => $logbookSummary['hadir'],
                        'DINAS_LUAR' => $logbookSummary['dinas_luar'],
                        'IZIN' => $logbookSummary['izin'],
                        'SAKIT' => $logbookSummary['sakit'],
                    ],
                    'approval' => [
                        'APPROVED' => $logbookSummary['approved'],
                        'PENDING' => $logbookSummary['pending'],
                        'REVISION' => $logbookSummary['revision'],
                    ],
                ];
            }
        }

        // Pusat Aktivitas & Tindak Lanjut
        $activityView = 'todos';
        $activityLogs = collect();
        $activityReadStates = [];
        $activityFilters = ['category' => '', 'intern_id' => '', 'read' => ''];
        $activityStats = ['todos' => 0, 'high_todos' => 0, 'today_logs' => 0, 'total_logs' => 0, 'unread_logs' => 0];
        $activityInterns = collect();
        if ($activeTab === 'activities') {
            $reqView = (string) $request->query('view', '');
            if (in_array($reqView, ['todos', 'history'], true)) {
                $activityView = $reqView;
            } else {
                $prefActView = (string) $user->preference('activity_default_view', 'auto');
                $activityView = in_array($prefActView, ['todos', 'history'], true)
                    ? $prefActView
                    : ($base['todos']->isNotEmpty() ? 'todos' : 'history');
            }

            if (! $user->isIntern()) {
                $activityInterns = InternProfile::query()
                    ->when($isPureMentor, fn ($q) => $q->accessibleToMentor($mentorId ?? 0))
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
            if ($filterActIntern !== '' && $isPureMentor && ! $activityInterns->contains('id', (int) $filterActIntern)) {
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
        $mentorFeedbackAspects = collect();
        $myCurriculumAspects = collect();
        $mentorDueQueue = collect();
        $officePendingQueue = collect();
        $officePendingCount = 0;
        $visibleMentorFeedbackCount = 0;
        $activeCurriculumAspectsCount = 0;
        $myPeriods = collect();
        $myFeedbackState = null;
        $reviewView = (string) $request->query('view', '');
        $reviewRubric = $request->query('rubric') === 'mentor' ? 'mentor' : 'intern';
        $reviewAnalytics = null;

        if ($activeTab === 'overview') {
            $overviewMonthlyStats = $this->computeOverviewMonthlyStats($user);
            $kemnakerBatchLabels = $this->computeKemnakerBatchLabels();

            if ($overviewWidgets['activities']) {
                $overviewActivities = ActivityLog::visibleTo($user)
                    ->with('actor:id,name')
                    ->orderByDesc('created_at')
                    ->orderByDesc('id')
                    ->take(8)
                    ->get();

                $visibleMonthlyEvaluations = MonthlyEvaluation::accessibleTo($user)
                    ->with(['intern.user:id,name', 'mentor.user:id,name'])
                    ->latest('submitted_at')
                    ->take(8)
                    ->get();
            }

            $allFeedbacks = MentorFeedback::accessibleTo($user)
                ->select(['id', 'intern_id', 'mentor_id', 'scores', 'score_avg', 'submitted_at', 'created_at'])
                ->with(['intern:id,user_id,status,end_date', 'intern.user:id,name', 'mentor:id,user_id'])
                ->latest('submitted_at')
                ->get();
            $visibleMentorFeedbacks = $allFeedbacks;
            $unlockedMentorFeedbacks = $allFeedbacks->filter(fn (MentorFeedback $f) => $f->isUnlockedFor($user))->values();
        } elseif ($activeTab === 'reviews') {
            if ($isDualHat && in_array($reviewView, ['queue', 'history', 'curriculum', 'feedbacks'], true)) {
                $dualHatScope = 'mine';
                $scopeToOwnMentor = true;
            } elseif ($isDualHat && in_array($reviewView, ['evaluations', 'pending', 'aspects'], true)) {
                $dualHatScope = 'all';
                $scopeToOwnMentor = false;
            }

            $allowedViews = match (true) {
                $user->isKepalaBps() => ['evaluations', 'pending', 'feedbacks'],
                $user->isOperationalManager() && $isDualHat => $dualHatScope === 'mine'
                    ? ['queue', 'history', 'feedbacks', 'curriculum', 'evaluations', 'pending', 'aspects']
                    : ['evaluations', 'pending', 'aspects', 'queue', 'history', 'feedbacks', 'curriculum'],
                $user->isOperationalManager() => ['evaluations', 'pending', 'aspects'],
                $user->isMentor() => ['queue', 'history', 'feedbacks', 'curriculum'],
                default => ['monthly', 'feedback'],
            };
            if (! in_array($reviewView, $allowedViews, true)) {
                $reviewView = $allowedViews[0];
            }

            // Hanya muat daftar feedback penuh saat di tab feedbacks; selain itu cukup count ringan untuk badge nav
            if ($user->isKepalaBps() || $user->canMentor()) {
                if ($reviewView === 'feedbacks') {
                    $visibleMentorFeedbacks = MentorFeedback::visibleTo($user)->get();
                    $visibleMentorFeedbackCount = $visibleMentorFeedbacks->count();
                } else {
                    $visibleMentorFeedbackCount = MentorFeedback::accessibleTo($user)->count();
                }
            }

            // Hanya muat paginasi evaluasi bulanan saat di view evaluations/history
            if (in_array($reviewView, ['evaluations', 'history'], true)) {
                $monthlyQuery = MonthlyEvaluation::visibleTo($user);
                if ($scopeToOwnMentor && $mentorId) {
                    $monthlyQuery->where(function (Builder $q) use ($mentorId) {
                        $q->where('mentor_id', $mentorId)
                            ->orWhereHas('intern', fn (Builder $iq) => $iq->where('mentor_id', $mentorId));
                    });
                }
                $visibleMonthlyEvaluations = $this->paginateAdaptive($monthlyQuery, $request);
            }

            // Badge & daftar aspek rubrik kantor (lazy sesuai sub-menu)
            if ($user->isOperationalManager()) {
                if ($reviewView === 'aspects') {
                    EvaluationAspect::ensureDefaultGlobalAspects();
                    EvaluationAspect::ensureDefaultMentorFeedbackAspects();
                }
                $officeAspectCounts = EvaluationAspect::whereNull('mentor_id')
                    ->whereIn('scope', [EvaluationAspect::SCOPE_GLOBAL, EvaluationAspect::SCOPE_MENTOR_FEEDBACK])
                    ->active()
                    ->selectRaw('scope, COUNT(*) as c')
                    ->groupBy('scope')
                    ->pluck('c', 'scope');
                $activeGlobalAspectsCount = (int) ($officeAspectCounts[EvaluationAspect::SCOPE_GLOBAL] ?? 0);
                $activeMentorFeedbackAspectsCount = (int) ($officeAspectCounts[EvaluationAspect::SCOPE_MENTOR_FEEDBACK] ?? 0);

                if ($reviewView === 'aspects') {
                    if ($reviewRubric === 'mentor') {
                        $mentorFeedbackAspects = EvaluationAspect::mentorFeedback()->ordered()->get();
                    } else {
                        $globalAspects = EvaluationAspect::global()->ordered()->get();
                    }
                }
            }

            if ($user->canViewAllOfficeData()) {
                $officePendingCount = DashboardTodoService::countAllDueEvaluationsFast();
                if ($reviewView === 'pending') {
                    $officePendingQueue = InternProfile::query()
                        ->whereNotNull('start_date')
                        ->whereNotNull('end_date')
                        ->with([
                            'user:id,name',
                            'institution:id,canonical_name',
                            'mentor.user:id,name',
                            'mentor.division:id,name',
                            'monthlyEvaluations:id,intern_id,period_number',
                        ])
                        ->get()
                        ->flatMap(fn (InternProfile $intern) => EvaluationScheduleService::periodsFor($intern)
                            ->whereIn('status', ['OVERDUE', 'OPEN'])
                            ->map(fn (array $slot) => ['intern' => $intern, 'slot' => $slot]))
                        ->sortBy(fn ($item) => ($item['slot']['status'] === 'OVERDUE' ? '0' : '1').$item['slot']['period_end']->toDateString())
                        ->values();
                }
            }

            if ($user->canMentor() && $user->mentorProfile) {
                if ($reviewView === 'curriculum') {
                    $myCurriculumAspects = EvaluationAspect::curriculumForMentor($user->mentorProfile->id)->ordered()->get();
                    $activeCurriculumAspectsCount = $myCurriculumAspects->where('is_active', true)->count();
                } else {
                    $activeCurriculumAspectsCount = EvaluationAspect::curriculumForMentor($user->mentorProfile->id)->active()->count();
                }

                $mentorDueQueue = $base['mySupervisedInterns']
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
                    ->sortBy(fn ($item) => ($item['slot']['status'] === 'OVERDUE' ? '0' : '1').$item['slot']['period_end']->toDateString())
                    ->values();
            }

            if ($user->isIntern() && $user->internProfile) {
                if ($reviewView === 'monthly') {
                    $myPeriods = EvaluationScheduleService::periodsFor($user->internProfile);
                }
                $myFeedbackState = MentorFeedback::submissionStateFor($user->internProfile);
                if ($reviewView === 'feedback' && ($myFeedbackState['can'] ?? false)) {
                    EvaluationAspect::ensureDefaultMentorFeedbackAspects();
                    $mentorFeedbackAspects = EvaluationAspect::mentorFeedback()->active()->ordered()->get();
                }
            }

            if (DashboardWidgetRegistry::isPageAnalyticsActive('reviews', $widgetPrefs)) {
                $evalScope = MonthlyEvaluation::accessibleTo($user);
                if ($scopeToOwnMentor && $mentorId) {
                    $evalScope->where(function (Builder $q) use ($mentorId) {
                        $q->where('mentor_id', $mentorId)
                            ->orWhereHas('intern', fn (Builder $iq) => $iq->where('mentor_id', $mentorId));
                    });
                }
                $gradeCountsRaw = (clone $evalScope)
                    ->selectRaw('grade_summary, COUNT(*) as c')
                    ->groupBy('grade_summary')
                    ->pluck('c', 'grade_summary');

                $evalTotal = (int) $gradeCountsRaw->sum();
                $evalAvg = $evalTotal > 0 ? round((float) (clone $evalScope)->avg('score_avg'), 2) : null;

                $grades = [];
                foreach (EvaluationScale::GRADE_CODES as $code) {
                    $grades[$code] = (int) ($gradeCountsRaw[$code] ?? 0);
                }

                $aspects = [];
                if ($evalTotal > 0) {
                    $aspects = DB::table('monthly_evaluation_scores')
                        ->whereIn('monthly_evaluation_id', (clone $evalScope)->select('id'))
                        ->where('aspect_scope_snapshot', EvaluationAspect::SCOPE_GLOBAL)
                        ->groupBy('aspect_name_snapshot')
                        ->selectRaw('aspect_name_snapshot as name, ROUND(AVG(numeric_score), 2) as avg_score, COUNT(*) as cnt')
                        ->orderByDesc('avg_score')
                        ->limit(8)
                        ->get()
                        ->map(fn ($r) => [
                            'label' => (string) $r->name,
                            'avg' => (float) $r->avg_score,
                            'grade' => EvaluationScale::gradeFromAverage((float) $r->avg_score),
                            'count' => (int) $r->cnt,
                        ])
                        ->values()
                        ->all();
                }

                $reviewAnalytics = [
                    'total' => $evalTotal,
                    'avg' => $evalAvg,
                    'grade' => $evalAvg !== null ? EvaluationScale::gradeFromAverage($evalAvg) : null,
                    'grades' => $grades,
                    'aspects' => $aspects,
                    'scope_label' => match (true) {
                        $user->isIntern() => 'Evaluasi Bulanan Saya',
                        $scopeToOwnMentor => 'Evaluasi Peserta Bimbingan',
                        default => 'Seluruh Evaluasi Bulanan Kantor',
                    },
                ];
            }
        }

        // Manajemen Pengguna & Audit Tata Kelola
        $accounts = collect();
        $deletableUserIds = [];
        $accountStats = [
            'super_admin' => 0,
            'kepala_bps' => 0,
            'admin' => 0,
            'mentor' => 0,
            'intern' => 0,
            'inactive' => 0,
        ];
        $usersView = 'accounts';
        $userFilters = ['status' => 'active', 'role' => ''];
        $governanceLogs = collect();
        $activeKepalaBpsCount = 0;

        if ($user->canViewAllOfficeData() && $activeTab === 'users') {
            $reqUsersView = (string) $request->query('view', 'accounts');
            $canViewAudit = $user->isSuperAdmin() || $user->isKepalaBps();
            $usersView = ($canViewAudit && $reqUsersView === 'audit') ? 'audit' : 'accounts';

            $baseUsersScope = User::query()->when(
                $user->isAdmin(),
                fn (Builder $q) => $q->whereIn('role', [User::ROLE_MENTOR, User::ROLE_INTERN])
            );

            $activeRoleCounts = (clone $baseUsersScope)
                ->where('is_active', true)
                ->selectRaw('role, COUNT(*) as c')
                ->groupBy('role')
                ->pluck('c', 'role');

            $accountStats = [
                'super_admin' => (int) ($activeRoleCounts[User::ROLE_SUPER_ADMIN] ?? 0),
                'kepala_bps' => (int) ($activeRoleCounts[User::ROLE_KEPALA_BPS] ?? 0),
                'admin' => (int) ($activeRoleCounts[User::ROLE_ADMIN] ?? 0),
                'mentor' => (int) ($activeRoleCounts[User::ROLE_MENTOR] ?? 0),
                'intern' => (int) ($activeRoleCounts[User::ROLE_INTERN] ?? 0),
                'inactive' => (clone $baseUsersScope)->where('is_active', false)->count(),
            ];
            $activeKepalaBpsCount = $user->isSuperAdmin()
                ? User::where('role', User::ROLE_KEPALA_BPS)->where('is_active', true)->count()
                : 1;

            if ($usersView === 'audit') {
                $governanceLogs = $this->paginateAdaptive(
                    GovernanceAuditLog::with(['actor:id,name,role', 'targetUser:id,name,role'])
                        ->orderByDesc('created_at')
                        ->orderByDesc('id'),
                    $request
                );
            } else {
                $filterStatus = in_array($request->query('user_status'), ['active', 'inactive', 'all'], true)
                    ? (string) $request->query('user_status')
                    : 'active';
                $allowedRoleFilters = $user->isAdmin()
                    ? [User::ROLE_MENTOR, User::ROLE_INTERN]
                    : User::ALL_ROLES;
                $filterRole = in_array($request->query('user_role'), $allowedRoleFilters, true)
                    ? (string) $request->query('user_role')
                    : '';

                $userFilters = [
                    'status' => $filterStatus,
                    'role' => $filterRole,
                ];

                $accountsQuery = (clone $baseUsersScope)
                    ->with(['mentorProfile.division', 'internProfile.institution', 'deactivatedBy:id,name'])
                    ->when($filterStatus === 'active', fn (Builder $q) => $q->where('is_active', true))
                    ->when($filterStatus === 'inactive', fn (Builder $q) => $q->where('is_active', false))
                    ->when($filterRole !== '', fn (Builder $q) => $q->where('role', $filterRole))
                    ->orderByRaw("CASE role WHEN 'SUPER_ADMIN' THEN 1 WHEN 'KEPALA_BPS' THEN 2 WHEN 'ADMIN' THEN 3 WHEN 'MENTOR' THEN 4 ELSE 5 END")
                    ->orderBy('name');
                $accounts = $this->paginateAdaptive($accountsQuery, $request);
                if ($user->isOperationalManager()) {
                    $deletableUserIds = User::deletableIdsFor($accounts->getCollection());
                }
            }
        }

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, compact(
            'accounts',
            'deletableUserIds',
            'accountStats',
            'usersView',
            'userFilters',
            'governanceLogs',
            'activeKepalaBpsCount',
            'dualHatScope',
            'activeTab',
            'overviewWidgets',
            'widgetPrefs',
            'activeWidgetPreset',
            'widgetCatalog',
            'mentorView',
            'mentorFilters',
            'filteredMentors',
            'unassignedActiveInterns',
            'unassignedActiveCount',
            'mentorAnalytics',
            'settingsSection',
            'canViewOfficeSettings',
            'activeSessions',
            'sessionDriver',
            'twoFactorQrSvg',
            'twoFactorManualSecret',
            'twoFactorRecoveryCount',
            'devEmailOtp',
            'freshRecoveryCodes',
            'defaultTabOptions',
            'internshipPolicies',
            'pdfIdentity',
            'settingsInstitutions',
            'settingsMajors',
            'academicSub',
            'activeGlobalAspectsCount',
            'activeMentorFeedbackAspectsCount',
            'interns',
            'internGroup',
            'internIssueFilter',
            'internGenderFilter',
            'internAnalytics',
            'institutions',
            'majors',
            'letters',
            'letterTypeCounts',
            'letterYears',
            'letterTotalCount',
            'archiveFilters',
            'projects',
            'projectStats',
            'projectCategoryCounts',
            'projectFilters',
            'projectAnalytics',
            'logbooks',
            'logbookSummary',
            'ownPendingLogbookCount',
            'logbookMonth',
            'logbookMonthLabel',
            'logbookFilters',
            'logbookInterns',
            'logbookAvailableMonths',
            'logbookInternMonthsMap',
            'logbookView',
            'logbookInternSummaries',
            'missingTodayInterns',
            'missingTodayCount',
            'internMonthDatesMap',
            'todayLogbook',
            'logbookAnalytics',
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
            'mentorFeedbackAspects',
            'myCurriculumAspects',
            'mentorDueQueue',
            'officePendingQueue',
            'officePendingCount',
            'visibleMentorFeedbackCount',
            'activeCurriculumAspectsCount',
            'myPeriods',
            'myFeedbackState',
            'reviewView',
            'reviewRubric',
            'reviewAnalytics'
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
            'mentor.division',
            'mentorHistories.mentor.user',
            'letters' => fn ($q) => $q
                ->with(['institution:id,canonical_name', 'uploader:id,name,role', 'interns.user:id,name', 'interns.institution:id,canonical_name'])
                ->withCount('interns')
                ->orderByRaw('COALESCE(letter_date, CAST(uploaded_at AS DATE), CAST(created_at AS DATE)) DESC')
                ->orderByDesc('id'),
            'monthlyEvaluations.scores',
            'monthlyEvaluations.mentor.user',
            'mentorFeedback.mentor.user',
        ]);

        $detailInternProjects = InternProject::query()
            ->forIntern($intern->id)
            ->with([
                'members.user:id,name,photo_path',
                'members.institution:id,canonical_name',
                'intern.user:id,name',
            ])
            ->withCount('milestones')
            ->latest('updated_at')
            ->get();

        $showProjects = true;
        $activeTab = 'intern-detail';
        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial, $intern);

        EvaluationAspect::ensureDefaultGlobalAspects();

        $isCurrentMentor = $user->supervisesIntern($intern);
        $isFormerMentor = $user->canMentor() && ! $isCurrentMentor && $intern->wasMentoredBy($user->mentorProfile?->id);
        $isOwnIntern = $user->isIntern() && $user->internProfile?->id === $intern->id;

        $canEditIntern = $user->isOperationalManager() || $isCurrentMentor || ($isOwnIntern && ! $intern->is_locked);
        $canUploadDocumentForIntern = $user->isOperationalManager()
            || ($isCurrentMentor && $intern->is_current)
            || ($isOwnIntern && ! $intern->is_locked && (bool) $intern->institution_id);
        $detailInstitutions = $canUploadDocumentForIntern && ! $user->isIntern()
            ? Institution::orderBy('canonical_name')->get()
            : collect();
        $canViewEvaluations = $user->canViewAllOfficeData() || $isCurrentMentor || $isFormerMentor || $isOwnIntern;
        $canSubmitEvaluation = $isCurrentMentor;
        // Zero-Trust Blind Review: ADMIN, SUPER_ADMIN, dan pembimbing lain (termasuk mantan pembimbing untuk feedback milik mentor baru) tidak boleh melihat tab feedback.
        $hasFeedbackForSelf = $user->canMentor()
            && $intern->mentorFeedback !== null
            && (int) $intern->mentorFeedback->mentor_id === (int) $user->mentorProfile?->id;
        $canViewFeedback = $user->isKepalaBps()
            || $isOwnIntern
            || $hasFeedbackForSelf
            || ($isCurrentMentor && $intern->mentorFeedback === null);

        $detailEvalSummary = EvaluationScheduleService::summaryFor($intern);
        $periods = $detailEvalSummary['periods'];

        $allowedSections = ['profile', 'logbooks', 'projects'];
        if ($canViewEvaluations) {
            $allowedSections[] = 'evaluations';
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

        $detailLogbookMonth = (string) $request->query('month', now()->format('Y-m'));
        if (! preg_match('/^\d{4}-\d{2}$/', $detailLogbookMonth)) {
            $detailLogbookMonth = now()->format('Y-m');
        }
        $detailLogbookView = $request->query('log_view') === 'calendar' ? 'calendar' : 'entries';
        [$dly, $dlm] = array_map('intval', explode('-', $detailLogbookMonth));
        $detailLogbooks = DailyLogbook::where('intern_id', $intern->id)
            ->forYearMonth($dly, $dlm)
            ->with(['intern.user:id,name', 'intern.institution:id,canonical_name', 'intern.mentor:id,division_id,bps_division', 'intern.mentor.division:id,name', 'reviewer:id,name'])
            ->orderByDesc('log_date')
            ->get();
        $detailLogbookTotalCount = DailyLogbook::where('intern_id', $intern->id)->count();
        $detailLogbookDatesMap = [];
        foreach ($detailLogbooks as $dlEntry) {
            if ($dlEntry->log_date) {
                $detailLogbookDatesMap[$dlEntry->log_date->toDateString()] = $dlEntry->payload($user);
            }
        }

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, $this->defaultTabViewData($user), [
            'activeTab' => $activeTab,
            'detailIntern' => $intern,
            'detailInternProjects' => $detailInternProjects,
            'detailSection' => $detailSection,
            'detailEvalSummary' => $detailEvalSummary,
            'detailSelectedSlot' => $selectedSlot,
            'detailAspectAverages' => $detailAspectAverages,
            'detailLogbookMonth' => $detailLogbookMonth,
            'detailLogbookView' => $detailLogbookView,
            'detailLogbooks' => $detailLogbooks,
            'detailLogbookDatesMap' => $detailLogbookDatesMap,
            'detailLogbookTotalCount' => $detailLogbookTotalCount,
            'activeGlobalAspects' => $activeGlobalAspects,
            'activeCurriculumAspects' => $activeCurriculumAspects,
            'canEditIntern' => $canEditIntern,
            'canUploadDocumentForIntern' => $canUploadDocumentForIntern,
            'institutions' => $detailInstitutions,
            'canViewEvaluations' => $canViewEvaluations,
            'canSubmitEvaluation' => $canSubmitEvaluation,
            'canViewFeedback' => $canViewFeedback,
            'isCurrentMentor' => $isCurrentMentor,
            'isFormerMentor' => $isFormerMentor,
        ]));
    }

    /** Halaman Detail Mentor Dedicated (Profil & Keahlian, Peserta Aktif, Riwayat & Alumni, Umpan Balik Zero-Trust). */
    public function showMentor(Request $request, MentorProfile $mentor): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        if ($user->isIntern()) {
            abort_unless(
                $user->internProfile && $user->internProfile->wasMentoredBy($mentor->id),
                403,
                'Anda hanya dapat melihat profil pembimbing Anda sendiri.'
            );
        } elseif ($user->isMentor()) {
            abort_unless(
                $user->mentorProfile && (int) $user->mentorProfile->id === (int) $mentor->id,
                403,
                'Anda hanya dapat melihat halaman detail pembimbing Anda sendiri.'
            );
        }

        $mentor->load(['user', 'division', 'curriculumAspects']);

        $showProjects = true;
        $activeTab = 'mentor-detail';
        $base = $this->buildBaseContext($user, $request, $activeTab, $showProjects, $isPartial, null, $mentor);

        $isSelfMentor = $user->canMentor() && (int) $user->mentorProfile?->id === (int) $mentor->id;
        $canViewInternGroups = $user->canViewAllOfficeData() || $isSelfMentor;
        $canManageMentor = $user->isOperationalManager();
        // Zero-Trust Blind Review: hanya KEPALA_BPS dan pembimbing yang bersangkutan yang dapat mengakses tab Umpan Balik
        $canViewMentorFeedback = $user->isKepalaBps() || $isSelfMentor;

        $detailMentorActiveInterns = collect();
        $detailMentorAlumniEntries = collect();
        if ($canViewInternGroups) {
            $detailMentorActiveInterns = InternProfile::query()
                ->where('mentor_id', $mentor->id)
                ->activeNow()
                ->with(['user', 'institution', 'major'])
                ->orderByDesc('start_date')
                ->get();

            $activeIds = $detailMentorActiveInterns->pluck('id')->all();

            $allPastInterns = InternProfile::query()
                ->accessibleToMentor($mentor->id)
                ->when($activeIds !== [], fn ($q) => $q->whereNotIn('id', $activeIds))
                ->with([
                    'user',
                    'institution',
                    'major',
                    'mentor.user',
                    'mentorHistories' => fn ($hq) => $hq->where('mentor_id', $mentor->id)->orderByDesc('assigned_at'),
                ])
                ->orderByDesc('end_date')
                ->orderByDesc('start_date')
                ->get();

            $detailMentorAlumniEntries = $allPastInterns->map(function (InternProfile $intern) use ($mentor) {
                $history = $intern->mentorHistories->first();
                $stillAssignedHere = (int) $intern->mentor_id === (int) $mentor->id;
                $isAlumni = ! $intern->is_current;

                [$relationLabel, $relationTone] = match (true) {
                    $isAlumni && $stillAssignedHere => ['Alumni', 'ui-chip--sky'],
                    $isAlumni && ! $stillAssignedHere => ['Alumni · Mantan Bimbingan', 'ui-chip--sky'],
                    default => ['Mantan Bimbingan (Aktif di Pembimbing Lain)', 'ui-chip--warn'],
                };

                return [
                    'intern' => $intern,
                    'history' => $history,
                    'relation_label' => $relationLabel,
                    'relation_tone' => $relationTone,
                    'is_alumni' => $isAlumni,
                ];
            })->values();
        }

        $detailMentorFeedbacks = collect();
        $detailMentorFeedbackUnlockedCount = 0;
        $detailMentorFeedbackAvg = null;
        if ($canViewMentorFeedback) {
            $detailMentorFeedbacks = MentorFeedback::query()
                ->where('mentor_id', $mentor->id)
                ->with(['intern.user', 'intern.institution', 'intern.major', 'mentor.user'])
                ->latest('submitted_at')
                ->get();

            $unlocked = $detailMentorFeedbacks->filter(fn (MentorFeedback $f) => $f->isUnlockedFor($user))->values();
            $detailMentorFeedbackUnlockedCount = $unlocked->count();
            if ($detailMentorFeedbackUnlockedCount > 0) {
                $detailMentorFeedbackAvg = round((float) $unlocked->avg('score_avg'), 2);
            }
        }

        $allowedSections = ['profile'];
        if ($canViewInternGroups) {
            $allowedSections[] = 'active_interns';
            $allowedSections[] = 'alumni';
        }
        if ($canViewMentorFeedback) {
            $allowedSections[] = 'feedback';
        }

        $detailMentorSection = (string) $request->query('section', 'profile');
        if (! in_array($detailMentorSection, $allowedSections, true)) {
            $detailMentorSection = 'profile';
        }

        $canDeleteMentor = $canManageMentor
            && $mentor->user !== null
            && $mentor->user->isMentor()
            && $mentor->user->canBeHardDeleted();

        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, $this->defaultTabViewData($user), [
            'activeTab' => $activeTab,
            'detailMentor' => $mentor,
            'detailMentorSection' => $detailMentorSection,
            'detailMentorActiveInterns' => $detailMentorActiveInterns,
            'detailMentorAlumniEntries' => $detailMentorAlumniEntries,
            'detailMentorFeedbacks' => $detailMentorFeedbacks,
            'detailMentorFeedbackUnlockedCount' => $detailMentorFeedbackUnlockedCount,
            'detailMentorFeedbackAvg' => $detailMentorFeedbackAvg,
            'isSelfMentor' => $isSelfMentor,
            'canViewInternGroups' => $canViewInternGroups,
            'canManageMentor' => $canManageMentor,
            'canViewMentorFeedback' => $canViewMentorFeedback,
            'canDeleteMentor' => $canDeleteMentor,
        ]));
    }

    /** Halaman Detail Proyek Akhir Dedicated (Deskripsi, Tim & Peran, Tautan Dinamis, User Guide PDF, Catatan Diskusi). */
    public function showProject(Request $request, InternProject $project): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        $project->load([
            'intern.user:id,name',
            'intern.mentor.user:id,name',
            'members.user:id,name',
            'members.mentor.user:id,name',
            'milestones.creator:id,name,role',
            'histories.actor:id,name',
        ]);

        abort_unless($project->canBeViewedBy($user), 403, 'Anda tidak memiliki akses ke detail proyek ini.');

        $activeTab = 'project-detail';
        $base = $this->buildBaseContext($user, $request, $activeTab, true, $isPartial, null, null, $project);
        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, $this->defaultTabViewData($user), [
            'activeTab' => $activeTab,
            'detailProject' => $project,
        ]));
    }

    /** Halaman Tambah Proyek Akhir Dedicated (Full-width Studio: Kategori, Tim & Role, Tautan Dinamis, User Guide PDF). */
    public function createProject(Request $request): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        $canCreate = $user->isOperationalManager()
            || ($user->isIntern() && $user->internProfile?->status === 'ACTIVE' && ! $user->internProfile?->is_locked);
        abort_unless($canCreate, 403, 'Proyek hanya dapat ditambahkan oleh peserta aktif atau pengelola magang.');

        $activeTab = 'project-create';
        $base = $this->buildBaseContext($user, $request, $activeTab, true, $isPartial);
        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, $this->defaultTabViewData($user), [
            'activeTab' => $activeTab,
            'editingProject' => null,
            'eligibleTeammates' => $this->loadEligibleTeammates($user),
            'preselectedInternId' => $request->integer('intern_id') ?: null,
        ]));
    }

    /** Halaman Edit Proyek Akhir Dedicated. */
    public function editProject(Request $request, InternProject $project): View
    {
        $isPartial = $this->isPartialRequest($request);

        /** @var User $user */
        $user = $this->loadCurrentUser();

        $project->load([
            'intern.user:id,name',
            'intern.institution:id,canonical_name',
            'members.user:id,name',
            'members.institution:id,canonical_name',
        ]);
        abort_unless($project->canBeEditedBy($user), 403, 'Anda hanya dapat mengubah proyek yang Anda ikuti selama masa magang aktif.');

        $activeTab = 'project-edit';
        $base = $this->buildBaseContext($user, $request, $activeTab, true, $isPartial, null, null, $project);
        $viewName = $isPartial ? 'dashboard.partial' : 'dashboard.index';

        return view($viewName, array_merge($base, $this->defaultTabViewData($user), [
            'activeTab' => $activeTab,
            'detailProject' => $project,
            'editingProject' => $project,
            'eligibleTeammates' => $this->loadEligibleTeammates($user, $project),
            'preselectedInternId' => $project->intern_id,
        ]));
    }

    /** Daftar peserta yang bisa dipilih sebagai anggota tim (peserta aktif untuk intern, seluruh peserta untuk Admin). */
    private function loadEligibleTeammates(User $user, ?InternProject $editingProject = null): Collection
    {
        $query = InternProfile::query()
            ->select(['id', 'user_id', 'institution_id', 'status', 'start_date', 'end_date'])
            ->with([
                'user:id,name',
                'institution:id,canonical_name',
            ]);

        if ($user->isIntern()) {
            $existingIds = $editingProject
                ? $editingProject->members->pluck('id')->push($editingProject->intern_id)->unique()->all()
                : [];
            $query->where(function (Builder $q) use ($existingIds) {
                $q->activeNow();
                if ($existingIds !== []) {
                    $q->orWhereIn('id', $existingIds);
                }
            });
        }

        return $query->orderByDesc('start_date')->get();
    }

    /**
     * Variabel default kosong untuk tab dashboard lain saat merender halaman detail dedicated.
     *
     * @return array<string, mixed>
     */
    private function defaultTabViewData(User $user): array
    {
        $month = now()->format('Y-m');

        return [
            'accounts' => collect(),
            'deletableUserIds' => [],
            'accountStats' => ['super_admin' => 0, 'kepala_bps' => 0, 'admin' => 0, 'mentor' => 0, 'intern' => 0, 'inactive' => 0],
            'usersView' => 'accounts',
            'userFilters' => ['status' => 'active', 'role' => ''],
            'governanceLogs' => collect(),
            'activeKepalaBpsCount' => 1,
            'dualHatScope' => 'all',
            'mentorView' => 'directory',
            'mentorFilters' => ['division' => '', 'load' => 'all'],
            'filteredMentors' => collect(),
            'unassignedActiveInterns' => collect(),
            'unassignedActiveCount' => 0,
            'settingsSection' => 'appearance',
            'canViewOfficeSettings' => $user->canViewAllOfficeData(),
            'activeSessions' => collect(),
            'defaultTabOptions' => [],
            'internshipPolicies' => AppSetting::internshipPolicies(),
            'pdfIdentity' => AppSetting::pdfIdentity(),
            'settingsInstitutions' => collect(),
            'settingsMajors' => collect(),
            'academicSub' => 'institutions',
            'activeGlobalAspectsCount' => 0,
            'activeMentorFeedbackAspectsCount' => 0,
            'interns' => collect(),
            'internGroup' => 'active',
            'internIssueFilter' => '',
            'institutions' => collect(),
            'majors' => collect(),
            'letters' => collect(),
            'letterTypeCounts' => collect(),
            'letterYears' => collect(),
            'letterTotalCount' => 0,
            'archiveFilters' => ['type' => '', 'institution' => '', 'year' => '', 'mode' => ''],
            'projects' => collect(),
            'projectStats' => ['total' => 0],
            'projectCategoryCounts' => collect(),
            'projectFilters' => ['category' => '', 'team' => '', 'division' => ''],
            'logbooks' => collect(),
            'logbookSummary' => ['total' => 0, 'hadir' => 0, 'dinas_luar' => 0, 'izin' => 0, 'sakit' => 0, 'pending' => 0, 'approved' => 0, 'revision' => 0],
            'ownPendingLogbookCount' => 0,
            'logbookMonth' => $month,
            'logbookMonthLabel' => now()->locale('id')->translatedFormat('F Y'),
            'logbookFilters' => ['month' => $month, 'intern_id' => '', 'status' => '', 'attendance' => '', 'q' => ''],
            'logbookInterns' => collect(),
            'logbookAvailableMonths' => collect(),
            'logbookInternMonthsMap' => [],
            'logbookView' => 'entries',
            'logbookInternSummaries' => collect(),
            'missingTodayInterns' => collect(),
            'missingTodayCount' => 0,
            'internMonthDatesMap' => [],
            'todayLogbook' => null,
            'activityView' => 'todos',
            'activityLogs' => collect(),
            'activityReadStates' => [],
            'activityFilters' => ['category' => '', 'intern_id' => '', 'read' => ''],
            'activityStats' => ['todos' => 0, 'high_todos' => 0, 'today_logs' => 0, 'total_logs' => 0, 'unread_logs' => 0],
            'activityInterns' => collect(),
            'visibleMonthlyEvaluations' => collect(),
            'visibleMentorFeedbacks' => collect(),
            'unlockedMentorFeedbacks' => collect(),
            'overviewMonthlyStats' => null,
            'overviewActivities' => collect(),
            'kemnakerBatchLabels' => collect(),
            'globalAspects' => collect(),
            'mentorFeedbackAspects' => collect(),
            'myCurriculumAspects' => collect(),
            'mentorDueQueue' => collect(),
            'officePendingQueue' => collect(),
            'officePendingCount' => 0,
            'visibleMentorFeedbackCount' => 0,
            'activeCurriculumAspectsCount' => 0,
            'myPeriods' => collect(),
            'myFeedbackState' => null,
            'reviewView' => '',
            'reviewRubric' => 'intern',
            'widgetPrefs' => $user->widgetPreferences(),
            'activeWidgetPreset' => $user->activeWidgetPreset(),
            'widgetCatalog' => [],
            'internGenderFilter' => '',
            'internAnalytics' => null,
            'projectAnalytics' => null,
            'mentorAnalytics' => null,
            'logbookAnalytics' => null,
            'reviewAnalytics' => null,
        ];
    }

    /**
     * Daftar sesi login aktif untuk panel Keamanan & Sesi di Pengaturan.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function buildActiveSessions(User $user, Request $request): Collection
    {
        $currentId = $request->session()->getId();
        $lifetimeMinutes = max(1, (int) config('session.lifetime', 120));
        $activeSince = now()->subMinutes($lifetimeMinutes)->getTimestamp();

        $parsedCurrent = $this->parseUserAgent((string) $request->userAgent());
        $currentEntry = [
            'id' => $currentId,
            'is_current' => true,
            'browser' => $parsedCurrent['browser'],
            'platform' => $parsedCurrent['platform'],
            'device' => $parsedCurrent['device'],
            'ip_address' => (string) ($request->ip() ?: '—'),
            'last_active_human' => 'Aktif sekarang',
            'last_active_formatted' => now()->locale('id')->translatedFormat('d M Y, H:i'),
        ];

        if (config('session.driver') === 'database') {
            try {
                $rows = DB::table('sessions')
                    ->where('user_id', $user->id)
                    ->where('last_activity', '>=', $activeSince)
                    ->orderByDesc('last_activity')
                    ->get(['id', 'ip_address', 'user_agent', 'last_activity']);

                $sessions = $rows->map(function (object $row) use ($currentId): array {
                    $parsed = $this->parseUserAgent((string) ($row->user_agent ?? ''));
                    $lastAt = Carbon::createFromTimestamp((int) $row->last_activity);
                    $isCurrent = (string) $row->id === $currentId;

                    return [
                        'id' => (string) $row->id,
                        'is_current' => $isCurrent,
                        'browser' => $parsed['browser'],
                        'platform' => $parsed['platform'],
                        'device' => $parsed['device'],
                        'ip_address' => (string) ($row->ip_address ?: '—'),
                        'last_active_human' => $isCurrent ? 'Aktif sekarang' : $lastAt->locale('id')->diffForHumans(),
                        'last_active_formatted' => $lastAt->locale('id')->translatedFormat('d M Y, H:i'),
                    ];
                });

                if (! $sessions->contains(fn (array $s) => $s['is_current'])) {
                    $sessions = $sessions->prepend($currentEntry);
                }

                return $sessions->sortByDesc('is_current')->values();
            } catch (\Throwable) {
                // Fallback ke sesi saat ini bila tabel sessions belum tersedia
            }
        }

        return collect([$currentEntry]);
    }

    /**
     * @return array{browser: string, platform: string, device: string}
     */
    private function parseUserAgent(string $ua): array
    {
        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'EdgA/') || str_contains($ua, 'EdgiOS/') => 'Microsoft Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'SamsungBrowser/') => 'Samsung Internet',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Mozilla Firefox',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Google Chrome',
            str_contains($ua, 'CriOS/') => 'Google Chrome',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Peramban Web',
        };

        $platform = match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'iPad') => 'iPadOS',
            str_contains($ua, 'iPhone') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Perangkat',
        };

        $device = match (true) {
            str_contains($ua, 'iPad') || (str_contains($ua, 'Android') && ! str_contains($ua, 'Mobile')) => 'tablet',
            str_contains($ua, 'Mobile') || str_contains($ua, 'iPhone') || str_contains($ua, 'Android') => 'mobile',
            default => 'desktop',
        };

        return ['browser' => $browser, 'platform' => $platform, 'device' => $device];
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
                'internProfile.mentor.division',
                'internProfile.mentorHistories.mentor.user',
                'internProfile.letters',
                'internProfile.projects',
                'internProfile.teamProjects',
                'internProfile.monthlyEvaluations.scores',
                'internProfile.monthlyEvaluations.mentor.user',
                'internProfile.mentorFeedback',
            ]);
        } elseif ($user->isStaff()) {
            $user->load('mentorProfile.division');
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
        ?MentorProfile $detailMentor = null,
        ?InternProject $detailProject = null,
    ): array {
        $officeQuota = AppSetting::officeQuota();
        $officeActiveCount = InternProfile::activeNow()->count();
        $isPureMentor = $user->isMentor();
        $mentorId = $user->canMentor() ? ($user->mentorProfile?->id ?? 0) : null;

        $needsDivisions = ! $isPartial
            || in_array($activeTab, ['mentors', 'mentor-detail', 'settings', 'users', 'projects', 'profile', 'overview'], true)
            || $user->needsOnboarding();

        $divisions = collect();
        $activeDivisions = collect();
        if ($needsDivisions) {
            Division::ensureDefaults();
            $divisions = Division::withCount(['mentors', 'activeMentors'])->ordered()->get();
            $activeDivisions = $divisions->where('is_active', true)->values();
        }

        $needsMentors = ! $isPartial
            || in_array($activeTab, ['overview', 'interns', 'mentors', 'mentor-detail', 'projects', 'users', 'intern-detail'], true);

        $mentors = collect();
        if ($needsMentors) {
            $isGroupingView = $activeTab === 'mentors'
                && ($request->query('view') === 'grouping' || $request->query('from_inbox') === 'unassigned');

            $mentorsQuery = MentorProfile::with(['user', 'division'])
                ->eligibleMentors()
                ->when($isPureMentor, fn ($q) => $q->whereKey($mentorId ?? 0))
                ->withCount([
                    'interns as active_interns_count' => fn ($q) => $q->activeNow(),
                    'interns as total_interns_count',
                ])
                ->orderBy('bps_division');

            if ($activeTab === 'mentors' && ! $isGroupingView) {
                // Indeks Pembimbing (Zero-Trust): Kepala BPS melihat rata-rata semua ulasan;
                // Admin & Super Admin hanya melihat angka rata-rata agregat dari ulasan Alumni (terbuka), tanpa akses isi/ulasan tersegel.
                $feedbackScope = function (Builder $fq) use ($user) {
                    if (! $user->isKepalaBps()) {
                        $fq->whereHas('intern', fn (Builder $iq) => $iq
                            ->where('status', '!=', 'ACTIVE')
                            ->orWhereDate('end_date', '<', today()));
                    }
                };
                $mentorsQuery
                    ->withAvg(['mentorFeedbacks as feedback_avg' => $feedbackScope], 'score_avg')
                    ->withCount(['mentorFeedbacks as feedback_count' => $feedbackScope]);
            }

            if ($isGroupingView) {
                $mentorsQuery->with([
                    'interns' => fn ($q) => $q
                        ->activeNow()
                        ->with(['user:id,name,email,photo_path', 'institution:id,canonical_name', 'major:id,canonical_name'])
                        ->orderByDesc('start_date'),
                ]);
            }
            $mentors = $mentorsQuery->get();
        }

        // Muat $allInterns & $summaryInterns HANYA sesuai kebutuhan tab aktif dan ketat sesuai RBAC
        $allInterns = collect();
        $summaryInterns = collect();
        $mySupervisedInterns = collect();
        $evaluationSummaries = collect();
        $mentorSupervised = null;

        if ($activeTab === 'overview') {
            $internRelations = [
                'user:id,name,email,photo_path',
                'institution:id,canonical_name',
                'major:id,canonical_name',
                'mentor.user:id,name,email,photo_path,phone',
                'mentor.division:id,name',
                'projects:id,intern_id',
                'teamProjects:id',
            ];
            if ($user->canMentor() || $user->isIntern()) {
                $internRelations[] = 'monthlyEvaluations:id,intern_id,mentor_id,period_number,score_avg,grade_summary,submitted_at';
                $internRelations[] = 'mentorFeedback:id,intern_id,mentor_id,score_avg,grade_summary,submitted_at';
            }

            $allInterns = InternProfile::with($internRelations)
                ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
                ->when($isPureMentor, fn ($q) => $q->accessibleToMentor($mentorId ?? 0))
                ->orderByDesc('start_date')
                ->get();

            $summaryInterns = $allInterns;

            if ($user->canMentor() || $user->isIntern()) {
                $mySupervisedInterns = $user->canMentor()
                    ? ($isPureMentor ? $summaryInterns : $summaryInterns->filter(fn (InternProfile $i) => $i->wasMentoredBy($mentorId))->values())
                    : collect();
                $evalTarget = $user->isIntern() ? $summaryInterns : $mySupervisedInterns;
                $evaluationSummaries = $evalTarget->mapWithKeys(fn (InternProfile $i) => [
                    $i->id => EvaluationScheduleService::summaryFor($i),
                ]);
                if ($user->canMentor()) {
                    $mentorSupervised = $mySupervisedInterns;
                }
            }
        } elseif ($activeTab === 'archives') {
            if ($user->isOperationalManager()) {
                $allInterns = InternProfile::select(['id', 'user_id', 'institution_id', 'nim_nisn', 'status', 'start_date', 'end_date'])
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            } elseif ($isPureMentor) {
                $allInterns = InternProfile::activeNow()
                    ->where('mentor_id', $mentorId ?? 0)
                    ->select(['id', 'user_id', 'institution_id', 'nim_nisn', 'status', 'start_date', 'end_date'])
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            }
        } elseif ($activeTab === 'intern-detail' && $detailIntern !== null) {
            if ($user->isOperationalManager()) {
                $allInterns = InternProfile::select(['id', 'user_id', 'institution_id', 'nim_nisn', 'status', 'start_date', 'end_date'])
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            } elseif ($isPureMentor) {
                $allInterns = InternProfile::activeNow()
                    ->where('mentor_id', $mentorId ?? 0)
                    ->select(['id', 'user_id', 'institution_id', 'nim_nisn', 'status', 'start_date', 'end_date'])
                    ->with([
                        'user:id,name',
                        'institution:id,canonical_name',
                    ])
                    ->orderByDesc('start_date')
                    ->get();
                $summaryInterns = $allInterns;
            }
        } elseif ($activeTab === 'project-create' && $user->isOperationalManager()) {
            $allInterns = InternProfile::select(['id', 'user_id', 'institution_id', 'status', 'start_date', 'end_date'])
                ->with([
                    'user:id,name',
                    'institution:id,canonical_name',
                ])
                ->orderByDesc('start_date')
                ->get();
            $summaryInterns = $allInterns;
        } elseif ($activeTab === 'projects') {
            $summaryInterns = collect();
        } elseif ($activeTab === 'reviews' && $user->canMentor()) {
            $mentorSupervised = InternProfile::accessibleToMentor($mentorId ?? 0)
                ->with([
                    'user:id,name',
                    'institution:id,canonical_name',
                    'monthlyEvaluations:id,intern_id,mentor_id,period_number,score_avg,grade_summary,submitted_at',
                ])
                ->orderByDesc('start_date')
                ->get();
            $mySupervisedInterns = $mentorSupervised;
            $summaryInterns = $mentorSupervised;
            $evaluationSummaries = $mySupervisedInterns->mapWithKeys(fn (InternProfile $i) => [
                $i->id => EvaluationScheduleService::summaryFor($i),
            ]);
        }

        if ($isPureMentor && $mySupervisedInterns->isEmpty()) {
            $mySupervisedInterns = $summaryInterns;
        }

        $me = ($user->isIntern() && $user->internProfile) ? $user->internProfile : $user;
        $isLockedIntern = $user->isLockedIntern();
        $mustChangePassword = (bool) $user->must_change_password;
        $needsOnboarding = ! $mustChangePassword && $user->needsOnboarding();
        [$profileIncomplete, $profileIncompleteText] = match (true) {
            $user->isIntern() && $user->internProfile !== null => [
                ! $me->phone || ! $me->gender || ! $me->address || ! $me->emergency_contact_phone,
                'Data diri Anda belum lengkap. Lengkapi nomor WhatsApp, jenis kelamin, alamat domisili, dan kontak darurat di Akun Saya.',
            ],
            $user->canMentor() && $user->mentorProfile !== null => [
                ! $user->phone || ! $user->mentorProfile->division_id,
                'Data pembimbing Anda belum lengkap. Lengkapi nomor WhatsApp dan divisi penempatan di Akun Saya.',
            ],
            default => [
                ! $user->phone,
                'Lengkapi nomor WhatsApp Anda di Akun Saya.',
            ],
        };

        $tabMeta = DashboardNavigation::tabMeta(
            $detailIntern?->user?->name,
            $user->role,
            $detailMentor?->user?->name,
            $detailProject?->title
        );
        $activeMeta = DashboardNavigation::resolveActiveMeta($tabMeta, $activeTab);
        $navGroups = $isPartial ? [] : DashboardNavigation::sidebarGroupsFor($user->role, $showProjects);
        $cmdNavItems = $isPartial ? [] : DashboardNavigation::commandPaletteNavItemsFor($user->role, $showProjects);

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

        $cmdInterns = collect();
        $cmdProjects = collect();
        $cmdLetters = collect();
        if (! $isPartial) {
            if ($user->isStaff()) {
                $cmdInterns = $allInterns->isNotEmpty()
                    ? $allInterns->take(60)
                    : InternProfile::select(['id', 'user_id', 'institution_id', 'nim_nisn'])
                        ->when($isPureMentor, fn ($q) => $q->accessibleToMentor($mentorId ?? 0))
                        ->with(['user:id,name', 'institution:id,canonical_name'])
                        ->orderByDesc('start_date')
                        ->take(60)
                        ->get();
            }
            if ($showProjects) {
                $cmdProjects = InternProject::query()
                    ->select(['id', 'intern_id', 'title', 'category'])
                    ->when($user->isIntern(), fn ($q) => $q->forIntern((int) ($user->internProfile?->id ?? 0)))
                    ->when($isPureMentor, fn ($q) => $q->forMentor((int) ($mentorId ?? 0)))
                    ->with(['intern.user:id,name', 'members.user:id,name'])
                    ->latest('updated_at')
                    ->take(40)
                    ->get();
            }
            $cmdLetters = InternshipLetter::query()
                ->select(['id', 'title', 'institution_id', 'letter_number', 'type', 'letter_date'])
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)))
                ->when($isPureMentor, fn ($q) => $q->where(fn ($mq) => $mq
                    ->whereHas('interns', fn ($iq) => $iq->accessibleToMentor($mentorId ?? 0))
                    ->orWhere('uploaded_by', $user->id)))
                ->with('institution:id,canonical_name')
                ->orderByRaw('COALESCE(letter_date, CAST(uploaded_at AS DATE), CAST(created_at AS DATE)) DESC')
                ->take(40)
                ->get();
        }

        $workdayDefaults = [
            'start' => AppSetting::workdayStart(),
            'end' => AppSetting::workdayEnd(),
        ];
        $logbookWindow = AppSetting::logbookSubmissionWindow();

        return compact(
            'user',
            'officeQuota',
            'officeActiveCount',
            'workdayDefaults',
            'logbookWindow',
            'divisions',
            'activeDivisions',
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
            $key = $startStr.'|'.$endStr;
            if (! $labels->has($key)) {
                $year = (int) substr($startStr, 0, 4);
                $batchSeq[$year] = ($batchSeq[$year] ?? 0) + 1;
                $labels->put($key, 'Batch '.$batchSeq[$year].' · '.$year);
            }
        }

        return $labels;
    }

    /**
     * Agregasi statistik evaluasi bulanan untuk tab Ringkasan langsung di SQL.
     *
     * @return array{count: int, avg: ?float, aspects: Collection<string, float>}
     */
    private function computeOverviewMonthlyStats(User $user): array
    {
        $baseQuery = MonthlyEvaluation::accessibleTo($user);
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

    /**
     * Hitung jumlah hari kerja (Sen–Jum) yang sudah lewat pada bulan terpilih tanpa entri logbook.
     *
     * @param  Collection<string, int|string>  $loggedDatesMap
     */
    private function countMissedWorkdaysInMonth(
        int $year,
        int $month,
        ?Carbon $startDate,
        ?Carbon $endDate,
        Collection $loggedDatesMap
    ): int {
        $monthStart = Carbon::create($year, $month, 1)->startOfDay();
        $monthEnd = $monthStart->copy()->endOfMonth()->startOfDay();
        $yesterday = today()->subDay()->startOfDay();

        $rangeStart = $startDate ? $monthStart->copy()->max($startDate->copy()->startOfDay()) : $monthStart;
        $rangeEnd = $monthEnd->copy()->min($yesterday);
        if ($endDate) {
            $rangeEnd = $rangeEnd->min($endDate->copy()->startOfDay());
        }

        if ($rangeStart->gt($rangeEnd)) {
            return 0;
        }

        $missed = 0;
        $cursor = $rangeStart->copy();
        while ($cursor->lte($rangeEnd)) {
            if (! $cursor->isWeekend() && ! $loggedDatesMap->has($cursor->toDateString())) {
                $missed++;
            }
            $cursor->addDay();
        }

        return $missed;
    }
}
