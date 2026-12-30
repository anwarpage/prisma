<?php

namespace App\Models;

use App\Support\DashboardWidgetRegistry;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEFAULT_PASSWORD = 'BpsBanjar2026';

    public const ROLE_SUPER_ADMIN = 'SUPER_ADMIN';

    public const ROLE_KEPALA_BPS = 'KEPALA_BPS';

    public const ROLE_ADMIN = 'ADMIN';

    public const ROLE_MENTOR = 'MENTOR';

    public const ROLE_INTERN = 'INTERN';

    /** @var list<string> */
    public const ALL_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_KEPALA_BPS,
        self::ROLE_ADMIN,
        self::ROLE_MENTOR,
        self::ROLE_INTERN,
    ];

    /** @var list<string> */
    public const STAFF_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_KEPALA_BPS,
        self::ROLE_ADMIN,
        self::ROLE_MENTOR,
    ];

    /** @var list<string> */
    public const LEADERSHIP_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_KEPALA_BPS,
        self::ROLE_ADMIN,
    ];

    /** @var array<string, string> */
    public const ROLE_LABELS = [
        self::ROLE_SUPER_ADMIN => 'Pengelola Sistem (Admin TI)',
        self::ROLE_KEPALA_BPS => 'Kepala BPS (Pimpinan)',
        self::ROLE_ADMIN => 'Admin Administrasi',
        self::ROLE_MENTOR => 'Pembimbing BPS',
        self::ROLE_INTERN => 'Peserta Magang',
    ];

    /** @var list<string> */
    public const DEACTIVATION_REASONS = [
        'Mutasi / Pindah Satker',
        'Pergantian Jabatan / Sertijab',
        'Purna Tugas / Pensiun',
        'Peserta Mengundurkan Diri / Dibatalkan',
        'Lainnya',
    ];

    /** @var array<string, mixed> */
    public const DEFAULT_PREFERENCES = [
        'font_preset' => 'public-sans',
        'density' => 'comfortable',
        'reduced_motion' => false,
        'default_tab' => 'overview',
        'default_per_page' => 10,
        'default_view' => 'list',
        'sidebar_collapsed' => false,
        'activity_default_view' => 'auto',
        'activity_auto_read' => true,
        'widgets' => [],
    ];

    /** @var list<string> */
    public const FONT_SCALES = ['small', 'normal', 'large', 'xlarge'];

    /** @var array<string, array{label: string, stack: string, desc: string}> */
    public const FONT_PRESETS = [
        'public-sans' => [
            'label' => 'Standar PRISMA',
            'stack' => 'Public Sans + JetBrains Mono',
            'desc' => 'Tegas & resmi, selaras identitas BPS',
        ],
        'inter' => [
            'label' => 'Modern SaaS',
            'stack' => 'Inter + JetBrains Mono',
            'desc' => 'Tajam untuk tabel padat & layar tajam',
        ],
        'jakarta' => [
            'label' => 'Jakarta Modern',
            'stack' => 'Plus Jakarta Sans + JetBrains Mono',
            'desc' => 'Geometris hangat & nyaman dibaca lama',
        ],
        'system' => [
            'label' => 'Native Sistem',
            'stack' => 'Font OS Perangkat + JetBrains Mono',
            'desc' => 'Tanpa unduh font, super ringan & instan',
        ],
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'sso_id',
        'is_active',
        'is_mentor_active',
        'must_change_password',
        'photo_path',
        'phone',
        'theme',
        'font_scale',
        'preferences',
        'pending_email',
        'email_otp_hash',
        'email_otp_expires_at',
        'email_otp_attempts',
        'email_otp_sent_at',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'last_login_at',
        'deactivated_at',
        'deactivated_by',
        'deactivation_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email_otp_hash',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_mentor_active' => 'boolean',
            'must_change_password' => 'boolean',
            'activities_read_before' => 'datetime',
            'email_otp_expires_at' => 'datetime',
            'email_otp_attempts' => 'integer',
            'email_otp_sent_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function hasPendingTwoFactorSetup(): bool
    {
        return filled($this->two_factor_secret) && $this->two_factor_confirmed_at === null;
    }

    /**
     * Akhiri sesi perangkat lain (atau seluruh sesi jika $exceptSessionId null) dan opsional putar remember_token.
     */
    public function revokeSessions(?string $exceptSessionId = null, bool $rotateRememberToken = false, ?Request $request = null): int
    {
        $revoked = 0;

        if (config('session.driver') === 'database') {
            $revoked = DB::table('sessions')
                ->where('user_id', $this->id)
                ->when($exceptSessionId !== null, fn ($q) => $q->where('id', '!=', $exceptSessionId))
                ->delete();
        }

        if ($rotateRememberToken) {
            $guard = Auth::guard('web');
            $hadRecaller = $request !== null && $request->cookies->has($guard->getRecallerName());
            if ($hadRecaller) {
                $guard->login($this, true);
            } else {
                $this->setRememberToken(Str::random(60));
                $this->saveQuietly();
            }
        }

        return $revoked;
    }

    /**
     * Peta preferensi antarmuka & ruang kerja yang sudah digabung dengan nilai bawaan.
     *
     * @return array<string, mixed>
     */
    public function preferencesMap(): array
    {
        $stored = is_array($this->preferences) ? $this->preferences : [];
        $map = array_merge(self::DEFAULT_PREFERENCES, $stored);
        // Peta preferensi lama basis-12 ke tier desimal terdekat agar pengguna eksisting tetap mulus
        $map['default_per_page'] = match ((int) ($map['default_per_page'] ?? 10)) {
            12 => 10,
            24 => 20,
            48 => 50,
            default => (int) ($map['default_per_page'] ?? 10),
        };

        return $map;
    }

    public function preference(string $key, mixed $default = null): mixed
    {
        $map = $this->preferencesMap();

        return array_key_exists($key, $map) ? $map[$key] : $default;
    }

    /**
     * Peta visibilitas widget & grafik efektif (default peran + sparse override milik pengguna).
     *
     * @return array<string, bool>
     */
    public function widgetPreferences(): array
    {
        $stored = $this->preference('widgets', []);

        return DashboardWidgetRegistry::resolveForRole(
            $this->role,
            is_array($stored) ? $stored : []
        );
    }

    public function widgetEnabled(string $key): bool
    {
        return (bool) ($this->widgetPreferences()[$key] ?? false);
    }

    public function pageAnalyticsEnabled(string $page): bool
    {
        return DashboardWidgetRegistry::isPageAnalyticsActive($page, $this->widgetPreferences());
    }

    public function activeWidgetPreset(): string
    {
        return DashboardWidgetRegistry::detectPresetForRole($this->role, $this->widgetPreferences());
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }
        if (str_starts_with($this->photo_path, 'private/photos/')) {
            return route('dashboard.photos.show', ['type' => 'user', 'id' => $this->id]);
        }

        return str_starts_with($this->photo_path, 'http') || str_starts_with($this->photo_path, 'data:')
            ? $this->photo_path
            : asset($this->photo_path);
    }

    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    public function internProfile(): HasOne
    {
        return $this->hasOne(InternProfile::class);
    }

    public function deactivatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'deactivated_by');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isKepalaBps(): bool
    {
        return $this->role === self::ROLE_KEPALA_BPS;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isMentor(): bool
    {
        return $this->role === self::ROLE_MENTOR;
    }

    public function isIntern(): bool
    {
        return $this->role === self::ROLE_INTERN;
    }

    /** Pengelola operasional harian pemagangan (Admin Administrasi & fallback Super Admin). */
    public function isOperationalManager(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN], true);
    }

    /** Staf internal BPS (bukan peserta magang). */
    public function isStaff(): bool
    {
        return in_array($this->role, self::STAFF_ROLES, true);
    }

    /** Peran yang berhak melihat data seluruh kantor (tanpa Blind Review tersegel). */
    public function canViewAllOfficeData(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER_ADMIN, self::ROLE_KEPALA_BPS, self::ROLE_ADMIN], true);
    }

    /**
     * Kapabilitas Pembimbing (termasuk Dual-Hat untuk ADMIN & SUPER_ADMIN).
     * Kepala BPS & Peserta Magang tidak dapat merangkap sebagai pembimbing.
     */
    public function canMentor(): bool
    {
        if (! $this->is_active || $this->isIntern() || $this->isKepalaBps()) {
            return false;
        }

        if (! $this->mentorProfile) {
            return false;
        }

        return $this->isMentor() || (bool) $this->is_mentor_active;
    }

    /** Apakah akun ini adalah pegawai struktural/admin yang merangkap sebagai Pembimbing. */
    public function isDualHatMentor(): bool
    {
        return ! $this->isMentor() && $this->canMentor();
    }

    public function supervisesIntern(?InternProfile $intern): bool
    {
        return $intern !== null
            && $this->canMentor()
            && $this->mentorProfile !== null
            && (int) $intern->mentor_id === (int) $this->mentorProfile->id;
    }

    public function isLockedIntern(): bool
    {
        return $this->isIntern() && (bool) $this->internProfile?->is_locked;
    }

    public function needsOnboarding(): bool
    {
        if ($this->isIntern()) {
            return $this->internProfile !== null && $this->internProfile->submitted_at === null && ! $this->internProfile->is_locked;
        }

        // Hanya pembimbing murni yang terkunci di gerbang onboarding agar Dual-Hat / Break-Glass CLI tidak mengunci akses kantor.
        if ($this->isMentor()) {
            return $this->mentorProfile !== null && $this->mentorProfile->profile_completed_at === null;
        }

        return false;
    }

    /**
     * Menentukan apakah akun masih "kosong" (salah input / belum terpakai) sehingga aman untuk Hard Delete.
     * Mengembalikan alasan penolakan (string) jika tidak boleh dihapus permanen, atau null jika aman dihapus.
     */
    public function hardDeleteBlockReason(): ?string
    {
        if ($this->last_login_at !== null) {
            return 'Akun sudah pernah digunakan untuk masuk ke sistem. Gunakan Nonaktifkan Akun agar riwayat tetap terjaga.';
        }

        if ($this->isSuperAdmin() && self::where('role', self::ROLE_SUPER_ADMIN)->where('is_active', true)->whereKeyNot($this->id)->doesntExist()) {
            return 'Super Admin aktif terakhir tidak dapat dihapus.';
        }

        if ($this->mentorProfile) {
            $mentorId = $this->mentorProfile->id;
            if (InternProfile::where('mentor_id', $mentorId)->exists()) {
                return 'Pembimbing ini masih terhubung dengan peserta magang. Alihkan peserta lalu nonaktifkan akun.';
            }
            if (
                InternMentorHistory::where('mentor_id', $mentorId)->exists()
                || MonthlyEvaluation::where('mentor_id', $mentorId)->exists()
                || MentorFeedback::where('mentor_id', $mentorId)->exists()
                || EvaluationAspect::where('mentor_id', $mentorId)->exists()
            ) {
                return 'Pembimbing ini sudah memiliki riwayat pembimbingan atau evaluasi. Gunakan Nonaktifkan Akun.';
            }
        }

        if ($this->internProfile) {
            $internId = $this->internProfile->id;
            if (
                $this->internProfile->submitted_at !== null
                || DailyLogbook::where('intern_id', $internId)->exists()
                || InternProject::where('intern_id', $internId)->exists()
                || MonthlyEvaluation::where('intern_id', $internId)->exists()
                || MentorFeedback::where('intern_id', $internId)->exists()
                || InternMentorHistory::where('intern_id', $internId)->exists()
                || $this->internProfile->letters()->exists()
            ) {
                return 'Peserta ini sudah memiliki biodata atau riwayat magang. Gunakan Nonaktifkan Akun agar arsip tetap utuh.';
            }
        }

        if (
            DailyLogbook::where('reviewed_by', $this->id)->exists()
            || InternProject::where('reviewed_by', $this->id)->exists()
            || ActivityLog::where('actor_id', $this->id)->exists()
            || GovernanceAuditLog::where('actor_id', $this->id)->exists()
        ) {
            return 'Akun ini tercatat sebagai pelaku aktivitas pada sistem. Gunakan Nonaktifkan Akun.';
        }

        return null;
    }

    public function canBeHardDeleted(): bool
    {
        return $this->hardDeleteBlockReason() === null;
    }

    /**
     * Hitung batch ID akun yang aman dihapus permanen (menghindari N+1 pada daftar pengguna & mentor).
     *
     * @param  Collection<int, self>  $users
     * @return list<int>
     */
    public static function deletableIdsFor(Collection $users): array
    {
        $candidates = $users->filter(fn (self $u) => $u->last_login_at === null)->values();
        if ($candidates->isEmpty()) {
            return [];
        }

        $candidateIds = $candidates->pluck('id')->all();
        $blockedUserIds = [];

        // Last Super Admin Guard
        $activeSuperAdminCount = self::where('role', self::ROLE_SUPER_ADMIN)->where('is_active', true)->count();
        if ($activeSuperAdminCount <= 1) {
            foreach ($candidates as $u) {
                if ($u->isSuperAdmin() && $u->is_active) {
                    $blockedUserIds[$u->id] = true;
                }
            }
        }

        // Pelaku aktivitas / review
        foreach ([
            DailyLogbook::whereIn('reviewed_by', $candidateIds)->pluck('reviewed_by'),
            InternProject::whereIn('reviewed_by', $candidateIds)->pluck('reviewed_by'),
            ActivityLog::whereIn('actor_id', $candidateIds)->pluck('actor_id'),
            GovernanceAuditLog::whereIn('actor_id', $candidateIds)->pluck('actor_id'),
        ] as $ids) {
            foreach ($ids as $uid) {
                $blockedUserIds[(int) $uid] = true;
            }
        }

        // Relasi mentor
        $mentorByUser = $candidates
            ->filter(fn (self $u) => ! isset($blockedUserIds[$u->id]) && $u->mentorProfile !== null)
            ->mapWithKeys(fn (self $u) => [(int) $u->mentorProfile->id => (int) $u->id]);

        if ($mentorByUser->isNotEmpty()) {
            $mentorIds = $mentorByUser->keys()->all();
            foreach ([
                InternProfile::whereIn('mentor_id', $mentorIds)->pluck('mentor_id'),
                InternMentorHistory::whereIn('mentor_id', $mentorIds)->pluck('mentor_id'),
                MonthlyEvaluation::whereIn('mentor_id', $mentorIds)->pluck('mentor_id'),
                MentorFeedback::whereIn('mentor_id', $mentorIds)->pluck('mentor_id'),
                EvaluationAspect::whereIn('mentor_id', $mentorIds)->pluck('mentor_id'),
            ] as $ids) {
                foreach ($ids as $mid) {
                    if (isset($mentorByUser[(int) $mid])) {
                        $blockedUserIds[$mentorByUser[(int) $mid]] = true;
                    }
                }
            }
        }

        // Relasi intern
        $internByUser = $candidates
            ->filter(function (self $u) use (&$blockedUserIds) {
                if (isset($blockedUserIds[$u->id]) || $u->internProfile === null) {
                    return false;
                }
                if ($u->internProfile->submitted_at !== null) {
                    $blockedUserIds[$u->id] = true;

                    return false;
                }

                return true;
            })
            ->mapWithKeys(fn (self $u) => [(int) $u->internProfile->id => (int) $u->id]);

        if ($internByUser->isNotEmpty()) {
            $internIds = $internByUser->keys()->all();
            foreach ([
                DailyLogbook::whereIn('intern_id', $internIds)->pluck('intern_id'),
                InternProject::whereIn('intern_id', $internIds)->pluck('intern_id'),
                MonthlyEvaluation::whereIn('intern_id', $internIds)->pluck('intern_id'),
                MentorFeedback::whereIn('intern_id', $internIds)->pluck('intern_id'),
                InternMentorHistory::whereIn('intern_id', $internIds)->pluck('intern_id'),
                DB::table('intern_profile_internship_letter')->whereIn('intern_profile_id', $internIds)->pluck('intern_profile_id'),
            ] as $ids) {
                foreach ($ids as $iid) {
                    if (isset($internByUser[(int) $iid])) {
                        $blockedUserIds[$internByUser[(int) $iid]] = true;
                    }
                }
            }
        }

        return $candidates
            ->reject(fn (self $u) => isset($blockedUserIds[$u->id]))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function roleLabel(): string
    {
        $base = self::ROLE_LABELS[$this->role] ?? 'Peserta Magang';

        return $this->isDualHatMentor() ? $base.' · Pembimbing' : $base;
    }

    /** Label peran utama yang ringkas tanpa keterangan kurung untuk UI profil & popover. */
    public function displayRoleName(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Pengelola Sistem',
            self::ROLE_KEPALA_BPS => 'Kepala BPS',
            self::ROLE_ADMIN => 'Admin Administrasi',
            self::ROLE_MENTOR => 'Pembimbing',
            default => 'Peserta Magang',
        };
    }

    public function shortRoleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin (TI)',
            self::ROLE_KEPALA_BPS => 'Kepala BPS',
            self::ROLE_ADMIN => 'Admin Administrasi',
            self::ROLE_MENTOR => 'Pembimbing',
            default => 'Peserta Magang',
        };
    }
}
