<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/** Pesanan: masuk dari katalog publik; semua role boleh proses, hapus hanya Owner. */
class OrderPolicy extends BasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Order $order): bool
    {
        return $this->sameTenant($user, $order);
    }

    public function create(User $user): bool
    {
        return false; // pesanan dibuat oleh pelanggan lewat katalog
    }

    public function update(User $user, Order $order): bool
    {
        return $this->sameTenant($user, $order);
    }

    public function delete(User $user, Order $order): bool
    {
        return $this->isManager($user) && $this->sameTenant($user, $order);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isManager($user);
    }
}
