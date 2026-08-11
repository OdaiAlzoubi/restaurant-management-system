<?php

namespace App\Domains\Orders\Models;

use App\Domains\Menu\Models\MenuItem;
use App\Domains\Orders\Enums\OrderItemStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'menu_item_id',
        'item_name_snapshot',
        'unit_price',
        'quantity',
        'addons_snapshot',
        'line_subtotal',
        'item_status',
        'notes',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function nameIn(string $locale): ?string
    {
        $snapshot = is_array($this->item_name_snapshot)
            ? $this->item_name_snapshot
            : json_decode((string) $this->item_name_snapshot, true);

        return $snapshot[$locale] ?? $snapshot['en'] ?? null;
    }

    protected function casts(): array
    {
        return [
            'item_name_snapshot' => 'array',
            'addons_snapshot' => 'array',
            'unit_price' => 'decimal:2',
            'line_subtotal' => 'decimal:2',
            'quantity' => 'integer',
            'item_status' => OrderItemStatus::class,
        ];
    }
}
