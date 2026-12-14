<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Riwayat pesanan palsu 45 hari terakhir supaya dashboard terlihat "hidup" saat demo. */
class DemoOrderSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);

        $tenant = Tenant::where('slug', 'dapur-bunda')->firstOrFail();
        $products = Product::withoutGlobalScopes()->where('tenant_id', $tenant->id)->get();
        $names = ['Andi', 'Siti', 'Budi', 'Dewi', 'Rudi', 'Lina', 'Agus', 'Maya', 'Yusuf', 'Fitri', 'Hendra', 'Nina'];

        for ($i = 0; $i < 60; $i++) {
            $daysAgo = (int) floor(pow(mt_rand(0, 1000) / 1000, 1.4) * 45);
            $createdAt = Carbon::now()->subDays($daysAgo)->setTime(mt_rand(8, 20), mt_rand(0, 59));

            $status = match (true) {
                $daysAgo <= 1 && mt_rand(0, 1) === 1 => 'pending',
                $daysAgo <= 3 && mt_rand(0, 2) === 0 => 'processing',
                mt_rand(0, 14) === 0 => 'cancelled',
                default => 'completed',
            };

            $picked = $products->random(mt_rand(1, 3));
            $lines = [];
            $total = 0;

            foreach ($picked as $product) {
                $qty = mt_rand(0, 6) === 0 ? mt_rand(10, 15) : mt_rand(1, 3);
                $unit = $product->unitPriceFor($qty);
                $total += $unit * $qty;
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unit,
                    'quantity' => $qty,
                    'line_total' => $unit * $qty,
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ];
            }

            $order = new Order([
                'code' => Order::generateCode(),
                'customer_name' => $names[array_rand($names)],
                'customer_phone' => '0812' . mt_rand(10000000, 99999999),
                'customer_address' => 'Bandung',
                'total' => $total,
                'status' => $status,
            ]);
            $order->tenant_id = $tenant->id;
            $order->created_at = $createdAt;
            $order->updated_at = $createdAt;
            $order->save();

            $order->items()->createMany($lines);
        }
    }
}
