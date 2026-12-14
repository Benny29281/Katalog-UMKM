<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tenant = satu toko / UMKM yang berlangganan sistem.
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();          // dipakai di URL katalog: /toko/{slug}
            $table->string('whatsapp_number', 20);     // format 628xxxxxxxxxx
            $table->text('description')->nullable();
            $table->text('address')->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('logo')->nullable();
            $table->string('theme_color', 7)->default('#16a34a');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tambahkan relasi tenant & role ke tabel users (RBAC).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role', 20)->default('owner')->after('password'); // super_admin | owner | staff
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['role', 'is_active']);
        });
        Schema::dropIfExists('tenants');
    }
};
