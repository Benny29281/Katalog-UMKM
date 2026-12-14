<?php

namespace App\Filament\Support;

use App\Models\Order;
use Filament\Forms\Components\Select;
use Filament\Forms\Get;
use Illuminate\Validation\Rules\Unique;

class TenantFields
{
    public static function isSuperAdmin(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    /** Pilihan toko — hanya tampil untuk Super Admin. User toko otomatis memakai tokonya sendiri. */
    public static function tenantSelect(): Select
    {
        return Select::make('tenant_id')
            ->label('Toko')
            ->relationship('tenant', 'name')
            ->searchable()
            ->preload()
            ->required(fn () => static::isSuperAdmin())
            ->visible(fn () => static::isSuperAdmin())
            ->live();
    }

    /** Aturan unik per-toko (misal slug produk boleh sama di toko berbeda). */
    public static function uniquePerTenant(): \Closure
    {
        return function (Unique $rule, Get $get) {
            $tenantId = static::isSuperAdmin() ? $get('tenant_id') : auth()->user()->tenant_id;

            return $rule->where('tenant_id', $tenantId);
        };
    }

    public static function rupiah(?int $amount): string
    {
        return $amount === null ? '-' : Order::rupiah($amount);
    }
}
