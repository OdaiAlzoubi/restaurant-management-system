<?php

namespace App\Domains\Menu\Models;

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class MenuItem extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    public array $translatable = ['name', 'description'];

    protected $fillable = [
        'restaurant_id',
        'menu_category_id',
        'name',
        'description',
        'price',
        'is_active',
        'is_available',
        'sort_order',
        'image_path',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function branchOverrides(): HasMany
    {
        return $this->hasMany(MenuItemBranch::class);
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'menu_item_branch')
            ->withPivot('price_override', 'is_available_override')
            ->withTimestamps();
    }

    /**
     * Plan §7.4 — effective price for the given branch, resolved exactly once here.
     */
    public function effectivePrice(?Branch $branch = null): string
    {
        if ($branch !== null) {
            $override = $this->overrideFor($branch);

            if ($override !== null && $override->price_override !== null) {
                return $override->price_override;
            }
        }

        return $this->price;
    }

    /**
     * Plan §7.4 — effective availability for the given branch, resolved exactly once here.
     */
    public function isAvailableFor(?Branch $branch = null): bool
    {
        if ($branch !== null) {
            $override = $this->overrideFor($branch);

            if ($override !== null && $override->is_available_override !== null) {
                return (bool) $override->is_available_override;
            }
        }

        return (bool) $this->is_available;
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_available', true);
    }

    private function overrideFor(Branch $branch): ?MenuItemBranch
    {
        $overrides = $this->relationLoaded('branchOverrides')
            ? $this->branchOverrides
            : $this->branchOverrides()->get();

        return $overrides->firstWhere('branch_id', $branch->id);
    }

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
