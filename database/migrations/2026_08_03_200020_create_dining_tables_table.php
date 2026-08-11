<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained('restaurants');
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('table_number', 20);
            $table->string('qr_token', 64)->unique();
            $table->string('qr_image_path', 255)->nullable();
            $table->unsignedSmallInteger('seats_count')->default(4);
            $table->enum('status', ['available', 'occupied', 'reserved', 'inactive'])->default('available');
            $table->timestamps();

            $table->unique(['branch_id', 'table_number']);
            $table->index(['branch_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_tables');
    }
};
