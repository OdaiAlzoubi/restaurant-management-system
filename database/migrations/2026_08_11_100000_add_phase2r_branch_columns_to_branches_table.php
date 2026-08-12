<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('code', 20)->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        DB::table('branches')->select('id')->orderBy('id')->get()
            ->each(function ($branch) {
                DB::table('branches')->where('id', $branch->id)->update([
                    'code' => 'BRN-'.str_pad((string) $branch->id, 3, '0', STR_PAD_LEFT),
                ]);
            });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('code', 20)->change();
            $table->unique(['restaurant_id', 'code']);
            $table->string('timezone', 50)->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS branches_auto_code_before_insert');

        Schema::table('branches', function (Blueprint $table) {
            $table->dropUnique(['restaurant_id', 'code']);
            $table->dropColumn(['code', 'deleted_at']);
        });
    }
};
