<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '30s';

    protected function getStats(): array
    {
        $user = auth()->user();

        $revenue = Order::whereIn('status', ['confirmed', 'processing', 'completed'])
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total');

        $stats = [
            Stat::make('Pesanan Hari Ini', Order::whereDate('created_at', today())->count())
                ->icon('heroicon-o-shopping-cart'),
            Stat::make('Menunggu Diproses', Order::where('status', 'pending')->count())
                ->color('warning')
                ->icon('heroicon-o-clock'),
            Stat::make('Omzet Bulan Ini', Order::rupiah((int) $revenue))
                ->description('Pesanan dikonfirmasi s.d. selesai')
                ->color('success')
                ->icon('heroicon-o-banknotes'),
            Stat::make('Produk Aktif', Product::where('is_active', true)->count())
                ->description(Product::whereNotNull('stock')->where('stock', '<=', 5)->count() . ' stok menipis')
                ->icon('heroicon-o-shopping-bag'),
        ];

        if ($user->tenant) {
            $stats[] = Stat::make('Link Katalog Anda', '/toko/' . $user->tenant->slug)
                ->description('Klik untuk membuka & bagikan ke pelanggan')
                ->icon('heroicon-o-link')
                ->url($user->tenant->catalogUrl(), shouldOpenInNewTab: true);
        }

        return $stats;
    }
}
