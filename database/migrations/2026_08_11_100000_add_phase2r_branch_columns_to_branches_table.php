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

        // Code-less inserts (current seeder/requests, pre-A6) get an auto, unique, uppercase code.
        DB::statement("CREATE TRIGGER branches_auto_code_before_insert BEFORE INSERT ON branches FOR EACH ROW BEGIN IF NEW.code IS NULL THEN SET NEW.code = CONCAT('BRN-', UPPER(SUBSTRING(REPLACE(UUID(), '-', ''), 1, 12))); END IF; END");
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