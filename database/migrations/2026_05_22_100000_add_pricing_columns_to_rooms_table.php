<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds pricing & capacity columns the AI chatbot needs to answer real questions
 * about rooms (price/night, occupancy) and to make bookings.
 *
 * The original migration referenced `price` in the model fillable list but never
 * created the column — this migration fixes that and adds related fields.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            if (! Schema::hasColumn('rooms', 'price')) {
                $table->decimal('price', 10, 2)->default(0)->after('description');
            }
            if (! Schema::hasColumn('rooms', 'capacity')) {
                $table->unsignedInteger('capacity')->default(2)->after('price');
            }
            if (! Schema::hasColumn('rooms', 'total_units')) {
                // How many physical rooms of this category exist in the hotel.
                $table->unsignedInteger('total_units')->default(1)->after('capacity');
            }
            if (! Schema::hasColumn('rooms', 'amenities')) {
                $table->json('amenities')->nullable()->after('total_units');
            }
            if (! Schema::hasColumn('rooms', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('amenities');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            foreach (['price', 'capacity', 'total_units', 'amenities', 'is_active'] as $col) {
                if (Schema::hasColumn('rooms', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
