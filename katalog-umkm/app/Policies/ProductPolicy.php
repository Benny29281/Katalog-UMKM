<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

/** Produk: semua role boleh lihat & update (misal staff update stok); tambah/hapus hanya Owner. */
class ProductPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Product $product): bool
    {
        return $this->sameTenant($user, $product);
    }

    public function create(User $user): bool
    {
        return $this->isManager($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->sameTenant($user, $product);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->isManager($user) && $this->sameTenant($user, $product);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isManager($user);
    }
}
