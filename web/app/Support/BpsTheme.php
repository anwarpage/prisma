<?php

namespace App\Support;

final class BpsTheme
{
    public const BLUE = '#005596';
    public const NAVY = '#003366';
    public const SKY = '#0093DD';
    public const GREEN = '#6CBE45';
    public const ORANGE = '#F7941E';

    public const SLATE_50 = '#F8FAFC';
    public const SLATE_200 = '#E2E8F0';
    public const SLATE_600 = '#475569';
    public const SLATE_900 = '#0F172A';

    public const SUCCESS = '#16A34A';
    public const WARNING = '#D97706';
    public const DANGER = '#DC2626';

    public static function chartPalette(): array
    {
        return [
            self::BLUE,
            self::GREEN,
            self::ORANGE,
            self::SKY,
            self::NAVY,
        ];
    }
}
