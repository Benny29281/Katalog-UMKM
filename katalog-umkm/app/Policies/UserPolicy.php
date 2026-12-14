<?php

namespace App\Policies;

use App\Models\User;

/**
 * Super Admin: kelola semua user.
 * Owner: kelola akun Staff di tokonya sendiri.
 * Staff: tidak punya akses.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOwner();
    }

    public function view(User $user, User $model): bool
    {
        return $this->canManage($user, $model);
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOwner();
    }

    public function update(User $user, User $model): bool
    {
        return $this->canManage($user, $model);
    }

    public function delete(User $user, User $model): bool
    {
        return $user->id !== $model->id && $this->canManage($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOwner();
    }

    private function canManage(User $user, User $model): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isOwner()
            && $model->tenant_id === $user->tenant_id
            && ($model->isStaff() || $model->id === $user->id);
    }
}
