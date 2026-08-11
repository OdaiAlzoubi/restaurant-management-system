<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_sales_summaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->date('summary_date');
            $table->integer('order_count')->default(0);
            $table->integer('completed_order_count')->default(0);
            $table->decimal('gross_revenue', 12, 2)->default(0);
            $table->decimal('tax_collected', 12, 2)->default(0);
            $table->decimal('service_charge_collected', 12, 2)->default(0);
            $table->decimal('discount_given', 12, 2)->default(0);
            $table->decimal('net_revenue', 12, 2)->default(0);
            $table->timestamps();

            $table->unique(['restaurant_id', 'branch_id', 'summary_date'], 'daily_summary_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_sales_summaries');
    }
};
