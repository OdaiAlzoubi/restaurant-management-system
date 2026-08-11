<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('restaurant_id')->nullable()->after('id');
            $table->unsignedBigInteger('branch_id')->nullable()->after('restaurant_id');
            $table->string('phone', 30)->nullable()->after('email');
            $table->string('locale', 5)->default('en')->after('phone');
            $table->boolean('is_active')->default(true)->after('locale');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('restaurant_id');
            $table->index('branch_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['restaurant_id']);
            $table->dropIndex(['branch_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'restaurant_id',
                'branch_id',
                'phone',
                'locale',
                'is_active',
                'last_login_at',
                'deleted_at',
            ]);
        });
    }
};
