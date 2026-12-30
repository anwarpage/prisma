<?php

use App\Models\EvaluationAspect;
use App\Support\EvaluationScale;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Pastikan metrik default evaluasi akhir pembimbing (Peserta -> Mentor) tersedia
        EvaluationAspect::ensureDefaultMentorFeedbackAspects();

        // 2. Migrasikan skor historis skala 1..4 (SB=4, B=3, C=2, K=1) ke skala 1..5 (SB=5, B=4, C=3, K=2, SK=1)
        $hasScale5 = DB::table('monthly_evaluation_scores')->where('numeric_score', 5)->exists();
        if (! $hasScale5 && DB::table('monthly_evaluation_scores')->exists()) {
            foreach (EvaluationScale::GRADES as $code => $meta) {
                DB::table('monthly_evaluation_scores')
                    ->where('grade', $code)
                    ->update(['numeric_score' => $meta['score']]);
            }

            $evalAvgs = DB::table('monthly_evaluation_scores')
                ->groupBy('monthly_evaluation_id')
                ->selectRaw('monthly_evaluation_id, ROUND(AVG(numeric_score), 2) as avg_score')
                ->get();

            foreach ($evalAvgs as $row) {
                $avg = (float) $row->avg_score;
                DB::table('monthly_evaluations')
                    ->where('id', $row->monthly_evaluation_id)
                    ->update([
                        'score_avg' => $avg,
                        'grade_summary' => EvaluationScale::gradeFromAverage($avg),
                    ]);
            }
        }

        // 3. Migrasikan JSONB skor mentor_feedbacks bila masih memakai skala 1..4
        foreach (DB::table('mentor_feedbacks')->get(['id', 'scores']) as $fb) {
            $scores = json_decode((string) $fb->scores, true);
            if (! is_array($scores) || $scores === []) {
                continue;
            }
            $changed = false;
            $sum = 0;
            foreach ($scores as &$item) {
                $grade = (string) ($item['grade'] ?? 'B');
                $newScore = EvaluationScale::scoreOf($grade);
                if ((int) ($item['numeric_score'] ?? 0) !== $newScore) {
                    $item['numeric_score'] = $newScore;
                    $changed = true;
                }
                $sum += $newScore;
            }
            unset($item);

            if ($changed) {
                $avg = round($sum / count($scores), 2);
                DB::table('mentor_feedbacks')
                    ->where('id', $fb->id)
                    ->update([
                        'scores' => json_encode($scores),
                        'score_avg' => $avg,
                        'grade_summary' => EvaluationScale::gradeFromAverage($avg),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Tidak menghapus aspek atau menurunkan histori skor secara destruktif
    }
};
