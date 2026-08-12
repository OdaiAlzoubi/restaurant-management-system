<?php

use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\Restaurant;

function rmsBranchWithRestaurant(?string $branchTimezone, ?string $restaurantTimezone): Branch
{
    $restaurant = new Restaurant(['timezone' => $restaurantTimezone]);

    $branch = new Branch(['timezone' => $branchTimezone]);
    $branch->setRelation('restaurant', $restaurant);

    return $branch;
}

it('uses the branch timezone when it is set', function () {
    expect(rmsBranchWithRestaurant('Asia/Riyadh', 'UTC')->effectiveTimezone())
        ->toBe('Asia/Riyadh');
});

it('inherits the restaurant timezone when the branch timezone is null', function () {
    expect(rmsBranchWithRestaurant(null, 'Asia/Dubai')->effectiveTimezone())
        ->toBe('Asia/Dubai');
});

it('defaults to UTC when both the branch and restaurant timezones are null', function () {
    expect(rmsBranchWithRestaurant(null, null)->effectiveTimezone())
        ->toBe('UTC');
});
