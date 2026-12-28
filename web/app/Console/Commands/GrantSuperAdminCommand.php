<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GovernanceAuditor;
use Illuminate\Console\Command;

class GrantSuperAdminCommand extends Command
{
    protected $signature = 'prisma:grant-superadmin
        {email : Email akun pegawai yang akan diangkat atau dibuat sebagai Super Admin}
        {--name= : Nama lengkap jika akun belum terdaftar}
        {--reason=Pemulihan darurat akses Super Admin via server CLI : Alasan audit tata kelola}';

    protected $description = 'Break-Glass CLI: Mengangkat atau membuat akun Pengelola Sistem (SUPER_ADMIN) secara langsung dari server.';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        $reason = (string) $this->option('reason');
        $existing = User::where('email', $email)->first();

        if ($existing) {
            if ($existing->isIntern()) {
                $this->error('Akun peserta magang tidak dapat diangkat menjadi Super Admin.');

                return self::FAILURE;
            }

            $oldRole = $existing->role;
            $existing->update([
                'role' => User::ROLE_SUPER_ADMIN,
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by' => null,
                'deactivation_reason' => null,
            ]);

            GovernanceAuditor::record(
                action: 'break_glass_superadmin',
                target: $existing,
                reason: $reason,
                metadata: ['mode' => 'promoted', 'from_role' => $oldRole, 'to_role' => User::ROLE_SUPER_ADMIN],
                actor: null,
            );

            $this->info("Berhasil: {$existing->name} ({$existing->email}) kini aktif sebagai SUPER_ADMIN.");

            return self::SUCCESS;
        }

        $name = trim((string) ($this->option('name') ?: ''));
        if ($name === '') {
            $this->error('Akun belum terdaftar. Sertakan opsi --name="Nama Lengkap" untuk membuat akun Super Admin baru.');

            return self::FAILURE;
        }

        $created = User::create([
            'name' => $name,
            'email' => $email,
            'password' => User::DEFAULT_PASSWORD,
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
            'is_mentor_active' => false,
            'must_change_password' => true,
        ]);

        GovernanceAuditor::record(
            action: 'break_glass_superadmin',
            target: $created,
            reason: $reason,
            metadata: ['mode' => 'created', 'to_role' => User::ROLE_SUPER_ADMIN],
            actor: null,
        );

        $this->info("Akun SUPER_ADMIN baru dibuat: {$created->name} ({$created->email}).");
        $this->warn('Sandi awal: '.User::DEFAULT_PASSWORD.' (wajib diganti saat login pertama).');

        return self::SUCCESS;
    }
}
