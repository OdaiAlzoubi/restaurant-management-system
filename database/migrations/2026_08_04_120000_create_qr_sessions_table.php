<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dining_table_id')->constrained('dining_tables')->restrictOnDelete();
            $table->string('session_token', 64)->unique();
            $table->string('status', 20)->default('active');
            $table->unsignedSmallInteger('party_size')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('closed_at')->nullable();
            $table->timestamps();

            $table->index(['dining_table_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_sessions');
    }
};
