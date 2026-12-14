<?php

namespace App\Models\Concerns;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Isolasi data multi-tenant (pencegahan IDOR).
 *
 * - Setiap query otomatis difilter berdasarkan tenant_id milik user yang login
 *   (kecuali Super Admin).
 * - Saat membuat data baru, tenant_id otomatis diisi dari user yang login.
 *
 * Untuk halaman publik (tanpa login), selalu filter tenant secara eksplisit.
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('tenant', function (Builder $query) {
            $user = auth()->user();

            if ($user && ! $user->isSuperAdmin()) {
                $query->where($query->getModel()->getTable() . '.tenant_id', $user->tenant_id);
            }
        });

        static::creating(function ($model) {
            $user = auth()->user();

            if ($user && ! $user->isSuperAdmin()) {
                // User toko tidak boleh menulis data ke tenant lain.
                $model->tenant_id = $user->tenant_id;
            }
        });
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
