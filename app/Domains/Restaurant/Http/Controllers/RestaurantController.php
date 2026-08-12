<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Actions\UpdateRestaurantAction;
use App\Domains\Restaurant\Http\Requests\UpdateRestaurantRequest;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use App\Shared\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function __construct(
        private UpdateRestaurantAction $updateRestaurant,
        private AuditLogService $auditLogService,
    ) {}

    public function show(): View
    {
        $restaurant = $this->resolveRestaurant(auth()->user());

        $this->authorize('view', $restaurant);

        return view('admin.restaurant.show', ['restaurant' => $restaurant]);
    }

    public function update(UpdateRestaurantRequest $request): RedirectResponse
    {
        $restaurant = $this->resolveRestaurant($request->user());

        $this->authorize('update', $restaurant);

        $old = $restaurant->only([
            'tax_rate',
            'service_charge_rate',
            'default_locale',
            'supported_locales',
            'currency_code',
            'timezone',
            'is_active',
            'slug',
        ]);

        $this->updateRestaurant->update($request->validated(), $restaurant);

        $fresh = $restaurant->fresh();

        $this->auditLogService->record(
            'restaurant.updated',
            $fresh,
            $old,
            $fresh->only(array_keys($old)),
            $request->user(),
        );

        return redirect()
            ->route('admin.restaurant.show')
            ->with('status', __('Restaurant settings updated.'));
    }

    private function resolveRestaurant($user): Restaurant
    {
        $restaurantId = $user->restaurant_id;

        return Restaurant::query()
            ->when($restaurantId !== null, fn ($q) => $q->whereKey($restaurantId))
            ->orderBy('id')
            ->firstOrFail();
    }
}
