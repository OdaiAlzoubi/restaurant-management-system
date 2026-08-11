<?php

namespace App\Domains\Reporting\Models;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySalesSummary extends Model
{
    protected $fillable = [
        'restaurant_id',
        'branch_id',
        'summary_date',
        'order_count',
        'completed_order_count',
        'gross_revenue',
        'tax_collected',
        'service_charge_collected',
        'discount_given',
        'net_revenue',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    protected function casts(): array
    {
        return [
            'summary_date' => 'date',
            'order_count' => 'integer',
            'completed_order_count' => 'integer',
            'gross_revenue' => 'decimal:2',
            'tax_collected' => 'decimal:2',
            'service_charge_collected' => 'decimal:2',
            'discount_given' => 'decimal:2',
            'net_revenue' => 'decimal:2',
        ];
    }
}
