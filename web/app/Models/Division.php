<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Division extends Model
{
    public const DEFAULT_SEEDS = [
        ['name' => 'Umum & Administrasi', 'description' => 'Administrasi perkantoran, kepegawaian, kearsipan, dan layanan umum', 'sort_order' => 1],
        ['name' => 'IPDS', 'description' => 'Integrasi Pengolahan dan Diseminasi Statistik / TI', 'sort_order' => 2],
        ['name' => 'Statistik Sosial', 'description' => 'Statistik kependudukan, kesejahteraan rakyat, dan ketahanan sosial', 'sort_order' => 3],
        ['name' => 'Statistik Produksi', 'description' => 'Statistik pertanian, industri, pertambangan, dan konstruksi', 'sort_order' => 4],
        ['name' => 'Statistik Distribusi', 'description' => 'Statistik harga, keuangan, perdagangan, dan jasa', 'sort_order' => 5],
        ['name' => 'Neraca Wilayah & Analisis', 'description' => 'Neraca produksi, konsumsi, dan analisis statistik wilayah', 'sort_order' => 6],
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function mentors(): HasMany
    {
        return $this->hasMany(MentorProfile::class, 'division_id');
    }

    public function activeMentors(): HasMany
    {
        return $this->hasMany(MentorProfile::class, 'division_id')
            ->whereHas('user', fn (Builder $q) => $q
                ->where('is_active', true)
                ->where(fn (Builder $rq) => $rq
                    ->where('role', User::ROLE_MENTOR)
                    ->orWhere(fn (Builder $dh) => $dh
                        ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])
                        ->where('is_mentor_active', true))));
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function canBeArchived(): bool
    {
        return ! $this->activeMentors()->exists();
    }

    public function canBeHardDeleted(): bool
    {
        return ! $this->mentors()->exists();
    }

    public static function uniqueSlugFor(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'divisi';
        $slug = $base;
        $n = 2;

        while (self::where('slug', $slug)->when($ignoreId, fn (Builder $q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$n;
            $n++;
        }

        return $slug;
    }

    public static function ensureDefaults(): void
    {
        if (self::query()->exists()) {
            return;
        }

        foreach (self::DEFAULT_SEEDS as $seed) {
            self::firstOrCreate(
                ['slug' => Str::slug($seed['name'])],
                [
                    'name' => $seed['name'],
                    'description' => $seed['description'],
                    'is_active' => true,
                    'sort_order' => $seed['sort_order'],
                ]
            );
        }
    }
}
