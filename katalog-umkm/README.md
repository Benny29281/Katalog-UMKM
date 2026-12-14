# Katalog UMKM — Digital Catalog & Order Portal (Micro-SaaS)

Implementasi ide **"C. Digital Catalog & B2B Order Portal"** dari [blueprint_sistem_bisnis_it.md](../blueprint_sistem_bisnis_it.md),
mengikuti standar keamanan di [kebutuhan_infrastruktur_keamanan_sistem.md](../kebutuhan_infrastruktur_keamanan_sistem.md).

Satu sistem dipakai oleh **banyak toko UMKM** (multi-tenant). Setiap toko punya katalog online sendiri dan
pesanan pelanggan otomatis tercatat di database lalu diteruskan ke WhatsApp toko.

## Fitur

| Area | Fitur |
|---|---|
| **Katalog publik** `/toko/{slug}` | Daftar produk, filter kategori, pencarian, keranjang, harga grosir otomatis, cek stok, checkout → WhatsApp |
| **Panel Admin** `/admin` | Dashboard (omzet, pesanan, stok menipis), Produk, Kategori, Pesanan (ubah status, chat pelanggan), Pengguna, Pengaturan Toko |
| **Platform (Super Admin)** | Kelola toko/klien, aktif/nonaktifkan langganan |
| **Peran (RBAC)** | Super Admin · Owner Toko · Staff |

### Hak akses

| Menu | Super Admin | Owner | Staff |
|---|:-:|:-:|:-:|
| Dashboard, Pesanan | ✅ semua toko | ✅ tokonya | ✅ tokonya |
| Produk | ✅ | ✅ | ✏️ hanya stok & status aktif |
| Kategori | ✅ | ✅ | ❌ |
| Pengguna | ✅ semua | ✅ staff tokonya | ❌ |
| Pengaturan Toko | – | ✅ | ❌ |
| Toko (tenant) | ✅ | ❌ | ❌ |

## Tech Stack
- PHP 8.1 · **Laravel 10** · **Filament 3** (admin panel)
- **MySQL 8** (Laragon)
- Frontend katalog: Blade + CSS + vanilla JS (tanpa build step / npm)

> Upgrade ke PHP 8.2+ disarankan nanti agar bisa naik ke Laravel 11/12.

## Menjalankan (Laragon)

```powershell
cd "d:\project pribadi 2\katalog-umkm"
composer install          # jika folder vendor belum ada
copy .env.example .env    # jika .env belum ada, lalu: php artisan key:generate
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka:
- Panel admin: http://127.0.0.1:8000/admin
- Katalog demo: http://127.0.0.1:8000/toko/dapur-bunda

### Akun demo (password: `password123`)

| Peran | Email |
|---|---|
| Super Admin | admin@katalog.test |
| Owner Dapur Bunda | owner@dapurbunda.test |
| Staff Dapur Bunda | staff@dapurbunda.test |
| Owner Laundry Kilat | owner@laundrykilat.test |

> [!] Ganti semua password & nomor WhatsApp demo sebelum dipakai klien sungguhan.

## Menjalankan Test

```powershell
# butuh database kosong bernama katalog_umkm_test
php artisan test
```

Test mencakup: isolasi data antar-toko, harga dihitung ulang di server, harga grosir, validasi stok,
produk toko lain ditolak, rate limit, dan hak akses per peran.

## Keamanan yang Sudah Diterapkan (sesuai checklist)

| Checklist | Implementasi |
|---|---|
| Hashing password | bcrypt (cast `hashed` di model User) |
| Multi-tenant isolation (IDOR) | Trait `BelongsToTenant` (global scope + auto isi `tenant_id`) + Policy cek `tenant_id` |
| RBAC | Policy per model + `canAccessPanel()` (user/toko nonaktif ditolak) |
| Validasi input | Validasi Laravel di endpoint order + Filament form rules, honeypot anti-spam |
| Harga tidak bisa dimanipulasi | Harga, grosir, & stok selalu dibaca dari DB (`lockForUpdate` dalam transaksi) |
| Rate limiting | Order: 10/menit per IP · Login Filament: bawaan throttle |
| Secrets | `.env` sudah di `.gitignore` |
| Security headers | Middleware `SecurityHeaders` (X-Frame-Options, nosniff, Referrer-Policy, HSTS saat HTTPS) |

## Struktur Kode Penting

```
app/
  Models/Concerns/BelongsToTenant.php   # isolasi data per toko
  Models/{Tenant,User,Product,Category,Order,OrderItem}.php
  Policies/                             # RBAC
  Http/Controllers/CatalogController.php  # katalog publik + buat pesanan
  Http/Middleware/SecurityHeaders.php
  Filament/Resources/                   # menu admin
  Filament/Pages/StoreSettings.php      # pengaturan toko (owner)
  Filament/Widgets/                     # dashboard
resources/views/catalog/show.blade.php  # tampilan katalog pelanggan
database/seeders/DatabaseSeeder.php     # data demo
tests/Feature/                          # automated test
```

## Roadmap Berikutnya
1. **Langganan & pembayaran** — Midtrans/Xendit (QRIS) + verifikasi signature webhook.
2. **Notifikasi WA otomatis** ke owner saat ada pesanan (Fonnte/WAHA → nanti WhatsApp Cloud API).
3. **Fitur B2B** — tier harga per reseller, limit kredit, cetak surat jalan/invoice PDF.
4. **Produksi** — VPS + Docker + Caddy/Nginx, Cloudflare SSL, backup DB harian, Sentry, UptimeRobot.
5. Halaman **Syarat & Ketentuan** dan **Kebijakan Privasi**.
