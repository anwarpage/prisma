<?php

namespace App\Support;

final class EvaluationScale
{
    public const MAX_SCORE = 5;

    /**
     * Skala 5 tingkat (1–5, konversi linear 1 tingkat = 20 poin pada indeks 0–100; 0 = belum dinilai).
     * Tampilan antarmuka memakai label kata-kata saja (verbal-only) agar intuitif & tidak membingungkan.
     */
    public const GRADES = [
        'SB' => ['label' => 'Sangat Baik', 'score' => 5, 'tone' => 'ui-chip--green', 'color' => '#55a630', 'guide' => 'Istimewa; proaktif, presisi tinggi, dan memberi dampak nyata bagi tim.'],
        'B' => ['label' => 'Baik', 'score' => 4, 'tone' => 'ui-chip--sky', 'color' => '#005596', 'guide' => 'Konsisten memenuhi hingga melampaui standar secara mandiri & andal.'],
        'C' => ['label' => 'Cukup', 'score' => 3, 'tone' => 'ui-chip--warn', 'color' => '#d97706', 'guide' => 'Memenuhi standar minimum tugas dengan bimbingan rutin.'],
        'K' => ['label' => 'Kurang', 'score' => 2, 'tone' => 'ui-chip--orange', 'color' => '#f37021', 'guide' => 'Belum konsisten memenuhi standar dasar; butuh arahan lebih intensif.'],
        'SK' => ['label' => 'Sangat Kurang', 'score' => 1, 'tone' => 'ui-chip--danger', 'color' => '#dc2626', 'guide' => 'Jauh di bawah standar; memerlukan perbaikan & pendampingan segera.'],
    ];

    public const GRADE_CODES = ['SB', 'B', 'C', 'K', 'SK'];

    /** Urutan progresif dari terendah ke tertinggi untuk tombol pilihan verbal di formulir. */
    public const INPUT_ORDER = ['SK', 'K', 'C', 'B', 'SB'];

    public static function scoreOf(string $grade): int
    {
        return self::GRADES[$grade]['score'] ?? 1;
    }

    public static function labelOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['label'] ?? $grade) : '–';
    }

    public static function guideOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['guide'] ?? '') : '';
    }

    public static function isLowGrade(?string $grade): bool
    {
        return in_array($grade, ['SK', 'K'], true);
    }

    /** @param iterable<int, ?string> $grades */
    public static function countLowGrades(iterable $grades): int
    {
        $count = 0;
        foreach ($grades as $grade) {
            if (self::isLowGrade($grade)) {
                $count++;
            }
        }

        return $count;
    }

    /** Jumlah aspek bernilai rendah yang tertutup oleh predikat ringkasan Cukup/Baik/Sangat Baik. */
    public static function attentionCount(iterable $grades, ?string $summaryGrade): int
    {
        return self::isLowGrade($summaryGrade) ? 0 : self::countLowGrades($grades);
    }

    public static function toneOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['tone'] ?? '') : '';
    }

    public static function colorOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['color'] ?? '#005596') : '#94a3b8';
    }

    public static function gradeFromAverage(float $avg): string
    {
        return match (true) {
            $avg >= 4.50 => 'SB',
            $avg >= 3.50 => 'B',
            $avg >= 2.50 => 'C',
            $avg >= 1.50 => 'K',
            default => 'SK',
        };
    }

    public static function labelFromAverage(?float $avg): string
    {
        return $avg === null ? '–' : self::labelOf(self::gradeFromAverage($avg));
    }

    public static function percentOf(?float $avg): int
    {
        if ($avg === null) {
            return 0;
        }

        return min(100, max(0, (int) round(($avg / self::MAX_SCORE) * 100)));
    }

    public static function barToneOf(?float $avg): string
    {
        if ($avg === null) {
            return '';
        }

        return match (true) {
            $avg >= 4.50 => 'db-bar--green',
            $avg < 2.50 => 'db-bar--orange',
            default => '',
        };
    }
}
