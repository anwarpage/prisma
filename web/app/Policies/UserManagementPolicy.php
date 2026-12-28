<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

class UserManagementPolicy
{
    /** Apakah aktor boleh membuat akun dengan peran target tertentu. */
    public function createRole(User $actor, string $targetRole): Response
    {
        if (! in_array($targetRole, User::ALL_ROLES, true)) {
            return Response::deny('Peran pengguna tidak valid.');
        }

        if ($actor->isSuperAdmin()) {
            return Response::allow();
        }

        if ($actor->isAdmin() && in_array($targetRole, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
            return Response::allow();
        }

        return Response::deny('Anda tidak memiliki kewenangan untuk membuat akun dengan peran ini.');
    }

    /** Apakah aktor boleh mengelola (reset sandi, aktivasi, nonaktivasi, hapus) akun target. */
    public function manageTarget(User $actor, User $target): Response
    {
        if ($actor->is($target)) {
            return Response::deny('Anda tidak dapat mengubah peran, status, atau menghapus akun Anda sendiri.');
        }

        if ($actor->isSuperAdmin()) {
            return Response::allow();
        }

        if ($actor->isAdmin() && in_array($target->role, [User::ROLE_MENTOR, User::ROLE_INTERN], true)) {
            return Response::allow();
        }

        return Response::deny('Anda hanya berwenang mengelola akun Pembimbing dan Peserta Magang.');
    }

    /** Hanya SUPER_ADMIN yang boleh mengubah peran staf struktural/pembimbing. */
    public function changeRole(User $actor, User $target, string $newRole): Response
    {
        if (! $actor->isSuperAdmin()) {
            return Response::deny('Hanya Pengelola Sistem (Super Admin) yang dapat mengubah peran akun.');
        }

        if ($actor->is($target)) {
            return Response::deny('Anda tidak dapat mengubah peran akun Anda sendiri.');
        }

        if ($target->isIntern() || $newRole === User::ROLE_INTERN) {
            return Response::deny('Peran Peserta Magang tidak dapat diubah ke atau dari peran pegawai BPS.');
        }

        if (! in_array($newRole, User::STAFF_ROLES, true)) {
            return Response::deny('Peran tujuan tidak valid.');
        }

        if ($target->isSuperAdmin() && $newRole !== User::ROLE_SUPER_ADMIN && self::isLastActiveSuperAdmin($target)) {
            return Response::deny('Super Admin aktif terakhir tidak dapat diturunkan perannya. Angkat Super Admin pengganti terlebih dahulu.');
        }

        if ($newRole === User::ROLE_KEPALA_BPS && $target->mentorProfile && $target->mentorProfile->interns()->activeNow()->exists()) {
            return Response::deny('Pindahkan terlebih dahulu peserta bimbingan aktif milik '.$target->name.' sebelum mengangkatnya sebagai Kepala BPS.');
        }

        return Response::allow();
    }

    /** Aktivasi/nonaktivasi kapabilitas Dual-Hat Pembimbing untuk ADMIN / SUPER_ADMIN — khusus SUPER_ADMIN. */
    public function toggleMentor(User $actor, User $target): Response
    {
        if (! $actor->isSuperAdmin()) {
            return Response::deny('Hanya Pengelola Sistem (Super Admin) yang dapat mengubah status rangkap pembimbing.');
        }

        if (! in_array($target->role, [User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN], true)) {
            return Response::deny('Rangkap Pembimbing (Dual-Hat) hanya berlaku untuk akun Admin Administrasi atau Super Admin.');
        }

        if ($target->is_mentor_active && $target->mentorProfile && $target->mentorProfile->interns()->activeNow()->exists()) {
            return Response::deny('Pindahkan terlebih dahulu peserta bimbingan aktif milik '.$target->name.' sebelum menonaktifkan status pembimbingnya.');
        }

        return Response::allow();
    }

    public function deactivate(User $actor, User $target): Response
    {
        $base = $this->manageTarget($actor, $target);
        if ($base->denied()) {
            return $base;
        }

        if ($target->isSuperAdmin() && self::isLastActiveSuperAdmin($target)) {
            return Response::deny('Super Admin aktif terakhir tidak dapat dinonaktifkan. Daftarkan atau angkat Super Admin pengganti terlebih dahulu.');
        }

        if ($target->mentorProfile && $target->mentorProfile->interns()->activeNow()->exists()) {
            return Response::deny('Pindahkan terlebih dahulu seluruh peserta bimbingan aktif milik '.$target->name.' ke pembimbing lain sebelum menonaktifkan akun ini.');
        }

        return Response::allow();
    }

    public function hardDelete(User $actor, User $target): Response
    {
        $base = $this->manageTarget($actor, $target);
        if ($base->denied()) {
            return $base;
        }

        if ($reason = $target->hardDeleteBlockReason()) {
            return Response::deny($reason);
        }

        return Response::allow();
    }

    public static function isLastActiveSuperAdmin(User $user): bool
    {
        return User::where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->doesntExist();
    }
}
