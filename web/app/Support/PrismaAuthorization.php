<?php

namespace App\Support;

use App\Models\User;
use App\Policies\UserManagementPolicy;
use Illuminate\Support\Facades\Gate;

final class PrismaAuthorization
{
    public static function register(): void
    {
        Gate::policy(User::class, UserManagementPolicy::class);

        Gate::define('users.manage-leadership', fn (User $user): bool => $user->isSuperAdmin());
        Gate::define('users.manage-operational', fn (User $user): bool => $user->isOperationalManager());
        Gate::define('divisions.manage', fn (User $user): bool => $user->isOperationalManager());
        Gate::define('settings.manage-policy', fn (User $user): bool => $user->isOperationalManager());
        Gate::define('interns.manage', fn (User $user): bool => $user->isOperationalManager());
        Gate::define('mentors.manage', fn (User $user): bool => $user->isOperationalManager());
    }
}
