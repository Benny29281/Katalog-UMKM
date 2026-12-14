<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Helper RBAC + cek kepemilikan tenant (pertahanan lapis kedua selain global scope).
 */
abstract class BasePolicy
{
    protected function sameTenant(User $user, Model $model): bool
    {
        return $user->isSuperAdmin() || $model->tenant_id === $user->tenant_id;
    }

    protected function isManager(User $user): bool
    {
        return $user->isSuperAdmin() || $user->isOwner();
    }
}
