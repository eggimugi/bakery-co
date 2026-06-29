<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function view(User $user, User $target): bool
    {
        if ($user->hasRole(['super_admin', 'admin'])) {
            return true;
        }

        return $user->id === $target->id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['super_admin', 'admin']);
    }

    public function update(User $user, User $target): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->id === $target->id;
    }

    public function delete(User $user, User $target): bool
    {
        if ($user->hasRole('super_admin')) {
            return true;
        }

        return $user->id === $target->id;
    }

    public function updateRole(User $user, User $target): bool
    {
        return $user->hasRole('super_admin');
    }
}
