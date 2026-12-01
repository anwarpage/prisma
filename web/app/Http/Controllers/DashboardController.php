<?php

namespace App\Http\Controllers;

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

        // Date intersection filter for FR-DATA-03 quota calculation; tanggal tidak valid kembali ke bulan ini
        $quotaDate = fn (string $key, $fallback) => rescue(fn () => $request->date($key), null, false)?->toDateString() ?? $fallback->toDateString();
        $quotaStart = $quotaDate('quota_start', now()->startOfMonth());
        $quotaEnd = $quotaDate('quota_end', now()->endOfMonth());

        $mentors = MentorProfile::with(['user', 'interns.user', 'interns.institution', 'interns.major', 'interns.letters', 'interns.mentor.user'])
            ->whereHas('user', fn ($q) => $q->where('role', 'MENTOR'))
            ->withCount([
                'interns as active_interns_count' => fn ($q) => $q->overlappingQuota($quotaStart, $quotaEnd),
                'interns as total_interns_count',
            ])
            ->orderBy('bps_division')
            ->get();

        $totalMaxQuota = (int) $mentors->sum('max_quota');
        $overlappingActiveCount = InternProfile::overlappingQuota($quotaStart, $quotaEnd)->count();

        // Peserta magang hanya pernah memuat datanya sendiri
        $internsQuery = InternProfile::with(['user', 'institution', 'major', 'letters', 'mentor.user', 'reviews', 'projects.reviewer'])
            ->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('start_date');

        $allInterns = (clone $internsQuery)->get();

        // Ringkasan: Super Admin seluruh kantor, pembimbing hanya anak bimbingannya, peserta dirinya sendiri
        $summaryInterns = $user->isMentor()
            ? $allInterns->where('mentor_id', $user->mentorProfile?->id)->values()
            : $allInterns;

        if ($request->filled('filter_institution')) {
            $internsQuery->where('institution_id', $request->integer('filter_institution'));
        }
        if ($request->filled('filter_major')) {
            $internsQuery->where('major_id', $request->integer('filter_major'));
        }
        if ($request->filled('filter_track')) {
            $internsQuery->where('admission_track', $request->string('filter_track'));
        }
        if ($request->filled('filter_status')) {
            $internsQuery->where('status', $request->string('filter_status'));
        }
        if ($request->filled('filter_mentor')) {
            $internsQuery->where('mentor_id', $request->integer('filter_mentor'));
        }

        // Tab Data Peserta: default hanya yang masih aktif; alumni dan semua lewat ?filter_group
        $internGroup = in_array($request->query('filter_group'), ['inactive', 'all'], true) ? $request->query('filter_group') : 'current';
        $interns = $internsQuery->get()
            ->when($internGroup !== 'all', fn ($c) => $c->where('is_current', $internGroup === 'current')->values())
            ->when(array_key_exists((string) $request->query('filter_stage'), InternProfile::STAGES), fn ($c) => $c->where('stage', $request->query('filter_stage'))->values());

        $institutions = Institution::withCount([
            'interns',
            'interns as active_interns_count' => fn ($q) => $q->whereIn('status', ['PENDING', 'ACTIVE']),
        ])->orderByDesc('interns_count')->get();

        $majors = Major::withCount([
            'interns',
            'interns as active_interns_count' => fn ($q) => $q->whereIn('status', ['PENDING', 'ACTIVE']),
        ])->orderByDesc('interns_count')->get();

        // Di surat gabungan, peserta hanya melihat namanya sendiri, bukan peserta lain di surat itu
        $lettersQuery = InternshipLetter::with([
            'institution',
            'interns' => fn ($q) => $q->when($user->isIntern(), fn ($q) => $q->where('user_id', $user->id))->with('user'),
        ])->withCount('interns')->orderByDesc('letter_date');
        if ($user->isIntern()) {
            $lettersQuery->whereHas('interns', fn ($q) => $q->where('user_id', $user->id));
        }
        $letters = $lettersQuery->get();

        $projects = InternProject::with(['intern.user', 'intern.institution', 'intern.mentor.user', 'reviewer'])
            ->when($user->isIntern(), fn ($q) => $q->where('intern_id', $user->internProfile?->id ?? 0))
            ->when($user->isMentor(), fn ($q) => $q->whereHas('intern', fn ($iq) => $iq->where('mentor_id', $user->mentorProfile?->id ?? 0)))
            ->latest('updated_at')
            ->get();

        $visibleReviews = $scopedReviews = Review::visibleTo($user)->get();

        $pairCounts = Review::query()
            ->selectRaw('intern_id, COUNT(*) as aggregate_count')
            ->groupBy('intern_id')
            ->pluck('aggregate_count', 'intern_id');

        // Statistik hanya dari ulasan yang sudah boleh dibaca akun ini, agar tidak membocorkan isi Blind Review
        $unlockedReviews = $scopedReviews
            ->filter(fn (Review $r) => $r->isUnlockedFor($user, (int) ($pairCounts[$r->intern_id] ?? 0)))
            ->values();

        $mySupervisedInterns = $user->isMentor() ? $summaryInterns : collect();

        $accounts = $user->isSuperAdmin()
            ? User::with(['mentorProfile', 'internProfile.institution'])->orderBy('role')->orderBy('name')->get()
            : collect();

        return view('dashboard.index', compact(
            'user',
            'accounts',
            'activeTab',
            'quotaStart',
            'quotaEnd',
            'mentors',
            'totalMaxQuota',
            'overlappingActiveCount',
            'interns',
            'allInterns',
            'summaryInterns',
            'internGroup',
            'showProjects',
            'unlockedReviews',
            'institutions',
            'majors',
            'letters',
            'projects',
            'visibleReviews',
            'pairCounts',
            'mySupervisedInterns'
        ));
    }
}
