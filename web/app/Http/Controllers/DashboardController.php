<?php

namespace App\Http\Controllers;

use App\Models\Institution;
use App\Models\InternProfile;
use App\Models\InternshipLetter;
use App\Models\Major;
use App\Models\MentorProfile;
use App\Models\Review;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = Auth::user()->load(['mentorProfile', 'internProfile.institution', 'internProfile.major', 'internProfile.mentor.user', 'internProfile.letter']);

        $activeTab = $request->query('tab', 'overview');
        $allowedTabs = match ($user->role) {
            'SUPER_ADMIN' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'users', 'profile', 'settings'],
            'MENTOR' => ['overview', 'interns', 'institutions', 'archives', 'projects', 'reviews', 'mentors', 'profile', 'settings'],
            default => ['overview', 'projects', 'archives', 'reviews', 'profile', 'settings'],
        };
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'overview';
        }

        // Date intersection filter for FR-DATA-03 quota calculation
        $quotaStart = $request->query('quota_start', now()->startOfMonth()->toDateString());
        $quotaEnd = $request->query('quota_end', now()->endOfMonth()->toDateString());

        $mentors = MentorProfile::with(['user', 'interns.user', 'interns.institution', 'interns.major'])
            // Pembimbing yang sudah dijadikan Super Admin tidak lagi menerima bimbingan
            ->whereHas('user', fn ($q) => $q->where('role', 'MENTOR'))
            ->withCount([
                'interns as active_interns_count' => fn ($q) => $q->overlappingQuota($quotaStart, $quotaEnd),
                'interns as total_interns_count',
            ])
            ->orderBy('bps_division')
            ->get();

        $totalMaxQuota = (int) $mentors->sum('max_quota');
        $overlappingActiveCount = InternProfile::overlappingQuota($quotaStart, $quotaEnd)->count();
        $remainingQuota = max(0, $totalMaxQuota - $overlappingActiveCount);

        // Interns query with filters
        $internsQuery = InternProfile::with(['user', 'institution', 'major', 'letter', 'mentor.user', 'reviews']);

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

        $interns = $internsQuery->orderByDesc('start_date')->get();

        $institutions = Institution::withCount([
            'interns',
            'interns as active_interns_count' => fn ($q) => $q->whereIn('status', ['PENDING', 'ACTIVE']),
        ])->orderByDesc('interns_count')->get();

        $majors = Major::withCount([
            'interns',
            'interns as active_interns_count' => fn ($q) => $q->whereIn('status', ['PENDING', 'ACTIVE']),
        ])->orderByDesc('interns_count')->get();

        // Archives (Protected Letters)
        $lettersQuery = InternshipLetter::with(['institution', 'interns.user'])->orderByDesc('letter_date');
        if ($user->isIntern()) {
            $lettersQuery->where('id', $user->internProfile?->letter_id ?? 0);
        }
        $letters = $lettersQuery->get();

        // Reviews with Strict Server-Side RBAC Scope + Blind Review Pair Count
        $reviewsQuery = Review::visibleTo($user);
        if ($request->filled('filter_sentiment')) {
            $reviewsQuery->where('ai_sentiment', $request->string('filter_sentiment'));
        }
        $visibleReviews = $reviewsQuery->get();

        $pairCounts = Review::query()
            ->selectRaw('intern_id, COUNT(*) as aggregate_count')
            ->groupBy('intern_id')
            ->pluck('aggregate_count', 'intern_id');

        // For MENTOR: list of their own supervised interns and whether mentor review is submitted
        $mySupervisedInterns = collect();
        if ($user->isMentor() && $user->mentorProfile) {
            $mySupervisedInterns = InternProfile::with(['user', 'institution', 'major', 'reviews'])
                ->where('mentor_id', $user->mentorProfile->id)
                ->orderByDesc('start_date')
                ->get();
        }

        // AI Sentiment UI Analytics Summary
        $allReviewsForStats = $user->isSuperAdmin() ? Review::all() : $visibleReviews;
        $sentimentStats = [
            'total' => $allReviewsForStats->count(),
            'positive' => $allReviewsForStats->where('ai_sentiment', 'POSITIVE')->count(),
            'neutral' => $allReviewsForStats->where('ai_sentiment', 'NEUTRAL')->count(),
            'negative' => $allReviewsForStats->where('ai_sentiment', 'NEGATIVE')->count(),
            'avg_rating' => round((float) ($allReviewsForStats->avg('rating_overall') ?? 0), 2),
            'keywords' => $allReviewsForStats->pluck('ai_keywords')->flatten()->filter()->countBy()->sortDesc()->take(8),
        ];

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
            'remainingQuota',
            'interns',
            'institutions',
            'majors',
            'letters',
            'visibleReviews',
            'pairCounts',
            'mySupervisedInterns',
            'sentimentStats'
        ));
    }

    public function storeIntern(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isMentor(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'nim_nisn' => ['required', 'string', 'max:32'],
            'institution_id' => ['required', 'exists:institutions,id'],
            'major_id' => ['required', 'exists:majors,id'],
            'letter_id' => ['nullable', 'exists:internship_letters,id'],
            'mentor_id' => ['required', 'exists:mentor_profiles,id'],
            'admission_track' => ['required', 'in:KAMPUS_MANDIRI,MAGANGHUB_KEMNAKER'],
            'phone' => ['nullable', 'string', 'max:32'],
            'gender' => ['nullable', 'in:L,P'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', 'in:PENDING,ACTIVE,COMPLETED,CANCELLED'],
            'project_title' => ['nullable', 'string', 'max:255'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $cvPath = null;
        if ($request->hasFile('cv_file')) {
            $cvPath = $request->file('cv_file')->store('private/pdfs', 'local');
        }

        $photoPath = null;
        if ($request->hasFile('photo_file')) {
            $photoPath = $this->storePhotoAsDataUri($request->file('photo_file'));
        }

        $internUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make('password'),
            'role' => 'INTERN',
            'is_active' => true,
        ]);

        $days = max(1, Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1);

        InternProfile::create([
            'user_id' => $internUser->id,
            'nim_nisn' => $data['nim_nisn'],
            'institution_id' => $data['institution_id'],
            'major_id' => $data['major_id'],
            'letter_id' => $data['letter_id'] ?? null,
            'mentor_id' => $data['mentor_id'],
            'admission_track' => $data['admission_track'],
            'photo_path' => $photoPath,
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'semester' => $data['semester'] ?? null,
            'address' => $data['address'] ?? null,
            'bio' => $data['bio'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'duration_days' => $days,
            'cv_file_path' => $cvPath,
            'project_title' => $data['project_title'] ?? null,
            'status' => $data['status'],
        ]);

        return redirect()->route('dashboard', ['tab' => 'interns'])
            ->with('status', 'Peserta magang "' . $data['name'] . '" berhasil ditambahkan secara manual (password default: password).');
    }

    public function updateInternStatus(Request $request, InternProfile $intern): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isMentor(), 403);

        $data = $request->validate([
            'status' => ['required', 'in:PENDING,ACTIVE,COMPLETED,CANCELLED'],
            'mentor_id' => ['nullable', 'exists:mentor_profiles,id'],
        ]);

        $updates = ['status' => $data['status']];
        if ($request->has('mentor_id')) {
            $updates['mentor_id'] = $data['mentor_id'] ?: null;
        }

        $intern->update($updates);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Data penempatan peserta ' . $intern->user->name . ' berhasil diperbarui.');
    }

    public function assignInternsToMentor(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $data = $request->validate([
            'mentor_id' => ['required', 'exists:mentor_profiles,id'],
            'intern_ids' => ['required', 'array', 'min:1'],
            'intern_ids.*' => ['required', 'exists:intern_profiles,id'],
        ]);

        $mentor = MentorProfile::with('user')->findOrFail($data['mentor_id']);
        $count = InternProfile::whereIn('id', $data['intern_ids'])->update([
            'mentor_id' => $mentor->id,
        ]);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', $count . ' peserta magang berhasil dikelompokkan ke bimbingan ' . $mentor->user->name . ' (Fungsi ' . $mentor->bps_division . ').');
    }

    public function unassignInternFromMentor(Request $request, InternProfile $intern): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $previousMentor = $intern->mentor?->user?->name ?? 'pembimbing';
        $intern->update([
            'mentor_id' => null,
        ]);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Peserta ' . $intern->user->name . ' dikeluarkan dari kelompok bimbingan ' . $previousMentor . '.');
    }

    public function destroyMentor(Request $request, MentorProfile $mentor): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $mentorName = $mentor->user->name;
        InternProfile::where('mentor_id', $mentor->id)->update(['mentor_id' => null]);
        $mentor->user->delete();

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun pembimbing "' . $mentorName . '" dihapus dan peserta bimbingannya dilepas.');
    }

    public function storeMasterEntity(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isMentor(), 403);

        $entityType = $request->input('entity_type');
        if ($entityType === 'institution') {
            $data = $request->validate([
                'canonical_name' => ['required', 'string', 'max:200', 'unique:institutions,canonical_name'],
                'type' => ['required', 'in:UNIVERSITAS,POLITEKNIK,SMK,SEKOLAH_TINGGI'],
                'aliases_raw' => ['nullable', 'string', 'max:255'],
            ]);
            $aliases = array_values(array_filter(array_map('trim', explode(',', (string) ($data['aliases_raw'] ?? '')))));
            Institution::create([
                'canonical_name' => $data['canonical_name'],
                'type' => $data['type'],
                'aliases' => $aliases,
            ]);

            return redirect()->route('dashboard', ['tab' => 'institutions'])
                ->with('status', 'Master Institusi "' . $data['canonical_name'] . '" berhasil ditambahkan ke database.');
        }

        $data = $request->validate([
            'canonical_name' => ['required', 'string', 'max:200', 'unique:majors,canonical_name'],
            'category' => ['required', 'in:IT,STATISTIKA,EKONOMI,SOSIAL,ADMINISTRASI'],
            'aliases_raw' => ['nullable', 'string', 'max:255'],
        ]);
        $aliases = array_values(array_filter(array_map('trim', explode(',', (string) ($data['aliases_raw'] ?? '')))));
        Major::create([
            'canonical_name' => $data['canonical_name'],
            'category' => $data['category'],
            'aliases' => $aliases,
        ]);

        return redirect()->route('dashboard', ['tab' => 'institutions'])
            ->with('status', 'Master Jurusan "' . $data['canonical_name'] . '" berhasil ditambahkan ke database.');
    }

    public function storeLetter(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin() || $user->isMentor(), 403);

        $data = $request->validate([
            'letter_number' => ['required', 'string', 'max:120'],
            'institution_id' => ['required', 'exists:institutions,id'],
            'letter_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'pdf_file' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $filePath = $request->file('pdf_file')->store('private/pdfs', 'local');

        InternshipLetter::create([
            'letter_number' => $data['letter_number'],
            'institution_id' => $data['institution_id'],
            'letter_date' => $data['letter_date'],
            'file_path' => $filePath,
            'notes' => $data['notes'] ?? null,
            'uploaded_at' => now(),
        ]);

        return redirect()->route('dashboard', ['tab' => 'archives'])
            ->with('status', 'Arsip PDF Surat Pengantar (' . $data['letter_number'] . ') berhasil disimpan di brankas terproteksi.');
    }

    /**
     * SEC-03: Protected Document Storage Inline Preview & Download
     */
    public function previewArchive(string $type, int $id): StreamedResponse
    {
        return $this->streamArchive($type, $id, inline: true);
    }

    public function downloadArchive(string $type, int $id): StreamedResponse
    {
        return $this->streamArchive($type, $id, inline: false);
    }

    private function streamArchive(string $type, int $id, bool $inline): StreamedResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($type === 'letter') {
            $letter = InternshipLetter::findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->letter_id !== $letter->id) {
                abort(403, 'Anda hanya diizinkan mengakses surat pengantar milik Anda sendiri.');
            }
            abort_unless(Storage::disk('local')->exists($letter->file_path), 404, 'Berkas PDF tidak ditemukan.');

            $filename = 'Surat-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $letter->letter_number) . '.pdf';
            $path = $letter->file_path;
        } elseif ($type === 'cv') {
            $intern = InternProfile::findOrFail($id);
            if ($user->isIntern() && $user->internProfile?->id !== $intern->id) {
                abort(403, 'Anda hanya diizinkan mengakses berkas CV milik Anda sendiri.');
            }
            abort_unless($intern->cv_file_path && Storage::disk('local')->exists($intern->cv_file_path), 404, 'Berkas CV tidak ditemukan.');

            $filename = 'CV-' . preg_replace('/[^A-Za-z0-9\-]/', '_', $intern->user->name) . '.pdf';
            $path = $intern->cv_file_path;
        } else {
            abort(404);
        }

        if (! $inline) {
            return Storage::disk('local')->download($path, $filename);
        }

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    public function updateProject(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'intern_id' => ['nullable', 'exists:intern_profiles,id'],
            'project_title' => ['required', 'string', 'max:255'],
            'project_description' => ['required', 'string', 'max:1500'],
            'project_url_or_file' => ['nullable', 'string', 'max:255'],
        ]);

        if ($user->isIntern()) {
            $intern = $user->internProfile ?? abort(404);
        } else {
            $intern = InternProfile::findOrFail($data['intern_id']);
        }

        $intern->update([
            'project_title' => $data['project_title'],
            'project_description' => $data['project_description'],
            'project_url_or_file' => $data['project_url_or_file'] ?? null,
        ]);

        return redirect()->route('dashboard', ['tab' => 'projects'])
            ->with('status', 'Dokumentasi proyek akhir magang berhasil diperbarui.');
    }

    public function storeReview(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'intern_id' => ['required', 'exists:intern_profiles,id'],
            'score_1' => ['required', 'integer', 'min:1', 'max:10'],
            'score_2' => ['required', 'integer', 'min:1', 'max:10'],
            'score_3' => ['required', 'integer', 'min:1', 'max:10'],
            'comment_text' => ['required', 'string', 'min:10', 'max:1500'],
        ]);

        $intern = InternProfile::findOrFail($data['intern_id']);

        if ($user->isIntern()) {
            abort_unless($user->internProfile?->id === $intern->id, 403, 'Hanya dapat mengirim evaluasi untuk periode magang Anda sendiri.');
            abort_unless($intern->mentor_id !== null, 422, 'Mentor pembimbing belum ditetapkan.');
            $direction = 'INTERN_TO_MENTOR';
            $mentorId = $intern->mentor_id;
            $rubric = [
                'bimbingan' => (int) $data['score_1'],
                'arahan' => (int) $data['score_2'],
                'fasilitas' => (int) $data['score_3'],
            ];
        } elseif ($user->isMentor()) {
            abort_unless($user->mentorProfile && $intern->mentor_id === $user->mentorProfile->id, 403, 'Anda hanya diizinkan menilai anak magang bimbingan Anda sendiri.');
            $direction = 'MENTOR_TO_INTERN';
            $mentorId = $user->mentorProfile->id;
            $rubric = [
                'disiplin' => (int) $data['score_1'],
                'komunikasi' => (int) $data['score_2'],
                'kualitas_proyek' => (int) $data['score_3'],
            ];
        } else {
            abort(403, 'Super Admin bertindak sebagai pengawas eksekutif.');
        }

        // FR-REV-06: Anti Double-Submit check (UNIQUE(intern_id, direction))
        $existing = Review::where('intern_id', $intern->id)->where('direction', $direction)->exists();
        if ($existing) {
            return redirect()->route('dashboard', ['tab' => 'reviews'])
                ->withErrors(['review' => 'Evaluasi untuk periode magang ini sudah pernah dikirimkan (1 akun = 1 review per arah).']);
        }

        $overall = (int) round(($data['score_1'] + $data['score_2'] + $data['score_3']) / 3);

        // UI Preview Sentiment classification (Skala 1-10: >=8 POSITIVE, 6-7 NEUTRAL, <=5 NEGATIVE)
        $sentiment = $overall >= 8 ? 'POSITIVE' : ($overall >= 6 ? 'NEUTRAL' : 'NEGATIVE');
        $keywords = $overall >= 8
            ? ['bimbingan terarah', 'koordinasi baik', 'proyek sesuai target']
            : ($overall >= 6 ? ['cukup baik', 'perlu sinkronisasi jadwal'] : ['perlu peningkatan', 'evaluasi koordinasi']);

        Review::create([
            'intern_id' => $intern->id,
            'mentor_id' => $mentorId,
            'direction' => $direction,
            'rating_overall' => $overall,
            'rubric_scores' => $rubric,
            'comment_text' => $data['comment_text'],
            'ai_sentiment' => $sentiment,
            'ai_keywords' => $keywords,
        ]);

        return redirect()->route('dashboard', ['tab' => 'reviews'])
            ->with('status', 'Evaluasi Blind Review berhasil dikirim. Jika pasangan bimbingan sudah mengisi, isi review otomatis terbuka.');
    }

    public function storeMentor(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'nip' => ['required', 'string', 'max:32', 'unique:mentor_profiles,nip'],
            'bps_division' => ['required', 'in:IPDS,SOSIAL,PRODUKSI,DISTRIBUSI,NERACA,UMUM'],
            'max_quota' => ['required', 'integer', 'min:1', 'max:20'],
            'expertise_raw' => ['nullable', 'string', 'max:255'],
        ]);

        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['expertise_raw'] ?? '')))));

        $mentorUser = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make('password'),
            'role' => 'MENTOR',
            'sso_id' => 'BPS-6303-' . rand(200, 999),
            'is_active' => true,
        ]);

        MentorProfile::create([
            'user_id' => $mentorUser->id,
            'nip' => $data['nip'],
            'bps_division' => $data['bps_division'],
            'max_quota' => $data['max_quota'],
            'expertise_tags' => $tags ?: ['Pembinaan Magang', $data['bps_division']],
        ]);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'mentors')])
            ->with('status', 'Akun Pembimbing / Mentor BPS "' . $data['name'] . '" berhasil dibuat.');
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'gender' => ['nullable', 'in:L,P'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
        ]);

        $user->update(['name' => $data['name']]);

        $meta = [
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'address' => $data['address'] ?? null,
            'bio' => $data['bio'] ?? null,
        ];
        if ($request->hasFile('photo_file')) {
            $meta['photo_path'] = $this->storePhotoAsDataUri($request->file('photo_file'));
        }

        // Data diri peserta ada di intern_profiles; Super Admin & Pembimbing di users
        if ($user->isIntern() && $user->internProfile) {
            $user->internProfile->update($meta + ['semester' => $data['semester'] ?? null]);
        } else {
            $user->update($meta);
        }

        return redirect()->route('dashboard', ['tab' => 'profile'])
            ->with('status', 'Data diri berhasil diperbarui.');
    }

    // Email adalah identitas login, jadi mengubahnya (dan kata sandi) wajib konfirmasi sandi saat ini
    public function updateCredentials(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($user->id)],
            'current_password' => ['required', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $updates = ['email' => $data['email']];
        if (! empty($data['new_password'])) {
            $updates['password'] = $data['new_password'];
        }
        $user->update($updates);

        return redirect()->route('dashboard', ['tab' => 'profile'])
            ->with('status', 'Email dan kata sandi akun berhasil diperbarui.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Auth::user()->update($request->validate([
            'theme' => ['required', 'in:light,dark,system'],
            'font_scale' => ['required', 'in:normal,large,xlarge'],
        ]));

        return redirect()->route('dashboard', ['tab' => 'settings'])
            ->with('status', 'Pengaturan tampilan disimpan untuk akun Anda.');
    }

    /**
     * Manajemen pengguna oleh Super Admin: ubah peran, aktif/nonaktif, reset kata sandi.
     */
    public function updateAccount(Request $request, User $account): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isSuperAdmin(), 403);

        $data = $request->validate([
            'action' => ['required', 'in:promote,demote,activate,deactivate,reset_password'],
        ]);

        $back = redirect()->route('dashboard', ['tab' => 'users']);

        // Juga menjamin selalu tersisa minimal satu Super Admin aktif (pelaku sendiri)
        if ($account->is($user)) {
            return $back->withErrors(['account' => 'Anda tidak dapat mengubah peran atau status akun Anda sendiri. Gunakan menu Akun Saya untuk mengganti kata sandi.']);
        }

        switch ($data['action']) {
            case 'promote':
            case 'demote':
                // Hanya pegawai BPS (punya profil pembimbing) yang bisa naik/turun peran
                if (! $account->mentorProfile || $account->isIntern()) {
                    return $back->withErrors(['account' => 'Hanya akun pembimbing BPS yang dapat dijadikan Super Admin atau dikembalikan menjadi pembimbing.']);
                }
                if ($data['action'] === 'promote' && $account->mentorProfile->interns()->whereIn('status', ['PENDING', 'ACTIVE'])->exists()) {
                    return $back->withErrors(['account' => 'Pindahkan dulu peserta bimbingan aktif milik ' . $account->name . ' ke pembimbing lain sebelum menjadikannya Super Admin.']);
                }
                $account->update(['role' => $data['action'] === 'promote' ? 'SUPER_ADMIN' : 'MENTOR']);
                $message = $data['action'] === 'promote'
                    ? $account->name . ' sekarang menjadi Super Admin.'
                    : $account->name . ' dikembalikan menjadi Pembimbing.';
                break;

            case 'reset_password':
                $temporary = \Illuminate\Support\Str::password(12, symbols: false);
                $account->update(['password' => $temporary]);
                $message = 'Kata sandi sementara ' . $account->name . ': ' . $temporary . ' — catat sekarang, hanya ditampilkan sekali.';
                break;

            default:
                $account->update(['is_active' => $data['action'] === 'activate']);
                $message = 'Akun ' . $account->name . ($data['action'] === 'activate' ? ' diaktifkan kembali.' : ' dinonaktifkan dan tidak dapat masuk.');
        }

        return $back->with('status', $message);
    }

    public function updateInternMetadata(Request $request, InternProfile $intern): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(
            $user->isSuperAdmin() || $user->isMentor() || ($user->isIntern() && $user->internProfile?->id === $intern->id),
            403
        );

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:32'],
            'gender' => ['nullable', 'in:L,P'],
            'semester' => ['nullable', 'integer', 'min:1', 'max:14'],
            'address' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:2048'],
            'cv_file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ]);

        $updates = [
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'semester' => $data['semester'] ?? null,
            'address' => $data['address'] ?? null,
            'bio' => $data['bio'] ?? null,
        ];

        if ($request->hasFile('photo_file')) {
            $updates['photo_path'] = $this->storePhotoAsDataUri($request->file('photo_file'));
        }
        if ($request->hasFile('cv_file')) {
            $updates['cv_file_path'] = $request->file('cv_file')->store('private/pdfs', 'local');
        }

        $intern->update($updates);

        return redirect()->route('dashboard', ['tab' => $request->input('redirect_tab', 'interns')])
            ->with('status', 'Biodata & metadata peserta "' . $intern->user->name . '" berhasil diperbarui.');
    }

    private function storePhotoAsDataUri(\Illuminate\Http\UploadedFile $file): string
    {
        // shortcut: menyimpan foto<=2MB sebagai data URI agar bekerja instan tanpa symlink storage:link, pindah ke S3/public disk saat skala >1000 foto
        $mime = $file->getMimeType() ?: 'image/jpeg';
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($file->getRealPath()));
    }
}
