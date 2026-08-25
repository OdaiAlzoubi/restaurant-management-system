<?php

namespace App\Domains\Restaurant\Models;

use App\Domains\Orders\Models\Order;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DiningTable extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'restaurant_id',
        'branch_id',
        'table_number',
        'seats_count',
        'status',
        'status_reason',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(QrSession::class)
            ->where('status', QrSessionStatus::Active)
            ->where('expires_at', '>', now());
    }

    public function getLabelAttribute(): string
    {
        return 'Table '.$this->table_number;
    }

    public function activeOrder(): ?Order
    {
        if (! Schema::hasTable('orders')) {
            return null;
        }

        return $this->orders()
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready', 'served'])
            ->withCount('items as items_count')
            ->latest('id')
            ->first();
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'available');
    }

    /**
     * True when the table currently has orders that are still in progress.
     * Guards against flipping a table back to "available" with food en route.
     */
    public function hasActiveOrders(): bool
    {
        if (! Schema::hasTable('orders')) {
            return false;
        }

        return DB::table('orders')
            ->where('dining_table_id', $this->id)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
            ->exists();
    }

    protected function casts(): array
    {
        return [
            'seats_count' => 'integer',
            'status' => 'string',
        ];
    }
}
