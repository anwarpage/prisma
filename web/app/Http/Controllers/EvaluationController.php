<?php

namespace App\Http\Controllers;

use App\Models\EvaluationAspect;
use App\Models\InternProfile;
use App\Models\MentorFeedback;
use App\Models\MonthlyEvaluation;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\EvaluationScheduleService;
use App\Support\EvaluationScale;
use Illuminate\Database\UniqueConstraintViolationException;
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
            'sort_order' => ['nullable', 'integer', 'min:1', 'max:99'],
            'scope' => ['nullable', Rule::in([EvaluationAspect::SCOPE_GLOBAL, EvaluationAspect::SCOPE_CURRICULUM])],
        ]);

        $name = preg_replace('/\s+/', ' ', trim($data['name']));
        $wantsCurriculum = ($data['scope'] ?? null) === EvaluationAspect::SCOPE_CURRICULUM || ! $user->isOperationalManager();

        if (! $wantsCurriculum && $user->isOperationalManager()) {
            $nextOrder = (int) (EvaluationAspect::global()->max('sort_order') ?? 0) + 1;
            EvaluationAspect::create([
                'scope' => EvaluationAspect::SCOPE_GLOBAL,
                'mentor_id' => null,
                'name' => $name,
                'sort_order' => $data['sort_order'] ?? $nextOrder,
                'is_active' => true,
            ]);

            return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'aspects'])
                ->with('status', 'Aspek penilaian standar "'.$name.'" berhasil ditambahkan.');
        }

        $mentorId = $user->canMentor() ? $user->mentorProfile?->id : null;
        abort_unless($mentorId !== null, 403);

        $activeCount = EvaluationAspect::curriculumForMentor($mentorId)->active()->count();
        if ($activeCount >= EvaluationAspect::MAX_MENTOR_CURRICULUM) {
            return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum'])
                ->withErrors(['aspect' => 'Maksimal '.EvaluationAspect::MAX_MENTOR_CURRICULUM.' aspek capaian kurikulum aktif per pembimbing. Nonaktifkan atau hapus aspek lain terlebih dahulu.']);
        }

        $nextOrder = (int) (EvaluationAspect::curriculumForMentor($mentorId)->max('sort_order') ?? 0) + 1;
        EvaluationAspect::create([
            'scope' => EvaluationAspect::SCOPE_CURRICULUM,
            'mentor_id' => $mentorId,
            'name' => $name,
            'sort_order' => $data['sort_order'] ?? $nextOrder,
            'is_active' => true,
        ]);

        return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => 'curriculum'])
            ->with('status', 'Capaian kurikulum "'.$name.'" berhasil ditambahkan untuk peserta bimbingan Anda.');
    }

    public function updateAspect(Request $request, EvaluationAspect $aspect): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeAspect($user, $aspect);

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:3', 'max:160'],
            'sort_order' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:99'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $viewParam = $aspect->scope === EvaluationAspect::SCOPE_GLOBAL ? 'aspects' : 'curriculum';
        $updates = [];

        if (array_key_exists('name', $data)) {
            $updates['name'] = preg_replace('/\s+/', ' ', trim($data['name']));
        }
        if (array_key_exists('sort_order', $data) && $data['sort_order'] !== null) {
            $updates['sort_order'] = (int) $data['sort_order'];
        }
        if (array_key_exists('is_active', $data)) {
            $targetActive = (bool) $data['is_active'];

            if ($aspect->scope === EvaluationAspect::SCOPE_GLOBAL && ! $targetActive && $aspect->is_active) {
                $otherActive = EvaluationAspect::global()->active()->whereKeyNot($aspect->id)->count();
                if ($otherActive < 1) {
                    return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => $viewParam])
                        ->withErrors(['aspect' => 'Minimal 1 aspek penilaian standar harus tetap aktif.']);
                }
            }

            if ($aspect->scope === EvaluationAspect::SCOPE_CURRICULUM && $targetActive && ! $aspect->is_active) {
                $activeCount = EvaluationAspect::curriculumForMentor((int) $aspect->mentor_id)->active()->count();
                if ($activeCount >= EvaluationAspect::MAX_MENTOR_CURRICULUM) {
                    return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => $viewParam])
                        ->withErrors(['aspect' => 'Maksimal '.EvaluationAspect::MAX_MENTOR_CURRICULUM.' aspek capaian kurikulum aktif per pembimbing.']);
                }
            }

            $updates['is_active'] = $targetActive;
        }

        if ($updates !== []) {
            $aspect->update($updates);
        }

        return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => $viewParam])
            ->with('status', 'Aspek "'.$aspect->fresh()->name.'" berhasil diperbarui.');
    }

    public function destroyAspect(EvaluationAspect $aspect): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();
        $this->authorizeAspect($user, $aspect);

        $viewParam = $aspect->scope === EvaluationAspect::SCOPE_GLOBAL ? 'aspects' : 'curriculum';

        if ($aspect->scope === EvaluationAspect::SCOPE_GLOBAL && $aspect->is_active) {
            $otherActive = EvaluationAspect::global()->active()->whereKeyNot($aspect->id)->count();
            if ($otherActive < 1) {
                return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => $viewParam])
                    ->withErrors(['aspect' => 'Minimal 1 aspek penilaian standar harus tetap aktif.']);
            }
        }

        $name = $aspect->name;
        $aspect->delete();

        return redirect()->route('dashboard', ['tab' => 'reviews', 'view' => $viewParam])
            ->with('status', 'Aspek "'.$name.'" dihapus. Histori evaluasi sebelumnya tetap tersimpan utuh.');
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
            'grades.*.in' => 'Skala penilaian harus SB, B, C, atau K.',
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
        $isUpdate = $slot['evaluation'] !== null;

        DB::transaction(function () use ($intern, $user, $slot, $avg, $summaryGrade, $data, $scoreRows) {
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
                title: $user->name.' menilai '.$slot['label'].' untuk '.($intern->user?->name ?? 'peserta').' ('.$summaryGrade.')',
                description: 'Rata-rata '.number_format($avg, 2).' / 4.00',
                internId: $intern->id,
                mentorId: $user->mentorProfile->id,
                targetTab: 'reviews',
                targetUrl: route('dashboard.interns.show', ['intern' => $intern, 'section' => 'evaluations', 'period' => $slot['period_number']]),
            );
        });

        $message = ($isUpdate ? 'Evaluasi ' : 'Penilaian ').$slot['label'].' untuk '.$intern->user->name.' berhasil disimpan ('.EvaluationScale::labelOf($summaryGrade).').';

        if ($request->input('redirect_to') === 'reviews') {
            return redirect()->route('dashboard', ['tab' => 'reviews'])->with('status', $message);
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
            return redirect()->route('dashboard', ['tab' => 'reviews'])
                ->withErrors(['feedback' => $state['reason']]);
        }

        abort_unless($state['can'], 422, $state['reason']);

        $rules = [
            'grades' => ['required', 'array'],
            'comment_text' => ['required', 'string', 'min:10', 'max:1500'],
        ];
        foreach (array_keys(MentorFeedback::ASPECTS) as $key) {
            $rules['grades.'.$key] = ['required', Rule::in(EvaluationScale::GRADE_CODES)];
        }

        $data = $request->validate($rules, [
            'grades.*.required' => 'Semua aspek penilaian pembimbing wajib dipilih.',
            'grades.*.in' => 'Skala penilaian harus SB, B, C, atau K.',
            'comment_text.min' => 'Komentar evaluasi minimal 10 karakter.',
        ]);

        $scores = [];
        $sum = 0;
        foreach (MentorFeedback::ASPECTS as $key => $label) {
            $grade = (string) $data['grades'][$key];
            $numeric = EvaluationScale::scoreOf($grade);
            $sum += $numeric;
            $scores[] = [
                'key' => $key,
                'label' => $label,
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
            return redirect()->route('dashboard', ['tab' => 'reviews'])
                ->withErrors(['feedback' => 'Anda sudah mengirim evaluasi akhir untuk pembimbing Anda.']);
        }

        return redirect()->route('dashboard', ['tab' => 'reviews'])
            ->with('status', 'Evaluasi akhir pembimbing berhasil dikirim. Pembimbing baru dapat membacanya setelah masa magang Anda selesai.');
    }

    private function authorizeAspect(User $user, EvaluationAspect $aspect): void
    {
        if ($aspect->scope === EvaluationAspect::SCOPE_GLOBAL) {
            abort_unless($user->isOperationalManager(), 403, 'Hanya Admin Administrasi atau Super Admin yang dapat mengelola aspek penilaian standar.');

            return;
        }

        abort_unless(
            $user->canMentor() && $user->mentorProfile && $aspect->mentor_id === $user->mentorProfile->id,
            403,
            'Anda hanya dapat mengelola capaian kurikulum milik Anda sendiri.'
        );
    }
}
