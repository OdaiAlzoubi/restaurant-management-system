<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_id')->nullable()->after('dining_table_id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('restaurant_id');
            $table->dateTime('last_activity_at')->nullable()->after('closed_at');
            $table->unsignedBigInteger('closed_by_user_id')->nullable()->after('closed_at');
        });

        DB::table('qr_sessions')
            ->join('dining_tables', 'dining_tables.id', '=', 'qr_sessions.dining_table_id')
            ->update([
                'qr_sessions.restaurant_id' => DB::raw('dining_tables.restaurant_id'),
                'qr_sessions.branch_id' => DB::raw('dining_tables.branch_id'),
            ]);

        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_id')->nullable(false)->change();
            $table->unsignedBigInteger('branch_id')->nullable(false)->change();
        });

        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->dropUnique(['session_token']);
            $table->string('session_token', 64)->nullable()->change();

            $table->foreign('restaurant_id')->references('id')->on('restaurants')->restrictOnDelete();
            $table->foreign('branch_id')->references('id')->on('branches')->restrictOnDelete();
            $table->foreign('closed_by_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->dropIndex(['status', 'expires_at']);
            $table->dropForeign(['closed_by_user_id']);
            $table->dropForeign(['branch_id']);
            $table->dropForeign(['restaurant_id']);
        });

        DB::table('qr_sessions')->whereNull('session_token')->delete();

        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->string('session_token', 64)->nullable(false)->change();
            $table->unique('session_token');
            $table->unsignedBigInteger('branch_id')->nullable()->change();
            $table->unsignedBigInteger('restaurant_id')->nullable()->change();
        });

        Schema::table('qr_sessions', function (Blueprint $table) {
            $table->dropColumn([
                'last_activity_at',
                'closed_by_user_id',
                'branch_id',
                'restaurant_id',
            ]);
        });
    }
};
