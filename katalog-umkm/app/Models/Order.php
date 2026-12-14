<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Order extends Model
{
    use BelongsToTenant;

    public const STATUSES = [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'processing' => 'Diproses',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const STATUS_COLORS = [
        'pending' => 'warning',
        'confirmed' => 'info',
        'processing' => 'primary',
        'completed' => 'success',
        'cancelled' => 'danger',
    ];

    protected $fillable = [
        'tenant_id',
        'code',
        'customer_name',
        'customer_phone',
        'customer_address',
        'notes',
        'total',
        'status',
    ];

    protected $casts = [
        'total' => 'integer',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public static function generateCode(): string
    {
        do {
            $code = 'ORD-' . now()->format('ymd') . '-' . Str::upper(Str::random(5));
        } while (static::withoutGlobalScopes()->where('code', $code)->exists());

        return $code;
    }

    public static function rupiah(int $amount): string
    {
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    /** Pesan WhatsApp berisi ringkasan pesanan. */
    public function toWhatsappMessage(): string
    {
        $lines = [
            "Halo {$this->tenant->name}, saya mau pesan:",
            '',
            "*Kode Pesanan: {$this->code}*",
            '',
        ];

        foreach ($this->items as $i => $item) {
            $lines[] = ($i + 1) . ". {$item->product_name} x{$item->quantity} = " . self::rupiah($item->line_total);
        }

        $lines[] = '';
        $lines[] = '*Total: ' . self::rupiah($this->total) . '*';
        $lines[] = '';
        $lines[] = "Nama: {$this->customer_name}";
        $lines[] = "No. HP: {$this->customer_phone}";

        if ($this->customer_address) {
            $lines[] = "Alamat: {$this->customer_address}";
        }

        if ($this->notes) {
            $lines[] = "Catatan: {$this->notes}";
        }

        return implode("\n", $lines);
    }

    public function whatsappUrl(): string
    {
        return 'https://wa.me/' . $this->tenant->whatsapp_number . '?text=' . rawurlencode($this->toWhatsappMessage());
    }

    /** Link WA dari admin ke pelanggan (follow-up). */
    public function customerWhatsappUrl(): string
    {
        $text = "Halo {$this->customer_name}, terima kasih sudah memesan di {$this->tenant->name}. "
            . "Pesanan {$this->code} status: " . (self::STATUSES[$this->status] ?? $this->status) . '.';

        return 'https://wa.me/' . Tenant::normalizePhone($this->customer_phone) . '?text=' . rawurlencode($text);
    }
}
