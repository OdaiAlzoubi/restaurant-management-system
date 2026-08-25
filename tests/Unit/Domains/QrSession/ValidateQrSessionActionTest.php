<?php

use App\Domains\QrSession\Actions\ResolveOrCreateSessionAction;
use App\Domains\QrSession\Actions\ValidateQrSessionAction;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Exceptions\InvalidQrSessionException;
use App\Domains\QrSession\Exceptions\QrSessionClosedException;
use App\Domains\QrSession\Exceptions\QrSessionExpiredException;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function rmsValidatableTable(): DiningTable
{
    $branch = Branch::factory()->forRestaurant(Restaurant::factory()->create())->create();

    $table = DiningTable::factory()->forBranch($branch)->make();
    $table->forceFill(['qr_token' => Str::random(48)])->save();

    return $table;
}

function rmsValidatedPair(DiningTable $table): array
{
    ['session' => $session, 'rawToken' => $rawToken] =
        app(ResolveOrCreateSessionAction::class)->execute($table);

    return [$session, $rawToken];
}

it('returns the session for a valid raw token', function () {
    [$session, $rawToken] = rmsValidatedPair(rmsValidatableTable());

    $validated = app(ValidateQrSessionAction::class)->execute($rawToken);

    expect($validated->is($session))->toBeTrue()
        ->and($validated->status)->toBe(QrSessionStatus::Active);
});

it('throws invalid for an unknown token hash', function () {
    rmsValidatedPair(rmsValidatableTable());

    app(ValidateQrSessionAction::class)->execute(Str::random(64));
})->throws(InvalidQrSessionException::class);

it('throws invalid for an empty raw token', function () {
    app(ValidateQrSessionAction::class)->execute('');
})->throws(InvalidQrSessionException::class);

it('throws expired when the session status is already expired', function () {
    [, $rawToken] = rmsValidatedPair(rmsValidatableTable());

    QrSession::first()->update(['status' => QrSessionStatus::Expired]);

    app(ValidateQrSessionAction::class)->execute($rawToken);
})->throws(QrSessionExpiredException::class);

it('throws expired for a stale active row', function () {
    [$session, $rawToken] = rmsValidatedPair(rmsValidatableTable());

    $session->update(['expires_at' => now()->subMinute()]);

    app(ValidateQrSessionAction::class)->execute($rawToken);
})->throws(QrSessionExpiredException::class);

it('persists the lazy expiry flip on the stale active row', function () {
    [$session, $rawToken] = rmsValidatedPair(rmsValidatableTable());

    $session->update(['expires_at' => now()->subMinute()]);

    try {
        app(ValidateQrSessionAction::class)->execute($rawToken);
    } catch (QrSessionExpiredException) {
    }

    expect($session->refresh()->status)->toBe(QrSessionStatus::Expired)
        ->and($session->closed_at)->toBeNull();
});

it('throws closed when the session status is closed', function () {
    [, $rawToken] = rmsValidatedPair(rmsValidatableTable());

    QrSession::first()->update(['status' => QrSessionStatus::Closed]);

    app(ValidateQrSessionAction::class)->execute($rawToken);
})->throws(QrSessionClosedException::class);
