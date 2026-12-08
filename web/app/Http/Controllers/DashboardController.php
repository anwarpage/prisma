<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternProject;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['mentorProfile', 'internProfile.institution', 'internProfile.major', 'internProfile.mentor.user', 'internProfile.letters', 'internProfile.projects.reviewer']);

        $activeTab = $request->query('tab', 'overview');
        $allowedTabs = match ($user->role) {
            'SUPER_ADMIN' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'users', 'profile', 'settings'],
            'MENTOR' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'profile', 'settings'],
            default => ['overview', 'projects', 'archives', 'reviews', 'profile', 'settings'],
        };

        // Proyek akhir tidak berlaku untuk semua peserta (mis. Program Pemagangan Nasional)
        $showProjects = ! $user->isIntern() || $user->internProfile?->has_project;
        if (! $showProjects) {
            $allowedTabs = array_diff($allowedTabs, ['projects']);
        }

        // Paksa tab yang sesuai saat gerbang sandi default atau lengkapi data aktif
        if ($user->must_change_password) {
            $activeTab = 'profile';
        } elseif ($user->needsOnboarding()) {
            $activeTab = 'overview';
        } elseif (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'overview';
        }

        $officeQuota = AppSetting::officeQuota();
        $officeActiveCount = InternProfile::activeNow()->count();
        $showMentorAlumni = $request->boolean('show_alumni');

        // Muat daftar anak bimbingan per mentor hanya saat tab Kelompok Bimbingan dibuka (default hanya aktif)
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
                    ->with(['user', 'institution', 'major', 'letters', 'mentor.user'])
                    ->orderByDesc('start_date'),
            ]);
        }
        $mentors = $mentorsQuery->get();

        // Peserta magang hanya pernah memuat datanya sendiri; relasi berat hanya dimuat pada tab yang memakainya
        // shortcut: memuat semua intern_profiles untuk badge todo & command palette; pecah ke query agregat jika total alumni > ~1.000
        $internRelations = ['user:id,name,email,photo_path', 'institution:id,canonical_name', 'reviews:id,intern_id,direction'];
        if (in_array($activeTab, ['overview', 'mentors'], true)) {
            $internRelations[] = 'major:id,canonical_name';
            $internRelations[] = 'mentor.user:id,name,email,photo_path,phone';
        }
        if (in_array($activeTab, ['overview', 'projects'], true) || $user->isMentor() || $user->isIntern()) {
            $internRelations[] = 'projects:id,intern_id,status,reviewed_at';
        }
        if ($activeTab === 'overview') {
            $internRelations[] = 'letters';
        }

        $allInterns = InternProfile::with($internRelations)
            ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('start_date')
            ->get();

        // Ringkasan: Super Admin seluruh kantor, pembimbing hanya anak bimbingannya, peserta dirinya sendiri
        $summaryInterns = $user->isMentor()
            ? $allInterns->where('mentor_id', $user->mentorProfile?->id)->values()
            : $allInterns;

        // Tab Data Peserta: filter di SQL + paginasi hanya saat tab interns aktif
        $internGroup = in_array($request->query('filter_group'), ['alumni', 'all'], true) ? $request->query('filter_group') : 'active';
        $interns = collect();
        if ($activeTab === 'interns') {
            $internsQuery = InternProfile::with(['user', 'institution', 'major', 'letters', 'mentor.user', 'reviews', 'projects:id,intern_id,status'])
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

        // Arsip Surat: di Ringkasan hanya butuh 8 surat terbaru untuk feed aktivitas; di tab Arsip dipaginasi
        $letters = collect();
        $letterTypeCounts = collect();
        $letterYears = collect();
        $letterTotalCount = 0;
        if (in_array($activeTab, ['overview', 'archives'], true)) {
            $lettersBase = InternshipLetter::query()
                ->when($user->isIntern(), fn ($q) => $q->whereHas('interns', fn ($iq) => $iq->where('user_id', $user->id)));

            if ($activeTab === 'overview') {
                $letters = (clone $lettersBase)->latest('uploaded_at')->latest('created_at')->take(8)->get();
            } else {
                $letterTypeCounts = (clone $lettersBase)->selectRaw('type, COUNT(*) as c')->groupBy('type')->pluck('c', 'type');
                $letterTotalCount = (int) $letterTypeCounts->sum();
                $letterYears = (clone $lettersBase)->whereNotNull('letter_date')->pluck('letter_date')
                    ->map(fn ($d) => \Carbon\Carbon::parse($d)->format('Y'))->unique()->sortDesc()->values();

                $letters = (clone $lettersBase)->with([
                    'institution',
                    'interns' => fn ($q) => $q->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))->with('user'),
                ])->withCount('interns')->orderByDesc('letter_date')->paginate(12)->withQueryString();
            }
        }

        // Proyek Akhir: hanya dimuat saat tab projects aktif + dipaginasi
        $projects = collect();
        $projectStats = ['total' => 0, 'submitted' => 0, 'approved' => 0, 'revision' => 0];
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

            $projects = (clone $projectsBase)
                ->with(['intern.user', 'intern.institution', 'intern.mentor.user', 'reviewer'])
                ->latest('updated_at')
                ->paginate(12)
                ->withQueryString();
        }

        // Evaluasi: hanya dimuat saat tab overview (untuk KPI skor) atau tab reviews
        $visibleReviews = collect();
        $pairCounts = collect();
        $unlockedReviews = collect();
        if (in_array($activeTab, ['overview', 'reviews'], true)) {
            $pairCounts = Review::query()
                ->selectRaw('intern_id, COUNT(*) as aggregate_count')
                ->groupBy('intern_id')
                ->pluck('aggregate_count', 'intern_id');

            if ($activeTab === 'overview') {
                $visibleReviews = Review::visibleTo($user)->get();
                $unlockedReviews = $visibleReviews
                    ->filter(fn (Review $r) => $r->isUnlockedFor($user, (int) ($pairCounts[$r->intern_id] ?? 0)))
                    ->values();
            } else {
                $visibleReviews = Review::visibleTo($user)->paginate(10)->withQueryString();
            }
        }

        $mySupervisedInterns = $user->isMentor() ? $summaryInterns : collect();

        // Manajemen Pengguna: hanya dimuat saat Super Admin membuka tab users + dipaginasi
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

        return view('dashboard.index', compact(
            'user',
            'accounts',
            'accountStats',
            'activeTab',
            'officeQuota',
            'officeActiveCount',
            'showMentorAlumni',
            'mentors',
            'interns',
            'allInterns',
            'summaryInterns',
            'internGroup',
            'showProjects',
            'unlockedReviews',
            'institutions',
            'majors',
            'letters',
            'letterTypeCounts',
            'letterYears',
            'letterTotalCount',
            'projects',
            'projectStats',
            'visibleReviews',
            'pairCounts',
            'mySupervisedInterns'
        ));
    }
}
