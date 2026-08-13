<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('image_path');
            $table->dropColumn('preparation_time_minutes');
            $table->index(['menu_category_id', 'is_active', 'is_available', 'sort_order'], 'menu_items_cat_avail_sort_idx');
            $table->index('restaurant_id', 'menu_items_restaurant_id_idx');
            $table->dropIndex('menu_items_menu_category_id_is_available_index');
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $table->index(['menu_category_id', 'is_available']);
            $table->dropIndex('menu_items_cat_avail_sort_idx');
            $table->dropIndex('menu_items_restaurant_id_idx');
            $table->unsignedSmallInteger('preparation_time_minutes')->nullable()->after('is_available');
            $table->dropColumn('is_active');
        });
    }
};
