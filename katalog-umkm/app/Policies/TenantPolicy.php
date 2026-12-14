<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

/** Data toko (tenant) dikelola Super Admin. Owner mengubah tokonya lewat halaman "Pengaturan Toko". */
class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function view(User $user, Tenant $tenant): bool
    {
        return $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isSuperAdmin();
    }

    public function update(User $user, Tenant $tenant): bool
    {
        return $user->isSuperAdmin() || ($user->isOwner() && $user->tenant_id === $tenant->id);
    }

    public function delete(User $user, Tenant $tenant): bool
    {
        return $user->isSuperAdmin();
    }

    public function deleteAny(User $user): bool
    {
        return $user->isSuperAdmin();
    }
}
