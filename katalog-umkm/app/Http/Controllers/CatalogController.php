<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Katalog publik per toko + pembuatan pesanan.
 *
 * Halaman ini tanpa login, jadi global scope tenant dimatikan dan
 * SEMUA query difilter eksplisit dengan tenant_id toko yang dibuka.
 */
class CatalogController extends Controller
{
    public function show(string $slug): View
    {
        $tenant = $this->findTenant($slug);

        $categories = Category::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->whereHas('products', fn ($q) => $q->withoutGlobalScopes()->where('is_active', true))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'category_id' => $p->category_id,
                'price' => $p->price,
                'wholesale_price' => $p->hasWholesale() ? $p->wholesale_price : null,
                'wholesale_min_qty' => $p->hasWholesale() ? $p->wholesale_min_qty : null,
                'stock' => $p->stock,
                'image' => $p->imageUrl(),
            ]);

        return view('catalog.show', compact('tenant', 'categories', 'products'));
    }

    public function order(Request $request, string $slug): JsonResponse
    {
        $tenant = $this->findTenant($slug);

        // Honeypot anti-spam: field tersembunyi ini harus kosong.
        if (filled($request->input('website'))) {
            abort(422);
        }

        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'customer_phone.regex' => 'Nomor HP tidak valid. Contoh: 081234567890',
            'items.required' => 'Keranjang masih kosong.',
        ]);

        $order = DB::transaction(function () use ($tenant, $data) {
            $quantities = collect($data['items'])->pluck('quantity', 'product_id');

            // Harga & stok SELALU diambil dari database, bukan dari browser.
            $products = Product::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->whereIn('id', $quantities->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($products->count() !== $quantities->count()) {
                throw ValidationException::withMessages([
                    'items' => 'Ada produk yang sudah tidak tersedia. Silakan muat ulang halaman.',
                ]);
            }

            $lines = [];
            $total = 0;

            foreach ($quantities as $productId => $qty) {
                $product = $products[$productId];

                if (! $product->isInStock($qty)) {
                    throw ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak cukup (tersisa {$product->stock}).",
                    ]);
                }

                $unitPrice = $product->unitPriceFor($qty);
                $lineTotal = $unitPrice * $qty;
                $total += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                ];

                if ($product->stock !== null) {
                    $product->decrement('stock', $qty);
                }
            }

            $order = new Order([
                'code' => Order::generateCode(),
                'customer_name' => strip_tags($data['customer_name']),
                'customer_phone' => $data['customer_phone'],
                'customer_address' => isset($data['customer_address']) ? strip_tags($data['customer_address']) : null,
                'notes' => isset($data['notes']) ? strip_tags($data['notes']) : null,
                'total' => $total,
                'status' => 'pending',
            ]);
            $order->tenant_id = $tenant->id;
            $order->save();

            $order->items()->createMany($lines);

            return $order;
        });

        $order->load('items', 'tenant');

        return response()->json([
            'code' => $order->code,
            'total' => $order->total,
            'whatsapp_url' => $order->whatsappUrl(),
        ], 201);
    }

    private function findTenant(string $slug): Tenant
    {
        return Tenant::where('slug', $slug)->where('is_active', true)->firstOrFail();
    }
}
