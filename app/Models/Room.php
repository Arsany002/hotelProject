<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'id', 'room_title', 'image', 'description', 'price', 'wifi',
        'room_type', 'capacity', 'total_units', 'amenities', 'is_active',
    ];

    protected $casts = [
        'price'       => 'decimal:2',
        'amenities'   => 'array',
        'is_active'   => 'boolean',
        'capacity'    => 'integer',
        'total_units' => 'integer',
    ];

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * How many units of this room category are booked for the given date range
     * (treated as half-open [check_in, check_out)).
     */
    public function bookedUnitsBetween(string $checkIn, string $checkOut): int
    {
        return (int) $this->bookings()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where('check_in', '<', $checkOut)
            ->where('check_out', '>', $checkIn)
            ->count();
    }

    public function availableUnitsBetween(string $checkIn, string $checkOut): int
    {
        return max(0, (int) $this->total_units - $this->bookedUnitsBetween($checkIn, $checkOut));
    }
}
