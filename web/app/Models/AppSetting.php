<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const DEFAULT_OFFICE_QUOTA = 20;

    public const DEFAULT_EVALUATION_OPEN_DAYS = 7;

    public const DEFAULT_EVALUATION_MIN_TAIL_DAYS = 14;

    public const DEFAULT_ENDING_SOON_DAYS = 7;

    public const DEFAULT_WORKDAY_START = '08:00';

    public const DEFAULT_WORKDAY_END = '16:00';

    public const DEFAULT_LOGBOOK_OPEN_TIME = '00:00';

    public const DEFAULT_LOGBOOK_CLOSE_TIME = '23:59';

    public const DEFAULT_LOGBOOK_GRACE_DAYS = 3;

    public const DEFAULT_OFFICE_NAME = 'Badan Pusat Statistik Kabupaten Banjar';

    public const DEFAULT_OFFICE_SUBTITLE = 'Sistem PRISMA — Rekapitulasi Logbook Harian Peserta Magang';

    public const DEFAULT_OFFICE_ADDRESS = '';

    public const DEFAULT_PDF_CITY = 'Martapura';

    public const DEFAULT_PDF_FOOTER_NOTE = 'Dokumen ini dicetak secara otomatis melalui PRISMA BPS Kabupaten Banjar';

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    private const CONTAINER_CACHE_KEY = 'prisma.app_settings_map';

    /**
     * Muat seluruh pasangan key-value sekali per request (di-cache di container Laravel, otomatis bersih antar request/test).
     *
     * @return array<string, string>
     */
    public static function allCached(): array
    {
        if (app()->bound(self::CONTAINER_CACHE_KEY)) {
            /** @var array<string, string> $cached */
            $cached = app(self::CONTAINER_CACHE_KEY);

            return $cached;
        }

        $map = static::query()->pluck('value', 'key')->map(fn ($v) => (string) $v)->all();
        app()->instance(self::CONTAINER_CACHE_KEY, $map);

        return $map;
    }

    public static function flushRequestCache(): void
    {
        app()->forgetInstance(self::CONTAINER_CACHE_KEY);
    }

    /**
     * @param  list<string>|null  $keys
     * @return array<string, string>
     */
    public static function getMap(?array $keys = null): array
    {
        $all = static::allCached();
        if ($keys === null) {
            return $all;
        }

        return array_intersect_key($all, array_flip($keys));
    }

    public static function getString(string $key, string $default = ''): string
    {
        $all = static::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function getInt(string $key, int $default, int $min = 1, int $max = 999): int
    {
        $all = static::allCached();
        if (! array_key_exists($key, $all) || $all[$key] === '') {
            return $default;
        }

        return max($min, min($max, (int) $all[$key]));
    }

    /**
     * @param  array<string, scalar|null>  $pairs
     */
    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $key => $value) {
            static::query()->updateOrCreate(
                ['key' => (string) $key],
                ['value' => (string) ($value ?? '')]
            );
        }

        static::flushRequestCache();
    }

    public static function officeQuota(): int
    {
        return static::getInt('office_quota', self::DEFAULT_OFFICE_QUOTA, 1, 500);
    }

    public static function setOfficeQuota(int $quota): void
    {
        static::setMany(['office_quota' => max(1, min(500, $quota))]);
    }

    public static function endingSoonDays(): int
    {
        return static::getInt('ending_soon_days', self::DEFAULT_ENDING_SOON_DAYS, 1, 60);
    }

    public static function workdayStart(): string
    {
        $val = static::getString('workday_start', self::DEFAULT_WORKDAY_START);

        return preg_match('/^\d{2}:\d{2}$/', $val) ? $val : self::DEFAULT_WORKDAY_START;
    }

    public static function workdayEnd(): string
    {
        $val = static::getString('workday_end', self::DEFAULT_WORKDAY_END);

        return preg_match('/^\d{2}:\d{2}$/', $val) ? $val : self::DEFAULT_WORKDAY_END;
    }

    public static function logbookOpenTime(): string
    {
        $val = static::getString('logbook_open_time', self::DEFAULT_LOGBOOK_OPEN_TIME);

        return preg_match('/^\d{2}:\d{2}$/', $val) ? $val : self::DEFAULT_LOGBOOK_OPEN_TIME;
    }

    public static function logbookCloseTime(): string
    {
        $val = static::getString('logbook_close_time', self::DEFAULT_LOGBOOK_CLOSE_TIME);

        return preg_match('/^\d{2}:\d{2}$/', $val) ? $val : self::DEFAULT_LOGBOOK_CLOSE_TIME;
    }

    public static function logbookGraceDays(): int
    {
        return static::getInt('logbook_grace_days', self::DEFAULT_LOGBOOK_GRACE_DAYS, 0, 30);
    }

    /**
     * Status jendela waktu pengisian & toleransi susulan logbook harian saat ini.
     *
     * @return array{open: string, close: string, grace_days: int, is_open: bool, current_time: string, is_all_day: bool}
     */
    public static function logbookSubmissionWindow(): array
    {
        $policies = static::internshipPolicies();
        $open = $policies['logbook_open_time'];
        $close = $policies['logbook_close_time'];
        $graceDays = $policies['logbook_grace_days'];
        $currentTime = now()->format('H:i');

        $isOpen = $currentTime >= $open && $currentTime <= $close;
        $isAllDay = $open <= '00:01' && $close >= '23:59';

        return [
            'open' => $open,
            'close' => $close,
            'grace_days' => $graceDays,
            'is_open' => $isOpen,
            'current_time' => $currentTime,
            'is_all_day' => $isAllDay,
        ];
    }

    /**
     * Seluruh kebijakan operasional magang & evaluasi dalam 1 query ringan.
     *
     * @return array{
     *     evaluation_open_days: int,
     *     evaluation_min_tail_days: int,
     *     ending_soon_days: int,
     *     workday_start: string,
     *     workday_end: string,
     *     logbook_open_time: string,
     *     logbook_close_time: string,
     *     logbook_grace_days: int
     * }
     */
    public static function internshipPolicies(): array
    {
        $map = static::getMap([
            'evaluation_open_days',
            'evaluation_min_tail_days',
            'ending_soon_days',
            'workday_start',
            'workday_end',
            'logbook_open_time',
            'logbook_close_time',
            'logbook_grace_days',
        ]);

        $start = $map['workday_start'] ?? self::DEFAULT_WORKDAY_START;
        $end = $map['workday_end'] ?? self::DEFAULT_WORKDAY_END;
        $openTime = $map['logbook_open_time'] ?? self::DEFAULT_LOGBOOK_OPEN_TIME;
        $closeTime = $map['logbook_close_time'] ?? self::DEFAULT_LOGBOOK_CLOSE_TIME;

        return [
            'evaluation_open_days' => max(1, min(30, (int) ($map['evaluation_open_days'] ?? self::DEFAULT_EVALUATION_OPEN_DAYS))),
            'evaluation_min_tail_days' => max(1, min(28, (int) ($map['evaluation_min_tail_days'] ?? self::DEFAULT_EVALUATION_MIN_TAIL_DAYS))),
            'ending_soon_days' => max(1, min(60, (int) ($map['ending_soon_days'] ?? self::DEFAULT_ENDING_SOON_DAYS))),
            'workday_start' => preg_match('/^\d{2}:\d{2}$/', $start) ? $start : self::DEFAULT_WORKDAY_START,
            'workday_end' => preg_match('/^\d{2}:\d{2}$/', $end) ? $end : self::DEFAULT_WORKDAY_END,
            'logbook_open_time' => preg_match('/^\d{2}:\d{2}$/', $openTime) ? $openTime : self::DEFAULT_LOGBOOK_OPEN_TIME,
            'logbook_close_time' => preg_match('/^\d{2}:\d{2}$/', $closeTime) ? $closeTime : self::DEFAULT_LOGBOOK_CLOSE_TIME,
            'logbook_grace_days' => max(0, min(30, (int) ($map['logbook_grace_days'] ?? self::DEFAULT_LOGBOOK_GRACE_DAYS))),
        ];
    }

    /**
     * Identitas kantor & konfigurasi kop/footer dokumen ekspor PDF dalam 1 query ringan.
     *
     * @return array{office_name: string, office_subtitle: string, office_address: string, pdf_city: string, pdf_footer_note: string}
     */
    public static function pdfIdentity(): array
    {
        $map = static::getMap([
            'office_name',
            'office_subtitle',
            'office_address',
            'pdf_city',
            'pdf_footer_note',
        ]);

        $officeName = trim((string) ($map['office_name'] ?? ''));
        $subtitle = trim((string) ($map['office_subtitle'] ?? ''));
        $address = trim((string) ($map['office_address'] ?? ''));
        $city = trim((string) ($map['pdf_city'] ?? ''));
        $footer = trim((string) ($map['pdf_footer_note'] ?? ''));

        return [
            'office_name' => $officeName !== '' ? $officeName : self::DEFAULT_OFFICE_NAME,
            'office_subtitle' => $subtitle !== '' ? $subtitle : self::DEFAULT_OFFICE_SUBTITLE,
            'office_address' => $address,
            'pdf_city' => $city !== '' ? $city : self::DEFAULT_PDF_CITY,
            'pdf_footer_note' => $footer !== '' ? $footer : self::DEFAULT_PDF_FOOTER_NOTE,
        ];
    }
}
