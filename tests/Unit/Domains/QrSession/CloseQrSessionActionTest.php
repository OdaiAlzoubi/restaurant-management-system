<?php

use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Actions\ResolveOrCreateSessionAction;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Events\QrSessionClosed;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function rmsClosableFixture(): array
{
    $branch = Branch::factory()->forRestaurant(Restaurant::factory()->create())->create();

    $table = DiningTable::factory()->forBranch($branch)->make();
    $table->forceFill(['qr_token' => Str::random(48)])->save();

    ['session' => $session] = app(ResolveOrCreateSessionAction::class)->execute($table);

    return [$table, $session];
}

it('closes an active session, stamps closer metadata and dispatches QrSessionClosed', function () {
    Event::fake([QrSessionClosed::class]);

    [, $session] = rmsClosableFixture();
    $staff = User::factory()->create();

    $closed = app(CloseQrSessionAction::class)->close($session, $staff);

    expect($closed->status)->toBe(QrSessionStatus::Closed)
        ->and($closed->closed_at)->not->toBeNull()
        ->and($closed->closed_by_user_id)->toBe($staff->id);

    Event::assertDispatched(
        QrSessionClosed::class,
        fn (QrSessionClosed $event) => $event->session->is($closed) && $event->closedByUserId === $staff->id,
    );
});

it('treats a second close as a no-op without a duplicate event', function () {
    Event::fake([QrSessionClosed::class]);

    [, $session] = rmsClosableFixture();
    $staff = User::factory()->create();
    $action = app(CloseQrSessionAction::class);

    $first = $action->close($session, $staff);
    $second = $action->close($session->fresh());

    expect($second->status)->toBe(QrSessionStatus::Closed)
        ->and($second->closed_at?->getTimestamp())->toBe($first->closed_at?->getTimestamp())
        ->and($second->closed_by_user_id)->toBe($staff->id);

    Event::assertDispatchedTimes(QrSessionClosed::class, 1);
});

it('expires an active session without touching close metadata or dispatching events', function () {
    Event::fake([QrSessionClosed::class]);

    [$table, $session] = rmsClosableFixture();

    $expired = app(CloseQrSessionAction::class)->expire($session);

    expect($expired->refresh()->status)->toBe(QrSessionStatus::Expired)
        ->and($expired->closed_at)->toBeNull()
        ->and($expired->closed_by_user_id)->toBeNull()
        ->and(QrSession::where('dining_table_id', $table->id)->count())->toBe(1);

    Event::assertNotDispatched(QrSessionClosed::class);
});

it('keeps expiring an already expired session idempotent', function () {
    [, $session] = rmsClosableFixture();
    $action = app(CloseQrSessionAction::class);

    $once = $action->expire($session);
    $twice = $action->expire($once->fresh());

    expect($twice->status)->toBe(QrSessionStatus::Expired);
});
