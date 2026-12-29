<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class InternProject extends Model
{
    public const CATEGORIES = [
        'APLIKASI_WEB' => 'Aplikasi Web / Mobile',
        'DASHBOARD_BI' => 'Dashboard & Visualisasi',
        'ANALISIS_DATA' => 'Analisis & Olah Data',
        'OTOMASI_SCRIPT' => 'Otomasi & Script',
        'DESAIN_INFOGRAFIS' => 'Desain & Infografis',
        'KAJIAN_LAPORAN' => 'Kajian & Publikasi',
        'LAINNYA' => 'Lainnya',
    ];

    public const CATEGORY_ICONS = [
        'APLIKASI_WEB' => 'globe',
        'DASHBOARD_BI' => 'bar-chart-3',
        'ANALISIS_DATA' => 'database',
        'OTOMASI_SCRIPT' => 'terminal',
        'DESAIN_INFOGRAFIS' => 'palette',
        'KAJIAN_LAPORAN' => 'book-open',
        'LAINNYA' => 'folder',
    ];

    /** @var list<string> */
    public const LINK_PRESETS = [
        'GitHub',
        'Demo YouTube',
        'User Guide Drive',
        'Live Demo',
        'Desain Figma',
        'Dokumentasi',
    ];

    /** @var list<string> */
    public const ROLE_PRESETS = [
        'Project Lead',
        'Fullstack',
        'Frontend',
        'Backend',
        'UI/UX Designer',
        'Data Analyst',
        'Dokumentasi / QA',
    ];

    protected $fillable = [
        'intern_id',
        'title',
        'category',
        'description',
        'tech_stack',
        'links',
        'repo_url',
        'demo_url',
        'document_path',
        'document_name',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tech_stack' => 'array',
            'links' => 'array',
        ];
    }

    /** Pembuat / koordinator utama proyek (dipertahankan untuk kompatibilitas & referensi cepat). */
    public function intern(): BelongsTo
    {
        return $this->belongsTo(InternProfile::class, 'intern_id');
    }

    /** Anggota proyek (1 orang untuk proyek individu, >1 untuk proyek tim) beserta peran masing-masing. */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(InternProfile::class, 'intern_project_members', 'project_id', 'intern_id')
            ->withPivot(['role_name', 'is_lead', 'sort_order'])
            ->withTimestamps()
            ->orderByDesc('intern_project_members.is_lead')
            ->orderBy('intern_project_members.sort_order')
            ->orderBy('intern_project_members.id');
    }

    /** Catatan diskusi & progres proyek (diurutkan terbaru di atas). */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class, 'project_id')
            ->orderByRaw('COALESCE(note_date, target_date, CAST(created_at AS DATE)) DESC')
            ->orderByDesc('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ProjectHistory::class, 'project_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /** Proyek di mana peserta ini menjadi pemilik atau anggota tim. */
    public function scopeForIntern(Builder $query, int $internId): Builder
    {
        return $query->where(function (Builder $q) use ($internId) {
            $q->where('intern_id', $internId)
                ->orWhereHas('members', fn (Builder $mq) => $mq->where('intern_profiles.id', $internId));
        });
    }

    /** Proyek di mana minimal satu anggota (atau pemilik) sedang/pernah dibimbing oleh mentor tertentu. */
    public function scopeForMentor(Builder $query, int $mentorId): Builder
    {
        return $query->where(function (Builder $q) use ($mentorId) {
            $q->whereHas('intern', fn (Builder $iq) => $iq->accessibleToMentor($mentorId))
                ->orWhereHas('members', fn (Builder $mq) => $mq->accessibleToMentor($mentorId));
        });
    }

    public function recordHistory(
        string $eventType,
        string $title,
        ?string $note = null,
        ?array $meta = null,
        ?User $actor = null
    ): ProjectHistory {
        return $this->histories()->create([
            'actor_id' => ($actor ?? Auth::user())?->id,
            'event_type' => $eventType,
            'title' => $title,
            'note' => $note,
            'meta' => $meta,
            'created_at' => now(),
        ]);
    }

    /**
     * Daftar anggota ter-normalisasi (selalu mengembalikan minimal 1 anggota dengan fallback pemilik lama).
     *
     * @return Collection<int, array{intern: InternProfile, role_name: ?string, is_lead: bool}>
     */
    public function resolvedMembers(): Collection
    {
        $members = $this->relationLoaded('members') ? $this->members : $this->members()->with(['user', 'institution', 'mentor.user', 'mentor.division'])->get();

        if ($members->isNotEmpty()) {
            return $members->map(fn (InternProfile $m) => [
                'intern' => $m,
                'role_name' => filled($m->pivot?->role_name) ? trim((string) $m->pivot->role_name) : null,
                'is_lead' => (bool) ($m->pivot?->is_lead ?? ((int) $m->id === (int) $this->intern_id)),
            ])->values();
        }

        $owner = $this->relationLoaded('intern') ? $this->intern : $this->intern()->with(['user', 'institution', 'mentor.user', 'mentor.division'])->first();

        return $owner
            ? collect([['intern' => $owner, 'role_name' => null, 'is_lead' => true]])
            : collect();
    }

    public function isTeam(): bool
    {
        return $this->resolvedMembers()->count() > 1;
    }

    /** Daftar pembimbing unik dari seluruh anggota proyek (mendukung tim lintas pembimbing). */
    public function relatedMentors(): Collection
    {
        return $this->resolvedMembers()
            ->map(fn (array $entry) => $entry['intern']->mentor)
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * Daftar tautan lampiran yang sudah dinormalisasi (mendukung kolom links JSON maupun fallback repo_url/demo_url lama).
     *
     * @return list<array{label: string, url: string, host: string, icon: string}>
     */
    public function resolvedLinks(): array
    {
        $raw = is_array($this->links) ? $this->links : [];

        if ($raw === []) {
            if (! empty($this->repo_url)) {
                $raw[] = ['label' => 'GitHub / Repositori', 'url' => $this->repo_url];
            }
            if (! empty($this->demo_url)) {
                $raw[] = ['label' => 'Demo / Presentasi', 'url' => $this->demo_url];
            }
        }

        $resolved = [];
        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $url = trim((string) ($item['url'] ?? ''));
            if ($url === '') {
                continue;
            }
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            $host = preg_replace('/^www\./', '', $host) ?: '';
            $label = trim((string) ($item['label'] ?? ''));
            if ($label === '') {
                $label = $host !== '' ? $host : 'Tautan Lampiran';
            }

            $resolved[] = [
                'label' => $label,
                'url' => $url,
                'host' => $host,
                'icon' => self::detectLinkIcon($host, $label),
            ];
        }

        return $resolved;
    }

    public static function detectLinkIcon(string $host, string $label = ''): string
    {
        $hay = strtolower($host.' '.$label);

        return match (true) {
            str_contains($hay, 'github') => 'brand-github',
            str_contains($hay, 'gitlab') || str_contains($hay, 'bitbucket') || str_contains($hay, 'repo') => 'code',
            str_contains($hay, 'youtube') || str_contains($hay, 'youtu.be') || str_contains($hay, 'vimeo') || str_contains($hay, 'video') => 'brand-youtube',
            str_contains($hay, 'figma') => 'brand-figma',
            str_contains($hay, 'drive.google') || str_contains($hay, 'drive') => 'brand-gdrive',
            str_contains($hay, 'docs.google') || str_contains($hay, 'notion') || str_contains($hay, 'guide') || str_contains($hay, 'manual') || str_contains($hay, 'dokumentasi') => 'file-text',
            default => 'globe',
        };
    }

    public function hasMemberIntern(int $internId): bool
    {
        if ((int) $this->intern_id === $internId) {
            return true;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $internId);
        }

        return $this->members()->where('intern_profiles.id', $internId)->exists();
    }

    public function isLeadIntern(int $internId): bool
    {
        if ((int) $this->intern_id === $internId) {
            return true;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains(fn (InternProfile $m) => (int) $m->id === $internId && (bool) ($m->pivot?->is_lead ?? false));
        }

        return $this->members()->where('intern_profiles.id', $internId)->wherePivot('is_lead', true)->exists();
    }

    public function canBeViewedBy(User $viewer): bool
    {
        if ($viewer->canViewAllOfficeData()) {
            return true;
        }

        if ($viewer->isIntern()) {
            return $viewer->internProfile !== null && $this->hasMemberIntern((int) $viewer->internProfile->id);
        }

        if ($viewer->canMentor() && $viewer->mentorProfile) {
            $mentorId = (int) $viewer->mentorProfile->id;
            foreach ($this->resolvedMembers() as $entry) {
                if ($entry['intern']->wasMentoredBy($mentorId)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Semua anggota tim aktif maupun Admin dapat mengedit detail proyek. */
    public function canBeEditedBy(User $viewer): bool
    {
        if ($viewer->isOperationalManager()) {
            return true;
        }

        $intern = $viewer->isIntern() ? $viewer->internProfile : null;

        return $intern !== null
            && $this->hasMemberIntern((int) $intern->id)
            && $intern->status === 'ACTIVE'
            && ! $intern->is_locked;
    }

    /** Hanya koordinator/pembuat proyek (selama aktif) atau Admin yang dapat menghapus proyek. */
    public function canBeDeletedBy(User $viewer): bool
    {
        if ($viewer->isOperationalManager()) {
            return true;
        }

        $intern = $viewer->isIntern() ? $viewer->internProfile : null;

        return $intern !== null
            && $this->isLeadIntern((int) $intern->id)
            && $intern->status === 'ACTIVE'
            && ! $intern->is_locked;
    }

    public static function initialsOf(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = collect($parts)->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('');

        return $letters !== '' ? $letters : 'P';
    }

    /** Anggota tim aktif, Admin, atau Pembimbing yang sedang membimbing salah satu anggota dapat menulis catatan diskusi. */
    public function canManageMilestonesBy(User $viewer): bool
    {
        if ($this->canBeEditedBy($viewer)) {
            return true;
        }

        if ($viewer->canMentor()) {
            foreach ($this->resolvedMembers() as $entry) {
                if ($viewer->supervisesIntern($entry['intern'])) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? self::CATEGORIES['LAINNYA'];
    }

    public function getCategoryIconAttribute(): string
    {
        return self::CATEGORY_ICONS[$this->category] ?? 'folder';
    }

    public function getDocumentDisplayNameAttribute(): string
    {
        return filled($this->document_name)
            ? (string) $this->document_name
            : 'User Guide / Lampiran PDF';
    }
}
