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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->seed(DemoRestaurantSeeder::class);
    RateLimiter::clear('qr-scan');
});

function rmsMenuScanCookie(DiningTable $table): string
{
    return test()->get(route('qr.scan', $table->qr_token))
        ->getCookie(QrSession::SESSION_COOKIE)
        ->getValue();
}

function rmsMenuGatedRequest(DiningTable $boundTable, ?string $token = null): mixed
{
    $route = new Route('GET', '/gated-menu/{table}', fn () => 'gated-ok');

    $request = Request::create('http://gated.test/gated-menu/'.$boundTable->getRouteKey(), 'GET');

    $route->bind($request);
    $request->setRouteResolver(fn () => $route);

    if (is_string($token)) {
        $request->cookies->set(QrSession::SESSION_COOKIE, $token);
    }

    return app(EnsureValidQrSession::class)
        ->handle($request, fn (Request $r) => new Response('gated-ok'));
}

it('renders the session-expired page when no cookie is presented', function () {
    $response = $this->get(route('customer.menu'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired')
        ->and($response->getContent())->toContain(__('customer.expired.heading'));
});

it('renders the session-expired page and lazily flips a stale session', function () {
    $table = DiningTable::orderBy('id')->first();
    $raw = rmsMenuScanCookie($table);

    QrSession::first()->update(['expires_at' => now()->subMinute()]);

    $response = $this->withCookie(QrSession::SESSION_COOKIE, $raw)->get(route('customer.menu'));

    expect($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired')
        ->and(QrSession::first()->refresh()->status)->toBe(QrSessionStatus::Expired);
});

it('renders the session-closed page for a closed session', function () {
    $table = DiningTable::orderBy('id')->first();
    $raw = rmsMenuScanCookie($table);

    app(CloseQrSessionAction::class)->close(QrSession::first());

    $response = $this->withCookie(QrSession::SESSION_COOKIE, $raw)->get(route('customer.menu'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-closed')
        ->and($response->getContent())->toContain(htmlspecialchars(__('customer.closed.heading'), ENT_QUOTES, 'UTF-8'));
});

it('renders the public menu of the context branch for a valid session', function () {
    $table = DiningTable::orderBy('id')->first();
    $raw = rmsMenuScanCookie($table);

    $response = $this->withCookie(QrSession::SESSION_COOKIE, $raw)->get(route('customer.menu'));

    expect($response->getStatusCode())->toBe(200)
        ->and($response->getContent())->toContain('Downtown')
        ->and($response->viewData('branch')->id)->toBe($table->branch_id)
        ->and($response->viewData('categories'))->toBeInstanceOf(Collection::class);
});

it('rejects a cookie minted at another table through the route binding cross-check', function () {
    [$a, $b] = DiningTable::orderBy('id')->take(2)->get();

    $raw = rmsMenuScanCookie($a);

    $response = rmsMenuGatedRequest($b, $raw);

    expect($response)->toBeInstanceOf(Response::class)
        ->and($response->getStatusCode())->toBe(200)
        ->and($response->getOriginalContent())->toBeInstanceOf(View::class)
        ->and($response->getOriginalContent()->name())->toBe('customer.session-expired');
});
