<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const DEFAULT_OFFICE_QUOTA = 20;

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public static function officeQuota(): int
    {
        $raw = static::query()->whereKey('office_quota')->value('value');

        return max(1, (int) ($raw ?? self::DEFAULT_OFFICE_QUOTA));
    }

    public static function setOfficeQuota(int $quota): void
    {
        static::query()->updateOrCreate(
            ['key' => 'office_quota'],
            ['value' => (string) max(1, $quota)]
        );
    }
}
