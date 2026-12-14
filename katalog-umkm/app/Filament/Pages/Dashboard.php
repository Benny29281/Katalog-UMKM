<?php

namespace App\Filament\Pages;

use App\Filament\Resources\OrderResource;
use App\Filament\Resources\ProductResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Dashboard bergaya "soft UI" (kartu membulat, nuansa biru muda).
 * Semua query Product/Order otomatis terisolasi per toko lewat global scope tenant.
 */
class Dashboard extends BaseDashboard
{
    protected static string $view = 'filament.pages.dashboard';

    protected static ?string $title = 'Dashboard';

    /** Status pesanan yang dihitung sebagai omzet. */
    private const REVENUE_STATUSES = ['confirmed', 'processing', 'completed'];

    public string $tab = 'all';

    public string $search = '';

    public int $range = 7;

    public function getHeading(): string | Htmlable
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['all', 'active', 'inactive', 'low'], true) ? $tab : 'all';
    }

    public function setRange(int $range): void
    {
        $this->range = in_array($range, [7, 30], true) ? $range : 7;
    }

    // ---------------------------------------------------------------------
    // Data untuk view
    // ---------------------------------------------------------------------

    protected function getViewData(): array
    {
        $user = auth()->user();

        return [
            'user' => $user,
            'tenant' => $user->tenant,
            'greeting' => $this->greeting(),
            'stats' => $this->stats(),
            'tabs' => $this->tabCounts(),
            'products' => $this->productList(),
            'quickActions' => $this->quickActions(),
            'sales' => $this->salesPerformance(),
            'topCategories' => $this->topCategories(),
            'inventory' => $this->inventory(),
            'activities' => $this->recentActivity(),
            'canCreateProduct' => $user->can('create', Product::class),
            'createProductUrl' => ProductResource::getUrl('create'),
            'productsUrl' => ProductResource::getUrl('index'),
            'ordersUrl' => OrderResource::getUrl('index'),
        ];
    }

    private function greeting(): string
    {
        $hour = now()->hour;

        return match (true) {
            $hour < 11 => 'Selamat Pagi',
            $hour < 15 => 'Selamat Siang',
            $hour < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
    }

    private static function percentChange(float $current, float $previous): float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function revenueBetween(Carbon $from, Carbon $to): int
    {
        return (int) Order::whereIn('status', self::REVENUE_STATUSES)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }

    private function stats(): array
    {
        $thisMonth = [now()->startOfMonth(), now()->endOfMonth()];
        $lastMonth = [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()];

        $total = Product::count();
        $active = Product::where('is_active', true)->count();
        $newThisMonth = Product::whereBetween('created_at', $thisMonth)->count();

        $ordersNow = Order::whereBetween('created_at', $thisMonth)->count();
        $ordersPrev = Order::whereBetween('created_at', $lastMonth)->count();

        $revenueNow = $this->revenueBetween(...$thisMonth);
        $revenuePrev = $this->revenueBetween(...$lastMonth);

        return [
            [
                'label' => 'Total Produk',
                'value' => number_format($total, 0, ',', '.'),
                'icon' => 'heroicon-o-cube',
                'trend' => "+{$newThisMonth} bulan ini",
                'up' => true,
            ],
            [
                'label' => 'Produk Aktif',
                'value' => number_format($active, 0, ',', '.'),
                'icon' => 'heroicon-o-shopping-cart',
                'trend' => ($total ? round($active / $total * 100) : 0) . '% dari total',
                'up' => true,
            ],
            [
                'label' => 'Pesanan Bulan Ini',
                'value' => number_format($ordersNow, 0, ',', '.'),
                'icon' => 'heroicon-o-clipboard-document-list',
                'trend' => abs(self::percentChange($ordersNow, $ordersPrev)) . '% vs bln lalu',
                'up' => $ordersNow >= $ordersPrev,
            ],
            [
                'label' => 'Omzet Bulan Ini',
                'value' => self::shortRupiah($revenueNow),
                'icon' => 'heroicon-o-banknotes',
                'trend' => abs(self::percentChange($revenueNow, $revenuePrev)) . '% vs bln lalu',
                'up' => $revenueNow >= $revenuePrev,
            ],
        ];
    }

    public static function shortRupiah(int $amount): string
    {
        return match (true) {
            $amount >= 1_000_000_000 => 'Rp' . rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',') . ' M',
            $amount >= 1_000_000 => 'Rp' . rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',') . ' jt',
            default => Order::rupiah($amount),
        };
    }

    private function productQuery(): Builder
    {
        return Product::query()->with('category');
    }

    private function applyTab(Builder $query, string $tab): Builder
    {
        return match ($tab) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'low' => $query->whereNotNull('stock')->where('stock', '<=', 5),
            default => $query,
        };
    }

    private function tabCounts(): array
    {
        $labels = ['all' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Nonaktif', 'low' => 'Stok Menipis'];

        return collect($labels)->map(fn ($label, $key) => [
            'label' => $label,
            'count' => $this->applyTab(Product::query(), $key)->count(),
        ])->all();
    }

    private function productList(): Collection
    {
        $query = $this->applyTab($this->productQuery(), $this->tab);

        if (($term = trim($this->search)) !== '') {
            $query->where(fn (Builder $q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('sku', 'like', "%{$term}%"));
        }

        return $query->latest('updated_at')->limit(8)->get();
    }

    private function quickActions(): array
    {
        $user = auth()->user();
        $actions = [];

        if ($user->can('create', Product::class)) {
            $actions[] = ['title' => 'Tambah Produk', 'desc' => 'Buat produk baru di katalog', 'icon' => 'heroicon-s-sparkles', 'url' => ProductResource::getUrl('create'), 'color' => 'violet'];
        }

        $actions[] = ['title' => 'Proses Pesanan', 'desc' => 'Pesanan yang menunggu konfirmasi', 'icon' => 'heroicon-o-inbox-arrow-down', 'url' => OrderResource::getUrl('index', ['activeTab' => 'pending']), 'color' => 'blue'];
        $actions[] = ['title' => 'Kelola Stok', 'desc' => 'Perbarui stok & status produk', 'icon' => 'heroicon-o-archive-box', 'url' => ProductResource::getUrl('index'), 'color' => 'sky'];

        if ($user->tenant) {
            $actions[] = ['title' => 'Buka Katalog', 'desc' => 'Lihat toko seperti pelanggan', 'icon' => 'heroicon-o-arrow-top-right-on-square', 'url' => $user->tenant->catalogUrl(), 'color' => 'indigo', 'external' => true];
        }

        return $actions;
    }

    private function salesPerformance(): array
    {
        $days = $this->range;
        $start = now()->subDays($days - 1)->startOfDay();

        $daily = Order::whereIn('status', self::REVENUE_STATUSES)
            ->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as d, SUM(total) as t')
            ->groupBy('d')
            ->pluck('t', 'd');

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $start->copy()->addDays($i)->toDateString();
            $series[] = (int) ($daily[$date] ?? 0);
        }

        $total = array_sum($series);
        $previous = $this->revenueBetween(
            $start->copy()->subDays($days),
            $start->copy()->subSecond(),
        );

        return [
            'total' => $total,
            'change' => abs(self::percentChange($total, $previous)),
            'up' => $total >= $previous,
            'chart' => self::chartPaths($series, 300, 110),
        ];
    }

    /** Bangun path SVG garis + area dari deret angka. */
    private static function chartPaths(array $values, int $w, int $h): array
    {
        $n = count($values);
        $max = max(max($values), 1);
        $pad = 8;
        $points = [];

        foreach ($values as $i => $v) {
            $x = $n > 1 ? $i * ($w / ($n - 1)) : $w / 2;
            $y = $h - $pad - ($v / $max) * ($h - $pad * 2);
            $points[] = [round($x, 1), round($y, 1)];
        }

        $line = 'M' . implode(' L', array_map(fn ($p) => "{$p[0]},{$p[1]}", $points));
        $area = $line . " L{$w},{$h} L0,{$h} Z";

        return ['line' => $line, 'area' => $area, 'points' => $n <= 10 ? $points : [], 'w' => $w, 'h' => $h];
    }

    private function topCategories(): array
    {
        $user = auth()->user();

        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('orders.status', self::REVENUE_STATUSES)
            ->where('orders.created_at', '>=', now()->subDays(30))
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('orders.tenant_id', $user->tenant_id))
            ->groupBy('categories.id', 'categories.name')
            ->selectRaw("COALESCE(categories.name, 'Tanpa Kategori') as name, SUM(order_items.line_total) as total")
            ->orderByDesc('total')
            ->get();

        $sum = max((int) $rows->sum('total'), 1);
        $icons = ['heroicon-o-cake', 'heroicon-o-gift', 'heroicon-o-tag', 'heroicon-o-star'];

        return $rows->take(3)->values()->map(fn ($row, $i) => [
            'name' => $row->name,
            'pct' => (int) round($row->total / $sum * 100),
            'total' => (int) $row->total,
            'icon' => $icons[$i] ?? 'heroicon-o-tag',
        ])->all();
    }

    private function inventory(): array
    {
        $total = Product::count();
        $out = Product::where('stock', 0)->count();
        $low = Product::whereBetween('stock', [1, 5])->count();
        $in = $total - $out - $low;

        $segments = [
            ['label' => 'Stok Aman', 'count' => $in, 'color' => '#10b981'],
            ['label' => 'Stok Menipis', 'count' => $low, 'color' => '#f59e0b'],
            ['label' => 'Habis', 'count' => $out, 'color' => '#f43f5e'],
        ];

        // Donut: lingkaran r=15.915 => keliling 100, jadi dasharray = persen.
        $offset = 25;
        foreach ($segments as &$s) {
            $s['pct'] = $total ? round($s['count'] / $total * 100, 1) : 0;
            $s['dash'] = $s['pct'];
            $s['offset'] = $offset;
            $offset -= $s['pct'];
        }

        return ['total' => $total, 'segments' => $segments];
    }

    private function recentActivity(): Collection
    {
        $orders = Order::latest()->limit(5)->get()->map(fn (Order $o) => [
            'icon' => $o->status === 'cancelled' ? 'heroicon-o-x-circle' : 'heroicon-o-shopping-cart',
            'title' => $o->status === 'pending' ? 'Pesanan baru masuk' : 'Pesanan ' . strtolower(Order::STATUSES[$o->status] ?? $o->status),
            'desc' => "{$o->code} · " . Order::rupiah($o->total),
            'time' => $o->updated_at,
            'url' => OrderResource::getUrl('view', ['record' => $o]),
        ]);

        $products = Product::whereColumn('updated_at', '>', 'created_at')->latest('updated_at')->limit(3)->get()
            ->map(fn (Product $p) => [
                'icon' => $p->stock !== null && $p->stock <= 5 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-pencil-square',
                'title' => $p->stock !== null && $p->stock <= 5 ? 'Stok menipis' : 'Produk diperbarui',
                'desc' => $p->name . ($p->stock !== null ? " · stok {$p->stock}" : ''),
                'time' => $p->updated_at,
                'url' => ProductResource::getUrl('edit', ['record' => $p]),
            ]);

        return $orders->concat($products)->sortByDesc('time')->take(5)->values();
    }
}
