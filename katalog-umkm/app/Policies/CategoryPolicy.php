<?php

namespace App\Policies;

use App\Models\Category;
use App\Models\User;

/** Kategori: hanya Owner & Super Admin. */
class CategoryPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isManager($user);
    }

    public function view(User $user, Category $category): bool
    {
        return $this->isManager($user) && $this->sameTenant($user, $category);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Category $category): bool
    {
        return $this->isManager($user) && $this->sameTenant($user, $category);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->isManager($user) && $this->sameTenant($user, $category);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isManager($user);
    }
}
