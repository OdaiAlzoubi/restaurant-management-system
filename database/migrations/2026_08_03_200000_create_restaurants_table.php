<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 255)->unique();
            $table->string('logo_path', 255)->nullable();
            $table->string('default_locale', 5)->default('en');
            $table->json('supported_locales')->default(new Expression("('[\"en\",\"ar\"]')"));
            $table->char('currency_code', 3)->default('USD');
            $table->decimal('tax_rate', 5, 2)->default(0.00);
            $table->decimal('service_charge_rate', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurants');
    }
};
