<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bookings table — backs the chatbot's `create_booking` tool.
 *
 * - Uses a UUID `reference` so we can show the user a friendly code.
 * - `idempotency_key` is unique so retries from the chatbot/HTTP client never
 *   double-book a room.
 * - `payment_token` is intentionally a short, opaque placeholder; real card
 *   data never touches the DB or logs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('reference')->unique();
            $table->string('idempotency_key')->unique()->nullable();

            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Guest contact info (PII — masked in logs).
            $table->string('guest_name');
            $table->string('guest_email');
            $table->string('guest_phone')->nullable();

            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedInteger('guests')->default(1);

            $table->decimal('nightly_rate', 10, 2);
            $table->unsignedInteger('nights');
            $table->decimal('total_amount', 10, 2);
            $table->string('currency', 3)->default('USD');

            // pending | confirmed | cancelled
            $table->string('status')->default('pending');

            // Opaque placeholder for the payment processor reference; never a raw card number.
            $table->string('payment_token')->nullable();
            $table->string('payment_status')->default('unpaid');

            $table->string('source')->default('web'); // web | chatbot | admin
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['room_id', 'check_in', 'check_out']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
