<?php

namespace App\Domains\Menu\Models;

use App\Domains\Restaurant\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sparse branch-override pivot row (plan §7.3).
 *
 * A row exists only for an (item, branch) pair that genuinely differs from the
 * restaurant-level default. `null` price/availability values mean "inherit".
 */
class MenuItemBranch extends Model
{
    protected $table = 'menu_item_branch';

    protected $fillable = [
        'menu_item_id',
        'branch_id',
        'price_override',
        'is_available_override',
    ];

    public function menuItem(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    protected function casts(): array
    {
        return [
            'price_override' => 'decimal:2',
            'is_available_override' => 'boolean',
        ];
    }
}
