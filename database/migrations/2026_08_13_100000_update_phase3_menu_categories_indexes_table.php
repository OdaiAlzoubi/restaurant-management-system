<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->index(['restaurant_id', 'is_active', 'sort_order']);
            $table->dropIndex('menu_categories_restaurant_id_sort_order_index');
        });
    }

    public function down(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->index(['restaurant_id', 'sort_order']);
            $table->dropIndex('menu_categories_restaurant_id_is_active_sort_order_index');
        });
    }
};
