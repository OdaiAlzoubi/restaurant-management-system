<?php

use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Cookie;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    RateLimiter::clear('qr-scan');
});

it('redirects a valid scan to the customer menu with a raw token never echoed back', function () {
    $table = DiningTable::orderBy('id')->first();

    $response = $this->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    $raw = $response->getCookie(QrSession::SESSION_COOKIE)->getValue();

    expect(strlen($raw))->toBe(64)
        ->and(str_contains($response->getContent(), $raw))->toBeFalse()
        ->and(str_contains($response->getContent(), hash('sha256', $raw)))->toBeFalse()
        ->and(str_contains($response->headers->get('Location'), $raw))->toBeFalse()
        ->and(QrSession::query()->where('dining_table_id', $table->id)->count())->toBe(1);
});

it('sets the session cookie with the contract flags', function () {
    $table = DiningTable::orderBy('id')->first();

    $cookie = $this->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE);

    expect($cookie)->toBeInstanceOf(Cookie::class)
        ->and($cookie->getName())->toBe(QrSession::SESSION_COOKIE)
        ->and($cookie->isHttpOnly())->toBeTrue()
        ->and($cookie->getSameSite())->toBe('lax')
        ->and(abs(($cookie->getExpiresTime() ?? 0) - now()->getTimestamp() - 43200 * 60))->toBeLessThan(5);
});

it('returns 404 for an unknown table qr token', function () {
    $this->get(route('qr.scan', str_repeat('x', 48)))->assertNotFound();
});

it('returns 404 for an inactive table', function () {
    $table = DiningTable::orderBy('id')->first();
    $table->update(['status' => 'inactive']);

    $this->get(route('qr.scan', $table->qr_token))->assertNotFound();
});

it('returns 404 for a table whose branch is inactive', function () {
    $table = DiningTable::orderBy('id')->first();
    $table->branch->update(['is_active' => false]);

    $this->get(route('qr.scan', $table->qr_token))->assertNotFound();
});
