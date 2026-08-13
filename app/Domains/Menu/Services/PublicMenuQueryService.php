<?php

namespace App\Domains\Menu\Services;

use App\Domains\Menu\Models\MenuCategory;
use App\Domains\Restaurant\Models\Branch;
use Illuminate\Database\Eloquent\Collection;

/**
 * Plan §8.3 / §24.2 — the single, reusable rendering-data source for the
 * public menu (Phase 3's own route AND Phase 4's future QR-session flow).
 *
 * A concrete class, deliberately NOT a repository (nothing will ever swap its
 * Eloquent implementation), and deliberately NOT a caching layer (plan §24.1).
 *
 * Query shape (N+1-safe, asserted by test): categories (active, ordered) →
 * items (active, ordered) → branch overrides filtered to ONE branch — 4
 * queries total regardless of menu size.
 */
class PublicMenuQueryService
{
    /**
     * @return Collection<int, MenuCategory> active categories ordered by sort_order,
     *                                       each with its active items (ordered) and that branch's override rows eager-loaded
     */
    public function forBranch(Branch $branch, string $locale): Collection
    {
        return MenuCategory::query()
            ->with([
                'items' => fn ($query) => $query
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->orderBy('id'),
                'items.branchOverrides' => fn ($query) => $query->where('branch_id', $branch->id),
            ])
            ->where('restaurant_id', $branch->restaurant_id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
    }
}
