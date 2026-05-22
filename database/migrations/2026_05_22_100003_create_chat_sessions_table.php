<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Chat sessions + messages. Used by the AI microservice for memory and by
 * the Laravel side to track conversations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel')->default('web'); // web, api
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('session_id');
            $table->string('role'); // user | assistant | tool | system
            $table->longText('content');
            $table->json('tool_calls')->nullable();
            $table->json('citations')->nullable();
            $table->timestamps();

            $table->foreign('session_id')
                ->references('id')->on('chat_sessions')
                ->cascadeOnDelete();
            $table->index('session_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_sessions');
    }
};
