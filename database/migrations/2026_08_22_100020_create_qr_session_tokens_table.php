<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_session_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('qr_session_id')->constrained('qr_sessions')->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->timestamp('created_at');
        });

        DB::statement(
            'INSERT INTO qr_session_tokens (qr_session_id, token_hash, created_at) '
            .'SELECT id, session_token, created_at FROM qr_sessions WHERE session_token IS NOT NULL'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_session_tokens');
    }
};
