<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    protected $fillable = [
        'room_id',
        'name',
        'email',
        'phone',
        'start_date',
        'end_date',
        'status', // Optional: If you want to allow mass assignment of status
    ];
    public function room()
    {
        // This tells Laravel to look at the 'room_id' in the bookings table
        // and match it to the 'id' in the rooms table.
        return $this->belongsTo(Room::class, 'room_id');
    }
}
