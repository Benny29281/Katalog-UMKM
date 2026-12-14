<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function product(string $slug): Product
    {
        return Product::withoutGlobalScopes()->where('slug', $slug)->firstOrFail();
    }

    public function test_catalog_page_only_shows_own_tenant_products(): void
    {
        $this->get('/toko/dapur-bunda')
            ->assertOk()
            ->assertSee('Dapur Bunda')
            ->assertSee('Brownies Fudgy')
            ->assertDontSee('Cuci Kering Setrika');
    }

    public function test_inactive_or_unknown_tenant_returns_404(): void
    {
        Tenant::where('slug', 'laundry-kilat')->update(['is_active' => false]);

        $this->get('/toko/laundry-kilat')->assertNotFound();
        $this->get('/toko/tidak-ada')->assertNotFound();
    }

    public function test_order_uses_server_prices_with_wholesale_and_decrements_stock(): void
    {
        $brownies = $this->product('brownies-fudgy');   // 45.000, grosir 40.000 min 10, stok 25
        $bolu = $this->product('bolu-pandan');          // 35.000, tanpa batas stok

        $response = $this->postJson('/toko/dapur-bunda/order', [
            'customer_name' => 'Andi',
            'customer_phone' => '081211112222',
            'customer_address' => 'Jl. Mawar 1',
            'items' => [
                ['product_id' => $brownies->id, 'quantity' => 10, 'price' => 1], // field 'price' harus diabaikan
                ['product_id' => $bolu->id, 'quantity' => 2],
            ],
        ]);

        $response->assertCreated()->assertJsonStructure(['code', 'total', 'whatsapp_url']);

        $expected = 10 * 40000 + 2 * 35000;
        $this->assertSame($expected, $response->json('total'));
        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $response->json('whatsapp_url'));

        $this->assertSame(15, $brownies->fresh()->stock);
        $this->assertNull($bolu->fresh()->stock);

        $order = Order::withoutGlobalScopes()->where('code', $response->json('code'))->first();
        $this->assertSame('pending', $order->status);
        $this->assertCount(2, $order->items);
    }

    public function test_cannot_order_product_from_another_tenant(): void
    {
        $laundry = $this->product('cuci-kering-setrika');

        $this->postJson('/toko/dapur-bunda/order', [
            'customer_name' => 'Andi',
            'customer_phone' => '081211112222',
            'items' => [['product_id' => $laundry->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('items');

        $this->assertSame(0, Order::withoutGlobalScopes()->count());
    }

    public function test_cannot_order_more_than_stock_or_sold_out(): void
    {
        $kastengel = $this->product('kastengel-keju'); // stok 3

        $this->postJson('/toko/dapur-bunda/order', [
            'customer_name' => 'Andi',
            'customer_phone' => '081211112222',
            'items' => [['product_id' => $kastengel->id, 'quantity' => 4]],
        ])->assertStatus(422)->assertJsonValidationErrors('items');

        $this->assertSame(3, $kastengel->fresh()->stock);
    }

    public function test_order_validation_rejects_invalid_phone(): void
    {
        $this->postJson('/toko/dapur-bunda/order', [
            'customer_name' => 'Andi',
            'customer_phone' => '12345',
            'items' => [['product_id' => $this->product('bolu-pandan')->id, 'quantity' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('customer_phone');
    }

    public function test_order_endpoint_is_rate_limited(): void
    {
        $payload = ['customer_name' => 'x', 'customer_phone' => 'bad', 'items' => []];

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/toko/dapur-bunda/order', $payload)->assertStatus(422);
        }

        $this->postJson('/toko/dapur-bunda/order', $payload)->assertStatus(429);
    }

    public function test_tenant_global_scope_isolates_data_for_logged_in_owner(): void
    {
        $owner = User::where('email', 'owner@laundrykilat.test')->first();
        $this->actingAs($owner);

        $this->assertSame(1, Product::count());
        $this->assertSame(['cuci-kering-setrika'], Product::pluck('slug')->all());

        // Data baru otomatis masuk ke tenant milik owner, walau tenant_id dipalsukan.
        $dapurBunda = Tenant::where('slug', 'dapur-bunda')->first();
        $p = Product::create(['tenant_id' => $dapurBunda->id, 'name' => 'Setrika', 'slug' => 'setrika', 'price' => 5000]);
        $this->assertSame($owner->tenant_id, $p->tenant_id);
    }
}
