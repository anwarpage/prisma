<?php

namespace App\Http\Controllers;

use App\Models\EvaluationAspect;
use App\Models\InternProfile;
use App\Models\MentorFeedback;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EvaluationScheduleService;
use App\Services\GovernanceAuditor;
use App\Support\EvaluationScale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EvaluationController extends Controller
{
    public function storeAspect(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isOperationalManager() || $user->canMentor(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:160'],
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'scope' => ['nullable', Rule::in([
                EvaluationAspect::SCOPE_GLOBAL,
                EvaluationAspect::SCOPE_CURRICULUM,
                EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
            ])],
        ]);

        $name = preg_replace('/\s+/', ' ', trim($data['name']));
        $requestedScope = $data['scope'] ?? ($user->isOperationalManager() ? EvaluationAspect::SCOPE_GLOBAL : EvaluationAspect::SCOPE_CURRICULUM);

        if (in_array($requestedScope, [EvaluationAspect::SCOPE_GLOBAL, EvaluationAspect::SCOPE_MENTOR_FEEDBACK], true)) {
            abort_unless($user->isOperationalManager(), 403, 'Hanya Admin Administrasi atau Super Admin yang dapat mengelola metrik penilaian kantor.');

            $nextOrder = (int) ($this->aspectScopeQuery($requestedScope)->max('sort_order') ?? 0) + 1;
            $aspect = EvaluationAspect::create([
                'scope' => $requestedScope,
                'mentor_id' => null,
                'name' => $name,
                'sort_order' => $data['sort_order'] ?? $nextOrder,
                'is_active' => true,
            ]);

            GovernanceAuditor::record(
                action: 'evaluation_aspect_created',
                metadata: [
                    'aspect_id' => $aspect->id,
                    'scope' => $requestedScope,
                    'target_name' => $aspect->name,
                ]
            );

            return redirect()->route('dashboard', $this->aspectRedirectParams($aspect, $user))
                ->with('status', 'Aspek '.$this->officeScopeLabel($requestedScope).' "'.$name.'" berhasil ditambahkan.');
        }

        $mentorId = $user->canMentor() ? $user->mentorProfile?->id : null;
        abort_unless($mentorId !== null, 403);

        $curriculumRoute = $this->curriculumRedirectParams($user);
        $scopeQuery = $this->aspectScopeQuery(EvaluationAspect::SCOPE_CURRICULUM, $mentorId);
        if ((clone $scopeQuery)->active()->count() >= EvaluationAspect::MAX_MENTOR_CURRICULUM) {
            return redirect()->route('dashboard', $curriculumRoute)
                ->withErrors(['aspect' => 'Maksimal '.EvaluationAspect::MAX_MENTOR_CURRICULUM.' aspek capaian kurikulum aktif per pembimbing. Nonaktifkan atau hapus aspek lain terlebih dahulu.']);
        }

        EvaluationAspect::create([
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'mentor_id' => $mentorId,
            'name' => $name,
            'sort_order' => $data['sort_order'] ?? ((int) ($scopeQuery->max('sort_order') ?? 0) + 1),
            'is_active' => true,
        ]);

        return redirect()->route('dashboard', $curriculumRoute)
            ->with('status', 'Capaian kurikulum "'.$name.'" berhasil ditambahkan untuk peserta bimbingan Anda.');
    }

    public function updateAspect(Request $request, EvaluationAspect $aspect): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeAspect($user, $aspect);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:160'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $redirectParams = $this->aspectRedirectParams($aspect, $user);
        $updates = [];

        if (array_key_exists('name', $data)) {
            $updates['name'] = preg_replace('/\s+/', ' ', trim($data['name']));
        }
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $updates['sort_order'] = (int) $data['sort_order'];
        }
        if (array_key_exists('is_active', $data)) {
            $targetActive = (bool) $data['is_active'];

            if ($aspect->isOfficeManaged() && ! $targetActive && $aspect->is_active && ! $this->hasOtherActiveOfficeAspect($aspect)) {
                return redirect()->route('dashboard', $redirectParams)
                    ->withErrors(['aspect' => 'Minimal 1 aspek '.$this->officeScopeLabel($aspect->scope).' harus tetap aktif.']);
            }

            if ($aspect->scope === EvaluationAspect::SCOPE_CURRICULUM && $targetActive && ! $aspect->is_active) {
                $activeCount = $this->aspectScopeQuery(EvaluationAspect::SCOPE_CURRICULUM, $aspect->mentor_id)->active()->count();
                if ($activeCount >= EvaluationAspect::MAX_MENTOR_CURRICULUM) {
                    return redirect()->route('dashboard', $redirectParams)
                        ->withErrors(['aspect' => 'Maksimal '.EvaluationAspect::MAX_MENTOR_CURRICULUM.' aspek capaian kurikulum aktif per pembimbing.']);
                }
            }

            $updates['is_active'] = $targetActive;

            if ($targetActive && ! $aspect->is_active && ! array_key_exists('sort_order', $updates)) {
                $updates['sort_order'] = (int) $this->aspectScopeQuery($aspect->scope, $aspect->mentor_id)->active()->max('sort_order') + 1;
            }
        }

        if ($updates !== []) {
            $aspect->update($updates);
            if ($aspect->isOfficeManaged()) {
                GovernanceAuditor::record(
                    action: 'evaluation_aspect_updated',
                    metadata: [
                        'aspect_id' => $aspect->id,
                        'scope' => $aspect->scope,
                        'target_name' => $aspect->fresh()->name,
                        'updates' => $updates,
                    ]
                );
            }
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Aspek "'.$aspect->fresh()->name.'" berhasil diperbarui.');
    }

    public function destroyAspect(EvaluationAspect $aspect): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeAspect($user, $aspect);

        $redirectParams = $this->aspectRedirectParams($aspect, $user);

        if ($aspect->isOfficeManaged() && $aspect->is_active && ! $this->hasOtherActiveOfficeAspect($aspect)) {
            return redirect()->route('dashboard', $redirectParams)
                ->withErrors(['aspect' => 'Minimal 1 aspek '.$this->officeScopeLabel($aspect->scope).' harus tetap aktif.']);
        }

        $name = $aspect->name;
        $scope = $aspect->scope;
        $isOffice = $aspect->isOfficeManaged();
        $aspectId = $aspect->id;
        $aspect->delete();

        if ($isOffice) {
            GovernanceAuditor::record(
                action: 'evaluation_aspect_deleted',
                metadata: [
                    'aspect_id' => $aspectId,
                    'scope' => $scope,
                    'target_name' => $name,
                ]
            );
        }

        return redirect()->route('dashboard', $redirectParams)
            ->with('status', 'Aspek "'.$name.'" dihapus. Histori evaluasi sebelumnya tetap tersimpan utuh.');
    }

    public function reorderAspects(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isOperationalManager() || $user->canMentor(), 403);

        $data = $request->validate([
            'scope' => ['required', Rule::in([
                EvaluationAspect::SCOPE_GLOBAL,
                EvaluationAspect::SCOPE_CURRICULUM,
                EvaluationAspect::SCOPE_MENTOR_FEEDBACK,
            ])],
            'ordered_ids' => ['required', 'array', 'min:1'],
            'ordered_ids.*' => ['required', 'integer', 'distinct'],
        ]);

        $scope = (string) $data['scope'];
        $orderedIds = array_values(array_map('intval', $data['ordered_ids']));
        $isOffice = in_array($scope, [EvaluationAspect::SCOPE_GLOBAL, EvaluationAspect::SCOPE_MENTOR_FEEDBACK], true);

        if ($isOffice) {
            abort_unless($user->isOperationalManager(), 403, 'Hanya Admin Administrasi atau Super Admin yang dapat mengubah urutan metrik penilaian kantor.');
            $scopeQuery = $this->aspectScopeQuery($scope);
        } else {
            $mentorId = $user->canMentor() ? $user->mentorProfile?->id : null;
            abort_unless($mentorId !== null, 403, 'Anda hanya dapat mengubah urutan capaian kurikulum milik Anda sendiri.');
            $scopeQuery = $this->aspectScopeQuery($scope, $mentorId);
        }

        $existingIds = $scopeQuery->ordered()->pluck('id')->map(fn ($id) => (int) $id)->all();
        abort_unless(array_diff($orderedIds, $existingIds) === [], 422, 'Daftar aspek tidak sesuai cakupan.');

        $finalIds = array_values(array_merge($orderedIds, array_diff($existingIds, $orderedIds)));

        DB::transaction(function () use ($finalIds) {
            foreach ($finalIds as $index => $aspectId) {
                EvaluationAspect::whereKey($aspectId)->update(['sort_order' => $index + 1]);
            }
        });

        if ($isOffice) {
            GovernanceAuditor::record(
                action: 'evaluation_aspect_reordered',
                metadata: [
                    'scope' => $scope,
                    'target_name' => 'Aspek '.ucfirst($this->officeScopeLabel($scope)),
                    'ordered_ids' => $orderedIds,
                ]
            );
        }

        return response()->json([
            'ok' => true,
            'ordered_ids' => $orderedIds,
        ]);
    }

    public function storeMonthlyEvaluation(Request $request, InternProfile $intern, int $period): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless(
            $user->supervisesIntern($intern),
            403,
            'Anda hanya diizinkan menilai peserta bimbingan Anda sendiri.'
        );

        $periods = EvaluationScheduleService::periodsFor($intern);
        $slot = $periods->firstWhere('period_number', $period);
        abort_unless($slot !== null, 422, 'Periode evaluasi bulanan tidak valid untuk peserta ini.');
        abort_unless(
            $slot['can_submit'],
            422,
            'Evaluasi Bulan '.$period.' baru dapat diisi mulai '.$slot['opens_at']->locale('id')->translatedFormat('d F Y').'.'
        );
        abort_unless(
            ! ($intern->is_locked && $slot['evaluation'] !== null),
            403,
            'Penilaian yang sudah tersimpan untuk peserta alumni tidak dapat diubah kembali.'
        );

        EvaluationAspect::ensureDefaultGlobalAspects();
        $globalAspects = EvaluationAspect::global()->active()->ordered()->get();
        $curriculumAspects = EvaluationAspect::curriculumForMentor($user->mentorProfile->id)->active()->ordered()->get();
        $allAspects = $globalAspects->concat($curriculumAspects)->values();

        abort_unless($allAspects->isNotEmpty(), 422, 'Belum ada aspek penilaian aktif yang tersedia.');

        $rules = [
            'grades' => ['required', 'array'],
            'comment_text' => ['required', 'string', 'min:10', 'max:2000'],
        ];
        foreach ($allAspects as $aspect) {
            $rules['grades.'.$aspect->id] = ['required', Rule::in(EvaluationScale::GRADE_CODES)];
        }

        $data = $request->validate($rules, [
            'grades.*.required' => 'Semua aspek penilaian wajib dipilih.',
            'grades.*.in' => 'Pilihan predikat penilaian tidak valid.',
            'comment_text.min' => 'Komentar mentor minimal 10 karakter.',
        ]);

        $scoreRows = [];
        $sum = 0;
        foreach ($allAspects as $index => $aspect) {
            $grade = (string) $data['grades'][$aspect->id];
            $numeric = EvaluationScale::scoreOf($grade);
            $sum += $numeric;
            $scoreRows[] = [
                'aspect_id' => $aspect->id,
                'aspect_name_snapshot' => $aspect->name,
                'aspect_scope_snapshot' => $aspect->scope,
                'sort_order' => $aspect->sort_order ?: ($index + 1),
                'grade' => $grade,
                'numeric_score' => $numeric,
            ];
        }

        $avg = round($sum / count($scoreRows), 2);
        $summaryGrade = EvaluationScale::gradeFromAverage($avg);
        $summaryLabel = EvaluationScale::labelOf($summaryGrade);
        $isUpdate = $slot['evaluation'] !== null;

        DB::transaction(function () use ($intern, $user, $slot, $avg, $summaryGrade, $summaryLabel, $data, $scoreRows) {
            $evaluation = MonthlyEvaluation::updateOrCreate(
                [
                    'intern_id' => $intern->id,
                    'period_number' => $slot['period_number'],
                ],
                [
                    'mentor_id' => $user->mentorProfile->id,
                    'period_start' => $slot['period_start']->toDateString(),
                    'period_end' => $slot['period_end']->toDateString(),
                    'score_avg' => $avg,
                    'grade_summary' => $summaryGrade,
                    'comment_text' => trim($data['comment_text']),
                    'submitted_at' => now(),
                ]
            );

            $evaluation->scores()->delete();
            $evaluation->scores()->createMany($scoreRows);

            ActivityLogger::record(
                category: 'EVALUATION',
                action: 'monthly_evaluation_saved',
                title: $user->name.' menilai '.$slot['label'].' untuk '.($intern->user?->name ?? 'peserta').' ('.$summaryLabel.')',
                description: 'Predikat '.$summaryLabel,
                internId: $intern->id,
                mentorId: $user->mentorProfile->id,
                targetTab: 'reviews',
                targetUrl: route('dashboard.interns.show', ['intern' => $intern, 'section' => 'evaluations', 'period' => $slot['period_number']]),
            );
        });

        $message = ($isUpdate ? 'Evaluasi ' : 'Penilaian ').$slot['label'].' untuk '.$intern->user->name.' berhasil disimpan ('.$summaryLabel.').';

        if ($request->input('redirect_to') === 'queue') {
            $params = ['tab' => 'reviews', 'view' => 'queue'];
            if ($user->isDualHatMentor()) {
                $params['scope'] = 'mine';
            }

            return redirect()->route('dashboard', $params)->with('status', $message);
        }

        return redirect()->route('dashboard.interns.show', [
            'intern' => $intern,
            'section' => 'evaluations',
            'period' => $period,
        ])->with('status', $message);
    }

    public function storeMentorFeedback(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user->isIntern() && $user->internProfile, 403, 'Hanya peserta magang yang dapat mengirim umpan balik pembimbing.');

        $intern = $user->internProfile->load('mentorFeedback');
        $state = MentorFeedback::submissionStateFor($intern);

        if ($state['status'] === 'SUBMITTED') {
            return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'feedback'])
                ->withErrors(['feedback' => $state['reason']]);
        }

        abort_unless($state['can'], 422, $state['reason']);

        EvaluationAspect::ensureDefaultMentorFeedbackAspects();
        $feedbackAspects = EvaluationAspect::mentorFeedback()->active()->ordered()->get();
        abort_unless($feedbackAspects->isNotEmpty(), 422, 'Belum ada aspek evaluasi pembimbing yang aktif.');

        $rules = [
            'grades' => ['required', 'array'],
            'comment_text' => ['required', 'string', 'min:10', 'max:1500'],
        ];
        foreach ($feedbackAspects as $aspect) {
            $rules['grades.'.$aspect->id] = ['required', Rule::in(EvaluationScale::GRADE_CODES)];
        }

        $data = $request->validate($rules, [
            'grades.*.required' => 'Semua aspek penilaian pembimbing wajib dipilih.',
            'grades.*.in' => 'Pilihan predikat penilaian tidak valid.',
            'comment_text.min' => 'Komentar evaluasi minimal 10 karakter.',
        ]);

        $scores = [];
        $sum = 0;
        foreach ($feedbackAspects as $aspect) {
            $grade = (string) $data['grades'][$aspect->id];
            $numeric = EvaluationScale::scoreOf($grade);
            $sum += $numeric;
            $scores[] = [
                'aspect_id' => $aspect->id,
                'label' => $aspect->name,
                'grade' => $grade,
                'numeric_score' => $numeric,
            ];
        }

        $avg = round($sum / count($scores), 2);
        $summaryGrade = EvaluationScale::gradeFromAverage($avg);

        try {
            DB::transaction(function () use ($intern, $scores, $avg, $summaryGrade, $data, $user) {
                MentorFeedback::create([
                    'intern_id' => $intern->id,
                    'mentor_id' => $intern->mentor_id,
                    'scores' => $scores,
                    'score_avg' => $avg,
                    'grade_summary' => $summaryGrade,
                    'comment_text' => trim($data['comment_text']),
                    'submitted_at' => now(),
                ]);

                ActivityLogger::record(
                    category: 'EVALUATION',
                    action: 'mentor_feedback_submitted',
                    title: $user->name.' mengirim evaluasi akhir pembimbing',
                    internId: $intern->id,
                    mentorId: $intern->mentor_id,
                    targetTab: 'reviews',
                    targetUrl: route('dashboard', ['tab' => 'reviews', 'view' => 'feedbacks']),
                );
            });
        } catch (UniqueConstraintViolationException) {
            return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'feedback'])
                ->withErrors(['feedback' => 'Anda sudah mengirim evaluasi akhir untuk pembimbing Anda.']);
        }

        return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'feedback'])
            ->with('status', 'Evaluasi akhir pembimbing berhasil dikirim. Pembimbing baru dapat membacanya setelah masa magang Anda selesai.');
    }

    private function aspectScopeQuery(string $scope, ?int $mentorId = null): Builder
    {
        return $scope === EvaluationAspect::SCOPE_CURRICULUM
            ? EvaluationAspect::curriculumForMentor((int) $mentorId)
            : EvaluationAspect::where('scope', $scope)->whereNull('mentor_id');
    }

    private function hasOtherActiveOfficeAspect(EvaluationAspect $aspect): bool
    {
        return $this->aspectScopeQuery($aspect->scope)
            ->active()
            ->whereKeyNot($aspect->id)
            ->exists();
    }

    private function officeScopeLabel(string $scope): string
    {
        return $scope === EvaluationAspect::SCOPE_MENTOR_FEEDBACK ? 'evaluasi pembimbing' : 'penilaian peserta';
    }

    private function authorizeAspect(User $user, EvaluationAspect $aspect): void
    {
        if ($aspect->isOfficeManaged()) {
            abort_unless($user->isOperationalManager(), 403, 'Hanya Admin Administrasi atau Super Admin yang dapat mengelola metrik penilaian kantor.');

            return;
        }

        abort_unless(
            $user->canMentor() && $user->mentorProfile && $aspect->mentor_id === $user->mentorProfile->id,
            403,
            'Anda hanya dapat mengelola capaian kurikulum milik Anda sendiri.'
        );
    }

    /** @return array<string, string> */
    private function aspectRedirectParams(EvaluationAspect $aspect, User $user): array
    {
        if ($aspect->scope === EvaluationAspect::SCOPE_MENTOR_FEEDBACK) {
            return ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'mentor'];
        }

        if ($aspect->scope === EvaluationAspect::SCOPE_GLOBAL) {
            return ['tab' => 'reviews', 'view' => 'aspects', 'rubric' => 'intern'];
        }

        return $this->curriculumRedirectParams($user);
    }

    /** @return array<string, string> */
    private function curriculumRedirectParams(User $user): array
    {
        $params = ['tab' => 'reviews', 'view' => 'curriculum'];
        if ($user->isDualHatMentor()) {
            $params['scope'] = 'mine';
        }

        return $params;
    }
}
