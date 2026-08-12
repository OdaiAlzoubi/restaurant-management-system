<?php

use App\Domains\Reporting\Models\AuditLog;
use App\Domains\Restaurant\Actions\RegenerateTableQrAction;
use App\Domains\Restaurant\Events\TableQrRegenerated;
use App\Domains\Restaurant\Listeners\LogTableQrAuditListener;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use App\Shared\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function rmsEventTable(): DiningTable
{
    $restaurant = Restaurant::factory()->create();
    $branch = Branch::factory()->forRestaurant($restaurant)->create();
    $table = DiningTable::factory()->make(['table_number' => '42']);
    $table->forceFill([
        'restaurant_id' => $restaurant->id,
        'branch_id' => $branch->id,
        'qr_token' => (new TableQrTokenGenerator)->generate(),
    ])->save();

    return $table;
}

it('carries the actor and a sha256 hash of the previous token on the event', function () {
    $table = rmsEventTable();
    $oldToken = $table->qr_token;
    $actor = User::factory()->create();

    $event = new TableQrRegenerated($table, $actor, hash('sha256', $oldToken));

    expect($event->table->is($table))->toBeTrue()
        ->and($event->actor->is($actor))->toBeTrue()
        ->and($event->previousTokenHash)->toBe(hash('sha256', $oldToken))
        ->and(strlen($event->previousTokenHash))->toBe(64)
        ->and($event->previousTokenHash)->not->toBe($oldToken);

    $hash = $event->previousTokenHash;
    expect(str_contains($hash, $oldToken))->toBeFalse();
});

it('persists only the hash in the audit log, never the plaintext token', function () {
    $table = rmsEventTable();
    $oldToken = $table->qr_token;
    $actor = User::factory()->create();

    app(LogTableQrAuditListener::class)->handle(
        new TableQrRegenerated($table, $actor, hash('sha256', $oldToken)),
    );

    $log = AuditLog::where('action', 'table.qr_regenerated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->auditable_type)->toBe(DiningTable::class)
        ->and($log->auditable_id)->toBe($table->id)
        ->and($log->new_values['previous_token_hash'])->toBe(hash('sha256', $oldToken))
        ->and($log->new_values['previous_token_hash'])->not->toBe($oldToken);
});

it('rotates the token end-to-end and no audit row leaks the old plaintext token', function () {
    $table = rmsEventTable();
    $oldToken = $table->qr_token;
    $actor = User::factory()->create();

    app(RegenerateTableQrAction::class)->regenerate($table, $actor);

    expect($table->refresh()->qr_token)->not->toBe($oldToken)
        ->and(strlen($table->qr_token))->toBe(48);

    $log = AuditLog::where('action', 'table.qr_regenerated')->first();

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBe($actor->id)
        ->and($log->new_values['previous_token_hash'])->toBe(hash('sha256', $oldToken));

    foreach (AuditLog::all() as $row) {
        expect(json_encode($row->new_values))->not->toContain($oldToken);
    }
});
