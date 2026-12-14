<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data demo. Jalankan: php artisan migrate:fresh --seed
     * GANTI semua password ini sebelum dipakai di production!
     */
    public function run(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'admin@katalog.test',
            'password' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $tenant = Tenant::create([
            'name' => 'Dapur Bunda',
            'slug' => 'dapur-bunda',
            'whatsapp_number' => '081234567890',
            'description' => 'Kue rumahan homemade tanpa pengawet. Terima pesanan untuk acara & hampers.',
            'address' => 'Jl. Melati No. 12, Bandung',
            'opening_hours' => 'Senin–Sabtu, 08.00–18.00',
            'theme_color' => '#db2777',
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Bu Rina (Owner)',
            'email' => 'owner@dapurbunda.test',
            'password' => 'password123',
            'role' => User::ROLE_OWNER,
        ]);

        User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Sari (Staff)',
            'email' => 'staff@dapurbunda.test',
            'password' => 'password123',
            'role' => User::ROLE_STAFF,
        ]);

        $catalog = [
            'Kue Basah' => [
                ['Brownies Fudgy', 45000, 40000, 10, 25, 'Brownies panggang lembut dengan cokelat premium.'],
                ['Bolu Pandan', 35000, null, null, null, 'Bolu pandan wangi, lembut, cocok untuk teman ngopi.'],
                ['Lapis Legit', 120000, 110000, 5, 8, 'Lapis legit 20x20 cm, butter wijsman.'],
            ],
            'Kue Kering' => [
                ['Nastar Premium', 85000, 75000, 12, 40, 'Nastar selai nanas homemade, toples 500 gr.'],
                ['Kastengel Keju', 90000, 80000, 12, 3, 'Kastengel keju edam, toples 500 gr.'],
                ['Putri Salju', 75000, null, null, 0, 'Lembut lumer di mulut, toples 500 gr.'],
            ],
            'Hampers' => [
                ['Hampers Lebaran Mini', 150000, 135000, 20, null, 'Isi 3 toples kue kering + kartu ucapan.'],
            ],
        ];

        $sort = 0;
        foreach ($catalog as $categoryName => $products) {
            $category = Category::create([
                'tenant_id' => $tenant->id,
                'name' => $categoryName,
                'slug' => \Illuminate\Support\Str::slug($categoryName),
                'sort_order' => $sort++,
            ]);

            foreach ($products as [$name, $price, $wholesale, $minQty, $stock, $desc]) {
                Product::create([
                    'tenant_id' => $tenant->id,
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => \Illuminate\Support\Str::slug($name),
                    'description' => $desc,
                    'price' => $price,
                    'wholesale_price' => $wholesale,
                    'wholesale_min_qty' => $minQty,
                    'stock' => $stock,
                ]);
            }
        }

        // Toko kedua untuk menguji isolasi data antar-tenant.
        $other = Tenant::create([
            'name' => 'Laundry Kilat',
            'slug' => 'laundry-kilat',
            'whatsapp_number' => '089876543210',
            'description' => 'Laundry kiloan & satuan, antar-jemput gratis.',
            'theme_color' => '#2563eb',
        ]);

        User::create([
            'tenant_id' => $other->id,
            'name' => 'Pak Budi (Owner)',
            'email' => 'owner@laundrykilat.test',
            'password' => 'password123',
            'role' => User::ROLE_OWNER,
        ]);

        Product::create([
            'tenant_id' => $other->id,
            'name' => 'Cuci Kering Setrika (per kg)',
            'slug' => 'cuci-kering-setrika',
            'price' => 7000,
            'wholesale_price' => 6000,
            'wholesale_min_qty' => 10,
        ]);

        // Riwayat pesanan demo (tidak dipakai saat automated test).
        if (! app()->runningUnitTests()) {
            $this->call(DemoOrderSeeder::class);
        }
    }
}
