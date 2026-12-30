<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GovernanceAuditLog extends Model
{
    public $timestamps = false;

    public const ACTION_LABELS = [
        'account_created' => 'Akun Dibuat',
        'role_changed' => 'Peran Diubah',
        'dual_hat_toggled' => 'Status Pembimbing Diubah',
        'account_deactivated' => 'Akun Dinonaktifkan',
        'account_reactivated' => 'Akun Diaktifkan Kembali',
        'account_deleted' => 'Akun Dihapus Permanen',
        'password_reset' => 'Sandi Direset',
        'division_created' => 'Divisi Dibuat',
        'division_updated' => 'Divisi Diperbarui',
        'division_archived' => 'Divisi Diarsipkan',
        'division_reactivated' => 'Divisi Diaktifkan Kembali',
        'division_deleted' => 'Divisi Dihapus Permanen',
        'mentor_division_updated' => 'Divisi Pembimbing Dipindahkan',
        'office_policy_updated' => 'Kebijakan Magang Diperbarui',
        'evaluation_aspect_created' => 'Aspek Evaluasi Ditambahkan',
        'evaluation_aspect_updated' => 'Aspek Evaluasi Diperbarui',
        'evaluation_aspect_reordered' => 'Urutan Aspek Evaluasi Diubah',
        'evaluation_aspect_deleted' => 'Aspek Evaluasi Dihapus',
        'pdf_identity_updated' => 'Identitas & Kop PDF Diperbarui',
        'institution_merged' => 'Institusi Digabungkan',
        'major_merged' => 'Program Studi Digabungkan',
        'password_changed' => 'Kata Sandi Diubah',
        'email_changed' => 'Email Akun Diverifikasi & Diubah',
        'two_factor_enabled' => 'Verifikasi 2 Langkah Diaktifkan',
        'two_factor_disabled' => 'Verifikasi 2 Langkah Dinonaktifkan',
        'break_glass_superadmin' => 'Akses Darurat CLI Super Admin',
    ];

    protected $fillable = [
        'actor_id',
        'actor_snapshot',
        'target_user_id',
        'target_snapshot',
        'action',
        'reason',
        'metadata',
        'ip_address',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'actor_snapshot' => 'array',
            'target_snapshot' => 'array',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    public function getActionToneAttribute(): string
    {
        return match ($this->action) {
            'account_deactivated', 'account_deleted', 'division_deleted', 'division_archived', 'evaluation_aspect_deleted' => 'ui-chip--danger',
            'role_changed', 'password_reset', 'break_glass_superadmin' => 'ui-chip--warn',
            'account_created', 'account_reactivated', 'division_created', 'division_reactivated', 'evaluation_aspect_created' => 'ui-chip--ok',
            default => 'ui-chip--sky',
        };
    }

    public function getActorNameAttribute(): string
    {
        return $this->actor?->name ?? ($this->actor_snapshot['name'] ?? 'Sistem CLI');
    }

    public function getTargetNameAttribute(): string
    {
        return $this->targetUser?->name ?? ($this->target_snapshot['name'] ?? ($this->metadata['target_name'] ?? $this->metadata['division_name'] ?? '—'));
    }
}
