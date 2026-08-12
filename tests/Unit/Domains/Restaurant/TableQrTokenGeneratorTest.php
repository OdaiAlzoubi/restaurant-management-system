<?php

use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use Illuminate\Database\QueryException;

it('generates tokens of the configured length', function () {
    $token = (new TableQrTokenGenerator)->generate();

    expect(strlen($token))->toBe((int) config('rms.qr.token_length', 48));
});

it('honors an explicit length override', function () {
    expect(strlen((new TableQrTokenGenerator)->generate(64)))->toBe(64);
});

it('generates unique tokens across 1000 generations', function () {
    $tokens = collect(range(1, 1000))
        ->map(fn () => (new TableQrTokenGenerator)->generate());

    expect($tokens->unique()->count())->toBe(1000);
});

it('retries with a fresh token when the persist call hits a unique violation', function () {
    $attempts = 0;

    $token = (new TableQrTokenGenerator)->generateUnique(function () use (&$attempts) {
        $attempts++;

        if ($attempts <= 2) {
            throw new QueryException('mysql', 'insert into `dining_tables`', [], new RuntimeException('Duplicate entry', 23000));
        }
    });

    expect(strlen($token))->toBe((int) config('rms.qr.token_length', 48))
        ->and($attempts)->toBe(3);
});

it('rethrows query exceptions that are not unique violations', function () {
    $generator = new TableQrTokenGenerator;

    $thrown = new QueryException('mysql', 'select 1', [], new RuntimeException('Unknown column', 1054));

    expect(fn () => $generator->generateUnique(fn () => throw $thrown))
        ->toThrow(QueryException::class, 'Unknown column');
});
