<?php

use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('casts the status attribute to the backed enum on create and reload', function () {
    $table = DiningTable::factory()->make();
    $table->forceFill(['qr_token' => Str::random(48)])->save();

    $session = QrSession::create([
        'dining_table_id' => $table->id,
        'restaurant_id' => $table->restaurant_id,
        'branch_id' => $table->branch_id,
        'status' => QrSessionStatus::Active->value,
        'expires_at' => now()->addHour(),
    ]);

    expect($session->status)->toBeInstanceOf(QrSessionStatus::class)
        ->and($session->status)->toBe(QrSessionStatus::Active)
        ->and(QrSession::STATUS_ACTIVE)->toBe(QrSessionStatus::Active)
        ->and(QrSession::STATUS_EXPIRED)->toBe(QrSessionStatus::Expired)
        ->and(QrSession::STATUS_CLOSED)->toBe(QrSessionStatus::Closed)
        ->and($session->fresh()->status)->toBe(QrSessionStatus::Active);

    $session->update(['status' => QrSessionStatus::Closed]);

    expect($session->fresh()->status)->toBeInstanceOf(QrSessionStatus::class)
        ->and($session->fresh()->status)->toBe(QrSessionStatus::Closed);
});
