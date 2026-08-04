<?php

namespace App\Domains\Restaurant\Http\Controllers;

use App\Domains\Restaurant\Http\Requests\UpdateRestaurantSettingsRequest;
use App\Domains\Restaurant\Models\Restaurant;
use App\Http\Controllers\Controller;
use App\Shared\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RestaurantSettingsController extends Controller
{
    public function __construct(private AuditLogService $auditLogService)
    {
    }

    public function index(): View
    {
        $this->authorize('manage-settings');

        $restaurant = $this->resolveRestaurant(request()->user());

        return view('admin.settings.index', [
            'restaurant' => $restaurant,
        ]);
    }

    public function update(UpdateRestaurantSettingsRequest $request): RedirectResponse
    {
        $restaurant = $this->resolveRestaurant($request->user());
        $validated = $request->validated();

        $old = $restaurant->only([
            'tax_rate',
            'service_charge_rate',
            'default_locale',
            'supported_locales',
            'currency_code',
        ]);

        $restaurant->update($validated);

        $this->auditLogService->record(
            'settings.updated',
            $restaurant,
            $old,
            $restaurant->only(array_keys($old)),
            $request->user(),
        );

        return redirect()
            ->route('admin.settings.index')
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