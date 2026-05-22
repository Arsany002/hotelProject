<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only audit log used to record every booking-affecting action and
 * every tool-call the chatbot makes. PII inside payloads is masked at the
 * application layer (see App\Support\Pii).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action');           // booking.created, booking.cancelled, chat.tool_call, ...
            $table->string('actor_type')->nullable(); // user | chatbot | admin | system
            $table->string('actor_id')->nullable();   // user id or chat session id
            $table->string('subject_type')->nullable(); // App\Models\Booking, App\Models\Room
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('ip', 45)->nullable();
            $table->json('payload')->nullable();
            $table->timestamps();

            $table->index(['action']);
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
