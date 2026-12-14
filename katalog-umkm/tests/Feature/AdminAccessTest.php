<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_super_admin_can_open_all_pages(): void
    {
        $this->actingAs($this->user('admin@katalog.test'));

        foreach (['/admin', '/admin/tenants', '/admin/tenants/create', '/admin/users', '/admin/products', '/admin/products/create', '/admin/orders', '/admin/categories'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_owner_pages_and_restrictions(): void
    {
        $this->actingAs($this->user('owner@dapurbunda.test'));

        foreach (['/admin', '/admin/products', '/admin/products/create', '/admin/orders', '/admin/categories', '/admin/users', '/admin/pengaturan-toko'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/tenants')->assertForbidden();
    }

    public function test_staff_has_limited_access(): void
    {
        $this->actingAs($this->user('staff@dapurbunda.test'));

        $this->get('/admin')->assertOk();
        $this->get('/admin/products')->assertOk();
        $this->get('/admin/orders')->assertOk();

        $this->get('/admin/products/create')->assertForbidden();
        $this->get('/admin/categories')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/tenants')->assertForbidden();
        $this->get('/admin/pengaturan-toko')->assertForbidden();
    }

    public function test_owner_cannot_open_other_tenants_product(): void
    {
        $laundryProduct = Product::withoutGlobalScopes()->where('slug', 'cuci-kering-setrika')->first();

        $this->actingAs($this->user('owner@dapurbunda.test'));
        $this->get("/admin/products/{$laundryProduct->id}/edit")->assertNotFound();
    }

    public function test_owner_can_open_own_product_and_order_detail(): void
    {
        $product = Product::withoutGlobalScopes()->where('slug', 'bolu-pandan')->first();

        $code = $this->postJson('/toko/dapur-bunda/order', [
            'customer_name' => 'Andi',
            'customer_phone' => '081211112222',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->json('code');
        $order = \App\Models\Order::withoutGlobalScopes()->where('code', $code)->first();

        $this->actingAs($this->user('owner@dapurbunda.test'));
        $this->get("/admin/products/{$product->id}/edit")->assertOk()->assertSee('Bolu Pandan');
        $this->get("/admin/orders/{$order->id}")->assertOk()->assertSee($code)->assertSee('Andi');
    }

    public function test_users_of_inactive_tenant_cannot_access_panel(): void
    {
        Tenant::where('slug', 'dapur-bunda')->update(['is_active' => false]);

        $this->actingAs($this->user('owner@dapurbunda.test'));
        $this->get('/admin')->assertForbidden();
    }
}
