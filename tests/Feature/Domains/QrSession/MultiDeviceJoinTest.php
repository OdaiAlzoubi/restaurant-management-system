<?php

use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\QrSession\Models\QrSessionToken;
use App\Domains\Restaurant\Models\DiningTable;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    RateLimiter::clear('qr-scan');
});

function rmsJoinScanCookie(DiningTable $table): string
{
    return test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();
}

it('joins two cookieless scans onto one session with two token rows and distinct cookies', function () {
    $table = DiningTable::orderBy('id')->first();

    $first = $this->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));
    $second = $this->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    $rawFirst = $first->getCookie(QrSession::SESSION_COOKIE)->getValue();
    $rawSecond = $second->getCookie(QrSession::SESSION_COOKIE)->getValue();

    $session = QrSession::query()->where('dining_table_id', $table->id)->firstOrFail();
    $hashes = [$rawFirst, $rawSecond];

    expect(QrSession::query()->count())->toBe(1)
        ->and($rawFirst)->not->toBe($rawSecond)
        ->and($session->status)->toBe(QrSessionStatus::Active)
        ->and($session->tokens()->count())->toBe(2)
        ->and($session->tokens->pluck('token_hash')->map(
            fn ($hash) => in_array($hash, array_map(fn ($raw) => hash('sha256', $raw), $hashes), true),
        )->every(fn ($matches) => $matches === true))->toBeTrue();
});

it('reuses the presented cookie session without minting an extra token row', function () {
    $table = DiningTable::orderBy('id')->first();

    $raw = rmsJoinScanCookie($table);

    $this->withCookie(QrSession::SESSION_COOKIE, $raw)
        ->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    expect(QrSession::query()->count())->toBe(1)
        ->and(QrSessionToken::query()->count())->toBe(1)
        ->and(QrSessionToken::first()->token_hash)->toBe(hash('sha256', $raw));
});
