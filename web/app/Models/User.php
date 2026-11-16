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

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'sso_id',
        'is_active',
        'photo_path',
        'phone',
        'gender',
        'address',
        'bio',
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
        ];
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

    public function roleLabel(): string
    {
        return match ($this->role) {
            'SUPER_ADMIN' => 'Super Admin · Kepala BPS',
            'MENTOR' => 'Admin · Mentor Pembimbing',
            default => 'User · Peserta Magang',
        };
    }
}
