<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable =['id','room_title','image','description','price','wifi','room_type'];
    public function bookings()
    {
        // This tells Laravel that this specific room can be linked
        // to many rows in the bookings table.
        return $this->hasMany(Booking::class, 'room_id');
    }
}
