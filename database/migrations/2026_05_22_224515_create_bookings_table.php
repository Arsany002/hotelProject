<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('room_id');

            // Guest Details
            $table->string('name');
            $table->string('email');
            $table->string('phone');

            // Stay Duration
            $table->string('start_date');
            $table->string('end_date');

            // For Admin Management (e.g., 'pending', 'approved', 'rejected')
            $table->string('status')->default('pending');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
