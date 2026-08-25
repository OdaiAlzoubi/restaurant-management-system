<?php

use App\Domains\QrSession\Actions\CloseQrSessionAction;
use App\Domains\QrSession\Actions\ResolveOrCreateSessionAction;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->restaurant = Restaurant::factory()->create();
    $this->branch = Branch::factory()->forRestaurant($this->restaurant)->create();
});

function rmsResolvableTable(Branch $branch): DiningTable
{
    static $counter = 0;

    $table = DiningTable::factory()->forBranch($branch)->make(['table_number' => (string) (900 + ++$counter)]);
    $table->forceFill(['qr_token' => (new TableQrTokenGenerator)->generate()])->save();

    return $table;
}

it('creates a session with denormalized ids, flips the table occupied and mints a hashed token', function () {
    $table = rmsResolvableTable($this->branch);

    ['session' => $session, 'rawToken' => $rawToken] = app(ResolveOrCreateSessionAction::class)->execute($table);

    expect($session->exists)->toBeTrue()
        ->and($session->dining_table_id)->toBe($table->id)
        ->and($session->restaurant_id)->toBe($this->restaurant->id)
        ->and($session->branch_id)->toBe($this->branch->id)
        ->and($session->status)->toBe(QrSessionStatus::Active)
        ->and($session->expires_at->isFuture())->toBeTrue()
        ->and($table->refresh()->status)->toBe('occupied')
        ->and($session->tokens()->count())->toBe(1)
        ->and(strlen($rawToken))->toBe(64)
        ->and($rawToken)->not->toBe($session->tokens()->first()->token_hash)
        ->and($session->tokens()->first()->token_hash)->toBe(hash('sha256', $rawToken));
});

it('joins a second call onto the live session with a freshly minted token row', function () {
    $table = rmsResolvableTable($this->branch);
    $action = app(ResolveOrCreateSessionAction::class);

    ['session' => $first, 'rawToken' => $rawFirst] = $action->execute($table);
    ['session' => $second, 'rawToken' => $rawSecond] = $action->execute($table);

    expect(QrSession::where('dining_table_id', $table->id)->count())->toBe(1)
        ->and($second->is($first))->toBeTrue()
        ->and($second->tokens()->count())->toBe(2)
        ->and($rawSecond)->not->toBe($rawFirst)
        ->and($second->tokens->last()->token_hash)->toBe(hash('sha256', $rawSecond));
});

it('lazy-expires a stale active session and opens a fresh one on the same table', function () {
    $table = rmsResolvableTable($this->branch);

    $stale = app(ResolveOrCreateSessionAction::class)->execute($table)['session'];
    $stale->update(['expires_at' => now()->subMinute()]);

    ['session' => $fresh] = app(ResolveOrCreateSessionAction::class)->execute($table);

    expect($stale->refresh()->status)->toBe(QrSessionStatus::Expired)
        ->and($fresh->id)->not->toBe($stale->id)
        ->and($fresh->refresh()->status)->toBe(QrSessionStatus::Active)
        ->and($fresh->tokens()->count())->toBe(1)
        ->and(QrSession::where('dining_table_id', $table->id)->count())->toBe(2);
});

it('opens a fresh session when the latest one is already terminal', function (QrSessionStatus $terminal) {
    $table = rmsResolvableTable($this->branch);

    $previous = app(ResolveOrCreateSessionAction::class)->execute($table)['session'];

    if ($terminal === QrSessionStatus::Closed) {
        app(CloseQrSessionAction::class)->close($previous);
    } else {
        $previous->update(['status' => $terminal]);
    }

    ['session' => $fresh] = app(ResolveOrCreateSessionAction::class)->execute($table);

    expect($fresh->id)->not->toBe($previous->id)
        ->and($fresh->status)->toBe(QrSessionStatus::Active)
        ->and($previous->refresh()->status)->toBe($terminal);
})->with([
    'closed' => QrSessionStatus::Closed,
    'expired' => QrSessionStatus::Expired,
]);
