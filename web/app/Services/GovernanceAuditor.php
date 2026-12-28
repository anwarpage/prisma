<?php

namespace App\Services;

use App\Models\GovernanceAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class GovernanceAuditor
{
    /**
     * Catat peristiwa tata kelola akun, peran, dan struktur divisi secara permanen.
     *
     * @param  array<string, mixed>|null  $metadata
     */
    public static function record(
        string $action,
        ?User $target = null,
        ?string $reason = null,
        ?array $metadata = null,
        ?User $actor = null,
    ): GovernanceAuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $request = app()->bound('request') ? request() : null;

        return GovernanceAuditLog::create([
            'actor_id' => $resolvedActor?->id,
            'actor_snapshot' => $resolvedActor ? [
                'id' => $resolvedActor->id,
                'name' => $resolvedActor->name,
                'email' => $resolvedActor->email,
                'role' => $resolvedActor->role,
            ] : ['name' => 'Sistem / Artisan CLI', 'role' => 'CLI'],
            'target_user_id' => $target?->id,
            'target_snapshot' => $target ? [
                'id' => $target->id,
                'name' => $target->name,
                'email' => $target->email,
                'role' => $target->role,
            ] : null,
            'action' => $action,
            'reason' => $reason !== null && trim($reason) !== '' ? trim($reason) : null,
            'metadata' => $metadata,
            'ip_address' => $request?->ip(),
            'created_at' => now(),
        ]);
    }
}
