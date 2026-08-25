<?php

use App\Domains\QrSession\Actions\ResolveOrCreateSessionAction;
use App\Domains\QrSession\DTOs\QrScanResultDTO;
use App\Domains\QrSession\Enums\QrScanResultStatus;
use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function rmsDtoTable(): DiningTable
{
    $table = DiningTable::factory()->make();
    $table->forceFill(['qr_token' => Str::random(48)])->save();

    return $table;
}

it('builds a not-found result with an empty payload', function () {
    $result = QrScanResultDTO::notFound();

    expect($result->status)->toBe(QrScanResultStatus::NotFound)
        ->and($result->status->value)->toBe('not_found')
        ->and($result->table)->toBeNull()
        ->and($result->branch)->toBeNull()
        ->and($result->session)->toBeNull()
        ->and($result->rawToken)->toBeNull();
});

it('builds an unavailable result carrying the table and branch', function () {
    $table = rmsDtoTable();

    $result = QrScanResultDTO::unavailable($table, $table->branch);

    expect($result->status)->toBe(QrScanResultStatus::Unavailable)
        ->and($result->status->value)->toBe('unavailable')
        ->and($result->table->is($table))->toBeTrue()
        ->and($result->branch->is($table->branch))->toBeTrue()
        ->and($result->session)->toBeNull()
        ->and($result->rawToken)->toBeNull();
});

it('builds a ready result hydrating table, branch, session and raw token', function () {
    $table = rmsDtoTable();

    ['session' => $session, 'rawToken' => $rawToken] =
        app(ResolveOrCreateSessionAction::class)->execute($table);

    $result = QrScanResultDTO::ready($session, $rawToken);

    expect($result->status)->toBe(QrScanResultStatus::SessionReady)
        ->and($result->status->value)->toBe('session_ready')
        ->and($result->session->is($session))->toBeTrue()
        ->and($result->table?->is($table))->toBeTrue()
        ->and($result->branch?->is($table->branch))->toBeTrue()
        ->and($result->rawToken)->toBe($rawToken);
});
