<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const DEFAULT_PASSWORD = 'BpsBanjar2026';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'sso_id',
        'is_active',
        'must_change_password',
        'photo_path',
        'phone',
        'theme',
        'font_scale',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'activities_read_before' => 'datetime',
        ];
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

    public function isSuperAdmin(): bool
    {
        return $this->role === 'SUPER_ADMIN';
    }

    public function isMentor(): bool
    {
        return $this->role === 'MENTOR';
    }

    public function isIntern(): bool
    {
        return $this->role === 'INTERN';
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

        if ($this->isMentor()) {
            return $this->mentorProfile !== null && $this->mentorProfile->profile_completed_at === null;
        }

        return false;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'SUPER_ADMIN' => 'Super Admin · Kepala BPS',
            'MENTOR' => 'Admin · Mentor Pembimbing',
            default => 'User · Peserta Magang',
        };
    }
}
