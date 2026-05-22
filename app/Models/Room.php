<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable =['id','room_title','image','description','price','wifi','room_type'];
}
