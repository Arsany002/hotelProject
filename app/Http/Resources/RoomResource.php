<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
   
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'Room Title' => $this->room_title,
            'Description' => $this->description,
            'wifi availabitlity' => $this->wifi,
            'Room Type' => $this->room_type
            
        ];
    }
}
