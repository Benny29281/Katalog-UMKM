<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'tenant_id',
        'category_id',
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'wholesale_price',
        'wholesale_min_qty',
        'stock',
        'image',
        'is_active',
    ];

    protected $casts = [
        'price' => 'integer',
        'wholesale_price' => 'integer',
        'wholesale_min_qty' => 'integer',
        'stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function hasWholesale(): bool
    {
        return $this->wholesale_price !== null
            && $this->wholesale_min_qty !== null
            && $this->wholesale_min_qty > 1;
    }

    /** Harga satuan berdasarkan jumlah beli (tier grosir). */
    public function unitPriceFor(int $quantity): int
    {
        if ($this->hasWholesale() && $quantity >= $this->wholesale_min_qty) {
            return $this->wholesale_price;
        }

        return $this->price;
    }

    public function isInStock(int $quantity = 1): bool
    {
        return $this->stock === null || $this->stock >= $quantity;
    }

    public function imageUrl(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }
}
