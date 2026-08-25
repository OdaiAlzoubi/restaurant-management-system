<?php

use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Http\Middleware\EnsureValidQrSession;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Database\Seeders\DemoRestaurantSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    RateLimiter::clear('qr-scan');
});

function rmsQrCookie(DiningTable $table): string
{
    $response = test()->get(route('qr.scan', $table->qr_token))->assertRedirect(route('customer.menu'));

    $value = $response->getCookie(QrSession::SESSION_COOKIE)->getValue();

    expect(strlen($value))->toBe(64);

    return $value;
}

function rmsGatedRequest(DiningTable $table, ?string $token = null): mixed
{
    $route = new Route('GET', '/gated-check/{table}', fn () => 'gated-ok');

    $request = Request::create('http://gated.test/gated-check/'.$table->getRouteKey(), 'GET');

    $route->bind($request);
    $request->setRouteResolver(fn () => $route);

    if (is_string($token)) {
        $request->cookies->set(QrSession::SESSION_COOKIE, $token);
    }

    return app(EnsureValidQrSession::class)->handle($request, fn (Request $r) => new Response('gated-ok'));
}

it('mints a session and issues a hashed-at-rest cookie on scan', function () {
    $table = DiningTable::first();

    $response = $this->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    $raw = $response->getCookie(QrSession::SESSION_COOKIE)->getValue();

    expect(strlen($raw))->toBe(64);

    $session = QrSession::where('dining_table_id', $table->id)->first();

    expect($session)->not->toBeNull()
        ->and($session->status)->toBe(QrSessionStatus::Active)
        ->and($session->tokens()->count())->toBe(1)
        ->and($session->tokens()->first()->token_hash)->toBe(hash('sha256', $raw))
        ->and($table->refresh()->status)->toBe('occupied');
});

it('reuses the existing session for the same client token', function () {
    $table = DiningTable::first();
    $raw = rmsQrCookie($table);

    $this->withCookie(QrSession::SESSION_COOKIE, $raw)
        ->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    expect(QrSession::where('dining_table_id', $table->id)->count())->toBe(1);
});

it('returns 404 for an unknown or inactive table token', function () {
    $this->get(route('qr.scan', str_repeat('x', 48)))->assertNotFound();

    $inactive = DiningTable::first();
    $inactive->update(['status' => 'inactive']);

    $this->get(route('qr.scan', $inactive->qr_token))->assertNotFound();
});

it('allows a valid session through the gated middleware', function () {
    $table = DiningTable::first();
    $raw = rmsQrCookie($table);

    expect(rmsGatedRequest($table, $raw)->getContent())->toBe('gated-ok');
});

it('rejects a session when no token cookie is present', function () {
    $table = DiningTable::first();

    $response = rmsGatedRequest($table);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired');
});

it('rejects a token minted for another table', function () {
    [$a, $b] = DiningTable::orderBy('id')->take(2)->get();

    $raw = rmsQrCookie($a);

    $response = rmsGatedRequest($b, $raw);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired');
});

it('rejects an expired session', function () {
    $table = DiningTable::first();
    $raw = rmsQrCookie($table);

    QrSession::first()->update(['expires_at' => now()->subMinute()]);

    $response = rmsGatedRequest($table, $raw);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired')
        ->and(QrSession::first()->status)->toBe(QrSessionStatus::Expired);
});

it('rejects a closed session', function () {
    $table = DiningTable::first();
    $raw = rmsQrCookie($table);

    app(CloseQrSessionAction::class)->close(QrSession::first());

    $response = rmsGatedRequest($table, $raw);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-closed')
        ->and(QrSession::first()->status)->toBe(QrSessionStatus::Closed);
});

it('removes the session cookie when re-scanning after closure mints a new session', function () {
    $table = DiningTable::first();
    $raw = rmsQrCookie($table);

    app(CloseQrSessionAction::class)->close(QrSession::first());

    $response = $this->withCookie(QrSession::SESSION_COOKIE, $raw)
        ->get(route('qr.scan', $table->qr_token))
        ->assertRedirect(route('customer.menu'));

    $newRaw = $response->getCookie(QrSession::SESSION_COOKIE)->getValue();

    expect($newRaw)->not->toBe($raw)
        ->and(QrSession::where('dining_table_id', $table->id)->count())->toBe(2);
});

it('rate limits rapid scans per ip', function () {
    $table = DiningTable::first();
    $failed = false;

    for ($i = 0; $i < 31; $i++) {
        $response = $this->get(route('qr.scan', $table->qr_token));

        if ($response->status() === 429) {
            $failed = true;
            break;
        }
    }

    expect($failed)->toBeTrue();
});
