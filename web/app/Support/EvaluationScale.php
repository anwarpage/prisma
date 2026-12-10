<?php

namespace App\Support;

final class EvaluationScale
{
    public const GRADES = [
        'SB' => ['label' => 'Sangat Baik', 'score' => 4, 'tone' => 'ui-chip--green'],
        'B' => ['label' => 'Baik', 'score' => 3, 'tone' => 'ui-chip--sky'],
        'C' => ['label' => 'Cukup', 'score' => 2, 'tone' => 'ui-chip--orange'],
        'K' => ['label' => 'Kurang', 'score' => 1, 'tone' => 'ui-chip--danger'],
    ];

    public const GRADE_CODES = ['SB', 'B', 'C', 'K'];

    public static function scoreOf(string $grade): int
    {
        return self::GRADES[$grade]['score'] ?? 1;
    }

    public static function labelOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['label'] ?? $grade) : '–';
    }

    public static function toneOf(?string $grade): string
    {
        return $grade ? (self::GRADES[$grade]['tone'] ?? '') : '';
    }

    public static function gradeFromAverage(float $avg): string
    {
        return match (true) {
            $avg >= 3.50 => 'SB',
            $avg >= 2.50 => 'B',
            $avg >= 1.50 => 'C',
            default => 'K',
        };
    }

    public static function percentOf(?float $avg): int
    {
        if ($avg === null) {
            return 0;
        }

        return min(100, max(0, (int) round(($avg / 4) * 100)));
    }

    public static function barToneOf(?float $avg): string
    {
        if ($avg === null) {
            return '';
        }

        return match (true) {
            $avg >= 3.50 => 'db-bar--green',
            $avg < 2.50 => 'db-bar--orange',
            default => '',
        };
    }
}
