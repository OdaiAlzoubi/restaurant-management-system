<?php

use App\Domains\QrSession\Actions\ResolveOrCreateSessionAction;
use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\QrSession\Models\QrSession;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Domains\Restaurant\Services\TableQrTokenGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    if (! Schema::hasTable('restaurants')) {
        $this->artisan('migrate')->run();
    }

    $this->restaurant = Restaurant::create(['name' => ['en' => 'Raceaurant'], 'slug' => 'raceaurant-'.uniqid()]);
    $this->branch = Branch::create([
        'restaurant_id' => $this->restaurant->id,
        'name' => ['en' => 'Race Branch'],
        'code' => 'RACE-'.substr(uniqid(), -4),
        'is_active' => true,
    ]);
    $this->table = new DiningTable([
        'restaurant_id' => $this->restaurant->id,
        'branch_id' => $this->branch->id,
        'table_number' => 'RACE-'.substr(uniqid(), -4),
        'seats_count' => 4,
        'status' => 'available',
    ]);
    $this->table->forceFill(['qr_token' => (new TableQrTokenGenerator)->generate()])->save();
});

afterEach(function () {
    DB::table('qr_session_tokens')->whereIn('qr_session_id', DB::table('qr_sessions')->where('dining_table_id', $this->table->id)->pluck('id'))->delete();
    DB::table('qr_sessions')->where('dining_table_id', $this->table->id)->delete();
    DiningTable::find($this->table->id)?->forceDelete();
    Branch::find($this->branch->id)?->forceDelete();
    Restaurant::find($this->restaurant->id)?->forceDelete();
});

it('serializes concurrent resolvers on the dining table row lock', function () {
    config(['database.connections.qr_guard' => config('database.connections.mysql')]);
    $guard = DB::connection('qr_guard');
    $guard->statement('SET SESSION innodb_lock_wait_timeout = 2');

    $guard->beginTransaction();
    $guard->table('dining_tables')->where('id', $this->table->id)->lockForUpdate()->get();

    try {
        app(ResolveOrCreateSessionAction::class)->execute($this->table);

        $this->fail('Resolver did not wait for the table row lock.');
    } catch (QueryException) {
    }

    expect(QrSession::query()->where('dining_table_id', $this->table->id)->count())->toBe(0);

    $guard->rollBack();

    ['session' => $session] = app(ResolveOrCreateSessionAction::class)->execute($this->table);

    expect(QrSession::query()->where('dining_table_id', $this->table->id)->count())->toBe(1)
        ->and($session->status)->toBe(QrSessionStatus::Active);
});
